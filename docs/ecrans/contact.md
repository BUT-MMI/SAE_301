# Contact

<span class="node-badge">Mobile 96:1144 (375×868)</span> <span class="node-badge">Desktop 103:978 (1280×720)</span>

Page de contact d'un conducteur permettant de consulter ses autorisations et sa description avant d'engager la prise de contact.

<div class="mockup-compare">
  <figure class="mockup-card">
    <img src="assets/mockups/mobile-contact.png" alt="Mobile Contact">
    <figcaption>Mobile — 96:1144 (375 × 868px)</figcaption>
  </figure>
  <figure class="mockup-card">
    <img src="assets/mockups/desktop-contact.png" alt="Desktop Contact">
    <figcaption>Desktop — 103:978 (1280 × 720px)</figcaption>
  </figure>
</div>

---

## 1. Structure Mobile (`96:1144` · `375 × 868px`)

| Zone | Position & dimensions | Détails visuels |
| :--- | :--- | :--- |
| **Nav Bar** | `top: 0`, `h: 72px` | Fond `#090B10` |
| **Titre `Contact`** | `top: 102px` (centre), `w: 351px` | `SUSE Mono` ExtraBold `32px`, `#FFFFFF`, centré |
| **Lien `< Retour`** | `left: 28px`, `top: 146px` (centre) | `Golos Text 16px / 28px`, `#FFFFFF` |
| **Avatar profil** | `left: 138px`, `top: 191px`, `100 × 100px` | Cercle centré (`#D9D9D9` dans la capture) |
| **`Prénom Nom`** | `left: 22px`, `top: 319px` (centre) | `SUSE Mono` Bold `24px`, `#3478F6` |
| **`Autorisés`** | `left: 22px`, `top: 364px` (centre) | `SUSE Mono` Bold `24px`, `#3478F6` · Checkboxes `Musique` / `Animaux` en dessous |
| **`Description`** | `left: 22px`, `top: 484px` (centre) | `SUSE Mono` Bold `24px`, `#3478F6` |
| **Zone texte `Description`** | `left: 12px`, `top: 508px`, `w: 351px`, `h: 114px` | `#FFFFFF`, `border: 1px solid #DEE2E6`, `rounded: 6px`, `padding: 16px`, placeholder `#ADB5BD` |
| **Bouton `Contacter`** | `left: 138px`, `top: 676px`, `w: 110px`, `h: 44px` | `Btn Contact`, fond `#B08AE8`, `rounded: 6px`, `Inter` SemiBold `16px` `#FFFFFF` |
| **Footer** | `top: 783px`, `h: 85px` | Fond `#000000` |

---

## 2. Structure Desktop (`103:978` · `1280 × 720px`)

Conteneur principal à `left: 64px`, `top: 108px`, `w: 1152px`, `h: 504px`.

| Zone | Position & dimensions | Détails visuels |
| :--- | :--- | :--- |
| **Navigation desktop** | `top: 0`, `h: 72px` | Fond `#090B10` |
| **Titre `Contact`** | `left: 0`, `top: 0`, `w: 1152px` | `SUSE Mono` ExtraBold `40px`, `#FFFFFF` |
| **Lien `< Retour`** | `left: 0`, `top: 64px` (centre) | `Golos Text 16px / 28px`, `#FFFFFF` |
| **Colonne gauche : `Profil à contacter`** | `left: 0`, `top: 80px`, `w: 352px`, `h: 340px` | Panneau `#000000`, `rounded: 8px` · Avatar `100 × 100px` (`left: 126px`, `top: 50px` interne) + `Prénom Nom` centré à `top: 270px` (`Golos Text 16px`, `#FFFFFF`) |
| **Colonne droite : `Informations de contact`** | `left: 392px`, `top: 80px`, `w: 760px`, `h: 350px` | Panneau `#000000`, `rounded: 8px` |
| ↳ `Autorisés` | `left: 24px`, `top: 20px` | Label `Golos Text 16px` `#3478F6` · Checkboxes `Musique` (`left: 24px`, `top: 56px`) et `Animaux` (`left: 220px`, `top: 56px`), texte `Inter 16px` `#FFFFFF` |
| ↳ `Description` | `left: 24px`, `top: 122px` | Label `Golos Text 16px` `#3478F6` · Zone `#FFFFFF` (`left: 24px`, `top: 160px`, `w: 712px`, `h: 166px`, `border: 1px solid #DEE2E6`, `rounded: 6px`, texte `#4E495B`) |
| **Bouton `Contacter`** | `left: 864px`, `top: 450px`, `w: 288px`, `h: 48px` | Fond `#B08AE8`, `rounded: 6px`, `Golos Text 16px` `#FFFFFF`, aligné à droite sous le panneau d'informations |
| **Footer** | `top: 648px`, `h: 72px` | Fond `#000000` |

---

## 3. Implémentation actuelle (`contact.php` + `php/trajet_helpers.php`)

<div class="note-squelette">
  <strong>Page dédiée :</strong> L'écran Contact est implémenté sur une page complète <code>contact.php</code> (accessible depuis la carte conducteur de <code>annonce.php</code> via <code>contact.php?id=&lt;id_conducteur&gt;&amp;annonce=&lt;id_annonce&gt;</code>). La modale globale <code>#modalContact</code> reste présente dans <code>php/pied.php</code> pour contacter l'équipe depuis le pied de page.
</div>

- **Validation & sécurité (`contact.php`)** :
  - Valide `$_GET['id']` (et le paramètre optionnel `$_GET['annonce']`) via `ctype_digit` ; affiche une alerte `.alert.alert-warning` si le conducteur est introuvable.
  - Charge les droits d'affichage (`afficher_email`, `afficher_telephone`) depuis l'annonce source uniquement si elle appartient au conducteur et n'est pas masquée pour un non-propriétaire (sinon repli sur les annonces visibles du conducteur).
  - Calcule le lien `< Retour` vers `annonce.php?id=...` ou la page précédente autorisée, et récupère les autres trajets visibles (`masquee = 0`) du conducteur, y compris les trajets expirés (historique conservé sur la fiche contact).
- **Grille Bootstrap à 2 colonnes de même hauteur (`row g-4 align-items-stretch`)** :
  - **Colonne gauche (`.col-12.col-lg-4.d-flex`)** — fiche complète `.bb-panel.p-4.w-100.h-100` :
    - Avatar, nom complet (`prenom` `nom`), formation et année (`Étudiant ...`).
    - Bloc **Préférences** : 5 panneaux de signalisation SVG (`assets/img/pref-*.svg`) générés par `bb_infos_preferences()`.
    - Bloc **Description** : bio de l'utilisateur dans un encadré blanc `.bg-white.text-dark`.
    - Bloc **Coordonnées** : réservé aux utilisateurs connectés (`$u !== null`, sinon encart `.alert-info` avec lien vers `connexion.php`), respectant les flags `afficher_email` et `afficher_telephone` avec liens `mailto:` / `tel:` et mention `Non communiqué` sinon.
  - **Colonne droite (`.col-12.col-lg-8.d-flex`)** — `.bb-panel.p-4.w-100.h-100` :
    - Liste en `.vstack.gap-3` des annonces de covoiturage du conducteur rendues avec le composant partagé `bb_afficher_carte_trajet()` (`js/accueil.js` chargé en pied de page).
