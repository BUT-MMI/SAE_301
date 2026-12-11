<?php
/**
 * Page de connexion.
 * 
 * Pour démarrer le projet, il y a deux comptes crées.
 */
require_once 'secret.php';
require_once 'config.php';
$titre = 'Connexion';
require 'php/entete.php';
?>
<h1 class="text-center">Connexion</h1>
<?php if (!empty($_GET['erreur'])): ?>
    <p>
        <strong>Erreur :</strong> <?= e($_GET['erreur']) ?>
    </p>
<?php endif; ?>

<form method="post" action="php/validation_connection.php">
    <div class="form-group col-12 col-md-6 mb-3 mx-auto">
        <label for="email" class="bb-label">Votre Email :</label>
        <input type="email" class="bg-white text-dark form-control" id="email" placeholder="exemple@etu.univ-amu.fr" name="email" required>
    </div>

    <div class="form-group col-12 col-md-6 mx-auto">
        <label for="mot_de_passe" class="bb-label">Votre Mot de passe :</label>
        <input type="password" class="bg-white text-dark form-control" id="mot_de_passe" placeholder="Mot de passe" name="mot_de_passe" required>
    </div>

    <div class="inscription col-12 col-md-6 mb-3 mx-auto d-flex justify-content-end align-items-right">
        <a href="informations.php" class="bb-text">Mot de passe oublié</a>
    </div>    

    <div class="col-10 col-md-6 mb-2 mx-auto text-center">
        <button type="submit" class="btn btn-bb-primary w-100">Se connecter</button>
    </div>

</form>
<div class="inscription col-12 col-md-6 mb-3 mx-auto d-flex justify-content-between align-items-center">
    <span>Vous n'avez pas de compte ?</span>
    <a href="inscription.php" class="bb-text">S'inscrire</a>
</div>
<p>
    <style>
        .select { user-select: all; }
    </style>
    <small>Comptes tests : <span class="select">user1@etu.univ-amu.fr</span>/<span class="select">user111</span>, <span class="select">user2@etu.univ-amu.fr</span>/<span class="select">user222</span></small>
</p>
<script>
document.querySelectorAll('input:not([type=password])').forEach(c => {
    c.value = sessionStorage.getItem(c.name) || c.value;
    c.oninput = () => sessionStorage.setItem(c.name, c.value);
});
</script>
<?php require 'php/pied.php'; ?>
