# BlaBlamU — Documentation Design, UI & Squelette PHP

Documentation technique de référence pour transformer le **squelette PHP / MySQL (SAE 301/303)** en l'interface **BlaBlamU** (covoiturage étudiant amU, *« Sans frais ni pression »*), fidèlement aux maquettes Figma **`BlaBlamU (copie)`** et aux exigences **Bootstrap 5 du cours R312**.

> **Source Figma (lecture seule) :** [BlaBlamU (copie)](https://www.figma.com/design/jiTd8OHwMBWyoyn4Wwmjwp/BlaBlamU--copie-?node-id=0-1) — FileKey `jiTd8OHwMBWyoyn4Wwmjwp` · 3 pages : `Charte graphique` (`0:1`), `Mobile` (`11:2`), `PC` (`11:3`).

<div class="note-squelette">
  <strong>Conditions d'achèvement &amp; Barème R312 (/20) :</strong><br>
  • <strong>Parcours utilisateur</strong> alignés avec le persona étudiant · <strong>Bootstrap 5</strong> responsive · Déploiement sur le <strong>serveur web pédagogique</strong>.<br>
  • <strong>Barème Front :</strong> Mise en page responsive (grille Bootstrap) <strong>8 pts</strong> · Composants Bootstrap (navbar, offcanvas, modales…) <strong>8 pts</strong> · Esthétique CSS &amp; JS <strong>4 pts</strong>.<br>
  • <strong>Règle IA :</strong> L'utilisation raisonnée d'une IA générative est tolérée <em>uniquement pour le code PHP</em>. Voir <a href="#/implementation/consignes-et-bareme-r312">Consignes &amp; Barème R312</a>.
</div>

---

## Synthèse rapide de l'identité visuelle

| Élément | Valeur de référence (Figma) |
| :--- | :--- |
| **Formats maquettes** | Mobile : `375px` de large (`812px` à `1128px` de haut) · Desktop (PC) : `1280 × 720px` |
| **Fond principal** | `#090B10` (`--primary-color`) |
| **Panneaux & Footer** | `#000000` (`--primary-dark`) |
| **Titres de sections & bordures** | `#3478F6` (`--secondary-color`) |
| **Boutons CTA & actions** | `#B08AE8` (`--accent-color`) · État actif / hover : `#8039E9` (`--accent-dark`) · Lien actif : `#DAC4FB` (`--accent-light`) |
| **Surface des cartes & champs** | `#FFFFFF` (`--blanc`) · Texte secondaire / champs : `#4E495B` (`--primary-light` / `--gris`) et `#68717A` |
| **Typographie** | Titres : `SUSE Mono` (Bold `700`, ExtraBold `800`) · Corps & UI : `Golos Text` (`400`) & `Inter` (`400` / `600`) |
| **Logo SVG (`amU`)** | `Monument Grotesk` · Fond `#8039E9` (`logo_normal.svg`, `favicon_normal.svg`, `logo_tag_normal.svg`) |
| **Avatars du squelette** | 4 PNG prêts à l'emploi dans `img/` (`avatar1.png` à `avatar4.png`, constante `AVATARS` dans `config.php`) |

---

## Comment utiliser cette documentation pour coder l'interface

1. **Prendre en main les consignes et le squelette** : lisez [Consignes & Barème R312](implementation/consignes-et-bareme-r312.md) et [Architecture squelette PHP/SQL](implementation/architecture-squelette.md) (tables SQL, scripts `php/`, champs de formulaires, comptes de test `user111` / `user222` et écarts Figma ↔ PHP).
2. **Importer Bootstrap 5, les polices et tokens** : démarrez par [Tokens CSS & Bootstrap](implementation/tokens-css-et-bootstrap.md) pour configurer `php/entete.php`, `php/pied.php`, les variables `:root` et les surcharges Bootstrap 5.
3. **Valider les fondations** : consultez [Couleurs](fondations/couleurs.md), [Typographie](fondations/typographie.md), [Grilles & espacements](fondations/grilles-et-espacements.md) (avec correspondance grille Bootstrap) et [Logos & assets](fondations/logos-et-assets.md) (incluant les avatars).
4. **Construire les briques réutilisables** : assemblez la [Navigation & Footer](composants/navigation-et-footer.md) (`navbar` + `offcanvas` + modales footer), les [Boutons & actions](composants/boutons-et-actions.md), les [Formulaires & champs](composants/formulaires-et-champs.md), les [Cartes & listes](composants/cartes-et-listes.md) et la [Pagination & menus contextuels](composants/navigation-secondaire.md) (`dropdown`, `pagination`, `modal`).
5. **Assembler les 12 écrans sur les pages PHP** : suivez chaque fiche écran (captures Mobile & Desktop, dimensions exactes et section *Intégration Squelette PHP & Bootstrap 5*).

---

## Inventaire des 12 écrans & correspondance PHP

| # | Écran | Fichier PHP | Mobile (`375px`) | Desktop (`1280×720`) | Fiche détaillée |
| :-: | :--- | :--- | :--- | :--- | :--- |
| 1 | **Accueil et Recherche** | `index.php` | `11:246` (`375×825`) | `120:546` | [Accueil et Recherche](ecrans/accueil-et-recherche.md) |
| 2 | **Résultats** | `resultats.php` | `64:144` (`375×812`) | `120:547` | [Résultats](ecrans/resultats.md) |
| 3 | **Fiche trajet** | `annonce.php` | `64:164` (`375×1128`) | `120:548` | [Fiche trajet](ecrans/fiche-trajet.md) |
| 4 | **Contact** | `annonce.php` *(ou `contact.php` à créer)* | `96:1144` (`375×868`) | `103:978` | [Contact](ecrans/contact.md) |
| 5 | **Inscription** | `inscription.php` | `64:184` (`375×812`) | `120:549` | [Inscription & Connexion](ecrans/authentification.md) |
| 6 | **Connexion** | `connexion.php` | `64:204` (`375×812`) | `120:550` | [Inscription & Connexion](ecrans/authentification.md) |
| 7 | **Publier un trajet** | `publier.php` | `64:224` (`375×1007`) | `120:551` | [Publier & Modifier un trajet](ecrans/publier-et-modifier.md) |
| 8 | **Modifier le trajet** | `publier.php?modifier=ID` | `96:1249` (`375×1007`) | `103:1047` | [Publier & Modifier un trajet](ecrans/publier-et-modifier.md) |
| 9 | **Mes annonces** | `mes-annonces.php` | `64:244` (`375×812`) | `120:552` | [Mes annonces](ecrans/mes-annonces.md) |
| 10 | **Profil** | `profil.php` | `66:375` (`375×812`) | `120:553` | [Profil, Informations & Préférences](ecrans/profil-infos-preferences.md) |
| 11 | **Informations** | `profil.php` *(onglet/section)* | `96:1003` (`375×812`) | `103:1001` | [Profil, Informations & Préférences](ecrans/profil-infos-preferences.md) |
| 12 | **Préférences** | `profil.php` *(onglet/section)* | `96:1071` (`375×812`) | `103:1024` | [Profil, Informations & Préférences](ecrans/profil-infos-preferences.md) |
