<?php
/**
 * Page d'accueil et de recherche de trajets.
 *
 * Affiche :
 * 1. Le formulaire de recherche (autocomplétion POI / BDD / IGN + géolocalisation via js/accueil.js)
 * 2. Les 4 raccourcis « Exemples de trajet » (IUT, Resto U, Gare, Centre-ville)
 * 3. Les 10 derniers trajets publiés à venir (via bb_afficher_carte_trajet)
 */
require_once 'config.php';
require_once 'php/trajet_helpers.php';

$titre = 'BlaBlamU - Accueil';
$u = utilisateur_connecte();
$pdo = getPDO();

// Chargement de tous les lieux connus pour alimenter l'autocomplétion côté client (data-lieux)
$lieux = $pdo->query('SELECT id, libelle, latitude, longitude FROM lieux ORDER BY libelle')->fetchAll();
$lieux_json = e(json_encode($lieux, JSON_UNESCAPED_UNICODE));

// Valeurs initiales du formulaire (préremplies si l'utilisateur revient de resultats.php pour ajuster sa recherche)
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

// Si seul un identifiant de POI a été transmis dans l'URL, on retrouve son libellé en BDD pour l'afficher dans le champ
$depart_val = $d['depart_libelle'];
if ($depart_val === '' && ctype_digit((string)$d['depart_id'])) {
    $depart_val = (string)(nom_lieu($pdo, (int)$d['depart_id']) ?: '');
}
$arrivee_val = $d['arrivee_libelle'];
if ($arrivee_val === '' && ctype_digit((string)$d['arrivee_id'])) {
    $arrivee_val = (string)(nom_lieu($pdo, (int)$d['arrivee_id']) ?: '');
}

// 4 cartes « Exemples de trajet » (id correspond aux identifiants de la table `lieux`)
$exemples = [
    ['id' => 1, 'libelle' => 'IUT', 'titre' => 'IUT', 'image' => 'assets/img/bb_iut.jpg', 'icone' => 'assets/img/graduation-cap-solid-full.svg'],
    ['id' => 4, 'libelle' => 'Resto U', 'titre' => 'Resto Universitaire', 'image' => 'assets/img/bb_ru.jpg', 'icone' => 'assets/img/bowl-food-solid-full.svg'],
    ['id' => 2, 'libelle' => 'Gare', 'titre' => 'Gare', 'image' => 'assets/img/bb_gare.jpg', 'icone' => 'assets/img/train-solid-full.svg'],
    ['id' => 3, 'libelle' => 'Centre-ville', 'titre' => 'Centre Ville', 'image' => 'assets/img/bb_centre_ville.jpg', 'icone' => 'assets/img/map-regular-full.svg'],
];

// Récupération des 10 dernières annonces visibles et non expirées :
// - ponctuel : date >= aujourd'hui
// - régulier : sans date de fin (NULL) ou date_fin >= aujourd'hui
$sql = "SELECT a.*, l1.libelle AS depart_libelle, l2.libelle AS arrivee_libelle,
               l1.latitude AS depart_lat, l1.longitude AS depart_lon,
               l2.latitude AS arrivee_lat, l2.longitude AS arrivee_lon,
               u.prenom, u.formation, u.annee, u.avatar
        FROM annonces a
        JOIN lieux l1 ON l1.id = a.depart
        JOIN lieux l2 ON l2.id = a.arrivee
        JOIN utilisateurs u ON u.id = a.id_conducteur
        WHERE a.masquee = 0
          AND ((a.regulier = 0 AND a.date >= CURDATE())
               OR (a.regulier = 1 AND (a.date_fin IS NULL OR a.date_fin >= CURDATE())))
        ORDER BY a.id DESC
        LIMIT 10";
$resultats = $pdo->query($sql)->fetchAll();

// Chargé dans php/pied.php avec cache-busting automatique (?v=filemtime)
$scripts = ['js/trajet-utils.js', 'js/accueil.js'];

require 'php/entete.php';
?>

<h1 class="text-center text-lg-start mb-4">Bienvenue</h1>

<!-- Formulaire de recherche : `data-lieux` fournit le JSON des points enregistrés à js/accueil.js -->
<form method="get" action="resultats.php" id="form-recherche" class="mb-5" data-lieux="<?= $lieux_json ?>">
    <div class="bb-search-panel">
        <div class="row g-3 align-items-end">
            <!-- Bloc Itinéraire -->
            <div class="col-12 col-lg-6">
                <?php
                bb_afficher_champs_itineraire([
                    'depart_id' => $d['depart_id'],
                    'depart_lat' => $d['depart_lat'],
                    'depart_lon' => $d['depart_lon'],
                    'depart_val' => $depart_val,
                    'arrivee_id' => $d['arrivee_id'],
                    'arrivee_lat' => $d['arrivee_lat'],
                    'arrivee_lon' => $d['arrivee_lon'],
                    'arrivee_val' => $arrivee_val,
                ], true);
                ?>
            </div>

            <!-- Date et heure -->
            <div class="col-12 col-sm-8 mx-auto col-lg-3 mx-lg-0">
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
            <div class="col-10 mx-auto col-lg-3 mx-lg-0 text-center">
                <button type="submit" class="btn btn-bb-primary w-100 bb-search-submit">Rechercher</button>
            </div>
        </div>
    </div>
</form>

<!-- Section Exemples de trajet -->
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
                <?php bb_afficher_carte_trajet($r); ?>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<?php require 'php/pied.php'; ?>
