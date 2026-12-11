<?php
require_once __DIR__ . '/../config.php';
demarrer_session();
verifier_csrf('../connexion.php?erreur=' . urlencode('Session expirée, veuillez réessayer.'));

$maintenant = time();
$tentatives = array_values(array_filter(
    $_SESSION['login_attempts'] ?? [],
    static fn($ts) => is_int($ts) && ($maintenant - $ts) < 300
));

if (count($tentatives) >= 5) {
    $_SESSION['login_attempts'] = $tentatives;
    header('Location: ../connexion.php?erreur=' . urlencode('Trop de tentatives de connexion. Réessayez dans quelques minutes.'));
    exit;
}

$email = strtolower(trim((string)($_POST['email'] ?? '')));
$mdp = (string)($_POST['mot_de_passe'] ?? '');

$st = getPDO()->prepare('SELECT id, prenom, avatar, mot_de_passe FROM utilisateurs WHERE email = :email');
$st->execute([':email' => $email]);
$u = $st->fetch();

if ($u && password_verify($mdp, $u['mot_de_passe'])) {
    unset($_SESSION['login_attempts']);
    session_regenerate_id(true);
    $_SESSION['utilisateur'] = [
        'id' => (int)$u['id'],
        'prenom' => $u['prenom'],
        'avatar' => $u['avatar'],
    ];
    header('Location: ../index.php');
    exit;
}

$tentatives[] = $maintenant;
$_SESSION['login_attempts'] = $tentatives;

header('Location: ../connexion.php?erreur=' . urlencode('Email ou mot de passe incorrect.'));
exit;
