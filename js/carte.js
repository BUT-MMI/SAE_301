// Fonction JavaScript pour afficher les lieux de départ et d'arrivée
// sur une carte interactive avec Leaflet et OpenStreetMap.
// On dessine un itinéraire entre les deux lieux si OSRM en propose un,
// ou un segment sinon.
document.addEventListener('DOMContentLoaded', () => {
    const div = document.getElementById('carte')
    if (!div || typeof L === 'undefined') {
        return
    }

    if (div.clientHeight < 100) {
        div.style.height = '300px'
    }

    let lieux = []
    try {
        lieux = JSON.parse(div.dataset.lieux || '[]')
    } catch (e) {
        return
    }

    // Carte, fond OpenStreetMap
    const carte = L.map(div)
    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '&copy; OpenStreetMap'
    }).addTo(carte)

    // Marqueurs avec libellé
    const points = []
    for (const lieu of lieux) {
        const lat = parseFloat(lieu.lat)
        const lon = parseFloat(lieu.lon)
        if (!Number.isFinite(lat) || !Number.isFinite(lon)) {
            continue
        }
        const pos = [lat, lon]
        const popupEl = document.createElement('span')
        popupEl.textContent = lieu.libelle || ''
        const tooltipEl = document.createElement('span')
        tooltipEl.textContent = lieu.libelle || ''
        L.marker(pos).addTo(carte)
            .bindPopup(popupEl)
            .bindTooltip(tooltipEl, { permanent: true })
        points.push(pos)
    }

    if (points.length === 0) {
        carte.setView([43.6766, 4.6278], 13)
    } else if (points.length === 1 || (points[0][0] === points[1][0] && points[0][1] === points[1][1])) {
        carte.setView(points[0], 14)
    } else {
        // Zoom adapté aux deux points
        carte.fitBounds(points, { padding: [40, 40] })

        // Itinéraire en voiture (OSRM), sinon segment droit
        const [depart, arrivee] = points
        const url = `https://router.project-osrm.org/route/v1/driving/` +
                    `${depart[1]},${depart[0]};${arrivee[1]},${arrivee[0]}` +
                    `?overview=full&geometries=geojson`

        const formaterDuree = (minutes) => {
            const m = Math.max(1, Math.round(minutes))
            if (m < 60) {
                return `${m} min`
            }
            const h = Math.floor(m / 60)
            const reste = m % 60
            return `${h}h${reste > 0 ? String(reste).padStart(2, '0') : ''}`
        }

        const formaterDistance = (metres) => {
            if (metres < 1000) {
                return `${Math.max(50, Math.round(metres / 10) * 10)} m`
            }
            if (metres < 10000) {
                return `${(metres / 1000).toFixed(1).replace('.', ',')} km`
            }
            return `${Math.round(metres / 1000)} km`
        }

        const ajouterMinutes = (heureStr, minutes) => {
            const parts = (heureStr || '00:00').split(':')
            const h = parseInt(parts[0], 10) || 0
            const m = parseInt(parts[1], 10) || 0
            const total = (((h * 60 + m + Math.round(minutes)) % 1440) + 1440) % 1440
            return `${String(Math.floor(total / 60)).padStart(2, '0')}:${String(total % 60).padStart(2, '0')}`
        }

        fetch(url)
            .then(r => r.json())
            .then(data => {
                if (data.code !== 'Ok' || !data.routes || !data.routes[0]) {
                    throw new Error(data.code || 'OSRM')
                }
                const route = data.routes[0]
                const chemin = route.geometry.coordinates.map(c => [c[1], c[0]])
                L.polyline(chemin, { color: '#3478F6', weight: 4 }).addTo(carte)

                if (Number.isFinite(route.distance)) {
                    const distanceTexte = formaterDistance(route.distance)
                    document.querySelectorAll('.js-distance-trajet').forEach(el => {
                        el.textContent = distanceTexte
                    })
                }

                if (div.dataset.gpsRoute === '1' && div.dataset.heureDepart && Number.isFinite(route.duration)) {
                    const minutes = Math.max(1, Math.round(route.duration / 60))
                    const dureeTexte = formaterDuree(minutes)
                    const heureArrivee = ajouterMinutes(div.dataset.heureDepart, minutes)
                    document.querySelectorAll('.js-duree-trajet').forEach(el => {
                        el.textContent = dureeTexte
                    })
                    document.querySelectorAll('.js-heure-arrivee').forEach(el => {
                        el.textContent = heureArrivee
                    })
                }
            })
            .catch(() => {
                L.polyline(points, { color: '#4E495B', dashArray: '5, 10' }).addTo(carte)
            })
    }

    requestAnimationFrame(() => carte.invalidateSize())
    window.addEventListener('resize', () => carte.invalidateSize())
})
