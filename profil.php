<?php
/**
 * Page de profil
 * 
 * On peut mettre à jour le profil. Le formulaire est prérempli avec les données de la 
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



    <main class="container my-4 flex-grow-1">
        <div class="row justify-content-center">
            <div class="col-12 col-md-8 col-lg-6">
                <h1 class="h3 text-center mb-4 d-none d-md-block">Profil</h1>

                <div class="card text-dark mb-3">
                    <div class="card-body d-flex align-items-center gap-3">
                        <span class="badge rounded-circle bg-primary fs-5 p-3">L</span>
                        <div>
                            <div class="fw-semibold"><?= e($p['prenom'] . ' ' . $p['nom']) ?></div>
                            <a href="mes-annonces.php" class="text-decoration-none text-secondary small">Voir mes annonces</a>
                        </div>
                    </div>
                </div>

                <div class="card text-dark mb-2">
                    <div class="card-body d-flex align-items-center gap-3">
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="currentColor" class="bi bi-person-circle text-secondary" viewBox="0 0 16 16">
                            <path d="M11 6a3 3 0 1 1-6 0 3 3 0 0 1 6 0"/>
                            <path fill-rule="evenodd" d="M0 8a8 8 0 1 1 16 0A8 8 0 0 1 0 8m8-7a7 7 0 0 0-5.468 11.37C3.242 11.226 4.805 10 8 10s4.757 1.225 5.468 2.37A7 7 0 0 0 8 1"/>
                        </svg>
                        <span>Informations</span>
                    </div>
                </div>

                <div class="card text-dark mb-2">
                    <div class="card-body d-flex align-items-center gap-3">
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="currentColor" class="bi bi-gear-fill text-secondary" viewBox="0 0 16 16">
                            <path d="M9.405 1.05c-.413-1.4-2.397-1.4-2.81 0l-.1.34a1.464 1.464 0 0 1-2.105.872l-.31-.17c-1.283-.698-2.686.705-1.987 1.987l.169.311c.446.82.023 1.841-.872 2.105l-.34.1c-1.4.413-1.4 2.397 0 2.81l.34.1a1.464 1.464 0 0 1 .872 2.105l-.17.31c-.698 1.283.705 2.686 1.987 1.987l.311-.169a1.464 1.464 0 0 1 2.105.872l.1.34c.413 1.4 2.397 1.4 2.81 0l.1-.34a1.464 1.464 0 0 1 2.105-.872l.31.17c1.283.698 2.686-.705 1.987-1.987l-.169-.311a1.464 1.464 0 0 1 .872-2.105l.34-.1c1.4-.413 1.4-2.397 0-2.81l-.34-.1a1.464 1.464 0 0 1-.872-2.105l.17-.31c.698-1.283-.705-2.686-1.987-1.987l-.311.169a1.464 1.464 0 0 1-2.105-.872zM8 10.93a2.929 2.929 0 1 1 0-5.86 2.929 2.929 0 0 1 0 5.858z"/>
                        </svg>
                        <span>Préférences</span>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <footer class="bg-black text-white py-3 mt-auto">
        <div class="container d-flex align-items-center gap-3">
            <span class="badge rounded-circle bg-primary p-2">L</span>
            <div>
                <div class="small">
                    <a href="#" class="text-white text-decoration-none">À propos</a> -
                    <a href="#" class="text-white text-decoration-none">Contact</a> -
                    <a href="#" class="text-white text-decoration-none">Mentions Légales</a>
                </div>
                <div class="small text-secondary">© 2026 Tous droits réservés.</div>
            </div>
        </div>
    </footer>
</div>

<script src="bootstrap/js/bootstrap.bundle.min.js"></script>

<h1>Mon profil</h1>
<?php if (isset($_GET['ok'])): ?>
    <p>Profil mis à jour.</p>
<?php endif; ?>
<?php if (isset($_GET['erreur'])): ?>
    <p>
        <strong>Erreur :</strong> données invalides.
    </p>
<?php endif; ?>

<form method="post" action="php/validation_profil.php">
    <p>
        <label>Prénom : <input type="text" name="prenom" value="<?= e($p['prenom']) ?>" required></label>
    </p>
    <p>
        <label>Nom : <input type="text" name="nom" value="<?= e($p['nom']) ?>" required></label>
    </p>
    <p>
        <label>Diplôme :
        <select name="formation">
                <option value="MMI"<?= selected($p['formation'] == "MMI") ?>>MMI</option>
                <option value="Info"<?= selected($p['formation'] == "Info") ?>>Info</option>
        </select></label>
    </p>
    <p>
        <label>Année :
        <select name="annee">
            <option value="1"<?= selected($p['annee'] == "1") ?>>1</option>
            <option value="2"<?= selected($p['annee'] == "2") ?>>2</option>
            <option value="3"<?= selected($p['annee'] == "3") ?>>3</option>
        </select></label>
    </p>
    <p>
        <label>Téléphone : <input type="tel" name="telephone" value="<?= e($p['telephone']) ?>"></label>
    </p>
    <p>
        <label>Bio : <textarea name="bio"><?= e($p['bio']) ?></textarea></label>
    </p>
    <p>
        <label>Véhicule : <input type="text" name="vehicule" value="<?= e($p['vehicule']) ?>"></label>
    </p>

    <fieldset>
        <legend>Préférences</legend>
        <?php foreach (PREFERENCES as $cle => $libelle): ?>
            <p>
                <?= e($libelle) ?> : 
                <label><input type="radio" name="<?= $cle ?>" value="1"<?= checked($p[$cle] == 1) ?>> Oui</label>
                <label><input type="radio" name="<?= $cle ?>" value="0"<?= checked($p[$cle] == 0) ?>> Non</label>
            </p>
        <?php endforeach; ?>
    </fieldset>

    <fieldset>
        <legend>Avatar</legend>
        <?php foreach (AVATARS as $av): ?>
            <label><input type="radio" name="avatar" value="<?= e($av) ?>"<?= checked($p['avatar'] == $av) ?>> <?= e($av) ?></label>
        <?php endforeach; ?>
    </fieldset>

    <p>
        <input type="submit" value="Enregistrer">
    </p>
</form>
<?php require 'php/pied.php'; ?>
