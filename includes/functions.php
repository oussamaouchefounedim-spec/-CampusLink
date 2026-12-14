<?php
require_once __DIR__ . '/../config/database.php';

session_set_cookie_params([
    'httponly' => true,
    'samesite' => 'Lax',
]);
session_start();

function e($text)
{
    return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');
}

function url($page = '')
{
    return '/CampusLink/' . $page;
}

function go($page)
{
    header('Location: ' . url($page));
    exit;
}

function csrf_token()
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf'];
}

function csrf_check()
{
    if (!hash_equals(csrf_token(), (string) ($_POST['csrf'] ?? ''))) {
        exit('Formulaire invalide. Rechargez la page.');
    }
}

function flash($message, $type = 'success')
{
    $_SESSION['flash'] = ['message' => $message, 'type' => $type];
}

function current_user()
{
    return $_SESSION['user'] ?? null;
}

function require_login()
{
    if (!current_user()) {
        flash('Connectez-vous pour continuer.', 'error');
        go('login.php');
    }

    return current_user();
}

function page_start($title, $class = '')
{
    $message = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    ?>
    <!doctype html>
    <html lang="fr">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title><?= e($title) ?> - CampusLink</title>
        <link rel="stylesheet" href="<?= e(url('assets/css/style.css')) ?>">
        <script defer src="<?= e(url('assets/js/main.js')) ?>"></script>
    </head>
    <body class="<?= e($class) ?>">
        <header class="topbar">
            <a class="brand" href="<?= e(url()) ?>">CampusLink</a>
            <button class="menu-toggle" aria-label="Menu">☰</button>
            <nav>
                <a href="<?= e(url()) ?>">Accueil</a>
                <a href="<?= e(url('posts/list.php')) ?>">Explorer</a>
                <?php if (current_user()): ?>
                    <a href="<?= e(url('student/dashboard.php')) ?>">Mon espace</a>
                    <form method="post" action="<?= e(url('logout.php')) ?>">
                        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                        <button class="nav-link">Déconnexion</button>
                    </form>
                <?php else: ?>
                    <a href="<?= e(url('login.php')) ?>">Connexion</a>
                    <a class="button" href="<?= e(url('register.php')) ?>">Inscription</a>
                <?php endif; ?>
            </nav>
        </header>
        <main class="<?= e($class) ?>">
            <?php if ($message): ?>
                <div class="notice <?= e($message['type']) ?>">
                    <?= e($message['message']) ?>
                </div>
            <?php endif; ?>
    <?php
}

function page_end()
{
    ?>
        </main>
        <footer class="footer">
            <div>
                <strong>CampusLink</strong>
                <p>Connect, Share, Learn Together.</p>
            </div>
            <a href="<?= e(url('posts/list.php')) ?>">Explorer les annonces</a>
        </footer>
    </body>
    </html>
    <?php
}
