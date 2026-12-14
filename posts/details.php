<?php
require_once __DIR__ . '/../includes/functions.php';

$postId = (int) ($_GET['id'] ?? 0);
$query = db()->prepare(
    'SELECT posts.*, users.name, users.id AS owner_id, categories.name AS category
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

$user = current_user();
$error = '';
$alreadyContacted = false;

if ($user) {
    $query = db()->prepare(
        'SELECT id FROM requests WHERE post_id = ? AND requester_id = ?'
    );
    $query->execute([$postId, $user['id']]);
    $alreadyContacted = (bool) $query->fetchColumn();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user = require_login();
    csrf_check();
    $message = trim($_POST['message'] ?? '');

    if ((int) $user['id'] === (int) $post['owner_id']) {
        $error = 'Vous ne pouvez pas contacter votre propre annonce.';
    } elseif ($post['status'] !== 'ACTIVE') {
        $error = 'Cette annonce est clôturée.';
    } elseif ($alreadyContacted) {
        $error = 'Vous avez déjà envoyé une demande.';
    } elseif (mb_strlen($message) < 5 || mb_strlen($message) > 2000) {
        $error = 'Le message doit contenir entre 5 et 2 000 caractères.';
    } else {
        try {
            $query = db()->prepare(
                'INSERT INTO requests (post_id, requester_id, message) VALUES (?, ?, ?)'
            );
            $query->execute([$postId, $user['id'], $message]);
            flash('Votre message a été envoyé.');
            go('student/requests.php');
        } catch (Throwable $e) {
            $error = 'Impossible d’envoyer le message.';
        }
    }
}

page_start($post['title']);
?>
<section class="detail-layout">
    <article>
        <a class="back-link" href="<?= e(url('posts/list.php')) ?>">← Retour aux annonces</a>
        <p><?= e($post['category']) ?> · <?= $post['type'] === 'OFFER' ? 'Offre' : 'Demande' ?></p>
        <h1><?= e($post['title']) ?></h1>
        <p>Publié par <?= e($post['name']) ?></p>
        <div class="detail-description"><?= nl2br(e($post['description'])) ?></div>
    </article>

    <aside class="detail-side">
        <h2>Contacter l’étudiant</h2>
        <?php if ($error): ?>
            <div class="notice error"><?= e($error) ?></div>
        <?php endif; ?>

        <?php if (!$user): ?>
            <p>Connectez-vous pour envoyer un message.</p>
            <a class="button" href="<?= e(url('login.php')) ?>">Connexion</a>
        <?php elseif ((int) $user['id'] === (int) $post['owner_id']): ?>
            <p>C’est votre annonce.</p>
        <?php elseif ($alreadyContacted): ?>
            <p>Vous avez déjà envoyé un message.</p>
        <?php elseif ($post['status'] !== 'ACTIVE'): ?>
            <p>Cette annonce est clôturée.</p>
        <?php else: ?>
            <form method="post" class="form-stack">
                <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                <label>
                    Votre message
                    <textarea name="message" required minlength="5" maxlength="2000"></textarea>
                </label>
                <button class="button">Envoyer</button>
            </form>
        <?php endif; ?>
    </aside>
</section>
<?php page_end(); ?>
