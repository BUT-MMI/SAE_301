-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: localhost
-- Generation Time: Dec 04, 2026 at 10:52 AM
-- Server version: 10.4.28-MariaDB
-- PHP Version: 8.2.4

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET FOREIGN_KEY_CHECKS = 0;
START TRANSACTION;
SET time_zone = "+00:00";

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `sae301`
--

DROP TABLE IF EXISTS `annonces`, `lieux`, `utilisateurs`;

-- --------------------------------------------------------

--
-- Table structure for table `annonces`
--

CREATE TABLE `annonces` (
  `id` int(11) NOT NULL,
  `id_conducteur` int(11) NOT NULL,
  `depart` int(11) NOT NULL,
  `arrivee` int(11) NOT NULL,
  `date` date NOT NULL,
  `regulier` tinyint(1) NOT NULL DEFAULT 0,
  `date_fin` date DEFAULT NULL,
  `jours_semaine` varchar(50) DEFAULT NULL,
  `heure` time NOT NULL,
  `heure_arrivee` time DEFAULT NULL,
  `aller_retour` tinyint(1) NOT NULL DEFAULT 0,
  `heure_retour` time DEFAULT NULL,
  `heure_retour_arrivee` time DEFAULT NULL,
  `masquee` tinyint(1) NOT NULL DEFAULT 0,
  `places` int(11) NOT NULL DEFAULT 1 CHECK (`places` >= 0),
  `pref_animaux` tinyint(1) NOT NULL DEFAULT 1,
  `pref_musique` tinyint(1) NOT NULL DEFAULT 1,
  `pref_non_fumeur` tinyint(1) NOT NULL DEFAULT 1,
  `pref_discussion` tinyint(1) NOT NULL DEFAULT 1,
  `pref_calme` tinyint(1) NOT NULL DEFAULT 1,
  `vehicule` varchar(100) DEFAULT NULL,
  `message` text DEFAULT NULL,
  `afficher_telephone` tinyint(1) NOT NULL DEFAULT 0,
  `afficher_email` tinyint(1) NOT NULL DEFAULT 0,
  `date_creation` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `annonces`
--

INSERT INTO `annonces` (`id`, `id_conducteur`, `depart`, `arrivee`, `date`, `regulier`, `date_fin`, `jours_semaine`, `heure`, `aller_retour`, `heure_retour`, `places`, `pref_animaux`, `pref_musique`, `pref_non_fumeur`, `pref_discussion`, `pref_calme`, `vehicule`, `message`, `afficher_telephone`, `afficher_email`, `date_creation`) VALUES
(1, 1, 1, 3, '2026-12-01', 0, NULL, NULL, '12:10:00', 0, NULL, 1, 0, 1, 0, 1, 0, 'Renault Twingo jaune', NULL, 1, 1, '2026-11-25 13:19:17'),
(2, 1, 2, 1, '2026-12-02', 0, NULL, NULL, '07:45:00', 0, NULL, 1, 0, 1, 0, 1, 0, 'Renault Twingo jaune', 'Arrivée avant 8h', 0, 1, '2026-11-25 13:21:28'),
(3, 1, 1, 5, '2026-12-01', 1, '2026-12-18', 'lun,mar,mer,jeu,ven', '17:30:00', 0, NULL, 2, 0, 1, 0, 1, 0, 'Renault Twingo jaune', NULL, 1, 1, '2026-11-25 13:30:13'),
(4, 2, 6, 1, '2026-11-23', 1, '2027-04-02', 'lun,mar,jeu,ven', '06:45:00', 1, '17:30:00', 3, 0, 0, 1, 1, 1, 'Citroën C3', NULL, 0, 0, '2026-11-25 13:47:42'),
-- Gare (2) -> IUT (1) : 10 trajets à partir du 2026-12-04 (3 pages de pagination)
(5, 3, 2, 1, '2026-12-04', 0, NULL, NULL, '07:35:00', 1, '17:40:00', 3, 0, 1, 1, 1, 0, 'Peugeot 208 blanche', 'Départ devant le parvis de la gare SNCF.', 1, 1, '2026-12-01 09:00:00'),
(6, 4, 2, 1, '2026-12-04', 1, '2027-02-28', 'lun,mar,jeu,ven', '07:50:00', 1, '18:00:00', 2, 1, 1, 1, 1, 0, 'Renault Clio IV', 'Trajet quotidien pour les cours de 8h.', 1, 1, '2026-12-01 09:15:00'),
(7, 5, 2, 1, '2026-12-05', 0, NULL, NULL, '08:15:00', 0, NULL, 4, 0, 0, 1, 0, 1, 'Dacia Sandero', 'Ambiance calme le matin.', 0, 1, '2026-12-01 09:30:00'),
(8, 6, 2, 1, '2026-12-07', 1, '2027-03-15', 'lun,mer,ven', '08:30:00', 1, '17:15:00', 2, 0, 1, 1, 1, 0, 'Volkswagen Polo', 'Passage rapide par l\'avenue Stalingrad.', 1, 1, '2026-12-01 10:00:00'),
(9, 7, 2, 1, '2026-12-08', 0, NULL, NULL, '09:10:00', 0, NULL, 1, 1, 1, 0, 1, 0, 'Fiat 500 rouge', 'Dernière place disponible.', 1, 0, '2026-12-01 10:15:00'),
(10, 8, 2, 1, '2026-12-09', 1, '2027-01-31', 'mar,jeu', '07:40:00', 1, '16:30:00', 3, 0, 1, 1, 0, 1, 'Toyota Yaris hybride', NULL, 0, 1, '2026-12-01 10:30:00'),
(11, 9, 2, 1, '2026-12-10', 0, NULL, NULL, '10:05:00', 0, NULL, 2, 1, 0, 1, 1, 1, 'Opel Corsa', 'Idéal pour les TD de 10h30.', 1, 1, '2026-12-01 11:00:00'),
(12, 10, 2, 1, '2026-12-11', 0, NULL, NULL, '13:15:00', 1, '18:15:00', 3, 0, 1, 1, 1, 0, 'Ford Fiesta', 'Trajet de l\'après-midi.', 1, 1, '2026-12-01 11:15:00'),
(13, 11, 2, 1, '2026-12-14', 1, '2027-04-30', 'lun,mar,mer,jeu,ven', '07:55:00', 1, '17:30:00', 3, 0, 1, 1, 1, 0, 'Peugeot 308', 'Départ pile à l\'heure, merci de prévenir avant.', 1, 1, '2026-12-01 11:30:00'),
(14, 12, 2, 1, '2026-12-15', 0, NULL, NULL, '08:45:00', 0, NULL, 6, 1, 1, 1, 1, 0, 'Renault Trafic', 'Grand véhicule avec beaucoup de places.', 1, 1, '2026-12-01 11:45:00'),
-- IUT (1) -> Centre-ville (3) : 6 trajets (2 pages)
(15, 1, 1, 3, '2026-12-04', 0, NULL, NULL, '12:15:00', 1, '13:45:00', 2, 0, 1, 0, 1, 0, 'Renault Twingo jaune', 'Pause déjeuner en centre-ville.', 1, 1, '2026-12-02 08:30:00'),
(16, 3, 1, 3, '2026-12-04', 1, '2027-02-20', 'lun,jeu,ven', '17:30:00', 0, NULL, 3, 0, 1, 1, 1, 0, 'Peugeot 208 blanche', 'Dépose place de la République.', 1, 1, '2026-12-02 09:00:00'),
(17, 5, 1, 3, '2026-12-06', 0, NULL, NULL, '16:45:00', 0, NULL, 4, 0, 0, 1, 0, 1, 'Dacia Sandero', NULL, 0, 1, '2026-12-02 09:30:00'),
(18, 7, 1, 3, '2026-12-08', 1, '2027-03-10', 'mar,mer', '18:05:00', 0, NULL, 2, 1, 1, 0, 1, 0, 'Fiat 500 rouge', 'Retour vers les Arènes.', 1, 0, '2026-12-02 10:00:00'),
(19, 9, 1, 3, '2026-12-11', 0, NULL, NULL, '12:30:00', 0, NULL, 3, 1, 0, 1, 1, 1, 'Opel Corsa', NULL, 1, 1, '2026-12-02 10:30:00'),
(20, 11, 1, 3, '2026-12-16', 0, NULL, NULL, '17:15:00', 0, NULL, 2, 0, 1, 1, 1, 0, 'Peugeot 308', 'Départ du parking étudiants.', 1, 1, '2026-12-02 11:00:00'),
-- IUT (1) -> Resto U (4) : 5 trajets (2 pages)
(21, 2, 1, 4, '2026-12-04', 1, '2027-03-31', 'lun,mar,mer,jeu,ven', '12:05:00', 1, '13:35:00', 3, 0, 1, 1, 1, 0, 'Citroën C3', 'Aller-retour Crous chaque midi.', 0, 1, '2026-12-02 11:20:00'),
(22, 4, 1, 4, '2026-12-04', 0, NULL, NULL, '12:20:00', 1, '13:45:00', 2, 1, 1, 1, 1, 0, 'Renault Clio IV', 'On part juste après le CM.', 1, 1, '2026-12-02 11:40:00'),
(23, 6, 1, 4, '2026-12-07', 0, NULL, NULL, '11:55:00', 1, '13:20:00', 3, 0, 1, 1, 1, 0, 'Volkswagen Polo', NULL, 1, 1, '2026-12-02 12:00:00'),
(24, 8, 1, 4, '2026-12-09', 1, '2027-01-25', 'lun,mer', '12:10:00', 0, NULL, 2, 0, 1, 1, 0, 1, 'Toyota Yaris hybride', NULL, 0, 1, '2026-12-02 12:15:00'),
(25, 10, 1, 4, '2026-12-12', 0, NULL, NULL, '12:30:00', 1, '13:50:00', 3, 0, 1, 1, 1, 0, 'Ford Fiesta', 'Si besoin je passe aussi par la résidence.', 1, 1, '2026-12-02 12:30:00'),
-- Miramas - Gare SNCF (7) -> IUT (1) : 5 trajets (2 pages, idéal pour tester la carte Leaflet)
(26, 3, 7, 1, '2026-12-04', 1, '2027-04-15', 'lun,mar,mer,jeu,ven', '07:10:00', 1, '17:30:00', 3, 0, 1, 1, 1, 0, 'Peugeot 208 blanche', 'Passage par Saint-Martin-de-Crau possible.', 1, 1, '2026-12-03 08:00:00'),
(27, 5, 7, 1, '2026-12-05', 0, NULL, NULL, '07:20:00', 1, '18:00:00', 4, 0, 0, 1, 0, 1, 'Dacia Sandero', 'RDV parking dépose-minute Miramas.', 0, 1, '2026-12-03 08:15:00'),
(28, 7, 7, 1, '2026-12-08', 1, '2027-02-28', 'mar,jeu', '07:30:00', 1, '17:00:00', 2, 1, 1, 0, 1, 0, 'Fiat 500 rouge', NULL, 1, 0, '2026-12-03 08:30:00'),
(29, 9, 7, 1, '2026-12-10', 0, NULL, NULL, '09:00:00', 0, NULL, 3, 1, 0, 1, 1, 1, 'Opel Corsa', 'Trajet direct par la N113.', 1, 1, '2026-12-03 08:45:00'),
(30, 12, 7, 1, '2026-12-14', 1, '2027-03-30', 'lun,mer,ven', '07:15:00', 1, '17:45:00', 5, 1, 1, 1, 1, 0, 'Renault Trafic', 'Beaucoup de place pour sacs et matériel.', 1, 1, '2026-12-03 09:00:00'),
-- Autres trajets régionaux et cas limites (complet, autres villes)
(31, 4, 8, 1, '2026-12-05', 1, '2027-03-20', 'lun,mar,jeu', '07:00:00', 1, '17:45:00', 3, 1, 1, 1, 1, 0, 'Renault Clio IV', 'Départ Avignon Porte de l\'Oulle.', 1, 1, '2026-12-03 09:30:00'),
(32, 6, 9, 1, '2026-12-06', 1, '2027-04-10', 'lun,mer,ven', '07:20:00', 1, '18:00:00', 2, 0, 1, 1, 1, 0, 'Volkswagen Polo', 'Départ Salon centre.', 1, 1, '2026-12-03 10:00:00'),
(33, 8, 10, 1, '2026-12-07', 0, NULL, NULL, '07:40:00', 1, '17:15:00', 3, 0, 1, 1, 0, 1, 'Toyota Yaris hybride', 'Départ gare de Tarascon.', 0, 1, '2026-12-03 10:15:00'),
(34, 10, 11, 1, '2026-12-08', 1, '2027-02-15', 'lun,mar,mer,jeu,ven', '07:45:00', 1, '17:30:00', 3, 0, 1, 1, 1, 0, 'Ford Fiesta', 'Passage par la mairie de St-Martin.', 1, 1, '2026-12-03 10:30:00'),
(35, 11, 12, 1, '2026-12-09', 0, NULL, NULL, '07:15:00', 1, '18:10:00', 0, 0, 1, 1, 1, 0, 'Peugeot 308', 'Trajet déjà complet pour test.', 1, 1, '2026-12-03 10:45:00'),
(36, 2, 1, 2, '2026-12-04', 1, '2027-03-31', 'lun,mar,jeu,ven', '17:35:00', 0, NULL, 3, 0, 1, 1, 1, 0, 'Citroën C3', 'Dépose devant la gare pour le train de 17h52.', 0, 1, '2026-12-03 11:00:00');

-- --------------------------------------------------------

--
-- Table structure for table `lieux`
--

CREATE TABLE `lieux` (
  `id` int(11) NOT NULL,
  `libelle` varchar(150) NOT NULL,
  `latitude` double NOT NULL,
  `longitude` double NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `lieux`
--

INSERT INTO `lieux` (`id`, `libelle`, `latitude`, `longitude`) VALUES
(1, 'IUT', 43.6723, 4.6397),
(2, 'Gare', 43.6847, 4.6318),
(3, 'Centre-ville', 43.6749, 4.6268),
(4, 'Resto U', 43.6736, 4.6279),
(5, 'Nîmes - Gare SNCF', 43.832664800083, 4.3659850400683),
(6, 'Marseille - Metro Noailles', 43.297359979891, 5.3810416424084),
(7, 'Miramas - Gare SNCF', 43.5806, 5.0016),
(8, 'Avignon - Centre', 43.9493, 4.8055),
(9, 'Salon-de-Provence', 43.6406, 5.0972),
(10, 'Tarascon - Gare', 43.8058, 4.6642),
(11, 'Saint-Martin-de-Crau', 43.6397, 4.8128),
(12, 'Istres - Centre', 43.5152, 4.9891);

-- --------------------------------------------------------

--
-- Table structure for table `utilisateurs`
--

CREATE TABLE `utilisateurs` (
  `id` int(11) NOT NULL,
  `prenom` varchar(100) NOT NULL,
  `nom` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `mot_de_passe` varchar(255) NOT NULL,
  `telephone` varchar(20) DEFAULT NULL,
  `formation` varchar(20) NOT NULL,
  `annee` tinyint(4) NOT NULL CHECK (`annee` between 1 and 3),
  `avatar` varchar(100) NOT NULL DEFAULT 'avatar1.png',
  `bio` text DEFAULT NULL,
  `vehicule` varchar(100) DEFAULT NULL,
  `pref_animaux` tinyint(1) NOT NULL DEFAULT 1,
  `pref_musique` tinyint(1) NOT NULL DEFAULT 1,
  `pref_non_fumeur` tinyint(1) NOT NULL DEFAULT 1,
  `pref_discussion` tinyint(1) NOT NULL DEFAULT 1,
  `pref_calme` tinyint(1) NOT NULL DEFAULT 1,
  `date_inscription` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `utilisateurs`
-- (Comptes de test : user1@etu.univ-amu.fr / user111, user2@etu.univ-amu.fr / user222, comptes 3..12 / user111)
--

INSERT INTO `utilisateurs` (`id`, `prenom`, `nom`, `email`, `mot_de_passe`, `telephone`, `formation`, `annee`, `avatar`, `bio`, `vehicule`, `pref_animaux`, `pref_musique`, `pref_non_fumeur`, `pref_discussion`, `pref_calme`, `date_inscription`) VALUES
(1, 'Emma', 'User1', 'user1@etu.univ-amu.fr', '$2y$10$jsNlQhuD4ALQOXpQCpX.DuOkqNpT9z0YocYW9C2l23Juan4UBMkHm', '06 11 11 11 11', 'MMI', 1, 'avatar1.png', 'Exemple de profil', 'Renault Twingo jaune', 0, 1, 0, 1, 0, '2026-11-25 12:12:24'),
(2, 'Enzo', 'User2', 'user2@etu.univ-amu.fr', '$2y$10$sEM14.rIAEQAAT6y80mJDOPxQ/cXl.LHr4RwR4wSqj/6SVg426ff.', NULL, 'Info', 2, 'avatar2.png', NULL, 'Citroën C3', 1, 1, 1, 1, 1, '2026-11-25 12:13:16'),
(3, 'Raphaël', 'Martin', 'raphael.martin@etu.univ-amu.fr', '$2y$10$jsNlQhuD4ALQOXpQCpX.DuOkqNpT9z0YocYW9C2l23Juan4UBMkHm', '06 21 34 56 78', 'MMI', 2, 'avatar3.png', 'Étudiant en MMI 2, je fais le trajet depuis Miramas tous les matins.', 'Peugeot 208 blanche', 0, 1, 1, 1, 0, '2026-11-26 09:10:00'),
(4, 'Chloé', 'Bernard', 'chloe.bernard@etu.univ-amu.fr', '$2y$10$jsNlQhuD4ALQOXpQCpX.DuOkqNpT9z0YocYW9C2l23Juan4UBMkHm', '06 32 45 67 89', 'Info', 3, 'avatar4.png', 'Alternante en informatique, trajets réguliers sur Arles et Avignon.', 'Renault Clio IV', 1, 1, 1, 1, 0, '2026-11-26 11:20:00'),
(5, 'Lucas', 'Petit', 'lucas.petit@etu.univ-amu.fr', '$2y$10$jsNlQhuD4ALQOXpQCpX.DuOkqNpT9z0YocYW9C2l23Juan4UBMkHm', NULL, 'Info', 1, 'avatar2.png', 'Conduite souple, idéal pour réviser ou dormir le matin.', 'Dacia Sandero', 0, 0, 1, 0, 1, '2026-11-27 08:45:00'),
(6, 'Camille', 'Durand', 'camille.durand@etu.univ-amu.fr', '$2y$10$jsNlQhuD4ALQOXpQCpX.DuOkqNpT9z0YocYW9C2l23Juan4UBMkHm', '06 44 55 66 77', 'MMI', 3, 'avatar1.png', 'Passionnée de design UI et de covoiturage étudiant !', 'Volkswagen Polo', 0, 1, 1, 1, 0, '2026-11-27 14:05:00'),
(7, 'Nataël', 'Leroy', 'natael.leroy@etu.univ-amu.fr', '$2y$10$jsNlQhuD4ALQOXpQCpX.DuOkqNpT9z0YocYW9C2l23Juan4UBMkHm', '06 51 62 73 84', 'MMI', 2, 'avatar3.png', 'Trajets entre Miramas, la gare et l\'IUT.', 'Fiat 500 rouge', 1, 1, 0, 1, 0, '2026-11-28 10:12:00'),
(8, 'Inès', 'Moreau', 'ines.moreau@etu.univ-amu.fr', '$2y$10$jsNlQhuD4ALQOXpQCpX.DuOkqNpT9z0YocYW9C2l23Juan4UBMkHm', NULL, 'Info', 2, 'avatar4.png', 'Toujours à l\'heure, coffre disponible si besoin.', 'Toyota Yaris hybride', 0, 1, 1, 0, 1, '2026-11-28 16:30:00'),
(9, 'Théo', 'Thomas', 'theo.thomas@etu.univ-amu.fr', '$2y$10$jsNlQhuD4ALQOXpQCpX.DuOkqNpT9z0YocYW9C2l23Juan4UBMkHm', '06 63 74 85 96', 'MMI', 2, 'avatar2.png', 'Étudiant MMI 2, dispo pour les trajets vers la gare et le centre-ville.', 'Opel Corsa', 1, 0, 1, 1, 1, '2026-11-29 09:00:00'),
(10, 'Manon', 'Garcia', 'manon.garcia@etu.univ-amu.fr', '$2y$10$jsNlQhuD4ALQOXpQCpX.DuOkqNpT9z0YocYW9C2l23Juan4UBMkHm', '06 72 83 94 05', 'Info', 1, 'avatar1.png', 'Trajets depuis Saint-Martin-de-Crau et la gare d\'Arles.', 'Ford Fiesta', 0, 1, 1, 1, 0, '2026-11-29 15:40:00'),
(11, 'Hugo', 'Roux', 'hugo.roux@etu.univ-amu.fr', '$2y$10$jsNlQhuD4ALQOXpQCpX.DuOkqNpT9z0YocYW9C2l23Juan4UBMkHm', '06 81 92 03 14', 'Info', 3, 'avatar3.png', 'Covoiturage quotidien depuis Istres / gare d\'Arles.', 'Peugeot 308', 0, 1, 1, 1, 0, '2026-11-30 10:15:00'),
(12, 'Léa', 'Fournier', 'lea.fournier@etu.univ-amu.fr', '$2y$10$jsNlQhuD4ALQOXpQCpX.DuOkqNpT9z0YocYW9C2l23Juan4UBMkHm', '06 90 12 34 56', 'MMI', 1, 'avatar4.png', 'Grand véhicule pratique pour les groupes de projet !', 'Renault Trafic', 1, 1, 1, 1, 0, '2026-11-30 18:00:00');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `annonces`
--
ALTER TABLE `annonces`
  ADD PRIMARY KEY (`id`),
  ADD KEY `id_conducteur` (`id_conducteur`),
  ADD KEY `depart` (`depart`),
  ADD KEY `arrivee` (`arrivee`),
  ADD KEY `idx_annonces_recherche` (`masquee`, `places`, `regulier`, `date`, `date_fin`);

--
-- Indexes for table `lieux`
--
ALTER TABLE `lieux`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `utilisateurs`
--
ALTER TABLE `utilisateurs`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `annonces`
--
ALTER TABLE `annonces`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=37;

--
-- AUTO_INCREMENT for table `lieux`
--
ALTER TABLE `lieux`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `utilisateurs`
--
ALTER TABLE `utilisateurs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `annonces`
--
ALTER TABLE `annonces`
  ADD CONSTRAINT `annonces_ibfk_1` FOREIGN KEY (`id_conducteur`) REFERENCES `utilisateurs` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `annonces_ibfk_2` FOREIGN KEY (`depart`) REFERENCES `lieux` (`id`),
  ADD CONSTRAINT `annonces_ibfk_3` FOREIGN KEY (`arrivee`) REFERENCES `lieux` (`id`);

SET FOREIGN_KEY_CHECKS = 1;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
