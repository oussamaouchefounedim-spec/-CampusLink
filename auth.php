<?php
require_once __DIR__ . '/database.php';

session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
session_start();

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$action = $_POST['action'] ?? $_GET['action'] ?? 'login';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $formToken = $_POST['csrf_token'] ?? '';

    if (!is_string($formToken) || !hash_equals($_SESSION['csrf_token'], $formToken)) {
        $error = 'Formulaire invalide. Rechargez la page.';
    } elseif ($action === 'logout') {
        $_SESSION = [];
        session_destroy();
        header('Location: /CampusLink/index.php');
        exit;
    } elseif ($action === 'register') {
        $name = is_string($_POST['name'] ?? null) ? trim($_POST['name']) : '';
        $email = is_string($_POST['email'] ?? null) ? strtolower(trim($_POST['email'])) : '';
        $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
        $confirmation = is_string($_POST['confirmation'] ?? null) ? $_POST['confirmation'] : '';

        if (strlen($name) < 2 || strlen($name) > 120) {
            $error = 'Le nom doit contenir entre 2 et 120 caractères.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) {
            $error = 'Adresse e-mail invalide.';
        } elseif (strlen($password) < 10) {
            $error = 'Le mot de passe doit contenir au moins dix caractères.';
        } elseif ($password !== $confirmation) {
            $error = 'Les mots de passe ne correspondent pas.';
        } else {
            try {
                $query = db()->prepare(
                    'INSERT INTO users (name, email, password) VALUES (?, ?, ?)'
                );
                $query->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT)]);
                session_regenerate_id(true);
                $_SESSION['user'] = [
                    'id' => (int) db()->lastInsertId(),
                    'name' => $name,
                    'email' => $email,
                ];
                header('Location: /CampusLink/dashboard.php');
                exit;
            } catch (PDOException $exception) {
                $error = 'Inscription impossible. Cette adresse e-mail est peut-être déjà utilisée.';
            }
        }
    } elseif ($action === 'login') {
        $email = is_string($_POST['email'] ?? null) ? strtolower(trim($_POST['email'])) : '';
        $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';

        try {
            $query = db()->prepare('SELECT id, name, email, password FROM users WHERE email = ?');
            $query->execute([$email]);
            $user = $query->fetch();

            if ($user && password_verify($password, $user['password'])) {
                session_regenerate_id(true);
                $_SESSION['user'] = [
                    'id' => (int) $user['id'],
                    'name' => $user['name'],
                    'email' => $user['email'],
                ];
                header('Location: /CampusLink/dashboard.php');
                exit;
            }

            $error = 'Adresse e-mail ou mot de passe incorrect.';
        } catch (Throwable $exception) {
            $error = 'Connexion à la base de données impossible.';
        }
    }
}

if (!in_array($action, ['login', 'register'], true)) {
    $action = 'login';
}
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $action === 'register' ? 'Inscription' : 'Connexion' ?> - CampusLink</title>
    <link rel="stylesheet" href="/CampusLink/assets/style.css">
</head>
<body>
    <h1><?= $action === 'register' ? 'Créer un compte' : 'Se connecter' ?></h1>
    <p><a href="/CampusLink/index.php">Accueil</a></p>

    <?php if ($error !== ''): ?>
        <p><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
    <?php endif; ?>

    <form method="post" action="/CampusLink/auth.php?action=<?= $action ?>">
        <input type="hidden" name="action" value="<?= $action ?>">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
        <?php if ($action === 'register'): ?>
            <label>Nom <input name="name" maxlength="120" required></label><br>
        <?php endif; ?>
        <label>E-mail <input type="email" name="email" maxlength="190" required></label><br>
        <label>Mot de passe <input type="password" name="password" minlength="10" required></label><br>
        <?php if ($action === 'register'): ?>
            <label>Confirmer le mot de passe <input type="password" name="confirmation" required></label><br>
        <?php endif; ?>
        <button type="submit"><?= $action === 'register' ? 'Créer mon compte' : 'Connexion' ?></button>
    </form>

    <?php if ($action === 'register'): ?>
        <p>Déjà inscrit ? <a href="/CampusLink/auth.php?action=login">Se connecter</a></p>
    <?php else: ?>
        <p>Pas encore de compte ? <a href="/CampusLink/auth.php?action=register">Créer un compte</a></p>
    <?php endif; ?>
</body>
</html>
