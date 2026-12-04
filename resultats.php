<?php
require_once 'secret.php';
require_once 'config.php';

$titre = 'BlaBlamU - Résultats';
$pdo = getPDO();
$jours = JOURS;
$lieux = $pdo->query('SELECT libelle FROM lieux ORDER BY libelle')->fetchAll(PDO::FETCH_COLUMN);

$pois = [
    ['id' => 1, 'libelle' => 'IUT', 'label' => 'IUT'],
    ['id' => 2, 'libelle' => 'Gare', 'label' => 'Gare'],
    ['id' => 4, 'libelle' => 'Resto U', 'label' => 'Resto U (Crous)'],
    ['id' => 3, 'libelle' => 'Centre-ville', 'label' => 'Centre-ville'],
];

function lieu_recherche($pdo, $texte, $id) {
    $texte = trim((string)$texte);
    if ($texte !== '') {
        $st = $pdo->prepare('SELECT id FROM lieux WHERE libelle = :l LIMIT 1');
        $st->execute([':l' => $texte]);
        $r = $st->fetch();
        return $r ? (int)$r['id'] : null;
    }
    return ctype_digit((string)$id) ? (int)$id : null;
}

$d = [
    'depart_id' => $_GET['depart_id'] ?? '',
    'depart_libelle' => $_GET['depart_libelle'] ?? '',
    'arrivee_id' => $_GET['arrivee_id'] ?? '',
    'arrivee_libelle' => $_GET['arrivee_libelle'] ?? '',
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

$depart_saisi = trim((string)$d['depart_libelle']) !== '' || $d['depart_id'] !== '';
$arrivee_saisi = trim((string)$d['arrivee_libelle']) !== '' || $d['arrivee_id'] !== '';

$depart = $depart_saisi ? lieu_recherche($pdo, $d['depart_libelle'], $d['depart_id']) : null;
$arrivee = $arrivee_saisi ? lieu_recherche($pdo, $d['arrivee_libelle'], $d['arrivee_id']) : null;

$erreur = '';
if ($depart_saisi && !$depart) {
    $erreur = "Lieu de départ introuvable.";
} elseif ($arrivee_saisi && !$arrivee) {
    $erreur = "Lieu d'arrivée introuvable.";
}

$par_page = 4;
$total_resultats = 0;
$total_pages = 1;
$page_courante = 1;
$resultats = [];

if (!$erreur) {
    $ts = strtotime($d['date']) ?: time();
    $date_sql = date('Y-m-d', $ts);
    $jour_sql = $jours[(int)date('N', $ts) - 1];

    $conditions = ["a.places > 0"];
    $params = [];

    if ($depart) {
        $conditions[] = "a.depart = :depart";
        $params[':depart'] = $depart;
    }
    if ($arrivee) {
        $conditions[] = "a.arrivee = :arrivee";
        $params[':arrivee'] = $arrivee;
    }

    if ($d['heure'] !== '') {
        $conditions[] = "((a.regulier = 0 AND (a.date > :date1 OR (a.date = :date2 AND a.heure >= :heure1)))
                          OR (a.regulier = 1 AND (a.date_fin > :date3 OR (a.date_fin = :date4 AND FIND_IN_SET(:jour, a.jours_semaine) > 0 AND a.heure >= :heure2))))";
        $params[':date1'] = $date_sql;
        $params[':date2'] = $date_sql;
        $params[':date3'] = $date_sql;
        $params[':date4'] = $date_sql;
        $params[':jour'] = $jour_sql;
        $params[':heure1'] = $d['heure'];
        $params[':heure2'] = $d['heure'];
    } else {
        $conditions[] = "((a.regulier = 0 AND a.date >= :date1)
                          OR (a.regulier = 1 AND (a.date_fin > :date2 OR (a.date_fin = :date3 AND FIND_IN_SET(:jour, a.jours_semaine) > 0))))";
        $params[':date1'] = $date_sql;
        $params[':date2'] = $date_sql;
        $params[':date3'] = $date_sql;
        $params[':jour'] = $jour_sql;
    }

    $where = implode(' AND ', $conditions);

    $st_count = $pdo->prepare("SELECT COUNT(*) FROM annonces a WHERE $where");
    $st_count->execute($params);
    $total_resultats = (int)$st_count->fetchColumn();

    $total_pages = max(1, (int)ceil($total_resultats / $par_page));
    $page_courante = min($total_pages, max(1, (int)($_GET['page'] ?? 1)));
    $offset = ($page_courante - 1) * $par_page;

    $sql = "SELECT a.*, l1.libelle AS depart_libelle, l2.libelle AS arrivee_libelle,
                   u.prenom, u.formation, u.annee, u.avatar
            FROM annonces a
            JOIN lieux l1 ON l1.id = a.depart
            JOIN lieux l2 ON l2.id = a.arrivee
            JOIN utilisateurs u ON u.id = a.id_conducteur
            WHERE $where
            ORDER BY GREATEST(a.date, :date_order) ASC, a.heure ASC
            LIMIT " . (int)$par_page . " OFFSET " . (int)$offset;
    $params_select = $params;
    $params_select[':date_order'] = $date_sql;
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
        <form method="get" action="resultats.php" id="form-recherche">
            <div class="bb-search-panel">
                <div class="row g-3">
                    <div class="col-12">
                        <div class="bb-itinerary-group d-flex d-lg-block align-items-center gap-2 px-3 py-1 px-lg-0 py-lg-0">
                            <div class="row g-0 g-lg-3 flex-grow-1">
                                <!-- Départ -->
                                <div class="col-12">
                                    <label for="depart_libelle" class="form-label bb-label d-none d-lg-block mb-1">Point de départ</label>
                                    <div class="bb-location-field bb-location-depart d-flex align-items-center gap-2 ps-lg-3 pe-lg-1 pb-1 pb-lg-0 mb-1 mb-lg-0">
                                        <input type="hidden" name="depart_id" id="depart_id" value="<?= e($d['depart_id']) ?>">
                                        <input type="text"
                                               class="form-control border-0 shadow-none bg-transparent px-0 bb-location-input"
                                               name="depart_libelle"
                                               id="depart_libelle"
                                               list="lieux"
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
                                    </div>
                                </div>

                                <!-- Arrivée -->
                                <div class="col-12">
                                    <label for="arrivee_libelle" class="form-label bb-label d-none d-lg-block mb-1">Point d'arrivée</label>
                                    <div class="bb-location-field d-flex align-items-center gap-2 ps-lg-3 pe-lg-1">
                                        <input type="hidden" name="arrivee_id" id="arrivee_id" value="<?= e($d['arrivee_id']) ?>">
                                        <input type="text"
                                               class="form-control border-0 shadow-none bg-transparent px-0 bb-location-input"
                                               name="arrivee_libelle"
                                               id="arrivee_libelle"
                                               list="lieux"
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

            <datalist id="lieux">
                <?php foreach ($lieux as $lieu): ?>
                    <option value="<?= e($lieu) ?>">
                <?php endforeach; ?>
            </datalist>
        </form>
    </div>

    <!-- Colonne droite : liste des trajets proposés -->
    <div class="col-12 col-lg-8 col-xl-9">
        <div class="d-flex flex-wrap justify-content-between align-items-baseline gap-2 mb-3">
            <h2 class="mb-0">Trajets proposés</h2>
            <?php if (!$erreur): ?>
                <span class="small text-secondary"><?= $total_resultats ?> résultat<?= $total_resultats > 1 ? 's' : '' ?></span>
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
                    <a href="annonce.php?id=<?= (int)$r['id'] ?>" class="card bb-card bb-card-interactive p-2 px-lg-3 py-lg-2 text-decoration-none">
                        <div class="d-flex align-items-center gap-2 gap-lg-3">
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

                                <div class="col-12 col-lg-6">
                                    <div class="d-flex align-items-center justify-content-between gap-2">
                                        <div class="min-w-0">
                                            <div class="fw-semibold text-dark"><?= e(substr($r['heure'], 0, 5)) ?></div>
                                            <div class="small text-truncate"><?= e($r['depart_libelle']) ?></div>
                                        </div>

                                        <div class="text-center flex-shrink-0 px-1">
                                            <span class="small text-muted d-block lh-1">&rarr;</span>
                                            <span class="badge rounded-pill bg-light text-dark border mt-1">
                                                <?= (int)$r['places'] ?> pl.
                                            </span>
                                        </div>

                                        <div class="text-end min-w-0">
                                            <div class="fw-semibold text-dark">
                                                <?= $r['aller_retour'] ? 'Retour ' . e(substr($r['heure_retour'], 0, 5)) : 'Aller simple' ?>
                                            </div>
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
