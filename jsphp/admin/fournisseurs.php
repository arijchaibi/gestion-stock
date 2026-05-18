<?php
require_once '../config/db.php';
require_once '../config/auth.php';
requireAdmin();
$db = getDB(); $message = ''; $error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'ajouter' || $action === 'modifier') {
        $nom = trim($_POST['nom'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $telephone = trim($_POST['telephone'] ?? '');
        $adresse = trim($_POST['adresse'] ?? '');
        $ville = trim($_POST['ville'] ?? '');
        if (empty($nom)) { $error = 'Le nom est obligatoire.'; }
        else {
            if ($action === 'ajouter') {
                $db->prepare("INSERT INTO fournisseur (nom,email,telephone,adresse,ville) VALUES (?,?,?,?,?)")->execute([$nom,$email,$telephone,$adresse,$ville]);
                $message = '✅ Fournisseur ajouté avec succès.';
            } else {
                $id = intval($_POST['id']);
                $db->prepare("UPDATE fournisseur SET nom=?,email=?,telephone=?,adresse=?,ville=? WHERE id=?")->execute([$nom,$email,$telephone,$adresse,$ville,$id]);
                $message = '✅ Fournisseur modifié.';
            }
        }
    }
    if ($action === 'supprimer') {
        $db->prepare("DELETE FROM fournisseur WHERE id=?")->execute([intval($_POST['id'])]);
        $message = '🗑️ Fournisseur supprimé.';
    }
}

$search = trim($_GET['search'] ?? '');
$sql = "SELECT f.*, COUNT(p.id) as nb_produits FROM fournisseur f LEFT JOIN produit p ON p.fournisseur_id = f.id WHERE 1=1";
$params = [];
if ($search) { $sql .= " AND f.nom LIKE ?"; $params[] = "%$search%"; }
$sql .= " GROUP BY f.id ORDER BY f.id DESC";
$stmt = $db->prepare($sql); $stmt->execute($params);
$fournisseurs = $stmt->fetchAll();

$editF = null;
if (isset($_GET['edit'])) { $s = $db->prepare("SELECT * FROM fournisseur WHERE id=?"); $s->execute([$_GET['edit']]); $editF = $s->fetch(); }

include '../includes/header.php';
?>
<div class="page-header">
    <div>
        <h1>Gestion des Fournisseurs</h1>
        <p class="page-subtitle"><?= count($fournisseurs) ?> fournisseur(s) enregistré(s)</p>
    </div>
    <button class="btn btn-primary" onclick="toggleForm('form-add')">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
        Nouveau fournisseur
    </button>
</div>

<?php if ($message): ?><div class="alert alert-success"><?= htmlspecialchars($message) ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert-danger"><?= htmlspecialchars($error) ?></div><?php endif; ?>

<div id="form-add" class="card <?= $editF ? '' : 'hidden' ?>" style="border-top:3px solid var(--primary)">
    <div class="card-header">
        <h3><?= $editF ? '✏️ Modifier' : '➕ Nouveau fournisseur' ?></h3>
        <button onclick="toggleForm('form-add')" class="btn-close">✕</button>
    </div>
    <form method="POST" style="padding:20px">
        <input type="hidden" name="action" value="<?= $editF ? 'modifier' : 'ajouter' ?>">
        <?php if ($editF): ?><input type="hidden" name="id" value="<?= $editF['id'] ?>"><?php endif; ?>
        <div class="form-grid">
            <div class="form-group">
                <label class="form-label">Nom *</label>
                <input type="text" name="nom" required placeholder="Nom du fournisseur" value="<?= htmlspecialchars($editF['nom'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label class="form-label">Email</label>
                <input type="email" name="email" placeholder="email@fournisseur.com" value="<?= htmlspecialchars($editF['email'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label class="form-label">Téléphone</label>
                <input type="text" name="telephone" placeholder="XX XXX XXX" value="<?= htmlspecialchars($editF['telephone'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label class="form-label">Ville</label>
                <input type="text" name="ville" placeholder="Ex: Tunis" value="<?= htmlspecialchars($editF['ville'] ?? '') ?>">
            </div>
            <div class="form-group full-width">
                <label class="form-label">Adresse complète</label>
                <input type="text" name="adresse" placeholder="Rue, numéro..." value="<?= htmlspecialchars($editF['adresse'] ?? '') ?>">
            </div>
        </div>
        <div class="form-actions">
            <button type="submit" class="btn btn-primary"><?= $editF ? '💾 Enregistrer' : '➕ Ajouter' ?></button>
            <button type="button" onclick="toggleForm('form-add')" class="btn btn-outline">Annuler</button>
        </div>
    </form>
</div>

<div class="filters-bar">
    <form method="GET" class="filters-form">
        <input type="text" name="search" placeholder="🔍 Rechercher un fournisseur..." value="<?= htmlspecialchars($search) ?>">
        <button type="submit" class="btn btn-outline">Filtrer</button>
        <a href="fournisseurs.php" class="btn btn-ghost">✕ Réinitialiser</a>
    </form>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table">
            <thead><tr><th>#</th><th>Nom</th><th>Email</th><th>Téléphone</th><th>Ville</th><th>Produits</th><th>Actions</th></tr></thead>
            <tbody>
                <?php foreach ($fournisseurs as $f): ?>
                    <tr>
                        <td class="text-muted">#<?= $f['id'] ?></td>
                        <td><strong><?= htmlspecialchars($f['nom']) ?></strong></td>
                        <td><?= $f['email'] ? '<a href="mailto:'.htmlspecialchars($f['email']).'">'.htmlspecialchars($f['email']).'</a>' : '-' ?></td>
                        <td><?= htmlspecialchars($f['telephone'] ?? '-') ?></td>
                        <td><?= htmlspecialchars($f['ville'] ?? '-') ?></td>
                        <td><span class="badge badge-purple"><?= $f['nb_produits'] ?> produit(s)</span></td>
                        <td class="actions">
                            <a href="fournisseurs.php?edit=<?= $f['id'] ?>" class="btn btn-sm btn-outline">✏️</a>
                            <form method="POST" style="display:inline" onsubmit="return confirm('Supprimer ce fournisseur ?')">
                                <input type="hidden" name="action" value="supprimer">
                                <input type="hidden" name="id" value="<?= $f['id'] ?>">
                                <button type="submit" class="btn btn-sm btn-danger">🗑️</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (empty($fournisseurs)): ?><tr><td colspan="7"><div class="empty-state"><div class="empty-icon">🏢</div><p>Aucun fournisseur.</p></div></td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php include '../includes/footer.php'; ?>