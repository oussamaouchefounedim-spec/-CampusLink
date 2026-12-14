<?php
require_once __DIR__ . '/includes/functions.php';

if (current_user()) {
    go('student/dashboard.php');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    $name = trim($_POST['name'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';
    $confirmation = $_POST['confirm'] ?? '';

    if (mb_strlen($name) < 2 || mb_strlen($name) > 120) {
        $error = 'Le nom doit contenir entre 2 et 120 caractères.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Adresse e-mail invalide.';
    } elseif (strlen($password) < 10) {
        $error = 'Le mot de passe doit contenir au moins 10 caractères.';
    } elseif ($password !== $confirmation) {
        $error = 'Les mots de passe ne correspondent pas.';
    } else {
        try {
            $query = db()->prepare(
                'INSERT INTO users (name, email, password) VALUES (?, ?, ?)'
            );
            $query->execute([
                $name,
                $email,
                password_hash($password, PASSWORD_DEFAULT),
            ]);

            session_regenerate_id(true);
            $_SESSION['user'] = [
                'id' => (int) db()->lastInsertId(),
                'name' => $name,
                'email' => $email,
            ];

            flash('Bienvenue sur CampusLink !');
            go('student/dashboard.php');
        } catch (PDOException $e) {
            $error = $e->getCode() === '23000'
                ? 'Cette adresse e-mail est déjà utilisée.'
                : 'Inscription impossible pour le moment.';
        } catch (Throwable $e) {
            $error = 'Base de données indisponible. Importez database/campuslink.sql.';
        }
    }
}

page_start('Créer un compte', 'auth-page');
?>
<section class="auth-shell">
    <div class="auth-aside">
        <span class="eyebrow">Faire grandir le campus</span>
        <h1>Le savoir se partage mieux <em>ensemble.</em></h1>
        <p>Rejoignez les étudiants qui s’entraident.</p>
        <div class="auth-quote">On progresse plus vite quand on avance ensemble.</div>
    </div>

    <div class="auth-form-wrap">
        <span class="eyebrow">Bienvenue dans la communauté</span>
        <h2>Créer votre compte</h2>
        <p class="muted">Quelques informations et vous y êtes.</p>

        <?php if ($error): ?>
            <div class="notice error"><?= e($error) ?></div>
        <?php endif; ?>

        <form method="post" class="form-stack">
            <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
            <label>
                Nom complet
                <input name="name" required maxlength="120" autocomplete="name"
                    value="<?= e($_POST['name'] ?? '') ?>">
            </label>
            <label>
                Adresse e-mail
                <input type="email" name="email" required maxlength="190" autocomplete="email"
                    value="<?= e($_POST['email'] ?? '') ?>">
            </label>
            <label>
                Mot de passe
                <input type="password" name="password" required minlength="10" autocomplete="new-password">
            </label>
            <label>
                Confirmer le mot de passe
                <input type="password" name="confirm" required minlength="10" autocomplete="new-password">
            </label>
            <button class="button button-full">Créer mon compte</button>
        </form>

        <p class="auth-switch">
            Déjà inscrit ? <a href="<?= e(url('login.php')) ?>">Se connecter</a>
        </p>
    </div>
</section>
<?php page_end(); ?>
