-- ================================================================
-- Migration 001 : Tables pour le système d'inscriptions et scolarité
-- ================================================================
-- Date : 2026-07-24
-- Description : Création des tables manquantes pour le processus
--              complet : inscriptions, offres de formation,
--              comptes de scolarité, échéanciers, etc.
-- ================================================================

-- ---------------------------------------------------------------
-- 1. AJOUT DES COLONNES MANQUANTES À LA TABLE `filieres`
-- ---------------------------------------------------------------
-- `cout` est le prix total de la formation (conservé pour historique)
-- On ajoute `prix_mensuel` et `frais_inscription` pour le nouveau système
ALTER TABLE `filieres`
  ADD COLUMN `prix_mensuel` DECIMAL(12,2) DEFAULT NULL AFTER `cout`,
  ADD COLUMN `frais_inscription` DECIMAL(12,2) DEFAULT 0.00 AFTER `prix_mensuel`;

-- Mise à jour des données existantes : calcul du prix mensuel
-- basé sur le cout total / duree (mois)
UPDATE `filieres`
SET 
  `prix_mensuel` = ROUND(`cout` / `duree`, 0),
  `frais_inscription` = 25000.00
WHERE `prix_mensuel` IS NULL;

-- ---------------------------------------------------------------
-- 2. AJOUT DES COLONNES MANQUANTES À LA TABLE `apprenants`
-- ---------------------------------------------------------------
ALTER TABLE `apprenants`
  ADD COLUMN `telephone_parent` VARCHAR(20) DEFAULT NULL AFTER `telephone`,
  ADD COLUMN `profession` VARCHAR(150) DEFAULT NULL AFTER `adresse`;

-- ---------------------------------------------------------------
-- 3. TABLE `annees_academiques`
-- ---------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `annees_academiques` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `libelle` VARCHAR(50) NOT NULL COMMENT 'Ex: 2026-2027',
  `date_debut` DATE DEFAULT NULL,
  `date_fin` DATE DEFAULT NULL,
  `statut` ENUM('Active','Inactive') DEFAULT 'Active',
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

-- Année académique par défaut
INSERT INTO `annees_academiques` (`libelle`, `date_debut`, `date_fin`, `statut`)
VALUES ('2026-2027', '2026-10-01', '2027-09-30', 'Active');

-- ---------------------------------------------------------------
-- 4. TABLE `durees`
-- ---------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `durees` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `libelle` VARCHAR(100) NOT NULL COMMENT 'Ex: 1 an (12 mois)',
  `nb_mois` INT(11) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `nb_mois` (`nb_mois`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

-- Insertion des durées standards
INSERT INTO `durees` (`libelle`, `nb_mois`) VALUES
  ('3 mois', 3),
  ('6 mois', 6),
  ('1 an (12 mois)', 12),
  ('2 ans (24 mois)', 24);

-- ---------------------------------------------------------------
-- 5. TABLE `rentrees`
-- ---------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `rentrees` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `libelle` VARCHAR(100) NOT NULL COMMENT 'Ex: Rentrée Septembre 2026',
  `mois` INT(2) NOT NULL COMMENT 'Mois numérique (1-12)',
  `annee_academique_id` INT(11) NOT NULL,
  `date_rentree` DATE DEFAULT NULL,
  `statut` ENUM('Active','Inactive') DEFAULT 'Active',
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `annee_academique_id` (`annee_academique_id`),
  CONSTRAINT `rentrees_ibfk_1` FOREIGN KEY (`annee_academique_id`) REFERENCES `annees_academiques` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

-- Rentrée par défaut
INSERT INTO `rentrees` (`libelle`, `mois`, `annee_academique_id`, `date_rentree`, `statut`)
SELECT 'Rentrée Octobre 2026', 10, `id`, '2026-10-01', 'Active'
FROM `annees_academiques` WHERE `statut` = 'Active' LIMIT 1;

-- ---------------------------------------------------------------
-- 6. TABLE `offres_formation`
-- ---------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `offres_formation` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `annee_id` INT(11) NOT NULL,
  `rentree_id` INT(11) NOT NULL,
  `filiere_id` INT(11) NOT NULL,
  `duree_id` INT(11) NOT NULL,
  `tarif_mensuel` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `frais_inscription` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `date_debut` DATE DEFAULT NULL,
  `date_fin` DATE DEFAULT NULL,
  `statut` ENUM('Ouverte','Fermee') DEFAULT 'Ouverte',
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `annee_id` (`annee_id`),
  KEY `rentree_id` (`rentree_id`),
  KEY `filiere_id` (`filiere_id`),
  KEY `duree_id` (`duree_id`),
  UNIQUE KEY `unique_offre` (`annee_id`, `rentree_id`, `filiere_id`, `duree_id`),
  CONSTRAINT `offres_formation_ibfk_1` FOREIGN KEY (`annee_id`) REFERENCES `annees_academiques` (`id`) ON DELETE CASCADE,
  CONSTRAINT `offres_formation_ibfk_2` FOREIGN KEY (`rentree_id`) REFERENCES `rentrees` (`id`) ON DELETE CASCADE,
  CONSTRAINT `offres_formation_ibfk_3` FOREIGN KEY (`filiere_id`) REFERENCES `filieres` (`id`) ON DELETE CASCADE,
  CONSTRAINT `offres_formation_ibfk_4` FOREIGN KEY (`duree_id`) REFERENCES `durees` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

-- Création des offres de formation pour chaque filière
INSERT INTO `offres_formation` (`annee_id`, `rentree_id`, `filiere_id`, `duree_id`, `tarif_mensuel`, `frais_inscription`, `date_debut`, `date_fin`, `statut`)
SELECT 
  aa.id,
  r.id,
  f.id,
  d.id,
  f.`prix_mensuel`,
  f.`frais_inscription`,
  aa.`date_debut`,
  aa.`date_fin`,
  'Ouverte'
FROM `annees_academiques` aa
CROSS JOIN `rentrees` r ON r.`annee_academique_id` = aa.id
CROSS JOIN `filieres` f
INNER JOIN `durees` d ON d.`nb_mois` = f.`duree`
WHERE aa.`statut` = 'Active'
  AND r.`statut` = 'Active';

-- ---------------------------------------------------------------
-- 7. TABLE `inscriptions`
-- ---------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `inscriptions` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `numero_inscription` VARCHAR(50) NOT NULL,
  `apprenant_id` INT(11) NOT NULL,
  `offre_id` INT(11) NOT NULL,
  `utilisateur_id` INT(11) DEFAULT NULL,
  `date_inscription` DATE DEFAULT CURDATE(),
  `statut` ENUM('Preinscrit','Inscrit','En_formation','Suspendu','Abandonne','Diplome') DEFAULT 'Inscrit',
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `numero_inscription` (`numero_inscription`),
  KEY `apprenant_id` (`apprenant_id`),
  KEY `offre_id` (`offre_id`),
  KEY `utilisateur_id` (`utilisateur_id`),
  UNIQUE KEY `unique_inscription` (`apprenant_id`, `offre_id`),
  CONSTRAINT `inscriptions_ibfk_1` FOREIGN KEY (`apprenant_id`) REFERENCES `apprenants` (`id`) ON DELETE CASCADE,
  CONSTRAINT `inscriptions_ibfk_2` FOREIGN KEY (`offre_id`) REFERENCES `offres_formation` (`id`) ON DELETE CASCADE,
  CONSTRAINT `inscriptions_ibfk_3` FOREIGN KEY (`utilisateur_id`) REFERENCES `utilisateurs` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

-- ---------------------------------------------------------------
-- 8. TABLE `comptes_scolarite`
-- ---------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `comptes_scolarite` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `inscription_id` INT(11) NOT NULL,
  `montant_total` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `montant_inscription` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `montant_formation` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `total_paye` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `reste` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `statut` ENUM('Non paye','Partiellement paye','Solde') DEFAULT 'Non paye',
  `frais_inscription` DECIMAL(12,2) DEFAULT 0.00,
  `montant_paye` DECIMAL(12,2) DEFAULT 0.00,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `inscription_id` (`inscription_id`),
  CONSTRAINT `comptes_scolarite_ibfk_1` FOREIGN KEY (`inscription_id`) REFERENCES `inscriptions` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

-- ---------------------------------------------------------------
-- 9. TABLE `echeances_paiement`
-- ---------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `echeances_paiement` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `compte_scolarite_id` INT(11) NOT NULL,
  `date_echeance` DATE NOT NULL,
  `montant_prevu` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `montant_paye` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `statut` ENUM('EN_ATTENTE','PARTIEL','PAYE','DEPASSE') DEFAULT 'EN_ATTENTE',
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `compte_scolarite_id` (`compte_scolarite_id`),
  CONSTRAINT `echeances_paiement_ibfk_1` FOREIGN KEY (`compte_scolarite_id`) REFERENCES `comptes_scolarite` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

-- ---------------------------------------------------------------
-- 10. TABLE `certificats_scolarite`
-- ---------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `certificats_scolarite` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `inscription_id` INT(11) NOT NULL,
  `numero_certificat` VARCHAR(50) NOT NULL,
  `date_emission` DATE DEFAULT CURDATE(),
  `motif` VARCHAR(200) DEFAULT 'scolarite',
  `signe_par` INT(11) DEFAULT NULL,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `numero_certificat` (`numero_certificat`),
  KEY `inscription_id` (`inscription_id`),
  KEY `signe_par` (`signe_par`),
  CONSTRAINT `certificats_scolarite_ibfk_1` FOREIGN KEY (`inscription_id`) REFERENCES `inscriptions` (`id`) ON DELETE CASCADE,
  CONSTRAINT `certificats_scolarite_ibfk_2` FOREIGN KEY (`signe_par`) REFERENCES `utilisateurs` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

-- ---------------------------------------------------------------
-- 11. TABLE `types_paiement`
-- ---------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `types_paiement` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `libelle` VARCHAR(100) NOT NULL,
  `description` TEXT DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

INSERT INTO `types_paiement` (`libelle`, `description`) VALUES
  ('Frais d\'inscription', 'Frais administratifs d\'inscription'),
  ('Scolarite', 'Paiement de la scolarité mensuelle'),
  ('Autres frais', 'Autres frais (tenue, assurance, etc.)');

-- ---------------------------------------------------------------
-- 12. TABLE `modes_paiement`
-- ---------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `modes_paiement` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `libelle` VARCHAR(100) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

INSERT INTO `modes_paiement` (`libelle`) VALUES
  ('Especes'),
  ('Mobile Money'),
  ('Virement bancaire'),
  ('Cheque');