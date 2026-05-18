<?php
// produits.php - Catalogue produits (côté client)
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/config/auth.php';
requireLogin();

$db = getDB();

$search = trim($_GET['search'] ?? '');
$cat_filter = trim($_GET['categorie'] ?? '');

$sql = "SELECT p.*, f.nom as fournisseur_nom FROM produit p LEFT JOIN fournisseur f ON p.fournisseur_id = f.id WHERE p.quantite > 0";
$params = [];
if ($search) { $sql .= " AND p.nom LIKE ?"; $params[] = "%$search%"; }
if ($cat_filter) { $sql .= " AND p.categorie = ?"; $params[] = $cat_filter; }
$sql .= " ORDER BY p.nom";

$stmt = $db->prepare($sql);
$stmt->execute($params);
$produits = $stmt->fetchAll();

$categories = $db->query("SELECT DISTINCT categorie FROM produit WHERE categorie IS NOT NULL AND quantite > 0 ORDER BY categorie")->fetchAll(PDO::FETCH_COLUMN);

// Images par défaut selon la catégorie
function getDefaultImage($categorie, $nom) {
    $cat = strtolower($categorie ?? '');
    $images = [
        'informatique'   => 'https://images.unsplash.com/photo-1496181133206-80ce9b88a853?w=400&q=80',
        'périphériques'  => 'https://images.unsplash.com/photo-1527864550417-7fd91fc51a46?w=400&q=80',
        'écrans'         => 'https://images.unsplash.com/photo-1527443224154-c4a3942d3acf?w=400&q=80',
        'stockage'       => 'https://images.unsplash.com/photo-1597872200969-2b65d56bd16b?w=400&q=80',
        'accessoires'    => 'https://images.unsplash.com/photo-1558618666-fcd25c85cd64?w=400&q=80',
        'réseau'         => 'https://images.unsplash.com/photo-1558494949-ef010cbdcc31?w=400&q=80',
        'imprimantes'    => 'https://images.unsplash.com/photo-1612815154858-60aa4c59eaa6?w=400&q=80',
    ];
    foreach ($images as $key => $url) {
        if (strpos($cat, $key) !== false) return $url;
    }
    return 'https://images.unsplash.com/photo-1581091226825-a6a2a5aee158?w=400&q=80';
}

include __DIR__ . '/includes/header.php';
?>

<div class="page-header">
    <h1>Catalogue Produits</h1>
    <span class="text-muted"><?= count($produits) ?> produit(s) disponibles</span>
</div>

<!-- Filtres par catégorie (boutons) -->
<div class="cat-tabs">
    <a href="produits.php" class="cat-tab <?= $cat_filter === '' ? 'active' : '' ?>">Tous</a>
    <?php foreach ($categories as $c): ?>
        <a href="?categorie=<?= urlencode($c) ?>" class="cat-tab <?= $cat_filter === $c ? 'active' : '' ?>">
            <?= htmlspecialchars($c) ?>
        </a>
    <?php endforeach; ?>
</div>

<!-- Barre de recherche -->
<div class="filters-bar">
    <form method="GET" class="filters-form">
        <?php if ($cat_filter): ?>
            <input type="hidden" name="categorie" value="<?= htmlspecialchars($cat_filter) ?>">
        <?php endif; ?>
        <input type="text" name="search" placeholder="🔍 Rechercher un produit..." value="<?= htmlspecialchars($search) ?>">
        <button type="submit" class="btn btn-outline">Rechercher</button>
        <a href="produits.php" class="btn btn-outline">Réinitialiser</a>
    </form>
</div>

<!-- Grille produits -->
<div class="produits-grid">
    <?php foreach ($produits as $p): ?>
        <div class="produit-card">
            <div class="produit-img">
                <?php if ($p['image']): ?>
                    <img src="/jsphp/uploads/produits/<?= htmlspecialchars($p['image']) ?>" alt="<?= htmlspecialchars($p['nom']) ?>">
                <?php else: ?>
                    <img src="<?= getDefaultImage($p['categorie'], $p['nom']) ?>" alt="<?= htmlspecialchars($p['nom']) ?>" onerror="this.parentElement.innerHTML='<div class=\'no-img-lg\'>📦</div>'">
                <?php endif; ?>
                <div class="produit-badge-cat"><?= htmlspecialchars($p['categorie'] ?? 'Autre') ?></div>
            </div>
            <div class="produit-info">
                <h3><?= htmlspecialchars($p['nom']) ?></h3>
                <?php if ($p['description']): ?>
                    <p class="produit-desc"><?= htmlspecialchars($p['description']) ?></p>
                <?php endif; ?>
                <div class="produit-footer">
                    <span class="produit-prix"><?= number_format($p['prix'], 2, ',', ' ') ?> DT</span>
                    <span class="badge <?= $p['quantite'] <= $p['seuil_alerte'] ? 'badge-warning' : 'badge-success' ?>">
                        <?= $p['quantite'] ?> en stock
                    </span>
                </div>
                <?php if ($p['fournisseur_nom']): ?>
                    <small class="text-muted">🏢 <?= htmlspecialchars($p['fournisseur_nom']) ?></small>
                <?php endif; ?>
            </div>
        </div>
    <?php endforeach; ?>
    <?php if (empty($produits)): ?>
        <div class="empty-state">
            <div style="font-size:48px;margin-bottom:12px">📦</div>
            <p>Aucun produit disponible.</p>
        </div>
    <?php endif; ?>
</div>

<style>
/* Onglets catégories */
.cat-tabs {
    display: flex;
    gap: 8px;
    flex-wrap: wrap;
    margin-bottom: 16px;
}
.cat-tab {
    padding: 6px 16px;
    border-radius: 20px;
    border: 1px solid var(--gray-200);
    background: white;
    color: var(--gray-700);
    font-size: 13px;
    font-weight: 500;
    text-decoration: none;
    transition: all 0.15s;
}
.cat-tab:hover { border-color: var(--primary); color: var(--primary); }
.cat-tab.active { background: var(--primary); color: white; border-color: var(--primary); }

/* Image avec badge catégorie */
.produit-img { position: relative; height: 180px; background: var(--gray-100); overflow: hidden; }
.produit-img img { width: 100%; height: 100%; object-fit: cover; transition: transform 0.3s; }
.produit-card:hover .produit-img img { transform: scale(1.05); }
.produit-badge-cat {
    position: absolute;
    top: 8px; left: 8px;
    background: rgba(0,0,0,0.55);
    color: white;
    font-size: 10px;
    font-weight: 600;
    padding: 3px 8px;
    border-radius: 20px;
    text-transform: uppercase;
    letter-spacing: 0.05em;
}
.produit-info { padding: 14px; }
.produit-info h3 { font-size: 14px; font-weight: 600; margin-bottom: 6px; color: var(--gray-900); }
.produit-desc { font-size: 12px; color: var(--gray-500); margin-bottom: 10px; line-height: 1.4; }
.produit-footer { display: flex; justify-content: space-between; align-items: center; margin-bottom: 6px; }
.produit-prix { font-size: 16px; font-weight: 700; color: var(--primary); }
</style>

<?php include __DIR__ . '/includes/footer.php'; ?>