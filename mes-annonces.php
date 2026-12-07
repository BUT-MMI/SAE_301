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

$st = $pdo->prepare('SELECT a.*, l1.libelle AS depart_libelle, l2.libelle AS arrivee_libelle
                     FROM annonces a
                     JOIN lieux l1 ON l1.id = a.depart
                     JOIN lieux l2 ON l2.id = a.arrivee
                     WHERE a.id_conducteur = :c
                       AND ((a.regulier = 0 AND a.date >= CURDATE())
                            OR (a.regulier = 1 AND a.date_fin >= CURDATE()))
                     ORDER BY a.date, a.heure');
$st->execute([':c' => $u['id']]);
$annonces = $st->fetchAll();
require 'php/entete.php';
?>
<h1 class="monument-grotesk">Mes annonces</h1>
<?php if (!$annonces): ?>
    <p>Aucune annonce en cours.</p>
<?php endif; ?>

<div class="container">
    <div class="row row-cols-1 row-cols-sm-2 row-cols-lg-4 g-3 g-lg-4">
        <?php foreach ($annonces as $a): ?>
            <div class="col">
                <div class="card bb-card bb-example-card h-100 overflow-hidden position-relative d-flex flex-column">
                    <div class="bb-card-media w-100 flex-shrink-0">
                        <img src="assets/img/avatar1.png" alt="" class="w-100 h-100 object-fit-cover d-block">
                    </div>

                    <div class="bb-example-label w-100 bg-white px-3 py-2 text-secondary-emphasis d-flex align-items-center gap-2">
                        <strong class="text-truncate"><?= e($a['depart_libelle']) ?> → <?= e($a['arrivee_libelle']) ?></strong>
                    </div>

                    <div class="card-body d-flex flex-column gap-2 p-3">
                        <div class="small text-secondary lh-sm">
                            <div>Départ le <?= e($a['date']) ?> à <?= e(substr($a['heure'], 0, 5)) ?></div>
                            <?php if ($a['aller_retour']): ?>
                                <div>Retour à <?= e(substr($a['heure_retour'], 0, 5)) ?></div>
                            <?php endif; ?>
                            <?php if ($a['regulier']): ?>
                                <div>Trajet régulier (<?= e(str_replace(',', ', ', $a['jours_semaine'])) ?>) jusqu'au <?= e($a['date_fin']) ?></div>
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
                                <?php if ($a['regulier']): ?>
                                    <button class="btn btn-sm btn-outline-secondary" type="submit" name="action" value="pas_cette_semaine">Masquer</button>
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

<?php require 'php/pied.php'; ?>
