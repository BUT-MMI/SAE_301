<?php
require_once __DIR__ . '/../config.php';
demarrer_session();

$saisie = [
    'prenom' => trim((string)($_POST['prenom'] ?? '')),
    'nom' => trim((string)($_POST['nom'] ?? '')),
    'email' => strtolower(trim((string)($_POST['email'] ?? ''))),
    'telephone' => trim((string)($_POST['telephone'] ?? '')),
    'formation' => (string)($_POST['formation'] ?? ''),
    'annee' => (int)($_POST['annee'] ?? 0),
    'avatar' => (string)($_POST['avatar'] ?? AVATARS[0]),
];

function retour_erreur_inscription(string $message, array $saisie): void {
    $_SESSION['erreur_inscription'] = $message;
    $_SESSION['saisie_inscription'] = $saisie;
    header('Location: ../inscription.php');
    exit;
}

verifier_csrf('../inscription.php');

$mdp = (string)($_POST['mot_de_passe'] ?? '');
$confirmerMdp = (string)($_POST['ConfirmerMdp'] ?? '');
$prenom = $saisie['prenom'];
$nom = $saisie['nom'];
$email = $saisie['email'];
$telephone = $saisie['telephone'] !== '' ? $saisie['telephone'] : null;
$formation = $saisie['formation'];
$annee = $saisie['annee'];

if ($prenom === '' || $nom === '' || $email === '' || $mdp === '') {
    retour_erreur_inscription('Tous les champs obligatoires doivent être remplis.', $saisie);
}
if (mb_strlen($prenom) > 100 || mb_strlen($nom) > 100 || mb_strlen($email) > 100) {
    retour_erreur_inscription('Prénom, nom et email ne doivent pas dépasser 100 caractères.', $saisie);
}
if ($telephone !== null && mb_strlen($telephone) > 20) {
    retour_erreur_inscription('Le numéro de téléphone ne doit pas dépasser 20 caractères.', $saisie);
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || substr($email, -strlen('@etu.univ-amu.fr')) !== '@etu.univ-amu.fr') {
    retour_erreur_inscription("L'adresse email doit se terminer par @etu.univ-amu.fr.", $saisie);
}
if (mb_strlen($mdp) < 6) {
    retour_erreur_inscription('Le mot de passe doit contenir au moins 6 caractères.', $saisie);
}
if ($mdp !== $confirmerMdp) {
    retour_erreur_inscription('Les deux mots de passe ne correspondent pas.', $saisie);
}
if (!in_array($formation, FORMATIONS, true)) {
    retour_erreur_inscription('Veuillez sélectionner une formation valide.', $saisie);
}
if (!in_array($annee, [1, 2, 3], true)) {
    retour_erreur_inscription("Veuillez sélectionner une année d'étude valide (1 à 3).", $saisie);
}

$pdo = getPDO();
$st = $pdo->prepare('SELECT id FROM utilisateurs WHERE email = :email');
$st->execute([':email' => $email]);
if ($st->fetch()) {
    retour_erreur_inscription('Un compte existe déjà avec cette adresse email.', $saisie);
}

$avatar = in_array($saisie['avatar'], AVATARS, true) ? $saisie['avatar'] : AVATARS[0];

if (isset($_FILES['ImporterUnFichier']) && ($_FILES['ImporterUnFichier']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
    $erreurUpload = null;
    $avatarUploade = traiter_upload_avatar($_FILES['ImporterUnFichier'], $erreurUpload);
    if ($avatarUploade === null) {
        retour_erreur_inscription($erreurUpload ?? "Erreur lors de l'envoi de l'avatar.", $saisie);
    }
    $avatar = $avatarUploade;
}

$st = $pdo->prepare('INSERT INTO utilisateurs (prenom, nom, email, telephone, mot_de_passe, formation, annee, avatar)
                     VALUES (:prenom, :nom, :email, :telephone, :mdp, :formation, :annee, :avatar)');
$st->execute([
    ':prenom' => $prenom,
    ':nom' => $nom,
    ':email' => $email,
    ':telephone' => $telephone,
    ':mdp' => password_hash($mdp, PASSWORD_DEFAULT),
    ':formation' => $formation,
    ':annee' => $annee,
    ':avatar' => $avatar,
]);

unset($_SESSION['saisie_inscription'], $_SESSION['erreur_inscription']);
$_SESSION['inscription_ok'] = $prenom;
header('Location: ../inscription.php');
exit;
