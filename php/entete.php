<?php
$utilisateur = utilisateur_connecte();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <link href="../bootstrap/css/bootstrap.min.css" rel="stylesheet">
    <link href="/SAE_301/main.css" rel="stylesheet">
    <title><?= e($titre ?? 'Covoiturage') ?></title>
</head>
<body>
<nav>

    <!-- Début de navbar a intégrer dans le php!!:
 <div class="bg-dark text-white d-flex flex-column min-vh-100">
    <nav class="navbar navbar-expand-md navbar-dark bg-dark">
        <div class="container">
            <a class="navbar-brand" href="index.php">
                <span class="badge rounded-circle bg-primary p-2">L</span>
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#menu" aria-controls="menu" aria-expanded="false" aria-label="Menu">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="menu">
                <ul class="navbar-nav w-100 justify-content-around">
                    <li class="nav-item">
                        <a class="nav-link" href="index.php">Accueil et recherche</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="publier.php">Publier un trajet</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="mes-annonces.php">Mes annonces</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="profil.php">Profil</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="connexion.php">Connexion</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav> 
-->
    <a href="index.php">Accueil</a> |
    <?php if ($utilisateur): ?>
        <a href="publier.php">Proposer un trajet</a> |
        <a href="mes-annonces.php">Mes annonces</a> |
        <a href="profil.php">Mon profil</a> |
        <a href="php/deconnexion.php">Déconnexion (<?= e($utilisateur['prenom']) ?>)</a>
    <?php else: ?>
        <a href="connexion.php">Connexion</a>
    <?php endif; ?>
</nav>
<hr>
