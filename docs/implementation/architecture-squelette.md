# Architecture du squelette PHP / MySQL

<span class="node-badge">SAE 301 / 303</span> <span class="node-badge">PHP 8 + PDO · MariaDB</span>

Ce document décrit l'architecture réelle du **squelette applicatif** fourni dans le dépôt afin de raccorder fidèlement les maquettes **Figma BlaBlamU** et l'intégration **Bootstrap 5 (R312)** aux scripts PHP, aux formulaires et à la base de données existants.

---

## 1. Inventaire complet des fichiers du squelette

### Pages principales (racine du projet)

| Fichier | Accès | Rôle |
| :--- | :--- | :--- |
| `index.php` | Public | Accueil, formulaire de recherche (`GET resultats.php`) et liste des 10 derniers trajets |
| `resultats.php` | Public | Filtrage des annonces par départ, arrivée, date, jour et heure minimale |
| `annonce.php` | Public | Fiche détaillée d'un trajet (`?id=`) et coordonnées du conducteur |
| `connexion.php` | Public | Formulaire de connexion (`POST php/validation_connection.php`) |
| `inscription.php` | Public | Formulaire d'inscription (`POST php/validation_inscription.php`) |
| `publier.php` | Connecté (`exiger_connexion()`) | Création d'annonce ou modification (`?modifier=ID`) |
| `mes-annonces.php` | Connecté (`exiger_connexion()`) | Liste des annonces en cours du conducteur et actions rapides |
| `profil.php` | Connecté (`exiger_connexion()`) | Modification complète du profil, avatar et préférences |

### Templates, scripts de traitement et configuration

| Fichier | Rôle |
| :--- | :--- |
| `config.php` | Constantes (`JOURS`, `AVATARS`, `PREFERENCES`) et helpers (`getPDO()`, `e()`, sessions, `nom_lieu()`, `resoudre_lieu()`) |
| `secret_example.php` | Modèle de configuration BDD (`DB_NAME`, `DB_USER`, `DB_PASS`) à dupliquer vers `secret.php` |
| `secret.php` | Identifiants locaux / pédagogiques (ignoré par `.gitignore`, **ne pas commiter**) |
| `php/entete.php` | En-tête HTML commun (`<!DOCTYPE html>`, `<head>`, `<nav>`) |
| `php/pied.php` | Fermeture HTML commune (`</body></html>`) |
| `php/validation_connection.php` | Vérifie email + `password_verify()`, régénère la session (`$_SESSION['utilisateur']`) |
| `php/validation_inscription.php` | Valide email `@etu.univ-amu.fr`, mot de passe (`>= 6` car.), insère dans `utilisateurs` |
| `php/deconnexion.php` | Détruit la session et redirige vers `index.php` |
| `php/validation_publier.php` | Valide les données de `publier.php`, crée un nouveau lieu si besoin, `INSERT` ou `UPDATE` dans `annonces` |
| `php/actions_annonce.php` | Actions POST sur `mes-annonces.php` (`plus`, `moins`, `complet`, `pas_cette_semaine`, `supprimer`) |
| `php/validation_profil.php` | Met à jour `utilisateurs` et `$_SESSION['utilisateur']['prenom']` |

### Ressources front & base de données

| Fichier / dossier | Rôle |
| :--- | :--- |
| `js/publier.js` | Affiche/masque `#section-regulier`, `#section-retour`, `#nouveau-depart` et `#nouveau-arrivee` |
| `img/avatar1.png` … `avatar4.png` | 4 avatars disponibles pour les comptes utilisateurs |
| `assets/logo/` & `assets/fonts/` | 9 SVG du logo `amU` et 8 fontes `Monument Grotesk` (`.ttf`) |
| `sql/schema.sql` | Script de création et de peuplement initial de la base MariaDB/MySQL |

---

## 2. Schéma MySQL (`sql/schema.sql`)

La base de données s'articule autour de **3 tables** (`utf8mb4_general_ci`, moteur `InnoDB`).

### Table `utilisateurs`

| Colonne | Type | Contraintes / Défaut |
| :--- | :--- | :--- |
| `id` | `int(11)` | `PRIMARY KEY`, `AUTO_INCREMENT` |
| `prenom`, `nom` | `varchar(100)` | `NOT NULL` |
| `email` | `varchar(100)` | `NOT NULL`, `UNIQUE` (`@etu.univ-amu.fr` à l'inscription) |
| `mot_de_passe` | `varchar(255)` | `NOT NULL` (hash `password_hash(..., PASSWORD_DEFAULT)`) |
| `telephone` | `varchar(20)` | `NULL` |
| `formation` | `varchar(20)` | `NOT NULL` (`MMI` ou `Info`) |
| `annee` | `tinyint(4)` | `NOT NULL`, `CHECK (annee BETWEEN 1 AND 3)` |
| `avatar` | `varchar(100)` | `NOT NULL DEFAULT 'avatar1.png'` |
| `bio` | `text` | `NULL` |
| `vehicule` | `varchar(100)` | `NULL` |
| `pref_animaux`, `pref_musique`, `pref_non_fumeur`, `pref_discussion`, `pref_calme` | `tinyint(1)` | `NOT NULL DEFAULT 1` |
| `date_inscription` | `datetime` | `NOT NULL DEFAULT current_timestamp()` |

### Table `lieux` et 6 points pré-enregistrés

| Colonne | Type | Rôle |
| :--- | :--- | :--- |
| `id` | `int(11)` | `PRIMARY KEY`, `AUTO_INCREMENT` |
| `libelle` | `varchar(150)` | Nom affiché dans les boutons radio, `<datalist>` et `<select>` |
| `latitude`, `longitude` | `double` | Coordonnées GPS (exploitables pour une carte interactive) |

**Lieux insérés par défaut dans `sql/schema.sql` :**

| `id` | `libelle` | `latitude` | `longitude` |
| :-: | :--- | :--- | :--- |
| `1` | `IUT` | `43.6723` | `4.6397` |
| `2` | `Gare` | `43.6847` | `4.6318` |
| `3` | `Centre-ville` | `43.6749` | `4.6268` |
| `4` | `Resto U` | `43.6736` | `4.6279` |
| `5` | `Nîmes - Gare SNCF` | `43.832664800083` | `4.3659850400683` |
| `6` | `Marseille - Metro Noailles` | `43.297359979891` | `5.3810416424084` |

### Table `annonces`

| Colonne | Type | Contraintes / Défaut |
| :--- | :--- | :--- |
| `id` | `int(11)` | `PRIMARY KEY`, `AUTO_INCREMENT` |
| `id_conducteur` | `int(11)` | `FK -> utilisateurs(id) ON DELETE CASCADE` |
| `depart`, `arrivee` | `int(11)` | `FK -> lieux(id)` |
| `date` | `date` | `NOT NULL` (date du trajet ou date de début si régulier) |
| `regulier` | `tinyint(1)` | `NOT NULL DEFAULT 0` |
| `date_fin` | `date` | `NULL` (obligatoire si `regulier = 1`) |
| `jours_semaine` | `varchar(50)` | `NULL` (ex. `'lun,mar,mer,jeu,ven'`) |
| `heure` | `time` | `NOT NULL` (heure de départ) |
| `aller_retour` | `tinyint(1)` | `NOT NULL DEFAULT 0` |
| `heure_retour` | `time` | `NULL` (obligatoire si `aller_retour = 1`) |
| `places` | `int(11)` | `NOT NULL DEFAULT 1` (borné `0..8` dans `actions_annonce.php`, `1..8` dans `publier.php`) |
| `pref_animaux`, `pref_musique`, `pref_non_fumeur`, `pref_discussion`, `pref_calme` | `tinyint(1)` | `NOT NULL DEFAULT 1` |
| `vehicule` | `varchar(100)` | `NULL` |
| `message` | `text` | `NULL` |
| `afficher_telephone`, `afficher_email` | `tinyint(1)` | `NOT NULL DEFAULT 0` |
| `date_creation` | `datetime` | `NOT NULL DEFAULT current_timestamp()` |

---

## 3. Constantes et helpers (`config.php`)

- **`JOURS`** : `['lun', 'mar', 'mer', 'jeu', 'ven', 'sam', 'dim']`
- **`AVATARS`** : `['avatar1.png', 'avatar2.png', 'avatar3.png', 'avatar4.png']`
- **`PREFERENCES`** : `pref_animaux => 'Animaux'`, `pref_musique => 'Musique'`, `pref_non_fumeur => 'Non-fumeur'`, `pref_discussion => 'Discussion'`, `pref_calme => 'Calme'`
- **Fonctions disponibles** :
  - `getPDO()` : singleton PDO configuré en `ERRMODE_EXCEPTION` et `FETCH_ASSOC`.
  - `e($valeur)` : échappement `htmlspecialchars(..., ENT_QUOTES, 'UTF-8')`.
  - `demarrer_session()`, `utilisateur_connecte()`, `exiger_connexion($redirection = 'connexion.php')`.
  - `checked($condition)`, `selected($condition)`.
  - `nom_lieu($pdo, $id)` et `resoudre_lieu($pdo, $champ, $libelle_champ, &$erreurs)`.

---

## 4. Comptes de test vérifiés

Les deux comptes suivants sont présents dans `sql/schema.sql` (leurs hash bcrypt ont été vérifiés directement) :

| ID | Email | Mot de passe réel | Identité | Avatar | Véhicule |
| :-: | :--- | :--- | :--- | :--- | :--- |
| `1` | `user1@etu.univ-amu.fr` | `user111` | Emma User1 (`MMI`, année `1`) | `avatar1.png` | `Renault Twingo jaune` |
| `2` | `user2@etu.univ-amu.fr` | `user222` | Enzo User2 (`Info`, année `2`) | `avatar2.png` | `Citroën C3` |

<div class="note-squelette">
  <strong>Points d'attention sur les fichiers d'origine du dépôt :</strong><br>
  • Le <code>README.md</code> racine mentionne par erreur <code>user1/user123</code> et <code>user2/user200</code> : les mots de passe valides pour le dump SQL sont bien <code>user111</code> et <code>user222</code> (affichés dans <code>connexion.php</code>).<br>
  • Le fichier <code>secret_example.php</code> définit <code>DB_NAME</code> à <code>'sae-301'</code> (avec tiret), tandis que <code>sql/schema.sql</code> et <code>README.md</code> nomment la base <code>sae301</code> (sans tiret). Veillez à aligner <code>secret.php</code> sur le nom exact de votre base locale ou pédagogique.
</div>

---

## 5. Synthèse des écarts Maquettes Figma ↔ Squelette PHP

| Sujet | Maquettes Figma | Squelette PHP actuel | Recommandation d'intégration |
| :--- | :--- | :--- | :--- |
| **Écran Contact** | Écran dédié `Contact` | Absent : coordonnées affichées en bas de `annonce.php` | Créer `contact.php?id=` **ou** ouvrir une **Modal Bootstrap** depuis la carte conducteur de `annonce.php` |
| **Écrans Profil** | 3 écrans séparés (`Profil`, `Informations`, `Préférences`) | 1 seule page `profil.php` (tous les champs dans un `<form>`) | Structurer `profil.php` avec une carte résumé en haut et 2 onglets Bootstrap (`nav-tabs` : *Informations* / *Préférences*) |
| **Inscription** | Prénom, Nom, Email (`@etu.univ-amu.com`), Mot de passe, Upload image | Exige `formation` (`MMI`/`Info`), `annee` (`1..3`), email `@etu.univ-amu.fr`, mdp `>= 6` car. ; pas d'upload fichier | Conserver les champs PHP obligatoires et le domaine `@etu.univ-amu.fr` ; laisser le choix des 4 avatars dans `profil.php` |
| **Préférences** | 2 cases (`Musique`, `Animaux`) | **5 préférences** (`Animaux`, `Musique`, `Non-fumeur`, `Discussion`, `Calme`) | Afficher les 5 préférences dynamiquement via `foreach (PREFERENCES ...)` |
| **Horaires & durée** | Départ + durée + arrivée (`7h → 30 min → 7h30`) | `annonces.heure` (départ uniquement) et `heure_retour` si `aller_retour = 1` | Afficher l'heure de départ et, si `aller_retour = 1`, l'heure de retour |
| **Jours & places** | 5 jours (`L M M J V`), 5 places (`1..5`) | **7 jours** (`JOURS` `lun..dim`), **1 à 8 places**, `type_trajet` (`ponctuel`/`regulier`), `date_fin` | Supporter les 7 jours et les 8 places (ou groupe de boutons) sans casser la validation PHP |
| **Points d'intérêt** | `IUT`, `Gare`, `Crous`, `Centre ville` | `1: IUT`, `2: Gare`, `3: Centre-ville`, `4: Resto U` + création d'un nouveau lieu (`nouveau` + GPS) | Mapper le POI `Crous` sur l'ID `4` (`Resto U`) et garder la section nouveau lieu dans `publier.php` |

---

## 6. Évolutions PHP recommandées (tolérées avec aide IA raisonnée)

Conformément aux consignes R312 (*« Développer d'autres fonctionnalités en PHP si nécessaire »*), les améliorations PHP suivantes rendent l'interface fidèle aux maquettes et corrigent les `TODO` du squelette :

1. **Sécurité de modification (`publier.php`)** : ligne 54, filtrer `WHERE id = :id AND id_conducteur = :c` (avec redirection ou erreur si l'annonce n'appartient pas à `$u['id']`), comme déjà fait dans `php/actions_annonce.php`.
2. **Réinjection des champs nouveau lieu (`publier.php`)** : pré-remplir `depart_libelle`, `depart_lat`, `depart_lon` (et `arrivee_*`) depuis `$d` si la validation échoue après avoir choisi `+ Nouveau lieu`.
3. **Affichage de l'avatar dans les listes (`index.php` et `resultats.php`)** : ajouter `u.avatar` dans les requêtes `SELECT` afin d'afficher `img/<?= e($r['avatar']) ?>` sur les cartes `Trajet`.
4. **Coordonnées GPS pour la carte (`annonce.php`)** : sélectionner `l1.latitude AS depart_lat, l1.longitude AS depart_lon, l2.latitude AS arrivee_lat, l2.longitude AS arrivee_lon` pour tracer le trajet sur une carte (ex. Leaflet).
5. **Pages de confirmation (`php/validation_inscription.php` et `php/validation_publier.php`)** : remplacer les pages HTML brutes de fin de script par un gabarit incluant `entete.php`/`pied.php` stylé en Bootstrap 5 (ou rediriger avec un paramètre de succès).
6. **Pagination SQL** : ajouter un calcul `COUNT(*)` + `LIMIT` / `OFFSET` sur `resultats.php` et `mes-annonces.php` pour brancher le composant `Simple Pagination`.
