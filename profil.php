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
 
<div class="row justify-content-center">
    <div class="col-12 col-md-10 col-lg-9">
        <h1 class="text-white mb-4 d-none d-md-block">Profil</h1>

        <div class="bg-white card text-dark mb-3">
            <div class="card-body d-flex align-items-center gap-3">
                <div class="dropdown position-relative flex-shrink-0">
                    <img src="assets/img/<?= e($p['avatar']) ?>" alt="Avatar" class="rounded-circle" width="70" height="70">
                    <button class="btn btn-light btn-sm rounded-circle dropdown-toggle p-0 position-absolute bottom-0 end-0 d-flex align-items-center justify-content-center"
                            type="button"
                            data-bs-toggle="dropdown"
                            aria-expanded="false"
                            aria-label="Changer d'avatar"
                            style="width: 26px; height: 26px;">
                    </button>
                    <div class="dropdown-menu profil-avatar-menu p-2">
                        <?php foreach (AVATARS as $index => $avatar): ?>
                            <form method="post" action="php/validation_avatar.php">
                                <input type="hidden" name="avatar" value="<?= e($avatar) ?>">
                                <button class="dropdown-item d-flex align-items-center gap-2<?= ($p['avatar'] ?? '') === $avatar ? ' active' : '' ?>" type="submit">
                                    <img src="docs/assets/avatars/<?= e($avatar) ?>" alt="" class="rounded-circle" width="40" height="40">
                                    <span>Avatar <?= $index + 1 ?></span>
                                    <?php if (($p['avatar'] ?? '') === $avatar): ?>
                                        <span class="visually-hidden">(actuel)</span>
                                    <?php endif; ?>
                                </button>
                            </form>
                        <?php endforeach; ?>
                    </div>
                </div>
                <div>
                    <h2 class="h6 mb-1"><?= e($p['prenom'] . ' ' . $p['nom']) ?></h2>
                    <a href="mes-annonces.php" class="text-decoration-none text-secondary small">Voir mes annonces</a>
                </div>
            </div>
        </div>

        <?php if (isset($_GET['avatar_ok'])): ?>
            <p class="alert alert-success py-2" role="status">Avatar mis à jour.</p>
        <?php elseif (isset($_GET['avatar_erreur'])): ?>
            <p class="alert alert-danger py-2" role="alert">Impossible de mettre à jour l'avatar. Réessayez.</p>
        <?php endif; ?>

        <div class="list-group">
            <a href="informations.php" class="bg-white list-group-item list-group-item-action d-flex align-items-center">
                <img src="docs/assets/logo/icone_parametre.svg" alt="" width="30" height="30" class="me-2 flex-shrink-0">
                <span>Modifiez vos information -></span>
            </a>
            <a href="preferences.php" class="bg-white list-group-item list-group-item-action d-md-none">
                <img src="docs/assets/logo/user_icon.svg" alt="" width="30" height="30" class="me-2 flex-shrink-0">
                <span>Modifiez vos préférences -></span>
            </a>
        </div>
    </div>
</div>

<div class="d-none d-md-block mt-4">
<div class="row justify-content-center d-none d-md-flex">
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
                    <legend class="h3 mb-3">Préférences</legend>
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
</div>

<?php require 'php/pied.php'; ?>
