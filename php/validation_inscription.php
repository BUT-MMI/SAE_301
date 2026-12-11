<?php
require_once '../secret.php';
require_once '../config.php';

function retour_erreur($message) {
    header('Location: ../inscription.php?erreur=' . urlencode($message));
    exit;
}

$email = strtolower(trim($_POST['email'] ?? ''));
$mdp = $_POST['mot_de_passe'] ?? '';
$prenom = trim($_POST['prenom'] ?? '');
$nom = trim($_POST['nom'] ?? '');
$formation = $_POST['formation'] ?? '';
$annee = (int)($_POST['annee'] ?? 0);

if ($prenom == '' || $nom == '' || $email == '' || $mdp == '') {
    retour_erreur('Tous les champs obligatoires doivent être remplis.');
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || substr($email, -strlen("@etu.univ-amu.fr")) !== "@etu.univ-amu.fr") {
    retour_erreur("L'adresse email doit se terminer par @etu.univ-amu.fr.");
}
if (mb_strlen($mdp) < 6) {
    retour_erreur('Le mot de passe doit contenir au moins 6 caractères.');
}
// Valider diplôme et année ?

$pdo = getPDO();
$st = $pdo->prepare('SELECT id FROM utilisateurs WHERE email = :email');
$st->execute([':email' => $email]);
if ($st->fetch()) {
    retour_erreur('Un compte existe déjà avec cette adresse email.');
}

$avatar = $_POST['avatar'] ?? AVATARS[0];

if (!in_array($avatar, AVATARS, true)) {
    $avatar = AVATARS[0];
}

if (!empty($_FILES['ImporterUnFichier']['name'])) {
    $fichier = $_FILES['ImporterUnFichier'];
    $ext = strtolower(pathinfo($fichier['name'], PATHINFO_EXTENSION));

    if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'])) {
        retour_erreur('Format d’image invalide.');
    }

    $nouveauNom = uniqid('upload_') . '.' . $ext;

    move_uploaded_file($fichier['tmp_name'], __DIR__ . '/../assets/img/' . $nouveauNom);

    $avatar = $nouveauNom;
}

$st = $pdo->prepare('INSERT INTO utilisateurs (prenom, nom, email, mot_de_passe, formation, annee, avatar)
                     VALUES (:prenom, :nom, :email, :mdp, :formation, :annee, :avatar)');
$st->execute([
    ':prenom' => $prenom,
    ':nom' => $nom,
    ':email' => $email,
    ':mdp' => password_hash($mdp, PASSWORD_DEFAULT),
    ':formation' => $formation,
    ':annee' => $annee,
    ':avatar' => $avatar,
]);

demarrer_session();
$_SESSION['inscription_ok'] = $prenom;
header('Location: ../inscription.php');
exit;
