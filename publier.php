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
    'places' => 1,
    'vehicule' => $profil['vehicule'],
    'message' => '',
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

<form method="post" action="php/validation_publier.php" data-lieux="<?= $lieux_json ?>" data-nouveau-lieu="nouveau">
    <input type="hidden" name="id_annonce" value="<?= e($d['id_annonce']) ?>">

    <fieldset>
        <legend>Type de trajet</legend>
        <label><input type="radio" name="type_trajet" value="ponctuel"<?= checked($d['type_trajet'] == 'ponctuel') ?>> Ponctuel</label>
        <label><input type="radio" name="type_trajet" value="regulier"<?= checked($d['type_trajet'] == 'regulier') ?>> Régulier</label>
    </fieldset>

    <fieldset>
        <legend>Lieu de départ</legend>
        <div class="bb-itinerary-group bb-location-field position-relative d-flex align-items-center px-3 py-2">
            <input type="hidden" name="depart" id="depart_id" value="<?= e($d['depart']) ?>">
            <input type="hidden" name="depart_lat" id="depart_lat" value="<?= e($d['depart_lat']) ?>">
            <input type="hidden" name="depart_lon" id="depart_lon" value="<?= e($d['depart_lon']) ?>">
            <input type="text"
                   class="form-control border-0 shadow-none bg-transparent px-0 bb-location-input"
                   name="depart_libelle"
                   id="depart_libelle"
                   autocomplete="off"
                   placeholder="Point de départ"
                   aria-label="Point de départ"
                   value="<?= e($d['depart_libelle']) ?>">
            <ul class="dropdown-menu w-100 bb-autocomplete-menu" id="suggestions-depart" aria-label="Suggestions de départ"></ul>
        </div>
    </fieldset>

    <fieldset>
        <legend>Lieu d'arrivée</legend>
        <div class="bb-itinerary-group bb-location-field position-relative d-flex align-items-center px-3 py-2">
            <input type="hidden" name="arrivee" id="arrivee_id" value="<?= e($d['arrivee']) ?>">
            <input type="hidden" name="arrivee_lat" id="arrivee_lat" value="<?= e($d['arrivee_lat']) ?>">
            <input type="hidden" name="arrivee_lon" id="arrivee_lon" value="<?= e($d['arrivee_lon']) ?>">
            <input type="text"
                   class="form-control border-0 shadow-none bg-transparent px-0 bb-location-input"
                   name="arrivee_libelle"
                   id="arrivee_libelle"
                   autocomplete="off"
                   placeholder="Point d'arrivée"
                   aria-label="Point d'arrivée"
                   value="<?= e($d['arrivee_libelle']) ?>">
            <ul class="dropdown-menu w-100 bb-autocomplete-menu" id="suggestions-arrivee" aria-label="Suggestions d'arrivée"></ul>
        </div>
    </fieldset>

    <p>
        Date de départ : <input type="date" name="date" value="<?= e($d['date']) ?>" required>
        Heure de départ : <input type="time" name="heure" value="<?= e($d['heure']) ?>" required>
        Heure d'arrivée (facultative) : <input type="time" name="heure_arrivee" value="<?= e($d['heure_arrivee']) ?>">
    </p>

    <div id="section-regulier">
        <p>
            Date de fin : <input type="date" name="date_fin" value="<?= e($d['date_fin']) ?>">
        </p>
        <fieldset>
            <legend>Jours de la semaine</legend>
            <?php foreach ($noms_jours as $code => $nom): ?>
                <label><input type="checkbox" name="jours[]" value="<?= $code ?>"<?= checked(in_array($code, $d['jours'])) ?>> <?= $nom ?></label>
            <?php endforeach; ?>
        </fieldset>
    </div>

    <fieldset>
        <legend>Trajet retour ?</legend>
        <label><input type="radio" name="aller_retour" value="oui"<?= checked($d['aller_retour'] == 'oui') ?>> Oui</label>
        <label><input type="radio" name="aller_retour" value="non"<?= checked($d['aller_retour'] == 'non') ?>> Non</label>
    </fieldset>
    <div id="section-retour">
        <p>
            Heure de retour : <input type="time" name="heure_retour" value="<?= e($d['heure_retour']) ?>">
        </p>
    </div>

    <p>
        Nombre de places : <input type="number" name="places" min="1" max="8" value="<?= e($d['places']) ?>" required>
    </p>
    <p>
        Véhicule : <input type="text" name="vehicule" value="<?= e($d['vehicule']) ?>">
    </p>

    <fieldset>
        <legend>Préférences</legend>
        <?php foreach (PREFERENCES as $cle => $libelle): ?>
            <p>
                <?= e($libelle) ?> :
                <label><input type="radio" name="<?= $cle ?>" value="1"<?= checked($d[$cle] == 1) ?>> Oui</label>
                <label><input type="radio" name="<?= $cle ?>" value="0"<?= checked($d[$cle] == 0) ?>> Non</label>

            </p>
        <?php endforeach; ?>
    </fieldset>

    <p>
        Message : <textarea name="message"><?= e($d['message']) ?></textarea>
    </p>

    <fieldset>
        <legend>Afficher mes coordonnées</legend>
        <p>
            Téléphone : 
            <label><input type="radio" name="afficher_telephone" value="1"<?= checked($d['afficher_telephone'] == 1) ?>> Oui</label>
            <label><input type="radio" name="afficher_telephone" value="0"<?= checked($d['afficher_telephone'] == 0) ?>> Non</label>
        </p>
        <p>
            Email : 
            <label><input type="radio" name="afficher_email" value="1"<?= checked($d['afficher_email'] == 1) ?>> Oui</label>
            <label><input type="radio" name="afficher_email" value="0"<?= checked($d['afficher_email'] == 0) ?>> Non</label>
        </p>
    </fieldset>

    <p>
        <input type="submit" value="Publier">
    </p>
</form>
<script src="js/publier.js"></script>
<script src="js/accueil.js"></script>
<?php require 'php/pied.php'; ?>