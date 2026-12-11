<?php
/**
 * Fonctions partagées pour l'affichage et le calcul des trajets.
 *
 * Ce fichier centralise le calcul des distances/durées estimées, la conversion
 * des dates au format français, l'association des panneaux SVG de préférences
 * et le composant de carte trajet réutilisé sur index.php, resultats.php et contact.php.
 */

/**
 * Estime la distance routière (en km) entre deux coordonnées GPS.
 * Utilise la formule de Haversine sur la sphère terrestre (rayon 6371 km)
 * multipliée par un facteur de détour routier moyen de 1,25 par rapport au vol d'oiseau.
 */
function bb_estimer_distance_km($lat1, $lon1, $lat2, $lon2): float {
    $toRad = M_PI / 180;
    $dLat = ((float)$lat2 - (float)$lat1) * $toRad;
    $dLon = ((float)$lon2 - (float)$lon1) * $toRad;
    $a = sin($dLat / 2) ** 2 + cos((float)$lat1 * $toRad) * cos((float)$lat2 * $toRad) * sin($dLon / 2) ** 2;
    // min(1.0, ...) évite un NaN sur asin() dû aux imprécisions flottantes lorsque deux points sont confondus
    return 6371 * 2 * asin(min(1.0, sqrt($a))) * 1.25;
}

/**
 * Formate une distance de trajet pour les fiches (en mètres sous 1 km,
 * avec une décimale sous 10 km, puis arrondie au km entier au-delà).
 */
function bb_formater_distance_km(float $km): string {
    if ($km < 1.0) {
        return max(50, (int)round($km * 1000)) . ' m';
    }
    if ($km < 10.0) {
        return str_replace('.', ',', number_format($km, 1, '.', '')) . ' km';
    }
    return (int)round($km) . ' km';
}

/**
 * Formate une distance de proximité entre le point recherché et le lieu de l'annonce
 * (arrondie à 10 m près sous 1 km pour les badges des résultats).
 */
function bb_formater_distance_proche(float $km): string {
    if ($km < 1.0) {
        return max(10, (int)round($km * 1000 / 10) * 10) . ' m';
    }
    return str_replace('.', ',', number_format($km, 1, '.', '')) . ' km';
}

/**
 * Convertit une date SQL (AAAA-MM-JJ) au format français (JJ/MM/AAAA).
 * Retourne la chaîne brute si la date est invalide afin de ne rien masquer silencieusement.
 */
function bb_formater_date_fr(?string $date_sql): string {
    $str = trim((string)$date_sql);
    if ($str === '') {
        return '';
    }
    $dt = DateTimeImmutable::createFromFormat('Y-m-d', $str);
    if ($dt instanceof DateTimeImmutable) {
        return $dt->format('d/m/Y');
    }
    return $str;
}

/**
 * Estime une durée de trajet en minutes en adaptant la vitesse moyenne
 * selon la distance (trajet urbain < 8 km, périurbain < 30 km, route/autoroute au-delà).
 */
function bb_estimer_duree_minutes($lat1, $lon1, $lat2, $lon2): int {
    $km = bb_estimer_distance_km($lat1, $lon1, $lat2, $lon2);
    $vitesse = $km < 8 ? 28.0 : ($km < 30 ? 60.0 : 80.0);
    return max(5, (int)round(($km / $vitesse) * 60));
}

/**
 * Formate un nombre de minutes en texte lisible (« 45 min », « 1h09 », « 2h »).
 */
function bb_formater_duree(int $minutes): string {
    $minutes = max(1, $minutes);
    if ($minutes < 60) {
        return $minutes . ' min';
    }
    $h = intdiv($minutes, 60);
    $m = $minutes % 60;
    return $h . 'h' . ($m > 0 ? str_pad((string)$m, 2, '0', STR_PAD_LEFT) : '');
}

/**
 * Ajoute un nombre de minutes à une heure SQL (« HH:MM:SS ») et retourne « HH:MM ».
 * Le modulo 1440 gère proprement un éventuel passage après minuit.
 */
function bb_ajouter_minutes_heure(string $heure_sql, int $minutes): string {
    $parts = explode(':', $heure_sql);
    $total = ((int)($parts[0] ?? 0)) * 60 + ((int)($parts[1] ?? 0)) + $minutes;
    $total = (($total % 1440) + 1440) % 1440;
    return sprintf('%02d:%02d', intdiv($total, 60), $total % 60);
}

/**
 * Calcule l'heure de départ, la durée, l'heure d'arrivée et la distance d'une annonce.
 *
 * - Si le conducteur a saisi `heure_arrivee`, on calcule la différence exacte (+24h si passage de minuit).
 * - Sinon, on calcule une estimation initiale côté serveur (affichée immédiatement avant le calcul OSRM en JS).
 */
function bb_calculer_horaires_trajet(array $trajet): array {
    $heure_dep = substr((string)$trajet['heure'], 0, 5);
    $a_heure_arrivee = !empty($trajet['heure_arrivee']);
    if ($a_heure_arrivee) {
        $heure_arr = substr((string)$trajet['heure_arrivee'], 0, 5);
        [$hd, $md] = array_map('intval', explode(':', $heure_dep));
        [$ha, $ma] = array_map('intval', explode(':', $heure_arr));
        $diff_min = ($ha * 60 + $ma) - ($hd * 60 + $md);
        if ($diff_min <= 0) {
            // Trajet chevauchant minuit (ex. 23:45 -> 00:15)
            $diff_min += 1440;
        }
        $duree_texte = bb_formater_duree($diff_min);
    } else {
        $duree_min = bb_estimer_duree_minutes(
            $trajet['depart_lat'],
            $trajet['depart_lon'],
            $trajet['arrivee_lat'],
            $trajet['arrivee_lon']
        );
        $duree_texte = bb_formater_duree($duree_min);
        $heure_arr = bb_ajouter_minutes_heure((string)$trajet['heure'], $duree_min);
    }

    $distance_km = bb_estimer_distance_km(
        $trajet['depart_lat'],
        $trajet['depart_lon'],
        $trajet['arrivee_lat'],
        $trajet['arrivee_lon']
    );

    return [
        'a_heure_arrivee' => $a_heure_arrivee,
        'heure_dep' => $heure_dep,
        'heure_arr' => $heure_arr,
        'duree_texte' => $duree_texte,
        'distance_texte' => bb_formater_distance_km($distance_km),
    ];
}

/**
 * Table de correspondance entre les clés PREFERENCES et les panneaux SVG.
 *
 * `inverser` est vrai pour `pref_non_fumeur` car 1 en BDD signifie
 * « Non-fumeur » (donc panneau cigarette barrée `pref-fumeur-non.svg`).
 */
function bb_config_preferences(): array {
    return [
        'pref_animaux' => [
            'ok_img' => 'assets/img/pref-animaux-ok.svg',
            'non_img' => 'assets/img/pref-animaux-non.svg',
            'ok_titre' => 'Animaux acceptés',
            'non_titre' => 'Animaux refusés',
            'inverser' => false,
        ],
        'pref_musique' => [
            'ok_img' => 'assets/img/pref-musique-ok.svg',
            'non_img' => 'assets/img/pref-musique-non.svg',
            'ok_titre' => 'Musique appréciée',
            'non_titre' => 'Trajet sans musique',
            'inverser' => false,
        ],
        'pref_non_fumeur' => [
            'ok_img' => 'assets/img/pref-fumeur-ok.svg',
            'non_img' => 'assets/img/pref-fumeur-non.svg',
            'ok_titre' => 'Trajet fumeur toléré',
            'non_titre' => 'Trajet non-fumeur',
            'inverser' => true,
        ],
        'pref_discussion' => [
            'ok_img' => 'assets/img/pref-discussion-ok.svg',
            'non_img' => 'assets/img/pref-discussion-non.svg',
            'ok_titre' => 'Discussion bienvenue',
            'non_titre' => 'Peu de discussion souhaitée',
            'inverser' => false,
        ],
        'pref_calme' => [
            'ok_img' => 'assets/img/pref-calme-ok.svg',
            'non_img' => 'assets/img/pref-calme-non.svg',
            'ok_titre' => 'Trajet calme apprécié',
            'non_titre' => 'Calme non requis',
            'inverser' => false,
        ],
    ];
}

/**
 * Prépare les données d'affichage des 5 panneaux SVG de préférences dans l'ordre de PREFERENCES.
 *
 * Attention à la polarité inversée de `pref_non_fumeur` :
 * - valeur 1 en BDD = trajet non-fumeur => pictogramme cigarette barrée (`pref-fumeur-non.svg`)
 * - valeur 0 en BDD = fumeur toléré  => pictogramme cigarette non barrée (`pref-fumeur-ok.svg`)
 */
function bb_infos_preferences(array $row): array {
    $configs = bb_config_preferences();

    $liste = [];
    foreach (PREFERENCES as $cle => $libelle_defaut) {
        if (!isset($configs[$cle])) {
            continue;
        }
        $cfg = $configs[$cle];
        $val = !empty($row[$cle]);
        $autorise = $cfg['inverser'] ? !$val : $val;

        if ($cle === 'pref_non_fumeur') {
            $libelle = $val ? 'Non-fumeur' : 'Fumeur';
        } else {
            $libelle = $libelle_defaut;
        }

        $liste[] = [
            'cle' => $cle,
            'libelle' => $libelle,
            'titre' => $autorise ? $cfg['ok_titre'] : $cfg['non_titre'],
            'autorise' => $autorise,
            'image' => $autorise ? $cfg['ok_img'] : $cfg['non_img'],
        ];
    }

    return $liste;
}

/**
 * Affiche les 5 préférences sous forme de toggles interactifs utilisant les panneaux SVG
 * (basculés en CSS pur via :checked sur profil.php et preferences.php).
 */
function bb_afficher_toggles_preferences(array $row): void {
    $configs = bb_config_preferences();
    ?>
    <div class="d-flex flex-wrap justify-content-center justify-content-md-start gap-3">
        <?php foreach (PREFERENCES as $cle => $libelle_defaut): ?>
            <?php
            if (!isset($configs[$cle])) {
                continue;
            }
            $cfg = $configs[$cle];
            $est_coche = !empty($row[$cle]);
            // Quand l'input est coché (1), `pref_non_fumeur` affiche le panneau barré ; les 4 autres affichent le panneau bleu
            $checked_img = $cfg['inverser'] ? $cfg['non_img'] : $cfg['ok_img'];
            $unchecked_img = $cfg['inverser'] ? $cfg['ok_img'] : $cfg['non_img'];
            $checked_titre = $cfg['inverser'] ? $cfg['non_titre'] : $cfg['ok_titre'];
            $unchecked_titre = $cfg['inverser'] ? $cfg['ok_titre'] : $cfg['non_titre'];
            $checked_libelle = $cle === 'pref_non_fumeur' ? 'Non-fumeur' : $libelle_defaut;
            $unchecked_libelle = $cle === 'pref_non_fumeur' ? 'Fumeur' : $libelle_defaut;
            $checked_lbl_class = $cfg['inverser'] ? 'text-white-50' : 'text-white';
            $unchecked_lbl_class = $cfg['inverser'] ? 'text-white' : 'text-white-50';
            ?>
            <div class="bb-pref-toggle<?= $cfg['inverser'] ? ' bb-pref-toggle-inverted' : '' ?>">
                <input class="bb-pref-toggle-input"
                       type="checkbox"
                       id="<?= e($cle) ?>"
                       name="<?= e($cle) ?>"
                       value="1"<?= checked($est_coche) ?>>
                <label class="bb-pref-toggle-label d-flex flex-column align-items-center text-center gap-1 p-2 rounded-3"
                       for="<?= e($cle) ?>">
                    <img class="bb-pref-img-checked" src="<?= e($checked_img) ?>" alt="<?= e($checked_titre) ?>" title="<?= e($checked_titre) ?>" width="48" height="48">
                    <img class="bb-pref-img-unchecked" src="<?= e($unchecked_img) ?>" alt="<?= e($unchecked_titre) ?>" title="<?= e($unchecked_titre) ?>" width="48" height="48">
                    <span class="bb-pref-lbl-checked small <?= $checked_lbl_class ?> lh-sm"><?= e($checked_libelle) ?></span>
                    <span class="bb-pref-lbl-unchecked small <?= $unchecked_lbl_class ?> lh-sm"><?= e($unchecked_libelle) ?></span>
                </label>
            </div>
        <?php endforeach; ?>
    </div>
    <?php
}

/**
 * Génère une expression SQL Haversine (en km) avec des marqueurs PDO uniques.
 */
function bb_sql_haversine(string $colLat, string $colLon, string $prefix, float $lat, float $lon, array &$params): string {
    $params[':' . $prefix . 'lat1'] = $lat;
    $params[':' . $prefix . 'lat2'] = $lat;
    $params[':' . $prefix . 'lon1'] = $lon;
    return "(6371 * 2 * ASIN(SQRT(LEAST(1,
        POW(SIN(RADIANS($colLat - :{$prefix}lat1) / 2), 2) +
        COS(RADIANS(:{$prefix}lat2)) * COS(RADIANS($colLat)) *
        POW(SIN(RADIANS($colLon - :{$prefix}lon1) / 2), 2)
    ))))";
}

/**
 * Indique si une annonce est expirée par rapport à la date du jour.
 */
function bb_est_annonce_passee(array $r): bool {
    $aujourdhui = date('Y-m-d');
    if (!empty($r['regulier'])) {
        return !empty($r['date_fin']) && $r['date_fin'] < $aujourdhui;
    }
    return !empty($r['date']) && $r['date'] < $aujourdhui;
}

/**
 * Affiche le bloc commun Départ / Arrivée + bouton d'inversion pour index.php et resultats.php.
 */
function bb_afficher_champs_itineraire(array $champs, bool $desktopSideBySide = true): void {
    $colClass = $desktopSideBySide ? 'col-12 col-lg-6' : 'col-12';
    $rowGap = $desktopSideBySide ? 'g-0 g-lg-3 align-items-center align-items-lg-end' : 'g-0 g-lg-3';
    $groupAlign = $desktopSideBySide ? 'align-items-center align-items-lg-end' : 'align-items-center';
    ?>
    <div class="bb-itinerary-group d-flex <?= $groupAlign ?> gap-2 px-3 py-1 px-lg-0 py-lg-0">
        <div class="row <?= $rowGap ?> flex-grow-1">
            <!-- Départ -->
            <div class="<?= $colClass ?>">
                <label for="depart_libelle" class="form-label bb-label d-none d-lg-block mb-1">Point de départ</label>
                <div class="bb-location-field bb-location-depart position-relative d-flex align-items-center px-lg-3 pb-1 pb-lg-0 mb-1 mb-lg-0">
                    <input type="hidden" name="depart_id" id="depart_id" value="<?= e($champs['depart_id'] ?? '') ?>">
                    <input type="hidden" name="depart_lat" id="depart_lat" value="<?= e($champs['depart_lat'] ?? '') ?>">
                    <input type="hidden" name="depart_lon" id="depart_lon" value="<?= e($champs['depart_lon'] ?? '') ?>">
                    <input type="text"
                           class="form-control border-0 shadow-none bg-transparent px-0 bb-location-input"
                           name="depart_libelle"
                           id="depart_libelle"
                           autocomplete="off"
                           role="combobox"
                           aria-autocomplete="list"
                           aria-expanded="false"
                           aria-controls="suggestions-depart"
                           placeholder="Point de départ"
                           aria-label="Point de départ"
                           value="<?= e($champs['depart_val'] ?? '') ?>">
                    <ul class="dropdown-menu w-100 bb-autocomplete-menu" id="suggestions-depart" role="listbox" aria-label="Suggestions de départ"></ul>
                </div>
            </div>

            <!-- Arrivée -->
            <div class="<?= $colClass ?>">
                <label for="arrivee_libelle" class="form-label bb-label d-none d-lg-block mb-1">Point d'arrivée</label>
                <div class="bb-location-field position-relative d-flex align-items-center px-lg-3">
                    <input type="hidden" name="arrivee_id" id="arrivee_id" value="<?= e($champs['arrivee_id'] ?? '') ?>">
                    <input type="hidden" name="arrivee_lat" id="arrivee_lat" value="<?= e($champs['arrivee_lat'] ?? '') ?>">
                    <input type="hidden" name="arrivee_lon" id="arrivee_lon" value="<?= e($champs['arrivee_lon'] ?? '') ?>">
                    <input type="text"
                           class="form-control border-0 shadow-none bg-transparent px-0 bb-location-input"
                           name="arrivee_libelle"
                           id="arrivee_libelle"
                           autocomplete="off"
                           role="combobox"
                           aria-autocomplete="list"
                           aria-expanded="false"
                           aria-controls="suggestions-arrivee"
                           placeholder="Point d'arrivée"
                           aria-label="Point d'arrivée"
                           value="<?= e($champs['arrivee_val'] ?? '') ?>">
                    <ul class="dropdown-menu w-100 bb-autocomplete-menu" id="suggestions-arrivee" role="listbox" aria-label="Suggestions d'arrivée"></ul>
                </div>
            </div>
        </div>

        <button type="button"
                class="btn rounded-circle border-0 p-0 d-inline-flex align-items-center justify-content-center flex-shrink-0 bb-invert-btn bb-invert-btn-desktop"
                id="btn-inverser"
                aria-label="Inverser départ et arrivée"
                title="Inverser départ et arrivée">
            <img src="assets/icons/arrow-down-up.svg" alt="" width="20" height="20" aria-hidden="true">
        </button>
    </div>
    <?php
}

/**
 * Affiche une carte de trajet cliquable (utilisée sur index.php, resultats.php et contact.php).
 *
 * @param array $r Ligne SQL de l'annonce (jointe avec lieux l1/l2 et éventuellement utilisateurs)
 * @param array $options Clés possibles :
 *   - 'conducteur' (array) : profil conducteur si absent de $r (cas de contact.php)
 *   - 'afficher_dist_depart' (bool) : affiche le badge de proximité sous le départ
 *   - 'afficher_dist_arrivee' (bool) : affiche le badge de proximité sous l'arrivée
 *   - 'signaler_passe' (bool) : affiche un badge « Passé » si la date est dépassée
 */
function bb_afficher_carte_trajet(array $r, array $options = []): void {
    $conducteur = $options['conducteur'] ?? $r;
    $afficher_dist_depart = !empty($options['afficher_dist_depart']);
    $afficher_dist_arrivee = !empty($options['afficher_dist_arrivee']);
    $est_passe = !empty($options['signaler_passe']) && bb_est_annonce_passee($r);
    $dist_dep = (float)($r['dist_depart'] ?? 0);
    $dist_arr = (float)($r['dist_arrivee'] ?? 0);
    $horaires = bb_calculer_horaires_trajet($r);
    $avatarSrc = avatar_url($conducteur['avatar'] ?? null);
    ?>
    <a href="annonce.php?id=<?= (int)$r['id'] ?>" class="card bb-card bb-card-interactive overflow-hidden p-0 text-decoration-none<?= $est_passe ? ' opacity-75' : '' ?>">
        <!-- Bandeau supérieur : indique immédiatement Aller simple ou Aller-retour avec ses horaires -->
        <div class="d-flex align-items-center justify-content-between gap-2">
            <?php if ($r['aller_retour']): ?>
                <span class="bb-card-ribbon bb-ribbon-ar">
                    Aller-retour &middot; Retour <?= e(substr((string)$r['heure_retour'], 0, 5)) ?><?php if (!empty($r['heure_retour_arrivee'])): ?> &middot; Arrivée <?= e(substr((string)$r['heure_retour_arrivee'], 0, 5)) ?><?php endif; ?>
                </span>
            <?php else: ?>
                <span class="bb-card-ribbon bb-ribbon-simple">Aller simple</span>
            <?php endif; ?>
            <?php if ($est_passe): ?>
                <span class="badge rounded-pill text-bg-secondary me-2">Passé</span>
            <?php endif; ?>
        </div>

        <!-- Corps flex de la carte : avatar desktop à gauche, grille responsive au centre, chevron à droite -->
        <div class="d-flex align-items-center gap-2 gap-lg-3 px-2 px-lg-3 pt-1 pb-2">
            <!-- Avatar grand format affiché uniquement sur desktop (sur mobile, une version compacte est en bas) -->
            <img src="<?= e($avatarSrc) ?>"
                 alt="<?= e($conducteur['prenom']) ?>"
                 width="44"
                 height="44"
                 class="rounded-circle object-fit-cover border flex-shrink-0 d-none d-lg-block">

            <!--
                Grille Bootstrap multi-ordres :
                - Mobile (< lg) : order-1 (fréquence/jours en haut sur 1 ligne), order-2 (itinéraire), order-3 (conducteur en bas sur 1 ligne)
                - Desktop (lg+) : réordonné en 3 colonnes horizontales : Conducteur (2/12) | Itinéraire (7/12) | Fréquence (3/12)
                `overflow-hidden` empêche la grille flex/grid interne de déborder hors de la carte sur les libellés longs.
            -->
            <div class="row align-items-center g-1 g-lg-2 flex-grow-1 overflow-hidden">
                <!-- Colonne Fréquence : en haut sur mobile (flex-row), à droite empilée sur desktop (flex-lg-column) -->
                <div class="col-12 col-lg-3 order-1 order-lg-3 d-flex flex-row flex-lg-column align-items-center align-items-lg-end gap-1 overflow-hidden">
                    <?php if ($r['regulier']): ?>
                        <span class="badge rounded-pill text-bg-primary flex-shrink-0">Régulier</span>
                        <span class="badge rounded-pill bg-light text-dark border mw-100 text-truncate">
                            <?= e(str_replace(',', ', ', (string)$r['jours_semaine'])) ?>
                        </span>
                    <?php else: ?>
                        <span class="badge rounded-pill text-bg-secondary flex-shrink-0">Ponctuel</span>
                        <span class="badge rounded-pill bg-light text-dark border flex-shrink-0"><?= e(bb_formater_date_fr($r['date'])) ?></span>
                    <?php endif; ?>
                </div>

                <!--
                    Colonne Itinéraire :
                    Les attributs data-gps-route="1" ne sont posés que si l'utilisateur n'a pas saisi d'heure d'arrivée ;
                    js/accueil.js les repère pour remplacer l'estimation PHP par la durée routière exacte d'OSRM.
                -->
                <div class="col-12 col-lg-7 order-2 order-lg-2"<?= $horaires['a_heure_arrivee'] ? '' : ' data-gps-route="1" data-dep-lat="' . e($r['depart_lat']) . '" data-dep-lon="' . e($r['depart_lon']) . '" data-arr-lat="' . e($r['arrivee_lat']) . '" data-arr-lon="' . e($r['arrivee_lon']) . '" data-heure-depart="' . e($horaires['heure_dep']) . '"' ?>>
                    <!--
                        Sous-grille à 3 colonnes : deux `.col` égaux (départ à gauche, arrivée à droite)
                        encadrant un pivot `.col-auto` centré. L'usage de `overflow-hidden` sur les `.col`
                        permet à `.text-truncate` de couper proprement les adresses sans jamais décentrer la durée.
                    -->
                    <div class="row g-2 align-items-center">
                        <div class="col overflow-hidden">
                            <div class="fw-semibold text-dark"><?= e($horaires['heure_dep']) ?></div>
                            <div class="small text-truncate"><?= e($r['depart_libelle']) ?></div>
                            <?php if ($afficher_dist_depart): ?>
                                <div class="mt-1">
                                    <?php if ($dist_dep < 0.2): ?>
                                        <span class="badge rounded-pill text-bg-success">Exact</span>
                                    <?php else: ?>
                                        <span class="badge rounded-pill bg-warning-subtle text-dark border">&agrave; <?= e(bb_formater_distance_proche($dist_dep)) ?></span>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>
                        </div>

                        <div class="col-auto text-center px-1">
                            <div class="small text-muted text-nowrap lh-1">
                                &rarr; <span class="js-duree-trajet"><?= e($horaires['duree_texte']) ?></span> &rarr;
                            </div>
                            <?php if ((int)$r['places'] === 0): ?>
                                <span class="badge rounded-pill text-bg-danger mt-1">Complet</span>
                            <?php else: ?>
                                <span class="badge rounded-pill bg-light text-dark border mt-1">
                                    <?= (int)$r['places'] ?> pl.
                                </span>
                            <?php endif; ?>
                        </div>

                        <div class="col text-end overflow-hidden">
                            <div class="fw-semibold text-dark js-heure-arrivee"><?= e($horaires['heure_arr']) ?></div>
                            <div class="small text-truncate"><?= e($r['arrivee_libelle']) ?></div>
                            <?php if ($afficher_dist_arrivee): ?>
                                <div class="mt-1">
                                    <?php if ($dist_arr < 0.2): ?>
                                        <span class="badge rounded-pill text-bg-success">Exact</span>
                                    <?php else: ?>
                                        <span class="badge rounded-pill bg-warning-subtle text-dark border">&agrave; <?= e(bb_formater_distance_proche($dist_arr)) ?></span>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Colonne Conducteur : ligne compacte en bas sur mobile (avatar 24px + texte en 1 ligne), colonne gauche sur desktop -->
                <div class="col-12 col-lg-2 order-3 order-lg-1">
                    <div class="bb-card-driver-row d-flex align-items-center gap-2 pt-1 mt-1 d-lg-block pt-lg-0 mt-lg-0">
                        <img src="<?= e($avatarSrc) ?>"
                             alt=""
                             width="24"
                             height="24"
                             class="rounded-circle object-fit-cover border flex-shrink-0 d-lg-none"
                             aria-hidden="true">
                        <div class="d-flex flex-lg-column align-items-baseline align-items-lg-start gap-1 overflow-hidden">
                            <span class="fw-semibold text-dark text-truncate"><?= e($conducteur['prenom']) ?></span>
                            <span class="small text-muted text-truncate"><span class="d-lg-none" aria-hidden="true">&middot; </span><?= e($conducteur['formation']) ?> &middot; Année <?= (int)$conducteur['annee'] ?></span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Bouton visuel chevron (la carte entière est déjà le lien <a>, d'où aria-hidden="true") -->
            <span class="bb-circle-btn bb-card-chevron rounded-circle d-inline-flex align-items-center justify-content-center flex-shrink-0" aria-hidden="true">
                <img src="assets/icons/chevron-right.svg" alt="" width="15" height="15">
            </span>
        </div>
    </a>
    <?php
}
