<?php
require_once __DIR__ . '/../includes/functions.php';
$user = require_login();
$error = '';

try {
    $categories = db()->query('SELECT id, name FROM categories ORDER BY name')->fetchAll();
} catch (Throwable $e) {
    $categories = [];
    $error = 'Base de données indisponible.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $categoryId = (int) ($_POST['category_id'] ?? 0);
    $type = $_POST['type'] ?? '';

    if (mb_strlen($title) < 5 || mb_strlen($title) > 180) {
        $error = 'Le titre doit contenir entre 5 et 180 caractères.';
    } elseif (mb_strlen($description) < 20 || mb_strlen($description) > 8000) {
        $error = 'La description doit contenir entre 20 et 8 000 caractères.';
    } elseif (!in_array($type, ['OFFER', 'REQUEST'], true)) {
        $error = 'Choisissez offre ou demande.';
    } elseif (!in_array($categoryId, array_column($categories, 'id'))) {
        $error = 'Choisissez une catégorie valide.';
    } else {
        $query = db()->prepare(
            'INSERT INTO posts (user_id, category_id, title, description, type)
             VALUES (?, ?, ?, ?, ?)'
        );
        $query->execute([$user['id'], $categoryId, $title, $description, $type]);

        flash('Votre annonce est en ligne !');
        go('student/my_posts.php');
    }
}

page_start('Publier une annonce');
?>
<section class="form-page">
    <a class="back-link" href="<?= e(url('student/dashboard.php')) ?>">← Mon espace</a>
    <h1>Publier une annonce</h1>
    <p class="muted">Proposez votre aide ou expliquez de quoi vous avez besoin.</p>

    <?php if ($error): ?>
        <div class="notice error"><?= e($error) ?></div>
    <?php endif; ?>

    <form method="post" class="form-card form-stack">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">

        <label>
            Type d’annonce
            <select name="type" required>
                <option value="OFFER">Je propose mon aide</option>
                <option value="REQUEST">Je cherche de l’aide</option>
            </select>
        </label>

        <label>
            Titre
            <input name="title" required minlength="5" maxlength="180"
                value="<?= e($_POST['title'] ?? '') ?>">
        </label>

        <label>
            Catégorie
            <select name="category_id" required>
                <option value="">Choisir une catégorie</option>
                <?php foreach ($categories as $category): ?>
                    <option value="<?= e($category['id']) ?>"
                        <?= (int) ($_POST['category_id'] ?? 0) === (int) $category['id'] ? 'selected' : '' ?>>
                        <?= e($category['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>

        <label>
            Description
            <textarea name="description" required minlength="20" maxlength="8000" rows="7"><?= e($_POST['description'] ?? '') ?></textarea>
        </label>

        <button class="button">Publier l’annonce</button>
    </form>
</section>
<?php page_end(); ?>
