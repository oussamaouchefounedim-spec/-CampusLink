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
$action = $_GET['action'] ?? 'create';
$postId = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$error = '';
$post = ['title' => '', 'description' => '', 'category_id' => '', 'type' => 'OFFER', 'status' => 'ACTIVE'];
$categories = db()->query('SELECT id, name FROM categories ORDER BY name')->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $formToken = $_POST['csrf_token'] ?? '';
    if (!is_string($formToken) || !hash_equals($_SESSION['csrf_token'], $formToken)) {
        http_response_code(400);
        exit('Formulaire invalide. Rechargez la page.');
    }
}

if ($action === 'delete' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $query = db()->prepare('DELETE FROM posts WHERE id = ? AND user_id = ?');
    $query->execute([$postId, $user['id']]);
    header('Location: /CampusLink/dashboard.php');
    exit;
}

if ($action === 'delete') {
    http_response_code(405);
    exit('La suppression doit être envoyée avec le formulaire.');
}

if ($action === 'edit') {
    $query = db()->prepare('SELECT * FROM posts WHERE id = ? AND user_id = ?');
    $query->execute([$postId, $user['id']]);
    $post = $query->fetch();

    if (!$post) {
        exit('Annonce introuvable.');
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action !== 'delete') {
    $title = is_string($_POST['title'] ?? null) ? trim($_POST['title']) : '';
    $description = is_string($_POST['description'] ?? null) ? trim($_POST['description']) : '';
    $categoryId = (int) ($_POST['category_id'] ?? 0);
    $type = is_string($_POST['type'] ?? null) ? $_POST['type'] : '';
    $status = $_POST['status'] ?? 'ACTIVE';

    if (strlen($title) < 5 || strlen($title) > 180) {
        $error = 'Le titre doit contenir entre 5 et 180 caractères.';
    } elseif (strlen($description) < 20 || strlen($description) > 8000) {
        $error = 'La description doit contenir entre 20 et 8 000 caractères.';
    } elseif (!in_array($type, ['OFFER', 'REQUEST'], true)) {
        $error = 'Choisissez si vous proposez ou demandez de l’aide.';
    } elseif (!in_array($categoryId, array_column($categories, 'id'))) {
        $error = 'Choisissez une catégorie valide.';
    } elseif (!in_array($status, ['ACTIVE', 'CLOSED'], true)) {
        $error = 'Choisissez un statut valide.';
    } else {
        if ($action === 'edit') {
            $query = db()->prepare(
                'UPDATE posts SET title = ?, description = ?, category_id = ?, type = ?, status = ?
                 WHERE id = ? AND user_id = ?'
            );
            $query->execute([$title, $description, $categoryId, $type, $status, $postId, $user['id']]);
        } else {
            $query = db()->prepare(
                'INSERT INTO posts (user_id, category_id, title, description, type)
                 VALUES (?, ?, ?, ?, ?)'
            );
            $query->execute([$user['id'], $categoryId, $title, $description, $type]);
        }

        header('Location: /CampusLink/dashboard.php');
        exit;
    }

    $post['title'] = $title;
    $post['description'] = $description;
    $post['category_id'] = $categoryId;
    $post['type'] = $type;
    $post['status'] = $status;
}
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $action === 'edit' ? 'Modifier une annonce' : 'Ajouter une annonce' ?></title>
    <link rel="stylesheet" href="/CampusLink/assets/style.css">
</head>
<body>
    <h1><?= $action === 'edit' ? 'Modifier une annonce' : 'Ajouter une annonce' ?></h1>
    <p><a href="/CampusLink/dashboard.php">Retour à mon espace</a></p>
    <?php if ($error !== ''): ?><p><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
    <form method="post">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
        <?php if ($action === 'edit'): ?><input type="hidden" name="id" value="<?= (int) $postId ?>"><?php endif; ?>
        <label>Titre <input name="title" minlength="5" maxlength="180" required value="<?= htmlspecialchars($post['title'], ENT_QUOTES, 'UTF-8') ?>"></label><br>
        <label>Description <textarea name="description" minlength="20" maxlength="8000" required><?= htmlspecialchars($post['description'], ENT_QUOTES, 'UTF-8') ?></textarea></label><br>
        <label>Catégorie
            <select name="category_id" required>
                <?php foreach ($categories as $category): ?>
                    <option value="<?= (int) $category['id'] ?>" <?= (int) $post['category_id'] === (int) $category['id'] ? 'selected' : '' ?>><?= htmlspecialchars($category['name'], ENT_QUOTES, 'UTF-8') ?></option>
                <?php endforeach; ?>
            </select>
        </label><br>
        <label>Type
            <select name="type">
                <option value="OFFER" <?= $post['type'] === 'OFFER' ? 'selected' : '' ?>>Je propose de l'aide</option>
                <option value="REQUEST" <?= $post['type'] === 'REQUEST' ? 'selected' : '' ?>>Je demande de l'aide</option>
            </select>
        </label><br>
        <?php if ($action === 'edit'): ?>
            <label>Statut
                <select name="status">
                    <option value="ACTIVE" <?= $post['status'] === 'ACTIVE' ? 'selected' : '' ?>>Active</option>
                    <option value="CLOSED" <?= $post['status'] === 'CLOSED' ? 'selected' : '' ?>>Fermée</option>
                </select>
            </label><br>
        <?php endif; ?>
        <button type="submit">Enregistrer</button>
    </form>
</body>
</html>
