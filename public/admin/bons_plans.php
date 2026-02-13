<?php
// public/admin/bons_plans.php
declare(strict_types=1);

require_once __DIR__ . '/../../src/Services/Auth.php';
require_once __DIR__ . '/../../src/Config/mongo.php';

use MongoDB\BSON\ObjectId;
use MongoDB\BSON\UTCDateTime;

Auth::requireAdmin();
$user = Auth::user();
$db = mongo_db();

$colBP = $db->selectCollection('bons_plans');
$colCat = $db->selectCollection('categories');
$colLieux = $db->selectCollection('lieux');
$colUsers = $db->selectCollection('utilisateurs');

$flash = '';
$error = '';

function is_oid(string $id): bool { return (bool)preg_match('/^[a-f0-9]{24}$/i', $id); }

$categories = iterator_to_array($colCat->find([], ['sort' => ['nom' => 1]]), false);
$lieux = iterator_to_array($colLieux->find([], ['sort' => ['ville' => 1]]), false);
$users = iterator_to_array($colUsers->find([], ['sort' => ['pseudo' => 1]]), false);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string)($_POST['action'] ?? '');

    try {
        if ($action === 'create') {
            $titre = trim((string)($_POST['titre'] ?? ''));
            $description = trim((string)($_POST['description'] ?? ''));
            $categorieId = (string)($_POST['categorie_id'] ?? '');
            $lieuId = (string)($_POST['lieu_id'] ?? '');
            $auteurId = (string)($_POST['auteur_id'] ?? '');
            $tagsRaw = trim((string)($_POST['tags'] ?? ''));

            if ($titre === '' || $description === '') {
                $error = "Titre et description requis.";
            } elseif (!is_oid($categorieId) || !is_oid($lieuId) || !is_oid($auteurId)) {
                $error = "Catégorie / Lieu / Auteur invalides.";
            } else {
                $tags = [];
                if ($tagsRaw !== '') {
                    $tags = array_values(array_unique(array_filter(array_map('trim', explode(',', $tagsRaw)))));
                }

                $colBP->insertOne([
                    'titre' => $titre,
                    'description' => $description,
                    'categorie_id' => new ObjectId($categorieId),
                    'lieu_id' => new ObjectId($lieuId),
                    'auteur_id' => new ObjectId($auteurId),
                    'tags' => $tags,
                    'date_creation' => new UTCDateTime((new DateTime())->getTimestamp() * 1000),
                ]);

                $flash = "Bon plan créé.";
            }
        }

        if ($action === 'update') {
            $id = (string)($_POST['id'] ?? '');
            $titre = trim((string)($_POST['titre'] ?? ''));
            $description = trim((string)($_POST['description'] ?? ''));
            $categorieId = (string)($_POST['categorie_id'] ?? '');
            $lieuId = (string)($_POST['lieu_id'] ?? '');
            $auteurId = (string)($_POST['auteur_id'] ?? '');
            $tagsRaw = trim((string)($_POST['tags'] ?? ''));

            if (!is_oid($id)) {
                $error = "ID invalide.";
            } elseif ($titre === '' || $description === '') {
                $error = "Titre et description requis.";
            } elseif (!is_oid($categorieId) || !is_oid($lieuId) || !is_oid($auteurId)) {
                $error = "Catégorie / Lieu / Auteur invalides.";
            } else {
                $tags = [];
                if ($tagsRaw !== '') {
                    $tags = array_values(array_unique(array_filter(array_map('trim', explode(',', $tagsRaw)))));
                }

                $colBP->updateOne(
                    ['_id' => new ObjectId($id)],
                    ['$set' => [
                        'titre' => $titre,
                        'description' => $description,
                        'categorie_id' => new ObjectId($categorieId),
                        'lieu_id' => new ObjectId($lieuId),
                        'auteur_id' => new ObjectId($auteurId),
                        'tags' => $tags,
                    ]]
                );

                $flash = "Bon plan modifié.";
            }
        }

        if ($action === 'delete') {
            $id = (string)($_POST['id'] ?? '');
            if (!is_oid($id)) {
                $error = "ID invalide.";
            } else {
                $colBP->deleteOne(['_id' => new ObjectId($id)]);
                $flash = "Bon plan supprimé.";
            }
        }
    } catch (Throwable $e) {
        $error = "Erreur : " . $e->getMessage();
    }
}

$pipeline = [
  ['$lookup' => [
    'from' => 'categories',
    'localField' => 'categorie_id',
    'foreignField' => '_id',
    'as' => 'categorie'
  ]],
  ['$unwind' => ['path' => '$categorie', 'preserveNullAndEmptyArrays' => true]],
  ['$lookup' => [
    'from' => 'lieux',
    'localField' => 'lieu_id',
    'foreignField' => '_id',
    'as' => 'lieu'
  ]],
  ['$unwind' => ['path' => '$lieu', 'preserveNullAndEmptyArrays' => true]],
  ['$lookup' => [
    'from' => 'utilisateurs',
    'localField' => 'auteur_id',
    'foreignField' => '_id',
    'as' => 'auteur'
  ]],
  ['$unwind' => ['path' => '$auteur', 'preserveNullAndEmptyArrays' => true]],
  ['$sort' => ['date_creation' => -1]],
];

$bonsPlans = iterator_to_array($colBP->aggregate($pipeline), false);

function opt(array $items, string $idKey, string $labelKey, ?string $selected): string {
  $html = '';
  foreach ($items as $it) {
    $id = (string)($it[$idKey] ?? '');
    $label = (string)($it[$labelKey] ?? '');
    $sel = ($selected !== null && $selected === $id) ? ' selected' : '';
    $html .= '<option value="'.htmlspecialchars($id).'"'.$sel.'>'.htmlspecialchars($label).'</option>';
  }
  return $html;
}
?>
<!doctype html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Admin — Bons plans</title>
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
    <h1>Bons plans</h1>
    <p class="muted">CRUD de la collection bons_plans (avec catégorie, lieu et auteur).</p>
    <?php if ($flash !== ''): ?><p class="muted"><?= htmlspecialchars($flash) ?></p><?php endif; ?>
    <?php if ($error !== ''): ?><p class="error"><?= htmlspecialchars($error) ?></p><?php endif; ?>
  </div>

  <div class="panel">
    <h2>Créer un bon plan</h2>
    <form method="post">
      <input type="hidden" name="action" value="create">

      <label>Titre</label>
      <input name="titre" placeholder="Ex: -20% sur un menu" required>

      <label>Description</label>
      <textarea name="description" placeholder="Description du bon plan" required></textarea>

      <div class="row">
        <div>
          <label>Catégorie</label>
          <select name="categorie_id" required>
            <option value="">Choisir…</option>
            <?= opt($categories, '_id', 'nom', null) ?>
          </select>
        </div>
        <div>
          <label>Lieu</label>
          <select name="lieu_id" required>
            <option value="">Choisir…</option>
            <?= opt($lieux, '_id', 'ville', null) ?>
          </select>
        </div>
      </div>

      <label>Auteur (utilisateur)</label>
      <select name="auteur_id" required>
        <option value="">Choisir…</option>
        <?= opt($users, '_id', 'pseudo', null) ?>
      </select>

      <label>Tags (optionnel, séparés par des virgules)</label>
      <input name="tags" placeholder="Ex: resto, promo, soir">

      <button class="btn primary" type="submit">Créer</button>
    </form>
  </div>

  <div class="panel">
    <h2>Liste des bons plans</h2>
    <table>
      <thead>
        <tr>
          <th>Titre</th>
          <th>Catégorie</th>
          <th>Lieu</th>
          <th>Auteur</th>
          <th>Tags</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
      <?php if (count($bonsPlans) === 0): ?>
        <tr><td colspan="6" class="muted">Aucun bon plan.</td></tr>
      <?php else: foreach ($bonsPlans as $bp): ?>
        <?php
          $bpId = (string)$bp['_id'];
          $selCat = (string)($bp['categorie_id'] ?? '');
          $selLieux = (string)($bp['lieu_id'] ?? '');
          $selAuteur = (string)($bp['auteur_id'] ?? '');
          $tags = $bp['tags'] ?? [];
          $tagsStr = is_array($tags) ? implode(', ', array_map('strval', $tags)) : '';
        ?>
        <tr>
          <td style="min-width:240px">
            <form method="post">
              <input type="hidden" name="action" value="update">
              <input type="hidden" name="id" value="<?= htmlspecialchars($bpId) ?>">
              <input name="titre" value="<?= htmlspecialchars((string)($bp['titre'] ?? '')) ?>">
              <label style="margin-top:8px">Description</label>
              <textarea name="description"><?= htmlspecialchars((string)($bp['description'] ?? '')) ?></textarea>
          </td>
          <td style="min-width:180px">
              <select name="categorie_id" required>
                <?= opt($categories, '_id', 'nom', $selCat) ?>
              </select>
          </td>
          <td style="min-width:160px">
              <select name="lieu_id" required>
                <?= opt($lieux, '_id', 'ville', $selLieux) ?>
              </select>
          </td>
          <td style="min-width:160px">
              <select name="auteur_id" required>
                <?= opt($users, '_id', 'pseudo', $selAuteur) ?>
              </select>
          </td>
          <td style="min-width:200px">
              <input name="tags" value="<?= htmlspecialchars($tagsStr) ?>" placeholder="tag1, tag2">
          </td>
          <td style="white-space:nowrap;min-width:190px">
              <button class="btn small primary" type="submit">Enregistrer</button>
            </form>

            <a class="btn small" href="/bonplan.php?id=<?= htmlspecialchars($bpId) ?>">Voir</a>

            <form method="post" style="display:inline-block;margin-left:6px">
              <input type="hidden" name="action" value="delete">
              <input type="hidden" name="id" value="<?= htmlspecialchars($bpId) ?>">
              <button class="btn small danger" type="submit" onclick="return confirm('Supprimer ce bon plan ?')">Supprimer</button>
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
