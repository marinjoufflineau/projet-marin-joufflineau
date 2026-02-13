<?php
declare(strict_types=1);

require_once __DIR__ . '/../../src/Services/Auth.php';
require_once __DIR__ . '/../../src/Config/mongo.php';

Auth::requireAdmin();
$db = mongo_db();

$pipeline = [
  ['$lookup' => [
    'from' => 'utilisateurs',
    'localField' => 'utilisateur_id',
    'foreignField' => '_id',
    'as' => 'utilisateur'
  ]],
  ['$unwind' => ['path' => '$utilisateur', 'preserveNullAndEmptyArrays' => true]],
  ['$lookup' => [
    'from' => 'bons_plans',
    'localField' => 'bon_plan_id',
    'foreignField' => '_id',
    'as' => 'bon_plan'
  ]],
  ['$unwind' => ['path' => '$bon_plan', 'preserveNullAndEmptyArrays' => true]],
  ['$sort' => ['date' => -1]],
];

$votes = iterator_to_array($db->selectCollection('votes')->aggregate($pipeline), false);
$user = Auth::user();
?>
<!doctype html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Admin — Votes</title>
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
    <h1>Votes</h1>
    <p class="muted">Liste complète de la collection votes (avec utilisateur + bon plan).</p>
  </div>

  <div class="panel">
    <table>
      <thead>
        <tr>
          <th>Bon plan</th>
          <th>Utilisateur</th>
          <th>Vote</th>
          <th>Date</th>
          <th>ID</th>
        </tr>
      </thead>
      <tbody>
      <?php if (count($votes) === 0): ?>
        <tr><td colspan="5" class="muted">Aucun vote.</td></tr>
      <?php else: foreach ($votes as $v): ?>
        <tr>
          <td>
            <?php $bpId = (string)($v['bon_plan']['_id'] ?? ''); ?>
            <?php if ($bpId !== ''): ?>
              <a href="/bonplan.php?id=<?= htmlspecialchars($bpId) ?>">
                <?= htmlspecialchars((string)($v['bon_plan']['titre'] ?? '')) ?>
              </a>
            <?php else: ?>
              <span class="muted">Bon plan supprimé</span>
            <?php endif; ?>
          </td>
          <td><?= htmlspecialchars((string)($v['utilisateur']['pseudo'] ?? 'Anonyme')) ?></td>
          <td><?= ((int)($v['valeur'] ?? 0) === 1) ? '+1' : '-1' ?></td>
          <td class="muted">
            <?php
              $d = $v['date'] ?? null;
              if ($d instanceof MongoDB\BSON\UTCDateTime) echo htmlspecialchars($d->toDateTime()->format('Y-m-d H:i'));
            ?>
          </td>
          <td><code><?= htmlspecialchars((string)$v['_id']) ?></code></td>
        </tr>
      <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>

</div>
</body>
</html>
