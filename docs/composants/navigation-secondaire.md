# Pagination & menus contextuels

<span class="node-badge">Simple Pagination (86:1067)</span> <span class="node-badge">Menu 3 points (96:901)</span> <span class="node-badge">Menu point d'intérêt (150:1137 · 150:1247)</span>

---

## 1. `Simple Pagination` (`86:1067`)

Utilisée en bas des écrans **Résultats** et **Mes annonces** (Mobile & Desktop).

<figure class="mockup-single">
  <img src="assets/mockups/comp-pagination.png" alt="Composant Simple Pagination Figma" style="max-width:300px;">
  <figcaption>Composants Mobile — Simple Pagination (node 86:1067, 284 × 40px)</figcaption>
</figure>

| Propriété | Valeur exacte |
| :--- | :--- |
| **Conteneur** | `display: flex`, `gap: 4px`, largeur totale `284px`, hauteur `40px` |
| **Padding & rayon d'un item** | `padding: 12px 16px`, `border-radius: 4px` |
| **Item Normal** | Fond `#FFFFFF`, `border: 1px solid #E9ECEF`, texte `#6C757D` (`Inter` Regular `16px / 16px`) |
| **Item Actif (`1`)** | Fond `#8039E9` (`--accent-dark`), `border: 1px solid #7749F8`, texte `#FFFFFF` |
| **Item Disabled (`Prev`)** | Fond `#FFFFFF`, `border: 1px solid #E9ECEF`, icône / texte `#ADB5BD` |
| **Icônes chevrons** | `chevron-left` et `chevron-right`, `16 × 16px` |

---

## 2. `Menu 3 points` (`96:901`)

Menu contextuel affiché au clic sur les 3 points verticaux d'une `Carte Annonces` dans l'écran **Mes annonces** (Mobile).

<figure class="mockup-single">
  <img src="assets/mockups/comp-menu-3-points.png" alt="Composant Menu 3 points Figma" style="max-width:140px;">
  <figcaption>Composants Mobile — Menu 3 points (node 96:901, 108 × 123px)</figcaption>
</figure>

| Propriété | Valeur exacte |
| :--- | :--- |
| **Dimensions** | `108 × 123px` |
| **Fond** | `#FFFFFF` |
| **Bouton fermer (`Croix Fermer`)** | `17 × 17px` en haut à droite (`left: 87px`, `top: 3px`) |
| **Actions (de haut en bas)** | `Modifier` (`top: 20px`, `#000000`) · `Complet` (`top: 47px`, `#000000`) · `Masquer` (`#000000`) · `Supprimer` (`#FF0000`) |
| **Typographie** | `Inter` Regular `14px / 14px` (`left: 7px`) |

---

## 3. `Menu point d'intérêt` (`150:1137` / `150:1247`)

Menu déroulant rapide associé au bouton circulaire `Point d'intérêt` (`L`) des champs Départ / Arrivée pour choisir directement un point d'intérêt fréquent.

<figure class="mockup-single">
  <img src="assets/mockups/comp-menu-poi.png" alt="Composant Menu point d'intérêt Figma" style="max-width:140px;">
  <figcaption>Composants — Menu point d'intérêt (Mobile 150:1137 : 108 × 129px · Desktop 150:1247 : 112 × 129px)</figcaption>
</figure>

| Propriété | Valeur exacte |
| :--- | :--- |
| **Dimensions** | `108 × 129px` (Mobile) · `112 × 129px` (Desktop) |
| **Fond** | `#FFFFFF` |
| **Typographie** | `Golos Text` Regular `16px / 28px`, `#000000`, `left: 7px` |
| **Liste des options** | 1. `IUT` (`top: 10px`) · 2. `Gare` (`top: 38px`) · 3. `Crous` (`top: 66px`) · 4. `Centre ville` (`top: 94px`) |

---

## 4. Implémentation Bootstrap 5 & raccordement PHP

### A. `Simple Pagination` → `<ul class="pagination">`
- Le squelette (`resultats.php` et `mes-annonces.php`) charge actuellement toutes les lignes sans pagination SQL.
- Pour activer le composant Bootstrap `.pagination` : ajouter un paramètre `?page=1` côté PHP avec `LIMIT` / `OFFSET` (ex. `4` résultats par page sur `resultats.php`, `8` cartes par page sur `mes-annonces.php`) tout en conservant les critères `$_GET` dans les liens de pagination.

### B. `Menu 3 points` → Bootstrap `dropdown` + `modal` (`mes-annonces.php`)

Remplace le bloc de boutons bruts par un menu déroulant accessible sur **Mobile et Desktop** :

```html
<div class="dropdown">
  <button class="btn btn-sm btn-outline-secondary" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Actions sur l'annonce">
    <i class="bi bi-three-dots-vertical"></i>
  </button>
  <ul class="dropdown-menu dropdown-menu-end bb-dropdown">
    <li><a class="dropdown-item" href="publier.php?modifier=<?= (int)$a['id'] ?>">Modifier</a></li>
    <li>
      <form method="post" action="php/actions_annonce.php">
        <input type="hidden" name="id" value="<?= (int)$a['id'] ?>">
        <button class="dropdown-item" type="submit" name="action" value="complet">Complet</button>
      </form>
    </li>
    <?php if ($a['regulier']): ?>
      <li>
        <form method="post" action="php/actions_annonce.php">
          <input type="hidden" name="id" value="<?= (int)$a['id'] ?>">
          <button class="dropdown-item" type="submit" name="action" value="pas_cette_semaine">Pas cette semaine</button>
        </form>
      </li>
    <?php endif; ?>
    <li><hr class="dropdown-divider"></li>
    <li>
      <button type="button" class="dropdown-item text-danger" data-bs-toggle="modal" data-bs-target="#modalSupprimer" data-annonce-id="<?= (int)$a['id'] ?>">
        Supprimer
      </button>
    </li>
  </ul>
</div>
```

> **Note :** L'action `Masquer` de la maquette Figma correspond à `pas_cette_semaine` (trajet régulier repoussé de 7 jours) ou `complet` (`places = 0`) dans `php/actions_annonce.php`.

### C. `Menu point d'intérêt` → Bootstrap `dropdown` (`index.php`, `resultats.php`)

Les 4 options du menu POI correspondent aux **4 premiers IDs de la table `lieux`** (`sql/schema.sql`) :
- `1` → `IUT`
- `2` → `Gare`
- `3` → `Centre-ville`
- `4` → `Resto U` *(libellé « Crous » dans la maquette Figma)*

Un clic sur un élément du `dropdown` Bootstrap renseigne en JavaScript le champ `depart_libelle` (ou `arrivee_libelle`) et coche le radio `depart_id` (ou `arrivee_id`) correspondant.
