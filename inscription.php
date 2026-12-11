<?php
/**
 * Page d'inscription
 * 
 * On arrive à cette page via un lien ou après une validation ratée dans php/validation_inscription.php
 */
require_once 'secret.php';
require_once 'config.php';
$titre = 'Inscription';
require 'php/entete.php';
?>

<div class="row justify-content-center">
    <section class="col-12 col-md-10 col-lg-8">
<h1 class="text-center">Inscription</h1>

<div class="bb-light-red">
<?php if (!empty($_GET['erreur'])): ?>
    <p>
        <?= e($_GET['erreur']) ?>
    </p>
<?php endif; ?>
</div>
<form method="post" action="php/validation_inscription.php">
    <div class="container">
    <div class="row justify-content-center g-3">
    <div class="col-12 col-md-6">
        <label for="prenom" class="bb-label">Prénom :</label>
        <input type="text" class="bg-white text-dark form-control" id="prenom" placeholder="Prénom" name="prenom" required>
    </div>

    <div class="col-12 col-md-6">
        <label for="nom" class="bb-label">Nom :</label>
        <input type="text" class="bg-white text-dark form-control" id="nom" placeholder="Nom" name="nom" required>
    </div>

    <div class="col-12 col-md-6">
        <label for="email" class="bb-label">Votre Email :</label>
        <input type="email" class="bg-white text-dark form-control" id="email" placeholder="exemple@etu.univ-amu.fr" name="email" required>
    </div>

    <div class="col-12 col-md-6">
        <label for="telephone" class="bb-label">Téléphone :</label>
        <input type="tel" class="bg-white text-dark form-control" id="telephone" placeholder="Numéro de téléphone" name="telephone">
    </div>

    <div class="col-12 col-md-6">
        <label for="motdepasse" class="bb-label">Votre mot de passe :</label>
        <input type="password" class="bg-white text-dark form-control" id="mot_de_passe" placeholder="Mot de passe (6 caractères min)" name="mot_de_passe" required>
    </div>

    <div class="col-12 col-md-6">
        <label for="confirm_password" class="bb-label">Confirmer mot de passe :</label>
        <input type="password" class="bg-white text-dark form-control" id="ConfirmerMdp" placeholder="Confirmer votre mot de passe" name="ConfirmerMdp" required>
    </div>

    
    <div class="col-12 col-md-6">
        <label for="formation" class="bb-label">Diplôme :</label>
    <select class="form-select" id="formation" name="formation" required>
        <option value="" selected disabled hidden>Diplôme</option>
        <option value="MMI">MMI</option>
        <option value="Info">Info</option>
    </select>
</div>

    <div class="col-12 col-md-6">
        <label for="annee" class="bb-label">Année :</label>
    <select class="form-select" id="annee" name="annee" required>
        <option value="" selected disabled hidden> Année</option>
        <option value="1">1</option>
        <option value="2">2</option>
        <option value="3">3</option>
    </select>
</div>

    <div class="col-12 col-md-6 mb-3">
        <label class="bb-label">Sélectionner un avatar :</label>
        <button class="btn btn-light btn-sm dropdown-toggle"
                            type="button"
                            data-bs-toggle="dropdown"
                            aria-expanded="false"
                            aria-label="Changer d'avatar">
                    </button>
        <div class="dropdown-menu p-2">
                        <?php foreach (AVATARS as $index => $avatar): ?>
                            <label class="dropdown-item d-flex align-items-center gap-2">
                                <input type="hidden" name="avatar" value="<?= e($avatar) ?>">
                                    <img src="docs/assets/avatars/<?= e($avatar) ?>" alt="" class="rounded-circle" width="40" height="40">
                                    <span>Avatar <?= $index + 1 ?></span>
                                    <?php if (($p['avatar'] ?? '') === $avatar): ?>
                                        <span class="visually-hidden">(actuel)</span>
                                    <?php endif; ?>
                                    </label>
                        <?php endforeach; ?>
        </div>
    </div>
    
    <div class="col-12 col-md-6 mb-3">
        <label class="bb-label">Importer une image :</label>
        <input type="file" accept="image/*" class="import-file primary-dark text-light form-control" id="email" placeholder="Importer un fichier" name="ImporterUnFichier">
    </div>

</div>
</div>
</div>
    <div class="col-10 col-md-8 mb-2 mx-auto text-center">
        <button type="submit" class="btn btn-bb-primary w-100">S'inscrire</button>
</div>

<div class="inscription col-12 col-md-6 mb-3 mx-auto d-flex justify-content-between align-items-center">
    <span>Vous avez déjà un compte ?</span>
    <a href="connexion.php" class="bb-text">Se connecter</a>
</div>
<p>

</div>
</form>
<script>
const confirmation = document.getElementById('ConfirmerMdp');

confirmation.addEventListener('input', function () {
    if (confirmation.value !== document.getElementById('mot_de_passe').value) {
        confirmation.setCustomValidity('Les mots de passe ne sont pas identiques');
    } else {
        confirmation.setCustomValidity('');
    }
});
</script>
<?php require 'php/pied.php'; ?>
