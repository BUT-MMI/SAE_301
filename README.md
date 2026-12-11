# Projet SAÉ 301 Covoiturage — BlaBlamU

Portail de covoiturage étudiant pour l'IUT d'Arles (Aix-Marseille Université), développé en PHP, MySQL (PDO), JavaScript et Bootstrap 5.

## Site en ligne

- **URL de production :** <https://a-pedagoarles-mmi.aix.univ-amu.fr/s24017426/SAE_301/index.php>

---

## Composants Bootstrap 5 utilisés par page

> Les pages partagent toutes le gabarit commun défini dans `php/entete.php` et `php/pied.php` : **Container** (`.container`), **Navbar** (`.navbar`, `.navbar-expand-lg`, `.navbar-toggler`, `.navbar-collapse`, `.nav-link`), **Offcanvas** (`.offcanvas`, `.btn-close`), **Modals** (`#modalAPropos`, `#modalContact`, `#modalMentions`, `#modalDeconnexion` pour confirmer la déconnexion) et **Buttons** (`.btn`).

| Page | Composants et utilitaires Bootstrap 5 utilisés |
| :--- | :--- |
| **`index.php`** *(Accueil)* | **Grid** (`row`, `row-cols-2 row-cols-lg-4`, `col-*`), **Forms** (`.form-control`, `.form-label`), **Dropdowns** (`.dropdown-menu`, `.dropdown-item`, `.dropdown-divider` pour l'autocomplétion), **Cards** (`.card`), **Badges** (`.badge.rounded-pill`), **Alerts** (`.alert-info`), **Buttons** (`.btn`), **Stacks & Dividers** (`.vstack`, `.vr`) |
| **`resultats.php`** *(Résultats)* | **Grid** multi-niveaux (`row`, `col-*`), **Forms** (`.form-control`, `.form-label`), **Dropdowns** (`.dropdown-menu`, `.dropdown-item`, `.dropdown-divider`), **Cards** (`.card` via `bb_afficher_carte_trajet()`), **Badges** (`.badge.rounded-pill`), **Pagination** (`.pagination`, `.page-item`, `.page-link`), **Alerts** (`.alert-danger`, `.alert-info`, `.alert-warning`), **Buttons** (`.btn`), **Stacks & Dividers** (`.vstack`, `.vr`) |
| **`annonce.php`** *(Fiche trajet)* | **Grid** (`row`, `col-12 col-lg-6`), **Cards** (`.card`) avec **Stretched link** (`.stretched-link` sur la carte conducteur + liens `mailto:` / `tel:` au-dessus via `z-2`), **Badges** (`.badge.rounded-pill`), **Alerts** (`.alert-warning`), **Buttons** (`.btn`) |
| **`contact.php`** *(Contact conducteur)* | **Grid** (`row`, `col-12 col-lg-4` / `col-lg-8`), **Cards** (`.card` via `bb_afficher_carte_trajet()`), **Badges** (`.badge.rounded-pill`), **Alerts** (`.alert-warning`, `.alert-info`), **Buttons** (`.btn`), **Stacks & Dividers** (`.vstack`, `.vr`) |
| **`publier.php`** *(Publier / Modifier)* | **Grid** (`row`, `col-12 col-lg-6`, `col-12 col-sm-6`, `col-6`), **Forms** (`.form-control`), **Dropdowns** (`.dropdown-menu` pour l'autocomplétion des lieux), **Buttons** (`.btn`) |
| **`mes-annonces.php`** *(Mes annonces)* | **Grid** (`row row-cols-1 row-cols-sm-2 row-cols-lg-3`), **Cards** (`.card`, `.card-body`) avec **Stretched link** (`.stretched-link`), **Badges** (`.badge.rounded-pill`), **Button group** (`.btn-group.btn-group-sm`), **Buttons** (`.btn`), **Modal** (`.modal`, `.modal-dialog`, `.modal-content`, `.modal-header`, `.modal-body`, `.modal-footer`) |
| **`connexion.php`** *(Connexion)* | **Grid** (`col-12 col-md-6 mx-auto`), **Forms** (`.form-control`), **Buttons** (`.btn`) |
| **`inscription.php`** *(Inscription)* | **Grid** (`.container`, `.row`, `col-12 col-md-6`), **Forms** (`.form-control`), **Dropdowns** (`.dropdown`, `.dropdown-toggle`, `.dropdown-menu`, `.dropdown-item`), **Buttons** (`.btn`) |
| **`profil.php`** *(Profil)* | **Grid** (`.row`, `col-12 col-md-10 col-lg-9`), **Cards** (`.card`, `.card-body`), **Badges** (`.badge.rounded-circle`), **List group** (`.list-group`, `.list-group-item-action`), **Forms & Checks** (`.form-check`, `.form-control`), **Alerts** (`.alert-success`, `.alert-danger`), **Buttons** (`.btn`) |
| **`informations.php`** *(Mes informations)* | **Grid** (`.row`, `col-12 col-md-10 col-lg-8`, `col-md-6`), **Forms** (`.form-label`, `.form-control`), **Alerts** (`.alert-success`, `.alert-danger`), **Buttons** (`.btn`) |
| **`preferences.php`** *(Mes préférences)* | **Grid** avec réordonnancement responsive (`order-1`, `order-2`, `col-md-2` / `col-md-8`), **Forms & Checks** (`.form-check`, `.form-control`), **Alerts** (`.alert-success`, `.alert-danger`), **Buttons** (`.btn`) |

---

## Meilleure grille Bootstrap : `resultats.php`

La grille Bootstrap la plus complexe et la plus aboutie du projet se trouve dans **`resultats.php`** (complétée par le composant partagé `bb_afficher_carte_trajet()` dans `php/trajet_helpers.php`). Elle combine **4 niveaux de grilles imbriquées** pour passer d'une mise en page verticale compacte sur mobile à un affichage en panneau latéral + cartes horizontales alignées sur desktop :

1. **Niveau 1 — Structure principale asymétrique (`resultats.php`)** :
   `<div class="row g-4 align-items-start">` sépare la colonne de recherche (`col-12 col-lg-4 col-xl-3`) de la liste des résultats (`col-12 col-lg-8 col-xl-9`), empilées sur mobile et côte à côte dès `lg`.
2. **Niveau 2 — Formulaire de recherche adaptatif (`resultats.php`)** :
   À l'intérieur du panneau latéral, une grille `.row.g-3` encapsule une sous-grille `.row.g-0.g-lg-3` regroupant départ et arrivée avec le bouton d'inversion mobile (`d-lg-none`), tandis que date/heure (`col-11 col-sm-7 col-lg-12`) et bouton de validation (`col-10 mx-auto col-lg-12`) s'adaptent aux contraintes de la colonne.
3. **Niveau 3 — Grille interne de chaque carte de trajet (`php/trajet_helpers.php`)** :
   `<div class="row align-items-center g-1 g-lg-2 flex-grow-1 overflow-hidden">` répartit chaque carte en 3 zones responsives : conducteur (`col-12 col-lg-2`), bloc itinéraire (`col-12 col-lg-7`) et fréquence/badges (`col-12 col-lg-3`), empilées sur mobile puis alignées sur une seule ligne horizontale sur desktop.
4. **Niveau 4 — Sous-grille d'itinéraire symétrique (`php/trajet_helpers.php`)** :
   `<div class="row g-2 align-items-center">` divise le bloc itinéraire en deux colonnes souples de largeur égale (`col overflow-hidden` pour le départ à gauche et `col text-end overflow-hidden` pour l'arrivée à droite) autour d'un pivot central fixe (`col-auto text-center`) contenant la durée et le nombre de places, garantissant un centrage parfait même avec des noms de lieux longs tronqués par `.text-truncate`.

---

## Recherches conseillées pour tester des résultats intéressants

> Emplacement dédié : modifie ou complète ce tableau avec tes recherches favorites pour les démonstrations.

| Départ | Arrivée | Date & Heure | Ce qu'il faut observer |
| :--- | :--- | :--- | :--- |
| `Gare` | `IUT` | Prochain **lundi** ou **jeudi** à `07:00` | Plusieurs résultats avec **pagination multi-pages**, mélange de trajets ponctuels et réguliers, et badge **`Exact`** |
| `Miramas - Gare SNCF` | `IUT` | Prochain **mercredi** à `07:00` | Trajets interurbains avec **durée GPS OSRM**, badges Aller-retour, puis clique sur une fiche pour voir la carte Leaflet et l'itinéraire routier |
| `Avignon - Centre` | `Centre-ville` | Prochain **lundi** à `07:00` | Démonstration du **tri par proximité** avec badges de distance (`à ... km`) sous les lieux de départ et d'arrivée |
| *Utiliser « Ma position »* | `IUT` | Date du jour, heure vide | Pré-remplissage par géolocalisation + **géocodage inverse IGN** et classement de tous les trajets du plus proche au plus éloigné |
| *(À compléter)* | *(À compléter)* | *(À compléter)* | *(Notes de démonstration)* |

---

# Projet SAÉ 301 Covoiturage

Squelette du site web pour la SAÉ 301/303.

## Contenu

Ce dossier contient les fichiers nécessaires pour faire marcher une version préliminaire de l'application web. Le fichier `sql/schema.sql` contient la base de données. Cette base de données a deux comptes enregistrés : `user1/user123` et `user2/user200`.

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

Pour une base déjà installée, exécutez la migration [`sql/migrations/2026-12-09-heure-retour-arrivee.sql`](sql/migrations/2026-12-09-heure-retour-arrivee.sql) dans phpMyAdmin avant d'utiliser le nouveau champ d'arrivée du retour.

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