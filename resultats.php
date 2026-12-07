<?php
require_once 'secret.php';
require_once 'config.php';

$titre = 'BlaBlamU - Résultats';
$pdo = getPDO();
$jours = JOURS;
$lieux = $pdo->query('SELECT id, libelle, latitude, longitude FROM lieux ORDER BY libelle')->fetchAll();
$lieux_json = e(json_encode($lieux, JSON_UNESCAPED_UNICODE));

$pois = [
    ['id' => 1, 'libelle' => 'IUT', 'label' => 'IUT'],
    ['id' => 2, 'libelle' => 'Gare', 'label' => 'Gare'],
    ['id' => 4, 'libelle' => 'Resto U', 'label' => 'Resto U (Crous)'],
    ['id' => 3, 'libelle' => 'Centre-ville', 'label' => 'Centre-ville'],
];

function geocoder_adresse($texte) {
    $url = 'https://data.geopf.fr/geocodage/search?q=' . urlencode($texte) . '&limit=1&lat=43.6766&lon=4.6278';
    $data = null;

    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 3,
            CURLOPT_CONNECTTIMEOUT => 2,
            CURLOPT_USERAGENT => 'BlaBlamU/1.0',
        ]);
        $resp = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if ($resp !== false && $code === 200) {
            $data = json_decode($resp, true);
        }
    } elseif (ini_get('allow_url_fopen')) {
        $ctx = stream_context_create(['http' => ['timeout' => 3]]);
        $resp = @file_get_contents($url, false, $ctx);
        if ($resp !== false) {
            $data = json_decode($resp, true);
        }
    }

    if (!empty($data['features'][0]['geometry']['coordinates'])) {
        $coords = $data['features'][0]['geometry']['coordinates'];
        $label = $data['features'][0]['properties']['label'] ?? $texte;
        return [
            'id' => null,
            'lat' => (float)$coords[1],
            'lon' => (float)$coords[0],
            'label' => $label,
        ];
    }
    return false;
}

/**
 * Résout un point saisi (coordonnées directes, lieu en BDD ou géocodage IGN).
 * Retourne null si vide, false si introuvable, ou ['id', 'lat', 'lon', 'label'].
 */
function resoudre_point($pdo, $texte, $id, $lat, $lon) {
    $texte = trim((string)$texte);
    $id_str = trim((string)$id);
    $lat_str = trim((string)$lat);
    $lon_str = trim((string)$lon);

    if ($texte === '' && $id_str === '' && ($lat_str === '' || $lon_str === '')) {
        return null;
    }

    if ($lat_str !== '' && $lon_str !== '' && is_numeric($lat_str) && is_numeric($lon_str)) {
        $id_val = ctype_digit($id_str) ? (int)$id_str : null;
        $label = $texte !== '' ? $texte : ($id_val ? (string)(nom_lieu($pdo, $id_val) ?: '') : 'Position GPS');
        return [
            'id' => $id_val,
            'lat' => (float)$lat_str,
            'lon' => (float)$lon_str,
            'label' => $label,
        ];
    }

    if ($texte !== '') {
        $st = $pdo->prepare('SELECT id, libelle, latitude, longitude FROM lieux WHERE libelle = :l LIMIT 1');
        $st->execute([':l' => $texte]);
        if ($r = $st->fetch()) {
            return [
                'id' => (int)$r['id'],
                'lat' => (float)$r['latitude'],
                'lon' => (float)$r['longitude'],
                'label' => $r['libelle'],
            ];
        }

        $st = $pdo->prepare('SELECT id, libelle, latitude, longitude FROM lieux WHERE libelle LIKE :l LIMIT 1');
        $st->execute([':l' => '%' . $texte . '%']);
        if ($r = $st->fetch()) {
            return [
                'id' => (int)$r['id'],
                'lat' => (float)$r['latitude'],
                'lon' => (float)$r['longitude'],
                'label' => $r['libelle'],
            ];
        }

        return geocoder_adresse($texte);
    }

    if (ctype_digit($id_str)) {
        $st = $pdo->prepare('SELECT id, libelle, latitude, longitude FROM lieux WHERE id = :id LIMIT 1');
        $st->execute([':id' => (int)$id_str]);
        if ($r = $st->fetch()) {
            return [
                'id' => (int)$r['id'],
                'lat' => (float)$r['latitude'],
                'lon' => (float)$r['longitude'],
                'label' => $r['libelle'],
            ];
        }
    }

    return false;
}

function formater_distance($km) {
    $km = (float)$km;
    if ($km < 1.0) {
        return max(10, (int)round($km * 1000 / 10) * 10) . ' m';
    }
    return str_replace('.', ',', number_format($km, 1)) . ' km';
}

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
    'heure' => $_GET['heure'] ?? '',
];

$depart_val = $d['depart_libelle'];
if ($depart_val === '' && ctype_digit((string)$d['depart_id'])) {
    $depart_val = (string)(nom_lieu($pdo, (int)$d['depart_id']) ?: '');
}
$arrivee_val = $d['arrivee_libelle'];
if ($arrivee_val === '' && ctype_digit((string)$d['arrivee_id'])) {
    $arrivee_val = (string)(nom_lieu($pdo, (int)$d['arrivee_id']) ?: '');
}

$point_depart = resoudre_point($pdo, $d['depart_libelle'], $d['depart_id'], $d['depart_lat'], $d['depart_lon']);
$point_arrivee = resoudre_point($pdo, $d['arrivee_libelle'], $d['arrivee_id'], $d['arrivee_lat'], $d['arrivee_lon']);

$erreur = '';
if ($point_depart === false) {
    $erreur = "Adresse de départ introuvable.";
} elseif ($point_arrivee === false) {
    $erreur = "Adresse d'arrivée introuvable.";
}

$par_page = 8;
$total_resultats = 0;
$total_pages = 1;
$page_courante = 1;
$resultats = [];

if (!$erreur) {
    $ts = strtotime($d['date']) ?: time();
    $date_sql = date('Y-m-d', $ts);
    $jour_sql = $jours[(int)date('N', $ts) - 1];

    $conditions = ["a.places > 0"];
    $params_where = [];

    if ($d['heure'] !== '') {
        $conditions[] = "((a.regulier = 0 AND (a.date > :date1 OR (a.date = :date2 AND a.heure >= :heure1)))
                          OR (a.regulier = 1 AND (a.date_fin > :date3 OR (a.date_fin = :date4 AND FIND_IN_SET(:jour, a.jours_semaine) > 0 AND a.heure >= :heure2))))";
        $params_where[':date1'] = $date_sql;
        $params_where[':date2'] = $date_sql;
        $params_where[':date3'] = $date_sql;
        $params_where[':date4'] = $date_sql;
        $params_where[':jour'] = $jour_sql;
        $params_where[':heure1'] = $d['heure'];
        $params_where[':heure2'] = $d['heure'];
    } else {
        $conditions[] = "((a.regulier = 0 AND a.date >= :date1)
                          OR (a.regulier = 1 AND (a.date_fin > :date2 OR (a.date_fin = :date3 AND FIND_IN_SET(:jour, a.jours_semaine) > 0))))";
        $params_where[':date1'] = $date_sql;
        $params_where[':date2'] = $date_sql;
        $params_where[':date3'] = $date_sql;
        $params_where[':jour'] = $jour_sql;
    }

    $where = implode(' AND ', $conditions);

    $st_count = $pdo->prepare("SELECT COUNT(*) FROM annonces a WHERE $where");
    $st_count->execute($params_where);
    $total_resultats = (int)$st_count->fetchColumn();

    $total_pages = max(1, (int)ceil($total_resultats / $par_page));
    $page_courante = min($total_pages, max(1, (int)($_GET['page'] ?? 1)));
    $offset = ($page_courante - 1) * $par_page;

    $params_select = $params_where;
    $params_select[':date_order'] = $date_sql;

    if ($point_depart) {
        $dist_depart_sql = "(6371 * 2 * ASIN(SQRT(LEAST(1,
            POW(SIN(RADIANS(l1.latitude - :dlat1) / 2), 2) +
            COS(RADIANS(:dlat2)) * COS(RADIANS(l1.latitude)) *
            POW(SIN(RADIANS(l1.longitude - :dlon1) / 2), 2)
        ))))";
        $params_select[':dlat1'] = $point_depart['lat'];
        $params_select[':dlat2'] = $point_depart['lat'];
        $params_select[':dlon1'] = $point_depart['lon'];
    } else {
        $dist_depart_sql = "0";
    }

    if ($point_arrivee) {
        $dist_arrivee_sql = "(6371 * 2 * ASIN(SQRT(LEAST(1,
            POW(SIN(RADIANS(l2.latitude - :alat1) / 2), 2) +
            COS(RADIANS(:alat2)) * COS(RADIANS(l2.latitude)) *
            POW(SIN(RADIANS(l2.longitude - :alon1) / 2), 2)
        ))))";
        $params_select[':alat1'] = $point_arrivee['lat'];
        $params_select[':alat2'] = $point_arrivee['lat'];
        $params_select[':alon1'] = $point_arrivee['lon'];
    } else {
        $dist_arrivee_sql = "0";
    }

    $sql = "SELECT a.*, l1.libelle AS depart_libelle, l2.libelle AS arrivee_libelle,
                   l1.latitude AS depart_lat, l1.longitude AS depart_lon,
                   l2.latitude AS arrivee_lat, l2.longitude AS arrivee_lon,
                   u.prenom, u.formation, u.annee, u.avatar,
                   $dist_depart_sql AS dist_depart,
                   $dist_arrivee_sql AS dist_arrivee
            FROM annonces a
            JOIN lieux l1 ON l1.id = a.depart
            JOIN lieux l2 ON l2.id = a.arrivee
            JOIN utilisateurs u ON u.id = a.id_conducteur
            WHERE $where
            ORDER BY ROUND(dist_depart + dist_arrivee, 2) ASC, GREATEST(a.date, :date_order) ASC, a.heure ASC
            LIMIT " . (int)$par_page . " OFFSET " . (int)$offset;
    $st = $pdo->prepare($sql);
    $st->execute($params_select);
    $resultats = $st->fetchAll();
}

function url_page($num) {
    $q = $_GET;
    $q['page'] = (int)$num;
    return 'resultats.php?' . http_build_query($q);
}

$scripts = ['js/accueil.js'];

require 'php/entete.php';
?>

<h1 class="text-center text-lg-start mb-4">Résultats</h1>

<div class="row g-4 align-items-start">
    <!-- Panneau de recherche (mobile : groupé en haut ; desktop : colonne gauche) -->
    <div class="col-12 col-lg-4 col-xl-3">
        <form method="get" action="resultats.php" id="form-recherche" data-lieux="<?= $lieux_json ?>">
            <div class="bb-search-panel">
                <div class="row g-3">
                    <div class="col-12">
                        <div class="bb-itinerary-group d-flex d-lg-block align-items-center gap-2 px-3 py-1 px-lg-0 py-lg-0">
                            <div class="row g-0 g-lg-3 flex-grow-1">
                                <!-- Départ -->
                                <div class="col-12">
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
                                <div class="col-12">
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
                    <div class="col-11 col-sm-7 col-lg-12">
                        <label for="date" class="form-label bb-label d-none d-lg-block mb-1">Partir :</label>
                        <div class="bb-datetime-field d-flex align-items-center gap-1 px-2">
                            <span class="d-inline-flex d-lg-none flex-shrink-0 me-1" aria-hidden="true">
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
                    <div class="col-10 mx-auto col-lg-12 mx-lg-0 text-center">
                        <button type="submit" class="btn btn-bb-primary w-100 bb-search-submit">Rechercher</button>
                    </div>
                </div>
            </div>
        </form>
    </div>

    <!-- Colonne droite : liste des trajets proposés -->
    <div class="col-12 col-lg-8 col-xl-9">
        <div class="d-flex flex-wrap justify-content-between align-items-baseline gap-2 mb-3">
            <h2 class="mb-0">Trajets proposés</h2>
            <?php if (!$erreur): ?>
                <span class="small text-secondary">
                    <?= ($point_depart || $point_arrivee) ? 'Triés par proximité · ' : '' ?><?= $total_resultats ?> résultat<?= $total_resultats > 1 ? 's' : '' ?>
                </span>
            <?php endif; ?>
        </div>

        <?php if ($erreur): ?>
            <div class="alert alert-danger" role="alert">
                <strong>Erreur :</strong> <?= e($erreur) ?>
            </div>
            <a href="index.php?<?= e(http_build_query($_GET)) ?>" class="btn btn-bb-primary">Modifier les critères</a>
        <?php elseif (empty($resultats)): ?>
            <div class="alert alert-info mb-3" role="status">
                Aucune annonce ne correspond à votre recherche.
            </div>
            <a href="index.php?<?= e(http_build_query($_GET)) ?>" class="btn btn-bb-primary">Modifier les critères</a>
        <?php else: ?>
            <div class="vstack gap-2">
                <?php foreach ($resultats as $r): ?>
                    <?php
                    $dist_dep = (float)$r['dist_depart'];
                    $dist_arr = (float)$r['dist_arrivee'];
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
                                            <?php if ($point_depart): ?>
                                                <div class="mt-1">
                                                    <?php if ($dist_dep < 0.2): ?>
                                                        <span class="badge rounded-pill text-bg-success">Exact</span>
                                                    <?php else: ?>
                                                        <span class="badge rounded-pill bg-warning-subtle text-dark border">à <?= e(formater_distance($dist_dep)) ?></span>
                                                    <?php endif; ?>
                                                </div>
                                            <?php endif; ?>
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
                                            <?php if ($point_arrivee): ?>
                                                <div class="mt-1">
                                                    <?php if ($dist_arr < 0.2): ?>
                                                        <span class="badge rounded-pill text-bg-success">Exact</span>
                                                    <?php else: ?>
                                                        <span class="badge rounded-pill bg-warning-subtle text-dark border">à <?= e(formater_distance($dist_arr)) ?></span>
                                                    <?php endif; ?>
                                                </div>
                                            <?php endif; ?>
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

            <?php if ($total_resultats > 0): ?>
                <nav aria-label="Pagination des résultats" class="mt-4 d-flex justify-content-center">
                    <ul class="pagination bb-pagination mb-0 gap-1">
                        <li class="page-item<?= $page_courante <= 1 ? ' disabled' : '' ?>">
                            <a class="page-link" href="<?= $page_courante <= 1 ? '#' : e(url_page($page_courante - 1)) ?>" aria-label="Précédent">&lsaquo;</a>
                        </li>
                        <?php for ($p = 1; $p <= $total_pages; $p++): ?>
                            <li class="page-item<?= $p === $page_courante ? ' active' : '' ?>">
                                <a class="page-link" href="<?= e(url_page($p)) ?>"><?= $p ?></a>
                            </li>
                        <?php endfor; ?>
                        <li class="page-item<?= $page_courante >= $total_pages ? ' disabled' : '' ?>">
                            <a class="page-link" href="<?= $page_courante >= $total_pages ? '#' : e(url_page($page_courante + 1)) ?>" aria-label="Suivant">&rsaquo;</a>
                        </li>
                    </ul>
                </nav>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</div>

<?php require 'php/pied.php'; ?>
