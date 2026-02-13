<?php
// public/bonplan.php
declare(strict_types=1);

require_once __DIR__ . '/../src/Config/mongo.php';
require_once __DIR__ . '/../src/Services/Auth.php';

use MongoDB\BSON\ObjectId;
use MongoDB\BSON\UTCDateTime;

$db = mongo_db();
$user = Auth::user();

function h(string $s): string { return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); }
function is_oid(string $id): bool { return (bool)preg_match('/^[a-f0-9]{24}$/i', $id); }

// --- ID bon plan ---
$id = (string)($_GET['id'] ?? '');
if (!is_oid($id)) {
  http_response_code(400);
  echo "ID invalide.";
  exit;
}
$bpId = new ObjectId($id);

// --- collections ---
$bonsPlansCol = $db->selectCollection('bons_plans');
$commentsCol  = $db->selectCollection('commentaires');
$votesCol     = $db->selectCollection('votes');
$usersCol     = $db->selectCollection('utilisateurs');

$flash = '';
$error = '';

// --- récupérer l'ObjectId utilisateur de façon fiable ---
// On évite $user['_id'] car selon ton Auth, il peut ne pas être présent.
function current_user_object_id($db, $user): ?ObjectId {
  if (!$user) return null;

  // 1) si Auth renvoie déjà un ObjectId
  if (isset($user['_id']) && $user['_id'] instanceof ObjectId) return $user['_id'];

  // 2) si Auth renvoie un string ObjectId
  if (isset($user['_id']) && is_string($user['_id']) && preg_match('/^[a-f0-9]{24}$/i', $user['_id'])) {
    return new ObjectId($user['_id']);
  }

  // 3) fallback : chercher par email (souvent présent en session)
  $email = (string)($user['email'] ?? '');
  if ($email !== '') {
    $u = $db->selectCollection('utilisateurs')->findOne(['email' => $email], ['projection' => ['_id' => 1]]);
    if ($u && isset($u['_id']) && $u['_id'] instanceof ObjectId) return $u['_id'];
  }

  // 4) fallback : chercher par pseudo
  $pseudo = (string)($user['pseudo'] ?? '');
  if ($pseudo !== '') {
    $u = $db->selectCollection('utilisateurs')->findOne(['pseudo' => $pseudo], ['projection' => ['_id' => 1]]);
    if ($u && isset($u['_id']) && $u['_id'] instanceof ObjectId) return $u['_id'];
  }

  return null;
}

$userId = current_user_object_id($db, $user);

// --- Actions : vote / commentaire ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $action = (string)($_POST['action'] ?? '');

  if (!$userId) {
    $error = "Connexion requise.";
  } else {
    try {
      if ($action === 'vote') {
        $val = (int)($_POST['valeur'] ?? 0);
        if (!in_array($val, [1, -1], true)) {
          $error = "Vote invalide.";
        } else {
          $votesCol->updateOne(
            ['bon_plan_id' => $bpId, 'utilisateur_id' => $userId],
            ['$set' => ['valeur' => $val, 'date' => new UTCDateTime((new DateTime())->getTimestamp() * 1000)]],
            ['upsert' => true]
          );
          $flash = "Vote enregistré.";
        }
      }

      if ($action === 'comment') {
        $contenu = trim((string)($_POST['contenu'] ?? ''));
        if ($contenu === '') {
          $error = "Commentaire vide.";
        } elseif (mb_strlen($contenu) > 600) {
          $error = "Commentaire trop long (max 600 caractères).";
        } else {
          $commentsCol->insertOne([
            'bon_plan_id' => $bpId,
            'auteur_id' => $userId,
            'contenu' => $contenu,
            'date' => new UTCDateTime((new DateTime())->getTimestamp() * 1000),
          ]);
          $flash = "Commentaire ajouté.";
        }
      }
    } catch (Throwable $e) {
      $error = "Erreur : " . $e->getMessage();
    }
  }
}

// --- Bon plan + infos liées + score ---
$pipeline = [
  ['$match' => ['_id' => $bpId]],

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

  ['$lookup' => [
    'from' => 'votes',
    'let' => ['bpId' => '$_id'],
    'pipeline' => [
      ['$match' => ['$expr' => ['$eq' => ['$bon_plan_id', '$$bpId']]]],
      ['$group' => ['_id' => null, 'score' => ['$sum' => '$valeur']]]
    ],
    'as' => 'votesAgg'
  ]],
  ['$addFields' => [
    'score' => ['$ifNull' => [['$first' => '$votesAgg.score'], 0]],
  ]],
];

$bpArr = iterator_to_array($bonsPlansCol->aggregate($pipeline), false);
if (count($bpArr) === 0) {
  http_response_code(404);
  echo "Bon plan introuvable.";
  exit;
}
$bp = $bpArr[0];

$score = (int)($bp['score'] ?? 0);

// --- commentaires + auteur ---
$comPipeline = [
  ['$match' => ['bon_plan_id' => $bpId]],
  ['$lookup' => [
    'from' => 'utilisateurs',
    'localField' => 'auteur_id',
    'foreignField' => '_id',
    'as' => 'auteur'
  ]],
  ['$unwind' => ['path' => '$auteur', 'preserveNullAndEmptyArrays' => true]],
  ['$sort' => ['date' => -1]],
];
$comments = iterator_to_array($commentsCol->aggregate($comPipeline), false);

$isAdmin = $user && isset($user['role']) && (string)$user['role'] === 'admin';
?>
<!doctype html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= h((string)($bp['titre'] ?? 'Bon plan')) ?></title>
  <link rel="stylesheet" href="/site.css">
</head>
<body>
<div class="container">

  <div class="top">
    <div class="nav">
      <a href="/">← Retour</a>
      <?php if ($isAdmin): ?>
        <span class="sep">•</span><a href="/admin/index.php">Admin</a>
      <?php endif; ?>
    </div>

    <div class="pill">
      <?php if ($user): ?>
        Connecté : <b><?= h((string)($user['pseudo'] ?? '')) ?></b>
        <span class="sep">•</span><a href="/logout.php">Déconnexion</a>
      <?php else: ?>
        <a href="/login.php">Connexion</a>
      <?php endif; ?>
    </div>
  </div>

  <div class="panel">
    <h1><?= h((string)($bp['titre'] ?? '')) ?></h1>
    <p class="muted">
      Catégorie : <b><?= h((string)($bp['categorie']['nom'] ?? '—')) ?></b> •
      Lieu : <b><?= h((string)($bp['lieu']['ville'] ?? '—')) ?></b> •
      Auteur : <b><?= h((string)($bp['auteur']['pseudo'] ?? '—')) ?></b> •
      Score : <b><?= $score ?></b>
    </p>

    <?php if ($flash !== ''): ?><p class="muted"><?= h($flash) ?></p><?php endif; ?>
    <?php if ($error !== ''): ?><p class="error"><?= h($error) ?></p><?php endif; ?>
  </div>

  <div class="panel">
    <h2>Description</h2>
    <p><?= nl2br(h((string)($bp['description'] ?? ''))) ?></p>

    <?php if ($userId): ?>
      <div style="display:flex;gap:10px;flex-wrap:wrap;margin-top:14px">
        <form method="post">
          <input type="hidden" name="action" value="vote">
          <input type="hidden" name="valeur" value="1">
          <button class="btn primary" type="submit">Voter +1</button>
        </form>
        <form method="post">
          <input type="hidden" name="action" value="vote">
          <input type="hidden" name="valeur" value="-1">
          <button class="btn danger" type="submit">Voter -1</button>
        </form>
      </div>
    <?php else: ?>
      <p class="muted">Connectez-vous pour voter et commenter.</p>
    <?php endif; ?>
  </div>

  <div class="panel">
    <h2>Commentaires</h2>

    <?php if ($userId): ?>
      <form method="post">
        <input type="hidden" name="action" value="comment">
        <label>Ajouter un commentaire</label>
        <textarea name="contenu" placeholder="Votre commentaire (max 600 caractères)" required></textarea>
        <button class="btn primary" type="submit">Publier</button>
      </form>
      <div style="height:10px"></div>
    <?php endif; ?>

    <?php if (count($comments) === 0): ?>
      <p class="muted">Aucun commentaire pour l’instant.</p>
    <?php else: ?>
      <table>
        <thead>
          <tr>
            <th>Auteur</th>
            <th>Contenu</th>
            <th>Date</th>
          </tr>
        </thead>
        <tbody>
        <?php foreach ($comments as $c): ?>
          <tr>
            <td><b><?= h((string)($c['auteur']['pseudo'] ?? 'Anonyme')) ?></b></td>
            <td><?= nl2br(h((string)($c['contenu'] ?? ''))) ?></td>
            <td class="muted">
              <?php
                $d = $c['date'] ?? null;
                if ($d instanceof UTCDateTime) echo h($d->toDateTime()->format('Y-m-d H:i'));
              ?>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    <?php endif; ?>
  </div>

</div>
</body>
</html>
