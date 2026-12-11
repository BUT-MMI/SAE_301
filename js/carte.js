/**
 * Affichage de la carte interactive (Leaflet + OpenStreetMap) sur annonce.php.
 *
 * Lit les points de départ/arrivée depuis l'attribut `data-lieux` de `#carte`,
 * trace l'itinéraire routier via l'API publique OSRM (ou un segment pointillé
 * en repli) et met à jour dynamiquement distance, durée et heure d'arrivée.
 */
document.addEventListener('DOMContentLoaded', () => {
    const div = document.getElementById('carte');
    if (!div || typeof L === 'undefined') {
        return;
    }

    // Garde-fou : Leaflet ne peut pas s'initialiser correctement dans un conteneur de hauteur nulle
    if (div.clientHeight < 100) {
        div.style.height = '300px';
    }

    let lieux = [];
    try {
        lieux = JSON.parse(div.dataset.lieux || '[]');
    } catch (e) {
        return;
    }

    // Initialisation de la carte avec fond OpenStreetMap
    const carte = L.map(div);
    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '&copy; OpenStreetMap',
    }).addTo(carte);

    // Création des marqueurs en passant des nœuds DOM (.textContent) à bindPopup/bindTooltip
    // plutôt qu'une chaîne brute afin d'éviter toute injection HTML/XSS dans les libellés de lieux.
    const points = [];
    for (const lieu of lieux) {
        const lat = parseFloat(lieu.lat);
        const lon = parseFloat(lieu.lon);
        if (!Number.isFinite(lat) || !Number.isFinite(lon)) {
            continue;
        }
        const pos = [lat, lon];
        const popupEl = document.createElement('span');
        popupEl.textContent = lieu.libelle || '';
        const tooltipEl = document.createElement('span');
        tooltipEl.textContent = lieu.libelle || '';
        L.marker(pos).addTo(carte)
            .bindPopup(popupEl)
            .bindTooltip(tooltipEl, { permanent: true });
        points.push(pos);
    }

    // Centrage de la carte selon le nombre de points valides
    if (points.length === 0) {
        carte.setView([43.6766, 4.6278], 13);
    } else if (points.length === 1 || (points[0][0] === points[1][0] && points[0][1] === points[1][1])) {
        carte.setView(points[0], 14);
    } else {
        carte.fitBounds(points, { padding: [40, 40] });

        const [depart, arrivee] = points;
        const utils = window.BBTrajet;
        if (utils) {
            utils.chargerRouteOsrm(depart[0], depart[1], arrivee[0], arrivee[1], true)
                .then((route) => {
                    if (Array.isArray(route.coordinates)) {
                        const chemin = route.coordinates.map((c) => [c[1], c[0]]);
                        L.polyline(chemin, { color: '#3478F6', weight: 4 }).addTo(carte);
                    }

                    if (Number.isFinite(route.distance)) {
                        const distanceTexte = utils.formaterDistance(route.distance);
                        document.querySelectorAll('.js-distance-trajet').forEach((el) => {
                            el.textContent = distanceTexte;
                        });
                    }

                    if (div.dataset.gpsRoute === '1' && div.dataset.heureDepart && Number.isFinite(route.duration)) {
                        const minutes = Math.max(1, Math.round(route.duration / 60));
                        const dureeTexte = utils.formaterDuree(minutes);
                        const heureArrivee = utils.ajouterMinutes(div.dataset.heureDepart, minutes);
                        document.querySelectorAll('.js-duree-trajet').forEach((el) => {
                            el.textContent = dureeTexte;
                        });
                        document.querySelectorAll('.js-heure-arrivee').forEach((el) => {
                            el.textContent = heureArrivee;
                        });
                    }
                })
                .catch(() => {
                    L.polyline(points, { color: '#4E495B', dashArray: '5, 10' }).addTo(carte);
                });
        }
    }

    // Recalcul de la taille après le rendu initial et au redimensionnement de la fenêtre
    requestAnimationFrame(() => carte.invalidateSize());
    window.addEventListener('resize', () => carte.invalidateSize());
});
