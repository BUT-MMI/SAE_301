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

<div class="row justify-content-center">
    <section class="col-12 col-md-10 col-lg-8">
        <a href="profil.php" class="d-inline-block small mb-3">&lt; Retour</a>
        <h1 class="h4 text-center mb-4">Mes informations</h1>

        <?php if (isset($_GET['ok'])): ?>
            <p class="alert alert-success py-2" role="status">Informations mises à jour.</p>
        <?php endif; ?>
        <?php if (isset($_GET['erreur'])): ?>
            <p class="alert alert-danger py-2" role="alert">
                <strong>Erreur :</strong> données invalides.
            </p>
        <?php endif; ?>

        <form method="post" action="php/validation_profil.php">
            <div class="row g-3">
                <div class="col-12 col-md-6">
                    <label for="prenom" class="form-label text-secondary mb-1">Prénom :</label>
                    <input class="form-control" type="text" id="prenom" name="prenom" value="<?= e($p['prenom']) ?>" required>
                </div>
                <div class="col-12 col-md-6">
                    <label for="nom" class="form-label text-secondary mb-1">Nom :</label>
                    <input class="form-control" type="text" id="nom" name="nom" value="<?= e($p['nom']) ?>" required>
                </div>
                <div class="col-12 col-md-6">
                    <label for="formation" class="form-label text-secondary mb-1">Diplôme :</label>
                    <select class="form-select" id="formation" name="formation">
                        <option value="MMI"<?= selected($p['formation'] == "MMI") ?>>MMI</option>
                        <option value="Info"<?= selected($p['formation'] == "Info") ?>>Info</option>
                    </select>
                </div>
                <div class="col-12 col-md-6">
                    <label for="annee" class="form-label text-secondary mb-1">Année :</label>
                    <select class="form-select" id="annee" name="annee">
                        <option value="1"<?= selected($p['annee'] == "1") ?>>1</option>
                        <option value="2"<?= selected($p['annee'] == "2") ?>>2</option>
                        <option value="3"<?= selected($p['annee'] == "3") ?>>3</option>
                    </select>
                </div>
                <div class="col-12 col-md-6">
                    <label for="telephone" class="form-label text-secondary mb-1">Téléphone :</label>
                    <input class="form-control" type="tel" id="telephone" name="telephone" value="<?= e($p['telephone']) ?>">
                </div>
                <div class="col-12 col-md-6">
                    <label for="vehicule" class="form-label text-secondary mb-1">Véhicule :</label>
                    <input class="form-control" type="text" id="vehicule" name="vehicule" value="<?= e($p['vehicule']) ?>">
                </div>
                <div class="col-12">
                    <label for="bio" class="form-label text-secondary mb-1">Bio :</label>
                    <textarea class="form-control" id="bio" name="bio" rows="3"><?= e($p['bio']) ?></textarea>
                </div>
                <div class="col-12 col-md-7 mx-auto mt-4">
                    <input class="btn btn-bb-primary w-100" type="submit" value="Enregistrer">
                </div>
            </div>
        </form>
    </section>
</div>