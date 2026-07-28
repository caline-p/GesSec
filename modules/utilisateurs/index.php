<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth.php';
requireLogin();
requirePermission('utilisateurs', 'view');

$pageTitle  = 'Gestion des utilisateurs';
$activePage = 'utilisateurs';
$breadcrumb = 'Gestion des utilisateurs';
require_once __DIR__ . '/../../includes/header.php';

$db = getDB();
$utilisateurs = $db->query(
    "SELECT id, prenom, nom, email, role, statut, derniere_connexion,
            DATE_FORMAT(date_creation, '%d/%m/%Y') AS date_creation
     FROM utilisateurs ORDER BY nom, prenom"
)->fetchAll();
?>

<style>
.usr-page { animation: fadeIn .3s ease-out; }
@keyframes fadeIn { from { opacity:0; transform:translateY(6px); } to { opacity:1; transform:translateY(0); } }
.usr-hero {
  background: linear-gradient(135deg, #1B3A6B, #2E6DB4);
  border-radius: 14px; padding: 22px 26px; color: #fff; margin-bottom: 22px;
  display: flex; align-items: center; justify-content: space-between; gap: 16px; flex-wrap: wrap;
}
.usr-hero h1 { margin: 0; font-size: 20px; font-weight: 800; }
.usr-hero p { margin: 4px 0 0; font-size: 13px; color: rgba(255,255,255,.75); }
.usr-card {
  background: #fff; border: 1px solid #E5E7EB; border-radius: 12px; overflow: hidden; box-shadow: 0 1px 3px rgba(0,0,0,.04);
}
.usr-card-header {
  padding: 14px 20px; border-bottom: 1px solid #F3F4F6;
  display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 10px;
  background: #F9FAFB;
}
.usr-card-title { font-size: 14px; font-weight: 700; color: #1F2937; margin: 0; display: flex; align-items: center; gap: 8px; }
.usr-table { width: 100%; border-collapse: collapse; font-size: 13px; }
.usr-table th { text-align: left; padding: 10px 16px; font-size: 11px; font-weight: 700; text-transform: uppercase; color: #6B7280; background: #F9FAFB; border-bottom: 1px solid #E5E7EB; }
.usr-table td { padding: 10px 16px; border-bottom: 1px solid #F3F4F6; }
.usr-table tr:hover { background: #FAFBFC; }
.usr-badge {
  display: inline-flex; align-items: center; gap: 4px; padding: 3px 10px; border-radius: 12px; font-size: 11px; font-weight: 700;
}
.usr-badge-admin { background: #1B3A6B; color: #fff; }
.usr-badge-directeur { background: #7C3AED; color: #fff; }
.usr-badge-secretaire { background: #2563EB; color: #fff; }
.usr-badge-comptable { background: #059669; color: #fff; }
.usr-status { display: inline-flex; align-items: center; gap: 4px; font-size: 11px; font-weight: 600; }
.usr-status-active { color: #16A34A; }
.usr-status-inactif { color: #DC2626; }
.usr-avatar {
  width: 32px; height: 32px; border-radius: 50%;
  background: linear-gradient(135deg, #1B3A6B, #2E6DB4);
  color: #fff; display: inline-flex; align-items: center; justify-content: center;
  font-weight: 700; font-size: 13px;
}
.usr-empty { padding: 60px 20px; text-align: center; color: #6B7280; }
.usr-empty-icon { margin: 0 auto 12px; width: 48px; height: 48px; background: #F3F4F6; border-radius: 50%; display: flex; align-items: center; justify-content: center; color: #9CA3AF; }
</style>

<div class="usr-page">
  <div class="usr-hero">
    <div>
      <h1>Gestion des utilisateurs</h1>
      <p>Gérez les comptes des administrateurs, directeurs, secrétaires et comptables.</p>
    </div>
    <a href="create.php" class="btn btn-primary" style="display:inline-flex;align-items:center;gap:6px;">
      <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
      Nouvel utilisateur
    </a>
  </div>

  <div class="usr-card">
    <div class="usr-card-header">
      <h2 class="usr-card-title">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
        Liste des utilisateurs
      </h2>
      <span style="font-size:12px;color:#6B7280;"><strong><?= count($utilisateurs) ?></strong> utilisateur(s)</span>
    </div>

    <?php if (empty($utilisateurs)): ?>
      <div class="usr-empty">
        <div class="usr-empty-icon">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/></svg>
        </div>
        <h3 style="margin:0 0 6px;font-size:15px;color:#1F2937;">Aucun utilisateur</h3>
        <p style="margin:0;font-size:13px;">Créez le premier utilisateur pour commencer.</p>
      </div>
    <?php else: ?>
    <div class="table-wrap">
      <table class="usr-table">
        <thead>
          <tr>
            <th>Utilisateur</th>
            <th>Email</th>
            <th>Rôle</th>
            <th>Statut</th>
            <th>Dernière connexion</th>
            <th>Créé le</th>
            <th style="text-align:right">Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($utilisateurs as $u): 
            $initials = strtoupper($u['prenom'][0] . $u['nom'][0]);
            $roleBadge = 'usr-badge-' . $u['role'];
          ?>
          <tr>
            <td>
              <div style="display:flex;align-items:center;gap:10px;">
                <span class="usr-avatar"><?= clean($initials) ?></span>
                <div>
                  <strong><?= clean($u['prenom'] . ' ' . $u['nom']) ?></strong>
                </div>
              </div>
            </td>
            <td><span style="color:#6B7280;font-size:12px;"><?= clean($u['email']) ?></span></td>
            <td><span class="usr-badge <?= $roleBadge ?>"><?= roleLabel($u['role']) ?></span></td>
            <td>
              <span class="usr-status <?= $u['statut'] === 'actif' ? 'usr-status-active' : 'usr-status-inactif' ?>">
                <span style="width:6px;height:6px;border-radius:50%;background:currentColor;display:inline-block;"></span>
                <?= $u['statut'] === 'actif' ? 'Actif' : 'Inactif' ?>
              </span>
            </td>
            <td><span style="color:#6B7280;font-size:12px;"><?= $u['derniere_connexion'] ? dateFR($u['derniere_connexion']) : 'Jamais' ?></span></td>
            <td><span style="color:#6B7280;font-size:12px;"><?= $u['date_creation'] ?></span></td>
            <td style="text-align:right">
              <div style="display:inline-flex;gap:4px">
                <a href="edit.php?id=<?= $u['id'] ?>" class="btn btn-sm btn-outline" title="Modifier">
                  <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/></svg>
                </a>
                <?php if ($u['id'] !== (int)$_SESSION['user_id']): ?>
                <a href="delete.php?id=<?= $u['id'] ?>" class="btn btn-sm btn-outline" style="color:#DC2626;border-color:#FEE2E2;" 
                   onclick="return confirm('Supprimer l\'utilisateur <?= clean($u['prenom'] . ' ' . $u['nom']) ?> ?')" title="Supprimer">
                  <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-2 14a2 2 0 0 1-2 2H9a2 2 0 0 1-2-2L5 6"/></svg>
                </a>
                <?php endif; ?>
              </div>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php endif; ?>
  </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
