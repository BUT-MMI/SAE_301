<?php
$utilisateur = utilisateur_connecte();
$page = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" type="image/svg+xml" href="assets/logo/favicon_normal.svg">
    <link href="bootstrap/css/bootstrap.min.css" rel="stylesheet">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Golos+Text:wght@400;500;600;700&family=Inter:wght@400;600;700;800&family=SUSE+Mono:wght@700;800&display=swap" rel="stylesheet">
    <link href="style.css?v=<?= filemtime(__DIR__ . '/../style.css') ?>" rel="stylesheet">
    <?= $head_extra ?? '' ?>
    <title><?= e($titre ?? 'BlaBlamU - Covoiturage') ?></title>
</head>
<body class="d-flex flex-column min-vh-100">
<header class="bb-navbar">
    <nav class="navbar navbar-expand-lg navbar-dark py-3" aria-label="Navigation principale">
        <div class="container bb-container">
            <a class="navbar-brand d-flex align-items-center py-0" href="index.php">
                <img src="assets/logo/logo_blanc.svg?v=<?= filemtime(__DIR__ . '/../assets/logo/logo_blanc.svg') ?>" alt="BlaBlamU" height="38" class="bb-navbar-logo">
            </a>

            <button class="navbar-toggler border-0 p-1 shadow-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#mobileMenu" aria-controls="mobileMenu" aria-label="Ouvrir le menu">
                <img src="assets/icons/menu-burger.svg" alt="" width="32" height="26" aria-hidden="true">
            </button>

            <div class="collapse navbar-collapse">
                <ul class="navbar-nav flex-grow-1 justify-content-between align-items-lg-center ms-lg-5">
                    <li class="nav-item">
                        <a class="nav-link<?= in_array($page, ['index.php', 'resultats.php', 'annonce.php', 'contact.php'], true) ? ' active' : '' ?>" href="index.php">Accueil et recherche</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link<?= $page === 'publier.php' ? ' active' : '' ?>" href="<?= $utilisateur ? 'publier.php' : 'connexion.php' ?>">Publier un trajet</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link<?= $page === 'mes-annonces.php' ? ' active' : '' ?>" href="<?= $utilisateur ? 'mes-annonces.php' : 'connexion.php' ?>">Mes annonces</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link<?= $page === 'profil.php' ? ' active' : '' ?>" href="<?= $utilisateur ? 'profil.php' : 'connexion.php' ?>">Profil</a>
                    </li>
                    <?php if ($utilisateur): ?>
                        <li class="nav-item">
                            <a class="nav-link" href="php/deconnexion.php" data-bs-toggle="modal" data-bs-target="#modalDeconnexion">Déconnexion</a>
                        </li>
                    <?php else: ?>
                        <li class="nav-item">
                            <a class="nav-link<?= in_array($page, ['connexion.php', 'inscription.php'], true) ? ' active' : '' ?>" href="connexion.php">Connexion</a>
                        </li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>
</header>

<div class="offcanvas offcanvas-end bg-black text-white" tabindex="-1" id="mobileMenu" aria-labelledby="mobileMenuLabel">
    <div class="offcanvas-header border-bottom border-secondary border-opacity-50 py-3">
        <div class="d-flex align-items-center gap-3">
            <span class="rounded-circle bg-secondary-subtle text-dark d-inline-flex align-items-center justify-content-center flex-shrink-0" style="width:43px;height:43px;" aria-hidden="true">
                <img src="assets/icons/person.svg" alt="" width="20" height="20" aria-hidden="true">
            </span>
            <?php if ($utilisateur): ?>
                <span class="fw-semibold text-white" id="mobileMenuLabel"><?= e($utilisateur['prenom']) ?></span>
            <?php else: ?>
                <a class="text-white text-decoration-none fw-semibold" id="mobileMenuLabel" href="connexion.php">Connexion</a>
            <?php endif; ?>
        </div>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" aria-label="Fermer"></button>
    </div>
    <div class="offcanvas-body d-flex flex-column gap-2 pt-4">
        <a class="nav-link text-white py-1" href="index.php">Accueil et recherche</a>
        <a class="nav-link text-white py-1" href="<?= $utilisateur ? 'profil.php' : 'connexion.php' ?>">Profil</a>
        <a class="nav-link text-white py-1" href="<?= $utilisateur ? 'publier.php' : 'connexion.php' ?>">Publier un trajet</a>
        <a class="nav-link text-white py-1" href="<?= $utilisateur ? 'mes-annonces.php' : 'connexion.php' ?>">Mes annonces</a>
        <a class="nav-link text-white py-1" href="#" data-bs-dismiss="offcanvas" data-bs-toggle="modal" data-bs-target="#modalContact">Contact</a>
        <?php if ($utilisateur): ?>
            <hr class="border-secondary border-opacity-50 my-2">
            <a class="nav-link text-danger py-1" href="php/deconnexion.php" data-bs-dismiss="offcanvas" data-bs-toggle="modal" data-bs-target="#modalDeconnexion">Déconnexion</a>
        <?php else: ?>
            <a class="nav-link text-white py-1" href="inscription.php">Inscription</a>
        <?php endif; ?>
    </div>
</div>

<main class="container bb-container py-4 flex-grow-1">
