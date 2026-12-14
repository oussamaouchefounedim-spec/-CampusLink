<?php
require_once __DIR__ . '/../includes/functions.php';
$user = require_login();
$postId = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);

$query = db()->prepare('SELECT * FROM posts WHERE id = ? AND user_id = ?');
$query->execute([$postId, $user['id']]);
$post = $query->fetch();

if (!$post) {
    http_response_code(404);
    exit('Annonce introuvable.');
}

$categories = db()->query('SELECT id, name FROM categories ORDER BY name')->fetchAll();
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $categoryId = (int) ($_POST['category_id'] ?? 0);
    $type = $_POST['type'] ?? '';
    $status = $_POST['status'] ?? '';

    if (mb_strlen($title) < 5 || mb_strlen($title) > 180) {
        $error = 'Le titre doit contenir entre 5 et 180 caractères.';
    } elseif (mb_strlen($description) < 20 || mb_strlen($description) > 8000) {
        $error = 'La description doit contenir entre 20 et 8 000 caractères.';
    } elseif (!in_array($categoryId, array_column($categories, 'id'))) {
        $error = 'Choisissez une catégorie valide.';
    } elseif (!in_array($type, ['OFFER', 'REQUEST'], true)) {
        $error = 'Choisissez offre ou demande.';
    } elseif (!in_array($status, ['ACTIVE', 'CLOSED'], true)) {
        $error = 'Choisissez un statut valide.';
    } else {
        $query = db()->prepare(
            'UPDATE posts SET title = ?, description = ?, category_id = ?,
             type = ?, status = ? WHERE id = ? AND user_id = ?'
        );
        $query->execute([
            $title, $description, $categoryId, $type, $status, $postId, $user['id'],
        ]);

        flash('Annonce mise à jour.');
        go('student/my_posts.php');
    }
}

page_start('Modifier une annonce');
?>
<section class="form-page">
    <a class="back-link" href="<?= e(url('student/my_posts.php')) ?>">← Mes annonces</a>
    <h1>Modifier mon annonce</h1>

    <?php if ($error): ?>
        <div class="notice error"><?= e($error) ?></div>
    <?php endif; ?>

    <form method="post" class="form-card form-stack">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="id" value="<?= e($postId) ?>">

        <label>Titre
            <input name="title" required maxlength="180"
                value="<?= e($_POST['title'] ?? $post['title']) ?>">
        </label>

        <label>Description
            <textarea name="description" required minlength="20" maxlength="8000" rows="7"><?= e($_POST['description'] ?? $post['description']) ?></textarea>
        </label>

        <label>Catégorie
            <select name="category_id">
                <?php foreach ($categories as $category): ?>
                    <option value="<?= e($category['id']) ?>"
                        <?= (int) $post['category_id'] === (int) $category['id'] ? 'selected' : '' ?>>
                        <?= e($category['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>

        <label>Type
            <select name="type">
                <option value="OFFER" <?= $post['type'] === 'OFFER' ? 'selected' : '' ?>>Offre</option>
                <option value="REQUEST" <?= $post['type'] === 'REQUEST' ? 'selected' : '' ?>>Demande</option>
            </select>
        </label>

        <label>Statut
            <select name="status">
                <option value="ACTIVE" <?= $post['status'] === 'ACTIVE' ? 'selected' : '' ?>>Active</option>
                <option value="CLOSED" <?= $post['status'] === 'CLOSED' ? 'selected' : '' ?>>Clôturée</option>
            </select>
        </label>

        <button class="button">Enregistrer</button>
    </form>
</section>
<?php page_end(); ?>
