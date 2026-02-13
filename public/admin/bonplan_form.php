<?php
declare(strict_types=1);

require_once __DIR__ . '/../../src/Services/Auth.php';
require_once __DIR__ . '/../../src/Config/mongo.php';
require_once __DIR__ . '/../../src/Repositories/CategoriesRepo.php';
require_once __DIR__ . '/../../src/Repositories/LieuxRepo.php';

use MongoDB\BSON\ObjectId;
use MongoDB\BSON\UTCDateTime;

Auth::requireAdmin();

$db = mongo_db();
$col = $db->selectCollection('bons_plans');

$catRepo = new CategoriesRepo();
$lieuRepo = new LieuxRepo();
$categories = $catRepo->lister();
$lieux = $lieuRepo->lister();

$id = (string)($_GET['id'] ?? '');
$edit = $id !== '' && preg_match('/^[a-f0-9]{24}$/i', $id);

$bp = null;
if ($edit) {
    $bp = $col->findOne(['_id' => new ObjectId($id)]);
    if (!$bp) {
        http_response_code(404);
        echo "Bon plan introuvable";
        exit;
    }
}

$errors = [];

function toDate(?string $s): ?UTCDateTime {
    $s = trim((string)$s);
    if ($s === '') return null;
    // HTML date input: YYYY-MM-DD
    $dt = DateTime::createFromFormat('Y-m-d', $s);
    if (!$dt) return null;
    return new UTCDateTime($dt->getTimestamp() * 1000);
}

function parseTags(string $s): array {
    $parts = array_map('trim', explode(',', $s));
    $parts = array_filter($parts, fn($x) => $x !== '');
    $parts = array_map(fn($x) => mb_strtolower($x), $parts);
    return array_values(array_unique($parts));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $titre = trim((string)($_POST['titre'] ?? ''));
    $description = trim((string)($_POST['description'] ?? ''));
    $categorie_id = (string)($_POST['categorie_id'] ?? '');
    $lieu_id = (string)($_POST['lieu_id'] ?? '');
    $statut = (string)($_POST['statut'] ?? 'actif');
    $tags = parseTags((string)($_POST['tags'] ?? ''));
    $expire_le = toDate((string)($_POST['expire_le'] ?? ''));

    if ($titre === '') $errors[] = "Le titre est obligatoire";
    if ($description === '') $errors[] = "La description est obligatoire";
    if (!preg_match('/^[a-f0-9]{24}$/i', $categorie_id)) $errors[] = "Catégorie invalide";
    if (!preg_match('/^[a-f0-9]{24}$/i', $lieu_id)) $errors[] = "Lieu invalide";
    if (!in_array($statut, ['actif', 'archive'], true)) $errors[] = "Statut invalide";

    if (count($errors) === 0) {
        $doc = [
            'titre' => $titre,
            'description' => $description,
            'categorie_id' => new ObjectId($categorie_id),
            'lieu_id' => new ObjectId($lieu_id),
            'tags' => $tags,
            'statut' => $statut,
            'expire_le' => $expire_le,
        ];

        if ($edit) {
            $col->updateOne(['_id' => new ObjectId($id)], ['$set' => $doc]);
        } else {
            $user = Auth::user();
            $doc['auteur_id'] = new ObjectId((string)($user['id'] ?? ''));
            $doc['date_publication'] = new UTCDateTime((new DateTime())->getTimestamp() * 1000);
            $col->insertOne($doc);
        }

        header('Location: /admin/bons_plans.php');
        exit;
    }
}

$defaultTags = $bp && !empty($bp['tags']) && is_array($bp['tags']) ? implode(', ', $bp['tags']) : '';
?>
<!doctype html>
<html lang="fr">
<head>
<link rel="stylesheet" href="/admin/admin.css">

  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Admin — <?= $edit ? 'Modifier' : 'Ajouter' ?> un bon plan</title>
  <style>
    body{font-family:system-ui;background:#fafafa;margin:0}
    .container{max-width:760px;margin:auto;padding:18px}
    .card{background:#fff;border:1px solid #eee;border-radius:14px;padding:14px;margin:12px 0}
    label{display:block;font-size:12px;color:#555;margin:10px 0 6px}
    input,select,textarea{width:100%;padding:10px;border:1px solid #ddd;border-radius:12px}
    textarea{min-height:120px}
    .row{display:flex;gap:12px;flex-wrap:wrap}
    .row > div{flex:1;min-width:220px}
    .btn{display:inline-block;padding:10px 12px;border:1px solid #ddd;border-radius:12px;background:#fff;text-decoration:none;color:#111}
    .btn.primary{background:#111;color:#fff}
    .error{color:#b00020;font-size:13px}
    .muted{color:#666;font-size:13px}
  </style>
</head>
<body>
  <div class="container">
    <p><a href="/admin/bons_plans.php">← Retour</a></p>

    <div class="card">
      <h1 style="margin:0 0 6px"><?= $edit ? 'Modifier' : 'Ajouter' ?> un bon plan</h1>
      <p class="muted" style="margin:0">Champs obligatoires : titre, description, catégorie, lieu.</p>
    </div>

    <?php if (count($errors) > 0): ?>
      <div class="card">
        <?php foreach ($errors as $e): ?>
          <div class="error">• <?= htmlspecialchars($e) ?></div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <form class="card" method="post">
      <label>Titre</label>
      <input name="titre" required value="<?= htmlspecialchars((string)($bp['titre'] ?? ($_POST['titre'] ?? ''))) ?>">

      <label>Description</label>
      <textarea name="description" required><?= htmlspecialchars((string)($bp['description'] ?? ($_POST['description'] ?? ''))) ?></textarea>

      <div class="row">
        <div>
          <label>Catégorie</label>
          <select name="categorie_id" required>
            <option value="">— choisir —</option>
            <?php
              $currentCat = (string)($bp['categorie_id'] ?? ($_POST['categorie_id'] ?? ''));
              foreach ($categories as $c):
                $cid = (string)$c['_id'];
                $sel = ($cid === $currentCat) ? 'selected' : '';
            ?>
              <option value="<?= htmlspecialchars($cid) ?>" <?= $sel ?>>
                <?= htmlspecialchars((string)($c['icone'] ?? '')) ?> <?= htmlspecialchars((string)($c['nom'] ?? '')) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div>
          <label>Lieu</label>
          <select name="lieu_id" required>
            <option value="">— choisir —</option>
            <?php
              $currentLieu = (string)($bp['lieu_id'] ?? ($_POST['lieu_id'] ?? ''));
              foreach ($lieux as $l):
                $lid = (string)$l['_id'];
                $sel = ($lid === $currentLieu) ? 'selected' : '';
                $label = (string)($l['ville'] ?? '') . " — " . (string)($l['nom'] ?? '');
            ?>
              <option value="<?= htmlspecialchars($lid) ?>" <?= $sel ?>>
                <?= htmlspecialchars($label) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>

      <div class="row">
        <div>
          <label>Statut</label>
          <?php $currentStatut = (string)($bp['statut'] ?? ($_POST['statut'] ?? 'actif')); ?>
          <select name="statut">
            <option value="actif" <?= $currentStatut==='actif'?'selected':''; ?>>actif</option>
            <option value="archive" <?= $currentStatut==='archive'?'selected':''; ?>>archive</option>
          </select>
        </div>
        <div>
          <label>Expire le (optionnel)</label>
          <?php
            $expire = $bp['expire_le'] ?? null;
            $expireStr = '';
            if ($expire instanceof UTCDateTime) {
                $expireStr = $expire->toDateTime()->format('Y-m-d');
            } else {
                $expireStr = (string)($_POST['expire_le'] ?? '');
            }
          ?>
          <input type="date" name="expire_le" value="<?= htmlspecialchars($expireStr) ?>">
        </div>
      </div>

      <label>Tags (séparés par des virgules)</label>
      <input name="tags" value="<?= htmlspecialchars((string)($defaultTags ?: ($_POST['tags'] ?? ''))) ?>" placeholder="pizza, mardi, bonplan">

      <div style="margin-top:12px;display:flex;gap:10px;flex-wrap:wrap">
        <button class="btn primary" type="submit"><?= $edit ? 'Enregistrer' : 'Créer' ?></button>
        <a class="btn" href="/admin/bons_plans.php">Annuler</a>
      </div>
    </form>
  </div>
</body>
</html>
