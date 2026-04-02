<?php
// ============================================================
// index.php — Page de connexion
// ============================================================
require_once 'includes/config.php';

// Déjà connecté → redirection
if (!empty($_SESSION['user'])) {
    header('Location: app.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login    = trim($_POST['login']    ?? '');
    $password = trim($_POST['password'] ?? '');

    if ($login && $password) {
        $pdo  = getPDO();
        $stmt = $pdo->prepare('SELECT * FROM employes WHERE login = ? AND actif = 1 LIMIT 1');
        $stmt->execute([$login]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user'] = [
                'id'     => $user['id'],
                'prenom' => $user['prenom'],
                'nom'    => $user['nom'],
                'login'  => $user['login'],
                'role'   => $user['role'],
            ];
            header('Location: app.php');
            exit;
        } else {
            $error = 'Identifiant ou mot de passe incorrect.';
        }
    } else {
        $error = 'Veuillez remplir tous les champs.';
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>BoutiqueGest — Connexion</title>
<link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;600;700;800&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="login-body">

<div class="login-page">
  <div class="login-box">
    <div class="login-logo">
      <div class="login-logo-icon">🛒</div>
      <div class="login-logo-name">BoutiqueGest</div>
      <div class="login-logo-sub">Gestion Boutique Alimentation</div>
    </div>

    <?php if ($error): ?>
    <div class="login-error show"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="POST" action="index.php" class="login-form">
      <div class="form-group">
        <label for="login">Identifiant</label>
        <input class="form-control" type="text" id="login" name="login"
               placeholder="votre.identifiant" required autocomplete="username"
               value="<?= htmlspecialchars($_POST['login'] ?? '') ?>">
      </div>
      <div class="form-group">
        <label for="password">Mot de passe</label>
        <input class="form-control" type="password" id="password" name="password"
               placeholder="••••••••" required autocomplete="current-password">
      </div>
      <button type="submit" class="btn-login">Se connecter</button>
    </form>

    <div class="login-footer">
      <span>🔒 Connexion sécurisée — BoutiqueGest v<?= APP_VERSION ?></span>
    </div>
  </div>
</div>

</body>
</html>
