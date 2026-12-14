<?php
require_once __DIR__ . '/../includes/functions.php';
$user = require_login();

$query = db()->prepare(
    'SELECT posts.*, categories.name AS category,
        (SELECT COUNT(*) FROM requests WHERE requests.post_id = posts.id) AS request_count
     FROM posts
     JOIN categories ON categories.id = posts.category_id
     WHERE posts.user_id = ?
     ORDER BY posts.created_at DESC'
);
$query->execute([$user['id']]);
$posts = $query->fetchAll();

page_start('Mes annonces');
?>
<section class="content-page">
    <div class="dash-heading">
        <div>
            <h1>Mes annonces</h1>
            <p>Gérez vos annonces et les demandes reçues.</p>
        </div>
        <a class="button" href="<?= e(url('student/create_post.php')) ?>">+ Publier</a>
    </div>

    <?php if (!$posts): ?>
        <div class="empty-state">
            <h3>Aucune annonce pour le moment</h3>
            <a class="button" href="<?= e(url('student/create_post.php')) ?>">Publier une annonce</a>
        </div>
    <?php else: ?>
        <div class="table-card">
            <table>
                <thead>
                    <tr><th>Annonce</th><th>Type</th><th>Demandes</th><th>Statut</th><th>Actions</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($posts as $post): ?>
                        <tr>
                            <td>
                                <strong><?= e($post['title']) ?></strong>
                                <small><?= e($post['category']) ?></small>
                            </td>
                            <td><?= $post['type'] === 'OFFER' ? 'Offre' : 'Demande' ?></td>
                            <td><?= e($post['request_count']) ?></td>
                            <td><?= $post['status'] === 'ACTIVE' ? 'Active' : 'Clôturée' ?></td>
                            <td class="actions">
                                <a href="<?= e(url('student/edit_post.php?id=' . $post['id'])) ?>">Modifier</a>
                                <form method="post" action="<?= e(url('student/delete_post.php')) ?>"
                                    data-confirm="Supprimer cette annonce ?">
                                    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                                    <input type="hidden" name="id" value="<?= e($post['id']) ?>">
                                    <button class="danger-link">Supprimer</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
<?php page_end(); ?>
