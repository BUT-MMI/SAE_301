<?php
/**
 * Page de préférences
 * 
 * On peut mettre à jour les préférences. Certaines de ces informations sont préremplies dans le formulaire de publier.php
 */
require_once 'secret.php';
require_once 'config.php';
$titre = 'Préférences';
$u = exiger_connexion();
$st = getPDO()->prepare('SELECT * FROM utilisateurs WHERE id = :id');
$st->execute([':id' => $u['id']]);
$p = $st->fetch() ?: [];
require 'php/entete.php';
?>

<link href="bootstrap/css/bootstrap.min.css" rel="stylesheet">
<link href="style.css" rel="stylesheet">

<div class="row align-items-center mb-4">
    <div class="col-12 col-md-2 order-2 order-md-1 mt-3 mt-md-0">
        <a href="profil.php" class="d-inline-block text-white text-decoration-none">&lt; Retour</a>
    </div>
    <div class="col-12 col-md-8 order-1 order-md-2 text-center">
        <h1 class="mb-0">Mes préférences</h1>
    </div>
    <div class="col-md-2 order-md-3 d-none d-md-block" aria-hidden="true"></div>
</div>

<div class="row justify-content-center">
    <div class="col-12 col-md-10 col-lg-9">
        <?php if (isset($_GET['ok'])): ?>
            <div class="alert alert-success py-2 mb-3" role="status">Préférences mises à jour.</div>
        <?php endif; ?>
        <?php if (isset($_GET['erreur'])): ?>
            <div class="alert alert-danger py-2 mb-3" role="alert">
                <strong>Erreur :</strong> données invalides.
            </div>
        <?php endif; ?>

        <form method="post" action="php/validation_preferences.php">
            <div class="bb-search-panel">
                <fieldset class="mb-4">
                    <legend class="h3 mb-3">Autorisés</legend>
                    <div class="d-flex flex-wrap column-gap-4 column-gap-lg-5 row-gap-2">
                        <?php foreach (PREFERENCES as $cle => $libelle): ?>
                            <div class="form-check mb-0">
                                <input class="form-check-input"
                                       type="checkbox"
                                       id="<?= e($cle) ?>"
                                       name="<?= e($cle) ?>"
                                       value="1"<?= checked(($p[$cle] ?? 0) == 1) ?>>
                                <label class="form-check-label text-white" for="<?= e($cle) ?>"><?= e($libelle) ?></label>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </fieldset>

                <div>
                    <label for="bio" class="form-label h3 d-block mb-3">Description</label>
                    <textarea class="bg-white text-black form-control p-3"
                              id="bio"
                              name="bio"
                              rows="5"
                              placeholder="Description"><?= e($p['bio'] ?? '') ?></textarea>
                </div>
            </div>

            <div class="row justify-content-center mt-4">
                <div class="col-auto col-lg-4">
                    <button type="submit" class="btn btn-bb-primary w-100 px-4 py-2">Appliquer</button>
                </div>
            </div>
        </form>
    </div>
</div>

<?php require 'php/pied.php'; ?>
