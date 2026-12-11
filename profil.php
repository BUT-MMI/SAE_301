<?php
/**
 * Page de profil
 *
 * Permet de changer d'avatar, d'accéder à ses informations personnelles
 * et de mettre à jour ses préférences et sa bio (sur desktop ou via preferences.php sur mobile).
 */
require_once 'config.php';
require_once 'php/trajet_helpers.php';
$titre = 'Mon profil';
$u = exiger_connexion();
$st = getPDO()->prepare('SELECT * FROM utilisateurs WHERE id = :id');
$st->execute([':id' => $u['id']]);
$p = $st->fetch() ?: [];
require 'php/entete.php';
?>

<div class="row justify-content-center">
    <div class="col-12 col-md-10 col-lg-9">
        <h1 class="text-white mb-4 d-none d-md-block">Profil</h1>

        <div class="bg-white card text-dark mb-3">
            <div class="card-body d-flex align-items-center gap-3">
                <div class="dropdown position-relative flex-shrink-0">
                    <img src="<?= e(avatar_url($p['avatar'] ?? null)) ?>" alt="Avatar de <?= e($p['prenom'] ?? '') ?>" class="rounded-circle object-fit-cover border" width="70" height="70">
                    <button class="btn btn-light btn-sm rounded-circle dropdown-toggle p-0 position-absolute bottom-0 end-0 d-flex align-items-center justify-content-center border"
                            type="button"
                            data-bs-toggle="dropdown"
                            data-bs-auto-close="outside"
                            aria-expanded="false"
                            aria-label="Changer d'avatar"
                            style="width: 26px; height: 26px;">
                    </button>
                    <div class="dropdown-menu profil-avatar-menu p-2" style="min-width: 230px;">
                        <?php foreach (AVATARS as $index => $avatar): ?>
                            <form method="post" action="php/validation_avatar.php">
                                <?= csrf_field() ?>
                                <input type="hidden" name="avatar" value="<?= e($avatar) ?>">
                                <button class="dropdown-item d-flex align-items-center gap-2 rounded<?= ($p['avatar'] ?? '') === $avatar ? ' active' : '' ?>" type="submit">
                                    <img src="assets/img/<?= e($avatar) ?>" alt="" class="rounded-circle object-fit-cover" width="40" height="40">
                                    <span>Avatar <?= $index + 1 ?></span>
                                    <?php if (($p['avatar'] ?? '') === $avatar): ?>
                                        <span class="visually-hidden">(actuel)</span>
                                    <?php endif; ?>
                                </button>
                            </form>
                        <?php endforeach; ?>
                        <hr class="dropdown-divider my-2">
                        <form method="post" action="php/validation_avatar.php" enctype="multipart/form-data" class="px-1">
                            <?= csrf_field() ?>
                            <label for="profil_avatar_upload" class="form-label small fw-semibold text-dark mb-1">Importer une image</label>
                            <input type="file"
                                   accept="image/jpeg,image/png,image/webp"
                                   class="form-control form-control-sm mb-2"
                                   id="profil_avatar_upload"
                                   name="ImporterUnFichier"
                                   required>
                            <button type="submit" class="btn btn-bb-primary btn-sm w-100">Envoyer</button>
                        </form>
                    </div>
                </div>
                <div>
                    <h2 class="h6 mb-1"><?= e(($p['prenom'] ?? '') . ' ' . ($p['nom'] ?? '')) ?></h2>
                    <a href="mes-annonces.php" class="text-decoration-none text-secondary small">Voir mes annonces</a>
                </div>
            </div>
        </div>

        <?php if (isset($_GET['avatar_ok'])): ?>
            <p class="alert alert-success py-2" role="status">Avatar mis à jour.</p>
        <?php elseif (isset($_GET['avatar_erreur'])): ?>
            <p class="alert alert-danger py-2" role="alert">
                <strong>Erreur :</strong>
                <?= $_GET['avatar_erreur'] === '1' || $_GET['avatar_erreur'] === '' ? "Impossible de mettre à jour l'avatar. Réessayez." : e((string)$_GET['avatar_erreur']) ?>
            </p>
        <?php endif; ?>

        <div class="list-group">
            <a href="informations.php" class="bg-white list-group-item list-group-item-action d-flex align-items-center">
                <img src="assets/img/icone_parametre.svg" alt="" width="30" height="30" class="me-2 flex-shrink-0" aria-hidden="true">
                <span>Modifier vos informations</span>
                <span class="ms-auto fw-bold text-secondary" aria-hidden="true">&rsaquo;</span>
            </a>
            <a href="preferences.php" class="bg-white list-group-item list-group-item-action d-flex align-items-center d-md-none">
                <img src="assets/img/user_icon.svg" alt="" width="30" height="30" class="me-2 flex-shrink-0" aria-hidden="true">
                <span>Modifier vos préférences</span>
                <span class="ms-auto fw-bold text-secondary" aria-hidden="true">&rsaquo;</span>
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
                <?= csrf_field() ?>
                <input type="hidden" name="retour" value="profil.php">
                <div class="bb-search-panel">
                    <fieldset class="mb-4">
                        <legend class="h3 mb-3">Préférences</legend>
                        <?php bb_afficher_toggles_preferences($p); ?>
                    </fieldset>

                    <div>
                        <label for="bio" class="form-label h3 d-block mb-3">Description</label>
                        <textarea class="bg-white text-black form-control p-3"
                                  id="bio"
                                  name="bio"
                                  rows="5"
                                  maxlength="2000"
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
