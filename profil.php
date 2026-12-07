<?php
/**
 * Page de profil
 * 
 * On peut mettre à jour le profil en cliquant sur préférences, ce qui redirige vers preferences.php. On peut aussi voir les informations du profil, qui sont stockées dans la
 * base de données. Certaines de ces informations sont préremplies dans le formulaire de publier.php
 */
require_once 'secret.php';
require_once 'config.php';
$titre = 'Mon profil';
$u = exiger_connexion();
$st = getPDO()->prepare('SELECT * FROM utilisateurs WHERE id = :id');
$st->execute([':id' => $u['id']]);
$p = $st->fetch();
require 'php/entete.php';

?>
<link href="bootstrap/css/bootstrap.min.css" rel="stylesheet">
<link href="style.css" rel="stylesheet">
 
<div class="d-flex flex-column min-vh-100">
    <main class="container my-5 flex-grow-1">
        <div class="row justify-content-center">
            <div class="col-12 col-md-8 col-lg-6">
                <h1 class="text-center text-white mb-4 d-none d-md-block">Profil</h1>

                <div class=" bg-white card text-dark mb-3">
                    <div class="card-body d-flex align-items-center gap-3">
                        <span class="badge rounded-circle bg-primary fs-5 p-3">L</span>
                        <div>
                            <h2 class="h6 mb-1"><?= e($p['prenom'] . ' ' . $p['nom']) ?></h2>
                            <a href="mes-annonces.php" class="text-decoration-none text-secondary small">Voir mes annonces</a>
                        </div>
                    </div>
                </div>

                <div class="list-group">
                    <a href="informations.php" class="bg-white list-group-item list-group-item-action">⚙ Modifiez vos informations</a>
                    <a href="preferences.php" class="bg-white list-group-item list-group-item-action d-md-none">👤 Modifiez vos préférences</a>
                </div>
            </div>
        </div>
    </main>
</div>

<div class="d-none d-md-block">
    <div class="row align-items-center mb-4">
        <div class="col-md-2 order-md-3 d-none d-md-block" aria-hidden="true"></div>
    </div>


<div class="row justify-content-center d-none d-md-block">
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

<script src="bootstrap/js/bootstrap.bundle.min.js"></script>
<?php require 'php/pied.php'; ?>
