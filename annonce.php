<?php
/**
 * Page pour afficher la fiche complète d'une annonce.
 *
 * On arrive à cette page après avoir cliqué sur le résultat d'une recherche dans resultats.php
 * ou sur une des annonces affichées dans index.php / contact.php.
 * Pour afficher la carte interactive, on utilise un attribut data-lieux qui est lu par js/carte.js.
 */
require_once 'secret.php';
require_once 'config.php';
require_once 'php/trajet_helpers.php';

$titre = 'BlaBlamU - Fiche trajet';
$u = utilisateur_connecte();
$pdo = getPDO();

$id = isset($_GET['id']) && ctype_digit((string)$_GET['id']) ? (int)$_GET['id'] : 0;
$a = false;
if ($id > 0) {
    $st = $pdo->prepare('SELECT a.*, l1.libelle AS depart_libelle, l2.libelle AS arrivee_libelle,
                                l1.latitude AS depart_lat, l1.longitude AS depart_lon,
                                l2.latitude AS arrivee_lat, l2.longitude AS arrivee_lon,
                                u.prenom, u.nom, u.formation, u.annee, u.email, u.telephone, u.avatar, u.bio,
                                u.vehicule AS conducteur_vehicule
                         FROM annonces a
                         JOIN lieux l1 ON l1.id = a.depart
                         JOIN lieux l2 ON l2.id = a.arrivee
                         JOIN utilisateurs u ON u.id = a.id_conducteur
                         WHERE a.id = :id');
    $st->execute([':id' => $id]);
    $a = $st->fetch();
    if ($a && !empty($a['masquee']) && (!$u || (int)$u['id'] !== (int)$a['id_conducteur'])) {
        $a = false;
    }
    if ($a && empty($a['vehicule']) && !empty($a['conducteur_vehicule'])) {
        $a['vehicule'] = $a['conducteur_vehicule'];
    }
}

// Lien de retour sûr vers la page précédente (résultats, accueil, mes annonces ou contact)
$retour_url = 'index.php';
if (!empty($_SERVER['HTTP_REFERER'])) {
    $ref = parse_url($_SERVER['HTTP_REFERER']);
    $host = $_SERVER['HTTP_HOST'] ?? '';
    $path = $ref['path'] ?? '';
    if (($ref['host'] ?? '') === $host && preg_match('#/(index|resultats|mes-annonces|contact)\.php$#', $path)) {
        $base = basename($path);
        $q_ref = [];
        if (!empty($ref['query'])) {
            parse_str($ref['query'], $q_ref);
        }
        if (!($base === 'contact.php' && (int)($q_ref['annonce'] ?? 0) === $id)) {
            $retour_url = $base . (!empty($ref['query']) ? '?' . $ref['query'] : '');
        }
    }
}

function bb_afficher_carte_conducteur(array $a, ?array $u): void {
    $contact_url = 'contact.php?id=' . (int)$a['id_conducteur'] . '&annonce=' . (int)$a['id'];
    ?>
    <div class="card bb-card bb-card-interactive p-3 w-100 position-relative text-start">
        <div class="d-flex align-items-center gap-3">
            <img src="assets/img/<?= e($a['avatar']) ?>"
                 alt="<?= e($a['prenom'] . ' ' . $a['nom']) ?>"
                 width="64"
                 height="64"
                 class="rounded-circle object-fit-cover border flex-shrink-0">
            <div class="flex-grow-1 overflow-hidden">
                <a href="<?= e($contact_url) ?>"
                   class="stretched-link fw-semibold text-dark text-decoration-none d-block text-truncate">
                    <?= e($a['prenom'] . ' ' . $a['nom']) ?>
                </a>
                <div class="small text-dark">Étudiant <?= e($a['formation']) ?> · Année <?= (int)$a['annee'] ?></div>
            </div>
            <span class="bb-circle-btn rounded-circle d-inline-flex align-items-center justify-content-center flex-shrink-0" aria-hidden="true">
                <img src="assets/icons/chevron-right.svg" alt="" width="18" height="18">
            </span>
        </div>

        <hr class="my-3 opacity-25">

        <div class="d-flex flex-column gap-2 small text-dark">
            <?php if (!empty($a['bio'])): ?>
                <p class="mb-1"><?= nl2br(e($a['bio'])) ?></p>
            <?php endif; ?>

            <div>
                <strong class="bb-label">Véhicule :</strong>
                <span><?= e($a['vehicule'] ?: 'Non précisé') ?></span>
            </div>

            <?php if ($u !== null): ?>
                <div>
                    <strong class="bb-label">Email :</strong>
                    <a href="mailto:<?= e($a['email']) ?>" class="position-relative z-2 link-primary text-decoration-underline"><?= e($a['email']) ?></a>
                </div>
                <div>
                    <strong class="bb-label">Téléphone :</strong>
                    <?php if (!empty($a['telephone'])): ?>
                        <a href="tel:<?= e($a['telephone']) ?>" class="position-relative z-2 link-primary text-decoration-underline"><?= e($a['telephone']) ?></a>
                    <?php else: ?>
                        <span class="text-muted">Non communiqué</span>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <div class="text-muted">
                    Connectez-vous pour voir l'email et le téléphone.
                    <a href="connexion.php" class="position-relative z-2 link-primary fw-semibold text-decoration-underline">Se connecter</a>
                </div>
            <?php endif; ?>

            <div class="small text-primary fw-medium pt-1">Voir le profil et ses autres trajets &rsaquo;</div>
        </div>
    </div>
    <?php
}

if ($a) {
    $head_extra = '<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.css">';
    $scripts = ['https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.js', 'js/carte.js'];
}

require 'php/entete.php';
?>

<h1 class="text-center text-lg-start mb-2">Fiche trajet</h1>
<div class="mb-3">
    <a href="<?= e($retour_url) ?>" class="text-white text-decoration-none d-inline-flex align-items-center gap-1">&lsaquo; Retour</a>
</div>

<?php if (!$a): ?>
    <div class="alert alert-warning" role="alert">Annonce introuvable.</div>
    <a href="index.php" class="btn btn-bb-primary">Retour à l'accueil</a>
<?php else: ?>
    <?php
    $lieux = [
        ['libelle' => $a['depart_libelle'],  'lat' => $a['depart_lat'],  'lon' => $a['depart_lon']],
        ['libelle' => $a['arrivee_libelle'], 'lat' => $a['arrivee_lat'], 'lon' => $a['arrivee_lon']],
    ];
    $lieux_json = e(json_encode($lieux, JSON_UNESCAPED_UNICODE));
    $places = (int)$a['places'];
    $max_pastilles = max(5, $places);
    $horaires = bb_calculer_horaires_trajet($a);
    $preferences = bb_infos_preferences($a);
    $jours_labels = [
        'lun' => 'Lun',
        'mar' => 'Mar',
        'mer' => 'Mer',
        'jeu' => 'Jeu',
        'ven' => 'Ven',
        'sam' => 'Sam',
        'dim' => 'Dim',
    ];
    $jours_actifs = array_filter(array_map('trim', explode(',', strtolower((string)$a['jours_semaine']))));
    ?>

    <div class="row g-4 align-items-start">
        <!-- Colonne gauche : carte interactive + carte conducteur desktop (même largeur) -->
        <div class="col-12 col-lg-6">
            <div class="px-3 px-lg-0">
                <div id="carte"
                     class="bb-map-box w-100"
                     style="min-height: 276px;"
                     data-lieux="<?= $lieux_json ?>"
                     <?= $horaires['a_heure_arrivee'] ? '' : 'data-gps-route="1" data-heure-depart="' . e($horaires['heure_dep']) . '"' ?>></div>
            </div>

            <div class="d-none d-lg-block mt-4">
                <?php bb_afficher_carte_conducteur($a, $u); ?>
            </div>
        </div>

        <!-- Colonne droite : informations du trajet -->
        <div class="col-12 col-lg-6 d-flex flex-column gap-3">
            <!-- Départ / Durée & Distance / Arrivée -->
            <div class="bb-panel p-3 p-lg-4">
                <div class="d-flex flex-wrap justify-content-center gap-2 mb-3">
                    <?php if ($a['aller_retour']): ?>
                        <span class="badge rounded-pill bb-ribbon-ar px-3 py-2">
                            Aller-retour &middot; Retour <?= e(substr($a['heure_retour'], 0, 5)) ?><?php if (!empty($a['heure_retour_arrivee'])): ?> · Arrivée <?= e(substr($a['heure_retour_arrivee'], 0, 5)) ?><?php endif; ?>
                        </span>
                    <?php else: ?>
                        <span class="badge rounded-pill bb-ribbon-simple px-3 py-2">Aller simple</span>
                    <?php endif; ?>
                    <?php if (!empty($a['masquee'])): ?>
                        <span class="badge rounded-pill text-bg-warning text-dark px-3 py-2">Annonce masquée</span>
                    <?php endif; ?>
                </div>

                <div class="bb-route-grid">
                    <!-- Ligne 1 : Titres Départ / Arrivée -->
                    <h2 class="mb-0 text-start">Départ</h2>
                    <div aria-hidden="true"></div>
                    <h2 class="mb-0 text-end">Arrivée</h2>

                    <!-- Ligne 2 : Heures + Durée -->
                    <div class="fw-semibold text-white fs-5 text-start align-self-center"><?= e($horaires['heure_dep']) ?></div>
                    <div class="text-center align-self-center px-1 px-lg-2">
                        <div class="d-inline-flex align-items-center gap-2">
                            <span class="bb-route-line d-none d-sm-inline-block" aria-hidden="true"></span>
                            <span class="bb-time-accent fw-semibold small text-nowrap js-duree-trajet"><?= e($horaires['duree_texte']) ?></span>
                            <span class="bb-route-line d-none d-sm-inline-block" aria-hidden="true"></span>
                        </div>
                    </div>
                    <div class="fw-semibold text-white fs-5 text-end align-self-center js-heure-arrivee"><?= e($horaires['heure_arr']) ?></div>

                    <!-- Ligne 3 : Lieux + Distance -->
                    <div class="bb-city-title text-white text-start text-break"><?= e($a['depart_libelle']) ?></div>
                    <div class="small text-white-50 text-center text-nowrap px-1 px-lg-2 js-distance-trajet"><?= e($horaires['distance_texte']) ?></div>
                    <div class="bb-city-title text-white text-end text-break"><?= e($a['arrivee_libelle']) ?></div>
                </div>
            </div>

            <!-- Fréquence & jours de la semaine -->
            <div class="bb-panel p-3 px-lg-4">
                <?php if ($a['regulier']): ?>
                    <div class="d-flex flex-wrap align-items-center justify-content-center justify-content-lg-between gap-2 mb-3">
                        <span class="badge rounded-pill text-bg-primary">Régulier</span>
                        <?php if (!empty($a['date_fin'])): ?>
                            <span class="small bb-time-accent">Jusqu'au <?= e(bb_formater_date_fr($a['date_fin'])) ?></span>
                        <?php endif; ?>
                    </div>
                    <div class="bb-days-grid" role="group" aria-label="Jours de la semaine">
                        <?php foreach (JOURS as $jour): ?>
                            <?php
                            $est_actif = in_array($jour, $jours_actifs, true);
                            $jour_libelle = $jours_labels[$jour] ?? ucfirst($jour);
                            ?>
                            <div class="bb-day-pill d-flex flex-column align-items-center justify-content-center text-center gap-1<?= $est_actif ? ' active' : '' ?>"
                                 aria-label="<?= e($jour_libelle . ' : ' . ($est_actif ? 'inclus' : 'non inclus')) ?>">
                                <span><?= e($jour_libelle) ?></span>
                                <?php if ($est_actif): ?>
                                    <img src="assets/icons/check.svg" alt="Inclus" width="12" height="12">
                                <?php else: ?>
                                    <span aria-hidden="true">&mdash;</span>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="d-flex flex-wrap align-items-center justify-content-center justify-content-lg-start gap-2">
                        <span class="badge rounded-pill text-bg-secondary">Ponctuel</span>
                        <span class="bb-time-accent fw-semibold">Le <?= e(bb_formater_date_fr($a['date'])) ?></span>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Nombre de places -->
            <div class="bb-panel p-3 px-lg-4">
                <div class="d-flex flex-wrap align-items-center justify-content-center justify-content-lg-between gap-2 mb-3">
                    <div class="bb-label fw-semibold">Nombre de places</div>
                    <?php if ($places <= 0): ?>
                        <span class="badge rounded-pill text-bg-danger">Complet</span>
                    <?php endif; ?>
                </div>
                <div class="bb-places-grid" role="group" aria-label="Nombre de places disponibles">
                    <?php for ($i = 1; $i <= $max_pastilles; $i++): ?>
                        <?php $est_active = ($i === $places); ?>
                        <div class="bb-day-pill d-flex flex-column align-items-center justify-content-center text-center gap-1<?= $est_active ? ' active' : '' ?>"
                             aria-label="<?= $i ?> place<?= $i > 1 ? 's' : '' ?><?= $est_active ? ' (sélectionné)' : '' ?>">
                            <span><?= $i ?></span>
                            <?php if ($est_active): ?>
                                <img src="assets/icons/check.svg" alt="Sélectionné" width="12" height="12">
                            <?php else: ?>
                                <span aria-hidden="true">&mdash;</span>
                            <?php endif; ?>
                        </div>
                    <?php endfor; ?>
                </div>
            </div>

            <!-- Infos / Préférences (panneaux SVG) -->
            <div class="d-flex flex-column flex-lg-row align-items-center align-items-lg-start gap-2 gap-lg-3">
                <div class="bb-label fw-semibold text-nowrap pt-lg-2">Infos</div>
                <div class="bb-infos-box d-flex flex-wrap justify-content-center justify-content-lg-start gap-3">
                    <?php foreach ($preferences as $pref): ?>
                        <div class="bb-pref-sign d-flex flex-column align-items-center text-center gap-1" title="<?= e($pref['titre']) ?>">
                            <img src="<?= e($pref['image']) ?>" alt="<?= e($pref['titre']) ?>" width="48" height="48">
                            <span class="small text-white lh-sm"><?= e($pref['libelle']) ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Véhicule -->
            <div class="text-center text-lg-start">
                <div class="bb-label fw-semibold mb-2">Véhicule</div>
                <div class="bb-panel px-3 py-2 text-white">
                    <?= e($a['vehicule'] ?: 'Non précisé') ?>
                </div>
            </div>

            <!-- Description -->
            <div class="text-center text-lg-start">
                <div class="bb-label fw-semibold mb-2">Description</div>
                <div class="bg-white text-dark text-start rounded-2 p-3 border" style="min-height: 80px;">
                    <?php if (!empty($a['message'])): ?>
                        <p class="mb-0"><?= nl2br(e($a['message'])) ?></p>
                    <?php else: ?>
                        <p class="mb-0 text-muted">Aucune description fournie.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Carte conducteur Mobile -->
        <div class="col-12 d-lg-none">
            <?php bb_afficher_carte_conducteur($a, $u); ?>
        </div>
    </div>
<?php endif; ?>

<?php require 'php/pied.php'; ?>
