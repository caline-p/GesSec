-- Mise en service du système inscriptions / offres_formation / comptes_scolarite /
-- echeances_paiement déjà présent dans la structure de la base mais pas encore
-- alimenté par l'application.

-- 1) Frais d'inscription par filière (séparé du coût de formation)
ALTER TABLE `filieres`
  ADD COLUMN `frais_inscription` DECIMAL(12,2) NOT NULL DEFAULT 0.00 AFTER `prix_mensuel`;

-- 2) Durées standard réutilisées par les offres de formation
INSERT INTO `durees` (`libelle`, `nb_mois`)
SELECT * FROM (SELECT '1 mois' AS libelle, 1 AS nb_mois) t
WHERE NOT EXISTS (SELECT 1 FROM `durees` WHERE nb_mois = 1);

INSERT INTO `durees` (`libelle`, `nb_mois`)
SELECT * FROM (SELECT '2 mois' AS libelle, 2 AS nb_mois) t
WHERE NOT EXISTS (SELECT 1 FROM `durees` WHERE nb_mois = 2);

INSERT INTO `durees` (`libelle`, `nb_mois`)
SELECT * FROM (SELECT '3 mois' AS libelle, 3 AS nb_mois) t
WHERE NOT EXISTS (SELECT 1 FROM `durees` WHERE nb_mois = 3);

INSERT INTO `durees` (`libelle`, `nb_mois`)
SELECT * FROM (SELECT '6 mois' AS libelle, 6 AS nb_mois) t
WHERE NOT EXISTS (SELECT 1 FROM `durees` WHERE nb_mois = 6);

INSERT INTO `durees` (`libelle`, `nb_mois`)
SELECT * FROM (SELECT '1 an (12 mois)' AS libelle, 12 AS nb_mois) t
WHERE NOT EXISTS (SELECT 1 FROM `durees` WHERE nb_mois = 12);
