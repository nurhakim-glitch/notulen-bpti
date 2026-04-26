<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/layout.php';

if (currentUser()) {
    header('Location: ' . baseUrl('index.php'));
    exit;
}

$error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrf();
    $username = trim((string) ($_POST['username'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    if ($username === '' || $password === '') {
        $error = 'Username dan kata sandi wajib diisi.';
    } elseif (login($username, $password)) {
        header('Location: ' . baseUrl('index.php'));
        exit;
    } else {
        $error = 'Username atau kata sandi salah.';
    }
}

renderHeader('Masuk');
?>
<div class="auth-card">
    <h1>Masuk ke <?= e(APP_NAME) ?></h1>
    <p class="muted"><?= e(APP_FULL_NAME) ?></p>
    <?php if ($error): ?>
        <div class="alert alert-error"><?= e($error) ?></div>
    <?php endif; ?>
    <form method="post" novalidate>
        <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
        <label>
            <span>Username</span>
            <input type="text" name="username" autofocus required value="<?= e($_POST['username'] ?? '') ?>">
        </label>
        <label>
            <span>Kata Sandi</span>
            <input type="password" name="password" required>
        </label>
        <button type="submit" class="btn btn-primary btn-block">Masuk</button>
    </form>
    <p class="muted small">Akun bawaan: <code>admin</code> / <code>admin123</code> — segera ganti setelah masuk.</p>
</div>
<?php renderFooter();
