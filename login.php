<?php
require_once __DIR__ . '/includes/functions.php';

if (current_user()) {
    go('student/dashboard.php');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $email = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';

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

            flash('Ravi de vous revoir, ' . $user['name'] . ' !');
            go('student/dashboard.php');
        }

        $error = 'E-mail ou mot de passe incorrect.';
    } catch (Throwable $e) {
        $error = 'Base de données indisponible. Importez database/campuslink.sql.';
    }
}

page_start('Connexion', 'auth-page');
?>
<section class="auth-shell">
    <div class="auth-aside">
        <span class="eyebrow">Connect, Share, Learn Together</span>
        <h1>Le prochain déclic commence <em>ici.</em></h1>
        <p>Retrouvez les bonnes personnes pour apprendre, transmettre et réussir.</p>
        <div class="auth-quote">Votre communauté universitaire, toujours à portée de clic.</div>
    </div>

    <div class="auth-form-wrap">
        <span class="eyebrow">Bon retour</span>
        <h2>Se connecter</h2>
        <p class="muted">Accédez à votre espace CampusLink.</p>

        <?php if ($error): ?>
            <div class="notice error"><?= e($error) ?></div>
        <?php endif; ?>

        <form method="post" class="form-stack">
            <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
            <label>
                Adresse e-mail
                <input type="email" name="email" required autocomplete="email"
                    value="<?= e($_POST['email'] ?? '') ?>">
            </label>
            <label>
                Mot de passe
                <input type="password" name="password" required autocomplete="current-password">
            </label>
            <button class="button button-full">Connexion</button>
        </form>

        <p class="auth-switch">
            Pas encore de compte ?
            <a href="<?= e(url('register.php')) ?>">Créer un compte</a>
        </p>
    </div>
</section>
<?php page_end(); ?>
