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

<?php if (!empty($_GET['erreur'])): ?>
    <p>
        <strong>Erreur :</strong> <?= e($_GET['erreur']) ?>
    </p>
<?php endif; ?>
<form method="post" action="php/validation_inscription.php">
    <div class="container">
    <div class="row justify-content-center g-3">
    <div class="col-12 col-md-6">
        <label class="bb-label">Prénom :</label>
        <input type="text" class="bg-white text-dark form-control" id="prénom" placeholder="Prénom" name="prenom" required>
    </div>

    <div class="col-12 col-md-6">
        <label class="bb-label">Nom :</label>
        <input type="text" class="bg-white text-dark form-control" id="nom" placeholder="Nom" name="nom" required>
    </div>

    <div class="col-12 col-md-6">
        <label class="bb-label">Votre Email :</label>
        <input type="email" class="bg-white text-dark form-control" id="email" placeholder="exemple@etu.univ-amu.fr" name="email" required>
    </div>

    <div class="col-12 col-md-6">
        <label class="bb-label">Votre mot de passe :</label>
        <input type="password" class="bg-white text-dark form-control" id="mot_de_passe" placeholder="Mot de passe (6 caractères min)" name="mot_de_passe" required>
    </div>

    <div class="col-12 col-md-6">
        <label class="bb-label">Confirmer mot de passe :</label>
        <input type="ConfirmerMdp" class="bg-white text-dark form-control" id="email" placeholder="Confirmer votre mot de passe" name="ConfirmerMdp" required>
    </div>

    <div class="col-12 col-md-6">
        <label class="bb-label">Téléphone :</label>
        <input type="tel" class="bg-white text-dark form-control" id="telephone" placeholder="Numéro de téléphone" name="telephone" required>
    </div>

    <div class="col-12 col-md-6 mb-3">
        <label class="bb-label">Image de profil :</label>
        <input type="ImporterUnFichier" class="bg-white text-dark form-control" id="email" placeholder="Importer un fichier" name="ImporterUnFichier" required>
    </div>
    
    <div class="dropdown_inscription col-12 col-md-6 mb-3 mx-auto justify-content-between align-items-center">
        <label class="bb-label mb-1">Informations complémentaires :</label>
        <div class="dropdown_informations justify-content-between d-flex align-items-center">
        <label>Diplôme :
        <select name="formation" required>
            <option value="MMI">MMI</option>
            <option value="Info">Info</option>
        </select></label>

        <label>Année :
        <select name="annee" required>
            <option value="1">1</option>
            <option value="2">2</option>
            <option value="3">3</option>
        </select></label>
</div>
    </div>
</div>
</div>
</div>
    <div class="col-10 col-md-6 mb-2 mx-auto text-center">
        <button type="submit" class="btn btn-bb-primary w-100">S'inscrire</button>
</div>
</div>
</form>
<?php require 'php/pied.php'; ?>
