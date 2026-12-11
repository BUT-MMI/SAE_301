<?php
require_once __DIR__ . '/../config.php';
$u = exiger_connexion('../connexion.php');
verifier_csrf('../informations.php?erreur=' . urlencode('Session expirée, veuillez réessayer.'));

function retour_erreur_infos(string $message): void {
    header('Location: ../informations.php?erreur=' . urlencode($message));
    exit;
}

$prenom = trim((string)($_POST['prenom'] ?? ''));
$nom = trim((string)($_POST['nom'] ?? ''));
$telephone = trim((string)($_POST['telephone'] ?? '')) ?: null;
$vehicule = trim((string)($_POST['vehicule'] ?? '')) ?: null;
$formation = (string)($_POST['formation'] ?? '');
$annee = (int)($_POST['annee'] ?? 0);
$email = strtolower(trim((string)($_POST['email'] ?? '')));
$mdp = (string)($_POST['motdepasse'] ?? '');
$mdpActuel = (string)($_POST['mot_de_passe_actuel'] ?? '');

if ($prenom === '' || $nom === '' || $email === '') {
    retour_erreur_infos('Prénom, nom et email sont obligatoires.');
}
if (mb_strlen($prenom) > 100 || mb_strlen($nom) > 100 || mb_strlen($email) > 100) {
    retour_erreur_infos('Prénom, nom et email ne doivent pas dépasser 100 caractères.');
}
if ($telephone !== null && mb_strlen($telephone) > 20) {
    retour_erreur_infos('Le numéro de téléphone ne doit pas dépasser 20 caractères.');
}
if ($vehicule !== null && mb_strlen($vehicule) > 100) {
    retour_erreur_infos('Le nom du véhicule ne doit pas dépasser 100 caractères.');
}
if (!in_array($formation, FORMATIONS, true)) {
    retour_erreur_infos('Veuillez sélectionner une formation valide.');
}
if (!in_array($annee, [1, 2, 3], true)) {
    retour_erreur_infos("Veuillez sélectionner une année d'étude valide (1 à 3).");
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || substr($email, -strlen('@etu.univ-amu.fr')) !== '@etu.univ-amu.fr') {
    retour_erreur_infos("L'adresse email doit se terminer par @etu.univ-amu.fr.");
}
if ($mdp !== '' && mb_strlen($mdp) < 6) {
    retour_erreur_infos('Le mot de passe doit contenir au moins 6 caractères.');
}

$pdo = getPDO();
$stCourant = $pdo->prepare('SELECT email, mot_de_passe FROM utilisateurs WHERE id = :id');
$stCourant->execute([':id' => $u['id']]);
$compteCourant = $stCourant->fetch();
if (!$compteCourant) {
    retour_erreur_infos('Compte introuvable.');
}

$changementSensible = ($email !== strtolower((string)$compteCourant['email'])) || ($mdp !== '');
if ($changementSensible) {
    if ($mdpActuel === '' || !password_verify($mdpActuel, $compteCourant['mot_de_passe'])) {
        retour_erreur_infos('Votre mot de passe actuel est requis et doit être correct pour modifier votre email ou votre mot de passe.');
    }
}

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
    ':formation' => $formation,
    ':annee' => $annee,
    ':email' => $email,
    ':id' => $u['id'],
];
$sets = 'prenom = :prenom, nom = :nom, telephone = :tel, vehicule = :vehicule, formation = :formation, annee = :annee, email = :email';

if ($mdp !== '') {
    $params[':mdp'] = password_hash($mdp, PASSWORD_DEFAULT);
    $sets .= ', mot_de_passe = :mdp';
}

$pdo->prepare("UPDATE utilisateurs SET $sets WHERE id = :id")->execute($params);
$_SESSION['utilisateur']['prenom'] = $prenom;

header('Location: ../informations.php?ok=1');
exit;
