<?php
require_once __DIR__ . '/../includes/functions.php';
$user = require_login();

$query = db()->prepare(
    'SELECT requests.*, posts.title, users.name AS student
     FROM requests
     JOIN posts ON posts.id = requests.post_id
     JOIN users ON users.id = requests.requester_id
     WHERE posts.user_id = ?
     ORDER BY requests.created_at DESC'
);
$query->execute([$user['id']]);
$received = $query->fetchAll();

$query = db()->prepare(
    'SELECT requests.*, posts.title, users.name AS owner
     FROM requests
     JOIN posts ON posts.id = requests.post_id
     JOIN users ON users.id = posts.user_id
     WHERE requests.requester_id = ?
     ORDER BY requests.created_at DESC'
);
$query->execute([$user['id']]);
$sent = $query->fetchAll();

page_start('Demandes de contact');
?>
<section class="content-page">
    <h1>Demandes de contact</h1>

    <h2>Demandes reçues</h2>
    <?php if (!$received): ?>
        <p>Vous n’avez pas encore reçu de demande.</p>
    <?php else: ?>
        <div class="request-list">
            <?php foreach ($received as $request): ?>
                <article class="request-card">
                    <h3><?= e($request['title']) ?></h3>
                    <p>Message de <?= e($request['student']) ?></p>
                    <p><?= nl2br(e($request['message'])) ?></p>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <h2>Demandes envoyées</h2>
    <?php if (!$sent): ?>
        <p>Vous n’avez pas encore envoyé de demande.</p>
    <?php else: ?>
        <div class="request-list">
            <?php foreach ($sent as $request): ?>
                <article class="request-card">
                    <h3><?= e($request['title']) ?></h3>
                    <p>Annonce de <?= e($request['owner']) ?></p>
                    <p><?= nl2br(e($request['message'])) ?></p>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
<?php page_end(); ?>
