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

## 3. Intégration Squelette PHP & Bootstrap 5 (R312)

<div class="note-squelette">
  <strong>Écart Squelette :</strong> Aucun fichier <code>contact.php</code> n'est présent dans le squelette initial : <code>annonce.php</code> affiche déjà toutes les données du conducteur (<code>avatar</code>, <code>prenom</code>, <code>nom</code>, <code>formation</code>, <code>annee</code>, <code>email</code>, <code>telephone</code>, <code>bio</code> et les 5 préférences).
</div>

Deux implémentations conformes au barème R312 sont possibles :

1. **Option A — Modal Bootstrap dans `annonce.php` (recommandée pour le barème Composants 8 pts)** :
   - Le clic sur la `Carte contact` dans `annonce.php` ouvre une `#modalContact` (`.modal.fade` → `.modal-content.bb-modal`).
   - Affiche l'avatar `img/<?= e($a['avatar']) ?>`, le nom, la formation/année, la `bio`, les préférences et les moyens de contact autorisés (`mailto:` si `$a['afficher_email']`, `tel:` si `$a['afficher_telephone']`, sinon mention *« non communiqué »*).
2. **Option B — Page dédiée `contact.php?id=ID` (fidèle au parcours 12 écrans Figma)** :
   - Créer `contact.php` (PHP autorisé) reprenant la requête de `annonce.php` avec lien `<a href="annonce.php?id=<?= (int)$a['id'] ?>">` pour le bouton `< Retour`, mise en page 2 colonnes `.row.g-4` (`col-12 col-lg-4` profil gauche + `col-12 col-lg-8` infos & description droite) et boutons `mailto:` / `tel:`.
