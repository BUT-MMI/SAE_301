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
    <div class="form-group mb-3">
        <label for="email">Votre Email :</label>
        <input type="email" class="form-control" id="email" placeholder="exemple@etu.univ-amu.fr" name="email" required>
    </div>

    <div class="form-group mb-3">
        <label for="mot_de_passe">Votre Mot de passe :</label>
        <input type="password" class="form-control" id="mot_de_passe" placeholder="Mot de passe" name="mot_de_passe" required>
    </div>

    <div class="form-group form-check mb-3">
        <input type="checkbox" class="form-check-input" id="exampleCheck1">
        <label class="form-check-label" for="exampleCheck1">Afficher mot de passe</label>
    </div>

    <div class="col-10 mx-auto col-lg-3 mx-lg-0 text-center mb-3">
        <button type="submit" class="btn btn-bb-primary w-100">Se connecter</button>
    </div>

</form>
<p>
    Vous n'avez pas de compte ? <a href="inscription.php">S'inscrire</a>
</p>
<p>
    <style>
        .select { user-select: all; }
    </style>
    <small>Comptes tests : <span class="select">user1@etu.univ-amu.fr</span>/<span class="select">user111</span>, <span class="select">user2@etu.univ-amu.fr</span>/<span class="select">user222</span></small>
</p>
<?php require 'php/pied.php'; ?>
