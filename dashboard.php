<?php
require_once __DIR__ . '/database.php';
session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
session_start();

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

if (!isset($_SESSION['user'])) {
    header('Location: /CampusLink/auth.php');
    exit;
}

$user = $_SESSION['user'];
$query = db()->prepare('SELECT COUNT(*) FROM posts WHERE user_id = ?');
$query->execute([$user['id']]);
$postCount = $query->fetchColumn();

$query = db()->prepare(
    'SELECT COUNT(*) FROM requests
     JOIN posts ON posts.id = requests.post_id
     WHERE posts.user_id = ?'
);
$query->execute([$user['id']]);
$messageCount = $query->fetchColumn();

$query = db()->prepare(
    'SELECT posts.*, categories.name AS category
     FROM posts JOIN categories ON categories.id = posts.category_id
     WHERE posts.user_id = ? ORDER BY posts.created_at DESC'
);
$query->execute([$user['id']]);
$posts = $query->fetchAll();
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Mon espace - CampusLink</title>
    <link rel="stylesheet" href="/CampusLink/assets/style.css">
</head>
<body>
    <h1>Bonjour <?= htmlspecialchars($user['name'], ENT_QUOTES, 'UTF-8') ?></h1>
    <p><a href="/CampusLink/index.php">Annonces</a> · <a href="/CampusLink/requests.php">Mes demandes</a></p>
    <form method="post" action="/CampusLink/auth.php?action=logout">
        <input type="hidden" name="action" value="logout">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
        <button type="submit">Déconnexion</button>
    </form>
    <p>Mes annonces : <?= (int) $postCount ?>. Demandes reçues : <?= (int) $messageCount ?>.</p>
    <h2>Mes annonces</h2>
    <p><a href="/CampusLink/post.php">Ajouter une annonce</a></p>

    <?php if (!$posts): ?>
        <p>Vous n'avez pas encore publié d'annonce.</p>
    <?php else: ?>
        <ul>
            <?php foreach ($posts as $post): ?>
                <li>
                    <?= htmlspecialchars($post['title'], ENT_QUOTES, 'UTF-8') ?>
                    (<?= htmlspecialchars($post['category'], ENT_QUOTES, 'UTF-8') ?>, <?= $post['status'] === 'ACTIVE' ? 'Active' : 'Fermée' ?>)
                    — <a href="/CampusLink/post.php?action=edit&id=<?= (int) $post['id'] ?>">Modifier</a>
                    <form method="post" action="/CampusLink/post.php?action=delete">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
                        <input type="hidden" name="id" value="<?= (int) $post['id'] ?>">
                        <button type="submit">Supprimer</button>
                    </form>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</body>
</html>
