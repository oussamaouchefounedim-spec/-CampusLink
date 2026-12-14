<?php
require_once __DIR__ . '/includes/functions.php';

$stats = ['students' => 0, 'posts' => 0, 'requests' => 0];
$recentPosts = [];
$categories = [];
$databaseReady = true;

try {
    $pdo = db();
    $stats['students'] = (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
    $stats['posts'] = (int) $pdo->query(
        "SELECT COUNT(*) FROM posts WHERE status = 'ACTIVE'"
    )->fetchColumn();
    $stats['requests'] = (int) $pdo->query('SELECT COUNT(*) FROM requests')->fetchColumn();

    $recentPosts = $pdo->query(
        "SELECT posts.*, users.name, categories.name AS category
         FROM posts
         JOIN users ON users.id = posts.user_id
         JOIN categories ON categories.id = posts.category_id
         WHERE posts.status = 'ACTIVE'
         ORDER BY posts.created_at DESC
         LIMIT 3"
    )->fetchAll();

    $categories = $pdo->query('SELECT * FROM categories ORDER BY name')->fetchAll();
} catch (Throwable $e) {
    $databaseReady = false;
}

page_start('Entraide universitaire');
?>

<section class="hero">
    <div class="hero-copy">
        <p class="eyebrow">La communauté qui vous fait avancer</p>
        <h1>Ensemble, apprenons et <em>progressons.</em></h1>
        <p>Partagez vos compétences et trouvez de l’aide auprès d’autres étudiants.</p>

        <form class="searchbar" action="<?= e(url('posts/list.php')) ?>">
            <input name="q" placeholder="Que souhaitez-vous apprendre ?">
            <button class="button">Explorer</button>
        </form>
    </div>
</section>

<section class="stats-strip">
    <div><strong><?= e($stats['students']) ?></strong><span>étudiants</span></div>
    <div><strong><?= e($stats['posts']) ?></strong><span>annonces actives</span></div>
    <div><strong><?= e($stats['requests']) ?></strong><span>demandes de contact</span></div>
</section>

<section class="section" id="categories">
    <div class="section-heading">
        <div>
            <p class="eyebrow">À vous de choisir</p>
            <h2>Catégories</h2>
        </div>
        <a class="text-link" href="<?= e(url('posts/list.php')) ?>">Tout explorer →</a>
    </div>

    <div class="category-grid">
        <?php foreach ($categories as $category): ?>
            <a class="category-card" href="<?= e(url('posts/list.php?category=' . urlencode($category['name']))) ?>">
                <span class="category-icon">•</span>
                <strong><?= e($category['name']) ?></strong>
                <span class="arrow">→</span>
            </a>
        <?php endforeach; ?>
    </div>
</section>

<section class="section">
    <div class="section-heading">
        <div>
            <p class="eyebrow">La communauté bouge</p>
            <h2>Dernières annonces</h2>
        </div>
        <a class="text-link" href="<?= e(url('posts/list.php')) ?>">Toutes les annonces →</a>
    </div>

    <?php if (!$databaseReady): ?>
        <div class="empty-state">
            <h3>Base de données non connectée</h3>
            <p>Importez le fichier database/campuslink.sql dans phpMyAdmin.</p>
        </div>
    <?php elseif (!$recentPosts): ?>
        <div class="empty-state">
            <h3>Pas encore d’annonces</h3>
            <p>Créez un compte pour publier la première annonce.</p>
            <a class="button" href="<?= e(url('register.php')) ?>">Créer un compte</a>
        </div>
    <?php else: ?>
        <div class="post-grid">
            <?php foreach ($recentPosts as $post): ?>
                <article class="post-card">
                    <div class="post-card-top">
                        <span class="pill <?= strtolower(e($post['type'])) ?>">
                            <?= $post['type'] === 'OFFER' ? 'Offre' : 'Demande' ?>
                        </span>
                        <span class="post-date"><?= date('d/m/Y', strtotime($post['created_at'])) ?></span>
                    </div>
                    <h3><?= e($post['title']) ?></h3>
                    <p><?= e(mb_strimwidth($post['description'], 0, 110, '…')) ?></p>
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
    <?php endif; ?>
</section>

<section class="section">
    <div class="section-heading">
        <div>
            <p class="eyebrow">Simple comme bonjour</p>
            <h2>Comment ça marche</h2>
        </div>
    </div>

    <div class="steps">
        <article><strong>1.</strong><h3>Créer un compte</h3><p>Rejoignez les étudiants du campus.</p></article>
        <article><strong>2.</strong><h3>Publier une annonce</h3><p>Proposez votre aide ou demandez-en.</p></article>
        <article><strong>3.</strong><h3>Apprendre ensemble</h3><p>Échangez et progressez à votre rythme.</p></article>
    </div>
</section>

<?php page_end(); ?>
