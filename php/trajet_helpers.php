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
