<?php
/**
 * Page des résultats de recherche.
 *
 * Reçoit les critères en GET (départ, arrivée, date, heure, page), résout les
 * coordonnées GPS (BDD ou API Adresse IGN), filtre les trajets ponctuels et
 * réguliers compatibles avec le jour/heure demandés, trie les résultats par
 * proximité géographique (formule de Haversine en SQL) puis pagine par 8.
 */
require_once 'secret.php';
require_once 'config.php';
require_once 'php/trajet_helpers.php';

$titre = 'BlaBlamU - Résultats';
$pdo = getPDO();
$jours = JOURS;

// Liste complète des lieux BDD transmise au JS pour l'autocomplétion dans le panneau latéral
$lieux = $pdo->query('SELECT id, libelle, latitude, longitude FROM lieux ORDER BY libelle')->fetchAll();
$lieux_json = e(json_encode($lieux, JSON_UNESCAPED_UNICODE));

/**
 * Géocode une adresse textuelle libre via l'API Adresse de l'IGN (biais géographique centré sur Arles).
 * Utilise cURL si disponible (plus fiable et borné par des timeouts courts), sinon file_get_contents.
 *
 * @return array|false Tableau ['id' => null, 'lat' => float, 'lon' => float, 'label' => string] ou false
 */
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
            'lat' => (float)$coords[1], // GeoJSON place la longitude en premier : [lon, lat]
            'lon' => (float)$coords[0],
            'label' => $label,
        ];
    }
    return false;
}

/**
 * Résout un point de départ ou d'arrivée saisi par l'utilisateur par ordre de priorité :
 * 1. Coordonnées GPS déjà fournies (autocomplétion JS, « Ma position » ou pagination)
 * 2. Correspondance exacte puis partielle (`LIKE`) dans la table `lieux`
 * 3. Appel au géocodage IGN en dernier recours
 * 4. Identifiant numérique seul (ex. clic depuis un raccourci POI)
 *
 * @return array|null|false null si le champ a été laissé vide, false si l'adresse est introuvable
 */
function resoudre_point($pdo, $texte, $id, $lat, $lon) {
    $texte = trim((string)$texte);
    $id_str = trim((string)$id);
    $lat_str = trim((string)$lat);
    $lon_str = trim((string)$lon);

    if ($texte === '' && $id_str === '' && ($lat_str === '' || $lon_str === '')) {
        return null;
    }

    // Priorité 1 : coordonnées déjà présentes => pas d'appel réseau inutile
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

    // Priorité 2 : recherche en base locale puis géocodage IGN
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

    // Priorité 4 : ID POI transmis sans texte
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

// --- 1. Récupération et validation des paramètres GET ---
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

// Validation stricte du format AAAA-MM-JJ (ex. rejette 2026-02-31 ou une chaîne arbitraire)
$date_raw = trim((string)$d['date']);
$dt_valide = DateTimeImmutable::createFromFormat('Y-m-d', $date_raw);
$d['date'] = ($dt_valide instanceof DateTimeImmutable && $dt_valide->format('Y-m-d') === $date_raw)
    ? $date_raw
    : date('Y-m-d');

// Validation stricte du format HH:MM (24h)
$heure_raw = trim((string)$d['heure']);
$d['heure'] = preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $heure_raw) ? $heure_raw : '';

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

// On réinjecte les coordonnées résolues dans les champs cachés du formulaire latéral
$depart_lat_val = $point_depart ? (string)$point_depart['lat'] : (string)$d['depart_lat'];
$depart_lon_val = $point_depart ? (string)$point_depart['lon'] : (string)$d['depart_lon'];
$arrivee_lat_val = $point_arrivee ? (string)$point_arrivee['lat'] : (string)$d['arrivee_lat'];
$arrivee_lon_val = $point_arrivee ? (string)$point_arrivee['lon'] : (string)$d['arrivee_lon'];

// Avertissement informatif si départ et arrivée pointent au même endroit (< 50 m à vol d'oiseau)
$avertissement_meme_lieu = false;
if ($point_depart && $point_arrivee) {
    $dist_entre_points = bb_estimer_distance_km($point_depart['lat'], $point_depart['lon'], $point_arrivee['lat'], $point_arrivee['lon']) / 1.25;
    if (($point_depart['id'] !== null && $point_depart['id'] === $point_arrivee['id']) || $dist_entre_points < 0.05) {
        $avertissement_meme_lieu = true;
    }
}

$erreur = '';
if ($point_depart === false) {
    $erreur = "Adresse de départ introuvable.";
} elseif ($point_arrivee === false) {
    $erreur = "Adresse d'arrivée introuvable.";
}

// --- 2. Filtrage SQL, comptage et requête paginée triée par proximité ---
$par_page = 8;
$total_resultats = 0;
$total_pages = 1;
$page_courante = 1;
$resultats = [];

if (!$erreur) {
    $ts = strtotime($d['date']) ?: time();
    $date_sql = date('Y-m-d', $ts);
    // date('N') vaut 1 (lundi) à 7 (dimanche), ce qui correspond aux index 0..6 de JOURS
    $jour_sql = $jours[(int)date('N', $ts) - 1];

    $conditions = ["a.places > 0", "a.masquee = 0"];
    $params_where = [];

    // Remarque PDO : ATTR_EMULATE_PREPARES => false dans config.php interdit de réutiliser
    // le même nom de paramètre (:date1, :date2, ...) deux fois dans la même requête préparée.
    if ($d['heure'] !== '') {
        $conditions[] = "((a.regulier = 0 AND (a.date > :date1 OR (a.date = :date2 AND a.heure >= :heure1)))
                          OR (a.regulier = 1 AND a.date <= :date3 AND (a.date_fin IS NULL OR a.date_fin >= :date4)
                              AND FIND_IN_SET(:jour, a.jours_semaine) > 0 AND a.heure >= :heure2))";
        $params_where[':date1'] = $date_sql;
        $params_where[':date2'] = $date_sql;
        $params_where[':date3'] = $date_sql;
        $params_where[':date4'] = $date_sql;
        $params_where[':jour'] = $jour_sql;
        $params_where[':heure1'] = $d['heure'] . ':00';
        $params_where[':heure2'] = $d['heure'] . ':00';
    } else {
        $conditions[] = "((a.regulier = 0 AND a.date >= :date1)
                          OR (a.regulier = 1 AND a.date <= :date2 AND (a.date_fin IS NULL OR a.date_fin >= :date3)
                              AND FIND_IN_SET(:jour, a.jours_semaine) > 0))";
        $params_where[':date1'] = $date_sql;
        $params_where[':date2'] = $date_sql;
        $params_where[':date3'] = $date_sql;
        $params_where[':jour'] = $jour_sql;
    }

    $where = implode(' AND ', $conditions);

    // Requête 1 : nombre total d'annonces correspondantes pour dimensionner la pagination
    $st_count = $pdo->prepare("SELECT COUNT(*) FROM annonces a WHERE $where");
    $st_count->execute($params_where);
    $total_resultats = (int)$st_count->fetchColumn();

    $total_pages = max(1, (int)ceil($total_resultats / $par_page));
    $page_courante = min($total_pages, max(1, (int)($_GET['page'] ?? 1)));
    $offset = ($page_courante - 1) * $par_page;

    $params_select = $params_where;
    $params_select[':date_order'] = $date_sql;

    // Calcul SQL des distances (Haversine en km) entre les coordonnées cherchées et les lieux de chaque annonce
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

    // Requête 2 : tri par somme des distances arrondie à 10 m près, puis date effective (GREATEST), puis heure
    // LIMIT/OFFSET sont castés en entiers car les marqueurs PDO préparés ne s'appliquent pas toujours à LIMIT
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

/**
 * Construit l'URL d'une page de résultats en conservant tous les critères GET
 * et en propageant les coordonnées déjà géocodées pour éviter de rappeler l'API IGN.
 */
function url_page($num, $point_depart = null, $point_arrivee = null) {
    $q = $_GET;
    $q['page'] = (int)$num;
    if ($point_depart) {
        if (empty($q['depart_lat']) || empty($q['depart_lon'])) {
            $q['depart_lat'] = $point_depart['lat'];
            $q['depart_lon'] = $point_depart['lon'];
        }
    }
    if ($point_arrivee) {
        if (empty($q['arrivee_lat']) || empty($q['arrivee_lon'])) {
            $q['arrivee_lat'] = $point_arrivee['lat'];
            $q['arrivee_lon'] = $point_arrivee['lon'];
        }
    }
    return 'resultats.php?' . http_build_query($q);
}

$scripts = ['js/accueil.js'];

require 'php/entete.php';
?>

<h1 class="text-center text-lg-start mb-4">Résultats</h1>

<!--
    Grille principale asymétrique :
    - Mobile (< lg) : panneau de recherche en haut (col-12), résultats en dessous (col-12)
    - Desktop (lg/xl+) : panneau latéral (4/12 en lg, 3/12 en xl) + liste principale (8/12 en lg, 9/12 en xl)
-->
<div class="row g-4 align-items-start">
    <!-- Colonne gauche : panneau de recherche -->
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
                                    <div class="bb-location-field bb-location-depart position-relative d-flex align-items-center px-lg-3 pb-1 pb-lg-0 mb-1 mb-lg-0">
                                        <input type="hidden" name="depart_id" id="depart_id" value="<?= e($d['depart_id']) ?>">
                                        <input type="hidden" name="depart_lat" id="depart_lat" value="<?= e($depart_lat_val) ?>">
                                        <input type="hidden" name="depart_lon" id="depart_lon" value="<?= e($depart_lon_val) ?>">
                                        <input type="text"
                                               class="form-control border-0 shadow-none bg-transparent px-0 bb-location-input"
                                               name="depart_libelle"
                                               id="depart_libelle"
                                               autocomplete="off"
                                               role="combobox"
                                               aria-autocomplete="list"
                                               aria-expanded="false"
                                               aria-controls="suggestions-depart"
                                               placeholder="Point de départ"
                                               aria-label="Point de départ"
                                               value="<?= e($depart_val) ?>">
                                        <ul class="dropdown-menu w-100 bb-autocomplete-menu" id="suggestions-depart" role="listbox" aria-label="Suggestions de départ"></ul>
                                    </div>
                                </div>

                                <!-- Arrivée -->
                                <div class="col-12">
                                    <label for="arrivee_libelle" class="form-label bb-label d-none d-lg-block mb-1">Point d'arrivée</label>
                                    <div class="bb-location-field position-relative d-flex align-items-center px-lg-3">
                                        <input type="hidden" name="arrivee_id" id="arrivee_id" value="<?= e($d['arrivee_id']) ?>">
                                        <input type="hidden" name="arrivee_lat" id="arrivee_lat" value="<?= e($arrivee_lat_val) ?>">
                                        <input type="hidden" name="arrivee_lon" id="arrivee_lon" value="<?= e($arrivee_lon_val) ?>">
                                        <input type="text"
                                               class="form-control border-0 shadow-none bg-transparent px-0 bb-location-input"
                                               name="arrivee_libelle"
                                               id="arrivee_libelle"
                                               autocomplete="off"
                                               role="combobox"
                                               aria-autocomplete="list"
                                               aria-expanded="false"
                                               aria-controls="suggestions-arrivee"
                                               placeholder="Point d'arrivée"
                                               aria-label="Point d'arrivée"
                                               value="<?= e($arrivee_val) ?>">
                                        <ul class="dropdown-menu w-100 bb-autocomplete-menu" id="suggestions-arrivee" role="listbox" aria-label="Suggestions d'arrivée"></ul>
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

                    <!-- Date et heure : centrée sur mobile/tablette (mx-auto), pleine colonne sur desktop (col-lg-12 mx-lg-0) -->
                    <div class="col-12 col-sm-8 mx-auto col-lg-12 mx-lg-0">
                        <label for="date" class="form-label bb-label d-none d-lg-block mb-1">Partir :</label>
                        <div class="bb-datetime-field d-flex align-items-center gap-1 px-2">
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

    <!-- Colonne droite : liste des trajets proposés et pagination -->
    <div class="col-12 col-lg-8 col-xl-9">
        <div class="d-flex flex-wrap justify-content-between align-items-baseline gap-2 mb-3">
            <h2 class="mb-0">Trajets proposés</h2>
            <?php if (!$erreur): ?>
                <span class="small text-white-50">
                    <?= ($point_depart || $point_arrivee) ? 'Triés par proximité · ' : '' ?><?= $total_resultats ?> résultat<?= $total_resultats > 1 ? 's' : '' ?>
                </span>
            <?php endif; ?>
        </div>

        <?php if (!$erreur && $avertissement_meme_lieu): ?>
            <div class="alert alert-warning mb-3" role="status">
                Le point de départ et le point d'arrivée sélectionnés sont identiques.
            </div>
        <?php endif; ?>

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
            <!-- Liste verticale des cartes avec affichage des badges de proximité sous départ/arrivée -->
            <div class="vstack gap-2">
                <?php foreach ($resultats as $r): ?>
                    <?php
                    bb_afficher_carte_trajet($r, [
                        'afficher_dist_depart' => (bool)$point_depart,
                        'afficher_dist_arrivee' => (bool)$point_arrivee,
                    ]);
                    ?>
                <?php endforeach; ?>
            </div>

            <!-- Pagination affichée uniquement s'il existe plus d'une page, tronquée au-delà de 7 pages -->
            <?php if ($total_pages > 1): ?>
                <?php
                $pages_a_afficher = [];
                if ($total_pages <= 7) {
                    $pages_a_afficher = range(1, $total_pages);
                } else {
                    // Toujours afficher la page 1, les voisines de la page courante, et la dernière page
                    $pages_a_afficher = [1];
                    $debut = max(2, $page_courante - 1);
                    $fin = min($total_pages - 1, $page_courante + 1);
                    if ($debut > 2) {
                        $pages_a_afficher[] = '...';
                    }
                    for ($p = $debut; $p <= $fin; $p++) {
                        $pages_a_afficher[] = $p;
                    }
                    if ($fin < $total_pages - 1) {
                        $pages_a_afficher[] = '...';
                    }
                    $pages_a_afficher[] = $total_pages;
                }
                ?>
                <nav aria-label="Pagination des résultats" class="mt-4 d-flex justify-content-center">
                    <ul class="pagination bb-pagination mb-0 gap-1">
                        <!-- Bouton Précédent : rendu en <span> non cliquable (aria-disabled) sur la page 1 -->
                        <li class="page-item<?= $page_courante <= 1 ? ' disabled' : '' ?>">
                            <?php if ($page_courante <= 1): ?>
                                <span class="page-link" aria-disabled="true" aria-label="Précédent">&lsaquo;</span>
                            <?php else: ?>
                                <a class="page-link" href="<?= e(url_page($page_courante - 1, $point_depart, $point_arrivee)) ?>" aria-label="Précédent">&lsaquo;</a>
                            <?php endif; ?>
                        </li>
                        <?php foreach ($pages_a_afficher as $p): ?>
                            <?php if ($p === '...'): ?>
                                <li class="page-item disabled" aria-hidden="true">
                                    <span class="page-link">&hellip;</span>
                                </li>
                            <?php else: ?>
                                <li class="page-item<?= $p === $page_courante ? ' active' : '' ?>">
                                    <a class="page-link" href="<?= e(url_page($p, $point_depart, $point_arrivee)) ?>"<?= $p === $page_courante ? ' aria-current="page"' : '' ?>><?= $p ?></a>
                                </li>
                            <?php endif; ?>
                        <?php endforeach; ?>
                        <!-- Bouton Suivant : rendu en <span> non cliquable sur la dernière page -->
                        <li class="page-item<?= $page_courante >= $total_pages ? ' disabled' : '' ?>">
                            <?php if ($page_courante >= $total_pages): ?>
                                <span class="page-link" aria-disabled="true" aria-label="Suivant">&rsaquo;</span>
                            <?php else: ?>
                                <a class="page-link" href="<?= e(url_page($page_courante + 1, $point_depart, $point_arrivee)) ?>" aria-label="Suivant">&rsaquo;</a>
                            <?php endif; ?>
                        </li>
                    </ul>
                </nav>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</div>

<?php require 'php/pied.php'; ?>
