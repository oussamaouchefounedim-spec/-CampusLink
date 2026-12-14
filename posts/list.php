<?php
require_once __DIR__ . '/../includes/functions.php';

$search = trim($_GET['q'] ?? '');
$category = trim($_GET['category'] ?? '');
$type = $_GET['type'] ?? '';
$page = max(1, (int) ($_GET['page'] ?? 1));
$pageSize = 9;
$conditions = ["posts.status = 'ACTIVE'"];
$values = [];

if ($search !== '') {
    $conditions[] = '(posts.title LIKE ? OR posts.description LIKE ?)';
    $values[] = "%$search%";
    $values[] = "%$search%";
}

if ($category !== '') {
    $conditions[] = 'categories.name = ?';
    $values[] = $category;
}

if (in_array($type, ['OFFER', 'REQUEST'], true)) {
    $conditions[] = 'posts.type = ?';
    $values[] = $type;
}

$where = implode(' AND ', $conditions);
$posts = [];
$categories = [];
$total = 0;
$error = '';

try {
    $pdo = db();
    $categories = $pdo->query('SELECT name FROM categories ORDER BY name')->fetchAll(PDO::FETCH_COLUMN);

    $count = $pdo->prepare(
        "SELECT COUNT(*) FROM posts
         JOIN categories ON categories.id = posts.category_id
         WHERE $where"
    );
    $count->execute($values);
    $total = (int) $count->fetchColumn();

    $offset = ($page - 1) * $pageSize;
    $query = $pdo->prepare(
        "SELECT posts.*, users.name, categories.name AS category
         FROM posts
         JOIN users ON users.id = posts.user_id
         JOIN categories ON categories.id = posts.category_id
         WHERE $where
         ORDER BY posts.created_at DESC
         LIMIT $pageSize OFFSET $offset"
    );
    $query->execute($values);
    $posts = $query->fetchAll();
} catch (Throwable $e) {
    $error = 'La base de données n’est pas encore initialisée.';
}

page_start('Explorer les annonces');
?>

<section class="page-heading">
    <p class="eyebrow">La communauté CampusLink</p>
    <h1>Trouvez votre prochain <em>échange.</em></h1>
    <p>Des savoirs à partager et des coups de main à trouver.</p>
</section>

<section class="explorer">
    <form class="filter-panel" method="get">
        <label class="search-field">
            Rechercher
            <input name="q" value="<?= e($search) ?>" placeholder="Ex. révision en algèbre">
        </label>
        <label>
            Catégorie
            <select name="category">
                <option value="">Toutes</option>
                <?php foreach ($categories as $name): ?>
                    <option value="<?= e($name) ?>" <?= $category === $name ? 'selected' : '' ?>>
                        <?= e($name) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>
            Type
            <select name="type">
                <option value="">Tous</option>
                <option value="OFFER" <?= $type === 'OFFER' ? 'selected' : '' ?>>Offres</option>
                <option value="REQUEST" <?= $type === 'REQUEST' ? 'selected' : '' ?>>Demandes</option>
            </select>
        </label>
        <button class="button">Filtrer</button>
    </form>

    <?php if ($error): ?>
        <div class="empty-state">
            <h3><?= e($error) ?></h3>
            <p>Importez le fichier SQL dans phpMyAdmin.</p>
        </div>
    <?php elseif (!$posts): ?>
        <div class="empty-state">
            <h3>Aucune annonce trouvée</h3>
            <p>Essayez un autre filtre ou publiez une annonce.</p>
            <?php if (current_user()): ?>
                <a class="button" href="<?= e(url('student/create_post.php')) ?>">Publier une annonce</a>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <p><?= e($total) ?> annonce(s)</p>
        <div class="post-grid">
            <?php foreach ($posts as $post): ?>
                <article class="post-card">
                    <div class="post-card-top">
                        <span class="pill <?= strtolower(e($post['type'])) ?>">
                            <?= $post['type'] === 'OFFER' ? 'Offre' : 'Demande' ?>
                        </span>
                        <span class="post-date"><?= date('d/m/Y', strtotime($post['created_at'])) ?></span>
                    </div>
                    <h3><?= e($post['title']) ?></h3>
                    <p><?= e(mb_strimwidth($post['description'], 0, 120, '…')) ?></p>
                    <div class="post-meta">
                        <span><?= e($post['category']) ?></span>
                        <span><?= e($post['name']) ?></span>
                    </div>
                    <a class="card-link" href="<?= e(url('posts/details.php?id=' . $post['id'])) ?>">
                        Voir les détails →
                    </a>
                </article>
            <?php endforeach; ?>
        </div>

        <?php $pageCount = (int) ceil($total / $pageSize); ?>
        <?php if ($pageCount > 1): ?>
            <nav class="pagination">
                <?php for ($number = 1; $number <= $pageCount; $number++): ?>
                    <a class="<?= $number === $page ? 'current' : '' ?>"
                        href="?<?= e(http_build_query([
                            'q' => $search,
                            'category' => $category,
                            'type' => $type,
                            'page' => $number,
                        ])) ?>">
                        <?= $number ?>
                    </a>
                <?php endfor; ?>
            </nav>
        <?php endif; ?>
    <?php endif; ?>
</section>

<?php page_end(); ?>
