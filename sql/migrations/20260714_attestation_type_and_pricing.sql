-- Migration : simplification du module Attestations (IFP-3IA uniquement)
--             + tarification des formations au mois (20 000 / 30 000 FCFA)
-- Exécuter une fois sur la base `secretariat_cfp`.

-- 1) Nouveau type de document sur la table `attestation`
--    - attestation_formation : Attestation de fin de formation (par défaut)
--    - certificat_scolarite  : Certificat de scolarité
ALTER TABLE `attestation`
  ADD COLUMN `type` ENUM('attestation_formation','certificat_scolarite')
  NOT NULL DEFAULT 'attestation_formation' AFTER `specialty`;

-- 2) Tarification des filières : prix mensuel (20 000 ou 30 000 FCFA)
--    Le coût total (`cout`) = durée (mois) x prix_mensuel, recalculé par l'application.
ALTER TABLE `filieres`
  ADD COLUMN `prix_mensuel` DECIMAL(12,2) NOT NULL DEFAULT 20000.00 AFTER `duree`;

-- Recalcule les coûts existants à partir d'un prix mensuel par défaut de 20 000 FCFA
-- (à ajuster manuellement filière par filière si besoin, ex : passer à 30000).
UPDATE `filieres` SET `cout` = `duree` * `prix_mensuel`;

-- NB : le module Attestations ne traite plus les stagiaires Sir-Tech ni les stagiaires
-- externes. Les tables `stagiaires_externes` et les catégories associées dans
-- `attestation_meta` sont conservées pour l'historique mais ne sont plus utilisées
-- par l'application.
