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

// Derniers trajets publiés
$sql = "SELECT a.*, l1.libelle AS depart_libelle, l2.libelle AS arrivee_libelle,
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
        <div class="row row-cols-1 row-cols-sm-2 row-cols-lg-4 g-3 g-lg-4">
            <?php foreach ($resultats as $r): ?>
                <div class="col">
                    <a href="annonce.php?id=<?= (int)$r['id'] ?>" class="card bb-card bb-trip-card h-100 overflow-hidden text-decoration-none">
                        <div class="card-body d-flex flex-column gap-2 p-3">
                            <div class="d-flex flex-wrap gap-1">
                                <?php if ($r['regulier']): ?>
                                    <span class="badge rounded-pill text-bg-primary">Régulier</span>
                                <?php else: ?>
                                    <span class="badge rounded-pill text-bg-secondary">Ponctuel</span>
                                <?php endif; ?>
                                <?php if ($r['aller_retour']): ?>
                                    <span class="badge rounded-pill bg-primary-subtle text-dark">Aller-retour</span>
                                <?php endif; ?>
                                <span class="badge rounded-pill bg-light text-dark border">
                                    <?= (int)$r['places'] ?> place<?= (int)$r['places'] > 1 ? 's' : '' ?>
                                </span>
                            </div>

                            <div class="fw-semibold text-dark lh-sm">
                                <?= e($r['depart_libelle']) ?> &rarr; <?= e($r['arrivee_libelle']) ?>
                            </div>

                            <div class="small text-secondary mt-auto lh-sm">
                                <div>Départ à <?= e(substr($r['heure'], 0, 5)) ?></div>
                                <?php if ($r['regulier']): ?>
                                    <div><?= e(str_replace(',', ', ', $r['jours_semaine'])) ?> (jusqu'au <?= e($r['date_fin']) ?>)</div>
                                <?php else: ?>
                                    <div>Le <?= e($r['date']) ?></div>
                                <?php endif; ?>
                                <?php if ($r['aller_retour']): ?>
                                    <div>Retour à <?= e(substr($r['heure_retour'], 0, 5)) ?></div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="bb-card-footer bg-white px-3 py-2 d-flex align-items-center gap-2">
                            <img src="assets/img/<?= e($r['avatar']) ?>" alt="" width="30" height="30" class="rounded-circle object-fit-cover border flex-shrink-0">
                            <div class="text-truncate small">
                                <span class="fw-semibold text-dark"><?= e($r['prenom']) ?></span>
                                <span> · <?= e($r['formation']) ?> <?= (int)$r['annee'] ?></span>
                            </div>
                        </div>
                    </a>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<?php require 'php/pied.php'; ?>
