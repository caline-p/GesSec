<?php
// modules/reunions/show.php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth.php';

$db = getDB();
$id = (int)($_GET['id'] ?? 0);

// 1. Infos réunion
$stmt = $db->prepare("SELECT * FROM reunions WHERE id = ?");
$stmt->execute([$id]);
$reunion = $stmt->fetch();

if (!$reunion) {
    die("Réunion non trouvée.");
}

// 2. Traitement de l'ajout d'un participant
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_participant'])) {
    requireCsrfToken();
    $user_id = (int)$_POST['utilisateur_id'];
    
    // Vérifier si déjà présent
    $chk = $db->prepare("SELECT id FROM reunion_participants WHERE reunion_id = ? AND utilisateur_id = ?");
    $chk->execute([$id, $user_id]);
    
    if (!$chk->fetch()) {
        $db->prepare("INSERT INTO reunion_participants (reunion_id, utilisateur_id, statut_presence) VALUES (?, ?, 'en_attente')")
           ->execute([$id, $user_id]);
        setFlash('success', 'Participant ajouté.');
    } else {
        setFlash('error', 'Ce participant est déjà invité.');
    }
    header("Location: show.php?id=$id");
    exit;
}

// 3. Traitement de l'ajout d'une décision
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_decision'])) {
    requireCsrfToken();
    $libelle = trim($_POST['libelle_decision'] ?? '');
    $resp_id = (int)$_POST['responsable_id'];
    $echeance = $_POST['date_echeance'] ?: null;
    $priorite = $_POST['priorite'] ?? 'moyenne';

    if ($libelle && $resp_id) {
        $db->prepare("INSERT INTO reunion_decisions (reunion_id, libelle_decision, responsable_id, date_echeance, priorite, statut) VALUES (?, ?, ?, ?, ?, 'a_faire')")
           ->execute([$id, $libelle, $resp_id, $echeance, $priorite]);
        setFlash('success', 'Décision enregistrée.');
    }
    header("Location: show.php?id=$id");
    exit;
}

// 4. Récupération des données pour l'affichage
$participants = $db->prepare("
    SELECT rp.*, p.nom, p.prenom, p.poste 
    FROM reunion_participants rp
    INNER JOIN personnel p ON rp.utilisateur_id = p.id
    WHERE rp.reunion_id = ?
");
$participants->execute([$id]);
$participants = $participants->fetchAll();

$decisions = $db->prepare("
    SELECT rd.*, p.nom, p.prenom 
    FROM reunion_decisions rd
    INNER JOIN personnel p ON rd.responsable_id = p.id
    WHERE rd.reunion_id = ?
");
$decisions->execute([$id]);
$decisions = $decisions->fetchAll();

// Liste du personnel pour les formulaires (exclure ceux déjà participants pour la liste d'ajout)
$all_personnel = $db->query("SELECT id, nom, prenom FROM personnel ORDER BY nom, prenom")->fetchAll();

$pageTitle = "Réunion : " . $reunion['titre'];
$activePage = 'reunions';
require_once __DIR__ . '/../../includes/header.php';
?>

<style>
.rn-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 24px; margin-top: 20px; }
@media (max-width: 1024px) { .rn-grid { grid-template-columns: 1fr; } }
.rn-section-title { font-size: 16px; font-weight: 700; margin-bottom: 15px; display: flex; align-items: center; gap: 10px; color: #1B3A6B; }
.form-inline { display: flex; gap: 10px; margin-bottom: 20px; background: #f9fafb; padding: 15px; border-radius: 8px; border: 1px solid #e5e7eb; }
.form-inline select, .form-inline input { flex: 1; padding: 8px; border: 1px solid #ddd; border-radius: 6px; }
.status-badge { padding: 3px 8px; border-radius: 10px; font-size: 11px; font-weight: 700; text-transform: uppercase; }
.status-a_faire { background: #FEF3C7; color: #92400E; }
.status-termine { background: #D1FAE5; color: #065F46; }
</style>

<div class="rn-page">
    <div class="rn-hero">
        <div class="rn-hero-content">
            <div class="rn-hero-text">
                <h1><?= htmlspecialchars($reunion['titre']) ?></h1>
                <p>📍 <?= htmlspecialchars($reunion['lieu'] ?: 'Lieu non défini') ?> | 📅 <?= dateFR($reunion['date_reunion']) ?></p>
            </div>
            <div class="rn-hero-stats">
                <a href="index.php" class="rn-btn" style="background: rgba(255,255,255,0.2); color: white; border: none;">← Retour</a>
            </div>
        </div>
    </div>

    <div class="rn-grid">
        <!-- COLONNE GAUCHE : PARTICIPANTS -->
        <section>
            <h2 class="rn-section-title">👥 Participants & Présences</h2>
            
            <!-- Formulaire ajout participant -->
            <form method="POST" class="form-inline">
                <?= csrfInput() ?>
                <select name="utilisateur_id" required>
                    <option value="">-- Inviter un membre --</option>
                    <?php foreach($all_personnel as $pers): ?>
                        <option value="<?= $pers['id'] ?>"><?= $pers['nom'] ?> <?= $pers['prenom'] ?></option>
                    <?php endforeach; ?>
                </select>
                <button type="submit" name="add_participant" class="rn-btn rn-btn-primary">Inviter</button>
            </form>

            <div class="rn-card">
                <table class="rn-table">
                    <thead>
                        <tr><th>Nom</th><th>Statut</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach($participants as $p): ?>
                        <tr>
                            <td>
                                <strong><?= htmlspecialchars($p['nom'] . ' ' . $p['prenom']) ?></strong><br>
                                <small style="color: #666;"><?= htmlspecialchars($p['poste']) ?></small>
                            </td>
                            <td>
                                <select class="rn-select" style="padding: 4px; font-size: 12px;" 
                                        onchange="updatePresence(<?= $p['id'] ?>, this.value)">
                                    <option value="en_attente" <?= $p['statut_presence']=='en_attente'?'selected':'' ?>>⏳ Attente</option>
                                    <option value="present" <?= $p['statut_presence']=='present'?'selected':'' ?>>✅ Présent</option>
                                    <option value="absent" <?= $p['statut_presence']=='absent'?'selected':'' ?>>❌ Absent</option>
                                    <option value="excuse" <?= $p['statut_presence']=='excuse'?'selected':'' ?>>📝 Excusé</option>
                                </select>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if(empty($participants)): ?>
                            <tr><td colspan="2" class="rn-empty">Aucun participant invité.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <!-- COLONNE DROITE : DÉCISIONS -->
        <section>
            <h2 class="rn-section-title">🎯 Décisions & Actions</h2>

            <!-- Formulaire ajout décision -->
            <form method="POST" class="rn-card" style="padding: 15px; margin-bottom: 20px; background: #f9fafb;">
                <?= csrfInput() ?>
                <div style="display: flex; flex-direction: column; gap: 10px;">
                    <input type="text" name="libelle_decision" placeholder="Libellé de la décision..." required class="rn-input">
                    <div style="display: flex; gap: 10px;">
                        <select name="responsable_id" required class="rn-select">
                            <option value="">-- Responsable --</option>
                            <?php foreach($all_personnel as $pers): ?>
                                <option value="<?= $pers['id'] ?>"><?= $pers['nom'] ?> <?= $pers['prenom'] ?></option>
                            <?php endforeach; ?>
                        </select>
                        <input type="date" name="date_echeance" class="rn-input">
                        <button type="submit" name="add_decision" class="rn-btn rn-btn-primary">Ajouter</button>
                    </div>
                </div>
            </form>

            <div class="rn-card">
                <table class="rn-table">
                    <thead>
                        <tr><th>Action</th><th>Responsable</th><th>Statut</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach($decisions as $d): ?>
                        <tr>
                            <td>
                                <?= htmlspecialchars($d['libelle_decision']) ?><br>
                                <small style="color: #999;">Échéance : <?= $d['date_echeance'] ? date('d/m/y', strtotime($d['date_echeance'])) : 'N/A' ?></small>
                            </td>
                            <td><?= htmlspecialchars($d['nom']) ?></td>
                            <td><span class="status-badge status-<?= $d['statut'] ?>"><?= str_replace('_', ' ', $d['statut']) ?></span></td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if(empty($decisions)): ?>
                            <tr><td colspan="3" class="rn-empty">Aucune décision enregistrée.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</div>

<script>
function updatePresence(participantId, newStatus) {
    fetch('ajax/update_presence.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: `id=${participantId}&statut=${newStatus}`
    })
    .then(r => r.json())
    .then(data => {
        if(!data.success) {
            alert('Erreur : ' + (data.message || 'Impossible de mettre à jour'));
        }
    })
    .catch(err => alert('Erreur réseau'));
}
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
