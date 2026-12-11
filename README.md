# Projet SAÉ 301 Covoiturage — BlaBlamU

Portail de covoiturage étudiant pour l'IUT d'Arles (Aix-Marseille Université), développé en PHP, MySQL (PDO), JavaScript et Bootstrap 5.

## Site en ligne

- **URL du site hébergé sur le serveur de l'IUT :** <https://a-pedagoarles-mmi.aix.univ-amu.fr/s24017426/SAE_301/index.php>

---

## Recherches à saisir dans `index.php` pour afficher plusieurs résultats

Dans le formulaire de recherche de la page d'accueil (`index.php`), choisir un point de départ, un point d'arrivée, une date et une heure (les annonces de test couvrent principalement **décembre 2026** pour les trajets ponctuels et jusqu'au **printemps 2027** pour les trajets réguliers) :

| Point de départ | Point d'arrivée | Date & Heure à saisir | Ce que l'on observe dans `resultats.php` |
| :--- | :--- | :--- | :--- |
| `Gare` | `IUT` | Date : `04/12/2026` *(ou un prochain lundi/jeudi)*, Heure : `07:00` | Plusieurs annonces différentes **Gare → IUT** (ponctuelles et régulières), badge **`Exact`**, durée et pagination multi-pages (**8 trajets par page**) |
| `Miramas - Gare SNCF` | `IUT` | Date : `04/12/2026` *(ou un prochain lundi/jeudi)*, Heure : `07:00` | Plusieurs annonces interurbaines différentes **Miramas → IUT** avec badge `Aller-retour` et itinéraire routier Leaflet/OSRM dans `annonce.php` |
| `IUT` | `Centre-ville` | Date : `04/12/2026` *(ou un prochain lundi/jeudi)*, Heure : `11:30` *(ou vide)* | Plusieurs trajets intra-Arles différents (pause déjeuner et retours de fin de journée) |
| `IUT` | `Resto U` | Date : `04/12/2026` *(ou un prochain lundi/mercredi/vendredi)*, Heure : `11:30` | Plusieurs trajets courts différents vers le Resto U (réguliers et ponctuels) |
| `Avignon - Centre` *(ou « Ma position »)* | `IUT` | Date : `07/12/2026` *(ou un lundi)*, Heure : `06:30` *(ou vide)* | Tri par **proximité géographique** avec badges de distance (`à ... km`) sous le départ et l'arrivée (et géocodage inverse IGN avec « Ma position ») |

---

## Composants Bootstrap 5 utilisés dans le projet

> Toutes les 11 pages PHP publiques et authentifiées partagent le gabarit commun `php/entete.php` et `php/pied.php`.

| Composant Bootstrap | Pages où il apparaît | Classes et usages principaux |
| :--- | :--- | :--- |
| **Grid & Container** | **Toutes les pages** (`index.php`, `resultats.php`, `annonce.php`, `contact.php`, `publier.php`, `mes-annonces.php`, `connexion.php`, `inscription.php`, `profil.php`, `informations.php`, `preferences.php`) | `.container`, `.row`, `.col-*`, `.row-cols-*`, `.g-*`, `.order-*` pour la mise en page responsive et l'imbrication des cartes |
| **Navbar** | **Toutes les pages** *(via `php/entete.php`)* | `.navbar`, `.navbar-expand-lg`, `.navbar-dark`, `.navbar-brand`, `.navbar-toggler`, `.navbar-collapse`, `.navbar-nav`, `.nav-item`, `.nav-link` |
| **Offcanvas** | **Toutes les pages** *(via `php/entete.php`)* | `.offcanvas`, `.offcanvas-end`, `.offcanvas-header`, `.offcanvas-body`, `.btn-close` pour le menu tiroir mobile (`#mobileMenu`) |
| **Modal** | **Toutes les pages** *(via `php/pied.php`)*, **`inscription.php`**, **`mes-annonces.php`** | `.modal`, `.modal-dialog-centered`, `.modal-content`, `.modal-header`, `.modal-body`, `.modal-footer` : `#modalAPropos`, `#modalContact`, `#modalMentions` et `#modalDeconnexion` (gabarit global) ; `#modalInscriptionOk` (`inscription.php`) ; `#modalConfirmationAnnonce` (`mes-annonces.php`) |
| **Card & Stretched link** | **`index.php`**, **`resultats.php`**, **`annonce.php`**, **`contact.php`**, **`mes-annonces.php`**, **`profil.php`** | `.card`, `.card-body` pour les trajets, exemples, carte conducteur (`annonce.php`, `contact.php`), annonces (`mes-annonces.php`) et résumé profil (`profil.php`) ; `.stretched-link` sur `index.php`, `resultats.php`, `contact.php`, `annonce.php` (liens `mailto:`/`tel:` par-dessus en `z-2`) et `mes-annonces.php` |
| **Forms** | **`index.php`**, **`resultats.php`**, **`publier.php`**, **`connexion.php`**, **`inscription.php`**, **`profil.php`**, **`informations.php`**, **`preferences.php`** | `.form-control` (saisie texte, date, heure, email, mot de passe, description) sur ces 8 pages ; `.form-label` (`resultats.php`, `informations.php`, `profil.php`, `preferences.php`) ; `.form-select` (diplôme, année) et `.btn-check` (boutons radio d'avatar) sur `inscription.php` |
| **Dropdown** | **`index.php`**, **`resultats.php`**, **`publier.php`**, **`profil.php`** | `.dropdown-menu`, `.dropdown-item`, `.dropdown-divider` pour l'autocomplétion des lieux (`index.php`, `resultats.php`, `publier.php`) ; `.dropdown`, `.dropdown-toggle`, `.dropdown-menu`, `.dropdown-item` pour le sélecteur d'avatar (`profil.php`) |
| **Pagination** | **`resultats.php`** | `.pagination`, `.page-item`, `.page-link` (8 résultats par page, masquée si ≤ 1 page, tronquée avec ellipses au-delà de 7 pages) |
| **Badge** | **`index.php`**, **`resultats.php`**, **`annonce.php`**, **`contact.php`**, **`mes-annonces.php`** | `.badge`, `.rounded-pill`, `.text-bg-*`, `.bg-warning-subtle` pour `Aller simple` / `Aller-retour`, `Ponctuel` / `Régulier`, `Exact`, distances, `Complet`, `Masquée`, et badges `POI` / `Lieu` dans l'autocomplétion |
| **Alert** | **`index.php`**, **`resultats.php`**, **`annonce.php`**, **`contact.php`**, **`profil.php`**, **`informations.php`**, **`preferences.php`** | `.alert`, `.alert-info`, `.alert-warning`, `.alert-danger`, `.alert-success` pour les messages d'erreur, avertissements (trajet masqué, même départ/arrivée) et confirmations |
| **List group** | **`profil.php`** | `.list-group`, `.list-group-item`, `.list-group-item-action` pour les liens vers `informations.php` et `preferences.php` |
| **Button group** | **`mes-annonces.php`** | `.btn-group`, `.btn-group-sm` pour les boutons `−` / `+` de gestion rapide des places |
| **Buttons & Stacks** | **Buttons : toutes les pages** ; **Stacks : `index.php`, `resultats.php`, `contact.php`** | `.btn`, `.btn-bb-*`, `.btn-outline-light`, `.btn-outline-secondary`, `.btn-light`, `.btn-danger` ; `.vstack` pour l'empilement des cartes de trajet |

---

## Meilleure utilisation de la grille Bootstrap : `resultats.php`

La grille Bootstrap la plus complexe et la plus aboutie du projet se trouve sur **`resultats.php`** (complétée par le composant partagé `bb_afficher_carte_trajet()` dans `php/trajet_helpers.php`). Elle combine **4 niveaux de grilles imbriquées** pour passer d'un affichage mobile compact à un panneau latéral accompagné de cartes horizontales alignées sur desktop :

1. **Niveau 1 — Structure principale asymétrique (`resultats.php`)** :
   `<div class="row g-4 align-items-start">` sépare la colonne de recherche (`col-12 col-lg-4 col-xl-3`) de la liste des résultats (`col-12 col-lg-8 col-xl-9`), empilées sur mobile et côte à côte dès `lg`.
2. **Niveau 2 — Formulaire de recherche adaptatif (`resultats.php`)** :
   À l'intérieur du panneau latéral, une grille `.row.g-3` encapsule une sous-grille `.row.g-0.g-lg-3` regroupant départ et arrivée avec le bouton d'inversion mobile (`d-lg-none`), tandis que date/heure (`col-12 col-sm-8 mx-auto col-lg-12 mx-lg-0`) et bouton de validation (`col-10 mx-auto col-lg-12`) restent centrés sur mobile avant de s'aligner dans la colonne desktop.
3. **Niveau 3 — Grille interne et réordonnancement de chaque carte (`php/trajet_helpers.php`)** :
   `<div class="row align-items-center g-2 flex-grow-1 overflow-hidden">` répartit chaque carte en 3 zones responsives qui changent d'ordre selon la taille d'écran :
   - **Conducteur** (`col-12 col-lg-2 order-3 order-lg-1`) : compacté sur 1 ligne en bas sur mobile (avatar 24 px + prénom + formation), placé à gauche sur desktop ;
   - **Itinéraire** (`col-12 col-lg-7 order-2`) : au centre sur mobile comme sur desktop ;
   - **Fréquence et date/jours** (`col-12 col-lg-3 order-1 order-lg-3`) : sur 1 ligne en haut sur mobile pour économiser de la hauteur, puis placé à droite sur desktop avant le chevron latéral `.bb-card-chevron`.
4. **Niveau 4 — Sous-grille d'itinéraire symétrique (`php/trajet_helpers.php`)** :
   `<div class="row g-2 align-items-center">` divise le bloc itinéraire en deux colonnes souples de largeur égale (`col overflow-hidden` pour le départ à gauche et `col text-end overflow-hidden` pour l'arrivée à droite) autour d'un pivot central fixe (`col-auto text-center`) contenant durée et places, garantissant un centrage exact même lorsque les noms de lieux sont tronqués par `.text-truncate`.

---

# Projet SAÉ 301 Covoiturage

Squelette du site web pour la SAÉ 301/303.

## Contenu

Ce dossier contient les fichiers nécessaires pour faire marcher une version préliminaire de l'application web. Le fichier `sql/schema.sql` contient la base de données. Cette base de données a des comptes de démonstration enregistrés, notamment `user1@etu.univ-amu.fr` / `user111` et `user2@etu.univ-amu.fr` / `user222`.

## Installation

Instructions pour un déploiement local de développement sur votre ordinateur ou pour un déploiement de production sur le serveur web pédagogique.

### Développement

Chaque personne peut lancer sa propre copie avec XAMPP ; la base de données n'est pas partagée automatiquement. Étapes :

1. Installez XAMPP et démarrez Apache et MySQL.
2. Dans phpMyAdmin, créez une base de données appelée `sae301`, puis importez `sql/schema.sql`.
3. Copiez `secret_example.php` sous le nom `secret.php`, puis adaptez `DB_NAME`, `DB_USER` et `DB_PASS` à votre installation MySQL.
4. Copiez le dossier du projet dans `htdocs`.
5. Ouvrez `http://localhost/SAE_301/index.php` (ou remplacez `SAE_301` par le nom de votre dossier).

Vous trouverez plus d'explications [ici](https://aldo-gonzalez-lorenzo.pedaweb.univ-amu.fr/2025/r213-tp1.html).

### Production

Étapes :

1. Allez sur [phpMyAdmin](https://a-pedagoarles-mmi.aix.univ-amu.fr/phpmyadmin/), connectez-vous et importez le fichier `sql/schema.sql` sur votre base de données.
2. Copiez ce répertoire dans votre dossier avec FileZilla.
3. Créez `secret.php` à partir de `secret_example.php` et renseignez les identifiants de votre base de données d'hébergement.

Vous trouverez plus d'explications [ici](https://aldo-gonzalez-lorenzo.pedaweb.univ-amu.fr/2025/r213-tp2.html).

Pour une base déjà installée, exécutez la migration [`sql/migrations/2026-12-09-heure-retour-arrivee.sql`](sql/migrations/2026-12-09-heure-retour-arrivee.sql) puis [`sql/migrations/2026-12-11-indexes-et-contraintes.sql`](sql/migrations/2026-12-11-indexes-et-contraintes.sql) dans phpMyAdmin avant d'utiliser le site.

Ne partagez pas votre fichier `secret.php` : il contient les identifiants de la base de données et est volontairement exclu du dépôt. Partagez le code et `secret_example.php` ; chaque personne crée sa propre base à partir de `sql/schema.sql`. Les données restent propres à chaque installation.

## Utilisation de l'IA

Ce code a été initialement généré avec le prompt suivant :

```markdown
Fais un site web pour un portail de covoiturage à destinations des étudiants d'un diplôme. Ce site web est le squelette de base pour un projet de développement en première année, donc il doit utiliser HTML, JavaScript et PHP de base (avec PDO), et pas de CSS a priori.

La base de données contient deux tables : 

1. Table utilisateurs:
	- id
	- prenom: string, obligatoire
	- nom: string, obligatoire
	- email : string. Adresse email, unique
	- mot_de_passe : string, hashé
	- telephone : string, facultatif
	- formation : string, obligatoire
	- annee: int entre 1 et 3, obligatoire
	- avatar : string, "avatar1.png" par défaut
	- bio : text, facultatif
	- vehicule: string
	- pref_animaux: bool, vrai par défaut
	- pref_musique: bool, vrai par défaut
	- pref_non_fumeur: bool, vrai par défaut
	- pref_discussion: bool, vrai par défaut
	- pref_calme: bool, vrai par défaut
	- date_inscription: datetime

2. Table lieux:
	- id, unique
	- libelle: texte
	- latitude: real (coordonnée GPS)
	- longitude: real (coordonnée GPS)

3. Table annonces:
	- id, unique
	- id_conducteur → utilisateurs.id
	- depart : lieux.id
	- arrivee : lieux.id
	- date: date (date de depart)
	- regulier : bool (vrai pour régulier, faux pour ponctuel)
	- date_fin : date, obligatoire si regulier=True
	- jours_semaine : string, obligatoire si regulier=True.
	- heure: time
	- aller_retour: bool (vrai si c'est un aller-retour)
	- heure_retour: time, obligatoire si aller_retour=True
	- heure_retour_arrivee: time, facultative
	- places : int (nombre de places restantes, mis à jour par le conducteur)
	- pref_animaux: bool
	- pref_musique: bool
	- pref_non_fumeur: bool
	- pref_discussion: bool
	- pref_calme: bool
	- vehicule: string
	- message : text
	- afficher_telephone : bool
	- afficher_email : bool
	- date_creation : datetime

Il y a les pages suivantes :

- `index.php` est la page d'accueil et de recherche. Il y a un bouton pour se connecter. Il y a un bouton pour proposer un trajet (si on n'est pas connecté, il renvoie vers la connexion). Il y a un formulaire de recherche d'annonce où on peut saisir : 
	- Lieu de départ : on peut cliquer sur l'un de 4 options prédéfinies (IUT, Gare, Centre-ville et Resto U) ou on peut écrire (ça propose les lieux enregistrés dans la base de données)
	- Lieu d'arrivée : pareil
	- Date
	- Horaire de départ. À partir de quelle heure on veut partir
- `connexion.php` est la page de connexion. Il y a un bouton pour s'inscrire (`inscription.php`). Il y a un formulaire pour saisir l'email et le mot de passe. Il est traité par `php/validation_connection.php`.
- `php/validation_connection.php` valide la connexion. Si le compte existe, l'utilisateur est connecté et redirigé vers `index.php`. Sinon, on l'envoie vers `connexion.php` avec un message d'erreur.
- `inscription.php` est la page de connexion. Il a un formulaire pour saisir adresse email, mot de passe, prénom, nom, diplôme et année. Le formulaire est validé par `php/validation_inscription`.
- `php/validation_inscription` valide l'inscription. L'adresse email doit finir par "@etu.univ-amu.fr", le mot de passe contient au moins 6 caractères. Si c'est bon, l'utilisateur est enregistré et on affiche un message de bienvenue avec un liens vers l'accueil. Si ce n'est pas bon, on envoie l'utilisateur vers `inscription.php` avec un message d'erreur.
- `resultats.php` Il y a un rappel des critères de recherche avec un bouton pour les modifier qui envoie vers `index.php`. Il y a la liste d'annonces qui correspondent à la recherche. Les annonces sont des liens vers `annonce.php`. Chaque annonce affiche :
	- L'heure de départ
	- Les lieux de départ et de sortie
	- Le nombre de places
	- S'il est régulier, s'il est un aller-retour.
	- S'il est régulier, les jours de la semaine.
	- Si c'est un aller-retour, la date de retour
	- L'utilisateur, avec sa formation (Info ou MMI) et son année (entre 1 et 3)
- `annonce.php` affiche une annonce. Elle affiche les données de l'annonce, avec l'identité de l'utilisateur (nom, prénom, formation, année, email et téléphone)
- `publier.php` sert à créer une annonce. Un switch permet de choisir si c'est un trajet ponctuel ou régulier. On saisit :
	- Lieu de départ : une des 4 options par défaut avec un bouton radio, un lieux déjà enregistré ou un nouveau lieu (avec libellé et coordonnées GPS)
	- Lieu d'arrivée : pareil
	- Date et heure d'arrivée
	- Si trajet régulier, date de fin et des boutons pour choisir les jours de la semaine.
	- Un bouton radio pour choisir si on veut le retour, et un input pour l'heure de retour
	- Nombre de places
	- Le véhicule (par défaut, comme le profil). C'est facultatif
	- Les préférences avec des boutons radios (prédéfinies par le profil)
	- Un message facultatif
	- Paramètres de contact pour afficher le téléphone et l'adresse email (oui/non)
- `php/validation_publier.php` valide la publication d'une annonce. Si les données sont bien saisies, ajoute le trajet (et peut-être le lieu) dans la base de données et affiche un message de réussite avec un liens vers l'accueil. Sinon, retour à `publier.php` avec un message d'erreur.
- `mes-annonces.php` affiche les annonces d'un utilisateur connecté. Seulement les annonces en cours sont affichées. Chaque annonce affiche :
	- Lieux de départ et arrivée
	- Dates et heures de départ et arrivée
	- Date de fin de l'annonce si c'est un trajet régulier
	- Un formulaire pour augmenter ou réduire le nombre de places avec des boutons "+" et "-"
	- Un bouton pour modifier l'annonce qui dirige vers `publier.php` avec les données pré-renseignées
	- Un bouton pour marquer complet qui met les places restantes à zero
	- Un bouton "Pas cette semaine" pour les trajets régulier qui repousse la date de début à la semaine prochaine.
	- Un bouton pour supprimer l'annonce.
- `profil.php` est la page pour modifier le profil. Un formulaire permet de renseigner ou modifier le prénom, nom, diplôme, année, téléphone, bio, véhicule, préférences (avec des boutons radio), avatar (boutons radio). Il est traité par `php/validation_profil.php`.
- `php/validation_profil.php` valide la modification du profil. Elle met à jour la base de données et renvoie vers `profil.php`.
```