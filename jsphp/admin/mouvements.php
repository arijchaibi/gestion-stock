<?php
require_once '../config/db.php';
require_once '../config/auth.php';
requireAdmin();
$db = getDB(); $message = ''; $error = '';
$user = getCurrentUser();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'ajouter') {
        $produit_id = intval($_POST['produit_id']);
        $type = $_POST['type_mouvement'];
        $quantite = intval($_POST['quantite']);
        $note = trim($_POST['note'] ?? '');
        if (!$produit_id || !in_array($type, ['ENTREE','SORTIE']) || $quantite <= 0) {
            $error = 'Données invalides.';
        } else {
            if ($type === 'SORTIE') {
                $s = $db->prepare("SELECT quantite FROM produit WHERE id=?"); $s->execute([$produit_id]); $prod = $s->fetch();
                if ($prod['quantite'] < $quantite) $error = "Stock insuffisant ! Disponible : " . $prod['quantite'];
            }
            if (!$error) {
                $db->prepare("INSERT INTO mouvement (produit_id,type_mouvement,quantite,note,utilisateur_id) VALUES (?,?,?,?,?)")->execute([$produit_id,$type,$quantite,$note,$user['id']]);
                $op = $type === 'ENTREE' ? '+' : '-';
                $db->prepare("UPDATE produit SET quantite = quantite $op ? WHERE id=?")->execute([$quantite,$produit_id]);
                $message = "✅ Mouvement $type enregistré — $quantite unité(s).";
            }
        }
    }
    if ($action === 'supprimer') {
        $db->prepare("DELETE FROM mouvement WHERE id=?")->execute([intval($_POST['id'])]);
        $message = '🗑️ Mouvement supprimé.';
    }
}

$type_filter = $_GET['type'] ?? '';
$produit_filter = intval($_GET['produit_id'] ?? 0);

$sql = "SELECT m.*, p.nom as produit_nom, u.nom as user_nom FROM mouvement m LEFT JOIN produit p ON m.produit_id=p.id LEFT JOIN utilisateur u ON m.utilisateur_id=u.id WHERE 1=1";
$params = [];
if ($type_filter) { $sql .= " AND m.type_mouvement=?"; $params[] = $type_filter; }
if ($produit_filter) { $sql .= " AND m.produit_id=?"; $params[] = $produit_filter; }
$sql .= " ORDER BY m.date_mouvement DESC LIMIT 100";
$stmt = $db->prepare($sql); $stmt->execute($params);
$mouvements = $stmt->fetchAll();
$produits = $db->query("SELECT id,nom,quantite FROM produit ORDER BY nom")->fetchAll();

// Résumé
$total_entrees = $db->query("SELECT COALESCE(SUM(quantite),0) FROM mouvement WHERE type_mouvement='ENTREE'")->fetchColumn();
$total_sorties = $db->query("SELECT COALESCE(SUM(quantite),0) FROM mouvement WHERE type_mouvement='SORTIE'")->fetchColumn();

include '../includes/header.php';
?>
<div class="page-header">
    <div>
        <h1>Mouvements de Stock</h1>
        <p class="page-subtitle">Total entrées : <?= $total_entrees ?> · Total sorties : <?= $total_sorties ?></p>
    </div>
    <button class="btn btn-primary" onclick="toggleForm('form-add')">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
        Nouveau mouvement
    </button>
</div>

<?php if ($message): ?><div class="alert alert-success"><?= htmlspecialchars($message) ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert-danger"><?= htmlspecialchars($error) ?></div><?php endif; ?>

<!-- Formulaire -->
<div id="form-add" class="card hidden" style="border-top:3px solid var(--primary)">
    <div class="card-header">
        <h3>➕ Enregistrer un mouvement</h3>
        <button onclick="toggleForm('form-add')" class="btn-close">✕</button>
    </div>
    <form method="POST" style="padding:20px">
        <input type="hidden" name="action" value="ajouter">
        <div class="form-grid">
            <div class="form-group">
                <label class="form-label">Produit *</label>
                <select name="produit_id" required>
                    <option value="">-- Choisir un produit --</option>
                    <?php foreach ($produits as $p): ?>
                        <option value="<?= $p['id'] ?>"><?= htmlspecialchars($p['nom']) ?> (stock: <?= $p['quantite'] ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label class="form-label">Type de mouvement *</label>
                <select name="type_mouvement" required id="type-select">
                    <option value="ENTREE">📥 ENTRÉE — Réception stock</option>
                    <option value="SORTIE">📤 SORTIE — Expédition</option>
                </select>
            </div>
            <div class="form-group">
                <label class="form-label">Quantité *</label>
                <input type="number" name="quantite" min="1" required value="1" placeholder="Ex: 10">
            </div>
            <div class="form-group">
                <label class="form-label">Note / Motif</label>
                <input type="text" name="note" placeholder="Ex: Livraison fournisseur, Vente client...">
            </div>
        </div>
        <div class="form-actions">
            <button type="submit" class="btn btn-primary">💾 Enregistrer le mouvement</button>
            <button type="button" onclick="toggleForm('form-add')" class="btn btn-outline">Annuler</button>
        </div>
    </form>
</div>

<!-- Filtres -->
<div class="filters-bar">
    <form method="GET" class="filters-form">
        <select name="type">
            <option value="">Tous les types</option>
            <option value="ENTREE" <?= $type_filter==='ENTREE'?'selected':'' ?>>📥 ENTRÉE</option>
            <option value="SORTIE" <?= $type_filter==='SORTIE'?'selected':'' ?>>📤 SORTIE</option>
        </select>
        <select name="produit_id">
            <option value="">Tous les produits</option>
            <?php foreach ($produits as $p): ?>
                <option value="<?= $p['id'] ?>" <?= $produit_filter==$p['id']?'selected':'' ?>><?= htmlspecialchars($p['nom']) ?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="btn btn-outline">Filtrer</button>
        <a href="mouvements.php" class="btn btn-ghost">✕ Réinitialiser</a>
    </form>
</div>

<!-- Tableau -->
<div class="card">
    <div class="table-responsive">
        <table class="table">
            <thead><tr><th>#</th><th>Produit</th><th>Type</th><th>Quantité</th><th>Date & Heure</th><th>Note</th><th>Opérateur</th><th>Action</th></tr></thead>
            <tbody>
                <?php foreach ($mouvements as $m): ?>
                    <tr>
                        <td class="text-muted">#<?= $m['id'] ?></td>
                        <td><strong><?= htmlspecialchars($m['produit_nom'] ?? '-') ?></strong></td>
                        <td>
                            <span class="badge <?= $m['type_mouvement']==='ENTREE' ? 'badge-success' : 'badge-danger' ?>">
                                <?= $m['type_mouvement']==='ENTREE' ? '📥 ENTRÉE' : '📤 SORTIE' ?>
                            </span>
                        </td>
                        <td><strong><?= $m['quantite'] ?></strong> unité(s)</td>
                        <td><?= date('d/m/Y', strtotime($m['date_mouvement'])) ?><br><small class="text-muted"><?= date('H:i', strtotime($m['date_mouvement'])) ?></small></td>
                        <td><?= htmlspecialchars($m['note'] ?? '-') ?></td>
                        <td><?= htmlspecialchars($m['user_nom'] ?? 'Système') ?></td>
                        <td>
                            <form method="POST" style="display:inline" onsubmit="return confirm('Supprimer ce mouvement ?')">
                                <input type="hidden" name="action" value="supprimer">
                                <input type="hidden" name="id" value="<?= $m['id'] ?>">
                                <button type="submit" class="btn btn-sm btn-danger">🗑️</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (empty($mouvements)): ?><tr><td colspan="8"><div class="empty-state"><div class="empty-icon">📊</div><p>Aucun mouvement enregistré.</p></div></td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php include '../includes/footer.php'; ?>