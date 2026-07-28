-- Migration: Add documents table for digital archiving
-- Run this SQL once against the database `secretariat_cfp`.
-- Required by modules/documents/index.php, upload.php, download.php, delete.php

CREATE TABLE IF NOT EXISTS `documents` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `titre` VARCHAR(255) NOT NULL,
  `categorie` ENUM('courrier','formation','financier','personnel','reunion','attestation','autre') DEFAULT 'autre',
  `type_fichier` VARCHAR(100) DEFAULT NULL,
  `taille_fichier` INT DEFAULT NULL,
  `chemin_fichier` VARCHAR(500) NOT NULL,
  `mime_type` VARCHAR(100) DEFAULT NULL,
  `reference_externe` VARCHAR(100) DEFAULT NULL COMMENT 'ex: référence courrier, ID réunion',
  `date_document` DATE DEFAULT NULL,
  `date_archivage` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `tags` VARCHAR(500) DEFAULT NULL,
  `description` TEXT,
  `upload_par` INT DEFAULT NULL COMMENT 'ID utilisateur (table utilisateurs)',
  `statut` ENUM('actif','archive','supprime') DEFAULT 'actif',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_categorie` (`categorie`),
  KEY `idx_statut` (`statut`),
  KEY `idx_upload_par` (`upload_par`),
  KEY `idx_reference` (`reference_externe`),
  KEY `idx_date_document` (`date_document`),
  KEY `idx_titre` (`titre`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Index pour la recherche full-text simple
ALTER TABLE `documents` ADD FULLTEXT KEY `ft_titre_tags` (`titre`, `tags`, `description`);
