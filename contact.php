<?php
/**
 * Page de contact d'un conducteur : affiche son profil, ses préférences,
 * sa description, ses coordonnées (si connecté et autorisé) ainsi que ses autres
 * annonces de covoiturage visibles.
 */
require_once 'secret.php';
require_once 'config.php';
require_once 'php/trajet_helpers.php';

$titre = 'BlaBlamU - Contact';
$u = utilisateur_connecte();
$pdo = getPDO();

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

    if ($annonce_id > 0) {
        $stAnnonce = $pdo->prepare('SELECT id, vehicule, afficher_email, afficher_telephone
                                    FROM annonces
                                    WHERE id = :aid AND id_conducteur = :cid');
        $stAnnonce->execute([':aid' => $annonce_id, ':cid' => $conducteur_id]);
        $annonce_courante = $stAnnonce->fetch();
        if ($annonce_courante) {
            $annonce_valide = true;
            $afficher_email = !empty($annonce_courante['afficher_email']);
            $afficher_telephone = !empty($annonce_courante['afficher_telephone']);
            if (!empty($annonce_courante['vehicule'])) {
                $vehicule_affiche = (string)$annonce_courante['vehicule'];
            }
        }
    }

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

// Lien de retour sûr vers la fiche trajet d'origine ou la page précédente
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

    <div class="row g-4 align-items-stretch mb-5">
        <!-- Colonne gauche : Profil à contacter -->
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

                <div class="mt-auto pt-1">
                    <div class="bb-label fw-semibold mb-2">Coordonnées</div>
                    <?php if ($u !== null): ?>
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
                        <div class="d-flex flex-column flex-sm-row align-items-center justify-content-between gap-3">
                            <p class="mb-0 text-light small">Connectez-vous pour consulter les coordonnées de ce conducteur.</p>
                            <a href="connexion.php" class="btn btn-bb-primary flex-shrink-0">Se connecter</a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Section autres annonces de covoiturage -->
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
                    <?php $horaires = bb_calculer_horaires_trajet($r); ?>
                    <a href="annonce.php?id=<?= (int)$r['id'] ?>" class="card bb-card bb-card-interactive overflow-hidden p-0 text-decoration-none">
                        <div>
                            <?php if ($r['aller_retour']): ?>
                                <span class="bb-card-ribbon bb-ribbon-ar">
                                    Aller-retour &middot; Retour <?= e(substr($r['heure_retour'], 0, 5)) ?><?php if (!empty($r['heure_retour_arrivee'])): ?> · Arrivée <?= e(substr($r['heure_retour_arrivee'], 0, 5)) ?><?php endif; ?>
                                </span>
                            <?php else: ?>
                                <span class="bb-card-ribbon bb-ribbon-simple">Aller simple</span>
                            <?php endif; ?>
                        </div>

                        <div class="d-flex align-items-center gap-2 gap-lg-3 px-2 px-lg-3 pt-1 pb-2">
                            <img src="assets/img/<?= e($conducteur['avatar']) ?>"
                                 alt="<?= e($conducteur['prenom']) ?>"
                                 width="44"
                                 height="44"
                                 class="rounded-circle object-fit-cover border flex-shrink-0">

                            <div class="vr d-lg-none align-self-stretch"></div>

                            <div class="row align-items-center g-1 g-lg-2 flex-grow-1 min-w-0">
                                <div class="col-12 col-lg-2">
                                    <div class="fw-semibold text-dark text-truncate"><?= e($conducteur['prenom']) ?></div>
                                    <div class="small text-muted text-truncate"><?= e($conducteur['formation']) ?> · Année <?= (int)$conducteur['annee'] ?></div>
                                </div>

                                <div class="col-12 col-lg-7"<?= $horaires['a_heure_arrivee'] ? '' : ' data-gps-route="1" data-dep-lat="' . e($r['depart_lat']) . '" data-dep-lon="' . e($r['depart_lon']) . '" data-arr-lat="' . e($r['arrivee_lat']) . '" data-arr-lon="' . e($r['arrivee_lon']) . '" data-heure-depart="' . e($horaires['heure_dep']) . '"' ?>>
                                    <div class="row g-2 align-items-center">
                                        <div class="col overflow-hidden">
                                            <div class="fw-semibold text-dark"><?= e($horaires['heure_dep']) ?></div>
                                            <div class="small text-truncate"><?= e($r['depart_libelle']) ?></div>
                                        </div>

                                        <div class="col-auto text-center px-1">
                                            <div class="small text-muted text-nowrap lh-1">
                                                &rarr; <span class="js-duree-trajet"><?= e($horaires['duree_texte']) ?></span> &rarr;
                                            </div>
                                            <?php if ((int)$r['places'] === 0): ?>
                                                <span class="badge rounded-pill text-bg-danger mt-1">Complet</span>
                                            <?php else: ?>
                                                <span class="badge rounded-pill bg-light text-dark border mt-1">
                                                    <?= (int)$r['places'] ?> pl.
                                                </span>
                                            <?php endif; ?>
                                        </div>

                                        <div class="col text-end overflow-hidden">
                                            <div class="fw-semibold text-dark js-heure-arrivee"><?= e($horaires['heure_arr']) ?></div>
                                            <div class="small text-truncate"><?= e($r['arrivee_libelle']) ?></div>
                                        </div>
                                    </div>
                                </div>

                                <div class="col-12 col-lg-3 d-flex flex-column align-items-start align-items-lg-end gap-1">
                                    <?php if ($r['regulier']): ?>
                                        <span class="badge rounded-pill text-bg-primary">Régulier</span>
                                        <span class="badge rounded-pill bg-light text-dark border mw-100 text-truncate">
                                            <?= e(str_replace(',', ', ', $r['jours_semaine'])) ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="badge rounded-pill text-bg-secondary">Ponctuel</span>
                                        <span class="badge rounded-pill bg-light text-dark border"><?= e(bb_formater_date_fr($r['date'])) ?></span>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <span class="bb-circle-btn rounded-circle d-inline-flex align-items-center justify-content-center flex-shrink-0" aria-hidden="true">
                                <img src="assets/icons/chevron-right.svg" alt="" width="18" height="18">
                            </span>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
<?php endif; ?>

<?php require 'php/pied.php'; ?>
