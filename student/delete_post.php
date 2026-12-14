<?php
require_once __DIR__ . '/../includes/functions.php';
$user = require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Méthode non autorisée.');
}

csrf_check();

$postId = (int) ($_POST['id'] ?? 0);
$query = db()->prepare('DELETE FROM posts WHERE id = ? AND user_id = ?');
$query->execute([$postId, $user['id']]);

if ($query->rowCount()) {
    flash('Annonce supprimée.');
} else {
    flash('Annonce introuvable.', 'error');
}

go('student/my_posts.php');
