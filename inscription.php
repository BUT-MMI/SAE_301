<?php
/**
 * Page d'inscription
 *
 * On arrive à cette page via un lien ou après une validation ratée dans php/validation_inscription.php
 */
require_once 'config.php';
demarrer_session();
$prenom_inscrit = $_SESSION['inscription_ok'] ?? null;
$erreur = $_SESSION['erreur_inscription'] ?? ($_GET['erreur'] ?? null);
$saisie = $_SESSION['saisie_inscription'] ?? [];
unset($_SESSION['inscription_ok'], $_SESSION['erreur_inscription'], $_SESSION['saisie_inscription']);

$val = [
    'prenom' => (string)($saisie['prenom'] ?? ''),
    'nom' => (string)($saisie['nom'] ?? ''),
    'email' => (string)($saisie['email'] ?? ''),
    'telephone' => (string)($saisie['telephone'] ?? ''),
    'formation' => (string)($saisie['formation'] ?? ''),
    'annee' => (int)($saisie['annee'] ?? 0),
    'avatar' => (string)($saisie['avatar'] ?? ''),
];

$titre = 'Inscription';
require 'php/entete.php';
?>

<div class="row justify-content-center">
    <section class="col-12 col-md-10 col-lg-8">
        <h1 class="text-center mb-4">Inscription</h1>

        <?php if (!empty($erreur)): ?>
            <div class="alert alert-danger" role="alert">
                <strong>Erreur :</strong> <?= e($erreur) ?>
            </div>
        <?php endif; ?>

        <form method="post" action="php/validation_inscription.php" enctype="multipart/form-data">
            <?= csrf_field() ?>
            <div class="container px-0">
                <div class="row justify-content-center g-3">
                    <div class="col-12 col-md-6">
                        <label for="prenom" class="bb-label">Prénom :</label>
                        <input type="text" class="bg-white text-dark form-control" id="prenom" placeholder="Prénom" name="prenom" maxlength="100" value="<?= e($val['prenom']) ?>" required>
                    </div>

                    <div class="col-12 col-md-6">
                        <label for="nom" class="bb-label">Nom :</label>
                        <input type="text" class="bg-white text-dark form-control" id="nom" placeholder="Nom" name="nom" maxlength="100" value="<?= e($val['nom']) ?>" required>
                    </div>

                    <div class="col-12 col-md-6">
                        <label for="email" class="bb-label">Votre Email :</label>
                        <input type="email" class="bg-white text-dark form-control" id="email" placeholder="exemple@etu.univ-amu.fr" name="email" maxlength="100" value="<?= e($val['email']) ?>" required>
                    </div>

                    <div class="col-12 col-md-6">
                        <label for="telephone" class="bb-label">Téléphone :</label>
                        <input type="tel" class="bg-white text-dark form-control" id="telephone" placeholder="Numéro de téléphone (facultatif)" name="telephone" maxlength="20" value="<?= e($val['telephone']) ?>">
                    </div>

                    <div class="col-12 col-md-6">
                        <label for="mot_de_passe" class="bb-label">Votre mot de passe :</label>
                        <input type="password" class="bg-white text-dark form-control" id="mot_de_passe" placeholder="Mot de passe (6 caractères min)" name="mot_de_passe" minlength="6" autocomplete="new-password" required>
                    </div>

                    <div class="col-12 col-md-6">
                        <label for="ConfirmerMdp" class="bb-label">Confirmer mot de passe :</label>
                        <input type="password" class="bg-white text-dark form-control" id="ConfirmerMdp" placeholder="Confirmer votre mot de passe" name="ConfirmerMdp" minlength="6" autocomplete="new-password" required>
                    </div>

                    <div class="col-12 col-md-6">
                        <label for="formation" class="bb-label">Diplôme :</label>
                        <select class="form-select" id="formation" name="formation" required>
                            <option value=""<?= selected($val['formation'] === '') ?> disabled hidden>Diplôme</option>
                            <?php foreach (FORMATIONS as $f): ?>
                                <option value="<?= e($f) ?>"<?= selected($val['formation'] === $f) ?>><?= e($f) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-12 col-md-6">
                        <label for="annee" class="bb-label">Année :</label>
                        <select class="form-select" id="annee" name="annee" required>
                            <option value=""<?= selected($val['annee'] === 0) ?> disabled hidden>Année</option>
                            <?php for ($an = 1; $an <= 3; $an++): ?>
                                <option value="<?= $an ?>"<?= selected($val['annee'] === $an) ?>><?= $an ?></option>
                            <?php endfor; ?>
                        </select>
                    </div>

                    <div class="col-12 col-md-6 mb-3">
                        <label class="bb-label d-block">Sélectionner un avatar :</label>
                        <div class="d-flex flex-wrap gap-2">
                            <?php foreach (AVATARS as $index => $avatar): ?>
                                <input type="radio" class="btn-check" name="avatar"
                                       id="avatar<?= $index ?>" value="<?= e($avatar) ?>"<?= checked($val['avatar'] === $avatar) ?>>
                                <label class="btn btn-outline-light p-1" for="avatar<?= $index ?>">
                                    <img src="assets/img/<?= e($avatar) ?>"
                                         alt="Avatar <?= $index + 1 ?>"
                                         class="rounded-circle object-fit-cover" width="40" height="40">
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div class="col-12 col-md-6 d-flex flex-column mb-3">
                        <label for="image_profil" class="bb-label">Importer une image :</label>
                        <input type="file" accept="image/jpeg,image/png,image/webp" class="import-file primary-dark text-light form-control"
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
const mdp = document.getElementById('mot_de_passe');
const confirmation = document.getElementById('ConfirmerMdp');

function verifierCorrespondanceMdp() {
    if (confirmation.value !== '' && confirmation.value !== mdp.value) {
        confirmation.setCustomValidity('Les mots de passe ne sont pas identiques');
    } else {
        confirmation.setCustomValidity('');
    }
}

mdp.addEventListener('input', verifierCorrespondanceMdp);
confirmation.addEventListener('input', verifierCorrespondanceMdp);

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
                <h2 class="modal-title fs-5" id="modalInscriptionOkLabel">Bienvenue <?= e($prenom_inscrit) ?> !</h2>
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
<?php require 'php/pied.php'; ?>
