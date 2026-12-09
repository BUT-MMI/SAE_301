<?php
/**
 * Page de création ou de modification d'une annonce.
 *
 * On arrive à cette page quand :
 * - on veut créer une annonce
 * - la validation de la création d'une annonce n'a pas marché
 * - on veut modifier une annonce
 *
 * Le formulaire est rempli avec le tableau $d, en trois étapes.
 * Chaque étape écrase la précédente :
 *   1. valeurs par défaut (nouvelle annonce, préférences du profil)
 *   2. si on modifie une annonce : ses valeurs
 *   3. si la validation a échoué : ce que l'utilisateur avait saisi
 * Le formulaire n'utilise ensuite que $d.
 */
require_once 'secret.php';
require_once 'config.php';
$titre = 'Proposer un trajet';
$u = exiger_connexion();
$pdo = getPDO();

// Données utiles
$st = $pdo->prepare('SELECT * FROM utilisateurs WHERE id = :id');
$st->execute([':id' => $u['id']]);
$profil = $st->fetch();
$lieux = $pdo->query('SELECT id, libelle, latitude, longitude FROM lieux ORDER BY libelle')->fetchAll();
$lieux_json = e(json_encode($lieux, JSON_UNESCAPED_UNICODE));

// Étape 1 : valeurs par défaut
$d = [
    'id_annonce' => '',
    'type_trajet' => 'ponctuel',
    'depart' => '',
    'depart_libelle' => '',
    'depart_lat' => '',
    'depart_lon' => '',
    'arrivee' => '',
    'arrivee_libelle' => '',
    'arrivee_lat' => '',
    'arrivee_lon' => '',
    'date' => '',
    'heure' => '',
    'heure_arrivee' => '',
    'date_fin' => '',
    'jours' => ['lun', 'mar', 'mer', 'jeu', 'ven'],
    'aller_retour' => 'non',
    'heure_retour' => '',
    'heure_retour_arrivee' => '',
    'places' => 1,
    'vehicule' => $profil['vehicule'],
    'message' => $profil['bio'] ?? '',
    'afficher_telephone' => 0,
    'afficher_email' => 1,
];
foreach (array_keys(PREFERENCES) as $cle) { // TODO simplify this
    $d[$cle] = $profil[$cle];
}

// Étape 2 : modification d'une annonce existante
if (isset($_GET['modifier'])) {
    // TODO Rien n'empêche de modifier l'annonce d'un autre utilisateur
    $st = $pdo->prepare('SELECT * FROM annonces WHERE id = :id');
    $st->execute([':id' => (int)$_GET['modifier']]);
    $annonce = $st->fetch();
    $d['id_annonce'] = $annonce['id'];
    $d['type_trajet'] = $annonce['regulier'] ? 'regulier' : 'ponctuel';
    $d['depart'] = $annonce['depart'];
    $d['arrivee'] = $annonce['arrivee'];
    $d['date'] = $annonce['date'];
    $d['heure'] = substr($annonce['heure'], 0, 5);
    $d['heure_arrivee'] = !empty($annonce['heure_arrivee']) ? substr($annonce['heure_arrivee'], 0, 5) : '';
    $d['date_fin'] = $annonce['date_fin'] ?? '';
    $d['jours'] = $annonce['jours_semaine'] ? explode(',', $annonce['jours_semaine']) : [];
    $d['aller_retour'] = $annonce['aller_retour'] ? 'oui' : 'non';
    $d['heure_retour'] = $annonce['heure_retour'] ? substr($annonce['heure_retour'], 0, 5) : '';
    $d['heure_retour_arrivee'] = !empty($annonce['heure_retour_arrivee']) ? substr($annonce['heure_retour_arrivee'], 0, 5) : '';
    $d['places'] = $annonce['places'];
    $d['vehicule'] = $annonce['vehicule'] ?? '';
    $d['message'] = $annonce['message'] ?? '';
    $d['afficher_telephone'] = $annonce['afficher_telephone'];
    $d['afficher_email'] = $annonce['afficher_email'];
    foreach (array_keys(PREFERENCES) as $cle) {
        $d[$cle] = $annonce[$cle];
    }
}

// Étape 3 : la validation a échoué, on remet ce que l'utilisateur avait saisi
if (isset($_SESSION['saisie'])) {
    $saisie = $_SESSION['saisie'];
    unset($_SESSION['saisie']);
    foreach ($d as $cle => $valeur) {
        if (isset($saisie[$cle])) {
            $d[$cle] = $saisie[$cle];
        }
    }
    $d['jours'] = $saisie['jours'] ?? [];
    $d['aller_retour'] = $saisie['aller_retour'] ?? 'non';
}

foreach (['depart', 'arrivee'] as $champ) {
    if (!ctype_digit((string)$d[$champ])) {
        continue;
    }

    foreach ($lieux as $lieu) {
        if ((int)$lieu['id'] === (int)$d[$champ]) {
            $d[$champ . '_libelle'] = $lieu['libelle'];
            $d[$champ . '_lat'] = $lieu['latitude'];
            $d[$champ . '_lon'] = $lieu['longitude'];
            break;
        }
    }
}

$noms_jours = [
    'lun' => 'Lundi', 'mar' => 'Mardi', 'mer' => 'Mercredi', 'jeu' => 'Jeudi',
    'ven' => 'Vendredi', 'sam' => 'Samedi', 'dim' => 'Dimanche',
];
$jours_reguliers = array_intersect_key($noms_jours, array_flip(['lun', 'mar', 'mer', 'jeu', 'ven']));

require 'php/entete.php';
?>
<h1><?= $d['id_annonce'] ? "Modifier l'annonce" : 'Proposer un trajet' ?></h1>
<?php if ($d['id_annonce']): ?>
    <div class="mb-3">
        <a href="mes-annonces.php" class="text-white text-decoration-none d-inline-flex align-items-center gap-1">&lsaquo; Retour</a>
    </div>
<?php endif; ?>

<?php 
// Afficher les erreurs
if (isset($_SESSION['erreurs'])) {
    foreach ($_SESSION['erreurs'] as $err) {
        echo '<p>Erreur : ' . e($err) . '</p>';
    }
    unset($_SESSION['erreurs']);
}
?>

<form method="post" action="php/validation_publier.php" class="publier-form" data-lieux="<?= $lieux_json ?>" data-nouveau-lieu="nouveau">
    <input type="hidden" name="id_annonce" value="<?= e($d['id_annonce']) ?>">

    <div class="row g-4 align-items-stretch">
        <div class="col-12 col-lg-6">
            <section class="publier-card" aria-labelledby="titre-itineraire">
                <h2 id="titre-itineraire" class="mb-4">Itinéraire</h2>

                <fieldset class="mb-4">
                    <legend class="publier-label">Type de trajet</legend>
                    <div class="d-flex flex-wrap gap-2">
                        <?php foreach (['ponctuel' => 'Ponctuel', 'regulier' => 'Régulier'] as $type => $libelle): ?>
                            <input class="publier-choice-input" type="radio" id="type-<?= $type ?>" name="type_trajet" value="<?= $type ?>"<?= checked($d['type_trajet'] === $type) ?>>
                            <label class="publier-choice-label" for="type-<?= $type ?>"><?= $libelle ?></label>
                        <?php endforeach; ?>
                    </div>
                </fieldset>

                <div class="mb-4">
                    <div class="bb-itinerary-group d-flex d-lg-block align-items-center gap-2 px-3 py-1 px-lg-0 py-lg-0">
                        <div class="row g-0 g-lg-3 align-items-center align-items-lg-end flex-grow-1">
                            <div class="col-12 col-lg-6">
                                <label class="publier-label d-none d-lg-block mb-1" for="depart_libelle">Lieu de départ</label>
                                <div class="bb-location-field bb-location-depart position-relative d-flex align-items-center px-lg-3 pb-1 pb-lg-0 mb-1 mb-lg-0">
                                    <input type="hidden" name="depart" id="depart_id" value="<?= e($d['depart']) ?>">
                                    <input type="hidden" name="depart_lat" id="depart_lat" value="<?= e($d['depart_lat']) ?>">
                                    <input type="hidden" name="depart_lon" id="depart_lon" value="<?= e($d['depart_lon']) ?>">
                                    <input type="text" class="form-control border-0 shadow-none bg-transparent px-0 bb-location-input" name="depart_libelle" id="depart_libelle" autocomplete="off" placeholder="Point de départ" value="<?= e($d['depart_libelle']) ?>">
                                    <ul class="dropdown-menu w-100 bb-autocomplete-menu" id="suggestions-depart" aria-label="Suggestions de départ"></ul>
                                </div>
                            </div>
                            <div class="col-12 col-lg-6">
                                <label class="publier-label d-none d-lg-block mb-1" for="arrivee_libelle">Lieu d'arrivée</label>
                                <div class="bb-location-field position-relative d-flex align-items-center px-lg-3">
                                    <input type="hidden" name="arrivee" id="arrivee_id" value="<?= e($d['arrivee']) ?>">
                                    <input type="hidden" name="arrivee_lat" id="arrivee_lat" value="<?= e($d['arrivee_lat']) ?>">
                                    <input type="hidden" name="arrivee_lon" id="arrivee_lon" value="<?= e($d['arrivee_lon']) ?>">
                                    <input type="text" class="form-control border-0 shadow-none bg-transparent px-0 bb-location-input" name="arrivee_libelle" id="arrivee_libelle" autocomplete="off" placeholder="Point d'arrivée" value="<?= e($d['arrivee_libelle']) ?>">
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

                <div class="row g-3 mb-3">
                    <div class="col-12 col-sm-6">
                        <label class="publier-label" for="date">Date de départ</label>
                        <input class="form-control publier-control" type="date" name="date" id="date" value="<?= e($d['date']) ?>" required>
                    </div>
                    <div class="col-12 col-sm-6">
                        <label class="publier-label" for="heure">Heure de départ</label>
                        <input class="form-control publier-control" type="time" name="heure" id="heure" value="<?= e($d['heure']) ?>" required>
                    </div>
                </div>

                <div id="section-regulier" class="mb-4">
                    <div class="mb-3">
                        <label class="publier-label" for="date_fin">Jusqu'au</label>
                        <input class="form-control publier-control" type="date" name="date_fin" id="date_fin" value="<?= e($d['date_fin']) ?>">
                    </div>
                    <fieldset>
                        <legend class="publier-label">Jours de la semaine</legend>
                        <div class="d-flex flex-wrap gap-2">
                            <?php foreach ($jours_reguliers as $code => $nom): ?>
                                <?php $initiale = ['lun' => 'L', 'mar' => 'M', 'mer' => 'M', 'jeu' => 'J', 'ven' => 'V', 'sam' => 'S', 'dim' => 'D'][$code]; ?>
                                <input class="publier-day-input" type="checkbox" id="jour-<?= $code ?>" name="jours[]" value="<?= $code ?>"<?= checked(in_array($code, $d['jours'], true)) ?>>
                                <label class="publier-day-label" for="jour-<?= $code ?>" title="<?= e($nom) ?>" aria-label="<?= e($nom) ?>"><?= $initiale ?></label>
                            <?php endforeach; ?>
                        </div>
                    </fieldset>
                </div>

                <div class="row g-3">
                    <div class="col-12 col-sm-6">
                        <label class="publier-label" for="heure_arrivee">Heure d'arrivée (facultative)</label>
                        <input class="form-control publier-control" type="time" name="heure_arrivee" id="heure_arrivee" value="<?= e($d['heure_arrivee']) ?>">
                    </div>
                    <div class="col-12 col-sm-6">
                        <label class="publier-label" for="vehicule">Véhicule (facultatif)</label>
                        <input class="form-control publier-control" type="text" name="vehicule" id="vehicule" value="<?= e($d['vehicule']) ?>" placeholder="Ex. voiture électrique">
                    </div>
                    <div class="col-12">
                        <fieldset>
                            <legend class="publier-label mb-2">Trajet retour ?</legend>
                            <div class="d-flex gap-2">
                                <?php foreach (['oui' => 'Oui', 'non' => 'Non'] as $valeur => $libelle): ?>
                                    <input class="publier-choice-input" type="radio" id="retour-<?= $valeur ?>" name="aller_retour" value="<?= $valeur ?>"<?= checked($d['aller_retour'] === $valeur) ?>>
                                    <label class="publier-choice-label" for="retour-<?= $valeur ?>"><?= $libelle ?></label>
                                <?php endforeach; ?>
                            </div>
                        </fieldset>
                        <div id="section-retour" class="row g-3 mt-0">
                            <div class="col-6">
                                <label class="publier-label publier-return-label" for="heure_retour">Heure de retour</label>
                                <input class="form-control publier-control" type="time" name="heure_retour" id="heure_retour" value="<?= e($d['heure_retour']) ?>">
                            </div>
                            <div class="col-6">
                                <label class="publier-label publier-return-label" for="heure_retour_arrivee">Heure d'arrivée du retour (facultative)</label>
                                <input class="form-control publier-control" type="time" name="heure_retour_arrivee" id="heure_retour_arrivee" value="<?= e($d['heure_retour_arrivee']) ?>">
                            </div>
                        </div>
                    </div>
                </div>
            </section>
        </div>

        <div class="col-12 col-lg-6 publier-details-column">
            <section class="publier-card publier-details-card d-flex flex-column" aria-labelledby="titre-details">
                <h2 id="titre-details" class="mb-4">Détails du trajet</h2>

                <fieldset class="mb-4">
                    <legend class="publier-label">Autorisés</legend>
                    <div class="row g-2">
                        <?php foreach (PREFERENCES as $cle => $libelle): ?>
                            <div class="col-6">
                                <input class="publier-pref-input" type="checkbox" id="<?= e($cle) ?>" name="<?= e($cle) ?>" value="1"<?= checked($d[$cle] == 1) ?>>
                                <label class="publier-pref-label p-2" for="<?= e($cle) ?>">
                                    <?= e($libelle) ?>
                                </label>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </fieldset>

                <fieldset class="mb-4">
                    <legend class="publier-label">Nombre de places</legend>
                    <div class="d-flex flex-wrap gap-2">
                        <?php for ($nombre = 1; $nombre <= 5; $nombre++): ?>
                            <input class="publier-place-input" type="radio" id="places-<?= $nombre ?>" name="places" value="<?= $nombre ?>"<?= checked((int)$d['places'] === $nombre) ?> required>
                            <label class="publier-place-label" for="places-<?= $nombre ?>"><?= $nombre ?></label>
                        <?php endfor; ?>
                    </div>
                </fieldset>

                <div class="mb-4">
                    <label class="publier-label" for="message">Description</label>
                    <textarea class="form-control publier-control publier-description" name="message" id="message" placeholder="Ajoutez quelques informations sur votre trajet"><?= e($d['message']) ?></textarea>
                </div>

                <button type="submit" class="btn btn-bb-primary w-100 mt-auto py-3 fs-5"><?= $d['id_annonce'] ? "Enregistrer les modifications" : 'Publier le trajet' ?></button>
            </section>
        </div>
    </div>
</form>
<script src="js/publier.js"></script>
<script src="js/accueil.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const dateFin = document.getElementById('date_fin');
        const types = document.querySelectorAll('input[name="type_trajet"]');
        function majDateFinObligatoire() {
            const regulier = document.querySelector('input[name="type_trajet"]:checked')?.value === 'regulier';
            dateFin.required = regulier;
        }
        types.forEach(function (type) { type.addEventListener('change', majDateFinObligatoire); });
        majDateFinObligatoire();
    });
</script>
<?php require 'php/pied.php'; ?>