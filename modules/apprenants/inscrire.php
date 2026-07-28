<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/scolarite.php';

$db = getDB();
$apprenantId = (int)($_GET['id'] ?? 0);
$apprenant = $db->prepare("SELECT * FROM apprenants WHERE id=?");
$apprenant->execute([$apprenantId]);
$apprenant = $apprenant->fetch();
if (!$apprenant) { setFlash('error', 'Apprenant introuvable.'); header('Location: index.php'); exit; }

$pageTitle  = 'Inscrire ' . $apprenant['prenom'] . ' ' . $apprenant['nom'];
$activePage = 'apprenants';
$breadcrumb = '<a href="index.php">Apprenants</a> › <a href="show.php?id='.$apprenantId.'">'.clean($apprenant['prenom'].' '.$apprenant['nom']).'</a> › Inscrire';
require_once __DIR__ . '/../../includes/header.php';

$offres = $db->query("
    SELECT of.*, aa.libelle AS annee_libelle, r.libelle AS rentree_libelle, r.mois AS rentree_mois,
           f.code AS filiere_code, f.nom AS filiere_nom, d.libelle AS duree_libelle, d.nb_mois
    FROM offres_formation of
    INNER JOIN annees_academiques aa ON aa.id = of.annee_id
    INNER JOIN rentrees r ON r.id = of.rentree_id
    INNER JOIN filieres f ON f.id = of.filiere_id
    INNER JOIN durees d ON d.id = of.duree_id
    WHERE of.statut = 'Ouverte'
    ORDER BY aa.libelle DESC, r.mois DESC, f.nom
")->fetchAll();

$inscriptionsExistantes = $db->prepare("
    SELECT i.*, of.id AS offre_id, f.code AS filiere_code, f.nom AS filiere_nom,
           d.nb_mois, aa.libelle AS annee_libelle
    FROM inscriptions i
    INNER JOIN offres_formation of ON of.id = i.offre_id
    INNER JOIN filieres f ON f.id = of.filiere_id
    INNER JOIN durees d ON d.id = of.duree_id
    INNER JOIN annees_academiques aa ON aa.id = of.annee_id
    WHERE i.apprenant_id = ?
    ORDER BY i.date_inscription DESC
");
$inscriptionsExistantes->execute([$apprenantId]);
$inscriptionsExistantes = $inscriptionsExistantes->fetchAll();

$errors = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $offreId = (int)($_POST['offre_id'] ?? 0);

    if (!$offreId) {
        $errors[] = "Veuillez sélectionner une offre de formation.";
    } else {
        // Vérifier si déjà inscrit à cette offre
        $check = $db->prepare("SELECT id FROM inscriptions WHERE apprenant_id=? AND offre_id=?");
        $check->execute([$apprenantId, $offreId]);
        if ($check->fetch()) {
            $errors[] = "Cet apprenant est déjà inscrit à cette offre de formation.";
        } else {
            // Vérifier que l'offre est ouverte
            $off = $db->prepare("SELECT statut FROM offres_formation WHERE id=?");
            $off->execute([$offreId]);
            $offStatut = $off->fetchColumn();
            if ($offStatut !== 'Ouverte') {
                $errors[] = "Cette offre de formation n'est pas ouverte aux inscriptions.";
            } else {
                try {
                    $db->beginTransaction();

                    $offre = $db->prepare("SELECT filiere_id FROM offres_formation WHERE id=?");
                    $offre->execute([$offreId]);
                    $filiereId = (int)$offre->fetchColumn();

                    // Créer l'inscription complète via la fonction existante
                    $inscriptionId = creerInscriptionComplete($db, $apprenantId, $filiereId, $_SESSION['user_id'] ?? null);

                    // Mettre à jour le statut de l'apprenant : en_attente -> inscrit
                    $db->prepare("UPDATE apprenants SET statut='inscrit' WHERE id=?")->execute([$apprenantId]);

                    $db->commit();
                    setFlash('success', "Inscription réussie ! Un compte de scolarité a été créé.");
                    header('Location: show.php?id=' . $apprenantId);
                    exit;
                } catch (Throwable $e) {
                    $db->rollBack();
                    $errors[] = "Erreur lors de l'inscription : " . $e->getMessage();
                }
            }
        }
    }
}
?>
<style>
.insc-page { animation: appFadeIn .35s ease-out; }
@keyframes appFadeIn { from { opacity: 0; transform: translateY(6px); } to { opacity: 1; transform: translateY(0); } }
.insc-header {
  background: linear-gradient(135deg, #1B3A6B 0%, #2E6DB4 100%);
  border-radius: 14px; padding: 22px 28px; margin-bottom: 20px; color: #fff;
}
.insc-header h1 { margin: 0 0 4px; font-size: 20px; font-weight: 800; }
.insc-header p { margin: 0; font-size: 13px; color: rgba(255,255,255,.7); }
.insc-card {
  background: #fff; border-radius: 12px; border: 1px solid #E5E7EB;
  padding: 20px; margin-bottom: 16px;
}
.insc-card h3 { margin: 0 0 16px; font-size: 15px; font-weight: 700; color: #1F2937; }
.insc-offre {
  display: flex; align-items: center; gap: 14px;
  padding: 14px;
  border: 2px solid #E5E7EB;
  border-radius: 10px;
  cursor: pointer;
  transition: all .15s;
  margin-bottom: 8px;
}
.insc-offre:hover { border-color: #2E6DB4; background: #F8FAFC; }
.insc-offre.selected { border-color: #2E6DB4; background: #EFF6FF; }
.insc-offre input[type="radio"] { accent-color: #2E6DB4; width: 18px; height: 18px; }
.insc-offre-info { flex: 1; }
.insc-offre-title { font-size: 14px; font-weight: 700; color: #1F2937; }
.insc-offre-details { font-size: 12px; color: #6B7280; margin-top: 4px; display: flex; gap: 12px; flex-wrap: wrap; }
.insc-offre-price { font-size: 14px; font-weight: 700; color: #16A34A; white-space: nowrap; }
.insc-badge {
  display: inline-flex; align-items: center; padding: 2px 8px; border-radius: 10px;
  font-size: 10px; font-weight: 700; background: #DBEAFE; color: #1E40AF;
}
</style>

<div class="insc-page">
  <div class="insc-header">
    <h1>📋 Inscription à une formation</h1>
    <p>Apprenant : <strong><?= clean($apprenant['prenom'].' '.$apprenant['nom']) ?></strong> — Matricule : <strong><?= clean($apprenant['matricule']) ?></strong></p>
  </div>

  <!-- Inscriptions existantes -->
  <?php if (!empty($inscriptionsExistantes)): ?>
  <div class="insc-card">
    <h3>📚 Inscriptions existantes</h3>
    <table style="width:100%;border-collapse:collapse;font-size:13px">
      <thead>
        <tr style="border-bottom:1px solid #E5E7EB">
          <th style="padding:8px;text-align:left;font-size:11px;font-weight:700;color:#6B7280">N° Inscription</th>
          <th style="padding:8px;text-align:left;font-size:11px;font-weight:700;color:#6B7280">Formation</th>
          <th style="padding:8px;text-align:left;font-size:11px;font-weight:700;color:#6B7280">Année</th>
          <th style="padding:8px;text-align:left;font-size:11px;font-weight:700;color:#6B7280">Date</th>
          <th style="padding:8px;text-align:left;font-size:11px;font-weight:700;color:#6B7280">Statut</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($inscriptionsExistantes as $ins): ?>
        <tr style="border-bottom:1px solid #F3F4F6">
          <td style="padding:8px"><code style="font-size:11px;background:#F3F4F6;padding:2px 6px;border-radius:4px"><?= clean($ins['numero_inscription']) ?></code></td>
          <td style="padding:8px"><strong><?= clean($ins['filiere_code']) ?></strong> — <?= clean($ins['filiere_nom']) ?> (<?= $ins['nb_mois'] ?> mois)</td>
          <td style="padding:8px"><?= clean($ins['annee_libelle']) ?></td>
          <td style="padding:8px"><?= dateFR($ins['date_inscription']) ?></td>
          <td style="padding:8px"><span class="insc-badge"><?= clean($ins['statut']) ?></span></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php endif; ?>

  <!-- Erreurs -->
  <?php if ($errors): ?>
  <div style="background:#fce8e8;border-left:3px solid #c00;padding:12px 14px;border-radius:0 7px 7px 0;margin-bottom:16px;font-size:13px;color:#c00">
    <?php foreach ($errors as $e): ?><div>• <?= $e ?></div><?php endforeach; ?>
  </div>
  <?php endif; ?>

  <!-- Sélection de l'offre -->
  <form method="POST">
    <div class="insc-card">
      <h3>🎯 Choisir une offre de formation</h3>
      <p style="font-size:12px;color:#6B7280;margin:-12px 0 16px">Sélectionnez une formation parmi les offres ouvertes ci-dessous.</p>

      <?php if (empty($offres)): ?>
      <div style="padding:30px;text-align:center;color:#6B7280">
        <p style="font-size:14px;margin-bottom:8px">🚫 Aucune offre de formation ouverte pour le moment.</p>
        <a href="../offres/index.php" class="btn btn-sm btn-primary">Gérer les offres</a>
      </div>
      <?php else: ?>
        <?php foreach ($offres as $of): 
          $totalFormation = (float)$of['tarif_mensuel'] * (int)$of['nb_mois'];
          $alreadyInscrit = false;
          foreach ($inscriptionsExistantes as $ie) {
            if ($ie['offre_id'] == $of['id']) { $alreadyInscrit = true; break; }
          }
          if ($alreadyInscrit) continue; // Ne pas afficher les offres déjà souscrites
        ?>
        <label class="insc-offre">
          <input type="radio" name="offre_id" value="<?= $of['id'] ?>" onchange="this.closest('.insc-offre').classList.add('selected')">
          <div class="insc-offre-info">
            <div class="insc-offre-title">
              <?= clean($of['filiere_code']) ?> — <?= clean($of['filiere_nom']) ?>
              <span class="insc-badge" style="margin-left:8px"><?= clean($of['duree_libelle']) ?></span>
            </div>
            <div class="insc-offre-details">
              <span>📅 <?= clean($of['annee_libelle']) ?> — <?= clean($of['rentree_libelle']) ?></span>
              <span>💰 Tarif mensuel : <?= money((float)$of['tarif_mensuel']) ?></span>
            </div>
          </div>
          <div class="insc-offre-price"><?= money($totalFormation) ?></div>
        </label>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>

    <?php if (!empty($offres)): ?>
    <div style="display:flex;gap:10px;margin-top:8px">
      <button type="submit" class="btn btn-primary" style="padding:12px 24px;font-size:14px">✅ Valider l'inscription</button>
      <a href="show.php?id=<?= $apprenantId ?>" class="btn btn-outline">Annuler</a>
    </div>
    <?php endif; ?>
  </form>

  <div style="margin-top:16px;font-size:12px;color:#6B7280;background:#F9FAFB;padding:12px;border-radius:8px;border:1px solid #E5E7EB">
    <strong>💡 Information :</strong> L'inscription créera automatiquement un compte de scolarité avec le montant total à payer.
    Le paiement n'est pas obligatoire au moment de l'inscription. L'apprenant pourra payer plus tard en plusieurs versements.
  </div>
</div>
<?php require_once __DIR__ . '/../../includes/footer.php'; ?>