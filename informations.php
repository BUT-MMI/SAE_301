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

<link href="bootstrap/css/bootstrap.min.css" rel="stylesheet">
<link href="style.css" rel="stylesheet">

<div class="row justify-content-center">
    <section class="col-12 col-md-10 col-lg-8">
        <a href="profil.php" class="d-inline-block small mb-3">&lt; Retour</a>
        <h1 class="text-center mb-4">Mes informations</h1>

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
                    <label for="prenom" class="form-label bb-label mb-1">Prénom :</label>
                    <input class="bg-white text-dark form-control" type="text" id="prenom" name="prenom" value="<?= e($p['prenom']) ?>">
                </div>
                <div class="col-12 col-md-6">
                    <label for="nom" class="form-label bb-label mb-1">Nom :</label>
                    <input class="bg-white text-dark form-control" type="text" id="nom" name="nom" value="<?= e($p['nom']) ?>">
                 </div>
                <div class="col-12 col-md-6">
                    <label for="telephone" class="form-label bb-label mb-1">Téléphone :</label>
                    <input class="bg-white text-dark form-control" type="tel" id="telephone" name="telephone" value="<?= e($p['telephone']) ?>">
                </div>
                <div class="col-12 col-md-6">
                    <label for="email" class="form-label bb-label mb-1">Email :</label>
                    <input class="bg-white text-dark form-control" type="email" id="email" name="email" value="<?= e($p['email']) ?>">
                </div>
                <div class="col-12 col-md-12 col-md-justify-center">
                    <label for="motdepasse" class="form-label bb-label mb-1">Mot de passe :</label>
                    <input class="bg-white text-dark form-control" type="password" id="motdepasse" name="motdepasse" value="<?= e($p['motdepasse']) ?>">
                </div>
                <div class="col-4 col-md-8 mx-auto mt-4">
                    <input class="btn btn-bb-primary w-100" type="submit" value="Modifier">
                </div>
            </div>
        </form>
    </section>
</div>
<script src="bootstrap/js/bootstrap.bundle.min.js"></script>
<?php require 'php/pied.php'; ?>