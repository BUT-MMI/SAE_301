<?php
/**
 * Page Contact d'un conducteur.
 *
 * Affiche :
 * - Son profil (avatar, nom, formation, année, véhicule)
 * - Ses 5 préférences sous forme de panneaux SVG et sa description (bio)
 * - Ses coordonnées (email / téléphone avec boutons mailto:/tel:) uniquement si le
 *   visiteur est connecté ET que le conducteur en a autorisé l'affichage
 * - La liste de ses autres annonces visibles (non masquées), y compris déjà passées
 */
require_once 'secret.php';
require_once 'config.php';
require_once 'php/trajet_helpers.php';

$titre = 'BlaBlamU - Contact';
$u = utilisateur_connecte();
$pdo = getPDO();

// Validation stricte des paramètres GET : id du conducteur et annonce d'origine (facultative)
$conducteur_id = isset($_GET['id']) && ctype_digit((string)$_GET['id']) ? (int)$_GET['id'] : 0;
$annonce_id = isset($_GET['annonce']) && ctype_digit((string)$_GET['annonce']) ? (int)$_GET['annonce'] : 0;

$conducteur = false;
$annonce_valide = false;
$afficher_email = false;
$afficher_telephone = false;
$vehicule_affiche = '';
$autres_annonces = [];

if ($conducteur_id > 0) {
    $st = $pdo->prepare('SELECT id, prenom, nom, email, telephone, formation, annee, avatar, bio, vehicule,
                                pref_animaux, pref_musique, pref_non_fumeur, pref_discussion, pref_calme
                         FROM utilisateurs
                         WHERE id = :id');
    $st->execute([':id' => $conducteur_id]);
    $conducteur = $st->fetch();
}

if ($conducteur) {
    $vehicule_affiche = (string)($conducteur['vehicule'] ?? '');

    // Si on arrive depuis une annonce précise, on utilise ses droits d'affichage (email/tel) et son véhicule.
    // Une annonce masquée n'est prise en compte que si le visiteur connecté en est le conducteur.
    if ($annonce_id > 0) {
        $stAnnonce = $pdo->prepare('SELECT id, vehicule, afficher_email, afficher_telephone, masquee
                                    FROM annonces
                                    WHERE id = :aid AND id_conducteur = :cid');
        $stAnnonce->execute([':aid' => $annonce_id, ':cid' => $conducteur_id]);
        $annonce_courante = $stAnnonce->fetch();
        if ($annonce_courante && (empty($annonce_courante['masquee']) || ($u && (int)$u['id'] === $conducteur_id))) {
            $annonce_valide = true;
            $afficher_email = !empty($annonce_courante['afficher_email']);
            $afficher_telephone = !empty($annonce_courante['afficher_telephone']);
            if (!empty($annonce_courante['vehicule'])) {
                $vehicule_affiche = (string)$annonce_courante['vehicule'];
            }
        }
    }

    // Sans annonce d'origine valide, on déduit l'autorisation si au moins une annonce visible du conducteur l'accepte
    if (!$annonce_valide) {
        $stFlags = $pdo->prepare('SELECT MAX(afficher_email) AS afficher_email, MAX(afficher_telephone) AS afficher_telephone
                                  FROM annonces
                                  WHERE id_conducteur = :cid AND masquee = 0');
        $stFlags->execute([':cid' => $conducteur_id]);
        $flags = $stFlags->fetch();
        if ($flags) {
            $afficher_email = !empty($flags['afficher_email']);
            $afficher_telephone = !empty($flags['afficher_telephone']);
        }
    }

    // Chargement des annonces non masquées du conducteur (en excluant l'annonce courante si on vient de sa fiche)
    $sqlAutres = 'SELECT a.*, l1.libelle AS depart_libelle, l2.libelle AS arrivee_libelle,
                         l1.latitude AS depart_lat, l1.longitude AS depart_lon,
                         l2.latitude AS arrivee_lat, l2.longitude AS arrivee_lon
                  FROM annonces a
                  JOIN lieux l1 ON l1.id = a.depart
                  JOIN lieux l2 ON l2.id = a.arrivee
                  WHERE a.id_conducteur = :cid AND a.masquee = 0';
    $paramsAutres = [':cid' => $conducteur_id];
    if ($annonce_valide) {
        $sqlAutres .= ' AND a.id <> :aid';
        $paramsAutres[':aid'] = $annonce_id;
    }
    $sqlAutres .= ' ORDER BY a.regulier DESC, a.date ASC, a.heure ASC';

    $stAutres = $pdo->prepare($sqlAutres);
    $stAutres->execute($paramsAutres);
    $autres_annonces = $stAutres->fetchAll();
}

// Lien de retour sûr : priorité à la fiche trajet d'origine, sinon Referer interne vérifié
$retour_url = 'index.php';
if ($annonce_valide) {
    $retour_url = 'annonce.php?id=' . $annonce_id;
} elseif (!empty($_SERVER['HTTP_REFERER'])) {
    $ref = parse_url($_SERVER['HTTP_REFERER']);
    $host = $_SERVER['HTTP_HOST'] ?? '';
    $path = $ref['path'] ?? '';
    if (($ref['host'] ?? '') === $host && preg_match('#/(index|resultats|annonce|mes-annonces)\.php$#', $path)) {
        $retour_url = basename($path) . (!empty($ref['query']) ? '?' . $ref['query'] : '');
    }
}

// Charge js/accueil.js uniquement s'il y a des cartes à rafraîchir via OSRM
if (!empty($autres_annonces)) {
    $scripts = ['js/accueil.js'];
}

require 'php/entete.php';
?>

<h1 class="text-center text-lg-start mb-2">Contact</h1>
<div class="mb-3">
    <a href="<?= e($retour_url) ?>" class="text-white text-decoration-none d-inline-flex align-items-center gap-1">&lsaquo; Retour</a>
</div>

<?php if (!$conducteur): ?>
    <div class="alert alert-warning" role="alert">Conducteur introuvable.</div>
    <a href="index.php" class="btn btn-bb-primary">Retour à l'accueil</a>
<?php else: ?>
    <?php $preferences = bb_infos_preferences($conducteur); ?>

    <!--
        Grille 2 colonnes à hauteur égale (`align-items-stretch` + `h-100` sur chaque panneau) :
        - Mobile (< lg) : carte profil puis panneau détails empilés
        - Desktop (lg+) : profil compact (4/12) à gauche, préférences/bio/coordonnées (8/12) à droite
    -->
    <div class="row g-4 align-items-stretch mb-5">
        <!-- Colonne gauche : Profil du conducteur -->
        <div class="col-12 col-lg-4">
            <div class="bb-panel p-4 h-100 d-flex flex-column align-items-center justify-content-center text-center gap-2">
                <img src="assets/img/<?= e($conducteur['avatar']) ?>"
                     alt="<?= e($conducteur['prenom'] . ' ' . $conducteur['nom']) ?>"
                     width="100"
                     height="100"
                     class="rounded-circle object-fit-cover border">
                <div class="bb-city-title text-white mt-2"><?= e($conducteur['prenom'] . ' ' . $conducteur['nom']) ?></div>
                <div class="small text-light">Étudiant <?= e($conducteur['formation']) ?> &middot; Année <?= (int)$conducteur['annee'] ?></div>
                <?php if ($vehicule_affiche !== ''): ?>
                    <span class="badge rounded-pill bg-light text-dark mt-1"><?= e($vehicule_affiche) ?></span>
                <?php endif; ?>
            </div>
        </div>

        <!-- Colonne droite : Préférences, description et coordonnées -->
        <div class="col-12 col-lg-8">
            <div class="bb-panel p-4 h-100 d-flex flex-column gap-3">
                <!-- Panneaux SVG basés sur les préférences enregistrées dans le profil du conducteur -->
                <div>
                    <div class="bb-label fw-semibold mb-2">Préférences</div>
                    <div class="bb-infos-box d-flex flex-wrap justify-content-center justify-content-lg-start gap-3">
                        <?php foreach ($preferences as $pref): ?>
                            <div class="bb-pref-sign d-flex flex-column align-items-center text-center gap-1" title="<?= e($pref['titre']) ?>">
                                <img src="<?= e($pref['image']) ?>" alt="<?= e($pref['titre']) ?>" width="48" height="48">
                                <span class="small text-white lh-sm"><?= e($pref['libelle']) ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div>
                    <div class="bb-label fw-semibold mb-2">Description</div>
                    <div class="bg-white text-dark rounded-2 p-3 border" style="min-height: 96px;">
                        <?php if (!empty($conducteur['bio'])): ?>
                            <p class="mb-0"><?= nl2br(e($conducteur['bio'])) ?></p>
                        <?php else: ?>
                            <p class="mb-0 text-muted">Aucune description fournie.</p>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- `mt-auto` pousse le bloc coordonnées/boutons en bas du panneau pour équilibrer les colonnes -->
                <div class="mt-auto pt-1">
                    <div class="bb-label fw-semibold mb-2">Coordonnées</div>
                    <?php if ($u !== null): ?>
                        <!-- Utilisateur connecté : coordonnées visibles selon les autorisations du conducteur -->
                        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end gap-3">
                            <div class="d-flex flex-column gap-1">
                                <div>
                                    <span class="text-white-50">Email :</span>
                                    <?php if ($afficher_email): ?>
                                        <a href="mailto:<?= e($conducteur['email']) ?>" class="link-light text-decoration-underline"><?= e($conducteur['email']) ?></a>
                                    <?php else: ?>
                                        <span class="text-white-50">Non communiqué</span>
                                    <?php endif; ?>
                                </div>
                                <div>
                                    <span class="text-white-50">Téléphone :</span>
                                    <?php if ($afficher_telephone && !empty($conducteur['telephone'])): ?>
                                        <a href="tel:<?= e($conducteur['telephone']) ?>" class="link-light text-decoration-underline"><?= e($conducteur['telephone']) ?></a>
                                    <?php else: ?>
                                        <span class="text-white-50">Non communiqué</span>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <div class="d-flex flex-wrap justify-content-center justify-content-lg-end gap-2">
                                <?php if ($afficher_email): ?>
                                    <a href="mailto:<?= e($conducteur['email']) ?>" class="btn btn-bb-primary">Envoyer un email</a>
                                <?php endif; ?>
                                <?php if ($afficher_telephone && !empty($conducteur['telephone'])): ?>
                                    <a href="tel:<?= e($conducteur['telephone']) ?>" class="btn btn-outline-light">Appeler</a>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php else: ?>
                        <!-- Visiteur anonyme : coordonnées masquées par confidentialité -->
                        <div class="d-flex flex-column flex-sm-row align-items-center justify-content-between gap-3">
                            <p class="mb-0 text-light small">Connectez-vous pour consulter les coordonnées de ce conducteur.</p>
                            <a href="connexion.php" class="btn btn-bb-primary flex-shrink-0">Se connecter</a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Section des autres trajets proposés par ce conducteur (via le composant partagé) -->
    <section aria-labelledby="titre-autres-trajets">
        <h2 id="titre-autres-trajets" class="mb-3">
            <?= $annonce_valide ? 'Autres trajets de ' . e($conducteur['prenom']) : 'Trajets proposés par ' . e($conducteur['prenom']) ?>
        </h2>

        <?php if (empty($autres_annonces)): ?>
            <div class="alert alert-info mb-0" role="status">
                <?= $annonce_valide ? 'Aucun autre trajet proposé pour le moment.' : 'Aucun trajet publié pour le moment.' ?>
            </div>
        <?php else: ?>
            <div class="vstack gap-2">
                <?php foreach ($autres_annonces as $r): ?>
                    <?php bb_afficher_carte_trajet($r, ['conducteur' => $conducteur]); ?>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
<?php endif; ?>

<?php require 'php/pied.php'; ?>
