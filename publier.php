<?php
/**
 * Page de création ou de modification d'une annonce.
 *
 * Le formulaire est rempli avec le tableau $d, en trois étapes.
 * Chaque étape écrase la précédente :
 *   1. valeurs par défaut (nouvelle annonce, préférences du profil)
 *   2. si on modifie une annonce : ses valeurs (propriétaire vérifié)
 *   3. si la validation a échoué : ce que l'utilisateur avait saisi
 */
require_once 'config.php';
$titre = 'Proposer un trajet';
$u = exiger_connexion();
$pdo = getPDO();

// Données utiles
$st = $pdo->prepare('SELECT * FROM utilisateurs WHERE id = :id');
$st->execute([':id' => $u['id']]);
$profil = $st->fetch() ?: [];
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
    'jours' => ['lun', 'mar', 'mer', 'jeu', 'ven', 'sam', 'dim'],
    'aller_retour' => 'non',
    'heure_retour' => '',
    'heure_retour_arrivee' => '',
    'places' => 1,
    'vehicule' => $profil['vehicule'] ?? '',
    'message' => $profil['bio'] ?? '',
    'afficher_telephone' => 1,
    'afficher_email' => 1,
];
foreach (array_keys(PREFERENCES) as $cle) {
    $d[$cle] = (int)($profil[$cle] ?? 1);
}

// Étape 2 : modification d'une annonce existante (contrôle strict du propriétaire)
if (isset($_GET['modifier'])) {
    $idModifier = ctype_digit((string)$_GET['modifier']) ? (int)$_GET['modifier'] : 0;
    if ($idModifier <= 0) {
        header('Location: mes-annonces.php');
        exit;
    }
    $st = $pdo->prepare('SELECT * FROM annonces WHERE id = :id AND id_conducteur = :c');
    $st->execute([':id' => $idModifier, ':c' => $u['id']]);
    $annonce = $st->fetch();
    if (!$annonce) {
        header('Location: mes-annonces.php');
        exit;
    }

    $d['id_annonce'] = (int)$annonce['id'];
    $d['type_trajet'] = $annonce['regulier'] ? 'regulier' : 'ponctuel';
    $d['depart'] = $annonce['depart'];
    $d['arrivee'] = $annonce['arrivee'];
    $d['date'] = $annonce['date'];
    $d['heure'] = substr((string)$annonce['heure'], 0, 5);
    $d['heure_arrivee'] = !empty($annonce['heure_arrivee']) ? substr((string)$annonce['heure_arrivee'], 0, 5) : '';
    $d['date_fin'] = $annonce['date_fin'] ?? '';
    $d['jours'] = $annonce['jours_semaine'] ? explode(',', $annonce['jours_semaine']) : [];
    $d['aller_retour'] = $annonce['aller_retour'] ? 'oui' : 'non';
    $d['heure_retour'] = !empty($annonce['heure_retour']) ? substr((string)$annonce['heure_retour'], 0, 5) : '';
    $d['heure_retour_arrivee'] = !empty($annonce['heure_retour_arrivee']) ? substr((string)$annonce['heure_retour_arrivee'], 0, 5) : '';
    $d['places'] = (int)$annonce['places'];
    $d['vehicule'] = $annonce['vehicule'] ?? '';
    $d['message'] = $annonce['message'] ?? '';
    $d['afficher_telephone'] = (int)$annonce['afficher_telephone'];
    $d['afficher_email'] = (int)$annonce['afficher_email'];
    foreach (array_keys(PREFERENCES) as $cle) {
        $d[$cle] = (int)$annonce[$cle];
    }
    $titre = "Modifier l'annonce";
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
    $d['jours'] = is_array($saisie['jours'] ?? null) ? $saisie['jours'] : [];
    $d['aller_retour'] = ($saisie['aller_retour'] ?? 'non') === 'oui' ? 'oui' : 'non';
    $d['afficher_email'] = isset($saisie['afficher_email']) ? 1 : 0;
    $d['afficher_telephone'] = isset($saisie['afficher_telephone']) ? 1 : 0;
    foreach (array_keys(PREFERENCES) as $cle) {
        $d[$cle] = isset($saisie[$cle]) ? 1 : 0;
    }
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
$jours_reguliers = array_intersect_key($noms_jours, array_flip(JOURS));
$placesDebut = ($d['id_annonce'] && (int)$d['places'] === 0) ? 0 : 1;

$scripts = ['js/trajet-utils.js', 'js/publier.js', 'js/accueil.js'];
require 'php/entete.php';
?>
<h1 class="mb-4"><?= $d['id_annonce'] ? "Modifier l'annonce" : 'Proposer un trajet' ?></h1>
<?php if ($d['id_annonce']): ?>
    <div class="mb-3">
        <a href="mes-annonces.php" class="text-white text-decoration-none d-inline-flex align-items-center gap-1">&lsaquo; Retour</a>
    </div>
<?php endif; ?>

<?php if (!empty($_SESSION['erreurs'])): ?>
    <div class="alert alert-danger mb-4" role="alert">
        <strong>Erreur<?= count($_SESSION['erreurs']) > 1 ? 's' : '' ?> :</strong>
        <ul class="mb-0 ps-3">
            <?php foreach ($_SESSION['erreurs'] as $err): ?>
                <li><?= e($err) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
    <?php unset($_SESSION['erreurs']); ?>
<?php endif; ?>

<form method="post" action="php/validation_publier.php" class="publier-form" data-lieux="<?= $lieux_json ?>" data-nouveau-lieu="nouveau">
    <?= csrf_field() ?>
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
                    <div class="bb-itinerary-group d-flex align-items-center align-items-lg-end gap-2 px-3 py-1 px-lg-0 py-lg-0">
                        <div class="row g-0 g-lg-3 align-items-center align-items-lg-end flex-grow-1">
                            <div class="col-12 col-lg-6">
                                <label class="publier-label d-none d-lg-block mb-1" for="depart_libelle">Lieu de départ</label>
                                <div class="bb-location-field bb-location-depart position-relative d-flex align-items-center px-lg-3 pb-1 pb-lg-0 mb-1 mb-lg-0">
                                    <input type="hidden" name="depart" id="depart_id" value="<?= e($d['depart']) ?>">
                                    <input type="hidden" name="depart_lat" id="depart_lat" value="<?= e($d['depart_lat']) ?>">
                                    <input type="hidden" name="depart_lon" id="depart_lon" value="<?= e($d['depart_lon']) ?>">
                                    <input type="text"
                                           class="form-control border-0 shadow-none bg-transparent px-0 bb-location-input"
                                           name="depart_libelle"
                                           id="depart_libelle"
                                           autocomplete="off"
                                           role="combobox"
                                           aria-autocomplete="list"
                                           aria-expanded="false"
                                           aria-controls="suggestions-depart"
                                           aria-label="Lieu de départ"
                                           placeholder="Point de départ"
                                           value="<?= e($d['depart_libelle']) ?>"
                                           required>
                                    <ul class="dropdown-menu w-100 bb-autocomplete-menu" id="suggestions-depart" role="listbox" aria-label="Suggestions de départ"></ul>
                                </div>
                            </div>
                            <div class="col-12 col-lg-6">
                                <label class="publier-label d-none d-lg-block mb-1" for="arrivee_libelle">Lieu d'arrivée</label>
                                <div class="bb-location-field position-relative d-flex align-items-center px-lg-3">
                                    <input type="hidden" name="arrivee" id="arrivee_id" value="<?= e($d['arrivee']) ?>">
                                    <input type="hidden" name="arrivee_lat" id="arrivee_lat" value="<?= e($d['arrivee_lat']) ?>">
                                    <input type="hidden" name="arrivee_lon" id="arrivee_lon" value="<?= e($d['arrivee_lon']) ?>">
                                    <input type="text"
                                           class="form-control border-0 shadow-none bg-transparent px-0 bb-location-input"
                                           name="arrivee_libelle"
                                           id="arrivee_libelle"
                                           autocomplete="off"
                                           role="combobox"
                                           aria-autocomplete="list"
                                           aria-expanded="false"
                                           aria-controls="suggestions-arrivee"
                                           aria-label="Lieu d'arrivée"
                                           placeholder="Point d'arrivée"
                                           value="<?= e($d['arrivee_libelle']) ?>"
                                           required>
                                    <ul class="dropdown-menu w-100 bb-autocomplete-menu" id="suggestions-arrivee" role="listbox" aria-label="Suggestions d'arrivée"></ul>
                                </div>
                            </div>
                        </div>
                        <button type="button"
                                class="btn rounded-circle border-0 p-0 d-inline-flex align-items-center justify-content-center flex-shrink-0 bb-invert-btn bb-invert-btn-desktop"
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
                        <input class="form-control publier-control" type="text" name="vehicule" id="vehicule" maxlength="100" value="<?= e($d['vehicule']) ?>" placeholder="Ex. voiture électrique">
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
                    <legend class="publier-label">Préférences</legend>
                    <div class="row g-2">
                        <?php foreach (PREFERENCES as $cle => $libelle): ?>
                            <div class="col-6">
                                <input class="publier-pref-input" type="checkbox" id="<?= e($cle) ?>" name="<?= e($cle) ?>" value="1"<?= checked((int)$d[$cle] === 1) ?>>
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
                        <?php for ($nombre = $placesDebut; $nombre <= 8; $nombre++): ?>
                            <input class="publier-place-input" type="radio" id="places-<?= $nombre ?>" name="places" value="<?= $nombre ?>"<?= checked((int)$d['places'] === $nombre) ?> required>
                            <label class="publier-place-label" for="places-<?= $nombre ?>"><?= $nombre ?></label>
                        <?php endfor; ?>
                    </div>
                </fieldset>

                <fieldset class="mb-4">
                    <legend class="publier-label">Coordonnées visibles sur l'annonce</legend>
                    <div class="row g-2">
                        <div class="col-6">
                            <input class="publier-pref-input" type="checkbox" id="afficher_email" name="afficher_email" value="1"<?= checked((int)$d['afficher_email'] === 1) ?>>
                            <label class="publier-pref-label p-2" for="afficher_email">Afficher mon email</label>
                        </div>
                        <div class="col-6">
                            <input class="publier-pref-input" type="checkbox" id="afficher_telephone" name="afficher_telephone" value="1"<?= checked((int)$d['afficher_telephone'] === 1) ?>>
                            <label class="publier-pref-label p-2" for="afficher_telephone">Afficher mon téléphone</label>
                        </div>
                    </div>
                </fieldset>

                <div class="mb-4">
                    <label class="publier-label" for="message">Description</label>
                    <textarea class="form-control publier-control publier-description" name="message" id="message" maxlength="2000" placeholder="Ajoutez quelques informations sur votre trajet"><?= e($d['message']) ?></textarea>
                </div>

                <button type="submit" class="btn btn-bb-primary w-100 mt-auto py-3 fs-5"><?= $d['id_annonce'] ? 'Enregistrer les modifications' : 'Publier le trajet' ?></button>
            </section>
        </div>
    </div>
</form>
<?php require 'php/pied.php'; ?>
