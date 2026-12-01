<?php
declare(strict_types=1);

require __DIR__ . '/../app/bootstrap.php';

$page = $_GET['p'] ?? 'home';
$page = is_string($page) ? $page : 'home';

function render(string $view, array $vars = []): never
{
    extract($vars, EXTR_SKIP);
    $user = current_user();
    ob_start();
    require __DIR__ . '/../app/views/' . $view . '.php';
    $content = ob_get_clean();
    require __DIR__ . '/../app/views/layout.php';
    exit;
}

try {
    switch ($page) {
        case 'home':
            $u = current_user();
            if (!$u) {
                redirect(url('login'));
            }
            render('dashboard', [
                'title' => 'Dashboard',
                'resume' => resume_target((int)$u['id']),
            ]);

        case 'login':
            if (current_user()) {
                redirect(url());
            }
            $error = null;
            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                csrf_check();
                $name = trim((string)($_POST['username'] ?? ''));
                $pass = (string)($_POST['password'] ?? '');
                $st = db()->prepare('SELECT * FROM users WHERE username = ?');
                $st->execute([$name]);
                $row = $st->fetch();
                // Always run a hash check to keep timing similar for unknown users.
                $hash = $row['password_hash'] ?? '$2y$10$usesomesillystringforsaltuQ6JdQ1p3bYVq0Y7yq4cJ5m0m1G7C';
                if ($row && password_verify($pass, $hash)) {
                    session_regenerate_id(true);
                    $_SESSION['uid'] = (int)$row['id'];
                    redirect(url());
                }
                $error = 'Incorrect username or password.';
            }
            render('login', ['title' => 'Sign in', 'error' => $error, 'bare' => true]);

        case 'register':
            if (current_user()) {
                redirect(url());
            }
            $errors = [];
            $old = ['username' => '', 'email' => ''];
            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                csrf_check();
                $name = trim((string)($_POST['username'] ?? ''));
                $email = trim((string)($_POST['email'] ?? ''));
                $pass = (string)($_POST['password'] ?? '');
                $pass2 = (string)($_POST['password2'] ?? '');
                $old = ['username' => $name, 'email' => $email];
                if (!preg_match('/^[A-Za-z0-9_.-]{3,32}$/', $name)) {
                    $errors[] = 'Username must be 3-32 characters: letters, numbers, dot, dash or underscore.';
                }
                if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) {
                    $errors[] = 'Please enter a valid email address.';
                }
                if (strlen($pass) < 8) {
                    $errors[] = 'Password must be at least 8 characters.';
                }
                if ($pass !== $pass2) {
                    $errors[] = 'Passwords do not match.';
                }
                if (!$errors) {
                    $st = db()->prepare('SELECT 1 FROM users WHERE username = ?');
                    $st->execute([$name]);
                    if ($st->fetch()) {
                        $errors[] = 'That username is already taken.';
                    }
                }
                if (!$errors) {
                    $isFirst = (int)db()->query('SELECT COUNT(*) FROM users')->fetchColumn() === 0;
                    db()->prepare('INSERT INTO users (username, email, password_hash, is_admin) VALUES (?,?,?,?)')
                        ->execute([$name, $email, password_hash($pass, PASSWORD_DEFAULT), $isFirst ? 1 : 0]);
                    session_regenerate_id(true);
                    $_SESSION['uid'] = (int)db()->lastInsertId();
                    flash('Welcome aboard! Pick a course to get started.', 'success');
                    redirect(url());
                }
            }
            render('register', ['title' => 'Create account', 'errors' => $errors, 'old' => $old, 'bare' => true]);

        case 'logout':
            $_SESSION = [];
            session_destroy();
            redirect(url('login'));

        case 'course':
            $u = require_login();
            $c = course((string)($_GET['c'] ?? ''));
            if (!$c) {
                http_response_code(404);
                render('notfound', ['title' => 'Not found']);
            }
            render('course', [
                'title' => $c['title'],
                'course' => $c,
                'progress' => get_progress((int)$u['id'], $c['slug']),
                'answers' => latest_answers((int)$u['id'], $c['slug']),
                'ready' => readiness_for((int)$u['id'], $c),
            ]);

        case 'chapter':
            $u = require_login();
            $c = course((string)($_GET['c'] ?? ''));
            $ch = $c ? find_chapter($c, (string)($_GET['id'] ?? '')) : null;
            $data = ($c && $ch) ? load_chapter($c, $ch) : null;
            if (!$data) {
                http_response_code(404);
                render('notfound', ['title' => 'Not found']);
            }
            $prog = get_progress((int)$u['id'], $c['slug']);
            $questions = load_questions($c, $ch);
            $st = db()->prepare('SELECT title, url FROM video_links WHERE course=? AND chapter=?');
            $st->execute([$c['slug'], $ch['id']]);
            $custom = $st->fetch() ?: null;
            // touch the row so "continue where you left off" works immediately
            if (!isset($prog[$ch['id']])) {
                save_scroll((int)$u['id'], $c['slug'], $ch['id'], 0, null);
                $prog = get_progress((int)$u['id'], $c['slug']);
            }
            render('chapter', [
                'title' => $ch['title'],
                'course' => $c,
                'ch' => $ch,
                'data' => $data,
                'nav' => chapter_neighbors($c, $ch['id']),
                'row' => $prog[$ch['id']],
                'questions' => $questions,
                'lastAnswers' => latest_answers((int)$u['id'], $c['slug'])[$ch['id']] ?? [],
                'customVideo' => $custom,
            ]);

        case 'readiness':
            $u = require_login();
            $list = [];
            foreach (courses() as $c) {
                $list[] = ['course' => $c, 'r' => readiness_for((int)$u['id'], $c)];
            }
            render('readiness', ['title' => 'Readiness tracker', 'list' => $list]);

        case 'profile':
            $u = require_login();
            $msg = null;
            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                csrf_check();
                $cur = (string)($_POST['current'] ?? '');
                $new = (string)($_POST['new'] ?? '');
                if (!password_verify($cur, $u['password_hash'])) {
                    $msg = ['err', 'Current password is incorrect.'];
                } elseif (strlen($new) < 8) {
                    $msg = ['err', 'New password must be at least 8 characters.'];
                } else {
                    db()->prepare('UPDATE users SET password_hash=? WHERE id=?')
                        ->execute([password_hash($new, PASSWORD_DEFAULT), $u['id']]);
                    $msg = ['ok', 'Password updated.'];
                }
            }
            render('profile', ['title' => 'Profile', 'badges' => user_badges((int)$u['id']), 'msg' => $msg]);

        case 'api':
            require __DIR__ . '/../app/api.php';
            exit;

        default:
            http_response_code(404);
            render('notfound', ['title' => 'Not found']);
    }
} catch (Throwable $e) {
    error_log('[studyhub] ' . $e);
    http_response_code(500);
    echo '<!doctype html><meta charset="utf-8"><title>Error</title><body style="font-family:system-ui;padding:2rem"><h1>Something went wrong</h1><p>Check the server log for details. If this is a fresh install, make sure the <code>data</code> folder is writable.</p></body>';
}
