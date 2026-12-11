<?php
/**
 * Page d'affichage des annonces d'un utilisateur connecté.
 *
 * Affiche les annonces en cours :
 * - Pour les annonces ponctuelles : date >= aujourd'hui
 * - Pour les annonces régulières : date_fin IS NULL ou date_fin >= aujourd'hui
 */
require_once 'config.php';
require_once 'php/trajet_helpers.php';

$titre = 'Mes annonces';
$u = exiger_connexion();
$pdo = getPDO();
$confirmationAnnonce = $_SESSION['confirmation_annonce'] ?? null;
unset($_SESSION['confirmation_annonce']);
if (!in_array($confirmationAnnonce, ['publication', 'modification'], true)) {
    $confirmationAnnonce = null;
}

$st = $pdo->prepare('SELECT a.*, l1.libelle AS depart_libelle, l2.libelle AS arrivee_libelle,
                            l1.latitude AS depart_lat, l1.longitude AS depart_lon,
                            l2.latitude AS arrivee_lat, l2.longitude AS arrivee_lon
                     FROM annonces a
                     JOIN lieux l1 ON l1.id = a.depart
                     JOIN lieux l2 ON l2.id = a.arrivee
                     WHERE a.id_conducteur = :c
                       AND ((a.regulier = 0 AND a.date >= CURDATE())
                            OR (a.regulier = 1 AND (a.date_fin IS NULL OR a.date_fin >= CURDATE())))
                     ORDER BY a.date, a.heure');
$st->execute([':c' => $u['id']]);
$annonces = $st->fetchAll();

$joursFr = [1 => 'Lundi', 'Mardi', 'Mercredi', 'Jeudi', 'Vendredi', 'Samedi', 'Dimanche'];
$nomsJours = [
    'lun' => 'Lundi', 'mar' => 'Mardi', 'mer' => 'Mercredi', 'jeu' => 'Jeudi',
    'ven' => 'Vendredi', 'sam' => 'Samedi', 'dim' => 'Dimanche',
];
$moisFr = [1 => 'janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];

if ($annonces) {
    $head_extra = '<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="anonymous">';
    $scripts = [
        [
            'src' => 'https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.js',
            'integrity' => 'sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=',
            'crossorigin' => 'anonymous',
        ],
        'js/trajet-utils.js',
        'js/mes-annonces.js',
    ];
} else {
    $scripts = ['js/mes-annonces.js'];
}

require 'php/entete.php';
?>
<h1 class="mb-4">Mes annonces</h1>
<?php if (!$annonces): ?>
    <div class="alert alert-info mb-3" role="status">Aucune annonce en cours.</div>
    <a href="publier.php" class="btn btn-bb-primary">Proposer un trajet</a>
<?php else: ?>
<div class="container px-0">
    <div class="row row-cols-1 row-cols-sm-2 row-cols-lg-3 g-3 g-lg-4">
        <?php foreach ($annonces as $a): ?>
            <?php
            $lieux = [
                ['libelle' => $a['depart_libelle'], 'lat' => $a['depart_lat'], 'lon' => $a['depart_lon']],
                ['libelle' => $a['arrivee_libelle'], 'lat' => $a['arrivee_lat'], 'lon' => $a['arrivee_lon']],
            ];
            $lieux_json = e(json_encode($lieux, JSON_UNESCAPED_UNICODE));
            $dateTrajet = new DateTimeImmutable($a['date']);
            $dateTrajetFormatee = $joursFr[(int)$dateTrajet->format('N')] . ' '
                . $dateTrajet->format('j') . ' '
                . $moisFr[(int)$dateTrajet->format('n')] . ' '
                . $dateTrajet->format('Y');
            $joursAnnonce = array_filter(array_map(
                static fn($jour) => $nomsJours[trim($jour)] ?? trim($jour),
                explode(',', (string)($a['jours_semaine'] ?? ''))
            ));
            $libelleTrajet = $a['depart_libelle'] . ' → ' . $a['arrivee_libelle'];
            ?>
            <div class="col">
                <div class="card bb-card bb-example-card h-100 overflow-hidden position-relative d-flex flex-column<?= (int)$a['masquee'] === 1 ? ' bb-annonce-masquee' : '' ?>">
                    <div class="bb-card-media w-100 flex-shrink-0 position-relative z-2">
                        <div id="annonce-carte-<?= (int)$a['id'] ?>"
                             class="bb-annonce-map w-100 h-100"
                             data-lieux="<?= $lieux_json ?>"
                             data-heure-depart="<?= e(substr($a['heure'], 0, 5)) ?>"
                             data-heure-arrivee="<?= !empty($a['heure_arrivee']) ? e(substr($a['heure_arrivee'], 0, 5)) : '' ?>"
                             role="img"
                             aria-label="Carte du trajet de <?= e($a['depart_libelle']) ?> à <?= e($a['arrivee_libelle']) ?>">
                        </div>
                    </div>

                    <div class="bb-example-label bb-annonce-itinerary w-100 bg-white px-3 pt-3 pb-0 text-secondary-emphasis">
                        <span class="bb-annonce-depart"><?= e($a['depart_libelle']) ?></span>
                        <span class="bb-annonce-arrow" aria-hidden="true">→</span>
                        <span class="bb-annonce-arrivee"><?= e($a['arrivee_libelle']) ?></span>
                        <span class="bb-annonce-heure bb-annonce-heure-depart"><?= e(substr($a['heure'], 0, 5)) ?></span>
                        <span class="bb-annonce-heure bb-annonce-heure-arrivee"><?= !empty($a['heure_arrivee']) ? e(substr($a['heure_arrivee'], 0, 5)) : 'À préciser' ?></span>
                    </div>

                    <div class="card-body d-flex flex-column justify-content-end gap-2 p-3">
                        <?php if (!$a['regulier']): ?>
                            <div class="text-primary text-center mb-2"><?= e($dateTrajetFormatee) ?></div>
                            <div class="d-flex justify-content-center">
                                <span class="badge rounded-pill text-bg-secondary">Ponctuel</span>
                            </div>
                        <?php else: ?>
                            <div class="text-primary text-center"><?= e(implode(', ', $joursAnnonce)) ?></div>
                        <?php endif; ?>

                        <?php if ($a['regulier'] || $a['aller_retour']): ?>
                            <div class="d-flex flex-column gap-2 small text-secondary lh-sm text-center">
                                <?php if ($a['regulier'] && !empty($a['date_fin'])): ?>
                                    <div>Jusqu'au <?= e(bb_formater_date_fr($a['date_fin'])) ?></div>
                                <?php endif; ?>
                                <?php if ($a['aller_retour']): ?>
                                    <div>Retour à <?= e(substr((string)$a['heure_retour'], 0, 5)) ?><?php if (!empty($a['heure_retour_arrivee'])): ?> &middot; arrivée <?= e(substr((string)$a['heure_retour_arrivee'], 0, 5)) ?><?php endif; ?></div>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>

                        <?php if ($a['regulier']): ?>
                            <div class="d-flex justify-content-center">
                                <span class="badge rounded-pill text-bg-primary">Régulier</span>
                            </div>
                        <?php endif; ?>

                        <form method="post" action="php/actions_annonce.php" class="position-relative">
                            <?= csrf_field() ?>
                            <input type="hidden" name="id" value="<?= (int)$a['id'] ?>">
                            <div class="d-flex align-items-center justify-content-center gap-5 mb-2">
                                <?php if ((int)$a['places'] === 0): ?>
                                    <span class="badge rounded-pill text-bg-danger">Complet</span>
                                <?php else: ?>
                                    <span class="small fw-semibold">Places restantes : <?= (int)$a['places'] ?></span>
                                <?php endif; ?>
                                <div class="btn-group btn-group-sm position-relative z-2" role="group" aria-label="Modifier le nombre de places">
                                    <button class="btn btn-outline-secondary" type="submit" name="action" value="moins" aria-label="Retirer une place">−</button>
                                    <button class="btn btn-outline-secondary" type="submit" name="action" value="plus" aria-label="Ajouter une place">+</button>
                                </div>
                            </div>
                            <div class="bb-annonce-actions gap-2">
                                <a class="btn btn-bb-primary" href="publier.php?modifier=<?= (int)$a['id'] ?>">Modifier</a>
                                <button class="btn btn-bb-secondary" type="submit" name="action" value="complet">Complet</button>
                                <?php if ((int)$a['masquee'] === 1): ?>
                                    <button class="btn btn-bb-yellow" type="submit" name="action" value="afficher">Réafficher</button>
                                <?php else: ?>
                                    <button class="btn btn-bb-yellow" type="submit" name="action" value="masquer">Masquer</button>
                                <?php endif; ?>
                                <button class="btn btn-bb-red"
                                        type="button"
                                        data-bs-toggle="modal"
                                        data-bs-target="#modalSupprimerAnnonce"
                                        data-annonce-id="<?= (int)$a['id'] ?>"
                                        data-annonce-label="<?= e($libelleTrajet) ?>">Supprimer</button>
                                <?php if ($a['regulier']): ?>
                                    <button class="btn btn-outline-secondary bb-annonce-action-full" type="submit" name="action" value="pas_cette_semaine">Pas cette semaine (+7 j)</button>
                                <?php endif; ?>
                            </div>
                        </form>
                    </div>
                    <a class="stretched-link" href="annonce.php?id=<?= (int)$a['id'] ?>" aria-label="Voir la fiche du trajet : <?= e($libelleTrajet) ?>"></a>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
    <hr>
</div>
<?php endif; ?>

<div class="modal fade" id="modalSupprimerAnnonce" tabindex="-1" aria-labelledby="modalSupprimerAnnonceLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content bb-modal">
            <div class="modal-header border-primary border-opacity-25">
                <h2 class="modal-title fs-5" id="modalSupprimerAnnonceLabel">Supprimer l'annonce</h2>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Fermer"></button>
            </div>
            <div class="modal-body">
                <p class="mb-1">Voulez-vous vraiment supprimer cette annonce ?</p>
                <p class="mb-0 fw-semibold text-white" id="supprimer-annonce-trajet"></p>
            </div>
            <div class="modal-footer border-primary border-opacity-25">
                <button type="button" class="btn btn-outline-light" data-bs-dismiss="modal">Annuler</button>
                <form method="post" action="php/actions_annonce.php" class="m-0">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" id="supprimer-annonce-id" value="">
                    <input type="hidden" name="action" value="supprimer">
                    <button type="submit" class="btn btn-danger">Supprimer définitivement</button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php if ($confirmationAnnonce !== null): ?>
    <div class="modal fade" id="modalConfirmationAnnonce" tabindex="-1" aria-labelledby="modalConfirmationAnnonceLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content bb-modal">
                <div class="modal-header border-primary border-opacity-25">
                    <h2 class="modal-title fs-5" id="modalConfirmationAnnonceLabel">Confirmation</h2>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Fermer"></button>
                </div>
                <div class="modal-body">
                    <?= $confirmationAnnonce === 'modification'
                        ? 'Votre trajet a bien été modifié.'
                        : 'Votre trajet a bien été publié.' ?>
                </div>
                <div class="modal-footer border-primary border-opacity-25">
                    <button type="button" class="btn btn-bb-primary" data-bs-dismiss="modal">Fermer</button>
                </div>
            </div>
        </div>
    </div>
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const modalElement = document.getElementById('modalConfirmationAnnonce');
            if (modalElement && typeof bootstrap !== 'undefined') {
                bootstrap.Modal.getOrCreateInstance(modalElement).show();
            }
        });
    </script>
<?php endif; ?>

<?php require 'php/pied.php'; ?>
