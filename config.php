<?php
require_once __DIR__ . '/secret.php';

define('JOURS', ['lun', 'mar', 'mer', 'jeu', 'ven', 'sam', 'dim']);
define('FORMATIONS', ['MMI', 'Info']);
define('AVATARS', ['avatar1.png', 'avatar2.png', 'avatar3.png', 'avatar4.png']);
define('UPLOAD_AVATAR_DIR', __DIR__ . '/uploads/avatars');
define('PREFERENCES', [
    'pref_animaux' => 'Animaux',
    'pref_musique' => 'Musique',
    'pref_non_fumeur' => 'Non-fumeur',
    'pref_discussion' => 'Discussion',
    'pref_calme' => 'Calme',
]);

if (PHP_SAPI !== 'cli' && !headers_sent()) {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
}

function getPDO() {
    static $pdo = null;
    if ($pdo === null) {
        $host = defined('DB_HOST') ? DB_HOST : 'localhost';
        $dsn = 'mysql:host=' . $host . ';dbname=' . DB_NAME . ';charset=utf8mb4';
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    }
    return $pdo;
}

function e($valeur) {
    return htmlspecialchars((string)$valeur, ENT_QUOTES, 'UTF-8');
}

function demarrer_session() {
    if (session_status() === PHP_SESSION_NONE) {
        ini_set('session.use_strict_mode', '1');
        $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'secure' => $https,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();
    }
}

function csrf_token(): string {
    demarrer_session();
    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string {
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verifier_csrf(?string $redirection = null): void {
    demarrer_session();
    $valide = ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST'
        && isset($_POST['csrf_token'])
        && is_string($_POST['csrf_token'])
        && hash_equals(csrf_token(), $_POST['csrf_token']);

    if (!$valide) {
        if ($redirection !== null) {
            header('Location: ' . $redirection);
            exit;
        }
        http_response_code(403);
        exit('Requête invalide ou session expirée.');
    }
}

function utilisateur_connecte() {
    demarrer_session();
    return $_SESSION['utilisateur'] ?? null;
}

function exiger_connexion($redirection = 'connexion.php') {
    $u = utilisateur_connecte();
    if ($u === null) {
        header('Location: ' . $redirection);
        exit;
    }
    return $u;
}

// Fonction pour faire des boutons radio / cases à cocher
function checked($condition) {
    return $condition ? ' checked' : '';
}

// Fonction pour faire des options dans un select
function selected($condition) {
    return $condition ? ' selected' : '';
}

function avatar_url(?string $avatar): string {
    $avatar = basename((string)$avatar);
    if ($avatar !== '' && in_array($avatar, AVATARS, true)) {
        return 'assets/img/' . $avatar;
    }
    if ($avatar !== '' && preg_match('/^upload_[a-zA-Z0-9._-]+$/', $avatar)) {
        if (is_file(UPLOAD_AVATAR_DIR . '/' . $avatar)) {
            return 'uploads/avatars/' . $avatar;
        }
        if (is_file(__DIR__ . '/assets/img/' . $avatar)) {
            return 'assets/img/' . $avatar;
        }
    }
    return 'assets/img/' . AVATARS[0];
}

function traiter_upload_avatar(array $fichier, ?string &$erreur = null): ?string {
    $codeErreur = $fichier['error'] ?? UPLOAD_ERR_NO_FILE;
    if ($codeErreur === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($codeErreur === UPLOAD_ERR_INI_SIZE || $codeErreur === UPLOAD_ERR_FORM_SIZE) {
        $erreur = 'Le fichier image est trop volumineux (2 Mo maximum).';
        return null;
    }
    if ($codeErreur !== UPLOAD_ERR_OK || empty($fichier['tmp_name']) || !is_uploaded_file($fichier['tmp_name'])) {
        $erreur = "Erreur lors de l'envoi de l'image.";
        return null;
    }

    $taille = (int)($fichier['size'] ?? 0);
    if ($taille <= 0 || $taille > 2 * 1024 * 1024) {
        $erreur = "L'image doit faire moins de 2 Mo.";
        return null;
    }

    $mimesAutorises = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($fichier['tmp_name']);
    if (!isset($mimesAutorises[$mime])) {
        $erreur = 'Format d’image invalide (JPG, PNG ou WebP uniquement).';
        return null;
    }

    $dimensions = @getimagesize($fichier['tmp_name']);
    if (!$dimensions || $dimensions[0] <= 0 || $dimensions[1] <= 0 || $dimensions[0] > 8000 || $dimensions[1] > 8000) {
        $erreur = 'Fichier image corrompu ou dimensions invalides.';
        return null;
    }

    if (!is_dir(UPLOAD_AVATAR_DIR) && !@mkdir(UPLOAD_AVATAR_DIR, 0755, true) && !is_dir(UPLOAD_AVATAR_DIR)) {
        $erreur = "Impossible de préparer le dossier d'enregistrement des avatars.";
        return null;
    }

    $nouveauNom = 'upload_' . bin2hex(random_bytes(12)) . '.' . $mimesAutorises[$mime];
    $destination = UPLOAD_AVATAR_DIR . '/' . $nouveauNom;
    if (!move_uploaded_file($fichier['tmp_name'], $destination)) {
        $erreur = "Impossible d'enregistrer l'image téléversée.";
        return null;
    }

    return $nouveauNom;
}

function supprimer_ancien_avatar(?string $avatar): void {
    $avatar = basename((string)$avatar);
    if ($avatar !== '' && preg_match('/^upload_[a-zA-Z0-9._-]+$/', $avatar)) {
        $chemin = UPLOAD_AVATAR_DIR . '/' . $avatar;
        if (is_file($chemin)) {
            @unlink($chemin);
        }
    }
}

function retour_interne_securise(array $pages_autorisees, string $defaut = 'index.php', ?callable $filtre = null): string {
    if (empty($_SERVER['HTTP_REFERER'])) {
        return $defaut;
    }
    $ref = parse_url($_SERVER['HTTP_REFERER']);
    if (!$ref || empty($ref['host']) || empty($ref['path'])) {
        return $defaut;
    }
    $httpHost = (string)($_SERVER['HTTP_HOST'] ?? '');
    $hostSansPort = strtolower(preg_replace('/:\d+$/', '', $httpHost));
    $refHost = strtolower($ref['host']);
    $refHostAvecPort = $refHost . (isset($ref['port']) ? ':' . $ref['port'] : '');
    if ($refHost !== $hostSansPort && $refHostAvecPort !== strtolower($httpHost)) {
        return $defaut;
    }

    $base = basename($ref['path']);
    if (!in_array($base, $pages_autorisees, true)) {
        return $defaut;
    }

    $q_ref = [];
    if (!empty($ref['query'])) {
        parse_str($ref['query'], $q_ref);
    }
    if ($filtre !== null && !$filtre($base, $q_ref)) {
        return $defaut;
    }

    return $base . (!empty($ref['query']) ? '?' . $ref['query'] : '');
}

// Renvoie le libellé d'un lieu à partir de son identifiant.
function nom_lieu($pdo, $id) {
    $st = $pdo->prepare('SELECT libelle FROM lieux WHERE id = :id');
    $st->execute([':id' => $id]);
    return $st->fetchColumn();
}

// Résout un lieu choisi dans un select/autocomplete (id, "nouveau") et crée le lieu si besoin sans doublon.
function resoudre_lieu($pdo, $champ, $libelle_champ, &$erreurs) {
    $choix = trim((string)($_POST[$champ] ?? ''));
    if ($choix === 'nouveau') {
        $libelle = trim((string)($_POST[$champ . '_libelle'] ?? ''));
        $lat = $_POST[$champ . '_lat'] ?? '';
        $lon = $_POST[$champ . '_lon'] ?? '';
        if ($libelle === '' || !is_numeric($lat) || !is_numeric($lon)) {
            $erreurs[] = "Nouveau lieu ($libelle_champ) : libellé et coordonnées GPS requis.";
            return null;
        }
        if (mb_strlen($libelle) > 150) {
            $erreurs[] = "Nouveau lieu ($libelle_champ) : le libellé ne doit pas dépasser 150 caractères.";
            return null;
        }
        $latF = (float)$lat;
        $lonF = (float)$lon;
        if ($latF < -90 || $latF > 90 || $lonF < -180 || $lonF > 180) {
            $erreurs[] = "Nouveau lieu ($libelle_champ) : coordonnées GPS invalides.";
            return null;
        }

        $stExistant = $pdo->prepare('SELECT id FROM lieux WHERE LOWER(libelle) = LOWER(:l) OR (ABS(latitude - :la) < 0.0001 AND ABS(longitude - :lo) < 0.0001) LIMIT 1');
        $stExistant->execute([':l' => $libelle, ':la' => $latF, ':lo' => $lonF]);
        if ($r = $stExistant->fetch()) {
            return (int)$r['id'];
        }

        $st = $pdo->prepare('INSERT INTO lieux (libelle, latitude, longitude) VALUES (:l, :la, :lo)');
        $st->execute([':l' => $libelle, ':la' => $latF, ':lo' => $lonF]);
        return (int)$pdo->lastInsertId();
    }

    if ($choix !== '' && ctype_digit($choix)) {
        $st = $pdo->prepare('SELECT id FROM lieux WHERE id = :id');
        $st->execute([':id' => (int)$choix]);
        if ($r = $st->fetch()) {
            return (int)$r['id'];
        }
    }

    $libelleSaisi = trim((string)($_POST[$champ . '_libelle'] ?? ''));
    if ($choix === '' && $libelleSaisi !== '') {
        $st = $pdo->prepare('SELECT id FROM lieux WHERE LOWER(libelle) = LOWER(:l) LIMIT 1');
        $st->execute([':l' => $libelleSaisi]);
        if ($r = $st->fetch()) {
            return (int)$r['id'];
        }
        $erreurs[] = "Lieu de $libelle_champ invalide : veuillez sélectionner une suggestion dans la liste.";
        return null;
    }

    $erreurs[] = "Lieu de $libelle_champ invalide.";
    return null;
}
