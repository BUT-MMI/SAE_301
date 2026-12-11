/**
 * Comportements interactifs des pages de recherche (index.php, resultats.php)
 * et des champs de lieux réutilisés sur publier.php et contact.php :
 * - Autocomplétion hybride (« Ma position », 4 POI principaux, lieux BDD, API Adresse IGN)
 * - Navigation clavier (Flèches, Entrée, Échap) et attributs ARIA combobox/listbox
 * - Géolocalisation navigateur avec repli par IP (geojs.io) + géocodage inverse IGN
 * - Inversion départ/arrivée sur mobile et raccourcis « Exemples de trajet »
 * - Actualisation groupée des durées et heures d'arrivée via OSRM
 */
document.addEventListener('DOMContentLoaded', function () {
    // --- 1. Références DOM du formulaire de recherche ---
    const formRecherche = document.getElementById('form-recherche');
    const departLibelle = document.getElementById('depart_libelle');
    const departId = document.getElementById('depart_id');
    const departLat = document.getElementById('depart_lat');
    const departLon = document.getElementById('depart_lon');
    const arriveeLibelle = document.getElementById('arrivee_libelle');
    const arriveeId = document.getElementById('arrivee_id');
    const arriveeLat = document.getElementById('arrivee_lat');
    const arriveeLon = document.getElementById('arrivee_lon');
    const btnInverser = document.getElementById('btn-inverser');
    const dateInput = document.getElementById('date');
    const suggestionsDepart = document.getElementById('suggestions-depart');
    const suggestionsArrivee = document.getElementById('suggestions-arrivee');

    // Chargement des lieux enregistrés en BDD passés via l'attribut data-lieux du <form>.
    // On cible `form[data-lieux]` (et non uniquement `#form-recherche`) pour partager ce script avec publier.php.
    let lieuxBdd = [];
    const formAvecLieux = document.querySelector('form[data-lieux]');
    if (formAvecLieux && formAvecLieux.dataset.lieux) {
        try {
            lieuxBdd = JSON.parse(formAvecLieux.dataset.lieux);
        } catch (e) {
            lieuxBdd = [];
        }
    }
    // Sur publier.php, `data-nouveau-lieu="nouveau"` indique au serveur de créer un lieu inconnu en BDD
    const valeurNouveauLieu = formAvecLieux ? (formAvecLieux.dataset.nouveauLieu || '') : '';

    // --- 2. Fonctions utilitaires ---

    /** Met brièvement en surbrillance un champ mis à jour automatiquement (clic POI, géoloc...). */
    function flashField(el) {
        if (!el) return;
        const container = el.closest('.bb-location-field') || el;
        container.classList.add('bb-field-flash');
        window.setTimeout(function () {
            container.classList.remove('bb-field-flash');
        }, 700);
    }

    /** Supprime les accents (décomposition Unicode NFD) et la casse pour comparer sans sensibilité. */
    function normaliser(str) {
        return (str || '').normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase().trim();
    }

    function trouverLieuParId(id) {
        const idNum = parseInt(id, 10);
        if (!Number.isFinite(idNum)) return null;
        return lieuxBdd.find(function (l) {
            return parseInt(l.id, 10) === idNum;
        }) || null;
    }

    /** Retourne les 4 points d'intérêt principaux d'Arles affichés dès le focus sur un champ vide. */
    function principauxPois() {
        const ids = [1, 2, 4, 3]; // IUT, Gare, Resto U, Centre-ville
        const resultat = [];
        ids.forEach(function (id) {
            const lieu = trouverLieuParId(id);
            if (lieu) {
                resultat.push({
                    label: lieu.libelle,
                    context: lieu.id === 4 ? 'Crous · Point principal' : 'Point principal',
                    id: lieu.id,
                    lat: lieu.latitude,
                    lon: lieu.longitude,
                    source: 'poi',
                });
            }
        });
        return resultat;
    }

    /** Remplit le champ texte visible et les 3 champs cachés (id, lat, lon) d'une extrémité. */
    function appliquerChamp(cible, libelle, id, lat, lon) {
        if (cible === 'depart' && departLibelle && departId) {
            departLibelle.value = libelle;
            departId.value = id || valeurNouveauLieu;
            if (departLat) departLat.value = lat;
            if (departLon) departLon.value = lon;
            flashField(departLibelle);
        } else if (cible === 'arrivee' && arriveeLibelle && arriveeId) {
            arriveeLibelle.value = libelle;
            arriveeId.value = id || valeurNouveauLieu;
            if (arriveeLat) arriveeLat.value = lat;
            if (arriveeLon) arriveeLon.value = lon;
            flashField(arriveeLibelle);
        }
    }

    // --- 3. Géolocalisation « Ma position » et géocodage inverse ---

    /**
     * Convertit des coordonnées GPS réelles en adresse lisible via le géocodage inverse IGN
     * pour que le libellé affiché corresponde exactement aux coordonnées envoyées au serveur.
     */
    function appliquerPositionUtilisateur(cible, userLat, userLon, libelleFallback, onDone) {
        const fallback = libelleFallback && libelleFallback.trim() !== ''
            ? libelleFallback.trim()
            : 'Ma position (' + userLat.toFixed(4) + ', ' + userLon.toFixed(4) + ')';

        const reverseUrl = 'https://data.geopf.fr/geocodage/reverse?lon=' +
            encodeURIComponent(userLon) + '&lat=' + encodeURIComponent(userLat) + '&limit=1';

        fetch(reverseUrl)
            .then(function (r) {
                if (!r.ok) throw new Error('HTTP ' + r.status);
                return r.json();
            })
            .then(function (data) {
                const label = data && Array.isArray(data.features) && data.features[0] &&
                    data.features[0].properties && data.features[0].properties.label
                    ? data.features[0].properties.label
                    : fallback;
                // On laisse `id` vide pour que le tri par proximité utilise directement (userLat, userLon)
                appliquerChamp(cible, label, '', userLat.toFixed(6), userLon.toFixed(6));
            })
            .catch(function () {
                appliquerChamp(cible, fallback, '', userLat.toFixed(6), userLon.toFixed(6));
            })
            .finally(function () {
                if (typeof onDone === 'function') onDone();
            });
    }

    /**
     * Tente d'abord navigator.geolocation ; si le navigateur ne fournit pas de capteur GPS
     * ou timeout (courant sur PC fixe sans HTTPS/Wi-Fi), bascule automatiquement sur une estimation IP.
     */
    function localiserPosition(cible, inputEl, menuEl) {
        if (!inputEl) return;

        if (menuEl) menuEl.classList.remove('show');
        inputEl.setAttribute('aria-expanded', 'false');
        const placeholderInitial = inputEl.placeholder;
        inputEl.placeholder = 'Localisation en cours...';

        function terminer() {
            inputEl.placeholder = placeholderInitial;
        }

        function localiserParIp() {
            fetch('https://get.geojs.io/v1/ip/geo.json')
                .then(function (r) {
                    if (!r.ok) throw new Error('HTTP ' + r.status);
                    return r.json();
                })
                .then(function (data) {
                    const lat = parseFloat(data.latitude);
                    const lon = parseFloat(data.longitude);
                    if (Number.isFinite(lat) && Number.isFinite(lon)) {
                        const fallback = [data.city, data.region].filter(Boolean).join(', ');
                        appliquerPositionUtilisateur(cible, lat, lon, fallback, terminer);
                    } else {
                        terminer();
                        window.alert('Impossible de déterminer votre position.');
                    }
                })
                .catch(function () {
                    terminer();
                    window.alert("Impossible d'obtenir votre position. Vérifiez l'autorisation de géolocalisation.");
                });
        }

        if (!navigator.geolocation) {
            localiserParIp();
            return;
        }

        navigator.geolocation.getCurrentPosition(
            function (pos) {
                appliquerPositionUtilisateur(cible, pos.coords.latitude, pos.coords.longitude, '', terminer);
            },
            function (err) {
                // Code 1 = refus explicite de l'utilisateur : on ne contourne pas son choix par IP
                if (err && err.code === 1) {
                    terminer();
                    window.alert('Géolocalisation refusée dans le navigateur.');
                } else {
                    localiserParIp();
                }
            },
            { enableHighAccuracy: false, timeout: 5000, maximumAge: 60000 }
        );
    }

    // --- 4. Bouton d'inversion mobile et cartes « Exemples de trajet » ---

    // Échange toutes les valeurs (texte, id, lat, lon) entre Départ et Arrivée sur mobile
    if (btnInverser && departLibelle && arriveeLibelle && departId && arriveeId) {
        btnInverser.addEventListener('click', function () {
            const tmpLibelle = departLibelle.value;
            const tmpId = departId.value;
            const tmpLat = departLat ? departLat.value : '';
            const tmpLon = departLon ? departLon.value : '';

            departLibelle.value = arriveeLibelle.value;
            departId.value = arriveeId.value;
            if (departLat && arriveeLat) departLat.value = arriveeLat.value;
            if (departLon && arriveeLon) departLon.value = arriveeLon.value;

            arriveeLibelle.value = tmpLibelle;
            arriveeId.value = tmpId;
            if (arriveeLat) arriveeLat.value = tmpLat;
            if (arriveeLon) arriveeLon.value = tmpLon;

            btnInverser.classList.toggle('is-rotated');
        });
    }

    // Clic sur une carte « Exemples de trajet » : préremplit l'arrivée et focalise le départ si vide
    document.querySelectorAll('.bb-example-card').forEach(function (card) {
        card.addEventListener('click', function () {
            const idVal = card.dataset.examplePoiId || '';
            const libelleVal = card.dataset.examplePoiLibelle || '';
            const lieu = trouverLieuParId(idVal);
            const latVal = lieu ? String(lieu.latitude) : '';
            const lonVal = lieu ? String(lieu.longitude) : '';

            appliquerChamp('arrivee', libelleVal, idVal, latVal, lonVal);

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

    // --- 5. Autocomplétion des champs Départ / Arrivée ---

    const champsAutocomplete = [
        { input: departLibelle, menu: suggestionsDepart },
        { input: arriveeLibelle, menu: suggestionsArrivee },
    ].filter(function (c) { return c.input && c.menu; });

    function fermerMenus() {
        champsAutocomplete.forEach(function (c) {
            c.menu.classList.remove('show');
            c.input.setAttribute('aria-expanded', 'false');
        });
    }

    /**
     * Configure un champ avec menu déroulant Bootstrap (.dropdown-menu) :
     * - Au focus sur champ vide : « Ma position » + 4 POI principaux
     * - À la frappe : filtrage instantané des lieux BDD + requête IGN après 250 ms de pause
     * - Navigation clavier complète via activeIndex (Flèches, Entrée, Échap)
     */
    function configurerAutocompletion(cible, inputEl, idEl, latEl, lonEl, menuEl, autreMenuEl, autreInputEl) {
        if (!inputEl || !menuEl) return;

        let timer = null;
        let controller = null; // Permet d'annuler la requête IGN précédente si l'utilisateur continue de taper
        let activeIndex = -1;

        function getOptionButtons() {
            return Array.from(menuEl.querySelectorAll('.dropdown-item'));
        }

        function setActiveOption(index) {
            const btns = getOptionButtons();
            btns.forEach(function (b) {
                b.classList.remove('active');
                b.setAttribute('aria-selected', 'false');
            });
            if (index >= 0 && index < btns.length) {
                activeIndex = index;
                btns[index].classList.add('active');
                btns[index].setAttribute('aria-selected', 'true');
                btns[index].scrollIntoView({ block: 'nearest' });
            } else {
                activeIndex = -1;
            }
        }

        function fermerMenuCourant() {
            menuEl.classList.remove('show');
            inputEl.setAttribute('aria-expanded', 'false');
            activeIndex = -1;
        }

        /** Construit les éléments DOM de la liste déroulante (avec textContent pour éviter tout XSS). */
        function afficherSuggestions(items, inclureMaPosition) {
            menuEl.innerHTML = '';
            activeIndex = -1;
            if (!inclureMaPosition && items.length === 0) {
                fermerMenuCourant();
                return;
            }

            if (inclureMaPosition) {
                const liPos = document.createElement('li');
                liPos.setAttribute('role', 'presentation');
                const btnPos = document.createElement('button');
                btnPos.type = 'button';
                btnPos.className = 'dropdown-item d-flex align-items-center gap-2 fw-semibold';
                btnPos.setAttribute('role', 'option');
                btnPos.setAttribute('aria-selected', 'false');

                const icone = document.createElement('img');
                icone.src = 'assets/icons/geo-alt-fill.svg';
                icone.alt = '';
                icone.width = 14;
                icone.height = 14;
                btnPos.appendChild(icone);

                const txtPos = document.createElement('span');
                txtPos.textContent = 'Ma position';
                btnPos.appendChild(txtPos);

                btnPos.addEventListener('click', function () {
                    localiserPosition(cible, inputEl, menuEl);
                });

                liPos.appendChild(btnPos);
                menuEl.appendChild(liPos);

                if (items.length > 0) {
                    const liSep = document.createElement('li');
                    liSep.setAttribute('role', 'presentation');
                    const hr = document.createElement('hr');
                    hr.className = 'dropdown-divider my-1';
                    liSep.appendChild(hr);
                    menuEl.appendChild(liSep);
                }
            }

            items.forEach(function (item) {
                const li = document.createElement('li');
                li.setAttribute('role', 'presentation');
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'dropdown-item d-flex justify-content-between align-items-start gap-2';
                btn.setAttribute('role', 'option');
                btn.setAttribute('aria-selected', 'false');

                const textWrap = document.createElement('span');
                const title = document.createElement('span');
                title.className = 'd-block';
                title.textContent = item.label;
                textWrap.appendChild(title);

                if (item.context) {
                    const sub = document.createElement('small');
                    sub.className = 'text-muted d-block';
                    sub.textContent = item.context;
                    textWrap.appendChild(sub);
                }

                btn.appendChild(textWrap);

                if (item.source === 'poi' || item.source === 'bdd') {
                    const badge = document.createElement('span');
                    badge.className = item.source === 'poi'
                        ? 'badge text-bg-primary flex-shrink-0'
                        : 'badge text-bg-secondary flex-shrink-0';
                    badge.textContent = item.source === 'poi' ? 'POI' : 'Lieu';
                    btn.appendChild(badge);
                }

                btn.addEventListener('click', function () {
                    appliquerChamp(
                        cible,
                        item.label,
                        item.id ? String(item.id) : '',
                        String(item.lat),
                        String(item.lon)
                    );
                    fermerMenuCourant();
                });

                li.appendChild(btn);
                menuEl.appendChild(li);
            });

            // Ferme l'éventuel menu ouvert sur l'autre champ avant d'afficher celui-ci
            if (autreMenuEl) {
                autreMenuEl.classList.remove('show');
                if (autreInputEl) autreInputEl.setAttribute('aria-expanded', 'false');
            }
            menuEl.classList.add('show');
            inputEl.setAttribute('aria-expanded', 'true');
        }

        function majSuggestions() {
            const q = inputEl.value.trim();
            const qNorm = normaliser(q);

            if (timer) window.clearTimeout(timer);
            if (controller) {
                controller.abort();
                controller = null;
            }

            if (qNorm === '') {
                afficherSuggestions(principauxPois(), true);
                return;
            }

            const matchesBdd = lieuxBdd
                .filter(function (lieu) {
                    return normaliser(lieu.libelle).indexOf(qNorm) !== -1;
                })
                .slice(0, 4)
                .map(function (lieu) {
                    return {
                        label: lieu.libelle,
                        context: 'Point enregistré',
                        id: lieu.id,
                        lat: lieu.latitude,
                        lon: lieu.longitude,
                        source: 'bdd',
                    };
                });

            // Affiche immédiatement les correspondances locales sans attendre l'API réseau
            afficherSuggestions(matchesBdd, true);

            if (q.length < 3) return;

            // Debounce 250 ms puis interrogation de l'API Adresse IGN centrée sur Arles (43.6766, 4.6278)
            timer = window.setTimeout(function () {
                controller = new AbortController();
                const url = 'https://data.geopf.fr/geocodage/search?q=' +
                    encodeURIComponent(q) + '&limit=5&lat=43.6766&lon=4.6278';

                fetch(url, { signal: controller.signal })
                    .then(function (r) {
                        if (!r.ok) throw new Error('HTTP ' + r.status);
                        return r.json();
                    })
                    .then(function (data) {
                        const features = Array.isArray(data.features) ? data.features : [];
                        // Dédoublonnage avec les lieux déjà affichés depuis la BDD
                        const vus = new Set(matchesBdd.map(function (m) { return normaliser(m.label); }));
                        const apiItems = [];

                        features.forEach(function (f) {
                            const props = f.properties || {};
                            const coords = f.geometry && Array.isArray(f.geometry.coordinates) ? f.geometry.coordinates : null;
                            if (!props.label || !coords || coords.length < 2) return;
                            if (vus.has(normaliser(props.label))) return;
                            vus.add(normaliser(props.label));
                            apiItems.push({
                                label: props.label,
                                context: props.context || '',
                                id: '',
                                lat: coords[1], // GeoJSON = [lon, lat]
                                lon: coords[0],
                                source: 'api',
                            });
                        });

                        afficherSuggestions(matchesBdd.concat(apiItems), true);
                    })
                    .catch(function () {
                        // Ignore les annulations AbortController et erreurs réseau transitoires
                    });
            }, 250);
        }

        inputEl.addEventListener('focus', function () {
            majSuggestions();
        });

        inputEl.addEventListener('input', function () {
            // Toute saisie manuelle invalide d'anciennes coordonnées sélectionnées précédemment
            if (idEl) idEl.value = '';
            if (latEl) latEl.value = '';
            if (lonEl) lonEl.value = '';
            majSuggestions();
        });

        inputEl.addEventListener('keydown', function (e) {
            const estOuvert = menuEl.classList.contains('show');
            if (e.key === 'ArrowDown') {
                e.preventDefault();
                if (!estOuvert) {
                    majSuggestions();
                    return;
                }
                const btns = getOptionButtons();
                if (btns.length > 0) {
                    setActiveOption((activeIndex + 1) % btns.length);
                }
            } else if (e.key === 'ArrowUp') {
                if (!estOuvert) return;
                e.preventDefault();
                const btns = getOptionButtons();
                if (btns.length > 0) {
                    setActiveOption(activeIndex <= 0 ? btns.length - 1 : activeIndex - 1);
                }
            } else if (e.key === 'Enter') {
                const btns = getOptionButtons();
                if (estOuvert && activeIndex >= 0 && btns[activeIndex]) {
                    // Empêche la soumission du formulaire si l'utilisateur valide une suggestion au clavier
                    e.preventDefault();
                    btns[activeIndex].click();
                }
            } else if (e.key === 'Escape') {
                fermerMenuCourant();
            }
        });
    }

    configurerAutocompletion('depart', departLibelle, departId, departLat, departLon, suggestionsDepart, suggestionsArrivee, arriveeLibelle);
    configurerAutocompletion('arrivee', arriveeLibelle, arriveeId, arriveeLat, arriveeLon, suggestionsArrivee, suggestionsDepart, departLibelle);

    // Fermeture au clic en dehors d'un champ d'adresse ou sur Échap
    document.addEventListener('click', function (e) {
        if (!e.target.closest('.bb-location-field')) {
            fermerMenus();
        }
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            fermerMenus();
        }
    });

    // --- 6. Calcul asynchrone des durées et heures d'arrivée par GPS (OSRM) ---
    // Ne cible que les cartes marquées data-gps-route="1" (heure d'arrivée non saisie par le conducteur)
    const trajetsGps = document.querySelectorAll('[data-gps-route="1"]');
    if (trajetsGps.length > 0) {
        function formaterDureeJs(minutes) {
            const m = Math.max(1, Math.round(minutes));
            if (m < 60) return m + ' min';
            const h = Math.floor(m / 60);
            const reste = m % 60;
            return h + 'h' + (reste > 0 ? String(reste).padStart(2, '0') : '');
        }

        function ajouterMinutesJs(heureStr, minutes) {
            const parts = (heureStr || '00:00').split(':');
            const h = parseInt(parts[0], 10) || 0;
            const m = parseInt(parts[1], 10) || 0;
            const total = (((h * 60 + m + Math.round(minutes)) % 1440) + 1440) % 1440;
            return String(Math.floor(total / 60)).padStart(2, '0') + ':' + String(total % 60).padStart(2, '0');
        }

        // Regroupe les cartes partageant le même couple (départ;arrivée) pour ne faire qu'un appel OSRM par paire unique
        const groupes = new Map();
        trajetsGps.forEach(function (el) {
            const dLat = parseFloat(el.dataset.depLat);
            const dLon = parseFloat(el.dataset.depLon);
            const aLat = parseFloat(el.dataset.arrLat);
            const aLon = parseFloat(el.dataset.arrLon);
            if (![dLat, dLon, aLat, aLon].every(Number.isFinite)) return;
            const cle = dLon + ',' + dLat + ';' + aLon + ',' + aLat;
            if (!groupes.has(cle)) groupes.set(cle, []);
            groupes.get(cle).push(el);
        });

        groupes.forEach(function (elements, cle) {
            fetch('https://router.project-osrm.org/route/v1/driving/' + cle + '?overview=false')
                .then(function (r) {
                    if (!r.ok) throw new Error('HTTP ' + r.status);
                    return r.json();
                })
                .then(function (data) {
                    if (data.code !== 'Ok' || !data.routes || !data.routes[0]) return;
                    const minutes = Math.max(1, Math.round(data.routes[0].duration / 60));
                    const texteDuree = formaterDureeJs(minutes);
                    elements.forEach(function (el) {
                        const dureeEl = el.querySelector('.js-duree-trajet');
                        const arrEl = el.querySelector('.js-heure-arrivee');
                        if (dureeEl) dureeEl.textContent = texteDuree;
                        if (arrEl && el.dataset.heureDepart) {
                            arrEl.textContent = ajouterMinutesJs(el.dataset.heureDepart, minutes);
                        }
                    });
                })
                .catch(function () {
                    // Conserve silencieusement l'estimation Haversine initiale calculée en PHP
                });
        });
    }
});
