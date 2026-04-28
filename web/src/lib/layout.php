<?php
declare(strict_types=1);
require_once __DIR__ . '/session.php';

function page_header(string $title): void {
    $user = current_user();
    $hostname = gethostname();
    $ip = gethostbyname($hostname);
    ?>
    <!doctype html>
    <html lang="en">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width,initial-scale=1">
        <title><?= htmlspecialchars($title) ?> Â· NSA2026</title>
        <style>
            :root { color-scheme: light dark; }
            * { box-sizing: border-box; }
            body { font: 15px/1.5 system-ui, sans-serif; max-width: 820px; margin: 2rem auto; padding: 0 1rem; }
            header { display: flex; align-items: baseline; gap: 1rem; border-bottom: 1px solid #8884; padding-bottom: .5rem; margin-bottom: 1rem; }
            header h1 { margin: 0; font-size: 1.4rem; }
            header nav { margin-left: auto; }
            header nav a { margin-left: .8rem; }
            .badge { font-size: .8rem; padding: .15rem .4rem; border: 1px solid #8884; border-radius: 4px; opacity: .75; }
            form.inline { display: inline; }
            input, button, textarea { font: inherit; padding: .35rem .55rem; border-radius: 4px; border: 1px solid #8886; background: transparent; color: inherit; }
            button.primary { background: #2d6cdf; color: #fff; border-color: #2d6cdf; cursor: pointer; }
            button.danger { color: #c33; border-color: #c33; background: transparent; cursor: pointer; }
            table { width: 100%; border-collapse: collapse; margin-top: 1rem; }
            th, td { padding: .5rem .6rem; border-bottom: 1px solid #8884; text-align: left; vertical-align: top; }
            .flash { padding: .6rem .8rem; border-radius: 4px; margin: .5rem 0; }
            .flash.ok    { background: #2a8a2a22; border: 1px solid #2a8a2a55; }
            .flash.err   { background: #c3333322; border: 1px solid #c3333355; }
            .flash.info  { background: #2d6cdf22; border: 1px solid #2d6cdf55; }
            .row { display: flex; gap: .5rem; flex-wrap: wrap; }
            footer { margin-top: 2rem; color: #888; font-size: .85rem; border-top: 1px solid #8884; padding-top: .5rem; }
            code { background: #8881; padding: .05rem .25rem; border-radius: 3px; }
        </style>
    </head>
    <body>
    <header>
        <h1><a href="/" style="text-decoration:none;color:inherit">NSA2026</a></h1>
        <span class="badge" title="Container hostname / IP â€” different on each replica">
            served by <code><?= htmlspecialchars($hostname) ?></code>
            (<code><?= htmlspecialchars($ip) ?></code>)
        </span>
        <nav>
            <?php if ($user): ?>
                Hi, <strong><?= htmlspecialchars($user['username']) ?></strong>
                Â· <a href="/logout.php">Log out</a>
            <?php else: ?>
                <a href="/login.php">Log in</a> Â· <a href="/register.php">Register</a>
            <?php endif; ?>
        </nav>
    </header>
    <?php
    foreach (['ok', 'err', 'info'] as $kind) {
        if (!empty($_SESSION['flash'][$kind])) {
            echo '<div class="flash ' . $kind . '">'
               . htmlspecialchars($_SESSION['flash'][$kind])
               . '</div>';
            unset($_SESSION['flash'][$kind]);
        }
    }
}

function page_footer(): void {
    $hostname = gethostname();
    $ip = gethostbyname($hostname);
    ?>
    <footer>
        Container <code><?= htmlspecialchars($hostname) ?></code> Â· IP <code><?= htmlspecialchars($ip) ?></code>
        Â· session id <code><?= htmlspecialchars(substr(session_id(), 0, 8)) ?>â€¦</code>
    </footer>
    </body></html>
    <?php
}

function flash(string $kind, string $msg): void {
    $_SESSION['flash'][$kind] = $msg;
}
