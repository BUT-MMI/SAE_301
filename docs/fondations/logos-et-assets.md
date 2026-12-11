# Logos & assets

Le dépôt fournit **9 déclinaisons SVG officielles du logo amU** (dans `assets/logo/`) ainsi que la famille de police **`Monument Grotesk`** (dans `assets/fonts/`). Les écrans Figma contiennent également plusieurs placeholders graphiques à remplacer lors de l'intégration finale.

---

## 1. Déclinaisons du logo SVG (`assets/logo/`)

Tous les logos vectoriels utilisent la police `Monument Grotesk` (`98px` pour `amU`, `31px` pour le slogan `Sans frais ni pression`).

### Logos rectangulaires (`logo_*`)

<div class="logo-grid">
  <div class="logo-tile">
    <div class="logo-tile-preview logo-tile-light">
      <img src="assets/logo/logo_normal.svg" alt="logo_normal.svg">
    </div>
    <div class="logo-tile-caption">
      <code>assets/logo/logo_normal.svg</code>
      Fond violet <code>#8039E9</code> · Traits &amp; texte <code>#FFFFFF</code> · ViewBox <code>513.722 × 382.751</code>
    </div>
  </div>
  <div class="logo-tile">
    <div class="logo-tile-preview logo-tile-dark">
      <img src="assets/logo/logo_blanc.svg" alt="logo_blanc.svg">
    </div>
    <div class="logo-tile-caption">
      <code>assets/logo/logo_blanc.svg</code>
      Fond transparent · Monochrome <code>#FFFFFF</code> · ViewBox <code>474.518 × 345.816</code>
    </div>
  </div>
  <div class="logo-tile">
    <div class="logo-tile-preview logo-tile-light">
      <img src="assets/logo/logo_noir.svg" alt="logo_noir.svg">
    </div>
    <div class="logo-tile-caption">
      <code>assets/logo/logo_noir.svg</code>
      Fond transparent · Monochrome noir · ViewBox <code>474.518 × 345.816</code>
    </div>
  </div>
</div>

### Favicons circulaires (`favicon_*`)

<div class="logo-grid">
  <div class="logo-tile">
    <div class="logo-tile-preview logo-tile-light">
      <img src="assets/logo/favicon_normal.svg" alt="favicon_normal.svg">
    </div>
    <div class="logo-tile-caption">
      <code>assets/logo/favicon_normal.svg</code>
      Cercle <code>#8039E9</code> · Traits &amp; texte <code>#FFFFFF</code> · ViewBox <code>505.692 × 382.751</code>
    </div>
  </div>
  <div class="logo-tile">
    <div class="logo-tile-preview logo-tile-dark">
      <img src="assets/logo/favicon_blanc.svg" alt="favicon_blanc.svg">
    </div>
    <div class="logo-tile-caption">
      <code>assets/logo/favicon_blanc.svg</code>
      Version blanche sur fond sombre · ViewBox <code>505.692 × 382.751</code>
    </div>
  </div>
  <div class="logo-tile">
    <div class="logo-tile-preview logo-tile-light">
      <img src="assets/logo/favicon_noir.svg" alt="favicon_noir.svg">
    </div>
    <div class="logo-tile-caption">
      <code>assets/logo/favicon_noir.svg</code>
      Version noire sur fond clair · ViewBox <code>505.692 × 382.751</code>
    </div>
  </div>
</div>

### Logos avec slogan (`logo_tag_*`) — *« Sans frais ni pression »*

<div class="logo-grid">
  <div class="logo-tile">
    <div class="logo-tile-preview logo-tile-dark">
      <img src="assets/logo/logo_tag_normal.svg" alt="logo_tag_normal.svg">
    </div>
    <div class="logo-tile-caption">
      <code>assets/logo/logo_tag_normal.svg</code>
      Fond violet <code>#8039E9</code> + slogan blanc · ViewBox <code>513.722 × 530.336</code>
    </div>
  </div>
  <div class="logo-tile">
    <div class="logo-tile-preview logo-tile-dark">
      <img src="assets/logo/logo_tag_blanc.svg" alt="logo_tag_blanc.svg">
    </div>
    <div class="logo-tile-caption">
      <code>assets/logo/logo_tag_blanc.svg</code>
      Monochrome <code>#FFFFFF</code> + slogan · ViewBox <code>513.722 × 530.336</code>
    </div>
  </div>
  <div class="logo-tile">
    <div class="logo-tile-preview logo-tile-light">
      <img src="assets/logo/logo_tag_noir.svg" alt="logo_tag_noir.svg">
    </div>
    <div class="logo-tile-caption">
      <code>assets/logo/logo_tag_noir.svg</code>
      Monochrome noir + slogan · ViewBox <code>513.722 × 530.336</code>
    </div>
  </div>
</div>

---

## 2. Polices locales (`assets/fonts/`)

Le dossier `assets/fonts/` du dépôt contient 8 fichiers `.ttf` de la famille **Monument Grotesk** :

- `MonumentGrotesk-Regular.ttf`
- `MonumentGrotesk-Italic.ttf`
- `MonumentGrotesk-Medium.ttf`
- `MonumentGrotesk-MediumItalic.ttf`
- `MonumentGrotesk-Bold.ttf`
- `MonumentGrotesk-BoldItalic.ttf`
- `MonumentGrotesk-Mono.ttf`
- `MonumentGrotesk-Semi-Mono.ttf`

---

## 3. Avatars, images POI et icônes du projet (`assets/img/` & `assets/icons/`)

### Avatars (`assets/img/avatar1.png` à `avatar4.png`)

Le projet stocke **4 avatars PNG** dans `assets/img/`, déclarés dans la constante `AVATARS` de `config.php` (`['avatar1.png', 'avatar2.png', 'avatar3.png', 'avatar4.png']`). `avatar1.png` est attribué par défaut à la création d'un compte.

<div class="avatar-grid">
  <div class="avatar-tile">
    <div class="avatar-tile-preview">
      <img src="assets/avatars/avatar1.png" alt="Avatar 1">
    </div>
    <div class="avatar-tile-caption">
      <code>assets/img/avatar1.png</code>
      Avatar par défaut (Emma)
    </div>
  </div>
  <div class="avatar-tile">
    <div class="avatar-tile-preview">
      <img src="assets/avatars/avatar2.png" alt="Avatar 2">
    </div>
    <div class="avatar-tile-caption">
      <code>assets/img/avatar2.png</code>
      Enzo (compte test 2)
    </div>
  </div>
  <div class="avatar-tile">
    <div class="avatar-tile-preview">
      <img src="assets/avatars/avatar3.png" alt="Avatar 3">
    </div>
    <div class="avatar-tile-caption">
      <code>assets/img/avatar3.png</code>
      Avatar profil 3
    </div>
  </div>
  <div class="avatar-tile">
    <div class="avatar-tile-preview">
      <img src="assets/avatars/avatar4.png" alt="Avatar 4">
    </div>
    <div class="avatar-tile-caption">
      <code>assets/img/avatar4.png</code>
      Avatar profil 4
    </div>
  </div>
</div>

Côté PHP, l'affichage se fait avec `<img src="assets/img/<?= e($avatar) ?>" alt="...">` (la copie dans `docs/assets/avatars/` sert uniquement à la prévisualisation dans cette documentation GitHub Pages).

### Photos & icônes des cartes POI (`assets/img/`)

`index.php` associe aux 4 cartes *Exemples de trajet* les ressources suivantes :
- `assets/img/bb_iut.jpg` + `assets/img/graduation-cap-solid-full.svg` (`IUT`)
- `assets/img/bb_ru.jpg` + `assets/img/bowl-food-solid-full.svg` (`Resto Universitaire`)
- `assets/img/bb_gare.jpg` + `assets/img/train-solid-full.svg` (`Gare`)
- `assets/img/bb_centre_ville.jpg` + `assets/img/map-regular-full.svg` (`Centre Ville`)
- `assets/img/icone_parametre.svg`, `assets/img/user_icon.svg`, `assets/img/icon-settings.svg`
- `assets/img/pref-{animaux,calme,discussion,fumeur,musique}-{ok,non}.svg` (10 panneaux SVG de préférences sur `annonce.php`, `contact.php`, `profil.php`, `preferences.php`)

### Icônes d'interface (`assets/icons/`)

| Fichier | Emplacements |
| :--- | :--- |
| `assets/icons/menu-burger.svg` | Bouton d'ouverture de l'offcanvas dans `php/entete.php` |
| `assets/icons/person.svg` | Avatar de l'en-tête offcanvas `#mobileMenu` |
| `assets/icons/arrow-down-up.svg` | Bouton `#btn-inverser` dans `index.php` et `resultats.php` |
| `assets/icons/calendar4.svg` | Présente dans `assets/icons/` (non affichée sur mobile pour éviter le doublon avec le sélecteur date natif) |
| `assets/icons/chevron-right.svg` | Bouton rond `.bb-circle-btn` sur les cartes (`index.php`, `resultats.php`, `annonce.php`) |
| `assets/icons/check.svg` | Indique les jours et places sélectionnés dans les pastilles `.bb-day-pill` de `annonce.php` |
| `assets/icons/geo-alt-fill.svg` | Option `Ma position` injectée par `js/accueil.js` |

---

## 4. Placeholders Figma & état actuel de remplacement

| Élément dans Figma | Emplacements | État actuel dans le code |
| :--- | :--- | :--- |
| **Logo `L` violet** | Nav Bar, Footer, Profil | Remplacé par `assets/logo/logo_blanc.svg` dans `php/entete.php` & `php/pied.php`, favicon `assets/logo/favicon_normal.svg`, et avatar réel `assets/img/<?= e($p['avatar']) ?>` dans `profil.php` |
| **Bouton `Point d'intérêt`** | Champs Départ/Arrivée | Remplacé par l'autocomplétion directe `.bb-autocomplete-menu` dans `js/accueil.js` (focus = `Ma position` + 4 POI) |
| **Visuel `Carte Exemple trajet`** | `Accueil et Recherche` | Remplacé par les 4 photos `assets/img/bb_*.jpg|png` dans `index.php` |
| **Visuel `Carte Annonces`** | `Mes annonces` | Remplacé par des mini-cartes Leaflet interactives (`.bb-annonce-map`) dans `mes-annonces.php` |
| **Avatar vide** | Résultats, Fiche trajet, Contact | Remplacé par `assets/img/<?= e($r['avatar']) ?>` sur `index.php`, `resultats.php`, `annonce.php`, `contact.php` |
| **Carte itinéraire** | `Fiche trajet` | Remplacée par Leaflet `1.9.4` + OpenStreetMap + tracé OSRM dans `js/carte.js` |
