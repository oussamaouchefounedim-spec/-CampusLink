<?php
require_once __DIR__ . '/database.php';
session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
session_start();

$postId = (int) ($_GET['id'] ?? 0);
$post = null;

if ($postId > 0) {
    $query = db()->prepare(
        'SELECT posts.*, users.name, categories.name AS category
         FROM posts
         JOIN users ON users.id = posts.user_id
         JOIN categories ON categories.id = posts.category_id
         WHERE posts.id = ?'
    );
    $query->execute([$postId]);
    $post = $query->fetch();

    if (!$post) {
        http_response_code(404);
        exit('Annonce introuvable.');
    }
} else {
    $search = is_string($_GET['q'] ?? null) ? trim($_GET['q']) : '';
    $categoryId = (int) ($_GET['category'] ?? 0);
    $type = $_GET['type'] ?? '';
    $categories = db()->query('SELECT id, name FROM categories ORDER BY name')->fetchAll();

    $conditions = ["posts.status = 'ACTIVE'"];
    $values = [];

    if ($search !== '') {
        $conditions[] = 'posts.title LIKE ?';
        $values[] = '%' . $search . '%';
    }
    if ($categoryId > 0) {
        $conditions[] = 'posts.category_id = ?';
        $values[] = $categoryId;
    }
    if (in_array($type, ['OFFER', 'REQUEST'], true)) {
        $conditions[] = 'posts.type = ?';
        $values[] = $type;
    } else {
        $type = '';
    }

    $sql = "SELECT posts.*, users.name, categories.name AS category
            FROM posts
            JOIN users ON users.id = posts.user_id
            JOIN categories ON categories.id = posts.category_id
            WHERE " . implode(' AND ', $conditions) . "
            ORDER BY posts.created_at DESC";
    $query = db()->prepare($sql);
    $query->execute($values);
    $posts = $query->fetchAll();
}
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>CampusLink - Annonces étudiantes</title>
</head>
<body>
    <h1><a href="/CampusLink/index.php">CampusLink</a></h1>
    <?php if (isset($_SESSION['user'])): ?>
        <p><a href="/CampusLink/dashboard.php">Mon espace</a></p>
        <p>Bonjour <?= htmlspecialchars($_SESSION['user']['name'], ENT_QUOTES, 'UTF-8') ?></p>
        <form method="post" action="/CampusLink/auth.php?action=logout">
            <input type="hidden" name="action" value="logout">
            <button type="submit">Déconnexion</button>
        </form>
    <?php else: ?>
        <p><a href="/CampusLink/auth.php?action=login">Connexion</a> ·
            <a href="/CampusLink/auth.php?action=register">Créer un compte</a>
        </p>
    <?php endif; ?>

    <?php if ($post): ?>
        <p><a href="/CampusLink/index.php">Retour aux annonces</a></p>
        <h2><?= htmlspecialchars($post['title'], ENT_QUOTES, 'UTF-8') ?></h2>
        <p><?= htmlspecialchars($post['category'], ENT_QUOTES, 'UTF-8') ?> — <?= $post['type'] === 'OFFER' ? 'Offre' : 'Demande' ?></p>
        <p>Publié par <?= htmlspecialchars($post['name'], ENT_QUOTES, 'UTF-8') ?></p>
        <p><?= nl2br(htmlspecialchars($post['description'], ENT_QUOTES, 'UTF-8')) ?></p>
    <?php else: ?>
        <p>Partagez vos compétences ou demandez de l'aide à d'autres étudiants.</p>

        <h2>Catégories</h2>
        <p><a href="/CampusLink/index.php">Toutes</a>
            <?php foreach ($categories as $category): ?>
                · <a href="/CampusLink/index.php?category=<?= (int) $category['id'] ?>"><?= htmlspecialchars($category['name'], ENT_QUOTES, 'UTF-8') ?></a>
            <?php endforeach; ?>
        </p>

        <h2>Annonces</h2>
        <form method="get" action="/CampusLink/index.php">
            <label>Rechercher par titre
                <input name="q" value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>">
            </label>
            <label>Catégorie
                <select name="category">
                    <option value="0">Toutes</option>
                    <?php foreach ($categories as $category): ?>
                        <option value="<?= (int) $category['id'] ?>" <?= $categoryId === (int) $category['id'] ? 'selected' : '' ?>><?= htmlspecialchars($category['name'], ENT_QUOTES, 'UTF-8') ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>Type
                <select name="type">
                    <option value="">Tous</option>
                    <option value="OFFER" <?= $type === 'OFFER' ? 'selected' : '' ?>>Offres</option>
                    <option value="REQUEST" <?= $type === 'REQUEST' ? 'selected' : '' ?>>Demandes</option>
                </select>
            </label>
            <button type="submit">Rechercher</button>
        </form>

        <?php if (!$posts): ?>
            <p>Aucune annonce trouvée.</p>
        <?php else: ?>
            <ul>
                <?php foreach ($posts as $post): ?>
                    <li>
                        <strong><?= htmlspecialchars($post['title'], ENT_QUOTES, 'UTF-8') ?></strong>
                        — <?= $post['type'] === 'OFFER' ? 'Offre' : 'Demande' ?>
                        (<?= htmlspecialchars($post['category'], ENT_QUOTES, 'UTF-8') ?>),
                        par <?= htmlspecialchars($post['name'], ENT_QUOTES, 'UTF-8') ?>
                        <a href="/CampusLink/index.php?id=<?= (int) $post['id'] ?>">Voir le détail</a>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    <?php endif; ?>
</body>
</html>
