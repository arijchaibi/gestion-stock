<?php
require_once '../config/db.php';
require_once '../config/auth.php';
requireAdmin();
$db = getDB();
$message = ''; $error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'ajouter' || $action === 'modifier') {
        $nom = trim($_POST['nom'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $prix = floatval($_POST['prix'] ?? 0);
        $quantite = intval($_POST['quantite'] ?? 0);
        $categorie = trim($_POST['categorie'] ?? '');
        $seuil_alerte = intval($_POST['seuil_alerte'] ?? 5);
        $stock_minimum = intval($_POST['stock_minimum'] ?? 0);
        $fournisseur_id = intval($_POST['fournisseur_id'] ?? 0) ?: null;
        $image = $_POST['image_actuelle'] ?? null;
        if (!empty($_FILES['image']['name'])) {
            $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
            if (in_array($ext, ['jpg','jpeg','png','gif','webp'])) {
                $filename = uniqid('prod_') . '.' . $ext;
                $uploadDir = '../uploads/produits/';
                if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
                if (move_uploaded_file($_FILES['image']['tmp_name'], $uploadDir . $filename)) $image = $filename;
            }
        }
        if (empty($nom)) { $error = 'Le nom est obligatoire.'; }
        else {
            if ($action === 'ajouter') {
                $db->prepare("INSERT INTO produit (nom, description, prix, quantite, categorie, seuil_alerte, stock_minimum, image, fournisseur_id) VALUES (?,?,?,?,?,?,?,?,?)")->execute([$nom,$description,$prix,$quantite,$categorie,$seuil_alerte,$stock_minimum,$image,$fournisseur_id]);
                $message = '✅ Produit ajouté avec succès.';
            } else {
                $id = intval($_POST['id']);
                $db->prepare("UPDATE produit SET nom=?,description=?,prix=?,quantite=?,categorie=?,seuil_alerte=?,stock_minimum=?,image=?,fournisseur_id=? WHERE id=?")->execute([$nom,$description,$prix,$quantite,$categorie,$seuil_alerte,$stock_minimum,$image,$fournisseur_id,$id]);
                $message = '✅ Produit modifié avec succès.';
            }
        }
    }
    if ($action === 'supprimer') {
        $db->prepare("DELETE FROM produit WHERE id=?")->execute([intval($_POST['id'])]);
        $message = '🗑️ Produit supprimé.';
    }
}

$search = trim($_GET['search'] ?? '');
$cat_filter = trim($_GET['categorie'] ?? '');
$sql = "SELECT p.*, f.nom as fournisseur_nom FROM produit p LEFT JOIN fournisseur f ON p.fournisseur_id = f.id WHERE 1=1";
$params = [];
if ($search) { $sql .= " AND p.nom LIKE ?"; $params[] = "%$search%"; }
if ($cat_filter) { $sql .= " AND p.categorie = ?"; $params[] = $cat_filter; }
$sql .= " ORDER BY p.id DESC";
$stmt = $db->prepare($sql); $stmt->execute($params);
$produits = $stmt->fetchAll();
$categories = $db->query("SELECT DISTINCT categorie FROM produit WHERE categorie IS NOT NULL ORDER BY categorie")->fetchAll(PDO::FETCH_COLUMN);
$fournisseurs = $db->query("SELECT id, nom FROM fournisseur ORDER BY nom")->fetchAll();
$editProduit = null;
if (isset($_GET['edit'])) { $stmt = $db->prepare("SELECT * FROM produit WHERE id=?"); $stmt->execute([$_GET['edit']]); $editProduit = $stmt->fetch(); }

// Stats rapides
$total = count($produits);
$alertes_count = $db->query("SELECT COUNT(*) FROM produit WHERE quantite <= seuil_alerte")->fetchColumn();
$valeur = $db->query("SELECT COALESCE(SUM(prix*quantite),0) FROM produit")->fetchColumn();

include '../includes/header.php';
?>
<div class="page-header">
    <div>
        <h1>Gestion des Produits</h1>
        <p class="page-subtitle"><?= $total ?> produit(s) · <?= $alertes_count ?> alerte(s) · Valeur : <?= number_format($valeur,2,',',' ') ?> DT</p>
    </div>
    <button class="btn btn-primary" onclick="toggleForm('form-add')">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
        Nouveau produit
    </button>
</div>

<?php if ($message): ?><div class="alert alert-success"><?= htmlspecialchars($message) ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert-danger"><?= htmlspecialchars($error) ?></div><?php endif; ?>

<!-- Formulaire -->
<div id="form-add" class="card <?= ($editProduit || !empty($error)) ? '' : 'hidden' ?>" style="border-top:3px solid var(--primary)">
    <div class="card-header">
        <h3><?= $editProduit ? '✏️ Modifier le produit' : '➕ Nouveau produit' ?></h3>
        <button onclick="toggleForm('form-add')" class="btn-close">✕</button>
    </div>
    <form method="POST" enctype="multipart/form-data" style="padding:20px">
        <input type="hidden" name="action" value="<?= $editProduit ? 'modifier' : 'ajouter' ?>">
        <?php if ($editProduit): ?>
            <input type="hidden" name="id" value="<?= $editProduit['id'] ?>">
            <input type="hidden" name="image_actuelle" value="<?= htmlspecialchars($editProduit['image'] ?? '') ?>">
        <?php endif; ?>
        <div class="form-grid">
            <div class="form-group">
                <label class="form-label">Nom du produit *</label>
                <input type="text" name="nom" required placeholder="Ex: Ordinateur Portable Dell" value="<?= htmlspecialchars($editProduit['nom'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label class="form-label">Catégorie</label>
                <input type="text" name="categorie" placeholder="Ex: Informatique" value="<?= htmlspecialchars($editProduit['categorie'] ?? '') ?>" list="cat-list">
                <datalist id="cat-list"><?php foreach ($categories as $c): ?><option value="<?= htmlspecialchars($c) ?>"><?php endforeach; ?></datalist>
            </div>
            <div class="form-group">
                <label class="form-label">Prix (DT)</label>
                <input type="number" name="prix" step="0.01" min="0" placeholder="0.00" value="<?= $editProduit['prix'] ?? '' ?>">
            </div>
            <div class="form-group">
                <label class="form-label">Quantité en stock</label>
                <input type="number" name="quantite" min="0" value="<?= $editProduit['quantite'] ?? 0 ?>">
            </div>
            <div class="form-group">
                <label class="form-label">Seuil d'alerte</label>
                <input type="number" name="seuil_alerte" min="0" value="<?= $editProduit['seuil_alerte'] ?? 5 ?>">
                <p class="form-hint">Alerte si stock ≤ cette valeur</p>
            </div>
            <div class="form-group">
                <label class="form-label">Stock minimum</label>
                <input type="number" name="stock_minimum" min="0" value="<?= $editProduit['stock_minimum'] ?? 0 ?>">
            </div>
            <div class="form-group">
                <label class="form-label">Fournisseur</label>
                <select name="fournisseur_id">
                    <option value="">-- Aucun fournisseur --</option>
                    <?php foreach ($fournisseurs as $f): ?>
                        <option value="<?= $f['id'] ?>" <?= ($editProduit['fournisseur_id'] ?? '') == $f['id'] ? 'selected' : '' ?>><?= htmlspecialchars($f['nom']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label class="form-label">Image du produit</label>
                <input type="file" name="image" accept="image/*">
                <?php if (!empty($editProduit['image'])): ?>
                    <img src="/jsphp/uploads/produits/<?= htmlspecialchars($editProduit['image']) ?>" style="max-height:60px;margin-top:8px;border-radius:6px;border:1px solid var(--gray-200)">
                <?php endif; ?>
            </div>
            <div class="form-group full-width">
                <label class="form-label">Description</label>
                <textarea name="description" rows="2" placeholder="Description du produit..."><?= htmlspecialchars($editProduit['description'] ?? '') ?></textarea>
            </div>
        </div>
        <div class="form-actions">
            <button type="submit" class="btn btn-primary">
                <?= $editProduit ? '💾 Enregistrer les modifications' : '➕ Ajouter le produit' ?>
            </button>
            <button type="button" onclick="toggleForm('form-add')" class="btn btn-outline">Annuler</button>
        </div>
    </form>
</div>

<!-- Filtres -->
<div class="filters-bar">
    <form method="GET" class="filters-form">
        <input type="text" name="search" placeholder="🔍 Rechercher..." value="<?= htmlspecialchars($search) ?>">
        <select name="categorie">
            <option value="">Toutes les catégories</option>
            <?php foreach ($categories as $c): ?>
                <option value="<?= htmlspecialchars($c) ?>" <?= $cat_filter === $c ? 'selected' : '' ?>><?= htmlspecialchars($c) ?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="btn btn-outline">Filtrer</button>
        <a href="produits.php" class="btn btn-ghost">✕ Réinitialiser</a>
    </form>
</div>

<!-- Tableau -->
<div class="card">
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>#</th><th>Image</th><th>Produit</th><th>Catégorie</th>
                    <th>Prix</th><th>Stock</th><th>Seuil</th><th>Fournisseur</th><th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($produits as $p): ?>
                    <tr class="<?= $p['quantite'] <= $p['seuil_alerte'] ? 'row-alert' : '' ?>">
                        <td class="text-muted">#<?= $p['id'] ?></td>
                        <td>
                            <?php if ($p['image']): ?>
                                <img src="/jsphp/uploads/produits/<?= htmlspecialchars($p['image']) ?>" class="table-img">
                            <?php else: ?>
                                <div class="no-img">📦</div>
                            <?php endif; ?>
                        </td>
                        <td>
                            <strong><?= htmlspecialchars($p['nom']) ?></strong>
                            <?php if ($p['description']): ?><br><small class="text-muted"><?= htmlspecialchars(substr($p['description'],0,45)) ?>...</small><?php endif; ?>
                        </td>
                        <td><?php if ($p['categorie']): ?><span class="badge badge-info"><?= htmlspecialchars($p['categorie']) ?></span><?php else: ?>-<?php endif; ?></td>
                        <td><strong><?= number_format($p['prix'],2,',',' ') ?> DT</strong></td>
                        <td>
                            <span class="badge <?= $p['quantite'] == 0 ? 'badge-danger' : ($p['quantite'] <= $p['seuil_alerte'] ? 'badge-warning' : 'badge-success') ?>">
                                <?= $p['quantite'] == 0 ? '⚠ Rupture' : $p['quantite'].' unités' ?>
                            </span>
                        </td>
                        <td class="text-muted"><?= $p['seuil_alerte'] ?></td>
                        <td><?= htmlspecialchars($p['fournisseur_nom'] ?? '-') ?></td>
                        <td class="actions">
                            <a href="produits.php?edit=<?= $p['id'] ?>" class="btn btn-sm btn-outline" title="Modifier">✏️</a>
                            <form method="POST" style="display:inline" onsubmit="return confirm('Supprimer ce produit ?')">
                                <input type="hidden" name="action" value="supprimer">
                                <input type="hidden" name="id" value="<?= $p['id'] ?>">
                                <button type="submit" class="btn btn-sm btn-danger" title="Supprimer">🗑️</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (empty($produits)): ?>
                    <tr><td colspan="9">
                        <div class="empty-state"><div class="empty-icon">📦</div><p>Aucun produit trouvé.</p></div>
                    </td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php include '../includes/footer.php'; ?>