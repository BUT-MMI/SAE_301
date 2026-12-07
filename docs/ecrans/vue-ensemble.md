# Vue d'ensemble des écrans & parcours

Les maquettes Figma couvrent **12 écrans** déclinés en **Mobile (`375px`)** et **Desktop (`1280 × 720px`)**, répartis aujourd'hui sur **10 pages PHP**, une modale conducteur et **3 scripts JS** (`js/accueil.js`, `js/carte.js`, `js/publier.js`).

---

## 1. Tableau récapitulatif des 12 écrans

| # | Écran | Fichier(s) PHP actuel(s) | Mobile (Node ID · Taille) | Desktop (Node ID · Taille) | Lien navbar actif (Desktop) | Fiche |
| :-: | :--- | :--- | :--- | :--- | :--- | :--- |
| 1 | **Accueil et Recherche** | `index.php` (+ `js/accueil.js`) | `11:246` · `375×825` | `120:546` · `1280×720` | `Accueil et recherche` | [Accueil et Recherche](ecrans/accueil-et-recherche.md) |
| 2 | **Résultats** | `resultats.php` (+ `js/accueil.js`) | `64:144` · `375×812` | `120:547` · `1280×720` | `Accueil et recherche` | [Résultats](ecrans/resultats.md) |
| 3 | **Fiche trajet** | `annonce.php` (+ `js/carte.js`) | `64:164` · `375×1128` | `120:548` · `1280×720` | `Accueil et recherche` | [Fiche trajet](ecrans/fiche-trajet.md) |
| 4 | **Contact** | `annonce.php` (`#modalContactConducteur`) | `96:1144` · `375×868` | `103:978` · `1280×720` | `Accueil et recherche` | [Contact](ecrans/contact.md) |
| 5 | **Inscription** | `inscription.php` → `php/validation_inscription.php` | `64:184` · `375×812` | `120:549` · `1280×720` | `Connexion` | [Inscription & Connexion](ecrans/authentification.md) |
| 6 | **Connexion** | `connexion.php` → `php/validation_connection.php` | `64:204` · `375×812` | `120:550` · `1280×720` | `Connexion` | [Inscription & Connexion](ecrans/authentification.md) |
| 7 | **Publier un trajet** | `publier.php` (+ `js/publier.js`) → `php/validation_publier.php` | `64:224` · `375×1007` | `120:551` · `1280×720` | `Publier un trajet` | [Publier & Modifier un trajet](ecrans/publier-et-modifier.md) |
| 8 | **Modifier le trajet** | `publier.php?modifier=ID` | `96:1249` · `375×1007` | `103:1047` · `1280×720` | `Publier un trajet` | [Publier & Modifier un trajet](ecrans/publier-et-modifier.md) |
| 9 | **Mes annonces** | `mes-annonces.php` → `php/actions_annonce.php` | `64:244` · `375×812` | `120:552` · `1280×720` | `Mes annonces` | [Mes annonces](ecrans/mes-annonces.md) |
| 10 | **Profil** | `profil.php` *(inclut Préférences en `md+`)* | `66:375` · `375×812` | `120:553` · `1280×720` | `Profil` | [Profil, Informations & Préférences](ecrans/profil-infos-preferences.md) |
| 11 | **Informations** | `informations.php` → `php/validation_profil.php` | `96:1003` · `375×812` | `103:1001` · `1280×720` | *(aucun actif)* | [Profil, Informations & Préférences](ecrans/profil-infos-preferences.md) |
| 12 | **Préférences** | `preferences.php` *(mobile)* / `profil.php` *(desktop)* | `96:1071` · `375×812` | `103:1024` · `1280×720` | *(aucun / Profil)* | [Profil, Informations & Préférences](ecrans/profil-infos-preferences.md) |

---

## 2. Parcours de navigation réels dans l'application

### Parcours Passager (Recherche & Contact)

1. **`index.php`** → saisie avec autocomplétion (`js/accueil.js` : `Ma position`, 4 POI, BDD, API IGN) ou clic sur une des 4 cartes `.bb-example-card` (qui pré-remplit l'arrivée) ou clic direct sur un des 10 derniers trajets → **`resultats.php`** ou **`annonce.php?id=ID`**.
2. **`resultats.php`** → liste triée par proximité GPS et paginée par `8` → clic sur une carte `.bb-card` → **`annonce.php?id=ID`**.
3. **`annonce.php`** → carte Leaflet + OSRM (`js/carte.js`), bouton `< Retour` (calculé depuis `HTTP_REFERER`), clic sur la carte conducteur → ouverture de la **Modal `#modalContactConducteur`** (`mailto:` / `tel:`).

### Parcours Conducteur (Publication & Gestion)

1. **Navigation** (`navbar` / `offcanvas`) → **`publier.php`** (protégé par `exiger_connexion()`) → `POST php/validation_publier.php`.
2. **`mes-annonces.php`** → cartes avec mini-carte Leaflet, `-`/`+` places, `Modifier` (`publier.php?modifier=ID`), `Marquer complet`, `Masquer`/`Réafficher` et `Supprimer` → `POST php/actions_annonce.php`.

### Parcours Compte & Profil

1. **Navigation** → **`connexion.php`** (`POST php/validation_connection.php`) ↔ **`inscription.php`** (`POST php/validation_inscription.php`).
2. **Navigation** (connecté) → **`profil.php`** :
   - Lien `Voir mes annonces` → **`mes-annonces.php`**
   - Lien `Modifiez vos informations` → **`informations.php`** (`< Retour` vers `profil.php`)
   - Lien `Modifiez vos préférences` (mobile `d-md-none`) → **`preferences.php`** *(sur `md+`, le formulaire est directement affiché dans `profil.php`)*
   - Lien `Déconnexion` (navbar / offcanvas) → **`php/deconnexion.php`**.
