ALTER TABLE `annonces`
  ADD INDEX `idx_annonces_recherche` (`masquee`, `places`, `regulier`, `date`, `date_fin`);

ALTER TABLE `annonces`
  ADD CONSTRAINT `chk_annonces_places_non_negatif` CHECK (`places` >= 0);
