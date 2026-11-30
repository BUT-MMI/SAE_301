# Vue d'ensemble des écrans & parcours

Les maquettes Figma couvrent **12 écrans** déclinés intégralement en **Mobile (`375px`)** et en **Desktop (`1280 × 720px`)**, à raccorder sur les **8 pages PHP** du squelette SAE 301/303.

---

## 1. Tableau récapitulatif des 12 écrans

| # | Écran | Fichier(s) PHP | Mobile (Node ID · Taille) | Desktop (Node ID · Taille) | Lien navbar actif (Desktop) | Fiche |
| :-: | :--- | :--- | :--- | :--- | :--- | :--- |
| 1 | **Accueil et Recherche** | `index.php` | `11:246` · `375×825` | `120:546` · `1280×720` | `Accueil et recherche` | [Accueil et Recherche](ecrans/accueil-et-recherche.md) |
| 2 | **Résultats** | `resultats.php` | `64:144` · `375×812` | `120:547` · `1280×720` | `Accueil et recherche` | [Résultats](ecrans/resultats.md) |
| 3 | **Fiche trajet** | `annonce.php` | `64:164` · `375×1128` | `120:548` · `1280×720` | `Accueil et recherche` | [Fiche trajet](ecrans/fiche-trajet.md) |
| 4 | **Contact** | `annonce.php` *(modal)* ou `contact.php` *(à créer)* | `96:1144` · `375×868` | `103:978` · `1280×720` | `Accueil et recherche` | [Contact](ecrans/contact.md) |
| 5 | **Inscription** | `inscription.php` → `php/validation_inscription.php` | `64:184` · `375×812` | `120:549` · `1280×720` | `Connexion` | [Inscription & Connexion](ecrans/authentification.md) |
| 6 | **Connexion** | `connexion.php` → `php/validation_connection.php` | `64:204` · `375×812` | `120:550` · `1280×720` | `Connexion` | [Inscription & Connexion](ecrans/authentification.md) |
| 7 | **Publier un trajet** | `publier.php` → `php/validation_publier.php` | `64:224` · `375×1007` | `120:551` · `1280×720` | `Publier un trajet` | [Publier & Modifier un trajet](ecrans/publier-et-modifier.md) |
| 8 | **Modifier le trajet** | `publier.php?modifier=ID` | `96:1249` · `375×1007` | `103:1047` · `1280×720` | `Mes annonces` / `Publier un trajet` | [Publier & Modifier un trajet](ecrans/publier-et-modifier.md) |
| 9 | **Mes annonces** | `mes-annonces.php` → `php/actions_annonce.php` | `64:244` · `375×812` | `120:552` · `1280×720` | `Mes annonces` | [Mes annonces](ecrans/mes-annonces.md) |
| 10 | **Profil** | `profil.php` → `php/validation_profil.php` | `66:375` · `375×812` | `120:553` · `1280×720` | `Profil` | [Profil, Informations & Préférences](ecrans/profil-infos-preferences.md) |
| 11 | **Informations** | `profil.php` *(onglet/section)* | `96:1003` · `375×812` | `103:1001` · `1280×720` | `Profil` | [Profil, Informations & Préférences](ecrans/profil-infos-preferences.md) |
| 12 | **Préférences** | `profil.php` *(onglet/section)* | `96:1071` · `375×812` | `103:1024` · `1280×720` | `Profil` | [Profil, Informations & Préférences](ecrans/profil-infos-preferences.md) |

---

## 2. Parcours de navigation entre écrans (alignés avec le squelette)

### Parcours Passager (Recherche & Contact)

1. **`index.php` (Accueil et Recherche)** → soumission `GET` (`Rechercher`) ou clic sur un raccourci POI / trajet récent → **`resultats.php`**.
2. **`resultats.php` (Résultats)** → clic sur une carte `Trajet` (`annonce.php?id=ID`) → **`annonce.php` (Fiche trajet)**. *(Bouton `Modifier les critères` renvoyant vers `index.php` avec `http_build_query($_GET)` ou modification directe dans le panneau latéral).*
3. **`annonce.php` (Fiche trajet)** → clic sur la `Carte contact` du conducteur → **Modal Bootstrap Contact** ou page dédiée **`contact.php?id=ID`** (avec bouton/lien `< Retour` vers `annonce.php?id=ID`).

### Parcours Conducteur (Publication & Gestion)

1. **Navigation** (`navbar` / `offcanvas`) → **`publier.php`** (protégé par `exiger_connexion()` : redirige vers `connexion.php` si non connecté) → `POST php/validation_publier.php`.
2. **`mes-annonces.php`** (protégé par `exiger_connexion()`) → boutons `-` / `+` places et menu `dropdown` (`Modifier` → `publier.php?modifier=ID`, `Complet`, `Pas cette semaine` si `regulier = 1`, `Supprimer` via **Modal Bootstrap** → `POST php/actions_annonce.php`).

### Parcours Compte & Profil

1. **Navigation** → **`connexion.php`** (`POST php/validation_connection.php`) ↔ lien **`inscription.php`** (`POST php/validation_inscription.php`).
2. **Navigation** (connecté) → **`profil.php`** (`POST php/validation_profil.php`) :
   - Lien `Voir mes annonces` → **`mes-annonces.php`**
   - Onglet / section **Informations** (identité, diplôme, année, téléphone, véhicule, avatar `img/avatar1..4.png`)
   - Onglet / section **Préférences** (5 préférences `PREFERENCES` + `bio`)
   - Action **Déconnexion** → **`php/deconnexion.php`** → retour `index.php`.
