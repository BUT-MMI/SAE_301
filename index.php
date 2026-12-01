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
$lieux = $pdo->query('SELECT libelle FROM lieux ORDER BY libelle')->fetchAll(PDO::FETCH_COLUMN);

$d = [
    'depart_id' => $_GET['depart_id'] ?? '',
    'depart_libelle' => $_GET['depart_libelle'] ?? '',
    'arrivee_id' => $_GET['arrivee_id'] ?? '',
    'arrivee_libelle' => $_GET['arrivee_libelle'] ?? '',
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
    ['id' => 1, 'libelle' => 'IUT', 'titre' => 'IUT'],
    ['id' => 4, 'libelle' => 'Resto U', 'titre' => 'Resto Universitaire'],
    ['id' => 2, 'libelle' => 'Gare', 'titre' => 'Gare'],
    ['id' => 3, 'libelle' => 'Centre-ville', 'titre' => 'Centre Ville'],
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

ob_start();
?>
<style>
.bb-itinerary-group,
.bb-datetime-field {
    background-color: var(--blanc);
    border: 2px solid var(--secondary-color);
    border-radius: 14px;
}

.bb-location-depart {
    border-bottom: 1px solid #C5CBD2;
}

.bb-location-input,
.bb-datetime-input {
    color: var(--body-base);
    font-size: 15px;
}

.bb-location-input::placeholder {
    color: var(--body-base);
    opacity: 0.85;
}

.bb-poi-btn {
    width: 40px;
    height: 40px;
    background-color: var(--surface-muted);
    color: var(--primary-color);
}

.bb-poi-btn:hover,
.bb-poi-btn:focus-visible,
.bb-poi-btn.show {
    background-color: var(--accent-color);
    color: var(--blanc);
}

.bb-invert-btn {
    width: 44px;
    height: 44px;
    background-color: var(--accent-color);
    color: var(--blanc);
}

.bb-invert-btn:hover,
.bb-invert-btn:focus-visible {
    background-color: var(--accent-dark);
    color: var(--blanc);
}

.bb-invert-btn svg {
    transition: transform 0.2s ease;
}

.bb-invert-btn.is-rotated svg {
    transform: rotate(180deg);
}

.bb-search-submit {
    height: 44px;
    max-width: 272px;
}

.bb-example-card {
    min-height: 167px;
}

.bb-example-visual {
    min-height: 120px;
    background: linear-gradient(135deg, #F8F9FA 0%, #EEF4FF 100%);
}

.bb-example-icon-badge {
    width: 56px;
    height: 56px;
    background-color: rgba(52, 120, 246, 0.12);
    color: var(--accent-dark);
}

.bb-example-label,
.bb-card-footer {
    border-top: 2px solid var(--secondary-color);
}

.bb-example-card,
.bb-trip-card {
    transition: transform 0.15s ease, box-shadow 0.15s ease;
}

.bb-example-card:hover,
.bb-example-card:focus-visible,
.bb-trip-card:hover,
.bb-trip-card:focus-visible {
    transform: translateY(-2px);
    box-shadow: 0 8px 20px rgba(52, 120, 246, 0.25);
}

.bb-field-flash {
    outline: 2px solid var(--accent-color);
    outline-offset: 2px;
}

@media (min-width: 992px) {
    .bb-search-panel {
        background-color: var(--primary-dark);
        border-radius: 8px;
        padding: 18px 24px 24px;
    }

    .bb-itinerary-group {
        background: transparent;
        border: 0;
        border-radius: 0;
    }

    .bb-location-field,
    .bb-datetime-field {
        background-color: var(--blanc);
        border: 0;
        border-radius: 6px;
        height: 48px;
    }

    .bb-location-depart {
        border-bottom: 0;
    }

    .bb-search-submit {
        height: 48px;
        max-width: none;
    }

    .bb-example-card {
        min-height: 200px;
    }

    .bb-example-visual {
        min-height: 148px;
    }
}
</style>
<?php
$head_extra = ob_get_clean();

require 'php/entete.php';
?>

<h1 class="text-center text-lg-start mb-4">Bienvenue</h1>

<form method="get" action="resultats.php" id="form-recherche" class="mb-5">
    <div class="bb-search-panel">
        <div class="row g-3 align-items-end">
            <!-- Bloc Itinéraire (regroupé sur mobile, 2 champs séparés sur desktop) -->
            <div class="col-12 col-lg-6">
                <div class="bb-itinerary-group d-flex d-lg-block align-items-center gap-2 px-3 py-1 px-lg-0 py-lg-0">
                    <div class="row g-0 g-lg-3 align-items-center align-items-lg-end flex-grow-1">
                        <!-- Départ -->
                        <div class="col-12 col-lg-6">
                            <label for="depart_libelle" class="form-label text-secondary d-none d-lg-block mb-1">Point de départ</label>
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
                                        <svg width="16" height="16" viewBox="0 0 16 16" fill="currentColor" aria-hidden="true">
                                            <path d="M8 16s6-5.686 6-10A6 6 0 0 0 2 6c0 4.314 6 10 6 10m0-7a3 3 0 1 1 0-6 3 3 0 0 1 0 6"/>
                                        </svg>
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
                        <div class="col-12 col-lg-6">
                            <label for="arrivee_libelle" class="form-label text-secondary d-none d-lg-block mb-1">Point d'arrivée</label>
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
                                        <svg width="16" height="16" viewBox="0 0 16 16" fill="currentColor" aria-hidden="true">
                                            <path d="M8 16s6-5.686 6-10A6 6 0 0 0 2 6c0 4.314 6 10 6 10m0-7a3 3 0 1 1 0-6 3 3 0 0 1 0 6"/>
                                        </svg>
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

                    <!-- Bouton Inversion Mobile -->
                    <button type="button"
                            class="btn rounded-circle border-0 p-0 d-inline-flex d-lg-none align-items-center justify-content-center flex-shrink-0 bb-invert-btn"
                            id="btn-inverser"
                            aria-label="Inverser départ et arrivée"
                            title="Inverser départ et arrivée">
                        <svg width="20" height="20" viewBox="0 0 16 16" fill="currentColor" aria-hidden="true">
                            <path fill-rule="evenodd" d="M11.5 15a.5.5 0 0 0 .5-.5V2.707l3.146 3.147a.5.5 0 0 0 .708-.708l-4-4a.5.5 0 0 0-.708 0l-4 4a.5.5 0 1 0 .708.708L11 2.707V14.5a.5.5 0 0 0 .5.5m-7-14a.5.5 0 0 1 .5.5v11.793l3.146-3.147a.5.5 0 0 1 .708.708l-4 4a.5.5 0 0 1-.708 0l-4-4a.5.5 0 0 1 .708-.708L4 13.293V1.5a.5.5 0 0 1 .5-.5"/>
                        </svg>
                    </button>
                </div>
            </div>

            <!-- Date et heure -->
            <div class="col-11 col-sm-7 col-lg-3">
                <label for="date" class="form-label text-secondary d-none d-lg-block mb-1">Partir :</label>
                <div class="bb-datetime-field d-flex align-items-center gap-1 px-2">
                    <span class="text-secondary d-inline-flex d-lg-none flex-shrink-0 me-1" aria-hidden="true">
                        <svg width="16" height="16" viewBox="0 0 16 16" fill="currentColor">
                            <path d="M3.5 0a.5.5 0 0 1 .5.5V1h8V.5a.5.5 0 0 1 1 0V1h1a2 2 0 0 1 2 2v11a2 2 0 0 1-2 2H2a2 2 0 0 1-2-2V3a2 2 0 0 1 2-2h1V.5a.5.5 0 0 1 .5-.5M2 2a1 1 0 0 0-1 1v1h14V3a1 1 0 0 0-1-1zm13 3H1v9a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1z"/>
                        </svg>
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
                           aria-label="Heure de départ"
                           required>
                </div>
            </div>

            <!-- Bouton Rechercher -->
            <div class="col-10 mx-auto col-lg-3 mx-lg-0 text-center">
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

<!-- Section Exemples de trajet (4 cartes POI) -->
<section aria-labelledby="titre-exemples" class="mb-5">
    <h2 id="titre-exemples" class="mb-3">Exemples de trajet</h2>
    <div class="row row-cols-2 row-cols-lg-4 g-3 g-lg-4">
        <?php foreach ($exemples as $ex): ?>
            <div class="col">
                <button type="button"
                        class="card bb-card bb-example-card p-0 text-start w-100 h-100 overflow-hidden d-flex flex-column"
                        data-example-poi-id="<?= (int)$ex['id'] ?>"
                        data-example-poi-libelle="<?= e($ex['libelle']) ?>">
                    <div class="bb-example-visual w-100 flex-grow-1 d-flex align-items-center justify-content-center">
                        <span class="bb-example-icon-badge rounded-circle d-inline-flex align-items-center justify-content-center" aria-hidden="true">
                            <?php if ($ex['id'] === 1): ?>
                                <svg width="26" height="26" viewBox="0 0 16 16" fill="currentColor">
                                    <path d="M8.211 2.047a.5.5 0 0 0-.422 0l-7.5 3.5a.5.5 0 0 0 .025.917l7.5 3a.5.5 0 0 0 .372 0L14 7.14V13a1 1 0 0 0-1 1v2h3v-2a1 1 0 0 0-1-1V6.739l.686-.275a.5.5 0 0 0 .025-.917z"/>
                                    <path d="M4.176 9.032a.5.5 0 0 0-.656.327l-.5 1.7a.5.5 0 0 0 .294.605l4.5 1.8a.5.5 0 0 0 .372 0l4.5-1.8a.5.5 0 0 0 .294-.605l-.5-1.7a.5.5 0 0 0-.656-.327L8 10.466z"/>
                                </svg>
                            <?php elseif ($ex['id'] === 4): ?>
                                <svg width="26" height="26" viewBox="0 0 16 16" fill="currentColor">
                                    <path d="M13 .5a.5.5 0 0 0-1 0V4H11V.5a.5.5 0 0 0-1 0V4H9V.5a.5.5 0 0 0-1 0v3c0 1.38.75 2.58 1.86 3.22V15.5a.5.5 0 0 0 1 0V6.72A3.74 3.74 0 0 0 13 3.5zM6 1c-1.1 0-2 1.12-2 2.5 0 1.12.6 2.07 1.43 2.38v9.62a.5.5 0 0 0 1 0V5.88C7.4 5.57 8 4.62 8 3.5 8 2.12 7.1 1 6 1"/>
                                </svg>
                            <?php elseif ($ex['id'] === 2): ?>
                                <svg width="26" height="26" viewBox="0 0 16 16" fill="currentColor">
                                    <path d="M2.5 1A1.5 1.5 0 0 0 1 2.5V11a2 2 0 0 0 2 2l-1 2v.5h2l1-2h6l1 2h2V15l-1-2a2 2 0 0 0 2-2V2.5A1.5 1.5 0 0 0 13.5 1zM3 3h4v4H3zm6 0h4v4H9zm-6 7.5a1 1 0 1 1 2 0 1 1 0 0 1-2 0m9-1a1 1 0 1 1 0 2 1 1 0 0 1 0-2"/>
                                </svg>
                            <?php else: ?>
                                <svg width="26" height="26" viewBox="0 0 16 16" fill="currentColor">
                                    <path d="M8 16s6-5.686 6-10A6 6 0 0 0 2 6c0 4.314 6 10 6 10m0-7a3 3 0 1 1 0-6 3 3 0 0 1 0 6"/>
                                </svg>
                            <?php endif; ?>
                        </span>
                    </div>
                    <div class="bb-example-label w-100 bg-white px-3 py-2 text-secondary-emphasis"><?= e($ex['titre']) ?></div>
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
                            <img src="img/<?= e($r['avatar']) ?>" alt="" width="30" height="30" class="rounded-circle object-fit-cover border flex-shrink-0">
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
