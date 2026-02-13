<?php
// public/admin/categories.php
declare(strict_types=1);

require_once __DIR__ . '/../../src/Services/Auth.php';
require_once __DIR__ . '/../../src/Config/mongo.php';

use MongoDB\BSON\ObjectId;

Auth::requireAdmin();
$user = Auth::user();
$db = mongo_db();

$col = $db->selectCollection('categories');

$flash = '';
$error = '';

function is_oid(string $id): bool { return (bool)preg_match('/^[a-f0-9]{24}$/i', $id); }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string)($_POST['action'] ?? '');

    try {
        if ($action === 'create') {
            $nom = trim((string)($_POST['nom'] ?? ''));
            $icone = trim((string)($_POST['icone'] ?? ''));

            if ($nom === '') {
                $error = "Nom requis.";
            } else {
                $col->insertOne([
                    'nom' => $nom,
                    'icone' => $icone,
                ]);
                $flash = "Catégorie créée.";
            }
        }

        if ($action === 'update') {
            $id = (string)($_POST['id'] ?? '');
            $nom = trim((string)($_POST['nom'] ?? ''));
            $icone = trim((string)($_POST['icone'] ?? ''));

            if (!is_oid($id)) {
                $error = "ID invalide.";
            } elseif ($nom === '') {
                $error = "Nom requis.";
            } else {
                $col->updateOne(
                    ['_id' => new ObjectId($id)],
                    ['$set' => ['nom' => $nom, 'icone' => $icone]]
                );
                $flash = "Catégorie modifiée.";
            }
        }

        if ($action === 'delete') {
            $id = (string)($_POST['id'] ?? '');
            if (!is_oid($id)) {
                $error = "ID invalide.";
            } else {
                $col->deleteOne(['_id' => new ObjectId($id)]);
                $flash = "Catégorie supprimée.";
            }
        }
    } catch (Throwable $e) {
        $error = "Erreur : " . $e->getMessage();
    }
}

$categories = iterator_to_array($col->find([], ['sort' => ['nom' => 1]]), false);
?>
<!doctype html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Admin — Catégories</title>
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
    <h1>Catégories</h1>
    <p class="muted">CRUD de la collection categories.</p>
    <?php if ($flash !== ''): ?><p class="muted"><?= htmlspecialchars($flash) ?></p><?php endif; ?>
    <?php if ($error !== ''): ?><p class="error"><?= htmlspecialchars($error) ?></p><?php endif; ?>
  </div>

  <div class="panel">
    <h2>Créer une catégorie</h2>
    <form method="post">
      <input type="hidden" name="action" value="create">
      <label>Nom</label>
      <input name="nom" placeholder="Ex: Restauration" required>
      <label>Icône (optionnel)</label>
      <input name="icone" placeholder="Ex: 🍕">
      <button class="btn primary" type="submit">Créer</button>
    </form>
  </div>

  <div class="panel">
    <h2>Liste des catégories</h2>
    <table>
      <thead>
        <tr>
          <th>Nom</th>
          <th>Icône</th>
          <th>ID</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
      <?php if (count($categories) === 0): ?>
        <tr><td colspan="4" class="muted">Aucune catégorie.</td></tr>
      <?php else: foreach ($categories as $c): ?>
        <tr>
          <td>
            <form method="post">
              <input type="hidden" name="action" value="update">
              <input type="hidden" name="id" value="<?= htmlspecialchars((string)$c['_id']) ?>">
              <input name="nom" value="<?= htmlspecialchars((string)($c['nom'] ?? '')) ?>">
          </td>
          <td>
              <input name="icone" value="<?= htmlspecialchars((string)($c['icone'] ?? '')) ?>">
          </td>
          <td><code><?= htmlspecialchars((string)$c['_id']) ?></code></td>
          <td style="white-space:nowrap">
              <button class="btn small primary" type="submit">Enregistrer</button>
            </form>

            <form method="post" style="display:inline-block;margin-left:6px">
              <input type="hidden" name="action" value="delete">
              <input type="hidden" name="id" value="<?= htmlspecialchars((string)$c['_id']) ?>">
              <button class="btn small danger" type="submit" onclick="return confirm('Supprimer cette catégorie ?')">Supprimer</button>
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
