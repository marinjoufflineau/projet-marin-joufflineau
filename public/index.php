<?php
// public/index.php
declare(strict_types=1);

require_once __DIR__ . '/../src/Config/mongo.php';
require_once __DIR__ . '/../src/Services/Auth.php';

$db = mongo_db();
$user = Auth::user();

$bonsPlansCol = $db->selectCollection('bons_plans');

// Pipeline : bon plan + catégorie + lieu + auteur + score votes + nb commentaires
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

  // votes -> score
  ['$lookup' => [
    'from' => 'votes',
    'let' => ['bpId' => '$_id'],
    'pipeline' => [
      ['$match' => ['$expr' => ['$eq' => ['$bon_plan_id', '$$bpId']]]],
      ['$group' => ['_id' => null, 'score' => ['$sum' => '$valeur']]]
    ],
    'as' => 'votesAgg'
  ]],

  // commentaires -> count
  ['$lookup' => [
    'from' => 'commentaires',
    'let' => ['bpId' => '$_id'],
    'pipeline' => [
      ['$match' => ['$expr' => ['$eq' => ['$bon_plan_id', '$$bpId']]]],
      ['$count' => 'nb']
    ],
    'as' => 'comAgg'
  ]],

  ['$addFields' => [
    'score' => ['$ifNull' => [['$first' => '$votesAgg.score'], 0]],
    'nb_commentaires' => ['$ifNull' => [['$first' => '$comAgg.nb'], 0]],
  ]],

  ['$sort' => ['date_creation' => -1]],
  ['$limit' => 30],
];

$bonsPlans = iterator_to_array($bonsPlansCol->aggregate($pipeline), false);

function h(string $s): string { return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); }
function short(string $s, int $max = 140): string {
  $s = trim($s);
  if (mb_strlen($s) <= $max) return $s;
  return rtrim(mb_substr($s, 0, $max - 1)) . '…';
}

$isAdmin = isset($user['role']) && (string)$user['role'] === 'admin';
?>
<!doctype html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Application de bons plans</title>
  <link rel="stylesheet" href="/site.css">
</head>
<body>
<div class="container">

  <div class="top">
    <div class="nav">
      <a href="/">Accueil</a>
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
    <h1>Application de bons plans</h1>
    <p class="muted">Consultez les bons plans, votez et commentez. Les scores sont calculés à partir des votes.</p>
  </div>

  <div class="panel">
    <h2>Derniers bons plans</h2>

    <?php if (count($bonsPlans) === 0): ?>
      <p class="muted">Aucun bon plan disponible.</p>
    <?php else: ?>
      <div class="grid">
        <?php foreach ($bonsPlans as $bp): ?>
          <?php
            $id = (string)$bp['_id'];
            $titre = (string)($bp['titre'] ?? '');
            $desc = (string)($bp['description'] ?? '');
            $cat = (string)($bp['categorie']['nom'] ?? '—');
            $ville = (string)($bp['lieu']['ville'] ?? '—');
            $auteur = (string)($bp['auteur']['pseudo'] ?? '—');
            $score = (int)($bp['score'] ?? 0);
            $nbCom = (int)($bp['nb_commentaires'] ?? 0);
          ?>
          <a class="card" href="/bonplan.php?id=<?= h($id) ?>">
            <div class="title"><?= h($titre) ?></div>
            <div class="desc"><?= h(short($desc, 150)) ?></div>
            <div class="desc" style="margin-top:10px">
              <b><?= h($cat) ?></b> • <?= h($ville) ?><br>
              Score : <b><?= $score ?></b> • Commentaires : <b><?= $nbCom ?></b><br>
              Auteur : <?= h($auteur) ?>
            </div>
          </a>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>

</div>
</body>
</html>
