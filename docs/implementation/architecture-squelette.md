# Architecture PHP & MySQL actuelle

<span class="node-badge">SAE 301 / 303</span> <span class="node-badge">PHP 8 + PDO · MariaDB</span> <span class="node-badge">11 pages PHP · 3 tables SQL</span>

Ce document décrit le **fonctionnement exact du code PHP et de la base de données** tels qu'ils sont implémentés dans le dépôt à l'heure actuelle.

---

## 1. Inventaire complet des fichiers de l'application

### Pages racine (vues + logique)

| Fichier | Accès | Rôle actuel |
| :--- | :--- | :--- |
| `index.php` | Public | Accueil, moteur de recherche géolocalisé, 4 cartes POI, 10 derniers trajets visibles non expirés |
| `resultats.php` | Public | Validation stricte date/heure, résolution GPS/IGN, filtrage SQL, tri par proximité Haversine, pagination par `8` |
| `annonce.php` | Public | Fiche détaillée (`?id=`), carte Leaflet (`js/carte.js`), carte conducteur `.stretched-link` vers `contact.php` |
| `contact.php` | Public | Fiche conducteur (`?id=&annonce=`), préférences SVG, bio, coordonnées (si connecté), autres trajets visibles |
| `connexion.php` | Public | Formulaire de connexion Bootstrap (`POST php/validation_connection.php`) |
| `inscription.php` | Public | Formulaire d'inscription (`POST php/validation_inscription.php`) + modale PRG `#modalInscriptionOk` |
| `publier.php` | Connecté (`exiger_connexion()`) | Création ou modification (`?modifier=ID`) Bootstrap 5 avec autocomplétion `js/accueil.js` |
| `mes-annonces.php` | Connecté (`exiger_connexion()`) | Annonces en cours avec mini-cartes Leaflet, compteur places, modale `#modalConfirmationAnnonce` |
| `profil.php` | Connecté (`exiger_connexion()`) | Hub Profil + sélecteur d'avatar `.dropdown` + toggles SVG Préférences sur desktop (`md+`) |
| `informations.php` | Connecté (`exiger_connexion()`) | Page d'édition des informations personnelles (`POST php/validation_profil.php`) |
| `preferences.php` | Connecté (`exiger_connexion()`) | Page dédiée aux préférences (toggles SVG) et à la description (`bio`) |

### Configuration, templates et scripts `php/`

| Fichier | Rôle |
| :--- | :--- |
| `config.php` | Constantes (`JOURS`, `AVATARS`, `PREFERENCES`), singleton `getPDO()`, `e()`, sessions, `nom_lieu()`, `resoudre_lieu()` |
| `secret_example.php` | Modèle de configuration BDD (`DB_NAME`, `DB_USER`, `DB_PASS`) à copier vers `secret.php` |
| `secret.php` | Identifiants locaux / pédagogiques (ignoré par `.gitignore`) |
| `php/entete.php` | `<head>` commun (Bootstrap local, Google Fonts, `style.css`, `$head_extra`), navbar desktop (`Déconnexion` déclenchant `#modalDeconnexion`) + offcanvas `#mobileMenu` |
| `php/pied.php` | `<footer>` commun, 4 modales (`#modalAPropos`, `#modalContact`, `#modalMentions`, `#modalDeconnexion` si connecté), `bootstrap.bundle.min.js`, `$scripts` |
| `php/trajet_helpers.php` | Helpers partagés : distances/durées Haversine, formatage dates FR, panneaux SVG préférences, toggles SVG, carte conducteur (`bb_afficher_carte_conducteur`) et carte trajet (`bb_afficher_carte_trajet`) |
| `php/validation_avatar.php` | Met à jour l'avatar choisi depuis le menu `.dropdown` de `profil.php` |
| `php/validation_connection.php` | Vérifie email + `password_verify()`, régénère la session (`$_SESSION['utilisateur'] = ['id', 'prenom']`) |
| `php/validation_inscription.php` | Valide champs + `@etu.univ-amu.fr` + mdp `>= 6` car., insère dans `utilisateurs`, puis PRG vers `inscription.php` (`$_SESSION['inscription_ok']`) |
| `php/deconnexion.php` | Vide et détruit la session puis redirige vers `index.php` |
| `php/validation_publier.php` | Valide les heures (`HH:MM`), dates/jours ouvrés ou weekend (`JOURS`), lieux (`resoudre_lieu()`), `INSERT` ou `UPDATE` dans `annonces`, puis PRG vers `mes-annonces.php` |
| `php/actions_annonce.php` | 7 actions POST sécurisées par `id_conducteur = :c` (`plus`, `moins`, `complet`, `pas_cette_semaine`, `supprimer`, `masquer`, `afficher`) |
| `php/validation_profil.php` | Met à jour `utilisateurs` (`prenom`, `nom`, `telephone`, `vehicule`, `email` `@etu.univ-amu.fr` unique, et `mot_de_passe` optionnel) |

### Ressources statiques & JavaScript

| Dossier / fichier | Rôle |
| :--- | :--- |
| `bootstrap/` | Bootstrap 5.3 compilé en local (`bootstrap/css/bootstrap.min.css`, `bootstrap/js/bootstrap.bundle.min.js`) |
| `style.css` | Feuille de style personnalisée chargée après Bootstrap (avec `?v=filemtime(...)`) |
| `js/accueil.js`, `js/carte.js`, `js/publier.js` | Scripts client (voir [JavaScript & APIs](implementation/javascript-et-apis.md)) |
| `assets/img/` | 4 avatars (`avatar1..4.png`), 4 photos POI (`bb_*.jpg/.png`), 5 icônes POI/interface et 10 panneaux SVG de préférences (`pref-*.svg`) |
| `assets/icons/` | 7 icônes SVG d'interface (`arrow-down-up`, `calendar4`, `check`, `chevron-right`, `geo-alt-fill`, `menu-burger`, `person`) |
| `assets/logo/` & `assets/fonts/` | 9 SVG du logo `amU` et 8 fontes `Monument Grotesk` |
| `sql/schema.sql` | Dump complet (tables + `12` utilisateurs + `12` lieux + `36` annonces) |

---

## 2. Base de données (`sql/schema.sql`)

La base `sae301` (`InnoDB`, `utf8mb4_general_ci`) contient **3 tables** :

### Table `utilisateurs` (`12` comptes de test)

- Colonnes : `id`, `prenom`, `nom`, `email` (`UNIQUE`), `mot_de_passe`, `telephone` (`NULL`), `formation` (`'MMI'`/`'Info'`), `annee` (`1..3`), `avatar` (`DEFAULT 'avatar1.png'`), `bio`, `vehicule`, les **5 préférences** (`pref_animaux`, `pref_musique`, `pref_non_fumeur`, `pref_discussion`, `pref_calme` à `1` par défaut), `date_inscription`.
- **Comptes de test** (hash vérifiés) :
  - `user1@etu.univ-amu.fr` / `user111` (Emma User1, MMI 1, `avatar1.png`)
  - `user2@etu.univ-amu.fr` / `user222` (Enzo User2, Info 2, `avatar2.png`)
  - Comptes `3` à `12` (Raphaël, Chloé, Lucas, Camille, Nataël, Inès, Théo, Manon, Hugo, Léa) : mot de passe `user111`.

### Table `lieux` (`12` lieux pré-enregistrés)

- Colonnes : `id`, `libelle`, `latitude`, `longitude`.
- **4 POI principaux** : `1` `IUT` (`43.6723, 4.6397`), `2` `Gare` (`43.6847, 4.6318`), `3` `Centre-ville` (`43.6749, 4.6268`), `4` `Resto U` (`43.6736, 4.6279`).
- **8 villes / gares régionales** : `5` `Nîmes - Gare SNCF`, `6` `Marseille - Metro Noailles`, `7` `Miramas - Gare SNCF`, `8` `Avignon - Centre`, `9` `Salon-de-Provence`, `10` `Tarascon - Gare`, `11` `Saint-Martin-de-Crau`, `12` `Istres - Centre`.

### Table `annonces` (`36` trajets de démonstration)

Colonnes clés (incluant `heure_arrivee`, `heure_retour_arrivee` et `masquee`) :

| Colonne | Type | Rôle actuel |
| :--- | :--- | :--- |
| `id_conducteur`, `depart`, `arrivee` | `int(11)` (FK) | `id_conducteur -> utilisateurs.id ON DELETE CASCADE` ; `depart`/`arrivee -> lieux.id` |
| `date`, `regulier`, `date_fin`, `jours_semaine` | `date`, `tinyint(1)`, `varchar(50)` | Trajet ponctuel (`regulier=0`) ou périodique (`regulier=1`, ex. `'lun,mar,mer,jeu,ven'`) |
| `heure`, **`heure_arrivee`** | `time`, `time DEFAULT NULL` | Heure de départ (`NOT NULL`) et heure d'arrivée déclarée (`NULL` sur les anciennes annonces du dump, obligatoire en création/édition) |
| `aller_retour`, `heure_retour`, `heure_retour_arrivee` | `tinyint(1)`, `time DEFAULT NULL` | Trajet retour éventuel, avec heure d'arrivée facultative |
| **`masquee`** | `tinyint(1) NOT NULL DEFAULT 0` | Permet de masquer une annonce sans la supprimer (`index.php` et `resultats.php` filtrent `a.masquee = 0`) |
| `places` | `int(11) DEFAULT 1` | `0..8` (`0` = affiché `Complet`) |
| `pref_*`, `vehicule`, `message`, `afficher_telephone`, `afficher_email` | — | Préférences héritées du profil puis personnalisables par annonce |

---

## 3. Fonctionnement détaillé du PHP page par page

### Gabarit commun (`php/entete.php` & `php/pied.php`)

- Variables injectables avant `require 'php/entete.php';` :
  - `$titre` : `<title>` de la page.
  - `$head_extra` : HTML additionnel dans `<head>` (ex. CSS Leaflet sur `annonce.php` et `mes-annonces.php`).
  - `$scripts` (utilisé avant `require 'php/pied.php';`) : tableau de chemins JS locaux (cache-bustés via `filemtime`) ou CDN.
- `php/entete.php` calcule `$utilisateur = utilisateur_connecte()` et `$page = basename($_SERVER['PHP_SELF'])` pour marquer `.active` dans la navbar (y compris `contact.php` rattaché à `index.php`), et relie les liens `Déconnexion` (desktop & offcanvas) à `#modalDeconnexion`.
- `php/pied.php` ferme `<main>`, rend le `<footer>`, les modales (`#modalAPropos`, `#modalContact`, `#modalMentions`, `#modalDeconnexion` si connecté) et charge Bootstrap JS + `$scripts`.

### `index.php` (Accueil & Recherche)

1. Charge tous les `lieux` (`id`, `libelle`, `latitude`, `longitude`) et les encode dans `data-lieux` sur `#form-recherche`.
2. Pré-remplit les critères `$_GET` (y compris lorsqu'on revient depuis `resultats.php` avec seulement `depart_id` ou `arrivee_id`).
3. Définit les 4 cartes POI `$exemples` (`IUT`, `Resto Universitaire`, `Gare`, `Centre Ville`) avec leurs images `assets/img/bb_*` et icônes SVG.
4. Récupère les **10 derniers trajets visibles non expirés** (`WHERE a.masquee = 0 AND a.places > 0`, excluant les trajets ponctuels passés et les réguliers dont `date_fin < CURDATE()`) via `ORDER BY a.id DESC LIMIT 10`.
5. Rend chaque trajet via `bb_afficher_carte_trajet()` (`php/trajet_helpers.php`) avec dates françaises (`JJ/MM/AAAA`) et `data-gps-route="1"` lorsque `heure_arrivee` est absente afin que `js/accueil.js` affine la durée via OSRM.

### `resultats.php` (Recherche géolocalisée, tri par proximité & pagination)

1. Valide strictement `date` (`Y-m-d`) et `heure` (`HH:MM`), puis résout départ et arrivée via **`resoudre_point($pdo, $texte, $id, $lat, $lon)`** (coords GPS → BDD exact → BDD `LIKE` → `geocoder_adresse()` IGN → ID). Les coordonnées résolues sont réinjectées dans le formulaire latéral et propagées par `url_page()`.
2. **Filtrage SQL** : impose `a.places > 0 AND a.masquee = 0`, gère les trajets ponctuels (`date > :date` ou `date = :date AND heure >= :heure`) et réguliers (`a.date <= :date`, `a.date_fin IS NULL OR a.date_fin >= :date`, `FIND_IN_SET(:jour, a.jours_semaine) > 0`, `a.heure >= :heure` si fournie).
3. **Tri par proximité GPS (Haversine SQL)** : calcule `dist_depart` et `dist_arrivee` en km, trie par `ROUND(dist_depart + dist_arrivee, 2) ASC, GREATEST(a.date, :date_order) ASC, a.heure ASC`.
4. **Rendu & pagination** : affiche `Exact` (`< 0.2 km`) ou `à X km` via `bb_afficher_carte_trajet()`, pagine par **`8` résultats** (`$par_page = 8`), masque la pagination si `$total_pages <= 1` et la tronque avec ellipses au-delà de `7` pages.

### `annonce.php` & `contact.php` (Fiche trajet & contact conducteur)

1. `annonce.php` valide `$_GET['id']` avec `ctype_digit`, charge l'annonce (en masquant les annonces `masquee = 1` aux non-propriétaires), réutilise `u.vehicule` si `a.vehicule` est vide, construit `$retour_url` sans boucle vis-à-vis de `contact.php`, et injecte Leaflet `1.9.4` + `js/carte.js`.
2. Affiche le panneau `Départ`/`Arrivée` (`.bb-route-grid` 3×3 avec bandeau `Aller-retour` / `Aller simple`, durée et distance mises à jour par OSRM), le mini-tableau 7 jours `.bb-days-grid` / date FR, les places `.bb-places-grid`, les 5 panneaux SVG (`assets/img/pref-*.svg`), le bloc `Véhicule`, la `Description`, et la carte conducteur pleine largeur `bb_afficher_carte_conducteur()` cliquable vers `contact.php?id=...&annonce=...` (`.stretched-link` + liens `mailto:`/`tel:` en `z-2`, protégés si déconnecté).
3. `contact.php` affiche le profil complet du conducteur (`col-12 col-lg-4`), les 5 panneaux SVG, la bio, les coordonnées (réservées aux utilisateurs connectés et respectant une annonce source non masquée), ainsi que la liste de ses autres trajets visibles (y compris expirés) via `bb_afficher_carte_trajet()`.

### `mes-annonces.php` & `php/actions_annonce.php`

1. Récupère les annonces actives du conducteur (`WHERE id_conducteur = :c` et non expirées) avec les coordonnées GPS.
2. Chaque carte intègre un conteneur `.bb-annonce-map` (initialisé par le script Leaflet inline), l'itinéraire, le voile `.bb-annonce-masquee` si `masquee == 1`, et un formulaire `POST php/actions_annonce.php` gérant **7 actions** (vérifiées avec `id_conducteur = :c`) :
   - `plus` (`LEAST(places + 1, 8)`), `moins` (`GREATEST(places - 1, 0)`), `complet` (`places = 0`)
   - `pas_cette_semaine` (`DATE_ADD(GREATEST(date, CURDATE()), INTERVAL 7 DAY)` si `regulier = 1`)
   - `masquer` (`masquee = 1`), `afficher` (`masquee = 0`), `supprimer` (`DELETE`)

### `publier.php` & `php/validation_publier.php`

1. Remplit `$d` en 3 étapes (valeurs par défaut + préférences/véhicule profil → annonce chargée via `?modifier=ID` → `$_SESSION['saisie']` en cas d'erreur).
2. `php/validation_publier.php` valide les horaires (`heure` obligatoire, `heure_arrivee` et `heure_retour_arrivee` facultatives), `date_fin >= date` et `jours[]` si régulier, résout/crée les lieux via `resoudre_lieu()`, exécute `INSERT` ou `UPDATE ... WHERE id = :id AND id_conducteur = :c`, puis redirige en PRG vers `mes-annonces.php` avec `$_SESSION['confirmation_annonce']`.

---

## 4. Points d'attention & anomalies identifiées dans le code actuel

<div class="note-squelette">
  <strong>Points PHP / HTML restant à finaliser :</strong><br>
  1. <code>php/validation_preferences.php</code> est encore <strong>manquant</strong> : <code>profil.php</code> et <code>preferences.php</code> soumettent vers ce fichier inexistant (erreur 404 à la soumission des préférences/description).<br>
  2. <code>profil.php</code> et <code>preferences.php</code> conservent deux balises redondantes <code>&lt;link href="bootstrap/..."&gt;</code> et <code>&lt;link href="style.css"&gt;</code> déjà incluses par <code>php/entete.php</code>.<br>
  3. <code>connexion.php</code> pointe le lien <em>Mot de passe oublié</em> vers <code>informations.php</code> (page qui exige d'être déjà connecté).<br>
  4. <code>publier.php</code> conserve un <code>TODO</code> sur la vérification propriétaire au chargement initial de <code>?modifier=ID</code> (<code>AND id_conducteur = :c</code> manquant dans le <code>SELECT</code>, même si le <code>UPDATE</code> dans <code>php/validation_publier.php</code> est protégé).
</div>
