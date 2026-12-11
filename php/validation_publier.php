<?php
require_once __DIR__ . '/../config.php';
$u = exiger_connexion('../connexion.php');
$pdo = getPDO();

$idAnnonce = ctype_digit((string)($_POST['id_annonce'] ?? '')) ? (int)$_POST['id_annonce'] : 0;
$retour = '../publier.php' . ($idAnnonce ? '?modifier=' . $idAnnonce : '');

verifier_csrf($retour);

$erreurs = [];

$regulier = ($_POST['type_trajet'] ?? '') === 'regulier';
$date = trim((string)($_POST['date'] ?? ''));
$heure = trim((string)($_POST['heure'] ?? ''));
$heureArrivee = trim((string)($_POST['heure_arrivee'] ?? ''));
$dateFin = $regulier ? trim((string)($_POST['date_fin'] ?? '')) : '';
$joursAutorises = JOURS;
$jours = $regulier ? array_values(array_intersect((array)($_POST['jours'] ?? []), $joursAutorises)) : [];
$aller = ($_POST['aller_retour'] ?? '') === 'oui';
$heureRetour = $aller ? trim((string)($_POST['heure_retour'] ?? '')) : '';
$heureRetourArrivee = $aller ? trim((string)($_POST['heure_retour_arrivee'] ?? '')) : '';
$places = filter_var($_POST['places'] ?? null, FILTER_VALIDATE_INT);
$vehicule = trim((string)($_POST['vehicule'] ?? ''));
$message = trim((string)($_POST['message'] ?? ''));

$dtDate = DateTimeImmutable::createFromFormat('Y-m-d', $date);
if (!$dtDate || $dtDate->format('Y-m-d') !== $date) {
    $erreurs[] = 'La date de départ est invalide.';
}
if (!preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $heure)) {
    $erreurs[] = "L'heure de départ doit être valide.";
}
if ($heureArrivee !== '' && !preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $heureArrivee)) {
    $erreurs[] = "L'heure d'arrivée doit être valide.";
}
if ($aller) {
    if (!preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $heureRetour)) {
        $erreurs[] = "L'heure de retour est obligatoire et doit être valide.";
    }
    if ($heureRetourArrivee !== '' && !preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $heureRetourArrivee)) {
        $erreurs[] = "L'heure d'arrivée du retour doit être valide.";
    }
}

if ($regulier) {
    $dtFin = DateTimeImmutable::createFromFormat('Y-m-d', $dateFin);
    if (!$dtFin || $dtFin->format('Y-m-d') !== $dateFin || ($dtDate && $dtFin < $dtDate)) {
        $erreurs[] = 'La date de fin est invalide (elle doit être postérieure ou égale à la date de départ).';
    }
    if (!$jours) {
        $erreurs[] = 'Choisissez au moins un jour de la semaine.';
    }
}

$minPlaces = $idAnnonce > 0 ? 0 : 1;
if ($places === false || $places < $minPlaces || $places > 8) {
    $erreurs[] = "Le nombre de places doit être compris entre $minPlaces et 8.";
}
if (mb_strlen($vehicule) > 100) {
    $erreurs[] = 'Le nom du véhicule ne doit pas dépasser 100 caractères.';
}
if (mb_strlen($message) > 2000) {
    $erreurs[] = 'La description ne doit pas dépasser 2000 caractères.';
}

$departId = null;
$arriveeId = null;
if (!$erreurs) {
    $departId = resoudre_lieu($pdo, 'depart', 'départ', $erreurs);
    $arriveeId = resoudre_lieu($pdo, 'arrivee', 'arrivée', $erreurs);
    if ($departId && $departId === $arriveeId) {
        $erreurs[] = "Le départ et l'arrivée doivent être différents.";
    }
}

if ($erreurs) {
    $_SESSION['erreurs'] = $erreurs;
    $_SESSION['saisie'] = $_POST;
    header('Location: ' . $retour);
    exit;
}

if ($idAnnonce > 0) {
    $stVerif = $pdo->prepare('SELECT id FROM annonces WHERE id = :id AND id_conducteur = :c');
    $stVerif->execute([':id' => $idAnnonce, ':c' => $u['id']]);
    if (!$stVerif->fetch()) {
        header('Location: ../mes-annonces.php');
        exit;
    }
}

$donnees = [
    'depart' => $departId,
    'arrivee' => $arriveeId,
    'date' => $date,
    'regulier' => $regulier ? 1 : 0,
    'date_fin' => $regulier ? $dateFin : null,
    'jours_semaine' => $regulier ? implode(',', $jours) : null,
    'heure' => $heure,
    'heure_arrivee' => $heureArrivee !== '' ? $heureArrivee : null,
    'aller_retour' => $aller ? 1 : 0,
    'heure_retour' => $aller ? $heureRetour : null,
    'heure_retour_arrivee' => $heureRetourArrivee !== '' ? $heureRetourArrivee : null,
    'places' => $places,
    'vehicule' => $vehicule !== '' ? $vehicule : null,
    'message' => $message !== '' ? $message : null,
    'afficher_telephone' => (($_POST['afficher_telephone'] ?? '0') === '1') ? 1 : 0,
    'afficher_email' => (($_POST['afficher_email'] ?? '0') === '1') ? 1 : 0,
];
foreach (array_keys(PREFERENCES) as $cle) {
    $donnees[$cle] = (($_POST[$cle] ?? '0') === '1') ? 1 : 0;
}

$params = [];
foreach ($donnees as $col => $val) {
    $params[':' . $col] = $val;
}

if ($idAnnonce > 0) {
    $set = implode(', ', array_map(fn($c) => "$c = :$c", array_keys($donnees)));
    $st = $pdo->prepare("UPDATE annonces SET $set WHERE id = :id AND id_conducteur = :c");
    $st->execute($params + [':id' => $idAnnonce, ':c' => $u['id']]);
} else {
    $donnees['id_conducteur'] = $u['id'];
    $params[':id_conducteur'] = $u['id'];
    $cols = implode(', ', array_keys($donnees));
    $vals = implode(', ', array_map(fn($c) => ":$c", array_keys($donnees)));
    $st = $pdo->prepare("INSERT INTO annonces ($cols) VALUES ($vals)");
    $st->execute($params);
}

$_SESSION['confirmation_annonce'] = $idAnnonce ? 'modification' : 'publication';
header('Location: ../mes-annonces.php');
exit;
