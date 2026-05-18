<?php
require_once '../config/db.php';
require_once '../config/auth.php';
requireAdmin();
$db = getDB();

$stats = [
    'produits'      => $db->query("SELECT COUNT(*) FROM produit")->fetchColumn(),
    'fournisseurs'  => $db->query("SELECT COUNT(*) FROM fournisseur")->fetchColumn(),
    'utilisateurs'  => $db->query("SELECT COUNT(*) FROM utilisateur")->fetchColumn(),
    'mouvements'    => $db->query("SELECT COUNT(*) FROM mouvement")->fetchColumn(),
    'valeur_stock'  => $db->query("SELECT COALESCE(SUM(prix*quantite),0) FROM produit")->fetchColumn(),
    'entrees_total' => $db->query("SELECT COALESCE(SUM(quantite),0) FROM mouvement WHERE type_mouvement='ENTREE'")->fetchColumn(),
    'sorties_total' => $db->query("SELECT COALESCE(SUM(quantite),0) FROM mouvement WHERE type_mouvement='SORTIE'")->fetchColumn(),
    'alertes'       => $db->query("SELECT COUNT(*) FROM produit WHERE quantite <= seuil_alerte")->fetchColumn(),
];

$top_valeur    = $db->query("SELECT nom, prix, quantite, (prix*quantite) as valeur FROM produit ORDER BY valeur DESC LIMIT 5")->fetchAll();
$par_categorie = $db->query("SELECT categorie, COUNT(*) as nb_produits, SUM(quantite) as total_qte, SUM(prix*quantite) as valeur FROM produit WHERE categorie IS NOT NULL GROUP BY categorie ORDER BY valeur DESC")->fetchAll();
$mvt_par_mois  = $db->query("SELECT DATE_FORMAT(date_mouvement,'%Y-%m') as mois, type_mouvement, SUM(quantite) as total FROM mouvement WHERE date_mouvement >= DATE_SUB(NOW(), INTERVAL 6 MONTH) GROUP BY mois, type_mouvement ORDER BY mois")->fetchAll();
$ruptures      = $db->query("SELECT nom, quantite, seuil_alerte FROM produit WHERE quantite <= seuil_alerte ORDER BY quantite ASC")->fetchAll();

include '../includes/header.php';
?>

<div class="page-header">
    <div>
        <h1>Statistiques</h1>
        <p class="page-subtitle">Vue d'ensemble complète du système</p>
    </div>
    <span class="badge badge-info">Mis à jour : <?= date('d/m/Y H:i') ?></span>
</div>

<!-- Stats cards -->
<div class="stats-grid">
    <div class="stat-card blue"><div class="stat-icon blue">📦</div><div class="stat-info"><span class="stat-value"><?= $stats['produits'] ?></span><span class="stat-label">Produits</span></div></div>
    <div class="stat-card green"><div class="stat-icon green">🏢</div><div class="stat-info"><span class="stat-value"><?= $stats['fournisseurs'] ?></span><span class="stat-label">Fournisseurs</span></div></div>
    <div class="stat-card purple"><div class="stat-icon purple">👥</div><div class="stat-info"><span class="stat-value"><?= $stats['utilisateurs'] ?></span><span class="stat-label">Utilisateurs</span></div></div>
    <div class="stat-card orange"><div class="stat-icon orange">⚠️</div><div class="stat-info"><span class="stat-value"><?= $stats['alertes'] ?></span><span class="stat-label">Alertes stock</span></div></div>
    <div class="stat-card green"><div class="stat-icon green">📥</div><div class="stat-info"><span class="stat-value"><?= $stats['entrees_total'] ?></span><span class="stat-label">Total entrées</span></div></div>
    <div class="stat-card red"><div class="stat-icon red">📤</div><div class="stat-info"><span class="stat-value"><?= $stats['sorties_total'] ?></span><span class="stat-label">Total sorties</span></div></div>
    <div class="stat-card teal wide"><div class="stat-icon teal">💰</div><div class="stat-info"><span class="stat-value"><?= number_format($stats['valeur_stock'],2,',',' ') ?> DT</span><span class="stat-label">Valeur totale du stock</span></div></div>
</div>

<div class="dashboard-grid">
    <!-- Graphique mouvements -->
    <div class="card chart-card">
        <div class="card-header">
            <h3>📈 Mouvements — 6 derniers mois</h3>
        </div>
        <canvas id="chartMvt" height="250"></canvas>
    </div>

    <!-- Graphique catégories -->
    <div class="card chart-card">
        <div class="card-header">
            <h3>🍩 Stock par catégorie</h3>
        </div>
        <canvas id="chartCat" height="250"></canvas>
    </div>

    <!-- Top 5 produits -->
    <div class="card">
        <div class="card-header"><h3>🏆 Top 5 produits par valeur</h3></div>
        <div class="table-responsive">
            <table class="table">
                <thead><tr><th>Rang</th><th>Produit</th><th>Qté</th><th>Valeur</th></tr></thead>
                <tbody>
                    <?php foreach ($top_valeur as $i => $p): ?>
                        <tr>
                            <td><span class="badge badge-<?= $i===0?'warning':($i===1?'info':'purple') ?>"><?= ['🥇','🥈','🥉','4e','5e'][$i] ?></span></td>
                            <td><strong><?= htmlspecialchars($p['nom']) ?></strong></td>
                            <td><?= $p['quantite'] ?></td>
                            <td><strong><?= number_format($p['valeur'],2,',',' ') ?> DT</strong></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Alertes & ruptures -->
    <div class="card">
        <div class="card-header"><h3>⚠️ Alertes & Ruptures</h3></div>
        <?php if (empty($ruptures)): ?>
            <div style="padding:20px;text-align:center"><div style="font-size:36px">✅</div><p class="text-muted" style="margin-top:8px">Tous les stocks sont suffisants</p></div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table">
                    <thead><tr><th>Produit</th><th>Quantité</th><th>Seuil</th><th>État</th></tr></thead>
                    <tbody>
                        <?php foreach ($ruptures as $r): ?>
                            <tr>
                                <td><?= htmlspecialchars($r['nom']) ?></td>
                                <td><strong><?= $r['quantite'] ?></strong></td>
                                <td><?= $r['seuil_alerte'] ?></td>
                                <td><span class="badge <?= $r['quantite']==0?'badge-danger':'badge-warning' ?>"><?= $r['quantite']==0?'🔴 Rupture':'🟡 Alerte' ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

    <!-- Détail catégories -->
    <div class="card full-width">
        <div class="card-header"><h3>📋 Détail par catégorie</h3></div>
        <div class="table-responsive">
            <table class="table">
                <thead><tr><th>Catégorie</th><th>Nb produits</th><th>Quantité totale</th><th>Valeur totale</th><th>Part du stock</th></tr></thead>
                <tbody>
                    <?php
                    $valeur_totale = array_sum(array_column($par_categorie, 'valeur'));
                    foreach ($par_categorie as $c):
                        $pct = $valeur_totale > 0 ? round($c['valeur'] / $valeur_totale * 100) : 0;
                    ?>
                        <tr>
                            <td><strong><?= htmlspecialchars($c['categorie'] ?? 'Sans catégorie') ?></strong></td>
                            <td><?= $c['nb_produits'] ?></td>
                            <td><?= $c['total_qte'] ?> unité(s)</td>
                            <td><strong><?= number_format($c['valeur'],2,',',' ') ?> DT</strong></td>
                            <td>
                                <div style="display:flex;align-items:center;gap:8px">
                                    <div style="flex:1;height:6px;background:var(--gray-100);border-radius:10px;overflow:hidden">
                                        <div style="width:<?= $pct ?>%;height:100%;background:var(--primary);border-radius:10px"></div>
                                    </div>
                                    <span class="text-muted text-sm"><?= $pct ?>%</span>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
const mvtData = <?= json_encode($mvt_par_mois) ?>;
const moisLabels = [...new Set(mvtData.map(r => r.mois))].sort();
const entrees = moisLabels.map(m => { const r = mvtData.find(d => d.mois===m && d.type_mouvement==='ENTREE'); return r ? parseInt(r.total) : 0; });
const sorties = moisLabels.map(m => { const r = mvtData.find(d => d.mois===m && d.type_mouvement==='SORTIE'); return r ? parseInt(r.total) : 0; });

new Chart(document.getElementById('chartMvt'), {
    type: 'line',
    data: {
        labels: moisLabels,
        datasets: [
            { label: 'Entrées', data: entrees, borderColor: '#10b981', backgroundColor: 'rgba(16,185,129,0.08)', fill: true, tension: 0.4, pointBackgroundColor: '#10b981', pointRadius: 5 },
            { label: 'Sorties', data: sorties, borderColor: '#ef4444', backgroundColor: 'rgba(239,68,68,0.08)', fill: true, tension: 0.4, pointBackgroundColor: '#ef4444', pointRadius: 5 }
        ]
    },
    options: { responsive: true, plugins: { legend: { position: 'top' } }, scales: { y: { beginAtZero: true, grid: { color: '#f1f5f9' } }, x: { grid: { display: false } } } }
});

const catData = <?= json_encode($par_categorie) ?>;
new Chart(document.getElementById('chartCat'), {
    type: 'doughnut',
    data: {
        labels: catData.map(c => c.categorie || 'Autre'),
        datasets: [{ data: catData.map(c => parseFloat(c.valeur)), backgroundColor: ['#4f46e5','#10b981','#f59e0b','#ef4444','#8b5cf6','#0ea5e9','#14b8a6'], borderWidth: 2, borderColor: '#fff' }]
    },
    options: { responsive: true, plugins: { legend: { position: 'right' } }, cutout: '65%' }
});
</script>
<?php include '../includes/footer.php'; ?>