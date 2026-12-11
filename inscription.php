<?php
/**
 * Page d'inscription
 * 
 * On arrive à cette page via un lien ou après une validation ratée dans php/validation_inscription.php
 */
require_once 'secret.php';
require_once 'config.php';
demarrer_session();
$prenom_inscrit = $_SESSION['inscription_ok'] ?? null;
unset($_SESSION['inscription_ok']);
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
<form method="post" action="php/validation_inscription.php" enctype="multipart/form-data">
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
        <label for="mot_de_passe" class="bb-label">Votre mot de passe :</label>
        <input type="password" class="bg-white text-dark form-control" id="mot_de_passe" placeholder="Mot de passe (6 caractères min)" name="mot_de_passe" required>
    </div>

    <div class="col-12 col-md-6">
        <label for="ConfirmerMdp" class="bb-label">Confirmer mot de passe :</label>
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
        <label class="bb-label d-block">Sélectionner un avatar :</label>
        <div class="d-flex flex-wrap gap-2">
                        <?php foreach (AVATARS as $index => $avatar): ?>
      <input type="radio" class="btn-check" name="avatar"
             id="avatar<?= $index ?>" value="<?= e($avatar) ?>">
      <label class="btn btn-outline-light p-1" for="avatar<?= $index ?>">
        <img src="docs/assets/avatars/<?= e($avatar) ?>"
             alt="Avatar <?= $index + 1 ?>"
             class="rounded-circle" width="40" height="40">
            </label>
        <?php endforeach; ?>
        </div>
    </div>
    
    <div class="col-12 col-md-6 d-flex flex-column mb-3">
        <label for="image_profil" class="bb-label">Importer une image :</label>
        <input type="file" accept="image/*" class="import-file primary-dark text-light form-control"
            id="image_profil" name="ImporterUnFichier">
    </div>

</div>
</div>
    <div class="col-10 col-md-6 mb-2 mx-auto text-center">
        <button type="submit" class="btn btn-bb-primary w-100">S'inscrire</button>
</div>

<div class="inscription col-12 col-md-6 mb-3 mx-auto d-flex justify-content-between align-items-center">
    <span>Vous avez déjà un compte ?</span>
    <a href="connexion.php" class="bb-text">Se connecter</a>
</div>

</form>
</section>
</div>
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
<script>
const fichier = document.getElementById('image_profil');
const avatars = document.querySelectorAll('input[name="avatar"]');

fichier.addEventListener('change', function () {
    if (fichier.files.length > 0) {
        avatars.forEach(function (a) { a.checked = false; });
    }
});

avatars.forEach(function (a) {
    a.addEventListener('change', function () { fichier.value = ''; });
});
</script>
<?php if ($prenom_inscrit !== null): ?>
<div class="modal fade" id="modalInscriptionOk" tabindex="-1" aria-labelledby="modalInscriptionOkLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content bb-modal">
            <div class="modal-header border-primary border-opacity-25">
                <h5 class="modal-title" id="modalInscriptionOkLabel">Bienvenue <?= e($prenom_inscrit) ?> !</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Fermer"></button>
            </div>
            <div class="modal-body">
                <p class="mb-0">Votre compte a bien été créé. Vous pouvez maintenant vous connecter.</p>
            </div>
            <div class="modal-footer border-primary border-opacity-25">
                <a href="index.php" class="btn btn-outline-light">Retour à l'accueil</a>
                <a href="connexion.php" class="btn btn-bb-primary">Se connecter</a>
            </div>
        </div>
    </div>
</div>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const modalEl = document.getElementById('modalInscriptionOk');
    if (modalEl && typeof bootstrap !== 'undefined') {
        new bootstrap.Modal(modalEl).show();
    }
});
</script>
<?php endif; ?>
<script>
document.querySelectorAll('input:not([type=password]):not([type=file]):not([type=radio]), select').forEach(c => {
    c.value = sessionStorage.getItem(c.name) || c.value;
    c.oninput = () => sessionStorage.setItem(c.name, c.value);
});
</script>
<?php require 'php/pied.php'; ?>
