<?php
/**
 * Page d'affichage des annonces d'un utilisateur connecté.
 * 
 * On affiche seulement les annonces en cours :
 * - Pour les annonces uniques : celles qui commencent aujourd'hui ou après
 * - Pour les annonces périodiques : celles qui finissent aujourd'hui ou après
 * 
 */
require_once 'secret.php';
require_once 'config.php';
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
                            OR (a.regulier = 1 AND a.date_fin >= CURDATE()))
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
    $head_extra = '<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.css">';
    $scripts = ['https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.js'];
}
require 'php/entete.php';
?>
<h1 class="monument-grotesk mb-4">Mes annonces</h1>
<?php if (!$annonces): ?>
    <p>Aucune annonce en cours.</p>
<?php endif; ?>

<div class="container">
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
            $joursAnnonce = array_map(
                static fn($jour) => $nomsJours[$jour] ?? $jour,
                explode(',', (string)($a['jours_semaine'] ?? ''))
            );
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
                                <?php if ($a['regulier']): ?>
                                    <div>Jusqu'au <?= e($a['date_fin']) ?></div>
                                <?php endif; ?>
                                <?php if ($a['aller_retour']): ?>
                                    <div>Retour à <?= e(substr($a['heure_retour'], 0, 5)) ?><?php if (!empty($a['heure_retour_arrivee'])): ?> · arrivée <?= e(substr($a['heure_retour_arrivee'], 0, 5)) ?><?php endif; ?></div>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>

                        <?php if ($a['regulier']): ?>
                            <div class="d-flex justify-content-center">
                                <span class="badge rounded-pill text-bg-primary">Régulier</span>
                            </div>
                        <?php endif; ?>

                        <form method="post" action="php/actions_annonce.php" class="position-relative">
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
                                <button class="btn btn-bb-red" type="submit" name="action" value="supprimer">Supprimer</button>
                            </div>
                        </form>
                    </div>
                    <a class="stretched-link" href="publier.php?modifier=<?= (int)$a['id'] ?>" aria-label="Modifier l'annonce : <?= e($a['depart_libelle']) ?> vers <?= e($a['arrivee_libelle']) ?>"></a>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
    <hr>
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
            if (modalElement) {
                bootstrap.Modal.getOrCreateInstance(modalElement).show();
            }
        });
    </script>
<?php endif; ?>

<?php if ($annonces): ?>
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const ajouterMinutesHeure = (heure, minutes) => {
                const [h, m] = heure.split(':').map(Number);
                const total = ((h * 60 + m + minutes) % 1440 + 1440) % 1440;
                return `${String(Math.floor(total / 60)).padStart(2, '0')}:${String(total % 60).padStart(2, '0')}`;
            };

            const estimerDureeMinutes = (depart, arrivee) => {
                const radians = Math.PI / 180;
                const dLat = (arrivee[0] - depart[0]) * radians;
                const dLon = (arrivee[1] - depart[1]) * radians;
                const a = Math.sin(dLat / 2) ** 2
                    + Math.cos(depart[0] * radians) * Math.cos(arrivee[0] * radians) * Math.sin(dLon / 2) ** 2;
                const distanceKm = 6371 * 2 * Math.asin(Math.min(1, Math.sqrt(a))) * 1.25;
                const vitesse = distanceKm < 8 ? 28 : (distanceKm < 30 ? 60 : 80);
                return Math.max(5, Math.round(distanceKm / vitesse * 60));
            };

            document.querySelectorAll('.bb-annonce-map[data-lieux]').forEach((element) => {
                const lieux = JSON.parse(element.dataset.lieux || '[]');
                const carte = L.map(element, { scrollWheelZoom: false, zoomControl: false });
                L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    attribution: '&copy; OpenStreetMap'
                }).addTo(carte);

                const points = lieux
                    .map((lieu) => ({ lieu, point: [parseFloat(lieu.lat), parseFloat(lieu.lon)] }))
                    .filter(({ point }) => point.every(Number.isFinite));
                const heureArrivee = element.dataset.heureArrivee;
                const affichageArrivee = element.closest('.card').querySelector('.bb-annonce-heure-arrivee');
                const afficherEstimation = (minutes) => {
                    if (!heureArrivee && affichageArrivee) {
                        affichageArrivee.textContent = `≈ ${ajouterMinutesHeure(element.dataset.heureDepart, minutes)}`;
                    }
                };

                points.forEach(({ lieu, point }) => {
                    L.marker(point).addTo(carte).bindTooltip(lieu.libelle);
                });

                if (points.length < 2) {
                    carte.setView(points.length ? points[0].point : [43.6766, 4.6278], 13);
                    return;
                }

                const [depart, arrivee] = points.map(({ point }) => point);
                afficherEstimation(estimerDureeMinutes(depart, arrivee));
                if (depart[0] === arrivee[0] && depart[1] === arrivee[1]) {
                    carte.setView(depart, 14);
                    return;
                }
                carte.fitBounds([depart, arrivee], { padding: [12, 12] });
                const url = `https://router.project-osrm.org/route/v1/driving/${depart[1]},${depart[0]};${arrivee[1]},${arrivee[0]}?overview=full&geometries=geojson`;

                fetch(url)
                    .then((response) => response.json())
                    .then((data) => {
                        if (data.code !== 'Ok' || !data.routes || !data.routes[0]) {
                            throw new Error(data.code);
                        }
                        const route = data.routes[0];
                        afficherEstimation(Math.max(1, Math.round(route.duration / 60)));
                        const chemin = route.geometry.coordinates.map(([lon, lat]) => [lat, lon]);
                        L.polyline(chemin, { color: '#3478F6', weight: 4 }).addTo(carte);
                    })
                    .catch(() => {
                        L.polyline([depart, arrivee], { color: '#4E495B', dashArray: '5, 10' }).addTo(carte);
                    });
            });
        });
    </script>
<?php endif; ?>

<?php require 'php/pied.php'; ?>
