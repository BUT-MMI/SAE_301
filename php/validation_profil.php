<?php
require_once '../secret.php';
require_once '../config.php';
$u = exiger_connexion('../connexion.php');

function retour_erreur_infos(string $message): void {
    header('Location: ../informations.php?erreur=' . urlencode($message));
    exit;
}

$prenom = trim($_POST['prenom'] ?? '');
$nom = trim($_POST['nom'] ?? '');
$telephone = trim($_POST['telephone'] ?? '') ?: null;
$vehicule = trim($_POST['vehicule'] ?? '') ?: null;
$email = strtolower(trim($_POST['email'] ?? ''));
$mdp = $_POST['motdepasse'] ?? '';

if ($prenom === '' || $nom === '' || $email === '') {
    retour_erreur_infos('Prénom, nom et email sont obligatoires.');
}
if ($vehicule !== null && mb_strlen($vehicule) > 100) {
    retour_erreur_infos('Le nom du véhicule ne doit pas dépasser 100 caractères.');
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || substr($email, -strlen('@etu.univ-amu.fr')) !== '@etu.univ-amu.fr') {
    retour_erreur_infos("L'adresse email doit se terminer par @etu.univ-amu.fr.");
}
if ($mdp !== '' && mb_strlen($mdp) < 6) {
    retour_erreur_infos('Le mot de passe doit contenir au moins 6 caractères.');
}

$pdo = getPDO();
$st = $pdo->prepare('SELECT id FROM utilisateurs WHERE email = :email AND id <> :id');
$st->execute([':email' => $email, ':id' => $u['id']]);
if ($st->fetch()) {
    retour_erreur_infos('Un autre compte utilise déjà cette adresse email.');
}

$params = [
    ':prenom' => $prenom,
    ':nom' => $nom,
    ':tel' => $telephone,
    ':vehicule' => $vehicule,
    ':email' => $email,
    ':id' => $u['id'],
];
$sets = 'prenom = :prenom, nom = :nom, telephone = :tel, vehicule = :vehicule, email = :email';

if ($mdp !== '') {
    $params[':mdp'] = password_hash($mdp, PASSWORD_DEFAULT);
    $sets .= ', mot_de_passe = :mdp';
}

$pdo->prepare("UPDATE utilisateurs SET $sets WHERE id = :id")->execute($params);
$_SESSION['utilisateur']['prenom'] = $prenom;

header('Location: ../informations.php?ok=1');
exit;
