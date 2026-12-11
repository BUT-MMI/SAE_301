# BlaBlamU — Documentation Technique & UI

Documentation technique de référence de l'application **BlaBlamU** (projet SAE 301/303 — covoiturage étudiant amU, *« Sans frais ni pression »*), couvrant à la fois les maquettes Figma **`BlaBlamU (copie)`** et le **fonctionnement actuel du code PHP, JavaScript, CSS et Bootstrap 5 (R312)**.

> **Source Figma (lecture seule) :** [BlaBlamU (copie)](https://www.figma.com/design/jiTd8OHwMBWyoyn4Wwmjwp/BlaBlamU--copie-?node-id=0-1) — FileKey `jiTd8OHwMBWyoyn4Wwmjwp` · 3 pages : `Charte graphique` (`0:1`), `Mobile` (`11:2`), `PC` (`11:3`).

<div class="note-squelette">
  <strong>Conditions d'achèvement &amp; Barème R312 (/20) :</strong><br>
  • <strong>Parcours utilisateur</strong> alignés avec le persona étudiant · <strong>Bootstrap 5</strong> responsive · Déploiement sur le <strong>serveur web pédagogique</strong>.<br>
  • <strong>Barème Front :</strong> Mise en page responsive (grille Bootstrap) <strong>8 pts</strong> · Composants Bootstrap (navbar, offcanvas, modales…) <strong>8 pts</strong> · Esthétique CSS &amp; JS <strong>4 pts</strong>.<br>
  • <strong>Règle IA :</strong> L'utilisation raisonnée d'une IA générative est tolérée <em>uniquement pour le code PHP</em>. Voir <a href="#/implementation/consignes-et-bareme-r312">Consignes &amp; Barème R312</a>.
</div>

---

## Synthèse de la stack & de l'identité visuelle

| Élément | Valeur actuelle dans le projet |
| :--- | :--- |
| **Framework CSS/JS** | **Bootstrap 5.3** hébergé en local (`bootstrap/`) + surcharges dans `style.css` (`953` lignes) |
| **JavaScript & APIs** | `js/accueil.js` (autocomplétion IGN, géolocalisation + géocodage inverse, OSRM), `js/carte.js` (Leaflet + OSRM), `js/publier.js` |
| **Base de données** | MariaDB/MySQL (`sql/schema.sql`) : `12` utilisateurs, `12` lieux, `36` trajets (`heure_arrivee`, `heure_retour_arrivee`, `masquee`) |
| **Fond principal & panneaux** | `#090B10` (`--primary-color`) · Panneaux & Footer : `#000000` (`--primary-dark`) |
| **Titres, bordures & CTA** | `#3478F6` (`--secondary-color`) · CTA : `#B08AE8` (`--accent-color`) / `#8039E9` (`--accent-dark`) / `#DAC4FB` (`--accent-light`) |
| **Typographie** | `SUSE Mono` (`700`/`800`), `Golos Text` (`400..700`), `Inter` (`400..800`), `Monument Grotesk` |
| **Assets applicatifs** | `assets/logo/` (`9` SVG), `assets/icons/` (`7` SVG), `assets/img/` (`4` avatars, `4` photos POI, `5` icônes POI/interface + `10` panneaux SVG de préférences `pref-*.svg`) |

---

## Comment naviguer dans cette documentation

1. **Comprendre le PHP & la BDD** : consultez [Architecture PHP & SQL](implementation/architecture-squelette.md) (pages, scripts `php/`, schéma SQL, `heure_arrivee`, `masquee`, comptes de test et points à corriger).
2. **Comprendre le JS & les APIs externes** : consultez [JavaScript & APIs](implementation/javascript-et-apis.md) (`js/accueil.js`, `js/carte.js`, `js/publier.js`, script inline de `mes-annonces.php`, IGN, GeoJS, Leaflet, OSRM).
3. **Maîtriser le CSS & Bootstrap** : consultez [CSS, Tokens & Bootstrap](implementation/tokens-css-et-bootstrap.md) (classes `.bb-*`, variables `:root`, composants Bootstrap 5 utilisés) et [Consignes & Barème R312](implementation/consignes-et-bareme-r312.md).
4. **Vérifier les fondations & composants** : parcourez les sections **Fondations** et **Composants**.
5. **Contrôler chaque écran** : chaque fiche écran compare la maquette Figma et l'implémentation PHP/JS/Bootstrap actuelle.

---

## Inventaire des 12 écrans & correspondance PHP actuelle

| # | Écran | Fichier PHP | Mobile (`375px`) | Desktop (`1280×720`) | Fiche détaillée |
| :-: | :--- | :--- | :--- | :--- | :--- |
| 1 | **Accueil et Recherche** | `index.php` | `11:246` (`375×825`) | `120:546` | [Accueil et Recherche](ecrans/accueil-et-recherche.md) |
| 2 | **Résultats** | `resultats.php` | `64:144` (`375×812`) | `120:547` | [Résultats](ecrans/resultats.md) |
| 3 | **Fiche trajet** | `annonce.php` | `64:164` (`375×1128`) | `120:548` | [Fiche trajet](ecrans/fiche-trajet.md) |
| 4 | **Contact** | `contact.php` | `96:1144` (`375×868`) | `103:978` | [Contact](ecrans/contact.md) |
| 5 | **Inscription** | `inscription.php` | `64:184` (`375×812`) | `120:549` | [Inscription & Connexion](ecrans/authentification.md) |
| 6 | **Connexion** | `connexion.php` | `64:204` (`375×812`) | `120:550` | [Inscription & Connexion](ecrans/authentification.md) |
| 7 | **Publier un trajet** | `publier.php` | `64:224` (`375×1007`) | `120:551` | [Publier & Modifier un trajet](ecrans/publier-et-modifier.md) |
| 8 | **Modifier le trajet** | `publier.php?modifier=ID` | `96:1249` (`375×1007`) | `103:1047` | [Publier & Modifier un trajet](ecrans/publier-et-modifier.md) |
| 9 | **Mes annonces** | `mes-annonces.php` | `64:244` (`375×812`) | `120:552` | [Mes annonces](ecrans/mes-annonces.md) |
| 10 | **Profil** | `profil.php` | `66:375` (`375×812`) | `120:553` | [Profil, Informations & Préférences](ecrans/profil-infos-preferences.md) |
| 11 | **Informations** | `informations.php` | `96:1003` (`375×812`) | `103:1001` | [Profil, Informations & Préférences](ecrans/profil-infos-preferences.md) |
| 12 | **Préférences** | `preferences.php` *(+ inline sur `profil.php`)* | `96:1071` (`375×812`) | `103:1024` | [Profil, Informations & Préférences](ecrans/profil-infos-preferences.md) |
