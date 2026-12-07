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
if ($annonces) {
    $head_extra = '<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.css">';
    $scripts = ['https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.js'];
}
require 'php/entete.php';
?>
<h1 class="monument-grotesk">Mes annonces</h1>
<?php if (!$annonces): ?>
    <p>Aucune annonce en cours.</p>
<?php endif; ?>

<div class="container">
    <div class="row row-cols-1 row-cols-sm-2 row-cols-lg-4 g-3 g-lg-4">
        <?php foreach ($annonces as $a): ?>
            <?php
            $lieux = [
                ['libelle' => $a['depart_libelle'], 'lat' => $a['depart_lat'], 'lon' => $a['depart_lon']],
                ['libelle' => $a['arrivee_libelle'], 'lat' => $a['arrivee_lat'], 'lon' => $a['arrivee_lon']],
            ];
            $lieux_json = e(json_encode($lieux, JSON_UNESCAPED_UNICODE));
            ?>
            <div class="col">
                <div class="card bb-card bb-example-card h-100 overflow-hidden position-relative d-flex flex-column<?= (int)$a['masquee'] === 1 ? ' bb-annonce-masquee' : '' ?>">
                    <div class="bb-card-media w-100 flex-shrink-0 position-relative z-2">
                        <div id="annonce-carte-<?= (int)$a['id'] ?>"
                             class="bb-annonce-map w-100 h-100"
                             data-lieux="<?= $lieux_json ?>"
                             role="img"
                             aria-label="Carte du trajet de <?= e($a['depart_libelle']) ?> à <?= e($a['arrivee_libelle']) ?>">
                        </div>
                    </div>

                    <div class="bb-example-label bb-annonce-itinerary w-100 bg-white px-3 py-2 text-secondary-emphasis align-items-center">
                        <span class="bb-annonce-depart">
                            <span class="bb-annonce-lieu"><?= e($a['depart_libelle']) ?></span>
                            <span class="bb-annonce-heure"><?= e(substr($a['heure'], 0, 5)) ?></span>
                        </span>
                        <span class="bb-annonce-arrow" aria-hidden="true">→</span>
                        <span class="bb-annonce-arrivee">
                            <span class="bb-annonce-lieu"><?= e($a['arrivee_libelle']) ?></span>
                            <span class="bb-annonce-heure"><?= !empty($a['heure_arrivee']) ? e(substr($a['heure_arrivee'], 0, 5)) : 'À préciser' ?></span>
                        </span>
                    </div>

                    <div class="card-body d-flex flex-column gap-2 p-3">
                        <div class="d-flex flex-wrap gap-1">
                            <?php if ($a['regulier']): ?>
                                <span class="badge rounded-pill text-bg-primary">Régulier</span>
                                <span class="badge rounded-pill bg-light text-dark border"><?= e(str_replace(',', ', ', $a['jours_semaine'])) ?></span>
                            <?php else: ?>
                                <span class="badge rounded-pill text-bg-secondary">Ponctuel</span>
                                <span class="badge rounded-pill bg-light text-dark border"><?= e($a['date']) ?></span>
                            <?php endif; ?>
                        </div>

                        <div class="small text-secondary lh-sm">
                            <?php if ($a['regulier']): ?>
                                <div>Jusqu'au <?= e($a['date_fin']) ?></div>
                            <?php endif; ?>
                            <?php if ($a['aller_retour']): ?>
                                <div>Retour à <?= e(substr($a['heure_retour'], 0, 5)) ?></div>
                            <?php endif; ?>
                        </div>

                        <form method="post" action="php/actions_annonce.php" class="mt-auto position-relative z-2">
                            <input type="hidden" name="id" value="<?= (int)$a['id'] ?>">
                            <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
                                <span class="small fw-semibold">Places restantes : <?= (int)$a['places'] ?></span>
                                <div class="btn-group btn-group-sm" role="group" aria-label="Modifier le nombre de places">
                                    <button class="btn btn-outline-secondary" type="submit" name="action" value="moins" aria-label="Retirer une place">−</button>
                                    <button class="btn btn-outline-secondary" type="submit" name="action" value="plus" aria-label="Ajouter une place">+</button>
                                </div>
                            </div>
                            <div class="d-flex flex-wrap gap-2">
                                <a class="btn btn-sm btn-outline-primary" href="publier.php?modifier=<?= (int)$a['id'] ?>">Modifier</a>
                                <button class="btn btn-sm btn-outline-secondary" type="submit" name="action" value="complet">Marquer complet</button>
                                <?php if ((int)$a['masquee'] === 1): ?>
                                    <button class="btn btn-sm btn-outline-warning" type="submit" name="action" value="afficher">Réafficher</button>
                                <?php else: ?>
                                    <button class="btn btn-sm btn-outline-warning" type="submit" name="action" value="masquer">Masquer</button>
                                <?php endif; ?>
                                <button class="btn btn-sm btn-outline-danger" type="submit" name="action" value="supprimer">Supprimer</button>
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

<?php if ($annonces): ?>
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            document.querySelectorAll('.bb-annonce-map[data-lieux]').forEach((element) => {
                const lieux = JSON.parse(element.dataset.lieux || '[]');
                const carte = L.map(element, { scrollWheelZoom: false, zoomControl: false });
                L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    attribution: '&copy; OpenStreetMap'
                }).addTo(carte);

                const points = lieux
                    .map((lieu) => ({ lieu, point: [parseFloat(lieu.lat), parseFloat(lieu.lon)] }))
                    .filter(({ point }) => point.every(Number.isFinite));

                points.forEach(({ lieu, point }) => {
                    L.marker(point).addTo(carte).bindTooltip(lieu.libelle);
                });

                if (points.length < 2) {
                    carte.setView(points.length ? points[0].point : [43.6766, 4.6278], 13);
                    return;
                }

                const [depart, arrivee] = points.map(({ point }) => point);
                if (depart[0] === arrivee[0] && depart[1] === arrivee[1]) {
                    carte.setView(depart, 14);
                    return;
                }
                carte.fitBounds([depart, arrivee], { padding: [12, 12] });
                const url = `https://router.project-osrm.org/route/v1/driving/${depart[1]},${depart[0]};${arrivee[1]},${arrivee[0]}?overview=full&geometries=geojson`;

                fetch(url)
                    .then((response) => response.json())
                    .then((data) => {
                        if (data.code !== 'Ok') {
                            throw new Error(data.code);
                        }
                        const chemin = data.routes[0].geometry.coordinates.map(([lon, lat]) => [lat, lon]);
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
