/**
 * Gestion des cartes Leaflet (lazy-loading + anti-XSS) et de la modale de suppression sur mes-annonces.php.
 */
document.addEventListener('DOMContentLoaded', () => {
    const utils = window.BBTrajet;

    // 1. Modale de confirmation de suppression
    const modalSuppression = document.getElementById('modalSupprimerAnnonce');
    if (modalSuppression) {
        modalSuppression.addEventListener('show.bs.modal', (event) => {
            const btn = event.relatedTarget;
            const idInput = document.getElementById('supprimer-annonce-id');
            const labelEl = document.getElementById('supprimer-annonce-trajet');
            if (btn && idInput) {
                idInput.value = btn.dataset.annonceId || '';
            }
            if (btn && labelEl) {
                labelEl.textContent = btn.dataset.annonceLabel || '';
            }
        });
    }

    // 2. Cartes Leaflet avec chargement différé (IntersectionObserver) et cache OSRM
    const initialiserCarteAnnonce = (element) => {
        if (element.dataset.mapInit === '1' || typeof L === 'undefined') {
            return;
        }
        element.dataset.mapInit = '1';

        let lieux = [];
        try {
            lieux = JSON.parse(element.dataset.lieux || '[]');
        } catch (e) {
            return;
        }

        const carte = L.map(element, { scrollWheelZoom: false, zoomControl: false });
        L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '&copy; OpenStreetMap',
        }).addTo(carte);

        const points = lieux
            .map((lieu) => ({ lieu, point: [parseFloat(lieu.lat), parseFloat(lieu.lon)] }))
            .filter(({ point }) => point.every(Number.isFinite));

        const heureArrivee = element.dataset.heureArrivee;
        const card = element.closest('.card');
        const affichageArrivee = card ? card.querySelector('.bb-annonce-heure-arrivee') : null;
        const afficherEstimation = (minutes) => {
            if (!heureArrivee && affichageArrivee && utils) {
                affichageArrivee.textContent = `≈ ${utils.ajouterMinutes(element.dataset.heureDepart, minutes)}`;
            }
        };

        points.forEach(({ lieu, point }) => {
            const tooltipEl = document.createElement('span');
            tooltipEl.textContent = lieu.libelle || '';
            L.marker(point).addTo(carte).bindTooltip(tooltipEl);
        });

        if (points.length < 2) {
            carte.setView(points.length ? points[0].point : [43.6766, 4.6278], 13);
            return;
        }

        const [depart, arrivee] = points.map(({ point }) => point);
        if (utils) {
            afficherEstimation(utils.estimerDureeMinutes(depart[0], depart[1], arrivee[0], arrivee[1]));
        }

        if (depart[0] === arrivee[0] && depart[1] === arrivee[1]) {
            carte.setView(depart, 14);
            return;
        }

        carte.fitBounds([depart, arrivee], { padding: [12, 12] });

        if (!utils) {
            return;
        }

        utils.chargerRouteOsrm(depart[0], depart[1], arrivee[0], arrivee[1], true)
            .then((route) => {
                afficherEstimation(Math.max(1, Math.round(route.duration / 60)));
                if (Array.isArray(route.coordinates)) {
                    const chemin = route.coordinates.map(([lon, lat]) => [lat, lon]);
                    L.polyline(chemin, { color: '#3478F6', weight: 4 }).addTo(carte);
                }
            })
            .catch(() => {
                L.polyline([depart, arrivee], { color: '#4E495B', dashArray: '5, 10' }).addTo(carte);
            });
    };

    const cartes = document.querySelectorAll('.bb-annonce-map[data-lieux]');
    if ('IntersectionObserver' in window) {
        const observer = new IntersectionObserver((entries) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    observer.unobserve(entry.target);
                    initialiserCarteAnnonce(entry.target);
                }
            });
        }, { rootMargin: '150px' });

        cartes.forEach((el) => observer.observe(el));
    } else {
        cartes.forEach(initialiserCarteAnnonce);
    }
});
