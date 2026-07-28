<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/scolarite.php';

$db = getDB();
$id = (int)($_GET['id'] ?? 0);
$a = $db->prepare("SELECT * FROM apprenants WHERE id=?");
$a->execute([$id]);
$a = $a->fetch();
if (!$a) { setFlash('error', 'Apprenant introuvable.'); header('Location: index.php'); exit; }

$pageTitle  = 'Fiche : ' . $a['prenom'] . ' ' . $a['nom'];
$activePage = 'apprenants';
$breadcrumb = '<a href="index.php">Apprenants</a> › ' . clean($a['prenom'].' '.$a['nom']);
require_once __DIR__ . '/../../includes/header.php';

// Inscriptions de l'apprenant
$inscriptions = $db->prepare("
    SELECT i.*, of.id AS offre_id, of.tarif_mensuel, of.frais_inscription AS offre_frais_inscription,
           f.code AS filiere_code, f.nom AS filiere_nom, d.libelle AS duree_libelle, d.nb_mois,
           aa.libelle AS annee_libelle, r.libelle AS rentree_libelle
    FROM inscriptions i
    INNER JOIN offres_formation of ON of.id = i.offre_id
    INNER JOIN filieres f ON f.id = of.filiere_id
    INNER JOIN durees d ON d.id = of.duree_id
    INNER JOIN annees_academiques aa ON aa.id = of.annee_id
    INNER JOIN rentrees r ON r.id = of.rentree_id
    WHERE i.apprenant_id = ?
    ORDER BY i.date_inscription DESC
");
$inscriptions->execute([$id]);
$inscriptions = $inscriptions->fetchAll();

// Comptes de scolarité pour chaque inscription
$comptes = [];
foreach ($inscriptions as $ins) {
    $c = $db->prepare("SELECT * FROM comptes_scolarite WHERE inscription_id=? ORDER BY id DESC LIMIT 1");
    $c->execute([$ins['id']]);
    $compte = $c->fetch();
    if ($compte) {
        // Échéances
        $ech = $db->prepare("SELECT * FROM echeances_paiement WHERE compte_scolarite_id=? ORDER BY date_echeance ASC");
        $ech->execute([$compte['id']]);
        $compte['echeances'] = $ech->fetchAll();
        $comptes[$ins['id']] = $compte;
    }
}

// Derniers paiements
$paiements = $db->prepare("
    SELECT p.*, u.prenom AS user_prenom, u.nom AS user_nom
    FROM paiements p
    LEFT JOIN utilisateurs u ON u.id = p.enregistre_par
    WHERE p.apprenant_id = ?
    ORDER BY p.date_paiement DESC
    LIMIT 10
");
$paiements->execute([$id]);
$paiements = $paiements->fetchAll();
?>
<style>
.show-page { animation: appFadeIn .35s ease-out; }
@keyframes appFadeIn { from { opacity: 0; transform: translateY(6px); } to { opacity: 1; transform: translateY(0); } }

.show-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-bottom: 16px; }
.show-card {
  background: #fff; border-radius: 12px; border: 1px solid #E5E7EB;
  overflow: hidden; box-shadow: 0 1px 3px rgba(0,0,0,.04);
}
.show-card-header {
  padding: 14px 20px; border-bottom: 1px solid #F3F4F6;
  display: flex; align-items: center; justify-content: space-between;
}
.show-card-title {
  display: flex; align-items: center; gap: 10px;
  font-size: 14px; font-weight: 700; color: #1F2937; margin: 0;
}
.show-card-title::before { content: ''; width: 3px; height: 16px; background: #1B3A6B; border-radius: 2px; }
.show-card-body { padding: 16px 20px; }
.show-field { display: flex; padding: 6px 0; border-bottom: 1px solid #F9FAFB; }
.show-field:last-child { border-bottom: none; }
.show-field-label { width: 140px; font-size: 12px; font-weight: 600; color: #6B7280; flex-shrink: 0; }
.show-field-value { font-size: 13px; color: #1F2937; }

.show-badge {
  display: inline-flex; align-items: center; gap: 4px;
  padding: 3px 9px; border-radius: 12px;
  font-size: 11px; font-weight: 700; letter-spacing: .02em;
}
.show-badge-green  { background: #DCFCE7; color: #166534; }
.show-badge-orange { background: #FED7AA; color: #9A3412; }
.show-badge-blue   { background: #DBEAFE; color: #1E40AF; }
.show-badge-gray   { background: #F3F4F6; color: #4B5563; }
.show-badge-red    { background: #FECACA; color: #991B1B; }

.show-inscription {
  border: 1px solid #E5E7EB; border-radius: 10px; margin-bottom: 12px; overflow: hidden;
}
.show-inscription-header {
  display: flex; align-items: center; justify-content: space-between;
  padding: 12px 16px; background: #F9FAFB; border-bottom: 1px solid #E5E7EB;
}
.show-inscription-body { padding: 12px 16px; }
.show-progress-bar {
  height: 8px; background: #E5E7EB; border-radius: 4px; overflow: hidden; margin: 8px 0;
}
.show-progress-fill {
  height: 100%; border-radius: 4px; transition: width .3s;
}
.show-actions { display: flex; gap: 6px; flex-wrap: wrap; }
.show-btn {
  display: inline-flex; align-items: center; gap: 6px;
  padding: 8px 12px; border: 1.5px solid #E5E7EB; background: #fff;
  border-radius: 8px; font-size: 12px; font-weight: 600;
  text-decoration: none; color: #1F2937; cursor: pointer; font-family: inherit;
  transition: all .12s;
}
.show-btn:hover { background: #F9FAFB; border-color: #D1D5DB; transform: translateY(-1px); }
.show-btn-primary {
  background: linear-gradient(90deg, #1B3A6B, #2E6DB4);
  border-color: transparent; color: #fff;
}
.show-btn-green {
  background: linear-gradient(90deg, #16A34A, #22C55E);
  border-color: transparent; color: #fff;
}
.show-btn-sm { padding: 5px 8px; font-size: 11px; }
.show-mono {
  font-family: 'SF Mono', Monaco, monospace;
  font-size: 11px; background: #F3F4F6; padding: 2px 6px;
  border-radius: 4px; color: #1B3A6B; font-weight: 600;
}
@media (max-width: 768px) { .show-grid { grid-template-columns: 1fr; } }
</style>

<div class="show-page">
  <!-- ═══ EN-TÊTE ═══ -->
  <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;margin-bottom:16px">
    <div style="display:flex;align-items:center;gap:14px">
      <div style="width:48px;height:48px;border-radius:12px;display:flex;align-items:center;justify-content:center;
                  font-size:18px;font-weight:800;color:#fff;background:linear-gradient(135deg,#2E6DB4,#1B3A6B)">
        <?= mb_strtoupper(mb_substr($a['prenom']??'',0,1).mb_substr($a['nom']??'',0,1)) ?>
      </div>
      <div>
        <h1 style="margin:0;font-size:20px;font-weight:800;color:#1F2937"><?= clean($a['prenom'].' '.$a['nom']) ?></h1>
        <div style="display:flex;gap:8px;margin-top:4px;flex-wrap:wrap">
          <span class="show-mono"><?= clean($a['matricule']) ?></span>
          <?php
          $statutMap = ['en_attente'=>'show-badge-orange','inscrit'=>'show-badge-green','suspendu'=>'show-badge-orange','diplome'=>'show-badge-blue','abandonne'=>'show-badge-gray'];
          $statutClass = $statutMap[$a['statut']] ?? 'show-badge-gray';
          ?>
          <span class="show-badge <?= $statutClass ?>"><?= clean(ucfirst($a['statut'])) ?></span>
        </div>
      </div>
    </div>
    <div class="show-actions">
      <a href="edit.php?id=<?= $id ?>" class="show-btn">
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/>
        </svg>
        Modifier
      </a>
      <a href="inscrire.php?id=<?= $id ?>" class="show-btn show-btn-primary">
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
          <line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/>
        </svg>
        Nouvelle inscription
      </a>
    </div>
  </div>

  <!-- ═══ GRILLE INFOS ═══ -->
  <div class="show-grid">
    <div class="show-card">
      <div class="show-card-header">
        <h2 class="show-card-title">Identité</h2>
      </div>
      <div class="show-card-body">
        <div class="show-field">
          <span class="show-field-label">Nom</span>
          <span class="show-field-value"><?= clean($a['nom']) ?></span>
        </div>
        <div class="show-field">
          <span class="show-field-label">Prénom</span>
          <span class="show-field-value"><?= clean($a['prenom']) ?></span>
        </div>
        <div class="show-field">
          <span class="show-field-label">Date naissance</span>
          <span class="show-field-value"><?= $a['date_naissance'] ? dateFR($a['date_naissance']) : '—' ?></span>
        </div>
        <div class="show-field">
          <span class="show-field-label">Lieu naissance</span>
          <span class="show-field-value"><?= clean($a['lieu_naissance'] ?? '—') ?></span>
        </div>
        <div class="show-field">
          <span class="show-field-label">Sexe</span>
          <span class="show-field-value"><?= $a['sexe'] === 'M' ? 'Masculin' : 'Féminin' ?></span>
        </div>
        <div class="show-field">
          <span class="show-field-label">Profession</span>
          <span class="show-field-value"><?= clean($a['profession'] ?? '—') ?></span>
        </div>
      </div>
    </div>

    <div class="show-card">
      <div class="show-card-header">
        <h2 class="show-card-title">Contact</h2>
      </div>
      <div class="show-card-body">
        <div class="show-field">
          <span class="show-field-label">Téléphone</span>
          <span class="show-field-value"><?= clean($a['telephone'] ?? '—') ?></span>
        </div>
        <div class="show-field">
          <span class="show-field-label">Parent/Tuteur</span>
          <span class="show-field-value"><?= clean($a['telephone_parent'] ?? '—') ?></span>
        </div>
        <div class="show-field">
          <span class="show-field-label">Email</span>
          <span class="show-field-value"><?= clean($a['email'] ?? '—') ?></span>
        </div>
        <div class="show-field">
          <span class="show-field-label">Adresse</span>
          <span class="show-field-value"><?= clean($a['adresse'] ?? '—') ?></span>
        </div>
        <div class="show-field">
          <span class="show-field-label">Créé le</span>
          <span class="show-field-value"><?= dateFR($a['created_at']) ?></span>
        </div>
      </div>
    </div>
  </div>

  <!-- ═══ INSCRIPTIONS ═══ -->
  <div class="show-card" style="margin-bottom:16px">
    <div class="show-card-header">
      <h2 class="show-card-title">📚 Inscriptions (<?= count($inscriptions) ?>)</h2>
      <a href="inscrire.php?id=<?= $id ?>" class="show-btn show-btn-primary show-btn-sm">+ Nouvelle</a>
    </div>
    <div class="show-card-body">
      <?php if (empty($inscriptions)): ?>
      <div style="text-align:center;padding:30px;color:#6B7280">
        <p style="font-size:14px;margin-bottom:8px">Aucune inscription pour le moment.</p>
        <a href="inscrire.php?id=<?= $id ?>" class="show-btn show-btn-primary">Inscrire à une formation</a>
      </div>
      <?php else: ?>
        <?php foreach ($inscriptions as $ins): 
          $compte = $comptes[$ins['id']] ?? null;
          $total = $compte ? (float)$compte['montant_total'] : 0;
          $paye = $compte ? (float)$compte['total_paye'] : 0;
          $reste = $compte ? (float)$compte['reste'] : 0;
          $pct = $total > 0 ? min(100, round(($paye / $total) * 100)) : 0;
        ?>
        <div class="show-inscription">
          <div class="show-inscription-header">
            <div>
              <strong style="font-size:14px"><?= clean($ins['filiere_code']) ?></strong>
              <span style="font-size:12px;color:#6B7280;margin-left:8px">— <?= clean($ins['filiere_nom']) ?></span>
              <span class="show-badge show-badge-blue" style="margin-left:8px"><?= clean($ins['duree_libelle']) ?></span>
            </div>
            <div style="display:flex;align-items:center;gap:8px">
              <span class="show-mono"><?= clean($ins['numero_inscription']) ?></span>
              <span class="show-badge <?= $ins['statut']==='Inscrit'?'show-badge-green':($ins['statut']==='Diplome'?'show-badge-blue':'show-badge-orange') ?>">
                <?= clean($ins['statut']) ?>
              </span>
            </div>
          </div>
          <div class="show-inscription-body">
            <div style="display:flex;gap:16px;flex-wrap:wrap;margin-bottom:8px;font-size:12px;color:#6B7280">
              <span>📅 Année : <strong><?= clean($ins['annee_libelle']) ?></strong></span>
              <span>🎯 Rentrée : <strong><?= clean($ins['rentree_libelle']) ?></strong></span>
              <span>📆 Inscrit le : <strong><?= dateFR($ins['date_inscription']) ?></strong></span>
            </div>

            <?php if ($compte): ?>
            <div style="display:flex;gap:20px;flex-wrap:wrap;margin:8px 0;font-size:13px">
              <span>💰 Total : <strong><?= money($total) ?></strong></span>
              <span style="color:#16A34A">✅ Payé : <strong><?= money($paye) ?></strong></span>
              <span style="color:#DC2626">⏳ Reste : <strong><?= money($reste) ?></strong></span>
              <span class="show-badge <?= $compte['statut']==='Solde'?'show-badge-green':($compte['statut']==='Partiellement paye'?'show-badge-orange':'show-badge-red') ?>">
                <?= $compte['statut'] ?>
              </span>
            </div>
            <div class="show-progress-bar">
              <div class="show-progress-fill" style="width:<?= $pct ?>%;background:<?= $pct>=100?'#16A34A':'#2E6DB4' ?>"></div>
            </div>

            <!-- Échéances -->
            <?php if (!empty($compte['echeances'])): ?>
            <details style="margin-top:8px">
              <summary style="font-size:12px;font-weight:600;color:#6B7280;cursor:pointer">
                📋 Échéancier (<?= count($compte['echeances']) ?> échéances)
              </summary>
              <table style="width:100%;margin-top:8px;border-collapse:collapse;font-size:11px">
                <thead>
                  <tr style="border-bottom:1px solid #E5E7EB">
                    <th style="padding:6px;text-align:left;color:#6B7280">Date</th>
                    <th style="padding:6px;text-align:right;color:#6B7280">Prévu</th>
                    <th style="padding:6px;text-align:right;color:#6B7280">Payé</th>
                    <th style="padding:6px;text-align:center;color:#6B7280">Statut</th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($compte['echeances'] as $ech): 
                    $echStatut = $ech['statut'];
                    $echBadge = $echStatut==='PAYE'?'show-badge-green':($echStatut==='PARTIEL'?'show-badge-orange':($echStatut==='DEPASSE'?'show-badge-red':'show-badge-gray'));
                  ?>
                  <tr style="border-bottom:1px solid #F3F4F6">
                    <td style="padding:6px"><?= dateFR($ech['date_echeance']) ?></td>
                    <td style="padding:6px;text-align:right"><?= money((float)$ech['montant_prevu']) ?></td>
                    <td style="padding:6px;text-align:right"><?= money((float)$ech['montant_paye']) ?></td>
                    <td style="padding:6px;text-align:center">
                      <span class="show-badge <?= $echBadge ?>"><?= $echStatut ?></span>
                    </td>
                  </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </details>
            <?php endif; ?>
            <?php endif; ?>
          </div>
        </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>
  </div>

  <!-- ═══ PAIEMENTS RÉCENTS ═══ -->
  <div class="show-card">
    <div class="show-card-header">
      <h2 class="show-card-title">💳 Paiements récents</h2>
      <a href="<?= APP_URL ?>/modules/paiements/index.php?search=<?= urlencode($a['matricule']) ?>" class="show-btn show-btn-sm">Voir tout</a>
    </div>
    <div class="show-card-body">
      <?php if (empty($paiements)): ?>
      <div style="text-align:center;padding:20px;color:#6B7280;font-size:13px">Aucun paiement enregistré.</div>
      <?php else: ?>
      <table style="width:100%;border-collapse:collapse;font-size:12px">
        <thead>
          <tr style="border-bottom:1px solid #E5E7EB">
            <th style="padding:8px;text-align:left;color:#6B7280;font-weight:600">Référence</th>
            <th style="padding:8px;text-align:left;color:#6B7280;font-weight:600">Date</th>
            <th style="padding:8px;text-align:right;color:#6B7280;font-weight:600">Montant</th>
            <th style="padding:8px;text-align:left;color:#6B7280;font-weight:600">Mode</th>
            <th style="padding:8px;text-align:left;color:#6B7280;font-weight:600">Agent</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($paiements as $p): ?>
          <tr style="border-bottom:1px solid #F3F4F6">
            <td style="padding:8px"><span class="show-mono"><?= clean($p['reference']) ?></span></td>
            <td style="padding:8px"><?= dateFR($p['date_paiement']) ?></td>
            <td style="padding:8px;text-align:right;font-weight:700;color:#16A34A"><?= money((float)$p['montant']) ?></td>
            <td style="padding:8px"><?= clean($p['mode_paiement']) ?></td>
            <td style="padding:8px;color:#6B7280"><?= clean($p['user_prenom']??'') ?> <?= clean($p['user_nom']??'') ?></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
      <?php endif; ?>
    </div>
  </div>
</div>
<?php require_once __DIR__ . '/../../includes/footer.php'; ?>