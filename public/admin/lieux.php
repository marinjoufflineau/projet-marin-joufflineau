<?php
// public/admin/lieux.php
declare(strict_types=1);

require_once __DIR__ . '/../../src/Services/Auth.php';
require_once __DIR__ . '/../../src/Config/mongo.php';

use MongoDB\BSON\ObjectId;

Auth::requireAdmin();
$user = Auth::user();
$db = mongo_db();

$col = $db->selectCollection('lieux');

$flash = '';
$error = '';

function is_oid(string $id): bool { return (bool)preg_match('/^[a-f0-9]{24}$/i', $id); }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string)($_POST['action'] ?? '');

    try {
        if ($action === 'create') {
            $ville = trim((string)($_POST['ville'] ?? ''));
            $lat = trim((string)($_POST['latitude'] ?? ''));
            $lng = trim((string)($_POST['longitude'] ?? ''));

            if ($ville === '') {
                $error = "Ville requise.";
            } else {
                $doc = ['ville' => $ville];

                if ($lat !== '' && $lng !== '' && is_numeric($lat) && is_numeric($lng)) {
                    $doc['latitude'] = (float)$lat;
                    $doc['longitude'] = (float)$lng;
                }

                $col->insertOne($doc);
                $flash = "Lieu créé.";
            }
        }

        if ($action === 'update') {
            $id = (string)($_POST['id'] ?? '');
            $ville = trim((string)($_POST['ville'] ?? ''));
            $lat = trim((string)($_POST['latitude'] ?? ''));
            $lng = trim((string)($_POST['longitude'] ?? ''));

            if (!is_oid($id)) {
                $error = "ID invalide.";
            } elseif ($ville === '') {
                $error = "Ville requise.";
            } else {
                $set = ['ville' => $ville];

                if ($lat !== '' && $lng !== '' && is_numeric($lat) && is_numeric($lng)) {
                    $set['latitude'] = (float)$lat;
                    $set['longitude'] = (float)$lng;
                } else {
                    // si vide, on retire les coords
                    $col->updateOne(['_id' => new ObjectId($id)], ['$unset' => ['latitude' => '', 'longitude' => '']]);
                }

                $col->updateOne(['_id' => new ObjectId($id)], ['$set' => $set]);
                $flash = "Lieu modifié.";
            }
        }

        if ($action === 'delete') {
            $id = (string)($_POST['id'] ?? '');
            if (!is_oid($id)) {
                $error = "ID invalide.";
            } else {
                $col->deleteOne(['_id' => new ObjectId($id)]);
                $flash = "Lieu supprimé.";
            }
        }
    } catch (Throwable $e) {
        $error = "Erreur : " . $e->getMessage();
    }
}

$lieux = iterator_to_array($col->find([], ['sort' => ['ville' => 1]]), false);
?>
<!doctype html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Admin — Lieux</title>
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
    <h1>Lieux</h1>
    <p class="muted">CRUD de la collection lieux.</p>
    <?php if ($flash !== ''): ?><p class="muted"><?= htmlspecialchars($flash) ?></p><?php endif; ?>
    <?php if ($error !== ''): ?><p class="error"><?= htmlspecialchars($error) ?></p><?php endif; ?>
  </div>

  <div class="panel">
    <h2>Créer un lieu</h2>
    <form method="post">
      <input type="hidden" name="action" value="create">
      <label>Ville</label>
      <input name="ville" placeholder="Ex: Angers" required>
      <div class="row">
        <div>
          <label>Latitude (optionnel)</label>
          <input name="latitude" placeholder="Ex: 47.4784">
        </div>
        <div>
          <label>Longitude (optionnel)</label>
          <input name="longitude" placeholder="Ex: -0.5632">
        </div>
      </div>
      <button class="btn primary" type="submit">Créer</button>
    </form>
  </div>

  <div class="panel">
    <h2>Liste des lieux</h2>
    <table>
      <thead>
        <tr>
          <th>Ville</th>
          <th>Latitude</th>
          <th>Longitude</th>
          <th>ID</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
      <?php if (count($lieux) === 0): ?>
        <tr><td colspan="5" class="muted">Aucun lieu.</td></tr>
      <?php else: foreach ($lieux as $l): ?>
        <tr>
          <td>
            <form method="post">
              <input type="hidden" name="action" value="update">
              <input type="hidden" name="id" value="<?= htmlspecialchars((string)$l['_id']) ?>">
              <input name="ville" value="<?= htmlspecialchars((string)($l['ville'] ?? '')) ?>">
          </td>
          <td><input name="latitude" value="<?= htmlspecialchars((string)($l['latitude'] ?? '')) ?>"></td>
          <td><input name="longitude" value="<?= htmlspecialchars((string)($l['longitude'] ?? '')) ?>"></td>
          <td><code><?= htmlspecialchars((string)$l['_id']) ?></code></td>
          <td style="white-space:nowrap">
              <button class="btn small primary" type="submit">Enregistrer</button>
            </form>

            <form method="post" style="display:inline-block;margin-left:6px">
              <input type="hidden" name="action" value="delete">
              <input type="hidden" name="id" value="<?= htmlspecialchars((string)$l['_id']) ?>">
              <button class="btn small danger" type="submit" onclick="return confirm('Supprimer ce lieu ?')">Supprimer</button>
            </form>
          </td>
        </tr>
      <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>

</div>
</body>
</html>
