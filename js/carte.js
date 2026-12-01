// Fonction JavaScript pour afficher les lieux de départ et d'arrivée
// sur une carte interactive avec Leaflet et OpenStreenMap.
// On dessine un itineraire entre les deux lieux si OSRM en propose un,
// ou un segment sinon.
document.addEventListener('DOMContentLoaded', () => {
    const div = document.getElementById('carte')
    const lieux = JSON.parse(div.dataset.lieux)

    // Carte, fond OpenStreetMap
    const carte = L.map(div)
    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '&copy; OpenStreetMap'
    }).addTo(carte)

    // Marqueurs avec libellé
    let points = []
    for (let lieu of lieux) {
        const pos = [parseFloat(lieu.lat), parseFloat(lieu.lon)]
        L.marker(pos).addTo(carte)
            .bindPopup(lieu.libelle)
            .bindTooltip(lieu.libelle, { permanent: true })
        points.push(pos)
    }

    // Zoom adapté aux deux points
    carte.fitBounds(points, { padding: [50, 50] })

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
            L.polyline(chemin, { color: 'blue' }).addTo(carte)
        })
        .catch(() => {
            L.polyline(points, { color: 'gray', dashArray: '5, 10' }).addTo(carte)
        })
})