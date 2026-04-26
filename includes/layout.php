<?php
declare(strict_types=1);

require_once __DIR__ . '/auth.php';

function renderHeader(string $pageTitle, ?array $user = null): void
{
    $title = e($pageTitle . ' · ' . APP_NAME);
    $org = e(APP_ORG);
    $appName = e(APP_NAME);
    $cssUrl = e(baseUrl('assets/style.css'));
    ?><!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $title ?></title>
    <link rel="stylesheet" href="<?= $cssUrl ?>">
</head>
<body>
<header class="topbar">
    <div class="topbar-inner">
        <a class="brand" href="<?= e(baseUrl('index.php')) ?>">
            <span class="brand-mark">BPTI</span>
            <span class="brand-text">
                <strong><?= $appName ?></strong>
                <small><?= $org ?></small>
            </span>
        </a>
        <?php if ($user): ?>
        <nav class="topnav">
            <a href="<?= e(baseUrl('index.php')) ?>">Dashboard</a>
            <a href="<?= e(baseUrl('notulen_list.php')) ?>">Notulen</a>
            <a href="<?= e(baseUrl('notulen_form.php')) ?>" class="btn btn-primary btn-sm">+ Notulen Baru</a>
            <span class="user-chip" title="<?= e($user['username']) ?>">
                <?= e($user['full_name']) ?>
            </span>
            <a href="<?= e(baseUrl('logout.php')) ?>" class="btn btn-ghost btn-sm">Keluar</a>
        </nav>
        <?php endif; ?>
    </div>
</header>
<main class="container">
    <?php if ($msg = flash('success')): ?>
        <div class="alert alert-success"><?= e($msg) ?></div>
    <?php endif; ?>
    <?php if ($msg = flash('error')): ?>
        <div class="alert alert-error"><?= e($msg) ?></div>
    <?php endif; ?>
    <?php
}

function renderFooter(): void
{
    $year = date('Y');
    $org = e(APP_ORG);
    $version = e(APP_VERSION);
    ?>
</main>
<footer class="footer">
    <div class="container footer-inner">
        <span>© <?= $year ?> Biro Pengembangan Teknologi Informasi (BPTI) · <?= $org ?></span>
        <span>v<?= $version ?></span>
    </div>
</footer>
</body>
</html>
    <?php
}
