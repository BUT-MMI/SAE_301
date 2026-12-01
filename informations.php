<?php
/**
 * Page d'informations du profil
 * 
 * On peut mettre à jour les informations du profil. Certaines de ces informations sont préremplies dans le formulaire de publier.php
 */
require_once 'secret.php';
require_once 'config.php';
$titre = 'Mes informations';
$u = exiger_connexion();
$st = getPDO()->prepare('SELECT * FROM utilisateurs WHERE id = :id');
$st->execute([':id' => $u['id']]);
$p = $st->fetch();
require 'php/entete.php';

?>

<h1>Mes informations</h1>
<?php if (isset($_GET['ok'])): ?>
    <p>Informations mises à jour.</p>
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

    <p>
        <input type="submit" value="Enregistrer">
    </p>
</form>