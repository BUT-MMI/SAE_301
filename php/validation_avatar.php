<?php
require_once '../secret.php';
require_once '../config.php';
$u = exiger_connexion('../connexion.php');

$avatar = $_POST['avatar'] ?? '';
if (!in_array($avatar, AVATARS, true)) {
    header('Location: ../profil.php?avatar_erreur=1');
    exit;
}

$st = getPDO()->prepare('UPDATE utilisateurs SET avatar = :avatar WHERE id = :id');
$st->execute([':avatar' => $avatar, ':id' => $u['id']]);
$_SESSION['utilisateur']['avatar'] = $avatar;

header('Location: ../profil.php?avatar_ok=1');
exit;
