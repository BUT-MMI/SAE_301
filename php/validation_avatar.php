<?php
require_once __DIR__ . '/../config.php';
$u = exiger_connexion('../connexion.php');
verifier_csrf('../profil.php?avatar_erreur=' . urlencode('Session expirée, veuillez réessayer.'));

$pdo = getPDO();
$stActuel = $pdo->prepare('SELECT avatar FROM utilisateurs WHERE id = :id');
$stActuel->execute([':id' => $u['id']]);
$ancienAvatar = $stActuel->fetchColumn() ?: null;

$nouvelAvatar = null;
if (isset($_FILES['ImporterUnFichier']) && ($_FILES['ImporterUnFichier']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
    $erreurUpload = null;
    $nouvelAvatar = traiter_upload_avatar($_FILES['ImporterUnFichier'], $erreurUpload);
    if ($nouvelAvatar === null) {
        header('Location: ../profil.php?avatar_erreur=' . urlencode($erreurUpload ?? 'Impossible de mettre à jour l\'avatar.'));
        exit;
    }
} else {
    $avatar = (string)($_POST['avatar'] ?? '');
    if (!in_array($avatar, AVATARS, true)) {
        header('Location: ../profil.php?avatar_erreur=1');
        exit;
    }
    $nouvelAvatar = $avatar;
}

$st = $pdo->prepare('UPDATE utilisateurs SET avatar = :avatar WHERE id = :id');
$st->execute([':avatar' => $nouvelAvatar, ':id' => $u['id']]);
$_SESSION['utilisateur']['avatar'] = $nouvelAvatar;

if ($ancienAvatar && $ancienAvatar !== $nouvelAvatar) {
    supprimer_ancien_avatar($ancienAvatar);
}

header('Location: ../profil.php?avatar_ok=1');
exit;
