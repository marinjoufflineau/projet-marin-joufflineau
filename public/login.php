<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/Services/Auth.php';

Auth::start();

$error = '';
$next = (string)($_GET['next'] ?? '/');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = (string)($_POST['email'] ?? '');
    $password = (string)($_POST['password'] ?? '');
    $next = (string)($_POST['next'] ?? '/');

    if (Auth::login($email, $password)) {
        header('Location: ' . ($next !== '' ? $next : '/'));
        exit;
    }
    $error = "Identifiants invalides";
}
?>
<!doctype html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Connexion</title>
  <style>
    *{box-sizing:border-box}
    body{font-family:system-ui;margin:0;background:#fafafa}
    .container{max-width:520px;margin:0 auto;padding:18px}
    .card{background:#fff;border:1px solid #eee;border-radius:14px;padding:14px;margin:12px 0}
    label{display:block;font-size:12px;color:#555;margin:10px 0 6px}
    input{width:100%;padding:10px;border:1px solid #ddd;border-radius:12px}
    button{margin-top:12px;padding:10px 12px;border-radius:12px;border:1px solid #ddd;background:#111;color:#fff}
    .muted{color:#666;font-size:13px}
    .error{color:#b00020;font-size:13px}
    a{color:#111}
    code{background:#f2f2f2;padding:2px 6px;border-radius:8px}
  </style>
</head>
<body>
  <div class="container">
    <p><a href="/">← Retour</a></p>

    <div class="card">
      <h1 style="margin:0 0 6px">Connexion</h1>
      <p class="muted" style="margin:0">Connecte-toi pour accéder à l’admin (et bientôt voter/commenter).</p>

      <?php if ($error !== ''): ?>
        <p class="error"><?= htmlspecialchars($error) ?></p>
      <?php endif; ?>

      <form method="post" action="/login.php">
        <input type="hidden" name="next" value="<?= htmlspecialchars($next) ?>">

        <label>Email</label>
        <input name="email" type="email" required placeholder="admin@local.test">

        <label>Mot de passe</label>
        <input name="password" type="password" required placeholder="admin">

        <button type="submit">Se connecter</button>
      </form>

      <p class="muted" style="margin-top:12px">
        Comptes seed : <code>admin/admin</code>, <code>marin/marin</code>, <code>antoine/antoine</code>
      </p>
    </div>
  </div>
</body>
</html>
