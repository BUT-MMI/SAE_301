<?php
/**
 * Page de connexion.
 *
 * Pour démarrer le projet, il y a des comptes créés dans sql/schema.sql.
 */
require_once 'config.php';
$titre = 'Connexion';
require 'php/entete.php';
?>
<h1 class="text-center mb-4">Connexion</h1>
<?php if (!empty($_GET['erreur'])): ?>
    <div class="alert alert-danger col-12 col-md-6 mx-auto" role="alert">
        <strong>Erreur :</strong> <?= e($_GET['erreur']) ?>
    </div>
<?php endif; ?>

<form method="post" action="php/validation_connection.php">
    <?= csrf_field() ?>
    <div class="form-group col-12 col-md-6 mb-3 mx-auto">
        <label for="email" class="bb-label">Votre Email :</label>
        <input type="email" class="bg-white text-dark form-control" id="email" placeholder="exemple@etu.univ-amu.fr" name="email" autocomplete="email" required>
    </div>

    <div class="form-group col-12 col-md-6 mx-auto">
        <label for="mot_de_passe" class="bb-label">Votre Mot de passe :</label>
        <input type="password" class="bg-white text-dark form-control" id="mot_de_passe" placeholder="Mot de passe" name="mot_de_passe" autocomplete="current-password" required>
    </div>

    <div class="inscription col-12 col-md-6 mb-3 mx-auto d-flex justify-content-end align-items-center">
        <button type="button" class="btn btn-link p-0 bb-text text-decoration-underline" data-bs-toggle="modal" data-bs-target="#modalMdpOublie">Mot de passe oublié ?</button>
    </div>

    <div class="col-10 col-md-6 mb-2 mx-auto text-center">
        <button type="submit" class="btn btn-bb-primary w-100">Se connecter</button>
    </div>
</form>

<div class="inscription col-12 col-md-6 mb-3 mx-auto d-flex justify-content-between align-items-center">
    <span>Vous n'avez pas de compte ?</span>
    <a href="inscription.php" class="bb-text">S'inscrire</a>
</div>

<p class="text-center mt-4">
    <small>Comptes tests : <span class="select">user1@etu.univ-amu.fr</span>/<span class="select">user111</span>, <span class="select">user2@etu.univ-amu.fr</span>/<span class="select">user222</span></small>
</p>

<div class="modal fade" id="modalMdpOublie" tabindex="-1" aria-labelledby="modalMdpOublieLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content bb-modal">
            <div class="modal-header border-primary border-opacity-25">
                <h2 class="modal-title fs-5" id="modalMdpOublieLabel">Mot de passe oublié</h2>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Fermer"></button>
            </div>
            <div class="modal-body">
                <p class="mb-2">La réinitialisation automatique par email n'est pas activée sur cette instance pédagogique.</p>
                <p class="mb-0">Pour récupérer l'accès à votre compte, contactez le secrétariat ou l'administrateur du département à l'IUT d'Arles en précisant votre adresse universitaire <code>@etu.univ-amu.fr</code>.</p>
            </div>
            <div class="modal-footer border-primary border-opacity-25">
                <button type="button" class="btn btn-bb-primary" data-bs-dismiss="modal">Fermer</button>
            </div>
        </div>
    </div>
</div>
<?php require 'php/pied.php'; ?>
