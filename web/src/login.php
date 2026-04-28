<?php
declare(strict_types=1);
require_once __DIR__ . '/lib/session.php';
require_once __DIR__ . '/lib/db.php';
require_once __DIR__ . '/lib/layout.php';

if (current_user()) {
    header('Location: /'); exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check($_POST['csrf'] ?? null);
    $username = trim((string)($_POST['username'] ?? ''));
    $password = (string)($_POST['password'] ?? '');

    $stmt = pdo_master()->prepare('SELECT * FROM users WHERE username = ?');
    $stmt->execute([$username]);
    $u = $stmt->fetch();

    if ($u && password_verify($password, $u['password_hash'])) {
        if ((int)$u['confirmed'] !== 1) {
            flash('err', 'Please confirm your email first. Check MailPit at http://localhost:8025/.');
        } else {
            $_SESSION['user'] = ['id' => (int)$u['id'], 'username' => $u['username'], 'email' => $u['email']];
            session_regenerate_id(true);
            header('Location: /'); exit;
        }
    } else {
        flash('err', 'Invalid username or password.');
    }
}

page_header('Log in');
?>
<h2>Log in</h2>
<form method="post" class="row" style="flex-direction:column;max-width:340px;gap:.5rem">
    <input type="hidden" name="csrf" value="<?= htmlspecialchars(csrf_token()) ?>">
    <input name="username" placeholder="Username" required autofocus>
    <input type="password" name="password" placeholder="Password" required>
    <button class="primary" type="submit">Log in</button>
    <p style="margin:.5rem 0 0">No account? <a href="/register.php">Register</a></p>
</form>
<?php page_footer(); ?>
