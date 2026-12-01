document.addEventListener('DOMContentLoaded', function () {
    const departLibelle = document.getElementById('depart_libelle');
    const departId = document.getElementById('depart_id');
    const arriveeLibelle = document.getElementById('arrivee_libelle');
    const arriveeId = document.getElementById('arrivee_id');
    const btnInverser = document.getElementById('btn-inverser');
    const dateInput = document.getElementById('date');
    const formRecherche = document.getElementById('form-recherche');

    function flashField(el) {
        if (!el) return;
        const container = el.closest('.bb-location-field') || el;
        container.classList.add('bb-field-flash');
        window.setTimeout(function () {
            container.classList.remove('bb-field-flash');
        }, 700);
    }

    // Sélection rapide d'un point d'intérêt depuis les menus dropdown
    document.querySelectorAll('[data-poi-target]').forEach(function (item) {
        item.addEventListener('click', function () {
            const target = item.dataset.poiTarget;
            const idVal = item.dataset.poiId || '';
            const libelleVal = item.dataset.poiLibelle || '';

            if (target === 'depart' && departLibelle && departId) {
                departLibelle.value = libelleVal;
                departId.value = idVal;
                flashField(departLibelle);
            } else if (target === 'arrivee' && arriveeLibelle && arriveeId) {
                arriveeLibelle.value = libelleVal;
                arriveeId.value = idVal;
                flashField(arriveeLibelle);
            }
        });
    });

    // Efface l'ID caché si l'utilisateur modifie manuellement le champ texte
    if (departLibelle && departId) {
        departLibelle.addEventListener('input', function () {
            departId.value = '';
        });
    }
    if (arriveeLibelle && arriveeId) {
        arriveeLibelle.addEventListener('input', function () {
            arriveeId.value = '';
        });
    }

    // Inversion Départ <-> Arrivée sur mobile
    if (btnInverser && departLibelle && arriveeLibelle && departId && arriveeId) {
        btnInverser.addEventListener('click', function () {
            const tmpLibelle = departLibelle.value;
            const tmpId = departId.value;

            departLibelle.value = arriveeLibelle.value;
            departId.value = arriveeId.value;

            arriveeLibelle.value = tmpLibelle;
            arriveeId.value = tmpId;

            btnInverser.classList.toggle('is-rotated');
        });
    }

    // Cartes "Exemples de trajet" : pré-remplit la destination et place le focus
    document.querySelectorAll('.bb-example-card').forEach(function (card) {
        card.addEventListener('click', function () {
            const idVal = card.dataset.examplePoiId || '';
            const libelleVal = card.dataset.examplePoiLibelle || '';

            if (arriveeLibelle && arriveeId) {
                arriveeLibelle.value = libelleVal;
                arriveeId.value = idVal;
                flashField(arriveeLibelle);
            }

            if (formRecherche) {
                formRecherche.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }

            if (departLibelle && departLibelle.value.trim() === '') {
                departLibelle.focus({ preventScroll: true });
            } else if (dateInput) {
                dateInput.focus({ preventScroll: true });
            }
        });
    });
});
