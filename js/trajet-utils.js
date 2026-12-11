/**
 * Utilitaires partagés pour les estimations et appels OSRM (accueil, résultats, fiche trajet, mes annonces).
 */
(function (global) {
    'use strict';

    const CACHE_PREFIX = 'bb_osrm_v1_';
    const promessesEnCours = new Map();

    function estimerDureeMinutes(depLat, depLon, arrLat, arrLon) {
        const radians = Math.PI / 180;
        const dLat = (arrLat - depLat) * radians;
        const dLon = (arrLon - depLon) * radians;
        const a = Math.sin(dLat / 2) ** 2
            + Math.cos(depLat * radians) * Math.cos(arrLat * radians) * Math.sin(dLon / 2) ** 2;
        const distanceKm = 6371 * 2 * Math.asin(Math.min(1, Math.sqrt(a))) * 1.25;
        const vitesse = distanceKm < 8 ? 28 : (distanceKm < 30 ? 60 : 80);
        return Math.max(5, Math.round((distanceKm / vitesse) * 60));
    }

    function formaterDuree(minutes) {
        const m = Math.max(1, Math.round(minutes));
        if (m < 60) {
            return m + ' min';
        }
        const h = Math.floor(m / 60);
        const reste = m % 60;
        return h + 'h' + (reste > 0 ? String(reste).padStart(2, '0') : '');
    }

    function formaterDistance(metres) {
        if (metres < 1000) {
            return Math.max(50, Math.round(metres / 10) * 10) + ' m';
        }
        if (metres < 10000) {
            return (metres / 1000).toFixed(1).replace('.', ',') + ' km';
        }
        return Math.round(metres / 1000) + ' km';
    }

    function ajouterMinutes(heureStr, minutes) {
        const parts = (heureStr || '00:00').split(':');
        const h = parseInt(parts[0], 10) || 0;
        const m = parseInt(parts[1], 10) || 0;
        const total = (((h * 60 + m + Math.round(minutes)) % 1440) + 1440) % 1440;
        return String(Math.floor(total / 60)).padStart(2, '0') + ':' + String(total % 60).padStart(2, '0');
    }

    function lireCache(cle) {
        try {
            const brut = global.sessionStorage.getItem(CACHE_PREFIX + cle);
            return brut ? JSON.parse(brut) : null;
        } catch (e) {
            return null;
        }
    }

    function ecrireCache(cle, valeur) {
        try {
            global.sessionStorage.setItem(CACHE_PREFIX + cle, JSON.stringify(valeur));
        } catch (e) {
            // Ignore si le stockage est plein ou indisponible
        }
    }

    function chargerRouteOsrm(depLat, depLon, arrLat, arrLon, withGeometry) {
        const cleCoords = `${depLon},${depLat};${arrLon},${arrLat}`;
        const cleCache = `${withGeometry ? 'geo_' : 'meta_'}${cleCoords}`;

        const enCache = lireCache(cleCache);
        if (enCache) {
            return Promise.resolve(enCache);
        }

        if (promessesEnCours.has(cleCache)) {
            return promessesEnCours.get(cleCache);
        }

        const params = withGeometry ? 'overview=full&geometries=geojson' : 'overview=false';
        const url = `https://router.project-osrm.org/route/v1/driving/${cleCoords}?${params}`;

        const promesse = fetch(url)
            .then(function (r) {
                if (!r.ok) {
                    throw new Error('HTTP ' + r.status);
                }
                return r.json();
            })
            .then(function (data) {
                if (data.code !== 'Ok' || !data.routes || !data.routes[0]) {
                    throw new Error(data.code || 'OSRM');
                }
                const route = data.routes[0];
                const resultat = {
                    duration: route.duration,
                    distance: route.distance,
                    coordinates: withGeometry && route.geometry && Array.isArray(route.geometry.coordinates)
                        ? route.geometry.coordinates
                        : null,
                };
                ecrireCache(cleCache, resultat);
                return resultat;
            })
            .finally(function () {
                promessesEnCours.delete(cleCache);
            });

        promessesEnCours.set(cleCache, promesse);
        return promesse;
    }

    global.BBTrajet = {
        estimerDureeMinutes,
        formaterDuree,
        formaterDistance,
        ajouterMinutes,
        chargerRouteOsrm,
    };
})(window);
