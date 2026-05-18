<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/config/auth.php';
requireLogin();
$user = getCurrentUser();
$db = getDB();

$stats = [];
$stats['total_produits'] = $db->query("SELECT COUNT(*) FROM produit")->fetchColumn();
$stats['total_fournisseurs'] = $db->query("SELECT COUNT(*) FROM fournisseur")->fetchColumn();
$stats['total_utilisateurs'] = $db->query("SELECT COUNT(*) FROM utilisateur")->fetchColumn();
$stats['total_mouvements'] = $db->query("SELECT COUNT(*) FROM mouvement")->fetchColumn();
$stats['valeur_stock'] = $db->query("SELECT COALESCE(SUM(prix * quantite), 0) FROM produit")->fetchColumn();
$stats['alertes'] = $db->query("SELECT COUNT(*) FROM produit WHERE quantite <= seuil_alerte")->fetchColumn();

$alertes = $db->query("SELECT nom, quantite, seuil_alerte FROM produit WHERE quantite <= seuil_alerte ORDER BY quantite ASC LIMIT 5")->fetchAll();

$derniers_mvt = $db->query("
    SELECT m.type_mouvement, m.quantite, m.date_mouvement, m.note,
           p.nom as produit_nom, u.nom as utilisateur_nom
    FROM mouvement m
    LEFT JOIN produit p ON m.produit_id = p.id
    LEFT JOIN utilisateur u ON m.utilisateur_id = u.id
    ORDER BY m.date_mouvement DESC LIMIT 8
")->fetchAll();

$mvt_mois = $db->query("
    SELECT MONTH(date_mouvement) as mois, type_mouvement, SUM(quantite) as total
    FROM mouvement
    WHERE YEAR(date_mouvement) = YEAR(NOW())
    GROUP BY MONTH(date_mouvement), type_mouvement
    ORDER BY mois
")->fetchAll();

include __DIR__ . '/includes/header.php';
?>

<div class="page-header">
    <div>
        <h1>Tableau de bord</h1>
        <p class="page-subtitle">Bienvenue, <strong><?= htmlspecialchars($user['nom'] ?? $user['email']) ?></strong> 👋 — <?= date('l d F Y') ?></p>
    </div>
    <?php if (isAdmin()): ?>
    <div style="display:flex;gap:10px">
        <a href="admin/mouvements.php" class="btn btn-primary">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
            Nouveau mouvement
        </a>
    </div>
    <?php endif; ?>
</div>

<!-- Stats -->
<div class="stats-grid">
    <div class="stat-card blue">
        <div class="stat-icon blue">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/></svg>
        </div>
        <div class="stat-info">
            <span class="stat-value"><?= $stats['total_produits'] ?></span>
            <span class="stat-label">Produits</span>
        </div>
    </div>
    <div class="stat-card green">
        <div class="stat-icon green">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
        </div>
        <div class="stat-info">
            <span class="stat-value"><?= $stats['total_fournisseurs'] ?></span>
            <span class="stat-label">Fournisseurs</span>
        </div>
    </div>
    <div class="stat-card purple">
        <div class="stat-icon purple">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg>
        </div>
        <div class="stat-info">
            <span class="stat-value"><?= $stats['total_mouvements'] ?></span>
            <span class="stat-label">Mouvements</span>
        </div>
    </div>
    <div class="stat-card orange">
        <div class="stat-icon orange">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
        </div>
        <div class="stat-info">
            <span class="stat-value"><?= $stats['alertes'] ?></span>
            <span class="stat-label">Alertes stock</span>
        </div>
    </div>
    <div class="stat-card teal wide">
        <div class="stat-icon teal">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>
        </div>
        <div class="stat-info">
            <span class="stat-value"><?= number_format($stats['valeur_stock'], 2, ',', ' ') ?> DT</span>
            <span class="stat-label">Valeur totale du stock</span>
        </div>
    </div>
</div>

<div class="dashboard-grid">
    <!-- Graphique -->
    <div class="card chart-card">
        <div class="card-header">
            <h3>📊 Mouvements du stock (<?= date('Y') ?>)</h3>
            <span class="badge badge-info"><?= date('Y') ?></span>
        </div>
        <canvas id="chartMouvements" height="250"></canvas>
    </div>

    <!-- Alertes -->
    <div class="card">
        <div class="card-header">
            <h3>⚠️ Alertes Stock</h3>
            <?php if (isAdmin()): ?>
                <a href="admin/produits.php" class="btn btn-sm btn-outline">Gérer</a>
            <?php endif; ?>
        </div>
        <?php if (empty($alertes)): ?>
            <div style="padding:20px;text-align:center">
                <div style="font-size:36px;margin-bottom:8px">✅</div>
                <p class="text-muted">Tous les stocks sont suffisants</p>
            </div>
        <?php else: ?>
            <div class="alert-list">
                <?php foreach ($alertes as $a): ?>
                    <div class="alert-item">
                        <span class="alert-name"><?= htmlspecialchars($a['nom']) ?></span>
                        <span class="badge <?= $a['quantite'] == 0 ? 'badge-danger' : 'badge-warning' ?>">
                            <?= $a['quantite'] == 0 ? '⚠ Rupture' : $a['quantite'].' restants' ?>
                        </span>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <!-- Derniers mouvements -->
    <div class="card full-width">
        <div class="card-header">
            <h3>🔄 Derniers mouvements</h3>
            <?php if (isAdmin()): ?>
                <a href="admin/mouvements.php" class="btn btn-sm btn-outline">Voir tout</a>
            <?php endif; ?>
        </div>
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Produit</th><th>Type</th><th>Quantité</th><th>Date</th><th>Note</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($derniers_mvt)): ?>
                        <tr><td colspan="5"><div class="empty-state"><div class="empty-icon">📋</div><p>Aucun mouvement enregistré.</p></div></td></tr>
                    <?php endif; ?>
                    <?php foreach ($derniers_mvt as $mvt): ?>
                        <tr>
                            <td><strong><?= htmlspecialchars($mvt['produit_nom'] ?? '-') ?></strong></td>
                            <td>
                                <span class="badge <?= $mvt['type_mouvement'] === 'ENTREE' ? 'badge-success' : 'badge-danger' ?>">
                                    <?= $mvt['type_mouvement'] === 'ENTREE' ? '📥 ENTRÉE' : '📤 SORTIE' ?>
                                </span>
                            </td>
                            <td><strong><?= $mvt['quantite'] ?></strong> unité(s)</td>
                            <td><?= date('d/m/Y H:i', strtotime($mvt['date_mouvement'])) ?></td>
                            <td class="text-muted"><?= htmlspecialchars($mvt['note'] ?? '-') ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
const mvtData = <?= json_encode($mvt_mois) ?>;
const labels = ['Jan','Fév','Mar','Avr','Mai','Jui','Jul','Aoû','Sep','Oct','Nov','Déc'];
const entrees = new Array(12).fill(0);
const sorties = new Array(12).fill(0);
mvtData.forEach(row => {
    const idx = parseInt(row.mois) - 1;
    if (row.type_mouvement === 'ENTREE') entrees[idx] = parseInt(row.total);
    else sorties[idx] = parseInt(row.total);
});
new Chart(document.getElementById('chartMouvements'), {
    type: 'bar',
    data: {
        labels,
        datasets: [
            { label: 'Entrées', data: entrees, backgroundColor: '#10b981', borderRadius: 6, borderSkipped: false },
            { label: 'Sorties', data: sorties, backgroundColor: '#ef4444', borderRadius: 6, borderSkipped: false }
        ]
    },
    options: {
        responsive: true,
        plugins: { legend: { position: 'top' } },
        scales: { y: { beginAtZero: true, grid: { color: '#f1f5f9' } }, x: { grid: { display: false } } }
    }
});
</script>
<?php include __DIR__ . '/includes/footer.php'; ?>