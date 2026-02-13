<?php
declare(strict_types=1);

require_once __DIR__ . '/src/Config/mongo.php';

use MongoDB\BSON\ObjectId;
use MongoDB\BSON\UTCDateTime;

$db = mongo_db();

function dt(string $iso): UTCDateTime {
    return new UTCDateTime((new DateTime($iso))->getTimestamp() * 1000);
}

echo "DB: " . mongo_db_name() . PHP_EOL;

// Collections
$colUsers = $db->selectCollection('utilisateurs');
$colCat   = $db->selectCollection('categories');
$colLieux = $db->selectCollection('lieux');
$colBP    = $db->selectCollection('bons_plans');
$colCom   = $db->selectCollection('commentaires');
$colVotes = $db->selectCollection('votes');

// Reset
$colVotes->drop();
$colCom->drop();
$colBP->drop();
$colLieux->drop();
$colCat->drop();
$colUsers->drop();

// utilisateurs
$adminId = new ObjectId();
$user1Id = new ObjectId();
$user2Id = new ObjectId();

$colUsers->insertMany([
  [
    '_id' => $adminId,
    'pseudo' => 'admin',
    'email' => 'admin@local.test',
    'mot_de_passe_hash' => password_hash('admin', PASSWORD_DEFAULT),
    'role' => 'admin',
    'date_creation' => dt('2026-01-01 10:00:00')
  ],
  [
    '_id' => $user1Id,
    'pseudo' => 'marin',
    'email' => 'marin@local.test',
    'mot_de_passe_hash' => password_hash('marin', PASSWORD_DEFAULT),
    'role' => 'user',
    'date_creation' => dt('2026-01-02 11:00:00')
  ],
  [
    '_id' => $user2Id,
    'pseudo' => 'antoine',
    'email' => 'antoine@local.test',
    'mot_de_passe_hash' => password_hash('antoine', PASSWORD_DEFAULT),
    'role' => 'user',
    'date_creation' => dt('2026-01-03 09:30:00')
  ],
]);

// categories
$catFood = new ObjectId();
$catShop = new ObjectId();
$catEvent = new ObjectId();

$colCat->insertMany([
  ['_id' => $catFood, 'nom' => 'food', 'icone' => '🍕'],
  ['_id' => $catShop, 'nom' => 'shopping', 'icone' => '🛍️'],
  ['_id' => $catEvent, 'nom' => 'sorties', 'icone' => '🎫'],
]);

// lieux
$lieuAngers = new ObjectId();
$lieuLaval  = new ObjectId();

$colLieux->insertMany([
  [
    '_id' => $lieuAngers,
    'nom' => 'Centre-ville',
    'ville' => 'Angers',
    'adresse' => 'Place du Ralliement',
    'coord' => ['lat' => 47.4736, 'lng' => -0.5510]
  ],
  [
    '_id' => $lieuLaval,
    'nom' => 'Gare',
    'ville' => 'Laval',
    'adresse' => 'Place de la Gare',
    'coord' => ['lat' => 48.0719, 'lng' => -0.7672]
  ],
]);

// bons_plans
$bp1Id = new ObjectId();
$bp2Id = new ObjectId();
$bp3Id = new ObjectId();

$colBP->insertMany([
  [
    '_id' => $bp1Id,
    'titre' => 'Pizza -20% le mardi',
    'description' => "Réduction sur toutes les pizzas à emporter.\nMontre ce bon plan en caisse.",
    'categorie_id' => $catFood,
    'auteur_id' => $user1Id,
    'lieu_id' => $lieuAngers,
    'tags' => ['pizza', 'bonplan', 'mardi'],
    'date_publication' => dt('2026-01-05 18:00:00'),
    'expire_le' => dt('2026-02-01 00:00:00'),
    'statut' => 'actif'
  ],
  [
    '_id' => $bp2Id,
    'titre' => 'Soldes : -30% sur manteaux',
    'description' => "Offre limitée sur une sélection de manteaux.\nJusqu’à épuisement des stocks.",
    'categorie_id' => $catShop,
    'auteur_id' => $user2Id,
    'lieu_id' => $lieuLaval,
    'tags' => ['soldes', 'hiver'],
    'date_publication' => dt('2026-01-06 12:00:00'),
    'statut' => 'actif'
  ],
  [
    '_id' => $bp3Id,
    'titre' => 'Concert gratuit jeudi soir',
    'description' => "Concert local gratuit.\nArriver tôt pour être bien placé.",
    'categorie_id' => $catEvent,
    'auteur_id' => $adminId,
    'lieu_id' => $lieuAngers,
    'tags' => ['concert', 'gratuit', 'jeudi'],
    'date_publication' => dt('2026-01-07 20:30:00'),
    'statut' => 'actif'
  ],
]);

// commentaires
$colCom->insertMany([
  [
    'bon_plan_id' => $bp1Id,
    'auteur_id' => $user2Id,
    'contenu' => "Validé, la réduc passe bien 👍",
    'date' => dt('2026-01-06 19:10:00')
  ],
  [
    'bon_plan_id' => $bp3Id,
    'auteur_id' => $user1Id,
    'contenu' => "Trop cool, c’est où exactement ?",
    'date' => dt('2026-01-07 21:00:00')
  ],
]);

// votes
$colVotes->insertMany([
  ['bon_plan_id' => $bp1Id, 'utilisateur_id' => $user1Id, 'valeur' => 1, 'date' => dt('2026-01-06 19:11:00')],
  ['bon_plan_id' => $bp1Id, 'utilisateur_id' => $user2Id, 'valeur' => 1, 'date' => dt('2026-01-06 19:12:00')],
  ['bon_plan_id' => $bp2Id, 'utilisateur_id' => $user1Id, 'valeur' => -1, 'date' => dt('2026-01-06 12:30:00')],
  ['bon_plan_id' => $bp3Id, 'utilisateur_id' => $user2Id, 'valeur' => 1, 'date' => dt('2026-01-07 21:05:00')],
]);

echo "Seed OK ✅" . PHP_EOL;
