<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/config/auth.php';
startSession();
if (isLoggedIn()) { header('Location: /jsphp/index.php'); exit; }
$error = ''; $success = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nom = trim($_POST['nom'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['confirm'] ?? '';
    if (empty($nom) || empty($email) || empty($password)) { $error = 'Tous les champs sont obligatoires.'; }
    elseif ($password !== $confirm) { $error = 'Les mots de passe ne correspondent pas.'; }
    elseif (strlen($password) < 6) { $error = 'Minimum 6 caractères.'; }
    else {
        $db = getDB();
        $check = $db->prepare("SELECT id FROM utilisateur WHERE email = ?");
        $check->execute([$email]);
        if ($check->fetch()) { $error = 'Cet email est déjà utilisé.'; }
        else {
            $db->prepare("INSERT INTO utilisateur (nom, email, password, role) VALUES (?, ?, ?, 'client')")->execute([$nom, $email, md5($password)]);
            $success = 'Compte créé avec succès !';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>StockPro - Inscription</title>
    <link rel="stylesheet" href="/jsphp/assets/css/style.css">
</head>
<body class="auth-page">
<div class="auth-container">
    <div class="auth-card">
        <div class="auth-logo">
            <div class="logo-icon" style="width:44px;height:44px;background:var(--primary);border-radius:12px;display:flex;align-items:center;justify-content:center;box-shadow:0 4px 14px rgba(79,70,229,0.4)">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="white" stroke-width="2.5"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/></svg>
            </div>
            <h1>StockPro</h1>
        </div>
        <h2>Créer un compte</h2>
        <p class="auth-subtitle">Rejoignez StockPro et gérez votre stock</p>
        <?php if ($error): ?><div class="alert alert-danger"><?= htmlspecialchars($error) ?></div><?php endif; ?>
        <?php if ($success): ?><div class="alert alert-success"><?= $success ?> <a href="/jsphp/login.php">Se connecter</a></div><?php endif; ?>
        <form method="POST">
            <div class="form-group">
                <label class="form-label">Nom complet</label>
                <input type="text" name="nom" required placeholder="Votre nom" value="<?= htmlspecialchars($_POST['nom'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label class="form-label">Email</label>
                <input type="email" name="email" required placeholder="votre@email.com" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label class="form-label">Mot de passe</label>
                <input type="password" name="password" required placeholder="Min. 6 caractères">
            </div>
            <div class="form-group">
                <label class="form-label">Confirmer</label>
                <input type="password" name="confirm" required placeholder="Répétez le mot de passe">
            </div>
            <button type="submit" class="btn btn-primary btn-full btn-lg" style="margin-top:8px">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="8.5" cy="7" r="4"/><line x1="20" y1="8" x2="20" y2="14"/><line x1="23" y1="11" x2="17" y2="11"/></svg>
                Créer mon compte
            </button>
        </form>
        <p class="auth-link">Déjà un compte ? <a href="/jsphp/login.php">Se connecter</a></p>
    </div>
</div>
</body>
</html>