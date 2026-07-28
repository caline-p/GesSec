<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth.php';
$pageTitle  = 'Durées de formation';
$activePage = 'offres';
$breadcrumb = '<a href="index.php">Offres</a> › Durées';
require_once __DIR__ . '/../../includes/header.php';

$db = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'add') {
        $libelle = trim($_POST['libelle'] ?? '');
        $nbMois  = (int)($_POST['nb_mois'] ?? 0);
        if ($libelle && $nbMois > 0) {
            $check = $db->prepare("SELECT id FROM durees WHERE nb_mois=?");
            $check->execute([$nbMois]);
            if ($check->fetch()) {
                setFlash('error', "Cette durée ($nbMois mois) existe déjà.");
            } else {
                $db->prepare("INSERT INTO durees (libelle, nb_mois) VALUES (?,?)")->execute([$libelle, $nbMois]);
                setFlash('success', "Durée créée.");
            }
        } else {
            setFlash('error', "Tous les champs sont obligatoires.");
        }
    } elseif ($_POST['action'] === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        $check = $db->prepare("SELECT COUNT(*) FROM offres_formation WHERE duree_id=?");
        $check->execute([$id]);
        if ($check->fetchColumn() > 0) {
            setFlash('error', "Impossible de supprimer : des offres utilisent cette durée.");
        } else {
            $db->prepare("DELETE FROM durees WHERE id=?")->execute([$id]);
            setFlash('success', "Durée supprimée.");
        }
    }
    header('Location: durees.php');
    exit;
}

$durees = $db->query("SELECT d.*, (SELECT COUNT(*) FROM offres_formation WHERE duree_id=d.id) AS nb_offres FROM durees d ORDER BY d.nb_mois")->fetchAll();
?>
<style>
.aa-page { animation: offFadeIn .35s ease-out; }
@keyframes offFadeIn { from { opacity: 0; transform: translateY(6px); } to { opacity: 1; transform: translateY(0); } }
.aa-add-form { background: #fff; border-radius: 12px; border: 1px solid #E5E7EB; padding: 20px; margin-bottom: 20px; }
.aa-add-form h3 { margin: 0 0 16px; font-size: 15px; font-weight: 700; color: #1F2937; }
.aa-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(240px, 1fr)); gap: 14px; }
.aa-card { background: #fff; border-radius: 12px; border: 1px solid #E5E7EB; padding: 16px; transition: all .15s; text-align: center; }
.aa-card:hover { box-shadow: 0 2px 8px rgba(0,0,0,.06); }
.aa-card-title { font-size: 24px; font-weight: 800; color: #0F766E; margin-bottom: 4px; }
.aa-card-sub { font-size: 12px; color: #6B7280; margin-bottom: 8px; }
.aa-card-body { font-size: 12px; color: #6B7280; margin-bottom: 12px; }
.aa-btn { display: inline-flex; align-items: center; gap: 5px; padding: 6px 10px; border: 1.5px solid #E5E7EB; background: #fff; border-radius: 8px; font-size: 11.5px; font-weight: 600; text-decoration: none; color: #1F2937; cursor: pointer; font-family: inherit; transition: all .12s; }
.aa-btn:hover { background: #F9FAFB; border-color: #D1D5DB; }
.aa-btn-primary { background: linear-gradient(90deg, #0F766E, #14B8A6); border-color: transparent; color: #fff; }
.aa-btn-primary:hover { box-shadow: 0 2px 8px rgba(15,118,110,.3); }
.aa-btn-sm { padding: 4px 8px; font-size: 11px; }
</style>

<div class="aa-page">
  <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:16px">
    <div>
      <h2 style="margin:0;font-size:18px;font-weight:800;color:#1F2937">Durées de formation</h2>
      <p style="margin:4px 0 0;font-size:13px;color:#6B7280">Gérer les durées disponibles pour les formations</p>
    </div>
    <a href="index.php" class="aa-btn">← Retour aux offres</a>
  </div>

  <!-- Formulaire d'ajout -->
  <div class="aa-add-form">
    <h3>➕ Nouvelle durée</h3>
    <form method="POST" style="display:flex;gap:10px;flex-wrap:wrap;align-items:flex-end">
      <input type="hidden" name="action" value="add">
      <div>
        <label style="font-size:11px;font-weight:600;color:#6B7280;display:block;margin-bottom:4px">Libellé</label>
        <input type="text" name="libelle" placeholder="Ex: 9 mois" required
               style="padding:8px 10px;border:1.5px solid #E5E7EB;border-radius:8px;font-size:13px;font-family:inherit;min-width:160px">
      </div>
      <div>
        <label style="font-size:11px;font-weight:600;color:#6B7280;display:block;margin-bottom:4px">Nombre de mois</label>
        <input type="number" name="nb_mois" min="1" max="60" required
               style="padding:8px 10px;border:1.5px solid #E5E7EB;border-radius:8px;font-size:13px;font-family:inherit;width:80px">
      </div>
      <button type="submit" class="aa-btn aa-btn-primary">Créer</button>
    </form>
  </div>

  <!-- Liste -->
  <div class="aa-grid">
    <?php foreach ($durees as $d): ?>
    <div class="aa-card">
      <div class="aa-card-title"><?= (int)$d['nb_mois'] ?> mois</div>
      <div class="aa-card-sub"><?= clean($d['libelle']) ?></div>
      <div class="aa-card-body">📚 Offres liées : <strong><?= (int)$d['nb_offres'] ?></strong></div>
      <form method="POST" style="display:inline" onsubmit="return confirm('Supprimer cette durée ?')">
        <input type="hidden" name="action" value="delete">
        <input type="hidden" name="id" value="<?= $d['id'] ?>">
        <button type="submit" class="aa-btn aa-btn-sm" style="color:#DC2626">🗑 Supprimer</button>
      </form>
    </div>
    <?php endforeach; ?>
  </div>
</div>
<?php require_once __DIR__ . '/../../includes/footer.php'; ?>