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
        L.marker(pos).addTo(carte)
            .bindPopup(lieu.libelle)
            .bindTooltip(lieu.libelle, { permanent: true })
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

        fetch(url)
            .then(r => r.json())
            .then(data => {
                if (data.code !== 'Ok') {
                    throw new Error(data.code)
                }
                const chemin = data.routes[0].geometry.coordinates.map(c => [c[1], c[0]])
                L.polyline(chemin, { color: '#3478F6', weight: 4 }).addTo(carte)
            })
            .catch(() => {
                L.polyline(points, { color: '#4E495B', dashArray: '5, 10' }).addTo(carte)
            })
    }

    requestAnimationFrame(() => carte.invalidateSize())
    window.addEventListener('resize', () => carte.invalidateSize())
})
