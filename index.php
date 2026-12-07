<?php
/**
 * Page d'accueil avec formulaire de recherche d'un trajet, exemples de POI
 * et liste des derniers trajets publiés.
 *
 * On arrive à cette page en cliquant sur un lien ou depuis resultats.php si on
 * veut changer les critères de recherche. Dans ce dernier cas, on préremplit
 * le formulaire.
 */
require_once 'secret.php';
require_once 'config.php';

// Titre de la page, utilisé dans php/entete.php
$titre = 'BlaBlamU - Accueil';
// L'utilisateur connecté, ou null
$u = utilisateur_connecte();
// Liste de lieux dans la base de données
$pdo = getPDO();
$lieux = $pdo->query('SELECT id, libelle, latitude, longitude FROM lieux ORDER BY libelle')->fetchAll();
$lieux_json = e(json_encode($lieux, JSON_UNESCAPED_UNICODE));

$d = [
    'depart_id' => $_GET['depart_id'] ?? '',
    'depart_libelle' => $_GET['depart_libelle'] ?? '',
    'depart_lat' => $_GET['depart_lat'] ?? '',
    'depart_lon' => $_GET['depart_lon'] ?? '',
    'arrivee_id' => $_GET['arrivee_id'] ?? '',
    'arrivee_libelle' => $_GET['arrivee_libelle'] ?? '',
    'arrivee_lat' => $_GET['arrivee_lat'] ?? '',
    'arrivee_lon' => $_GET['arrivee_lon'] ?? '',
    'date' => $_GET['date'] ?? date('Y-m-d'),
    'heure' => $_GET['heure'] ?? '07:00',
];

// Pré-remplissage du champ texte si seul un ID POI a été transmis depuis resultats.php
$depart_val = $d['depart_libelle'];
if ($depart_val === '' && ctype_digit((string)$d['depart_id'])) {
    $depart_val = (string)(nom_lieu($pdo, (int)$d['depart_id']) ?: '');
}
$arrivee_val = $d['arrivee_libelle'];
if ($arrivee_val === '' && ctype_digit((string)$d['arrivee_id'])) {
    $arrivee_val = (string)(nom_lieu($pdo, (int)$d['arrivee_id']) ?: '');
}

// Retrouver une valeur dans $_GET ou une valeur par défaut sinon
function get($cle, $defaut = "") {
    if (isset($_GET[$cle])) {
        return e($_GET[$cle]);
    }
    return e($defaut);
}

// 4 Points d'intérêt prédéfinis (table `lieux` de sql/schema.sql)
$pois = [
    ['id' => 1, 'libelle' => 'IUT', 'label' => 'IUT'],
    ['id' => 2, 'libelle' => 'Gare', 'label' => 'Gare'],
    ['id' => 4, 'libelle' => 'Resto U', 'label' => 'Resto U (Crous)'],
    ['id' => 3, 'libelle' => 'Centre-ville', 'label' => 'Centre-ville'],
];

// 4 cartes Exemples de trajet (ordre & libellés de la maquette Mobile)
$exemples = [
    ['id' => 1, 'libelle' => 'IUT', 'titre' => 'IUT', 'image' => 'assets/img/bb_iut.jpg', 'icone' => 'assets/img/graduation-cap-solid-full.svg'],
    ['id' => 4, 'libelle' => 'Resto U', 'titre' => 'Resto Universitaire', 'image' => 'assets/img/bb_ru.jpg', 'icone' => 'assets/img/bowl-food-solid-full.svg'],
    ['id' => 2, 'libelle' => 'Gare', 'titre' => 'Gare', 'image' => 'assets/img/bb_gare.png', 'icone' => 'assets/img/train-solid-full.svg'],
    ['id' => 3, 'libelle' => 'Centre-ville', 'titre' => 'Centre Ville', 'image' => 'assets/img/bb_centre_ville.jpg', 'icone' => 'assets/img/map-regular-full.svg'],
];

function estimer_duree_minutes($lat1, $lon1, $lat2, $lon2) {
    $toRad = M_PI / 180;
    $dLat = ((float)$lat2 - (float)$lat1) * $toRad;
    $dLon = ((float)$lon2 - (float)$lon1) * $toRad;
    $a = sin($dLat / 2) ** 2 + cos((float)$lat1 * $toRad) * cos((float)$lat2 * $toRad) * sin($dLon / 2) ** 2;
    $km = 6371 * 2 * asin(min(1.0, sqrt($a))) * 1.25;
    $vitesse = $km < 8 ? 28.0 : ($km < 30 ? 60.0 : 80.0);
    return max(5, (int)round(($km / $vitesse) * 60));
}

function formater_duree($minutes) {
    $minutes = max(1, (int)$minutes);
    if ($minutes < 60) {
        return $minutes . ' min';
    }
    $h = intdiv($minutes, 60);
    $m = $minutes % 60;
    return $h . 'h' . ($m > 0 ? str_pad((string)$m, 2, '0', STR_PAD_LEFT) : '');
}

function ajouter_minutes_heure($heure_sql, $minutes) {
    $parts = explode(':', (string)$heure_sql);
    $total = ((int)($parts[0] ?? 0)) * 60 + ((int)($parts[1] ?? 0)) + (int)$minutes;
    $total = (($total % 1440) + 1440) % 1440;
    return sprintf('%02d:%02d', intdiv($total, 60), $total % 60);
}

// Derniers trajets publiés
$sql = "SELECT a.*, l1.libelle AS depart_libelle, l2.libelle AS arrivee_libelle,
               l1.latitude AS depart_lat, l1.longitude AS depart_lon,
               l2.latitude AS arrivee_lat, l2.longitude AS arrivee_lon,
               u.prenom, u.formation, u.annee, u.avatar
        FROM annonces a
        JOIN lieux l1 ON l1.id = a.depart
        JOIN lieux l2 ON l2.id = a.arrivee
        JOIN utilisateurs u ON u.id = a.id_conducteur
        ORDER BY a.id DESC
        LIMIT 10";
$resultats = $pdo->query($sql)->fetchAll();

$scripts = ['js/accueil.js'];

require 'php/entete.php';
?>

<h1 class="text-center text-lg-start mb-4">Bienvenue</h1>

<form method="get" action="resultats.php" id="form-recherche" class="mb-5" data-lieux="<?= $lieux_json ?>">
    <div class="bb-search-panel">
        <div class="row g-3 align-items-end">
            <!-- Bloc Itinéraire (regroupé sur mobile, 2 champs séparés sur desktop) -->
            <div class="col-12 col-lg-6">
                <div class="bb-itinerary-group d-flex d-lg-block align-items-center gap-2 px-3 py-1 px-lg-0 py-lg-0">
                    <div class="row g-0 g-lg-3 align-items-center align-items-lg-end flex-grow-1">
                        <!-- Départ -->
                        <div class="col-12 col-lg-6">
                            <label for="depart_libelle" class="form-label bb-label d-none d-lg-block mb-1">Point de départ</label>
                            <div class="bb-location-field bb-location-depart position-relative d-flex align-items-center gap-2 ps-lg-3 pe-lg-1 pb-1 pb-lg-0 mb-1 mb-lg-0">
                                <input type="hidden" name="depart_id" id="depart_id" value="<?= e($d['depart_id']) ?>">
                                <input type="hidden" name="depart_lat" id="depart_lat" value="<?= e($d['depart_lat']) ?>">
                                <input type="hidden" name="depart_lon" id="depart_lon" value="<?= e($d['depart_lon']) ?>">
                                <input type="text"
                                       class="form-control border-0 shadow-none bg-transparent px-0 bb-location-input"
                                       name="depart_libelle"
                                       id="depart_libelle"
                                       autocomplete="off"
                                       placeholder="Point de départ"
                                       aria-label="Point de départ"
                                       value="<?= e($depart_val) ?>">
                                <div class="dropdown">
                                    <button class="btn rounded-circle border-0 p-0 d-inline-flex align-items-center justify-content-center flex-shrink-0 bb-poi-btn"
                                            type="button"
                                            data-bs-toggle="dropdown"
                                            aria-expanded="false"
                                            aria-label="Choisir un point d'intérêt de départ"
                                            title="Points d'intérêt">
                                        <img src="assets/icons/geo-alt-fill.svg" alt="" width="16" height="16" aria-hidden="true">
                                    </button>
                                    <ul class="dropdown-menu dropdown-menu-end">
                                        <li>
                                            <button type="button" class="dropdown-item fw-semibold" id="btn-plus-proche">
                                                Le plus proche de moi
                                            </button>
                                        </li>
                                        <li><hr class="dropdown-divider"></li>
                                        <?php foreach ($pois as $poi): ?>
                                            <li>
                                                <button type="button"
                                                        class="dropdown-item"
                                                        data-poi-target="depart"
                                                        data-poi-id="<?= (int)$poi['id'] ?>"
                                                        data-poi-libelle="<?= e($poi['libelle']) ?>">
                                                    <?= e($poi['label']) ?>
                                                </button>
                                            </li>
                                        <?php endforeach; ?>
                                    </ul>
                                </div>
                                <ul class="dropdown-menu w-100 bb-autocomplete-menu" id="suggestions-depart" aria-label="Suggestions de départ"></ul>
                            </div>
                        </div>

                        <!-- Arrivée -->
                        <div class="col-12 col-lg-6">
                            <label for="arrivee_libelle" class="form-label bb-label d-none d-lg-block mb-1">Point d'arrivée</label>
                            <div class="bb-location-field position-relative d-flex align-items-center gap-2 ps-lg-3 pe-lg-1">
                                <input type="hidden" name="arrivee_id" id="arrivee_id" value="<?= e($d['arrivee_id']) ?>">
                                <input type="hidden" name="arrivee_lat" id="arrivee_lat" value="<?= e($d['arrivee_lat']) ?>">
                                <input type="hidden" name="arrivee_lon" id="arrivee_lon" value="<?= e($d['arrivee_lon']) ?>">
                                <input type="text"
                                       class="form-control border-0 shadow-none bg-transparent px-0 bb-location-input"
                                       name="arrivee_libelle"
                                       id="arrivee_libelle"
                                       autocomplete="off"
                                       placeholder="Point d'arrivée"
                                       aria-label="Point d'arrivée"
                                       value="<?= e($arrivee_val) ?>">
                                <div class="dropdown">
                                    <button class="btn rounded-circle border-0 p-0 d-inline-flex align-items-center justify-content-center flex-shrink-0 bb-poi-btn"
                                            type="button"
                                            data-bs-toggle="dropdown"
                                            aria-expanded="false"
                                            aria-label="Choisir un point d'intérêt d'arrivée"
                                            title="Points d'intérêt">
                                        <img src="assets/icons/geo-alt-fill.svg" alt="" width="16" height="16" aria-hidden="true">
                                    </button>
                                    <ul class="dropdown-menu dropdown-menu-end">
                                        <?php foreach ($pois as $poi): ?>
                                            <li>
                                                <button type="button"
                                                        class="dropdown-item"
                                                        data-poi-target="arrivee"
                                                        data-poi-id="<?= (int)$poi['id'] ?>"
                                                        data-poi-libelle="<?= e($poi['libelle']) ?>">
                                                    <?= e($poi['label']) ?>
                                                </button>
                                            </li>
                                        <?php endforeach; ?>
                                    </ul>
                                </div>
                                <ul class="dropdown-menu w-100 bb-autocomplete-menu" id="suggestions-arrivee" aria-label="Suggestions d'arrivée"></ul>
                            </div>
                        </div>
                    </div>

                    <button type="button"
                            class="btn rounded-circle border-0 p-0 d-inline-flex d-lg-none align-items-center justify-content-center flex-shrink-0 bb-invert-btn"
                            id="btn-inverser"
                            aria-label="Inverser départ et arrivée"
                            title="Inverser départ et arrivée">
                        <img src="assets/icons/arrow-down-up.svg" alt="" width="20" height="20" aria-hidden="true">
                    </button>
                </div>
            </div>

            <!-- Date et heure -->
            <div class="col-11 col-sm-7 col-lg-3">
                <label for="date" class="form-label bb-label d-none d-lg-block mb-1">Partir :</label>
                <div class="bb-datetime-field d-flex align-items-center gap-1 px-2">
                    <span class="text-secondary d-inline-flex d-lg-none flex-shrink-0 me-1" aria-hidden="true">
                        <img src="assets/icons/calendar4.svg" alt="" width="16" height="16" aria-hidden="true">
                    </span>
                    <input type="date"
                           class="form-control border-0 shadow-none bg-transparent px-1 bb-datetime-input"
                           name="date"
                           id="date"
                           value="<?= e($d['date']) ?>"
                           aria-label="Date de départ"
                           required>
                    <input type="time"
                           class="form-control border-0 shadow-none bg-transparent px-1 w-auto bb-datetime-input"
                           name="heure"
                           id="heure"
                           value="<?= e($d['heure']) ?>"
                           aria-label="Heure de départ">
                </div>
            </div>

            <!-- Bouton Rechercher -->
            <div class="col-10 mx-auto col-lg-3 mx-lg-0 text-center">
                <button type="submit" class="btn btn-bb-primary w-100 bb-search-submit">Rechercher</button>
            </div>
        </div>
    </div>

</form>

<!-- Section Exemples de trajet (4 cartes POI) -->
<section aria-labelledby="titre-exemples" class="mb-5">
    <h2 id="titre-exemples" class="mb-3">Exemples de trajet</h2>
    <div class="row row-cols-2 row-cols-lg-4 g-3 g-lg-4">
        <?php foreach ($exemples as $ex): ?>
            <div class="col">
                <button type="button"
                        class="card bb-card bb-card-interactive bb-example-card p-0 text-start w-100 h-100 overflow-hidden d-flex flex-column"
                        data-example-poi-id="<?= (int)$ex['id'] ?>"
                        data-example-poi-libelle="<?= e($ex['libelle']) ?>">
                    <div class="bb-card-media w-100 flex-grow-1">
                        <img src="<?= e($ex['image']) ?>" alt="<?= e($ex['titre']) ?>" class="w-100 h-100 object-fit-cover d-block">
                    </div>
                    <div class="bb-example-label w-100 bg-white px-3 py-2 text-secondary-emphasis d-flex align-items-center gap-2">
                        <img src="<?= e($ex['icone']) ?>" alt="" width="18" height="18" class="flex-shrink-0" aria-hidden="true">
                        <span class="text-truncate"><?= e($ex['titre']) ?></span>
                    </div>
                </button>
            </div>
        <?php endforeach; ?>
    </div>
</section>

<!-- Section Derniers trajets -->
<section aria-labelledby="titre-derniers">
    <h2 id="titre-derniers" class="mb-3">Derniers trajets</h2>
    <?php if (empty($resultats)): ?>
        <div class="alert alert-info mb-0" role="status">
            Aucun trajet publié pour le moment.
        </div>
    <?php else: ?>
        <div class="vstack gap-2">
            <?php foreach ($resultats as $r): ?>
                <?php
                $heure_dep = substr($r['heure'], 0, 5);
                $a_heure_arrivee = !empty($r['heure_arrivee']);
                if ($a_heure_arrivee) {
                    $heure_arr = substr($r['heure_arrivee'], 0, 5);
                    [$hd, $md] = array_map('intval', explode(':', $heure_dep));
                    [$ha, $ma] = array_map('intval', explode(':', $heure_arr));
                    $diff_min = ($ha * 60 + $ma) - ($hd * 60 + $md);
                    if ($diff_min <= 0) {
                        $diff_min += 1440;
                    }
                    $duree_texte = formater_duree($diff_min);
                } else {
                    $duree_min = estimer_duree_minutes($r['depart_lat'], $r['depart_lon'], $r['arrivee_lat'], $r['arrivee_lon']);
                    $duree_texte = formater_duree($duree_min);
                    $heure_arr = ajouter_minutes_heure($r['heure'], $duree_min);
                }
                ?>
                <a href="annonce.php?id=<?= (int)$r['id'] ?>" class="card bb-card bb-card-interactive overflow-hidden p-0 text-decoration-none">
                    <div>
                        <?php if ($r['aller_retour']): ?>
                            <span class="bb-card-ribbon bb-ribbon-ar">
                                Aller-retour &middot; Retour <?= e(substr($r['heure_retour'], 0, 5)) ?>
                            </span>
                        <?php else: ?>
                            <span class="bb-card-ribbon bb-ribbon-simple">Aller simple</span>
                        <?php endif; ?>
                    </div>

                    <div class="d-flex align-items-center gap-2 gap-lg-3 px-2 px-lg-3 pt-1 pb-2">
                        <img src="assets/img/<?= e($r['avatar']) ?>"
                             alt="<?= e($r['prenom']) ?>"
                             width="44"
                             height="44"
                             class="rounded-circle object-fit-cover border flex-shrink-0">

                        <div class="vr d-lg-none align-self-stretch"></div>

                        <div class="row align-items-center g-1 g-lg-2 flex-grow-1 min-w-0">
                            <div class="col-12 col-lg-3">
                                <div class="fw-semibold text-dark text-truncate"><?= e($r['prenom']) ?></div>
                                <div class="small text-muted text-truncate"><?= e($r['formation']) ?> · Année <?= (int)$r['annee'] ?></div>
                            </div>

                            <div class="col-12 col-lg-6"<?= $a_heure_arrivee ? '' : ' data-gps-route="1" data-dep-lat="' . e($r['depart_lat']) . '" data-dep-lon="' . e($r['depart_lon']) . '" data-arr-lat="' . e($r['arrivee_lat']) . '" data-arr-lon="' . e($r['arrivee_lon']) . '" data-heure-depart="' . e($heure_dep) . '"' ?>>
                                <div class="d-flex align-items-start justify-content-between gap-2">
                                    <div class="min-w-0">
                                        <div class="fw-semibold text-dark"><?= e($heure_dep) ?></div>
                                        <div class="small text-truncate"><?= e($r['depart_libelle']) ?></div>
                                    </div>

                                    <div class="text-center flex-shrink-0 px-1 pt-1">
                                        <div class="small text-muted text-nowrap lh-1">
                                            &rarr; <span class="js-duree-trajet"><?= e($duree_texte) ?></span> &rarr;
                                        </div>
                                        <span class="badge rounded-pill bg-light text-dark border mt-1">
                                            <?= (int)$r['places'] ?> pl.
                                        </span>
                                    </div>

                                    <div class="text-end min-w-0">
                                        <div class="fw-semibold text-dark js-heure-arrivee"><?= e($heure_arr) ?></div>
                                        <div class="small text-truncate"><?= e($r['arrivee_libelle']) ?></div>
                                    </div>
                                </div>
                            </div>

                            <div class="col-12 col-lg-3 d-flex flex-wrap justify-content-lg-end gap-1">
                                <?php if ($r['regulier']): ?>
                                    <span class="badge rounded-pill text-bg-primary">Régulier</span>
                                    <span class="badge rounded-pill bg-light text-dark border text-truncate">
                                        <?= e(str_replace(',', ', ', $r['jours_semaine'])) ?>
                                    </span>
                                <?php else: ?>
                                    <span class="badge rounded-pill text-bg-secondary">Ponctuel</span>
                                    <span class="badge rounded-pill bg-light text-dark border"><?= e($r['date']) ?></span>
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

<?php require 'php/pied.php'; ?>
