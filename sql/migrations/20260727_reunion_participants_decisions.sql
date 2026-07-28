-- Migration: Add reunion_participants and reunion_decisions tables
-- Run this SQL once against the database `secretariat_cfp`.
-- Required by modules/reunions/show.php and modules/reunions/ajax/update_presence.php

CREATE TABLE IF NOT EXISTS `reunion_participants` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `reunion_id` INT NOT NULL,
  `utilisateur_id` INT NOT NULL,
  `statut_presence` ENUM('en_attente','present','absent','excuse') DEFAULT 'en_attente',
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_participant` (`reunion_id`, `utilisateur_id`),
  KEY `idx_reunion` (`reunion_id`),
  KEY `idx_utilisateur` (`utilisateur_id`),
  CONSTRAINT `reunion_participants_ibfk_1` FOREIGN KEY (`reunion_id`) REFERENCES `reunions` (`id`) ON DELETE CASCADE,
  CONSTRAINT `reunion_participants_ibfk_2` FOREIGN KEY (`utilisateur_id`) REFERENCES `personnel` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

CREATE TABLE IF NOT EXISTS `reunion_decisions` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `reunion_id` INT NOT NULL,
  `libelle_decision` TEXT NOT NULL,
  `responsable_id` INT NOT NULL,
  `date_echeance` DATE DEFAULT NULL,
  `priorite` ENUM('basse','moyenne','haute','urgente') DEFAULT 'moyenne',
  `statut` ENUM('a_faire','en_cours','termine') DEFAULT 'a_faire',
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_reunion` (`reunion_id`),
  KEY `idx_responsable` (`responsable_id`),
  CONSTRAINT `reunion_decisions_ibfk_1` FOREIGN KEY (`reunion_id`) REFERENCES `reunions` (`id`) ON DELETE CASCADE,
  CONSTRAINT `reunion_decisions_ibfk_2` FOREIGN KEY (`responsable_id`) REFERENCES `personnel` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1;
