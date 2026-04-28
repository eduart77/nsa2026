<?php
declare(strict_types=1);
require_once __DIR__ . '/lib/session.php';
require_once __DIR__ . '/lib/db.php';
require_once __DIR__ . '/lib/layout.php';

require_login();
$user = current_user();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check($_POST['csrf'] ?? null);
    $action = $_POST['action'] ?? '';
    try {
        if ($action === 'create') {
            $title = trim((string)($_POST['title'] ?? ''));
            $body  = trim((string)($_POST['body']  ?? ''));
            if ($title === '') {
                throw new RuntimeException('Title is required.');
            }
            $stmt = pdo_master()->prepare(
                'INSERT INTO notes (user_id, title, body) VALUES (?, ?, ?)'
            );
            $stmt->execute([$user['id'], $title, $body]);
            flash('ok', 'Note created.');
        } elseif ($action === 'update') {
            $id    = (int)($_POST['id'] ?? 0);
            $title = trim((string)($_POST['title'] ?? ''));
            $body  = trim((string)($_POST['body']  ?? ''));
            $stmt = pdo_master()->prepare(
                'UPDATE notes SET title = ?, body = ? WHERE id = ? AND user_id = ?'
            );
            $stmt->execute([$title, $body, $id, $user['id']]);
            flash('ok', 'Note updated.');
        } elseif ($action === 'delete') {
            $id = (int)($_POST['id'] ?? 0);
            $stmt = pdo_master()->prepare(
                'DELETE FROM notes WHERE id = ? AND user_id = ?'
            );
            $stmt->execute([$id, $user['id']]);
            flash('ok', 'Note deleted.');
        }
    } catch (Throwable $e) {
        flash('err', 'Error: ' . $e->getMessage());
    }
    header('Location: /');
    exit;
}

// Reads go through the slave to demonstrate replication.
$stmt = pdo_slave()->prepare(
    'SELECT id, title, body, created_at FROM notes WHERE user_id = ? ORDER BY id DESC'
);
$stmt->execute([$user['id']]);
$notes = $stmt->fetchAll();

$editId    = isset($_GET['edit']) ? (int)$_GET['edit'] : 0;
$editNote  = null;
if ($editId) {
    foreach ($notes as $n) {
        if ((int)$n['id'] === $editId) { $editNote = $n; break; }
    }
}

page_header('Notes');
?>
<h2><?= $editNote ? 'Edit note #' . (int)$editNote['id'] : 'New note' ?></h2>

<form method="post" class="row" style="flex-direction:column;align-items:stretch;gap:.5rem">
    <input type="hidden" name="csrf" value="<?= htmlspecialchars(csrf_token()) ?>">
    <input type="hidden" name="action" value="<?= $editNote ? 'update' : 'create' ?>">
    <?php if ($editNote): ?>
        <input type="hidden" name="id" value="<?= (int)$editNote['id'] ?>">
    <?php endif; ?>
    <input  name="title" placeholder="Title" required value="<?= htmlspecialchars($editNote['title'] ?? '') ?>">
    <textarea name="body" placeholder="Write something..." rows="3"><?= htmlspecialchars($editNote['body'] ?? '') ?></textarea>
    <div class="row">
        <button class="primary" type="submit"><?= $editNote ? 'Save changes' : 'Add note' ?></button>
        <?php if ($editNote): ?><a href="/">Cancel</a><?php endif; ?>
    </div>
</form>

<h2 style="margin-top:1.5rem">Your notes (<?= count($notes) ?>)</h2>
<?php if (!$notes): ?>
    <p><em>No notes yet â€” add one above.</em></p>
<?php else: ?>
    <table>
        <thead><tr><th>#</th><th>Title</th><th>Body</th><th>Created</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($notes as $n): ?>
            <tr>
                <td>#<?= (int)$n['id'] ?></td>
                <td><?= htmlspecialchars($n['title']) ?></td>
                <td><?= nl2br(htmlspecialchars((string)$n['body'])) ?></td>
                <td><?= htmlspecialchars($n['created_at']) ?></td>
                <td>
                    <a href="/?edit=<?= (int)$n['id'] ?>">Edit</a>
                    <form method="post" class="inline" onsubmit="return confirm('Delete this note?')">
                        <input type="hidden" name="csrf"   value="<?= htmlspecialchars(csrf_token()) ?>">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id"     value="<?= (int)$n['id'] ?>">
                        <button class="danger" type="submit">Delete</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>

<?php page_footer(); ?>
