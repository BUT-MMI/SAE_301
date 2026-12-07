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
                <h1 class="h3 text-center text-white mb-4 d-none d-md-block">Profil</h1>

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
                    <a href="preferences.php" class="bg-white list-group-item list-group-item-action">👤 Modifiez vos préférences</a>
                </div>
            </div>
        </div>
    </main>

</div>

<script src="bootstrap/js/bootstrap.bundle.min.js"></script>
<?php require 'php/pied.php'; ?>
