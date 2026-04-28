<?php
declare(strict_types=1);
require_once __DIR__ . '/lib/session.php';
require_once __DIR__ . '/lib/db.php';
require_once __DIR__ . '/lib/layout.php';

$token = (string)($_GET['token'] ?? '');

if ($token === '') {
    flash('err', 'Missing confirmation token.');
    header('Location: /login.php'); exit;
}

$pdo = pdo_master();
$stmt = $pdo->prepare(
    'SELECT et.id AS token_id, et.user_id, u.username
       FROM email_tokens et JOIN users u ON u.id = et.user_id
      WHERE et.token = ? AND et.expires_at > NOW() AND et.used_at IS NULL'
);
$stmt->execute([$token]);
$row = $stmt->fetch();

if (!$row) {
    flash('err', 'Invalid or expired confirmation link.');
    header('Location: /login.php'); exit;
}

$pdo->beginTransaction();
$pdo->prepare('UPDATE users SET confirmed = 1 WHERE id = ?')->execute([$row['user_id']]);
$pdo->prepare('UPDATE email_tokens SET used_at = NOW() WHERE id = ?')->execute([$row['token_id']]);
$pdo->commit();

flash('ok', 'Account confirmed for ' . $row['username'] . '. You can now log in.');
header('Location: /login.php');
exit;
