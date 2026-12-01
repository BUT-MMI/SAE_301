<?php
/**
 * Page de profil
 * 
 * On peut mettre à jour le profil. Le formulaire est prérempli avec les données de la 
 * base de données. Certaines de ces informations sont préremplies dans le formulaire de publier.php
 */
require_once 'secret.php';
require_once 'config.php';
$titre = 'Mon profil';
$u = exiger_connexion();
$st = getPDO()->prepare('SELECT * FROM utilisateurs WHERE id = :id');
$st->execute([':id' => $u['id']]);
$p = $st->fetch();
require 'php/entete.php';

?>
<link href="bootstrap/css/bootstrap.min.css" rel="stylesheet">

<div class="bg-dark text-white d-flex flex-column min-vh-100">
    <main class="container my-5 flex-grow-1">
        <div class="row justify-content-center">
            <div class="col-12 col-md-8 col-lg-6">
                <h1 class="h3 text-center mb-4 d-none d-md-block">Profil</h1>

                <div class="card text-dark mb-3">
                    <div class="card-body d-flex align-items-center gap-3">
                        <span class="badge rounded-circle bg-primary fs-5 p-3">L</span>
                        <div>
                            <h2 class="h6 mb-1"><?= e($p['prenom'] . ' ' . $p['nom']) ?></h2>
                            <a href="mes-annonces.php" class="text-decoration-none text-secondary small">Voir mes annonces</a>
                        </div>
                    </div>
                </div>

                <div class="list-group">
                    <a href="#" class="list-group-item list-group-item-action">Informations</a>
                    <a href="#" class="list-group-item list-group-item-action">Préférences</a>
                </div>
            </div>
        </div>
    </main>

</div>

<script src="bootstrap/js/bootstrap.bundle.min.js"></script>

<h1>Mon profil</h1>
<?php if (isset($_GET['ok'])): ?>
    <p>Profil mis à jour.</p>
<?php endif; ?>
<?php if (isset($_GET['erreur'])): ?>
    <p>
        <strong>Erreur :</strong> données invalides.
    </p>
<?php endif; ?>

<form method="post" action="php/validation_profil.php">
    <p>
        <label>Prénom : <input type="text" name="prenom" value="<?= e($p['prenom']) ?>" required></label>
    </p>
    <p>
        <label>Nom : <input type="text" name="nom" value="<?= e($p['nom']) ?>" required></label>
    </p>
    <p>
        <label>Diplôme :
        <select name="formation">
                <option value="MMI"<?= selected($p['formation'] == "MMI") ?>>MMI</option>
                <option value="Info"<?= selected($p['formation'] == "Info") ?>>Info</option>
        </select></label>
    </p>
    <p>
        <label>Année :
        <select name="annee">
            <option value="1"<?= selected($p['annee'] == "1") ?>>1</option>
            <option value="2"<?= selected($p['annee'] == "2") ?>>2</option>
            <option value="3"<?= selected($p['annee'] == "3") ?>>3</option>
        </select></label>
    </p>
    <p>
        <label>Téléphone : <input type="tel" name="telephone" value="<?= e($p['telephone']) ?>"></label>
    </p>
    <p>
        <label>Bio : <textarea name="bio"><?= e($p['bio']) ?></textarea></label>
    </p>
    <p>
        <label>Véhicule : <input type="text" name="vehicule" value="<?= e($p['vehicule']) ?>"></label>
    </p>

    <fieldset>
        <legend>Préférences</legend>
        <?php foreach (PREFERENCES as $cle => $libelle): ?>
            <p>
                <?= e($libelle) ?> : 
                <label><input type="radio" name="<?= $cle ?>" value="1"<?= checked($p[$cle] == 1) ?>> Oui</label>
                <label><input type="radio" name="<?= $cle ?>" value="0"<?= checked($p[$cle] == 0) ?>> Non</label>
            </p>
        <?php endforeach; ?>
    </fieldset>

    <fieldset>
        <legend>Avatar</legend>
        <?php foreach (AVATARS as $av): ?>
            <label><input type="radio" name="avatar" value="<?= e($av) ?>"<?= checked($p['avatar'] == $av) ?>> <?= e($av) ?></label>
        <?php endforeach; ?>
    </fieldset>

    <p>
        <input type="submit" value="Enregistrer">
    </p>
</form>
<?php require 'php/pied.php'; ?>
