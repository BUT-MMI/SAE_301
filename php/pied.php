</main>

<footer class="bg-black mt-auto py-3">
    <div class="container bb-container d-flex align-items-center gap-3">
        <a href="index.php" class="flex-shrink-0">
            <img src="assets/logo/logo_blanc.svg?v=<?= filemtime(__DIR__ . '/../assets/logo/logo_blanc.svg') ?>" alt="BlaBlamU" height="34" class="bb-footer-logo">
        </a>
        <div>
            <div class="text-white">
                <a href="#" class="link-light link-underline-opacity-0 link-underline-opacity-100-hover" data-bs-toggle="modal" data-bs-target="#modalAPropos">À propos</a>
                <span aria-hidden="true"> - </span>
                <a href="#" class="link-light link-underline-opacity-0 link-underline-opacity-100-hover" data-bs-toggle="modal" data-bs-target="#modalContact">Contact</a>
                <span aria-hidden="true"> - </span>
                <a href="#" class="link-light link-underline-opacity-0 link-underline-opacity-100-hover" data-bs-toggle="modal" data-bs-target="#modalMentions">Mentions Légales</a>
            </div>
            <div class="small text-secondary">&copy; 2026 Tous droits réservés.</div>
        </div>
    </div>
</footer>

<div class="modal fade" id="modalAPropos" tabindex="-1" aria-labelledby="modalAProposLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content bb-modal">
            <div class="modal-header border-primary border-opacity-25">
                <h5 class="modal-title" id="modalAProposLabel">À propos de BlaBlamU</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Fermer"></button>
            </div>
            <div class="modal-body">
                <p class="mb-2">BlaBlamU est le portail de covoiturage dédié aux étudiants d'Aix-Marseille Université (IUT d'Arles, formations MMI et Informatique).</p>
                <p class="mb-0">Sans frais ni pression : partagez vos trajets réguliers ou ponctuels entre la gare, le centre-ville, le restaurant universitaire et l'IUT.</p>
            </div>
            <div class="modal-footer border-primary border-opacity-25">
                <button type="button" class="btn btn-bb-primary" data-bs-dismiss="modal">Fermer</button>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="modalContact" tabindex="-1" aria-labelledby="modalContactLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content bb-modal">
            <div class="modal-header border-primary border-opacity-25">
                <h5 class="modal-title" id="modalContactLabel">Contact</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Fermer"></button>
            </div>
            <div class="modal-body">
                <p class="mb-2">Pour toute question concernant un trajet, consultez directement la fiche du conducteur via la page d'annonce.</p>
                <p class="mb-0">Administration étudiante — IUT d'Arles, 2 rue Raoul Follereau, 13200 Arles.</p>
            </div>
            <div class="modal-footer border-primary border-opacity-25">
                <button type="button" class="btn btn-bb-primary" data-bs-dismiss="modal">Fermer</button>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="modalMentions" tabindex="-1" aria-labelledby="modalMentionsLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content bb-modal">
            <div class="modal-header border-primary border-opacity-25">
                <h5 class="modal-title" id="modalMentionsLabel">Mentions Légales</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Fermer"></button>
            </div>
            <div class="modal-body">
                <p class="mb-2">Projet pédagogique SAÉ 301 / 303 — Département MMI, IUT d'Arles (Aix-Marseille Université).</p>
                <p class="mb-0">Les données de compte (adresse universitaire <code>@etu.univ-amu.fr</code>, profil et annonces) sont utilisées uniquement dans le cadre de cette application de covoiturage étudiant.</p>
            </div>
            <div class="modal-footer border-primary border-opacity-25">
                <button type="button" class="btn btn-bb-primary" data-bs-dismiss="modal">Fermer</button>
            </div>
        </div>
    </div>
</div>

<?php if (!empty($utilisateur ?? null)): ?>
<div class="modal fade" id="modalDeconnexion" tabindex="-1" aria-labelledby="modalDeconnexionLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content bb-modal">
            <div class="modal-header border-primary border-opacity-25">
                <h5 class="modal-title" id="modalDeconnexionLabel">Déconnexion</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Fermer"></button>
            </div>
            <div class="modal-body">
                <p class="mb-0">Voulez-vous vraiment vous déconnecter ?</p>
            </div>
            <div class="modal-footer border-primary border-opacity-25">
                <button type="button" class="btn btn-outline-light" data-bs-dismiss="modal">Annuler</button>
                <form method="post" action="php/deconnexion.php" class="m-0">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-danger">Se déconnecter</button>
                </form>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<script src="bootstrap/js/bootstrap.bundle.min.js"></script>
<?php if (!empty($scripts) && is_array($scripts)): ?>
    <?php foreach ($scripts as $script): ?>
        <?php
        $attributs = [];
        if (is_array($script)) {
            $src = (string)($script['src'] ?? '');
            if (!empty($script['integrity'])) {
                $attributs[] = 'integrity="' . e($script['integrity']) . '"';
            }
            if (!empty($script['crossorigin'])) {
                $attributs[] = 'crossorigin="' . e($script['crossorigin']) . '"';
            }
        } else {
            $src = (string)$script;
        }
        if ($src !== '' && !preg_match('#^https?://#i', $src)) {
            $chemin = __DIR__ . '/../' . ltrim($src, '/');
            if (is_file($chemin)) {
                $src .= '?v=' . filemtime($chemin);
            }
        }
        ?>
        <?php if ($src !== ''): ?>
            <script src="<?= e($src) ?>"<?= $attributs ? ' ' . implode(' ', $attributs) : '' ?>></script>
        <?php endif; ?>
    <?php endforeach; ?>
<?php endif; ?>
</body>
</html>
