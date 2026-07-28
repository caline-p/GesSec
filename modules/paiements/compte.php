<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/scolarite.php';
$pageTitle  = 'Compte de scolarité';
$activePage = 'paiements';

$db = getDB();
$apprenantId = (int)($_GET['apprenant_id'] ?? 0);

$a = $db->prepare(
    "SELECT ap.*, f.nom AS filiere_nom, f.duree, f.prix_mensuel
     FROM apprenants ap LEFT JOIN filieres f ON f.id = ap.filiere_id WHERE ap.id = ?"
);
$a->execute([$apprenantId]);
$apprenant = $a->fetch();

if (!$apprenant) {
    setFlash('error', 'Apprenant introuvable.');
    header('Location: ' . APP_URL . '/modules/paiements/index.php');
    exit;
}

// Marque les échéances en retard (purement indicatif, ne bloque rien)
marquerEcheancesDepassees($db);

// Récupère (ou crée) le compte de scolarité de l'apprenant
$compte = getOrCreateCompteForApprenant($db, $apprenantId, $_SESSION['user_id'] ?? null);

$echeances = [];
if ($compte) {
    $e = $db->prepare("SELECT * FROM echeances_paiement WHERE compte_scolarite_id = ? ORDER BY date_echeance ASC");
    $e->execute([$compte['id']]);
    $echeances = $e->fetchAll();
}

$statutBadges = [
    'EN_ATTENTE' => ['label' => 'En attente',  'class' => 'cp-badge-gray'],
    'PARTIEL'    => ['label' => 'Partiel',     'class' => 'cp-badge-orange'],
    'PAYE'       => ['label' => 'Payée',       'class' => 'cp-badge-green'],
    'DEPASSE'    => ['label' => 'En retard',   'class' => 'cp-badge-red'],
];

require_once __DIR__ . '/../../includes/header.php';
?>

<style>
.cp-page { max-width: 900px; }
.cp-hero {
  background: linear-gradient(135deg, #1B3A6B, #2E6DB4);
  border-radius: 14px; padding: 22px 26px; color: #fff; margin-bottom: 20px;
}
.cp-hero h1 { margin: 0 0 4px; font-size: 20px; font-weight: 800; }
.cp-hero p { margin: 0; font-size: 13px; color: rgba(255,255,255,.8); }
.cp-stats { display: grid; grid-template-columns: repeat(4,1fr); gap: 12px; margin-bottom: 20px; }
.cp-stat {
  background: #fff; border: 1px solid #E5E7EB; border-radius: 12px; padding: 14px 16px;
}
.cp-stat-label { font-size: 11px; text-transform: uppercase; letter-spacing: .04em; color: #6B7280; margin-bottom: 6px; }
.cp-stat-value { font-size: 18px; font-weight: 800; color: #1F2937; }
.cp-stat.green .cp-stat-value { color: #16A34A; }
.cp-stat.red .cp-stat-value { color: #DC2626; }
.cp-badge { display: inline-flex; align-items: center; padding: 3px 10px; border-radius: 12px; font-size: 11px; font-weight: 700; }
.cp-badge-gray   { background: #F3F4F6; color: #4B5563; }
.cp-badge-orange { background: #FEF3C7; color: #92400E; }
.cp-badge-green  { background: #DCFCE7; color: #166534; }
.cp-badge-red    { background: #FEE2E2; color: #991B1B; }
.cp-table { width: 100%; border-collapse: collapse; font-size: 13px; }
.cp-table th { text-align: left; padding: 10px 16px; background: #F9FAFB; font-size: 11px; text-transform: uppercase; color: #6B7280; border-bottom: 1px solid #E5E7EB; }
.cp-table td { padding: 10px 16px; border-bottom: 1px solid #F3F4F6; }
.cp-card { background: #fff; border: 1px solid #E5E7EB; border-radius: 12px; overflow: hidden; margin-bottom: 16px; }
.cp-card-header { padding: 14px 20px; border-bottom: 1px solid #F3F4F6; font-weight: 700; font-size: 14px; }
</style>

<div class="cp-page">

  <div style="display:flex;align-items:center;gap:12px;margin-bottom:18px">
    <a href="index.php" class="btn btn-outline btn-sm">&larr; Retour</a>
    <h2 class="page-title" style="margin:0">Compte de scolarité</h2>
  </div>

  <div class="cp-hero">
    <h1><?= clean($apprenant['nom'] . ' ' . $apprenant['prenom']) ?></h1>
    <p><?= clean($apprenant['matricule']) ?> — <?= clean($apprenant['filiere_nom'] ?? 'Sans filière') ?></p>
  </div>

  <?php if (!$compte): ?>
    <div class="cp-card"><div class="cp-card-header">Aucun compte de scolarité (apprenant sans filière).</div></div>
  <?php else: ?>

  <div class="cp-stats">
    <div class="cp-stat">
      <div class="cp-stat-label">Frais d'inscription</div>
      <div class="cp-stat-value"><?= money((float)$compte['montant_inscription']) ?></div>
    </div>
    <div class="cp-stat">
      <div class="cp-stat-label">Frais de formation</div>
      <div class="cp-stat-value"><?= money((float)$compte['montant_formation']) ?></div>
    </div>
    <div class="cp-stat green">
      <div class="cp-stat-label">Déjà payé</div>
      <div class="cp-stat-value"><?= money((float)$compte['total_paye']) ?></div>
    </div>
    <div class="cp-stat red">
      <div class="cp-stat-label">Reste à payer</div>
      <div class="cp-stat-value"><?= money((float)$compte['reste']) ?></div>
    </div>
  </div>

  <div style="margin-bottom:20px">
    <a href="create.php?apprenant_id=<?= $apprenantId ?>" class="btn btn-primary">+ Enregistrer un paiement</a>
  </div>

  <div class="cp-card">
    <div class="cp-card-header">
      Échéancier de paiement
      <span style="font-weight:400;color:#6B7280;font-size:12px">
        — statut : <span class="cp-badge <?= $compte['statut']==='Soldé'?'cp-badge-green':($compte['statut']==='Partiellement payé'?'cp-badge-orange':'cp-badge-gray') ?>"><?= clean($compte['statut']) ?></span>
      </span>
    </div>
    <table class="cp-table">
      <thead>
        <tr>
          <th>Échéance</th>
          <th>Montant prévu</th>
          <th>Montant payé</th>
          <th>Statut</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($echeances as $e):
          $b = $statutBadges[$e['statut']] ?? $statutBadges['EN_ATTENTE'];
        ?>
        <tr>
          <td><?= dateFR($e['date_echeance']) ?></td>
          <td><?= money((float)$e['montant_prevu']) ?></td>
          <td><?= money((float)$e['montant_paye']) ?></td>
          <td><span class="cp-badge <?= $b['class'] ?>"><?= $b['label'] ?></span></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <p style="font-size:12px;color:#6B7280">
    💡 Cet échéancier est indicatif : il aide à suivre les paiements dans le temps mais
    n'empêche jamais un apprenant de payer en avance, en retard, ou par tranches libres.
  </p>

  <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
