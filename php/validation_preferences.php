<?php
require_once __DIR__ . '/../config.php';
$u = exiger_connexion('../connexion.php');

$retour = in_array($_POST['retour'] ?? '', ['profil.php', 'preferences.php'], true)
    ? $_POST['retour']
    : 'profil.php';

verifier_csrf('../' . $retour . '?erreur=1');

$bio = trim((string)($_POST['bio'] ?? ''));
if (mb_strlen($bio) > 2000) {
    header('Location: ../' . $retour . '?erreur=1');
    exit;
}
$bioVal = $bio !== '' ? $bio : null;

$params = [
    ':bio' => $bioVal,
    ':id' => $u['id'],
];
$sets = ['bio = :bio'];

foreach (array_keys(PREFERENCES) as $cle) {
    $params[':' . $cle] = (($_POST[$cle] ?? '0') === '1') ? 1 : 0;
    $sets[] = "$cle = :$cle";
}

$sql = 'UPDATE utilisateurs SET ' . implode(', ', $sets) . ' WHERE id = :id';
getPDO()->prepare($sql)->execute($params);

header('Location: ../' . $retour . '?ok=1');
exit;
