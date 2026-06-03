-- phpMyAdmin SQL Dump
-- version 5.2.0
-- https://www.phpmyadmin.net/
--
-- Hôte : 127.0.0.1:3306
-- Généré le : mer. 03 juin 2026 à 09:51
-- Version du serveur : 8.0.31
-- Version de PHP : 8.0.26

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de données : `gestion_memoires`
--

-- --------------------------------------------------------

--
-- Structure de la table `administrateur`
--

DROP TABLE IF EXISTS `administrateur`;
CREATE TABLE IF NOT EXISTS `administrateur` (
  `Id_User` int NOT NULL,
  `Telephone_Pro` varchar(20) COLLATE utf8mb4_general_ci DEFAULT NULL,
  PRIMARY KEY (`Id_User`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `administrateur`
--

INSERT INTO `administrateur` (`Id_User`, `Telephone_Pro`) VALUES
(4, '0143262626');

-- --------------------------------------------------------

--
-- Structure de la table `commentaire`
--

DROP TABLE IF EXISTS `commentaire`;
CREATE TABLE IF NOT EXISTS `commentaire` (
  `Id_Commentaire` int NOT NULL AUTO_INCREMENT,
  `Contenu` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `Date_commentaire` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `Id_Professeur` int DEFAULT NULL,
  `Id_Memoire` int DEFAULT NULL,
  PRIMARY KEY (`Id_Commentaire`),
  KEY `Id_Professeur` (`Id_Professeur`),
  KEY `Id_Memoire` (`Id_Memoire`)
) ENGINE=MyISAM AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `commentaire`
--

INSERT INTO `commentaire` (`Id_Commentaire`, `Contenu`, `Date_commentaire`, `Id_Professeur`, `Id_Memoire`) VALUES
(1, 'Très beau travail ✅', '2026-06-02 12:19:42', 3, 2),
(4, 'Appréciable !', '2026-06-02 12:38:14', 4, 2),
(5, 'Remarquable réflexion !!!\r\n', '2026-06-02 12:43:31', 1, 3),
(6, 'Cool', '2026-06-02 18:52:04', 1, 2),
(7, 'C\'est un sujet vraiment utile', '2026-06-02 18:53:43', 4, 2),
(8, 'Quelle plume !', '2026-06-02 18:54:21', 4, 3),
(11, '💯👏', '2026-06-03 04:47:21', 1, 2),
(12, '🎓👌', '2026-06-03 05:15:45', 2, 2);

-- --------------------------------------------------------

--
-- Structure de la table `etudiant`
--

DROP TABLE IF EXISTS `etudiant`;
CREATE TABLE IF NOT EXISTS `etudiant` (
  `Id_User` int NOT NULL,
  `Centre` varchar(100) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `Niveau_Etude` varchar(20) COLLATE utf8mb4_general_ci DEFAULT NULL,
  PRIMARY KEY (`Id_User`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `etudiant`
--

INSERT INTO `etudiant` (`Id_User`, `Centre`, `Niveau_Etude`) VALUES
(1, 'Gbegamey', 'L3'),
(2, 'Akpakpa', 'L2'),
(7, 'porto', 'M1');

-- --------------------------------------------------------

--
-- Structure de la table `jury`
--

DROP TABLE IF EXISTS `jury`;
CREATE TABLE IF NOT EXISTS `jury` (
  `Id_Jury` int NOT NULL AUTO_INCREMENT,
  `Id_Memoire` int DEFAULT NULL,
  `President_Id` int DEFAULT NULL,
  `Rapporteur_Id` int DEFAULT NULL,
  `Examinateur_Id` int DEFAULT NULL,
  PRIMARY KEY (`Id_Jury`),
  KEY `Id_Memoire` (`Id_Memoire`),
  KEY `President_Id` (`President_Id`),
  KEY `Rapporteur_Id` (`Rapporteur_Id`),
  KEY `Examinateur_Id` (`Examinateur_Id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `likes`
--

DROP TABLE IF EXISTS `likes`;
CREATE TABLE IF NOT EXISTS `likes` (
  `Id_Like` int NOT NULL AUTO_INCREMENT,
  `Id_Memoire` int DEFAULT NULL,
  `Id_User` int DEFAULT NULL,
  `Date_Like` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`Id_Like`),
  UNIQUE KEY `Id_Memoire` (`Id_Memoire`,`Id_User`),
  KEY `Id_User` (`Id_User`)
) ENGINE=MyISAM AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `likes`
--

INSERT INTO `likes` (`Id_Like`, `Id_Memoire`, `Id_User`, `Date_Like`) VALUES
(1, 2, 3, '2026-06-02 11:43:12'),
(4, 2, 1, '2026-06-02 14:33:07'),
(3, 3, 1, '2026-06-02 12:41:17'),
(5, 2, 4, '2026-06-02 18:42:01'),
(6, 3, 4, '2026-06-02 18:42:05'),
(7, 2, 2, '2026-06-03 05:15:29');

-- --------------------------------------------------------

--
-- Structure de la table `memoire`
--

DROP TABLE IF EXISTS `memoire`;
CREATE TABLE IF NOT EXISTS `memoire` (
  `Id_Memoire` int NOT NULL AUTO_INCREMENT,
  `Titre` varchar(255) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `Date_Soumission` date DEFAULT NULL,
  `Statut` enum('En attente','Validé','Rejeté') COLLATE utf8mb4_general_ci DEFAULT 'En attente',
  `Fichier_Pdf` varchar(255) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `Annee_Academique` varchar(9) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `Mention_Obtenue` varchar(50) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `Motif_Rejet` text COLLATE utf8mb4_general_ci,
  `Id_Etudiant` int DEFAULT NULL,
  `Id_Admin` int DEFAULT NULL,
  PRIMARY KEY (`Id_Memoire`),
  KEY `Id_Etudiant` (`Id_Etudiant`),
  KEY `Id_Admin` (`Id_Admin`)
) ENGINE=MyISAM AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `memoire`
--

INSERT INTO `memoire` (`Id_Memoire`, `Titre`, `Date_Soumission`, `Statut`, `Fichier_Pdf`, `Annee_Academique`, `Mention_Obtenue`, `Motif_Rejet`, `Id_Etudiant`, `Id_Admin`) VALUES
(1, 'Innovations Technologiques et Nouvelles Perspectives Business', '2026-06-02', 'Rejeté', 'uploads/memoires/MEM_1_1780400211_d11f69d0.pdf', '2025-2026', NULL, 'Mise en forme à revoir !', 1, 3),
(2, 'Innovations Technologiques et Nouvelles Perspectives Business', '2026-06-02', 'Validé', 'uploads/memoires/MEM_1_1780400543_94dc1d64.pdf', '2025-2026', NULL, NULL, 1, 3),
(3, 'Récits alternatifs : donner voix à l’autre mémoire', '2026-06-02', 'Validé', 'uploads/ancien_6a1ece9b0b4ed.pdf', '2023-2024', 'Très Bien', NULL, 4, 4);

-- --------------------------------------------------------

--
-- Structure de la table `notification`
--

DROP TABLE IF EXISTS `notification`;
CREATE TABLE IF NOT EXISTS `notification` (
  `Id_Notif` int NOT NULL AUTO_INCREMENT,
  `Type_notif` varchar(50) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `Message` text COLLATE utf8mb4_general_ci,
  `Date_envoi` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `Lu` tinyint(1) DEFAULT '0',
  `Id_User` int DEFAULT NULL,
  PRIMARY KEY (`Id_Notif`),
  KEY `Id_User` (`Id_User`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `professeur`
--

DROP TABLE IF EXISTS `professeur`;
CREATE TABLE IF NOT EXISTS `professeur` (
  `Id_User` int NOT NULL,
  `Grade` varchar(50) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `Specialite` varchar(100) COLLATE utf8mb4_general_ci DEFAULT NULL,
  PRIMARY KEY (`Id_User`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `professeur`
--

INSERT INTO `professeur` (`Id_User`, `Grade`, `Specialite`) VALUES
(3, 'Maître de Conférences', 'Architecture Informatique'),
(5, 'Docteur', 'Réseaux &amp; Télécoms'),
(6, 'Professeur Titulaire', 'Maintenance mobiles');

-- --------------------------------------------------------

--
-- Structure de la table `utilisateur`
--

DROP TABLE IF EXISTS `utilisateur`;
CREATE TABLE IF NOT EXISTS `utilisateur` (
  `Id_User` int NOT NULL AUTO_INCREMENT,
  `Nom_User` varchar(50) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `Prenom_User` varchar(50) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `Email_User` varchar(100) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `Telephone` varchar(20) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `Mot_de_pass` varchar(255) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `Role_User` enum('Etudiant','Professeur','Administrateur') COLLATE utf8mb4_general_ci DEFAULT NULL,
  PRIMARY KEY (`Id_User`),
  UNIQUE KEY `Email_User` (`Email_User`)
) ENGINE=MyISAM AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `utilisateur`
--

INSERT INTO `utilisateur` (`Id_User`, `Nom_User`, `Prenom_User`, `Email_User`, `Telephone`, `Mot_de_pass`, `Role_User`) VALUES
(1, 'DUVALE', 'Nathan', 'nathan@gmail.com', '0168954525', '$2y$10$ApMorTvwpfq/BA8SfOQPUu5n.UcW8pFbhjikG.I030o.3mreZ5am6', 'Etudiant'),
(2, 'DASHI', 'Pierre', 'pierre@gmail.com', '0198756245', '$2y$10$FFCEuLtJGUaHlinlVYowSu22EeEui8iov9jIjSh473XHBcry2ZNQm', 'Etudiant'),
(3, 'AKANDE', 'Grégoire', 'gregoire@gmail.com', '0148629491', '$2y$10$fvcBX9NvvtOT8tDuakhkSuagHhdGN5SLBFGPB1VQz7rVPZ9OtrO6.', 'Professeur'),
(4, 'DUPONT', 'Angelo', 'admin@memoirehub.com', NULL, '$2y$10$tYiiMzXnQQRDK2GzhQGrE.1MS3jMUZBPoUHp8fK9lIFQZF4YJru66', 'Administrateur'),
(5, 'KPADE', 'Nicolas', 'nicolas@gmail.com', '0142649491', '$2y$10$7vyWW.cgVkdR2dXDNojBnOT0A.LPlfMES4TTyckHXIQLV8WmirQzS', 'Professeur'),
(6, 'GUIDEHOU', 'Marc', 'marc@gmail.com', '0142647891', '$2y$10$ptaP7hJsk7.2ivH/IIbODOcwnclKf84ocItK/8t0WWFa2GCU7Q8m6', 'Professeur'),
(7, 'FOLA', 'Kevin', 'kevin@gmail.com', '0175896248', '$2y$10$sZJAmfSJK.V0VMZ5dWySYOJeqldZTMV6LsKDw1efM9wNb8lTDjWiK', 'Etudiant');
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
