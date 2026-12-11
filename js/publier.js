document.addEventListener('DOMContentLoaded', () => {
    const sectionRegulier = document.getElementById('section-regulier');
    const sectionRetour = document.getElementById('section-retour');
    const dateFin = document.getElementById('date_fin');
    const heureRetour = document.getElementById('heure_retour');

    function majRegulier() {
        const v = document.querySelector('input[name="type_trajet"]:checked');
        const estRegulier = Boolean(v && v.value === 'regulier');
        if (sectionRegulier) {
            sectionRegulier.style.display = estRegulier ? '' : 'none';
        }
        if (dateFin) {
            dateFin.required = estRegulier;
        }
    }

    function majRetour() {
        const v = document.querySelector('input[name="aller_retour"]:checked');
        const estAllerRetour = Boolean(v && v.value === 'oui');
        if (sectionRetour) {
            sectionRetour.style.display = estAllerRetour ? '' : 'none';
        }
        if (heureRetour) {
            heureRetour.required = estAllerRetour;
        }
    }

    document.querySelectorAll('input[name="type_trajet"]').forEach((r) => r.addEventListener('change', majRegulier));
    document.querySelectorAll('input[name="aller_retour"]').forEach((r) => r.addEventListener('change', majRetour));
    majRegulier();
    majRetour();
});
