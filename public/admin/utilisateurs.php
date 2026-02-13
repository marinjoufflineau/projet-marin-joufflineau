<?php
declare(strict_types=1);

require_once __DIR__ . '/../../src/Services/Auth.php';
require_once __DIR__ . '/../../src/Config/mongo.php';

Auth::requireAdmin();
$db = mongo_db();

$users = iterator_to_array(
  $db->selectCollection('utilisateurs')->find([], ['sort' => ['date_creation' => -1]]),
  false
);

$user = Auth::user();
?>
<!doctype html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Admin — Utilisateurs</title>
  <link rel="stylesheet" href="/admin/admin.css">
</head>
<body>
<div class="container">

  <div class="top">
    <div class="nav">
      <a href="/admin/index.php">← Admin</a><span class="sep">•</span>
      <a href="/">Accueil</a>
    </div>
    <div class="pill">Connecté : <b><?= htmlspecialchars((string)($user['pseudo'] ?? '')) ?></b></div>
  </div>

  <div class="panel">
    <h1>Utilisateurs</h1>
    <p class="muted">Liste complète de la collection utilisateurs.</p>
  </div>

  <div class="panel">
    <table>
      <thead>
        <tr>
          <th>Pseudo</th>
          <th>Email</th>
          <th>Rôle</th>
          <th>Créé</th>
          <th>ID</th>
        </tr>
      </thead>
      <tbody>
      <?php if (count($users) === 0): ?>
        <tr><td colspan="5" class="muted">Aucun utilisateur.</td></tr>
      <?php else: foreach ($users as $u): ?>
        <tr>
          <td><b><?= htmlspecialchars((string)($u['pseudo'] ?? '')) ?></b></td>
          <td><?= htmlspecialchars((string)($u['email'] ?? '')) ?></td>
          <td><?= htmlspecialchars((string)($u['role'] ?? '')) ?></td>
          <td class="muted">
            <?php
              $dc = $u['date_creation'] ?? null;
              if ($dc instanceof MongoDB\BSON\UTCDateTime) echo htmlspecialchars($dc->toDateTime()->format('Y-m-d H:i'));
            ?>
          </td>
          <td><code><?= htmlspecialchars((string)$u['_id']) ?></code></td>
        </tr>
      <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>

</div>
</body>
</html>
