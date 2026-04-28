<?php
declare(strict_types=1);
require_once __DIR__ . '/lib/session.php';
require_once __DIR__ . '/lib/db.php';
require_once __DIR__ . '/lib/mail.php';
require_once __DIR__ . '/lib/layout.php';

if (current_user()) {
    header('Location: /'); exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check($_POST['csrf'] ?? null);
    $username = trim((string)($_POST['username'] ?? ''));
    $email    = trim((string)($_POST['email']    ?? ''));
    $password = (string)($_POST['password'] ?? '');

    try {
        if (!preg_match('/^[a-zA-Z0-9_.-]{3,32}$/', $username)) {
            throw new RuntimeException('Username must be 3-32 chars (letters, digits, _ . -).');
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('Invalid email address.');
        }
        if (strlen($password) < 6) {
            throw new RuntimeException('Password must be at least 6 characters.');
        }

        $hash  = password_hash($password, PASSWORD_BCRYPT);
        $token = bin2hex(random_bytes(24));

        $pdo = pdo_master();
        $pdo->beginTransaction();
        $pdo->prepare('INSERT INTO users (username, email, password_hash, confirmed) VALUES (?, ?, ?, 0)')
            ->execute([$username, $email, $hash]);
        $userId = (int) $pdo->lastInsertId();
        $pdo->prepare('INSERT INTO email_tokens (user_id, token, expires_at) VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 1 DAY))')
            ->execute([$userId, $token]);
        $pdo->commit();

        $base = env('APP_BASE_URL', 'http://localhost:8080');
        $link = $base . '/confirm.php?token=' . urlencode($token);
        $body = '<p>Hi <strong>' . htmlspecialchars($username) . '</strong>,</p>'
              . '<p>Confirm your NSA2026 account by clicking the link below:</p>'
              . '<p><a href="' . htmlspecialchars($link) . '">' . htmlspecialchars($link) . '</a></p>'
              . '<p>This link expires in 24 hours.</p>';

        send_mail($email, 'Confirm your NSA2026 account', $body);

        flash('info', 'Registered. Check MailPit (http://localhost:8025/) for the confirmation email.');
        header('Location: /login.php'); exit;
    } catch (Throwable $e) {
        flash('err', 'Registration failed: ' . $e->getMessage());
    }
}

page_header('Register');
?>
<h2>Create an account</h2>
<form method="post" class="row" style="flex-direction:column;max-width:380px;gap:.5rem">
    <input type="hidden" name="csrf" value="<?= htmlspecialchars(csrf_token()) ?>">
    <input name="username" placeholder="Username" required autofocus>
    <input type="email" name="email" placeholder="Email" required>
    <input type="password" name="password" placeholder="Password (min 6 chars)" required>
    <button class="primary" type="submit">Register</button>
    <p style="margin:.5rem 0 0">Already have an account? <a href="/login.php">Log in</a></p>
</form>
<?php page_footer(); ?>
