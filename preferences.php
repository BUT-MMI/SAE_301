<?php
/**
 * Page de préférences
 * 
 * On peut mettre à jour les préférences. Certaines de ces informations sont préremplies dans le formulaire de publier.php
 */
require_once 'secret.php';
require_once 'config.php';
$titre = 'Mes préférences';
$u = exiger_connexion();
$st = getPDO()->prepare('SELECT * FROM utilisateurs WHERE id = :id');
$st->execute([':id' => $u['id']]);
$p = $st->fetch();
require 'php/entete.php';

?>

<h1>Mes préférences</h1>
<?php if (isset($_GET['ok'])): ?>
    <p>Préférences mises à jour.</p>
<?php endif; ?>
<?php if (isset($_GET['erreur'])): ?>
    <p>
        <strong>Erreur :</strong> données invalides.
    </p>
<?php endif; ?>

<form method="post" action="php/validation_preferences.php">
    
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