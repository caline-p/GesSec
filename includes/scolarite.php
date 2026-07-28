<?php
/**
 * includes/scolarite.php
 * ─────────────────────────────────────────────────────────────────────────
 * Fonctions utilitaires pour le système d'inscriptions / offres de formation /
 * comptes de scolarité / échéancier de paiement.
 *
 * Logique : chaque apprenant inscrit dans une filière obtient automatiquement
 * une "offre de formation" (filière + durée + rentrée + année académique),
 * une inscription liée à cette offre, un compte de scolarité (frais
 * d'inscription + frais de formation) et un échéancier de paiement
 * (1 échéance pour les frais d'inscription + 1 échéance mensuelle par mois
 * de formation). Les échéances sont indicatives : elles ne bloquent rien,
 * elles servent uniquement de repère pour le suivi des paiements.
 * ─────────────────────────────────────────────────────────────────────────
 */

/** Retourne l'année académique active, ou la crée si aucune n'existe. */
function getActiveAnneeAcademique(PDO $db): array
{
    $row = $db->query("SELECT * FROM annees_academiques WHERE statut = 'Active' ORDER BY id DESC LIMIT 1")->fetch();
    if ($row) return $row;

    $y = (int)date('Y');
    $libelle = $y . '-' . ($y + 1);
    $db->prepare("INSERT INTO annees_academiques (libelle, date_debut, date_fin, statut) VALUES (?, ?, ?, 'Active')")
       ->execute([$libelle, "$y-10-01", ($y + 1) . "-09-30"]);

    $id = (int)$db->lastInsertId();
    $stmt = $db->prepare("SELECT * FROM annees_academiques WHERE id = ?");
    $stmt->execute([$id]);
    return $stmt->fetch();
}

/** Retourne l'id de la durée (en mois) correspondante, la crée si besoin. */
function getOrCreateDureeId(PDO $db, int $nbMois): int
{
    $stmt = $db->prepare("SELECT id FROM durees WHERE nb_mois = ?");
    $stmt->execute([$nbMois]);
    $id = $stmt->fetchColumn();
    if ($id) return (int)$id;

    $libelle = $nbMois === 12 ? '1 an (12 mois)' : "$nbMois mois";
    $db->prepare("INSERT INTO durees (libelle, nb_mois) VALUES (?, ?)")->execute([$libelle, $nbMois]);
    return (int)$db->lastInsertId();
}

/** Retourne l'id d'une rentrée active pour l'année donnée, la crée si besoin. */
function getOrCreateRentreeId(PDO $db, int $anneeId): int
{
    $stmt = $db->prepare("SELECT id FROM rentrees WHERE annee_academique_id = ? AND statut = 'Active' ORDER BY id DESC LIMIT 1");
    $stmt->execute([$anneeId]);
    $id = $stmt->fetchColumn();
    if ($id) return (int)$id;

    $db->prepare(
        "INSERT INTO rentrees (libelle, mois, annee_academique_id, date_rentree, statut)
         VALUES (?, ?, ?, CURDATE(), 'Active')"
    )->execute(['Rentrée ' . date('Y'), (int)date('n'), $anneeId]);
    return (int)$db->lastInsertId();
}

/**
 * Retourne l'id de l'offre de formation correspondant à la filière pour
 * l'année académique active (la crée si elle n'existe pas encore), en
 * reprenant le tarif mensuel et les frais d'inscription définis sur la
 * filière.
 */
function getOrCreateOffreId(PDO $db, int $filiereId): int
{
    $annee     = getActiveAnneeAcademique($db);
    $rentreeId = getOrCreateRentreeId($db, (int)$annee['id']);

    $f = $db->prepare("SELECT * FROM filieres WHERE id = ?");
    $f->execute([$filiereId]);
    $fil = $f->fetch();
    if (!$fil) throw new RuntimeException("Filière introuvable (id=$filiereId).");

    $dureeId = getOrCreateDureeId($db, (int)$fil['duree']);

    $stmt = $db->prepare(
        "SELECT id FROM offres_formation
         WHERE annee_id = ? AND rentree_id = ? AND filiere_id = ? AND duree_id = ? LIMIT 1"
    );
    $stmt->execute([$annee['id'], $rentreeId, $filiereId, $dureeId]);
    $id = $stmt->fetchColumn();
    if ($id) return (int)$id;

    $db->prepare(
        "INSERT INTO offres_formation
            (annee_id, rentree_id, filiere_id, duree_id, tarif_mensuel, frais_inscription, date_debut, date_fin, statut)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'Ouverte')"
    )->execute([
        $annee['id'], $rentreeId, $filiereId, $dureeId,
        $fil['prix_mensuel'], $fil['frais_inscription'] ?? 0,
        $annee['date_debut'], $annee['date_fin'],
    ]);
    return (int)$db->lastInsertId();
}

/**
 * Crée l'inscription complète d'un apprenant dans une filière :
 * offre de formation, inscription, compte de scolarité et échéancier.
 * Retourne l'id de l'inscription créée.
 */
function creerInscriptionComplete(PDO $db, int $apprenantId, int $filiereId, ?int $utilisateurId): int
{
    $offreId = getOrCreateOffreId($db, $filiereId);

    $numero = genRef('INS');
    $db->prepare(
        "INSERT INTO inscriptions (numero_inscription, apprenant_id, offre_id, utilisateur_id, date_inscription, statut)
         VALUES (?, ?, ?, ?, CURDATE(), 'Inscrit')"
    )->execute([$numero, $apprenantId, $offreId, $utilisateurId]);
    $inscriptionId = (int)$db->lastInsertId();

    $o = $db->prepare(
        "SELECT o.tarif_mensuel, o.frais_inscription, d.nb_mois
         FROM offres_formation o INNER JOIN durees d ON d.id = o.duree_id
         WHERE o.id = ?"
    );
    $o->execute([$offreId]);
    $off = $o->fetch();

    $montantInscription = (float)$off['frais_inscription'];
    $nbMois             = (int)$off['nb_mois'];
    $tarifMensuel       = (float)$off['tarif_mensuel'];
    $montantFormation   = $tarifMensuel * $nbMois;
    $montantTotal       = $montantInscription + $montantFormation;

    $db->prepare(
        "INSERT INTO comptes_scolarite
            (inscription_id, montant_total, montant_inscription, montant_formation,
             total_paye, reste, statut, frais_inscription, montant_paye)
         VALUES (?, ?, ?, ?, 0, ?, 'Non payé', ?, 0)"
    )->execute([$inscriptionId, $montantTotal, $montantInscription, $montantFormation, $montantTotal, $montantInscription]);
    $compteId = (int)$db->lastInsertId();

    // Échéancier : 1 échéance pour les frais d'inscription (immédiate),
    // puis 1 échéance mensuelle par mois de formation.
    $dateBase = new DateTime();
    if ($montantInscription > 0) {
        $db->prepare(
            "INSERT INTO echeances_paiement (compte_scolarite_id, date_echeance, montant_prevu, montant_paye, statut)
             VALUES (?, ?, ?, 0, 'EN_ATTENTE')"
        )->execute([$compteId, $dateBase->format('Y-m-d'), $montantInscription]);
    }
    for ($i = 0; $i < $nbMois; $i++) {
        $d = (clone $dateBase)->modify("+$i month");
        $db->prepare(
            "INSERT INTO echeances_paiement (compte_scolarite_id, date_echeance, montant_prevu, montant_paye, statut)
             VALUES (?, ?, ?, 0, 'EN_ATTENTE')"
        )->execute([$compteId, $d->format('Y-m-d'), $tarifMensuel]);
    }

    return $inscriptionId;
}

/** Retourne le compte de scolarité le plus récent d'un apprenant, ou null. */
function getCompteScolariteByApprenant(PDO $db, int $apprenantId): ?array
{
    $stmt = $db->prepare(
        "SELECT cs.*, i.id AS inscription_id, i.apprenant_id, i.numero_inscription
         FROM comptes_scolarite cs
         INNER JOIN inscriptions i ON i.id = cs.inscription_id
         WHERE i.apprenant_id = ?
         ORDER BY cs.id DESC LIMIT 1"
    );
    $stmt->execute([$apprenantId]);
    $row = $stmt->fetch();
    return $row ?: null;
}

/**
 * Retourne le compte de scolarité d'un apprenant, en le créant (avec son
 * inscription et son échéancier) s'il n'en a pas encore — utile pour les
 * apprenants enregistrés avant la mise en service de ce système.
 */
function getOrCreateCompteForApprenant(PDO $db, int $apprenantId, ?int $utilisateurId): ?array
{
    $compte = getCompteScolariteByApprenant($db, $apprenantId);
    if ($compte) return $compte;

    $a = $db->prepare("SELECT filiere_id FROM apprenants WHERE id = ?");
    $a->execute([$apprenantId]);
    $filiereId = $a->fetchColumn();
    if (!$filiereId) return null;

    creerInscriptionComplete($db, $apprenantId, (int)$filiereId, $utilisateurId);
    return getCompteScolariteByApprenant($db, $apprenantId);
}

/**
 * Applique un paiement sur le compte de scolarité : met à jour les totaux
 * du compte puis répartit le montant sur les échéances impayées les plus
 * anciennes (frais d'inscription d'abord, puis mensualités dans l'ordre).
 */
function appliquerPaiementSurCompte(PDO $db, int $compteId, float $montant): void
{
    $db->prepare("UPDATE comptes_scolarite SET total_paye = total_paye + ?, montant_paye = montant_paye + ? WHERE id = ?")
       ->execute([$montant, $montant, $compteId]);

    $c = $db->prepare("SELECT montant_total, total_paye FROM comptes_scolarite WHERE id = ?");
    $c->execute([$compteId]);
    $compte = $c->fetch();

    $reste  = max(0, (float)$compte['montant_total'] - (float)$compte['total_paye']);
    $statut = $reste <= 0.001 ? 'Soldé' : ((float)$compte['total_paye'] > 0 ? 'Partiellement payé' : 'Non payé');
    $db->prepare("UPDATE comptes_scolarite SET reste = ?, statut = ? WHERE id = ?")
       ->execute([$reste, $statut, $compteId]);

    $restant = $montant;
    $echs = $db->prepare(
        "SELECT * FROM echeances_paiement WHERE compte_scolarite_id = ? AND statut != 'PAYE' ORDER BY date_echeance ASC"
    );
    $echs->execute([$compteId]);

    foreach ($echs->fetchAll() as $e) {
        if ($restant <= 0.001) break;
        $du = (float)$e['montant_prevu'] - (float)$e['montant_paye'];
        if ($du <= 0.001) continue;

        $apport = min($du, $restant);
        $nouveauPaye   = (float)$e['montant_paye'] + $apport;
        $nouveauStatut = $nouveauPaye >= (float)$e['montant_prevu'] - 0.001 ? 'PAYE' : 'PARTIEL';

        $db->prepare("UPDATE echeances_paiement SET montant_paye = ?, statut = ? WHERE id = ?")
           ->execute([$nouveauPaye, $nouveauStatut, $e['id']]);

        $restant -= $apport;
    }
}

/** Marque comme DEPASSE les échéances en attente/partielles dont la date est passée. */
function marquerEcheancesDepassees(PDO $db): void
{
    $db->exec(
        "UPDATE echeances_paiement
         SET statut = 'DEPASSE'
         WHERE statut IN ('EN_ATTENTE', 'PARTIEL') AND date_echeance < CURDATE()"
    );
}
