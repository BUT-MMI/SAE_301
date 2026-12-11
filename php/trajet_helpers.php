<?php
/**
 * Fonctions partagées pour l'affichage des trajets (horaires, durée GPS estimée
 * et panneaux de préférences conducteur).
 */

function bb_estimer_distance_km($lat1, $lon1, $lat2, $lon2): float {
    $toRad = M_PI / 180;
    $dLat = ((float)$lat2 - (float)$lat1) * $toRad;
    $dLon = ((float)$lon2 - (float)$lon1) * $toRad;
    $a = sin($dLat / 2) ** 2 + cos((float)$lat1 * $toRad) * cos((float)$lat2 * $toRad) * sin($dLon / 2) ** 2;
    return 6371 * 2 * asin(min(1.0, sqrt($a))) * 1.25;
}

function bb_formater_distance_km(float $km): string {
    if ($km < 1.0) {
        return max(50, (int)round($km * 1000)) . ' m';
    }
    if ($km < 10.0) {
        return str_replace('.', ',', number_format($km, 1, '.', '')) . ' km';
    }
    return (int)round($km) . ' km';
}

function bb_formater_distance_proche(float $km): string {
    if ($km < 1.0) {
        return max(10, (int)round($km * 1000 / 10) * 10) . ' m';
    }
    return str_replace('.', ',', number_format($km, 1, '.', '')) . ' km';
}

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

function bb_estimer_duree_minutes($lat1, $lon1, $lat2, $lon2): int {
    $km = bb_estimer_distance_km($lat1, $lon1, $lat2, $lon2);
    $vitesse = $km < 8 ? 28.0 : ($km < 30 ? 60.0 : 80.0);
    return max(5, (int)round(($km / $vitesse) * 60));
}

function bb_formater_duree(int $minutes): string {
    $minutes = max(1, $minutes);
    if ($minutes < 60) {
        return $minutes . ' min';
    }
    $h = intdiv($minutes, 60);
    $m = $minutes % 60;
    return $h . 'h' . ($m > 0 ? str_pad((string)$m, 2, '0', STR_PAD_LEFT) : '');
}

function bb_ajouter_minutes_heure(string $heure_sql, int $minutes): string {
    $parts = explode(':', $heure_sql);
    $total = ((int)($parts[0] ?? 0)) * 60 + ((int)($parts[1] ?? 0)) + $minutes;
    $total = (($total % 1440) + 1440) % 1440;
    return sprintf('%02d:%02d', intdiv($total, 60), $total % 60);
}

/**
 * Calcule heure de départ, durée et heure d'arrivée pour une annonce.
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
 * Prépare l'affichage des panneaux SVG de préférences dans l'ordre de PREFERENCES.
 */
function bb_infos_preferences(array $row): array {
    $configs = [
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
 * Affiche une carte de trajet réutilisable (accueil, résultats, page contact).
 */
function bb_afficher_carte_trajet(array $r, array $options = []): void {
    $conducteur = $options['conducteur'] ?? $r;
    $afficher_dist_depart = !empty($options['afficher_dist_depart']);
    $afficher_dist_arrivee = !empty($options['afficher_dist_arrivee']);
    $dist_dep = (float)($r['dist_depart'] ?? 0);
    $dist_arr = (float)($r['dist_arrivee'] ?? 0);
    $horaires = bb_calculer_horaires_trajet($r);
    ?>
    <a href="annonce.php?id=<?= (int)$r['id'] ?>" class="card bb-card bb-card-interactive overflow-hidden p-0 text-decoration-none">
        <div>
            <?php if ($r['aller_retour']): ?>
                <span class="bb-card-ribbon bb-ribbon-ar">
                    Aller-retour &middot; Retour <?= e(substr((string)$r['heure_retour'], 0, 5)) ?><?php if (!empty($r['heure_retour_arrivee'])): ?> &middot; Arrivée <?= e(substr((string)$r['heure_retour_arrivee'], 0, 5)) ?><?php endif; ?>
                </span>
            <?php else: ?>
                <span class="bb-card-ribbon bb-ribbon-simple">Aller simple</span>
            <?php endif; ?>
        </div>

        <div class="d-flex align-items-center gap-2 gap-lg-3 px-2 px-lg-3 pt-1 pb-2">
            <img src="assets/img/<?= e($conducteur['avatar']) ?>"
                 alt="<?= e($conducteur['prenom']) ?>"
                 width="44"
                 height="44"
                 class="rounded-circle object-fit-cover border flex-shrink-0 d-none d-lg-block">

            <div class="row align-items-center g-1 g-lg-2 flex-grow-1 overflow-hidden">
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

                <div class="col-12 col-lg-7 order-2 order-lg-2"<?= $horaires['a_heure_arrivee'] ? '' : ' data-gps-route="1" data-dep-lat="' . e($r['depart_lat']) . '" data-dep-lon="' . e($r['depart_lon']) . '" data-arr-lat="' . e($r['arrivee_lat']) . '" data-arr-lon="' . e($r['arrivee_lon']) . '" data-heure-depart="' . e($horaires['heure_dep']) . '"' ?>>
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

                <div class="col-12 col-lg-2 order-3 order-lg-1">
                    <div class="bb-card-driver-row d-flex align-items-center gap-2 pt-1 mt-1 d-lg-block pt-lg-0 mt-lg-0">
                        <img src="assets/img/<?= e($conducteur['avatar']) ?>"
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

            <span class="bb-circle-btn bb-card-chevron rounded-circle d-inline-flex align-items-center justify-content-center flex-shrink-0" aria-hidden="true">
                <img src="assets/icons/chevron-right.svg" alt="" width="15" height="15">
            </span>
        </div>
    </a>
    <?php
}
