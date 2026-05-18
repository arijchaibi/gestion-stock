<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/config/auth.php';
requireLogin();
$db = getDB();
$user = getCurrentUser();
$message = ''; $error = '';

$stmt = $db->prepare("SELECT * FROM utilisateur WHERE id = ?");
$stmt->execute([$user['id']]);
$profil = $stmt->fetch();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'update_profil') {
        $nom = trim($_POST['nom'] ?? '');
        $email = trim($_POST['email'] ?? '');
        if (empty($email)) { $error = 'Email requis.'; }
        else {
            $check = $db->prepare("SELECT id FROM utilisateur WHERE email=? AND id!=?");
            $check->execute([$email, $user['id']]);
            if ($check->fetch()) { $error = 'Email déjà utilisé.'; }
            else {
                $db->prepare("UPDATE utilisateur SET nom=?,email=? WHERE id=?")->execute([$nom,$email,$user['id']]);
                $_SESSION['user_nom'] = $nom;
                $_SESSION['user_email'] = $email;
                $message = 'Profil mis à jour avec succès.';
                $profil['nom'] = $nom; $profil['email'] = $email;
            }
        }
    }
    if ($action === 'update_password') {
        $ancien = $_POST['ancien_password'] ?? '';
        $nouveau = $_POST['nouveau_password'] ?? '';
        $confirm = $_POST['confirm_password'] ?? '';
        if (!checkPassword($ancien, $profil['password'])) { $error = 'Ancien mot de passe incorrect.'; }
        elseif (strlen($nouveau) < 6) { $error = 'Minimum 6 caractères.'; }
        elseif ($nouveau !== $confirm) { $error = 'Les mots de passe ne correspondent pas.'; }
        else {
            $db->prepare("UPDATE utilisateur SET password=? WHERE id=?")->execute([md5($nouveau), $user['id']]);
            $message = 'Mot de passe modifié avec succès.';
        }
    }
}

include __DIR__ . '/includes/header.php';
?>

<div class="page-header">
    <div>
        <h1>Mon Compte</h1>
        <p class="page-subtitle">Gérez vos informations personnelles</p>
    </div>
</div>

<?php if ($message): ?><div class="alert alert-success"><?= htmlspecialchars($message) ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert-danger"><?= htmlspecialchars($error) ?></div><?php endif; ?>

<!-- Avatar card -->
<div class="card" style="margin-bottom:20px">
    <div style="padding:24px;display:flex;align-items:center;gap:20px">
        <div style="width:72px;height:72px;border-radius:18px;background:linear-gradient(135deg,var(--primary),var(--secondary));color:white;display:flex;align-items:center;justify-content:center;font-size:26px;font-weight:800;flex-shrink:0;box-shadow:0 6px 20px rgba(79,70,229,0.3)">
            <?= strtoupper(substr($profil['nom'] ?? $profil['email'], 0, 2)) ?>
        </div>
        <div>
            <h2 style="font-size:18px;font-weight:800;color:var(--gray-900)"><?= htmlspecialchars($profil['nom'] ?? '-') ?></h2>
            <p style="color:var(--gray-500);font-size:13px;margin-top:2px"><?= htmlspecialchars($profil['email']) ?></p>
            <span class="badge <?= $profil['role']==='admin' ? 'badge-purple' : 'badge-info' ?>" style="margin-top:6px">
                <?= $profil['role']==='admin' ? '👑 Administrateur' : '👤 Client' ?>
            </span>
        </div>
    </div>
</div>

<div class="profile-grid">
    <!-- Infos -->
    <div class="card">
        <div class="card-header">
            <h3>✏️ Informations personnelles</h3>
        </div>
        <form method="POST" style="padding:20px">
            <input type="hidden" name="action" value="update_profil">
            <div class="form-group">
                <label class="form-label">Nom complet</label>
                <input type="text" name="nom" placeholder="Votre nom" value="<?= htmlspecialchars($profil['nom'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label class="form-label">Adresse Email *</label>
                <input type="email" name="email" required value="<?= htmlspecialchars($profil['email']) ?>">
            </div>
            <div class="form-group">
                <label class="form-label">Rôle</label>
                <input type="text" value="<?= $profil['role']==='admin' ? '👑 Administrateur' : '👤 Client' ?>" disabled class="input-disabled">
            </div>
            <div class="form-actions">
                <button type="submit" class="btn btn-primary">💾 Mettre à jour</button>
            </div>
        </form>
    </div>

    <!-- Mot de passe -->
    <div class="card">
        <div class="card-header">
            <h3>🔒 Changer le mot de passe</h3>
        </div>
        <form method="POST" style="padding:20px">
            <input type="hidden" name="action" value="update_password">
            <div class="form-group">
                <label class="form-label">Mot de passe actuel</label>
                <input type="password" name="ancien_password" required placeholder="••••••••">
            </div>
            <div class="form-group">
                <label class="form-label">Nouveau mot de passe</label>
                <input type="password" name="nouveau_password" required minlength="6" placeholder="Min. 6 caractères">
            </div>
            <div class="form-group">
                <label class="form-label">Confirmer le nouveau</label>
                <input type="password" name="confirm_password" required placeholder="Répétez le mot de passe">
            </div>
            <div class="form-actions">
                <button type="submit" class="btn btn-primary">🔐 Modifier</button>
            </div>
        </form>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>