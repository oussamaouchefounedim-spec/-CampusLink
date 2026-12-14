<?php
require_once __DIR__ . '/../includes/functions.php';
$user = require_login();

$query = db()->prepare('SELECT COUNT(*) FROM posts WHERE user_id = ?');
$query->execute([$user['id']]);
$postCount = $query->fetchColumn();

$query = db()->prepare(
    'SELECT COUNT(*) FROM requests
     JOIN posts ON posts.id = requests.post_id
     WHERE posts.user_id = ?'
);
$query->execute([$user['id']]);
$receivedCount = $query->fetchColumn();

$query = db()->prepare('SELECT COUNT(*) FROM requests WHERE requester_id = ?');
$query->execute([$user['id']]);
$sentCount = $query->fetchColumn();

$query = db()->prepare(
    'SELECT posts.*, categories.name AS category
     FROM posts
     JOIN categories ON categories.id = posts.category_id
     WHERE posts.user_id = ?
     ORDER BY posts.created_at DESC
     LIMIT 5'
);
$query->execute([$user['id']]);
$posts = $query->fetchAll();

page_start('Mon espace');
?>
<section class="dashboard">
    <aside class="sidebar">
        <strong><?= e($user['name']) ?></strong>
        <a href="<?= e(url('student/dashboard.php')) ?>">Mon espace</a>
        <a href="<?= e(url('posts/list.php')) ?>">Explorer les annonces</a>
        <a href="<?= e(url('student/my_posts.php')) ?>">Mes annonces</a>
        <a href="<?= e(url('student/create_post.php')) ?>">Publier une annonce</a>
        <a href="<?= e(url('student/requests.php')) ?>">Demandes de contact</a>
    </aside>

    <div>
        <div class="dash-heading">
            <div>
                <h1>Bonjour <?= e($user['name']) ?></h1>
                <p>Voici le résumé de votre espace.</p>
            </div>
            <a class="button" href="<?= e(url('student/create_post.php')) ?>">Nouvelle annonce</a>
        </div>

        <div class="metric-grid">
            <article><span>Mes annonces</span><strong><?= e($postCount) ?></strong></article>
            <article><span>Demandes reçues</span><strong><?= e($receivedCount) ?></strong></article>
            <article><span>Demandes envoyées</span><strong><?= e($sentCount) ?></strong></article>
        </div>

        <h2>Annonces récentes</h2>
        <?php if (!$posts): ?>
            <div class="empty-state">
                <p>Vous n’avez pas encore publié d’annonce.</p>
                <a class="button" href="<?= e(url('student/create_post.php')) ?>">Créer une annonce</a>
            </div>
        <?php else: ?>
            <div class="table-card">
                <table>
                    <thead><tr><th>Annonce</th><th>Catégorie</th><th>Statut</th></tr></thead>
                    <tbody>
                        <?php foreach ($posts as $post): ?>
                            <tr>
                                <td><?= e($post['title']) ?></td>
                                <td><?= e($post['category']) ?></td>
                                <td><?= $post['status'] === 'ACTIVE' ? 'Active' : 'Clôturée' ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</section>
<?php page_end(); ?>
