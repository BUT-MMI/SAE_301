# Consignes & Barème R312

<span class="node-badge">R312 · Développement Front</span> <span class="node-badge">Bootstrap 5</span> <span class="node-badge">Barème 8 / 8 / 4</span>

Cette page synthétise les **conditions d'achèvement** et le **barème d'évaluation** applicables à la transformation du squelette PHP fourni vers l'interface finale **BlaBlamU**.

---

## 1. Conditions d'achèvement du projet

Le squelette fourni dispose déjà des fonctionnalités de base (authentification, recherche, publication, gestion des annonces, profil), mais son interface HTML brute est minimaliste. En accord avec le **persona étudiant amU** et la charte Figma, le travail attendu consiste à :

1. **Transformer la structure du site** pour correspondre aux **parcours utilisateur** (Passager, Conducteur, Compte & Profil) définis dans [Vue d'ensemble & parcours](ecrans/vue-ensemble.md).
2. **Réaliser une mise en page moderne et responsive avec Bootstrap 5**, cohérente avec les contenus du cours **R312**.
3. **Développer d'autres fonctionnalités en PHP si nécessaire** (avec l'aide des enseignants en séance).
4. **Déployer l'application web** fonctionnelle sur le **serveur web pédagogique**.

<div class="note-squelette">
  <strong>Règle sur l'utilisation de l'IA générative :</strong><br>
  L'utilisation raisonnée d'une IA générative est <strong>tolérée uniquement pour le code PHP</strong>. Tout le code front-end (HTML sémantique, grille et composants Bootstrap 5, CSS personnalisé et JavaScript) doit être écrit et maîtrisé manuellement en s'appuyant sur cette documentation.
</div>

---

## 2. Barème de la partie développement front (`/20`)

| Partie | Critère d'évaluation | Barème |
| :--- | :--- | :-: |
| **Mise en page responsive** | Mise en page riche et responsive avec le système de grille de Bootstrap (`container`, `row`, `col-*`, `row-cols-*`, `g-*`). | **8 pts** |
| **Composants** | Utilisation des composants de Bootstrap (barre de navigation, `offcanvas`, fenêtres `modal`, `dropdown`, `card`, `alert`, `badge`, `pagination`…). | **8 pts** |
| **Esthétique** | Aspect visuel de l'application web, personnalisé avec du code CSS et JavaScript. | **4 pts** |

---

## 3. Checklist détaillée pour couvrir les 20 points

### A. Mise en page responsive — Grille Bootstrap (`8 pts`)

| Écran / Zone | Structure de grille Bootstrap 5 attendue |
| :--- | :--- |
| **Gabarit global** (`php/entete.php`, `php/pied.php`) | `<main class="container py-4 flex-grow-1">` (ou `container-xl`) + structure sticky footer (`d-flex flex-column min-vh-100`). |
| **Accueil** (`index.php`) | Panneau recherche en `row g-3 align-items-end` (`col-12 col-lg-4` départ, `col-12 col-lg-4` arrivée, `col-6 col-lg-2` date/heure, `col-12 col-lg-2` bouton) · Grille des trajets récents en `row row-cols-2 row-cols-md-4 g-3 g-lg-4`. |
| **Résultats** (`resultats.php`) | `row g-4` : colonne latérale critères `col-12 col-lg-4 col-xl-3` + colonne résultats `col-12 col-lg-8 col-xl-9`. |
| **Fiche trajet** (`annonce.php`) | `row g-4` : colonne gauche `col-12 col-lg-6` (carte + carte conducteur) + colonne droite `col-12 col-lg-6` (itinéraire, places, préférences, message). |
| **Inscription / Connexion** (`inscription.php`, `connexion.php`) | Centrage `row justify-content-center` · Connexion dans `col-12 col-md-8 col-lg-5` · Inscription 2 colonnes `col-12 col-md-6` dans `col-lg-8`. |
| **Publier / Modifier** (`publier.php`) | `row g-4` : panneau gauche Itinéraire & Horaires (`col-12 col-lg-6`) + panneau droit Places, Préférences & Contact (`col-12 col-lg-6`). |
| **Mes annonces** (`mes-annonces.php`) | Grille `row row-cols-2 row-cols-md-3 row-cols-lg-4 g-3 g-lg-4`. |
| **Profil** (`profil.php`) | Colonne centrée `row justify-content-center` → `col-12 col-md-9 col-lg-7` avec grille interne `row g-3`. |

### B. Composants Bootstrap 5 (`8 pts`) — État actuel d'implémentation

| Composant Bootstrap | Emplacements actuels | Rôle & statut |
| :--- | :--- | :--- |
| **`navbar`** (`navbar-expand-lg`) | `php/entete.php` | Implémenté : logo `assets/logo/logo_blanc.svg` et état `.active` dynamique |
| **`offcanvas`** | `php/entete.php` | Implémenté : `#mobileMenu` ouvert par le bouton burger mobile |
| **`modal`** | `php/pied.php`, `inscription.php`, `mes-annonces.php` | Implémenté : `#modalAPropos`, `#modalContact`, `#modalMentions`, `#modalDeconnexion`, `#modalInscriptionOk`, `#modalConfirmationAnnonce` |
| **`dropdown-menu`** | `index.php`, `resultats.php`, `publier.php`, `profil.php` | Implémenté : `.bb-autocomplete-menu` pilotée par `js/accueil.js` et menu d'avatars sur `profil.php` |
| **`alert`** | `index.php`, `resultats.php`, `annonce.php`, `contact.php`, `profil.php`, `informations.php`, `preferences.php` | Implémenté sur ces pages *(alertes simples sur `connexion.php`, `inscription.php` et `publier.php`)* |
| **`badge`** | `index.php`, `resultats.php`, `annonce.php`, `contact.php`, `mes-annonces.php` | Implémenté : `Régulier`/`Ponctuel`, `Exact`/`à X km`, `Complet`, `Masquée`, places, véhicule |
| **`card` + `stretched-link`** | `index.php`, `resultats.php`, `annonce.php`, `contact.php`, `mes-annonces.php`, `profil.php` | Implémenté |
| **`btn-group`** | `mes-annonces.php` | Implémenté (`-` / `+` places) |
| **`list-group`** | `profil.php` | Implémenté (liens vers `informations.php` et `preferences.php`) |
| **`pagination`** | `resultats.php` | Implémenté (`.bb-pagination`, `8` résultats/page, masquée si ≤ 1 page) |

### C. Esthétique CSS & JavaScript (`4 pts`)

- **CSS personnalisé (`style.css`)** :
  - Variables `:root` et surcharges Bootstrap (`--bs-body-bg: #090B10`, `--bs-primary: #B08AE8`, `--bs-secondary: #3478F6`), rubans `.bb-card-ribbon`, voile hachuré `.bb-annonce-masquee`, carte `.bb-map-box`, modales `.bb-modal`, panneaux SVG `.bb-pref-sign` et toggles `.bb-pref-toggle`, animations survol/inversion.
- **JavaScript manuel** :
  - `js/accueil.js` : autocomplétion locale + API IGN (navigation clavier/ARIA), géolocalisation navigateur + IP avec géocodage inverse IGN, inversion départ/arrivée, clic sur cartes POI, estimation OSRM.
  - `js/carte.js` & script inline `mes-annonces.php` : cartes Leaflet + itinéraire routier OSRM + mise à jour durée/distance.
  - `js/publier.js` : affichage conditionnel des sections `publier.php`.
- **Reste à finaliser** : création de `php/validation_preferences.php` (voir [Architecture PHP & SQL](implementation/architecture-squelette.md)).

---

## 4. Déploiement de l'application web (local & serveur pédagogique)

### Déploiement local de développement (XAMPP / MAMP / LAMP)

1. Créez une base de données nommée `sae301` dans **phpMyAdmin** et importez le fichier `sql/schema.sql`.
2. Copiez le dossier du projet dans `htdocs/` (ou votre racine serveur Apache/PHP).
3. Copiez `secret_example.php` vers `secret.php` et vérifiez les identifiants locaux :
   ```php
   define('DB_NAME', 'sae301');
   define('DB_USER', 'root');
   define('DB_PASS', ''); // "root" sous MAMP
   ```
4. Ouvrez `http://localhost/SAE_301/index.php` (ou le nom de votre dossier) dans le navigateur.

### Déploiement en production sur le serveur web pédagogique

1. Connectez-vous sur [phpMyAdmin pédagogique](https://a-pedagoarles-mmi.aix.univ-amu.fr/phpmyadmin/) et importez `sql/schema.sql` dans votre base de données attribuée.
2. Créez/adaptez `secret.php` avec vos identifiants pédagogiques (`DB_NAME`, `DB_USER`, `DB_PASS` = votre identifiant amU et votre mot de passe BDD).
3. Transférez les fichiers de l'application (`*.php`, `php/`, `js/`, `style.css`, `bootstrap/`, `assets/`) via **FileZilla** dans votre répertoire web pédagogique (le dossier `docs/` sert uniquement à la documentation GitHub Pages et n'a pas besoin d'être déployé sur le serveur PHP).
4. Vérifiez en ligne tous les parcours : inscription, connexion, recherche, fiche trajet, publication, modification/actions et profil.
