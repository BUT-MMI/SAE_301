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

### B. Composants Bootstrap 5 (`8 pts`)

| Composant Bootstrap | Emplacements dans l'application | Rôle concret |
| :--- | :--- | :--- |
| **`navbar`** (`navbar-expand-lg`) | `php/entete.php` | Navigation principale desktop avec logo `assets/logo/favicon_normal.svg` et état `.active` |
| **`offcanvas`** | `php/entete.php` | Menu tiroir mobile (`#mobileMenu`) ouvert par le bouton burger (`data-bs-toggle="offcanvas"`) |
| **`modal`** | `mes-annonces.php`, `annonce.php`, `php/pied.php`, `publier.php` | Confirmation avant suppression d'annonce · Fiche Contact rapide · Modales *À propos* / *Mentions légales* du footer · Aide saisie GPS nouveau lieu |
| **`dropdown`** | `index.php`, `resultats.php`, `publier.php`, `mes-annonces.php` | Menu rapide *Points d'intérêt* (`IUT`, `Gare`, `Centre-ville`, `Resto U`) · Menu *3 points* sur les cartes d'annonces |
| **`alert`** | `connexion.php`, `inscription.php`, `resultats.php`, `publier.php`, `profil.php` | Messages d'erreur PHP (`alert-danger`) et confirmations (`alert-success` sur `?ok=1`) |
| **`badge`** | `index.php`, `resultats.php`, `annonce.php`, `mes-annonces.php` | `Régulier` / `Ponctuel`, `Aller-retour`, `X place(s)`, `MMI 1` / `Info 2` |
| **`card`** | `index.php`, `resultats.php`, `annonce.php`, `mes-annonces.php`, `profil.php` | Cartes trajets, carte conducteur, panneaux de formulaires |
| **`btn-group`** | `mes-annonces.php` | Contrôle `-` / compteur / `+` pour ajuster le nombre de places |
| **`nav-tabs` / `nav-pills`** | `profil.php` | Séparation visuelle *Informations personnelles* et *Préférences & Avatar* dans le formulaire unique |
| **`pagination`** | `resultats.php`, `mes-annonces.php` | Navigation entre pages de résultats (`Simple Pagination`) |

### C. Esthétique CSS & JavaScript (`4 pts`)

- **CSS personnalisé (`css/style.css`)** :
  - Surcharge des variables Bootstrap (`--bs-body-bg: #090B10`, `--bs-primary: #B08AE8`, `--bs-secondary: #3478F6`, rayons et bordures `2px solid #3478F6`).
  - Import Google Fonts (`SUSE Mono`, `Golos Text`, `Inter`) et transitions soignées (`:hover`, `:focus-visible`, états actifs `#8039E9` / `#DAC4FB`).
- **JavaScript manuel (`js/publier.js` et scripts d'interface)** :
  - Affichage conditionnel des blocs régulier, retour et nouveau lieu dans `publier.php`.
  - Remplissage rapide des champs Départ / Arrivée depuis le menu *Point d'intérêt* et bouton circulaire **Inversion** (`↑↓`) pour permuter départ et arrivée.
  - Prévisualisation en direct de l'avatar sélectionné dans `profil.php` et transmission dynamique de l'ID de l'annonce à la modale de suppression dans `mes-annonces.php`.
  - Carte interactive (ex. Leaflet) sur `annonce.php` exploitant les coordonnées `latitude` et `longitude` de la table `lieux`.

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
3. Transférez les fichiers de l'application (`*.php`, `php/`, `js/`, `css/`, `img/`, `assets/`) via **FileZilla** dans votre répertoire web pédagogique (le dossier `docs/` sert uniquement à la documentation GitHub Pages et n'a pas besoin d'être déployé sur le serveur PHP).
4. Vérifiez en ligne tous les parcours : inscription, connexion, recherche, fiche trajet, publication, modification/actions et profil.
