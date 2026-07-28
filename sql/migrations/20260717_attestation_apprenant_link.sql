-- Migration : adapter le module Attestations à la nouvelle structure de la table
-- `attestation` (colonnes date_birth/place_birth/specialty/origin supprimées,
-- table attestation_meta supprimée).
--
-- Le système d'inscriptions/offres_formation n'étant pas encore alimenté,
-- on relie ici l'attestation DIRECTEMENT à l'apprenant concerné, en attendant
-- que ce système soit mis en service (inscription_id reste à 0 pour l'instant).

ALTER TABLE `attestation`
  ADD COLUMN `apprenant_id` INT(11) DEFAULT NULL AFTER `inscription_id`;

ALTER TABLE `attestation`
  ADD CONSTRAINT `fk_attestation_apprenant`
  FOREIGN KEY (`apprenant_id`) REFERENCES `apprenants` (`id`) ON DELETE SET NULL;
