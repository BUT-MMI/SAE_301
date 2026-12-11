# CSS, Tokens & Bootstrap 5 actuels

<span class="node-badge">bootstrap/ (Bootstrap 5.3 local)</span> <span class="node-badge">style.css (953 lignes)</span>

Cette page recense le fonctionnement réel de **`style.css`** et des **classes Bootstrap 5** utilisées dans le projet, tels qu'ils sont actuellement chargés par `php/entete.php` et `php/pied.php`.

---

## 1. Chargement réel dans `php/entete.php` & `php/pied.php`

### Dans `php/entete.php` (`<head>`)

1. `bootstrap/css/bootstrap.min.css` (Bootstrap 5 hébergé en local dans `bootstrap/`)
2. Google Fonts : `Golos Text` (`400;500;600;700`), `Inter` (`400;600;700;800`), `SUSE Mono` (`700;800`)
3. `style.css?v=<?= filemtime(__DIR__ . '/../style.css') ?>` (chargé **après** Bootstrap avec cache-busting automatique)
4. `<?= $head_extra ?? '' ?>` (ex. CSS Leaflet `1.9.4` sur `annonce.php` et `mes-annonces.php`)

### Dans `php/pied.php` (fin de `<body>`)

1. `bootstrap/js/bootstrap.bundle.min.js` (local, inclut Popper pour Dropdown, Offcanvas et Modal)
2. Boucle sur `$scripts` (avec `?v=filemtime(...)` pour les scripts locaux `js/accueil.js`, `js/carte.js`)

---

## 2. Variables `:root` et surcharges Bootstrap (`style.css`)

Le fichier `style.css` déclare `@font-face` pour `Monument Grotesk` (`assets/fonts/MonumentGrotesk-Regular.ttf`), puis les variables suivantes :

```css
:root {
  --bb-secondary: #3478F6;
  --bb-secondary-dark: #0758A9;
  --bb-secondary-light: #4BD8FF;

  --primary-color: #090B10;
  --primary-dark: #000000;
  --primary-light: #4E495B;
  --secondary-color: #3478F6;
  --accent-color: #B08AE8;
  --accent-dark: #8039E9;
  --accent-light: #DAC4FB;
  --blanc: #FFFFFF;
  --body-base: #68717A;

  --font-heading: 'SUSE Mono', monospace;
  --font-body: 'Golos Text', sans-serif;
  --font-ui: 'Inter', sans-serif;

  /* Surcharges Bootstrap 5 */
  --bs-body-bg: var(--primary-color);
  --bs-body-color: var(--blanc);
  --bs-body-font-family: var(--font-body);
  --bs-primary: var(--accent-color);
  --bs-secondary: var(--secondary-color);
  --bs-border-radius: 6px;
}
```

---

## 3. Catalogue complet des classes CSS personnalisées (`style.css`)

### Layout, navigation et typographie

| Classe | Rôle actuel dans `style.css` | Pages |
| :--- | :--- | :--- |
| `.bb-container` | Limite la largeur du conteneur à `1152px` à partir de `1200px` (`@media (min-width: 1200px)`) | Toutes (`entete.php`, `pied.php`) |
| `.bb-navbar` | Liens blancs (`--blanc`), passant à `--accent-light` (`#DAC4FB`) au `:hover`, `:focus-visible` et `.active` | `php/entete.php` |
| `.bb-navbar-logo`, `.bb-footer-logo` | Dimensionnement responsive du logo SVG blanc (`32px`/`38px` en navbar, `28px`/`34px` en footer) | `php/entete.php`, `php/pied.php` |
| `.bb-panel` | Panneau noir `--primary-dark` (`#000000`) avec `border-radius: 8px` | `annonce.php`, `contact.php` |
| `.bb-label` | Couleur `--secondary-color` (`#3478F6`) pour labels/titres de champs | `index.php`, `resultats.php`, `annonce.php`, `contact.php`, `connexion.php`, `inscription.php`, `informations.php` |
| `.bb-text` | Couleur `--accent-color` (`#B08AE8`) pour liens d'action (`S'inscrire`, `Mot de passe oublié`) | `connexion.php` |
| `.bb-city-title` | Titre de ville en `SUSE Mono` `700` (`20px` mobile, `28px` dès `992px`) | `annonce.php` |
| `.bb-time-accent` | Texte horaire en `--accent-light` (`#DAC4FB`) | `annonce.php` |

### Cartes, rubans et annonces (`mes-annonces.php`, `index.php`, `resultats.php`)

| Classe | Rôle actuel dans `style.css` | Pages |
| :--- | :--- | :--- |
| `.bb-card` | Carte blanche (`--blanc`), `border: 2px solid #3478F6`, `border-radius: 10px`, texte `--body-base` | `index.php`, `resultats.php`, `annonce.php`, `contact.php`, `mes-annonces.php` |
| `.bb-card-interactive`, `.bb-example-card` | Élévation au survol/focus (`translateY(-2px)` + `box-shadow` bleu) | `index.php`, `resultats.php`, `annonce.php`, `contact.php`, `mes-annonces.php` |
| `.bb-card-driver-row`, `.bb-card-chevron` | Ligne conducteur compacte sur mobile (`24px` avatar) et chevron responsive (`32px` mobile, `44px` desktop) | `index.php`, `resultats.php`, `contact.php` |
| `.bb-example-card` | `min-height: 167px` (`200px` dès `992px`) | `index.php`, `mes-annonces.php` |
| `.bb-card-media` | Conteneur média haut des cartes (`height: 120px` mobile, `150px` dès `992px`, `overflow: hidden`) | `index.php`, `mes-annonces.php` |
| `.bb-example-label` | Séparateur supérieur `border-top: 2px solid #3478F6` | `index.php`, `mes-annonces.php` |
| `.bb-card-ribbon`, `.bb-ribbon-ar`, `.bb-ribbon-simple` | Ruban coin supérieur gauche (`Aller-retour · Retour ...` en `#DAC4FB`, `Aller simple` en `#E9ECEF`) | `index.php`, `resultats.php` |
| `.bb-annonce-itinerary`, `.bb-annonce-depart`, `.bb-annonce-arrivee`, `.bb-annonce-lieu`, `.bb-annonce-heure`, `.bb-annonce-arrow` | Grille CSS 3 colonnes (`minmax(0, 1fr) auto minmax(0, 1fr)`) affichant départ, flèche `→` et arrivée dans `mes-annonces.php` | `mes-annonces.php` |
| `.bb-annonce-masquee` | Overlay hachuré gris semi-transparent (`::after`, `z-index: 3`, `pointer-events: none`) ; garde `form` au-dessus (`z-index: 4`) avec boutons fond blanc | `mes-annonces.php` |

### Fiche trajet, préférences & publication (`annonce.php`, `contact.php`, `profil.php`, `preferences.php`, `publier.php`)

| Classe | Rôle actuel dans `style.css` | Pages |
| :--- | :--- | :--- |
| `.bb-map-box` | Conteneur Leaflet (`height: 276px`, `border: 2px solid #3478F6`, `border-radius: 22px` ; `300px` / `8px` dès `992px`) ; force les tooltips/popups Leaflet en `--primary-color` | `annonce.php` |
| `.bb-route-grid`, `.bb-route-line` | Grille 3×3 symétrique Départ / pivot central / Arrivée et filets violets de liaison | `annonce.php` |
| `.bb-days-grid`, `.bb-places-grid`, `.bb-day-pill` (`.active`) | Mini-tableau 7 jours (`Lun`..`Dim`), grille de places et pastilles actives violettes | `annonce.php` |
| `.bb-infos-box`, `.bb-pref-sign`, `.bb-pref-list` | Panneaux de signalisation SVG des 5 préférences (`assets/img/pref-*.svg`) | `annonce.php`, `contact.php` |
| `.bb-pref-toggle`, `.bb-pref-toggle-card`, `.bb-pref-toggle-inverted` | Toggles SVG interactifs pour les préférences (`profil.php`, `preferences.php`) avec inversion visuelle sur `Non-fumeur` / `Fumeur` | `profil.php`, `preferences.php` |
| `.publier-card`, `.publier-control`, `.publier-pill-input` | Panneaux sombres et contrôles de saisie du formulaire de création/édition | `publier.php` |

### Boutons & contrôles

| Classe | Rôle actuel dans `style.css` | Pages |
| :--- | :--- | :--- |
| `.btn-bb-primary` | Surcharge Bootstrap `.btn` (`#B08AE8` → hover/active `#8039E9` → disabled `#DAC4FB` `opacity: 0.55`, `border-radius: 6px`, `font-weight: 600`) | Toutes |
| `.bb-invert-btn` (`.is-rotated`) | Bouton rond `44 × 44px` violet d'inversion Départ/Arrivée mobile ; icône pivote à `180deg` avec `.is-rotated` | `index.php`, `resultats.php` |
| `.bb-circle-btn` | Bouton rond `44 × 44px` (`#B08AE8` → `#8039E9`) contenant le chevron blanc | `index.php`, `resultats.php`, `annonce.php` |
| `.bb-search-submit` | Hauteur `44px` / `max-width: 272px` sur mobile (`48px` / pleine colonne dès `992px`) | `index.php`, `resultats.php` |

### Formulaire de recherche & autocomplétion (`index.php`, `resultats.php`)

| Classe | Rôle actuel dans `style.css` |
| :--- | :--- |
| `.bb-search-panel` | Transparent sur mobile ; devient panneau noir `#000000` (`padding: 18px 24px 24px`, `rounded: 8px`) dès `992px` (également utilisé dans `profil.php` et `preferences.php`) |
| `.bb-itinerary-group`, `.bb-datetime-field` | Blocs blancs encadrés `2px solid #3478F6`, `border-radius: 14px` sur mobile ; sur desktop (`992px+`), `.bb-itinerary-group` devient transparent et chaque `.bb-location-field` / `.bb-datetime-field` passe en bloc blanc `h: 48px`, `border-radius: 6px` |
| `.bb-location-depart` | Filet séparateur bas `#C5CBD2` sur mobile (`0` sur desktop) |
| `.bb-location-input`, `.bb-datetime-input` | Texte `#090B10` (`color-scheme: light`), `15px` (lieux) / `13.5px` (date/heure) |
| `.bb-autocomplete-menu` | Dropdown positionné sous `.bb-location-field` (`top: 100%`, `z-index: 1050`, `max-height: 260px`, `overflow-y: auto`) |
| `.bb-field-flash` | Contour `2px solid #B08AE8` temporaire (`700 ms`) après sélection d'une suggestion ou d'un exemple |

### Pagination, modales et responsive

| Classe / Media | Rôle actuel dans `style.css` |
| :--- | :--- |
| `.bb-pagination` | Style des `.page-link` (`Inter`, `border-radius: 4px`, actif `#8039E9` / `#7749F8`, disabled `#ADB5BD`) |
| `.modal-content.bb-modal` | Modales sombres `#000000`, texte blanc, `border: 2px solid #3478F6`, `border-radius: 10px` |
| `@media (min-width: 992px)` | Agrandit `h1` (`40px`), `h2` (`28px`), `h3` (`24px`), `.bb-city-title` (`28px`), `.bb-map-box` (`300px`, `8px`), `.bb-example-card` (`200px`), `.bb-card-media` (`150px`), et bascule le formulaire de recherche en disposition desktop |
| `@media (min-width: 1200px)` | Fixe `.bb-container { max-width: 1152px; }` |

---

## 4. Composants et classes Bootstrap 5 réellement utilisés dans les pages

| Composant / Utilitaire Bootstrap 5 | Emplacements exacts |
| :--- | :--- |
| **Grille (`container`, `row`, `col-*`, `row-cols-*`, `g-*`, `order-*`)** | Toutes les pages (`index.php`, `resultats.php`, `annonce.php`, `contact.php`, `publier.php`, `mes-annonces.php`, `connexion.php`, `inscription.php`, `profil.php`, `informations.php`, `preferences.php`) |
| **Sticky footer (`d-flex flex-column min-vh-100`, `flex-grow-1`, `mt-auto`)** | `php/entete.php` + `php/pied.php` |
| **`navbar` + `navbar-expand-lg`** | `php/entete.php` |
| **`offcanvas` (`#mobileMenu`)** | `php/entete.php` |
| **`modal` (`#modalAPropos`, `#modalContact`, `#modalMentions`, `#modalDeconnexion`, `#modalInscriptionOk`, `#modalConfirmationAnnonce`)** | `php/pied.php` (toutes les pages), `inscription.php` et `mes-annonces.php` |
| **`dropdown-menu` (autocomplétion & avatars)** | `index.php`, `resultats.php`, `publier.php` (`js/accueil.js`) et `profil.php` (`#profil-avatar-menu`) |
| **`card` + `stretched-link`** | `index.php`, `resultats.php`, `annonce.php`, `contact.php`, `mes-annonces.php`, `profil.php` |
| **`list-group`** | `profil.php` (liens vers `informations.php` et `preferences.php`) |
| **`pagination`** | `resultats.php` |
| **`btn-group`** | `mes-annonces.php` (boutons `−` / `+` places) |
| **`badge rounded-pill text-bg-*`** | `index.php`, `resultats.php`, `annonce.php`, `contact.php`, `mes-annonces.php`, `js/accueil.js` |
| **`alert` (`alert-info`, `alert-warning`, `alert-danger`, `alert-success`)** | `index.php`, `resultats.php`, `annonce.php`, `contact.php`, `profil.php`, `informations.php`, `preferences.php` |
| **`form-control`, `form-select`, `btn-check`, `vstack`** | Formulaires (`.form-select` et `.btn-check` sur `inscription.php`) et listes de trajets |
