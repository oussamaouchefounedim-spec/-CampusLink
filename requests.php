<?php
require_once __DIR__ . '/database.php';

session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
session_start();

if (!isset($_SESSION['user'])) {
    header('Location: /CampusLink/auth.php?action=login');
    exit;
}

$user = $_SESSION['user'];

$query = db()->prepare(
    'SELECT requests.*, posts.title, users.name AS sender
     FROM requests
     JOIN posts ON posts.id = requests.post_id
     JOIN users ON users.id = requests.requester_id
     WHERE posts.user_id = ? ORDER BY requests.created_at DESC'
);
$query->execute([$user['id']]);
$received = $query->fetchAll();

$query = db()->prepare(
    'SELECT requests.*, posts.title, users.name AS owner
     FROM requests
     JOIN posts ON posts.id = requests.post_id
     JOIN users ON users.id = posts.user_id
     WHERE requests.requester_id = ? ORDER BY requests.created_at DESC'
);
$query->execute([$user['id']]);
$sent = $query->fetchAll();
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Mes demandes - CampusLink</title>
    <link rel="stylesheet" href="/CampusLink/assets/style.css">
</head>
<body>
    <p><a href="/CampusLink/index.php">Annonces</a> · <a href="/CampusLink/dashboard.php">Mon espace</a></p>
    <h1>Mes demandes d'entraide</h1>

    <h2>Reçues</h2>
    <?php if (!$received): ?>
        <p>Vous n'avez pas encore reçu de demande.</p>
    <?php else: ?>
        <?php foreach ($received as $request): ?>
            <article>
                <h3><?= htmlspecialchars($request['title'], ENT_QUOTES, 'UTF-8') ?></h3>
                <p>Message de <?= htmlspecialchars($request['sender'], ENT_QUOTES, 'UTF-8') ?></p>
                <p><?= nl2br(htmlspecialchars($request['message'], ENT_QUOTES, 'UTF-8')) ?></p>
            </article>
        <?php endforeach; ?>
    <?php endif; ?>

    <h2>Envoyées</h2>
    <?php if (!$sent): ?>
        <p>Vous n'avez pas encore envoyé de demande.</p>
    <?php else: ?>
        <?php foreach ($sent as $request): ?>
            <article>
                <h3><?= htmlspecialchars($request['title'], ENT_QUOTES, 'UTF-8') ?></h3>
                <p>Annonce de <?= htmlspecialchars($request['owner'], ENT_QUOTES, 'UTF-8') ?></p>
                <p><?= nl2br(htmlspecialchars($request['message'], ENT_QUOTES, 'UTF-8')) ?></p>
            </article>
        <?php endforeach; ?>
    <?php endif; ?>
</body>
</html>
