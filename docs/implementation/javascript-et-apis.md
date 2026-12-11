# JavaScript & APIs externes

<span class="node-badge">JS Natif (Vanilla ES6+)</span> <span class="node-badge">Bootstrap 5.3 Bundle</span> <span class="node-badge">Leaflet 1.9.4 · IGN · OSRM</span>

Cette page documente le fonctionnement réel des **scripts JavaScript** présents dans le dépôt (`js/accueil.js`, `js/carte.js`, `js/publier.js` et le script inline de `mes-annonces.php`), leur chargement via `php/pied.php` ainsi que les APIs externes utilisées.

---

## 1. Chargement dynamique via `php/pied.php`

`php/pied.php` inclut systématiquement Bootstrap 5 en local puis charge les scripts déclarés par la page dans le tableau PHP `$scripts` :

```php
<script src="bootstrap/js/bootstrap.bundle.min.js"></script>
<?php if (!empty($scripts) && is_array($scripts)): ?>
    <?php foreach ($scripts as $script): ?>
        <?php
        $src = $script;
        if (!preg_match('#^https?://#i', $script)) {
            $chemin = __DIR__ . '/../' . ltrim($script, '/');
            if (is_file($chemin)) {
                $src .= '?v=' . filemtime($chemin);
            }
        }
        ?>
        <script src="<?= e($src) ?>"></script>
    <?php endforeach; ?>
<?php endif; ?>
```

| Page PHP | Scripts chargés (`$scripts` ou balise `<script>`) | CSS additionnel (`$head_extra`) |
| :--- | :--- | :--- |
| `index.php` | `js/accueil.js` | — |
| `resultats.php` | `js/accueil.js` | — |
| `contact.php` | `js/accueil.js` | — |
| `annonce.php` | `https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.js`, `js/carte.js` | `leaflet.css` (`1.9.4`) |
| `mes-annonces.php` | `https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.js` + script inline | `leaflet.css` (`1.9.4`) |
| `publier.php` | `js/accueil.js`, `js/publier.js` | — |

---

## 2. `js/accueil.js` (`595` lignes — `index.php`, `resultats.php`, `contact.php`, `publier.php`)

Initialisé sur `DOMContentLoaded`, `js/accueil.js` pilote l'autocomplétion des lieux, la géolocalisation, les cartes d'exemples et l'affinage OSRM des durées de trajet.

### A. Données injectées par PHP (`data-lieux`)

Le formulaire `#form-recherche` ou `form[data-lieux]` (sur `publier.php`) porte l'attribut `data-lieux="<?= $lieux_json ?>"` contenant toutes les lignes de la table `lieux` (`id`, `libelle`, `latitude`, `longitude`). Sur `publier.php`, `data-nouveau-lieu="nouveau"` active la transmission des nouveaux lieux créés à la volée.

### B. Autocomplétion directe (`configurerAutocompletion()`)

Attachée aux couples (`#depart_libelle` / `#suggestions-depart`) et (`#arrivee_libelle` / `#suggestions-arrivee`), avec attributs ARIA (`role="combobox"`, `aria-expanded`, `role="listbox"`, `role="option"`, `aria-activedescendant`) et navigation clavier (`ArrowDown`, `ArrowUp`, `Enter`, `Escape`) :

1. **Au focus avec champ vide** : affiche `Ma position` suivi des **4 POI principaux** (`principauxPois()`, IDs `[1, 2, 4, 3]` : `IUT`, `Gare`, `Resto U` sous-titré `Crous · Point principal`, `Centre-ville`) avec un badge `POI` (`text-bg-primary`).
2. **À la saisie (`input`)** :
   - Réinitialise les champs cachés `*_id`, `*_lat`, `*_lon` pour éviter de garder d'anciennes coordonnées.
   - Normalise la chaîne (`normaliser()` : suppression des diacritiques + minuscules) et filtre instantanément `lieuxBdd` (max `4` résultats, badge `Lieu` en `text-bg-secondary`).
3. **Dès 3 caractères (`250 ms` debounce + `AbortController`)** :
   - Interroge l'**API Géocodage IGN** :
     `https://data.geopf.fr/geocodage/search?q=<texte>&limit=5&lat=43.6766&lon=4.6278` (centrée sur Arles).
   - Déduplique les résultats par rapport aux lieux BDD déjà trouvés et concatène les suggestions.
4. **Au clic sur une suggestion (`appliquerChamp()`)** :
   - Remplit `#depart_libelle` / `#arrivee_libelle` et les inputs cachés `*_id`, `*_lat`, `*_lon`.
   - Applique la classe `.bb-field-flash` pendant `700 ms` sur le conteneur `.bb-location-field`.
5. **Fermeture des menus** : au clic hors `.bb-location-field` ou sur la touche `Escape` (`fermerMenus()`).

### C. Géolocalisation (`localiserPosition()`)

Déclenchée au clic sur `Ma position` dans le menu d'autocomplétion :
1. Appelle `navigator.geolocation.getCurrentPosition()` (`timeout: 5000`, `maximumAge: 60000`).
2. En cas d'indisponibilité ou d'erreur non liée à un refus explicite (`err.code !== 1`), bascule sur la géolocalisation par IP via `https://get.geojs.io/v1/ip/geo.json`.
3. Appelle l'**API Géocodage inverse IGN** (`https://data.geopf.fr/geocodage/reverse?lat=...&lon=...&limit=1`) pour pré-remplir le champ avec une adresse réelle lisible cohérente avec les coordonnées GPS exactes (`*_lat` / `*_lon`, `*_id` vidé, ou repli sur le lieu BDD le plus proche si l'API est injoignable).

### D. Bouton Inversion Départ ↔ Arrivée (`#btn-inverser`)

Sur mobile (`d-inline-flex d-lg-none`), le clic sur `#btn-inverser` permute :
- `depart_libelle` ↔ `arrivee_libelle`
- `depart_id` ↔ `arrivee_id`
- `depart_lat` ↔ `arrivee_lat`
- `depart_lon` ↔ `arrivee_lon`
et bascule la classe `.is-rotated` (rotation CSS `180deg`).

### E. Cartes « Exemples de trajet » (`.bb-example-card`)

Un clic sur l'une des 4 cartes POI de `index.php` lit `data-example-poi-id` et `data-example-poi-libelle`, retrouve les coordonnées dans `lieuxBdd`, remplit le champ **Arrivée** via `appliquerChamp('arrivee', ...)`, scrolle en douceur vers `#form-recherche` (`scrollIntoView`), puis place le focus sur `#depart_libelle` (s'il est vide) ou `#date`.

### F. Estimation temps de trajet & heure d'arrivée OSRM (`[data-gps-route="1"]`)

Sur les cartes de `index.php` et `resultats.php` dépourvues de `heure_arrivee` stockée en base :
1. PHP insère les attributs `data-gps-route="1"`, `data-dep-lat`, `data-dep-lon`, `data-arr-lat`, `data-arr-lon`, `data-heure-depart` et une estimation initiale Haversine.
2. `js/accueil.js` déduplique les paires de coordonnées dans une `Map` et appelle l'API **OSRM** :
   `https://router.project-osrm.org/route/v1/driving/{dLon},{dLat};{aLon},{aLat}?overview=false`
3. Met à jour `.js-duree-trajet` (`formaterDureeJs()`) et `.js-heure-arrivee` (`ajouterMinutesJs()`). En cas d'erreur réseau, l'estimation PHP est conservée.

---

## 3. `js/carte.js` (`140` lignes — `annonce.php`)

Initialise la carte interactive Leaflet (`1.9.4`) sur l'élément `#carte` :
1. Vérifie `#carte` et la présence de `L` (Leaflet) ; force `height = '300px'` si `clientHeight < 100`.
2. Parse `div.dataset.lieux` (`[{libelle, lat, lon}, ...]`).
3. Crée la carte `L.map(div)` avec les tuiles OpenStreetMap (`https://tile.openstreetmap.org/{z}/{x}/{y}.png`).
4. Ajoute un marqueur avec `bindPopup()` et `bindTooltip(..., { permanent: true })` en construisant des nœuds DOM `<span>` avec `.textContent` (protection anti-XSS).
5. Cadrage & tracé :
   - `0` point valide : centrage par défaut sur Arles (`[43.6766, 4.6278]`, zoom `13`).
   - `1` point ou 2 points identiques : centrage sur le point (zoom `14`).
   - `2` points distincts : `fitBounds(points, { padding: [40, 40] })`, puis requête OSRM `overview=full&geometries=geojson`.
   - Tracé routier en bleu `#3478F6` (`weight: 4`), ou segment droit pointillé `#4E495B` (`dashArray: '5, 10'`) en fallback ; met également à jour la durée (`[data-fiche-duree]`, heure d'arrivée `[data-fiche-arrivee]` si non imposée) et la distance (`[data-fiche-distance]`).
6. Appelle `carte.invalidateSize()` via `requestAnimationFrame` et sur l'événement `resize`.

---

## 4. `js/publier.js` (`17` lignes — `publier.php`)

Gère l'affichage conditionnel du formulaire de création / modification :
- `#section-regulier` : visible uniquement si `input[name="type_trajet"]:checked` vaut `'regulier'`.
- `#section-retour` : visible uniquement si `input[name="aller_retour"]:checked` vaut `'oui'`.

---

## 5. Script inline de `mes-annonces.php` (lignes `128`–`199`)

Chaque carte d'annonce dans `mes-annonces.php` embarque une mini-carte `#annonce-carte-{id}` (`.bb-annonce-map`) avec `data-lieux`, `data-heure-depart` et `data-heure-arrivee` :
- Initialise Leaflet sans zoom molette ni boutons (`{ scrollWheelZoom: false, zoomControl: false }`).
- Ajoute les marqueurs et trace l'itinéraire OSRM (`#3478F6`, fallback pointillé `#4E495B`).
- Si `data-heure-arrivee` est vide (anciennes annonces), calcule une estimation Haversine immédiate puis la remplace par la durée réelle OSRM dans `.bb-annonce-heure-arrivee` sous la forme `≈ HH:MM`.

---

## 6. Récapitulatif des APIs externes & hooks DOM

| Service externe | Endpoint utilisé | Script(s) | Rôle |
| :--- | :--- | :--- | :--- |
| **API Géocodage IGN** | `https://data.geopf.fr/geocodage/search` & `/reverse` | `js/accueil.js` (et `resultats.php` côté serveur) | Autocomplétion, géocodage d'adresses libres et géocodage inverse de « Ma position » |
| **GeoJS (IP)** | `https://get.geojs.io/v1/ip/geo.json` | `js/accueil.js` | Fallback de géolocalisation si `navigator.geolocation` échoue |
| **OpenStreetMap Tiles** | `https://tile.openstreetmap.org/{z}/{x}/{y}.png` | `js/carte.js`, `mes-annonces.php` | Fond de carte Leaflet |
| **OSRM Routing** | `https://router.project-osrm.org/route/v1/driving/` | `js/accueil.js`, `js/carte.js`, `mes-annonces.php` | Calcul de durée voiture et géométrie GeoJSON du tracé |
