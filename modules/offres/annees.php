<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth.php';
$pageTitle  = 'Années académiques';
$activePage = 'offres';
$breadcrumb = '<a href="index.php">Offres</a> › Années académiques';
require_once __DIR__ . '/../../includes/header.php';

$db = getDB();

// Ajout d'une année
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'add') {
        $libelle  = trim($_POST['libelle'] ?? '');
        $dateDebut = $_POST['date_debut'] ?? null;
        $dateFin   = $_POST['date_fin'] ?? null;

        if ($libelle) {
            $check = $db->prepare("SELECT id FROM annees_academiques WHERE libelle=?");
            $check->execute([$libelle]);
            if ($check->fetch()) {
                setFlash('error', "L'année $libelle existe déjà.");
            } else {
                $db->prepare("INSERT INTO annees_academiques (libelle, date_debut, date_fin, statut) VALUES (?,?,?,'Active')")
                   ->execute([$libelle, $dateDebut, $dateFin]);
                setFlash('success', "Année académique $libelle créée.");
            }
        }
    } elseif ($_POST['action'] === 'toggle') {
        $id = (int)($_POST['id'] ?? 0);
        $a = $db->prepare("SELECT statut FROM annees_academiques WHERE id=?");
        $a->execute([$id]);
        $current = $a->fetchColumn();
        if ($current) {
            $new = $current === 'Active' ? 'Inactive' : 'Active';
            $db->prepare("UPDATE annees_academiques SET statut=? WHERE id=?")->execute([$new, $id]);
            setFlash('success', "Statut modifié.");
        }
    } elseif ($_POST['action'] === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        $check = $db->prepare("SELECT COUNT(*) FROM offres_formation WHERE annee_id=?");
        $check->execute([$id]);
        if ($check->fetchColumn() > 0) {
            setFlash('error', "Impossible de supprimer : des offres sont liées à cette année.");
        } else {
            $db->prepare("DELETE FROM annees_academiques WHERE id=?")->execute([$id]);
            setFlash('success', "Année académique supprimée.");
        }
    }
    header('Location: annees.php');
    exit;
}

$annees = $db->query("SELECT aa.*, (SELECT COUNT(*) FROM offres_formation WHERE annee_id=aa.id) AS nb_offres FROM annees_academiques aa ORDER BY aa.libelle DESC")->fetchAll();
?>
<style>
.aa-page { animation: offFadeIn .35s ease-out; }
@keyframes offFadeIn { from { opacity: 0; transform: translateY(6px); } to { opacity: 1; transform: translateY(0); } }
.aa-add-form {
  background: #fff;
  border-radius: 12px;
  border: 1px solid #E5E7EB;
  padding: 20px;
  margin-bottom: 20px;
}
.aa-add-form h3 { margin: 0 0 16px; font-size: 15px; font-weight: 700; color: #1F2937; }
.aa-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
  gap: 14px;
}
.aa-card {
  background: #fff;
  border-radius: 12px;
  border: 1px solid #E5E7EB;
  padding: 16px;
  transition: all .15s;
}
.aa-card:hover { box-shadow: 0 2px 8px rgba(0,0,0,.06); }
.aa-card-header {
  display: flex; align-items: center; justify-content: space-between;
  margin-bottom: 10px;
}
.aa-card-title {
  font-size: 15px; font-weight: 700; color: #1F2937;
  display: flex; align-items: center; gap: 8px;
}
.aa-badge {
  display: inline-flex; align-items: center; gap: 4px;
  padding: 2px 8px;
  border-radius: 10px;
  font-size: 10px; font-weight: 700;
}
.aa-badge-active { background: #DCFCE7; color: #166534; }
.aa-badge-inactive { background: #F3F4F6; color: #4B5563; }
.aa-card-body {
  font-size: 12px; color: var(--off-gray);
}
.aa-card-body div { margin-bottom: 3px; }
.aa-card-actions {
  display: flex; gap: 6px; margin-top: 12px;
}
.aa-btn {
  display: inline-flex; align-items: center; gap: 5px;
  padding: 6px 10px;
  border: 1.5px solid #E5E7EB;
  background: #fff;
  border-radius: 8px;
  font-size: 11.5px; font-weight: 600;
  text-decoration: none; color: #1F2937;
  cursor: pointer; font-family: inherit;
  transition: all .12s;
}
.aa-btn:hover { background: #F9FAFB; border-color: #D1D5DB; }
.aa-btn-primary {
  background: linear-gradient(90deg, #0F766E, #14B8A6);
  border-color: transparent; color: #fff;
}
.aa-btn-primary:hover { box-shadow: 0 2px 8px rgba(15,118,110,.3); }
.aa-btn-sm { padding: 4px 8px; font-size: 11px; }
</style>

<div class="aa-page">
  <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:16px">
    <div>
      <h2 style="margin:0;font-size:18px;font-weight:800;color:#1F2937">Années académiques</h2>
      <p style="margin:4px 0 0;font-size:13px;color:#6B7280">Gérer les années académiques du centre</p>
    </div>
    <a href="index.php" class="aa-btn">← Retour aux offres</a>
  </div>

  <!-- Formulaire d'ajout -->
  <div class="aa-add-form">
    <h3>➕ Nouvelle année académique</h3>
    <form method="POST" style="display:flex;gap:10px;flex-wrap:wrap;align-items:flex-end">
      <input type="hidden" name="action" value="add">
      <div>
        <label style="font-size:11px;font-weight:600;color:#6B7280;display:block;margin-bottom:4px">Libellé</label>
        <input type="text" name="libelle" placeholder="Ex: 2027-2028" required
               style="padding:8px 10px;border:1.5px solid #E5E7EB;border-radius:8px;font-size:13px;font-family:inherit;min-width:160px">
      </div>
      <div>
        <label style="font-size:11px;font-weight:600;color:#6B7280;display:block;margin-bottom:4px">Date début</label>
        <input type="date" name="date_debut"
               style="padding:8px 10px;border:1.5px solid #E5E7EB;border-radius:8px;font-size:13px;font-family:inherit">
      </div>
      <div>
        <label style="font-size:11px;font-weight:600;color:#6B7280;display:block;margin-bottom:4px">Date fin</label>
        <input type="date" name="date_fin"
               style="padding:8px 10px;border:1.5px solid #E5E7EB;border-radius:8px;font-size:13px;font-family:inherit">
      </div>
      <button type="submit" class="aa-btn aa-btn-primary">Créer</button>
    </form>
  </div>

  <!-- Liste -->
  <div class="aa-grid">
    <?php foreach ($annees as $a): ?>
    <div class="aa-card">
      <div class="aa-card-header">
        <div class="aa-card-title">
          <?= clean($a['libelle']) ?>
          <span class="aa-badge <?= $a['statut']==='Active'?'aa-badge-active':'aa-badge-inactive' ?>">
            <?= $a['statut'] ?>
          </span>
        </div>
      </div>
      <div class="aa-card-body">
        <div>📅 Début : <?= $a['date_debut'] ? dateFR($a['date_debut']) : '—' ?></div>
        <div>📅 Fin : <?= $a['date_fin'] ? dateFR($a['date_fin']) : '—' ?></div>
        <div>📚 Offres liées : <strong><?= (int)$a['nb_offres'] ?></strong></div>
      </div>
      <div class="aa-card-actions">
        <form method="POST" style="display:inline">
          <input type="hidden" name="action" value="toggle">
          <input type="hidden" name="id" value="<?= $a['id'] ?>">
          <button type="submit" class="aa-btn aa-btn-sm">
            <?= $a['statut']==='Active' ? '🔴 Désactiver' : '🟢 Activer' ?>
          </button>
        </form>
        <form method="POST" style="display:inline" onsubmit="return confirm('Supprimer cette année académique ?')">
          <input type="hidden" name="action" value="delete">
          <input type="hidden" name="id" value="<?= $a['id'] ?>">
          <button type="submit" class="aa-btn aa-btn-sm" style="color:#DC2626">🗑 Supprimer</button>
        </form>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
</div>
<?php require_once __DIR__ . '/../../includes/footer.php'; ?>