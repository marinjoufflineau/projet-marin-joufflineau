<?php
declare(strict_types=1);

require_once __DIR__ . '/../../src/Services/Auth.php';
Auth::requireAdmin();
$user = Auth::user();

function card(string $href, string $title, string $desc): string {
  $h = htmlspecialchars($href);
  $t = htmlspecialchars($title);
  $d = htmlspecialchars($desc);
  return "<a class=\"card\" href=\"$h\"><div class=\"title\">$t</div><div class=\"desc\">$d</div></a>";
}
?>
<!doctype html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Admin</title>
  <link rel="stylesheet" href="/admin/admin.css">
</head>
<body>
  <div class="container">

    <div class="top">
      <div class="nav">
        <a href="/">← Accueil</a><span class="sep">•</span>
        <a href="/logout.php">Déconnexion</a>
      </div>
      <div class="pill">Connecté : <b><?= htmlspecialchars((string)($user['pseudo'] ?? '')) ?></b></div>
    </div>

    <div class="panel">
      <h1>Admin</h1>
      <p class="muted">Tableau de bord de gestion (CRUD + affichage des collections).</p>
    </div>

    <div class="panel">
      <h2>CRUD</h2>
      <div class="grid">
        <?= card('/admin/bons_plans.php', 'Bons plans', 'Créer, modifier, supprimer et gérer les bons plans.') ?>
        <?= card('/admin/categories.php', 'Catégories', 'Créer, modifier et supprimer les catégories.') ?>
        <?= card('/admin/lieux.php', 'Lieux', 'Créer, modifier et supprimer les lieux (coordonnées).') ?>
      </div>
    </div>

    <div class="panel">
      <h2>Collections</h2>
      <div class="grid">
        <?= card('/admin/utilisateurs.php', 'Utilisateurs', 'Afficher la liste complète des utilisateurs.') ?>
        <?= card('/admin/commentaires.php', 'Commentaires', 'Afficher la liste complète des commentaires.') ?>
        <?= card('/admin/votes.php', 'Votes', 'Afficher la liste complète des votes.') ?>
      </div>

      <div class="note">
        Objectif : démontrer l’affichage du contenu entier de chaque collection (exigence du projet).
      </div>
    </div>

  </div>
</body>
</html>
