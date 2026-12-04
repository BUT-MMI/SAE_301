<?php
/**
 * Page pour afficher la fiche complète d'une annonce.
 *
 * On arrive à cette page après avoir cliqué sur le résultat d'une recherche dans resultats.php
 * ou sur une des annonces affichées dans index.php.
 * Pour afficher la carte interactive, on utilise un attribut data-lieux qui est lu par js/carte.js.
 */
require_once 'secret.php';
require_once 'config.php';

$titre = 'BlaBlamU - Fiche trajet';
$pdo = getPDO();

$id = isset($_GET['id']) && ctype_digit((string)$_GET['id']) ? (int)$_GET['id'] : 0;
$a = false;
if ($id > 0) {
    $st = $pdo->prepare('SELECT a.*, l1.libelle AS depart_libelle, l2.libelle AS arrivee_libelle,
                                l1.latitude AS depart_lat, l1.longitude AS depart_lon,
                                l2.latitude AS arrivee_lat, l2.longitude AS arrivee_lon,
                                u.prenom, u.nom, u.formation, u.annee, u.email, u.telephone, u.avatar, u.bio
                         FROM annonces a
                         JOIN lieux l1 ON l1.id = a.depart
                         JOIN lieux l2 ON l2.id = a.arrivee
                         JOIN utilisateurs u ON u.id = a.id_conducteur
                         WHERE a.id = :id');
    $st->execute([':id' => $id]);
    $a = $st->fetch();
}

// Lien de retour sûr vers la page précédente (résultats, accueil ou mes annonces)
$retour_url = 'index.php';
if (!empty($_SERVER['HTTP_REFERER'])) {
    $ref = parse_url($_SERVER['HTTP_REFERER']);
    $host = $_SERVER['HTTP_HOST'] ?? '';
    $path = $ref['path'] ?? '';
    if (($ref['host'] ?? '') === $host && preg_match('#/(index|resultats|mes-annonces)\.php$#', $path)) {
        $retour_url = basename($path) . (!empty($ref['query']) ? '?' . $ref['query'] : '');
    }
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
    ?>

    <div class="row g-4 align-items-start">
        <!-- Colonne gauche : carte interactive + carte conducteur desktop -->
        <div class="col-12 col-lg-6">
            <div class="px-3 px-lg-0">
                <div id="carte" class="bb-map-box w-100" style="min-height: 276px;" data-lieux="<?= $lieux_json ?>"></div>
            </div>

            <div class="d-none d-lg-flex justify-content-center mt-4">
                <button type="button"
                        class="card bb-card bb-card-interactive p-3 w-100 text-start"
                        style="max-width: 360px;"
                        data-bs-toggle="modal"
                        data-bs-target="#modalContactConducteur">
                    <span class="d-flex align-items-center gap-3">
                        <img src="assets/img/<?= e($a['avatar']) ?>"
                             alt="<?= e($a['prenom'] . ' ' . $a['nom']) ?>"
                             width="64"
                             height="64"
                             class="rounded-circle object-fit-cover border flex-shrink-0">
                        <span class="flex-grow-1 min-w-0">
                            <span class="d-block fw-semibold text-dark text-truncate"><?= e($a['prenom'] . ' ' . $a['nom']) ?></span>
                            <span class="d-block small text-dark">Étudiant <?= e($a['formation']) ?> <?= (int)$a['annee'] ?></span>
                        </span>
                        <span class="bb-circle-btn rounded-circle d-inline-flex align-items-center justify-content-center flex-shrink-0" aria-hidden="true">
                            <img src="assets/icons/chevron-right.svg" alt="" width="18" height="18">
                        </span>
                    </span>
                </button>
            </div>
        </div>

        <!-- Colonne droite : informations du trajet -->
        <div class="col-12 col-lg-6 d-flex flex-column gap-3">
            <!-- Départ / Arrivée -->
            <div class="bb-panel p-3 p-lg-4">
                <div class="row g-3 text-center text-lg-start">
                    <div class="col-6">
                        <h2 class="mb-2">Départ</h2>
                        <div class="bb-city-title text-white"><?= e($a['depart_libelle']) ?></div>
                    </div>
                    <div class="col-6">
                        <h2 class="mb-2">Arrivée</h2>
                        <div class="bb-city-title text-white"><?= e($a['arrivee_libelle']) ?></div>
                    </div>
                </div>
            </div>

            <!-- Horaires & fréquence -->
            <div class="bb-panel p-3 px-lg-4">
                <div class="d-flex flex-wrap align-items-center justify-content-center justify-content-lg-start gap-2 bb-time-accent">
                    <span class="fw-semibold"><?= e(substr($a['heure'], 0, 5)) ?></span>
                    <span aria-hidden="true">&rarr;</span>
                    <?php if ($a['regulier']): ?>
                        <span><?= e(str_replace(',', ', ', $a['jours_semaine'])) ?> (jusqu'au <?= e($a['date_fin']) ?>)</span>
                    <?php else: ?>
                        <span>Le <?= e($a['date']) ?></span>
                    <?php endif; ?>
                    <?php if ($a['aller_retour']): ?>
                        <span aria-hidden="true">&rarr;</span>
                        <span>Retour <?= e(substr($a['heure_retour'], 0, 5)) ?></span>
                    <?php endif; ?>
                </div>
                <div class="d-flex flex-wrap justify-content-center justify-content-lg-start gap-2 mt-2">
                    <?php if ($a['regulier']): ?>
                        <span class="badge rounded-pill text-bg-primary">Régulier</span>
                    <?php else: ?>
                        <span class="badge rounded-pill text-bg-secondary">Ponctuel</span>
                    <?php endif; ?>
                    <?php if ($a['aller_retour']): ?>
                        <span class="badge rounded-pill bg-primary-subtle text-dark">Aller-retour</span>
                    <?php endif; ?>
                    <?php if (!empty($a['vehicule'])): ?>
                        <span class="badge rounded-pill bg-light text-dark"><?= e($a['vehicule']) ?></span>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Nombre de places -->
            <div class="text-center text-lg-start">
                <div class="bb-label fw-semibold mb-2">Nombre de place</div>
                <div class="d-inline-flex flex-wrap justify-content-center justify-content-lg-start align-items-center gap-2">
                    <?php for ($i = 1; $i <= $max_pastilles; $i++): ?>
                        <span class="bb-place-pill<?= $i === $places ? ' active' : '' ?>"><?= $i ?></span>
                    <?php endfor; ?>
                    <?php if ($places <= 0): ?>
                        <span class="badge text-bg-danger ms-1">Complet</span>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Infos / Préférences -->
            <div class="d-flex flex-column flex-lg-row align-items-center align-items-lg-start gap-2 gap-lg-3">
                <div class="bb-label fw-semibold text-nowrap">Infos</div>
                <div class="bb-infos-box d-flex flex-wrap justify-content-center justify-content-lg-start gap-3">
                    <?php foreach (PREFERENCES as $cle => $libelle): ?>
                        <div class="d-inline-flex align-items-center gap-2 text-white">
                            <span class="bb-check-box<?= $a[$cle] ? ' is-checked' : '' ?>" aria-hidden="true">
                                <?php if ($a[$cle]): ?>
                                    <img src="assets/icons/check.svg" alt="" width="12" height="12">
                                <?php endif; ?>
                            </span>
                            <span><?= e($libelle) ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Description -->
            <div class="bg-white text-dark rounded-2 p-3 border" style="min-height: 80px;">
                <?php if (!empty($a['message'])): ?>
                    <p class="mb-0"><?= nl2br(e($a['message'])) ?></p>
                <?php else: ?>
                    <p class="mb-0 text-muted">Aucune description fournie.</p>
                <?php endif; ?>
                <?php if (!empty($a['vehicule'])): ?>
                    <p class="small text-muted mb-0 mt-2">Véhicule : <?= e($a['vehicule']) ?></p>
                <?php endif; ?>
            </div>
        </div>

        <!-- Carte conducteur Mobile -->
        <div class="col-12 d-lg-none">
            <button type="button"
                    class="card bb-card bb-card-interactive p-3 w-100 text-start"
                    data-bs-toggle="modal"
                    data-bs-target="#modalContactConducteur">
                <span class="d-flex align-items-center gap-3">
                    <img src="assets/img/<?= e($a['avatar']) ?>"
                         alt="<?= e($a['prenom'] . ' ' . $a['nom']) ?>"
                         width="64"
                         height="64"
                         class="rounded-circle object-fit-cover border flex-shrink-0">
                    <span class="flex-grow-1 min-w-0">
                        <span class="d-block fw-semibold text-dark text-truncate"><?= e($a['prenom'] . ' ' . $a['nom']) ?></span>
                        <span class="d-block small text-dark">Étudiant <?= e($a['formation']) ?> <?= (int)$a['annee'] ?></span>
                    </span>
                    <span class="bb-circle-btn rounded-circle d-inline-flex align-items-center justify-content-center flex-shrink-0" aria-hidden="true">
                        <img src="assets/icons/chevron-right.svg" alt="" width="18" height="18">
                    </span>
                </span>
            </button>
        </div>
    </div>

    <!-- Modale Contact Conducteur -->
    <div class="modal fade" id="modalContactConducteur" tabindex="-1" aria-labelledby="modalContactConducteurLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content bb-modal">
                <div class="modal-header border-primary border-opacity-25">
                    <div class="d-flex align-items-center gap-3">
                        <img src="assets/img/<?= e($a['avatar']) ?>"
                             alt="<?= e($a['prenom'] . ' ' . $a['nom']) ?>"
                             width="48"
                             height="48"
                             class="rounded-circle object-fit-cover border flex-shrink-0">
                        <div>
                            <h5 class="modal-title mb-0" id="modalContactConducteurLabel"><?= e($a['prenom'] . ' ' . $a['nom']) ?></h5>
                            <div class="small text-secondary">Étudiant <?= e($a['formation']) ?> · Année <?= (int)$a['annee'] ?></div>
                        </div>
                    </div>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Fermer"></button>
                </div>
                <div class="modal-body d-flex flex-column gap-2">
                    <?php if (!empty($a['bio'])): ?>
                        <p class="mb-2"><?= nl2br(e($a['bio'])) ?></p>
                    <?php endif; ?>
                    <div>
                        <strong class="bb-label">Véhicule :</strong>
                        <span><?= e($a['vehicule'] ?: 'Non précisé') ?></span>
                    </div>
                    <div>
                        <strong class="bb-label">Email :</strong>
                        <?php if ($a['afficher_email']): ?>
                            <a href="mailto:<?= e($a['email']) ?>" class="link-light text-decoration-underline"><?= e($a['email']) ?></a>
                        <?php else: ?>
                            <span>Non communiqué</span>
                        <?php endif; ?>
                    </div>
                    <div>
                        <strong class="bb-label">Téléphone :</strong>
                        <?php if ($a['afficher_telephone'] && !empty($a['telephone'])): ?>
                            <a href="tel:<?= e($a['telephone']) ?>" class="link-light text-decoration-underline"><?= e($a['telephone']) ?></a>
                        <?php else: ?>
                            <span>Non communiqué</span>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="modal-footer border-primary border-opacity-25">
                    <button type="button" class="btn btn-outline-light" data-bs-dismiss="modal">Fermer</button>
                    <?php if ($a['afficher_email']): ?>
                        <a href="mailto:<?= e($a['email']) ?>" class="btn btn-bb-primary">Envoyer un email</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>

<?php require 'php/pied.php'; ?>
