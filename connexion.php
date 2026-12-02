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
<h1>Connexion</h1>
<?php if (!empty($_GET['erreur'])): ?>
    <p>
        <strong>Erreur :</strong> <?= e($_GET['erreur']) ?>
    </p>
<?php endif; ?>
<form method="post" action="php/validation_connection.php">
    <p>
        <form>
            <div class="form-group">
        <label>Votre Email : <input type="email" name="email" required></label>
    </p>

    <form>
  <div class="form-group">
    <label for="exampleInputEmail1">Email address</label>
    <input type="email" class="form-control" id="exampleInputEmail1" aria-describedby="emailHelp" placeholder="Enter email">
    <small id="emailHelp" class="form-text text-muted">We'll never share your email with anyone else.</small>
  </div>
  <div class="form-group">
    <label for="exampleInputPassword1">Mot de passe</label>
    <input type="password" class="form-control" id="exampleInputPassword1" placeholder="Password">
  </div>
  <div class="form-group form-check">
    <input type="checkbox" class="form-check-input" id="exampleCheck1">
    <label class="form-check-label" for="exampleCheck1">Check me out</label>
  </div>
  <button type="submit" class="btn btn-primary">Submit</button>
</form>

    <p>
        <label>Votre Mot de passe : <input type="password" name="mot_de_passe" required></label>
    </p>
    <p>
        <div class="col-10 mx-auto col-lg-3 mx-lg-0 text-center">
            <button type="submit" class="btn btn-bb-primary w-100 bb-search-submit">Se connecter</button>
        </div>
    </p>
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
