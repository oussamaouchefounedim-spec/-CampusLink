<?php
require_once __DIR__ . '/database.php';

$categories = db()->query('SELECT id, name FROM categories ORDER BY name')->fetchAll();
$postCount = db()->query("SELECT COUNT(*) FROM posts WHERE status = 'ACTIVE'")->fetchColumn();
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <title>CampusLink</title>
</head>
<body>
    <h1>CampusLink</h1>
    <p>Entraide entre étudiants.</p>
    <p>Annonces actives : <?= (int) $postCount ?></p>

    <h2>Catégories</h2>
    <ul>
        <?php foreach ($categories as $category): ?>
            <li><?= htmlspecialchars($category['name'], ENT_QUOTES, 'UTF-8') ?></li>
        <?php endforeach; ?>
    </ul>
</body>
</html>
