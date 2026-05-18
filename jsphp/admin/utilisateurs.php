<?php
require_once '../config/db.php';
require_once '../config/auth.php';
requireAdmin();
$db = getDB(); $message = ''; $error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'modifier_role') {
        $id = intval($_POST['id']);
        $role = in_array($_POST['role'], ['admin','client']) ? $_POST['role'] : 'client';
        $db->prepare("UPDATE utilisateur SET role=? WHERE id=?")->execute([$role,$id]);
        $message = '✅ Rôle mis à jour.';
    }
    if ($action === 'ajouter') {
        $nom = trim($_POST['nom'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $role = $_POST['role'] ?? 'client';
        if (empty($email) || empty($password)) { $error = 'Email et mot de passe requis.'; }
        else {
            $check = $db->prepare("SELECT id FROM utilisateur WHERE email=?"); $check->execute([$email]);
            if ($check->fetch()) { $error = 'Email déjà utilisé.'; }
            else {
                $db->prepare("INSERT INTO utilisateur (nom,email,password,role) VALUES (?,?,?,?)")->execute([$nom,$email,md5($password),$role]);
                $message = '✅ Utilisateur créé.';
            }
        }
    }
    if ($action === 'supprimer') {
        $id = intval($_POST['id']);
        $current = getCurrentUser();
        if ($id == $current['id']) { $error = 'Vous ne pouvez pas supprimer votre propre compte.'; }
        else { $db->prepare("DELETE FROM utilisateur WHERE id=?")->execute([$id]); $message = '🗑️ Utilisateur supprimé.'; }
    }
}

$utilisateurs = $db->query("SELECT * FROM utilisateur ORDER BY role DESC, id DESC")->fetchAll();
$nb_admins = count(array_filter($utilisateurs, fn($u) => $u['role'] === 'admin'));
$nb_clients = count($utilisateurs) - $nb_admins;

include '../includes/header.php';
?>
<div class="page-header">
    <div>
        <h1>Gestion des Utilisateurs</h1>
        <p class="page-subtitle"><?= count($utilisateurs) ?> utilisateur(s) · <?= $nb_admins ?> admin(s) · <?= $nb_clients ?> client(s)</p>
    </div>
    <button class="btn btn-primary" onclick="toggleForm('form-add')">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
        Nouvel utilisateur
    </button>
</div>

<?php if ($message): ?><div class="alert alert-success"><?= htmlspecialchars($message) ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert-danger"><?= htmlspecialchars($error) ?></div><?php endif; ?>

<!-- Formulaire ajout -->
<div id="form-add" class="card hidden" style="border-top:3px solid var(--primary)">
    <div class="card-header">
        <h3>➕ Créer un utilisateur</h3>
        <button onclick="toggleForm('form-add')" class="btn-close">✕</button>
    </div>
    <form method="POST" style="padding:20px">
        <input type="hidden" name="action" value="ajouter">
        <div class="form-grid">
            <div class="form-group">
                <label class="form-label">Nom complet</label>
                <input type="text" name="nom" placeholder="Nom de l'utilisateur">
            </div>
            <div class="form-group">
                <label class="form-label">Email *</label>
                <input type="email" name="email" required placeholder="email@exemple.com">
            </div>
            <div class="form-group">
                <label class="form-label">Mot de passe *</label>
                <input type="password" name="password" required placeholder="Min. 6 caractères">
            </div>
            <div class="form-group">
                <label class="form-label">Rôle</label>
                <select name="role">
                    <option value="client">👤 Client</option>
                    <option value="admin">👑 Administrateur</option>
                </select>
            </div>
        </div>
        <div class="form-actions">
            <button type="submit" class="btn btn-primary">➕ Créer l'utilisateur</button>
            <button type="button" onclick="toggleForm('form-add')" class="btn btn-outline">Annuler</button>
        </div>
    </form>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table">
            <thead><tr><th>#</th><th>Nom</th><th>Email</th><th>Rôle</th><th>Actions</th></tr></thead>
            <tbody>
                <?php foreach ($utilisateurs as $u): ?>
                    <tr>
                        <td class="text-muted">#<?= $u['id'] ?></td>
                        <td>
                            <div style="display:flex;align-items:center;gap:10px">
                                <div style="width:34px;height:34px;border-radius:10px;background:linear-gradient(135deg,var(--primary),var(--secondary));color:white;display:flex;align-items:center;justify-content:center;font-size:13px;font-weight:700;flex-shrink:0">
                                    <?= strtoupper(substr($u['nom'] ?? $u['email'], 0, 2)) ?>
                                </div>
                                <strong><?= htmlspecialchars($u['nom'] ?? '-') ?></strong>
                            </div>
                        </td>
                        <td><?= htmlspecialchars($u['email']) ?></td>
                        <td>
                            <form method="POST" style="display:inline-flex;align-items:center;gap:8px">
                                <input type="hidden" name="action" value="modifier_role">
                                <input type="hidden" name="id" value="<?= $u['id'] ?>">
                                <select name="role" onchange="this.form.submit()" class="select-inline" style="border-radius:20px">
                                    <option value="client" <?= $u['role']==='client'?'selected':'' ?>>👤 Client</option>
                                    <option value="admin" <?= $u['role']==='admin'?'selected':'' ?>>👑 Admin</option>
                                </select>
                            </form>
                        </td>
                        <td>
                            <form method="POST" style="display:inline" onsubmit="return confirm('Supprimer cet utilisateur ?')">
                                <input type="hidden" name="action" value="supprimer">
                                <input type="hidden" name="id" value="<?= $u['id'] ?>">
                                <button type="submit" class="btn btn-sm btn-danger">🗑️</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php include '../includes/footer.php'; ?>