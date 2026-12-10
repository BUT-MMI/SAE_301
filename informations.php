<?php
/**
 * Page d'informations du profil
 *
 * Permet de mettre à jour les informations personnelles (prénom, nom,
 * téléphone, email et mot de passe).
 */
require_once 'secret.php';
require_once 'config.php';
$titre = 'Mes informations';
$u = exiger_connexion();
$st = getPDO()->prepare('SELECT * FROM utilisateurs WHERE id = :id');
$st->execute([':id' => $u['id']]);
$p = $st->fetch() ?: [];
require 'php/entete.php';
?>

<div class="row justify-content-center">
    <section class="col-12 col-md-10 col-lg-8">
        <a href="profil.php" class="d-inline-block small mb-3">&lt; Retour</a>
        <h1 class="mb-4">Mes informations</h1>

        <?php if (isset($_GET['ok'])): ?>
            <p class="alert alert-success py-2" role="status">Informations mises à jour.</p>
        <?php endif; ?>
        <?php if (isset($_GET['erreur'])): ?>
            <p class="alert alert-danger py-2" role="alert">
                <strong>Erreur :</strong>
                <?= $_GET['erreur'] === '1' || $_GET['erreur'] === '' ? 'données invalides.' : e((string)$_GET['erreur']) ?>
            </p>
        <?php endif; ?>

        <form method="post" action="php/validation_profil.php">
            <div class="row g-3">
                <div class="col-12 col-md-6">
                    <label for="prenom" class="form-label bb-label mb-1">Prénom :</label>
                    <input class="bg-white text-dark form-control" type="text" id="prenom" name="prenom" value="<?= e($p['prenom'] ?? '') ?>" required>
                </div>
                <div class="col-12 col-md-6">
                    <label for="nom" class="form-label bb-label mb-1">Nom :</label>
                    <input class="bg-white text-dark form-control" type="text" id="nom" name="nom" value="<?= e($p['nom'] ?? '') ?>" required>
                </div>
                <div class="col-12 col-md-6">
                    <label for="telephone" class="form-label bb-label mb-1">Téléphone :</label>
                    <input class="bg-white text-dark form-control" type="tel" id="telephone" name="telephone" value="<?= e($p['telephone'] ?? '') ?>">
                </div>
                <div class="col-12 col-md-6">
                    <label for="vehicule" class="form-label bb-label mb-1">Véhicule :</label>
                    <input class="bg-white text-dark form-control" type="text" id="vehicule" name="vehicule" maxlength="100" value="<?= e($p['vehicule'] ?? '') ?>" placeholder="Ex. voiture électrique">
                </div>
                <div class="col-12 col-md-6">
                    <label for="email" class="form-label bb-label mb-1">Email :</label>
                    <input class="bg-white text-dark form-control" type="email" id="email" name="email" value="<?= e($p['email'] ?? '') ?>" required>
                </div>
                <div class="col-12 col-md-6">
                    <label for="motdepasse" class="form-label bb-label mb-1">Mot de passe :</label>
                    <input class="bg-white text-dark form-control" type="password" id="motdepasse" name="motdepasse" autocomplete="new-password" placeholder="Laisser vide pour ne pas changer">
                </div>
                <div class="col-4 col-md-8 mx-auto mt-4">
                    <input class="btn btn-bb-primary w-100" type="submit" value="Modifier">
                </div>
            </div>
        </form>
    </section>
</div>

<?php require 'php/pied.php'; ?>
