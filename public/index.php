<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/layout.php';
$user = requireLogin();

$pdo = db();
$totalNotulen = (int) $pdo->query('SELECT COUNT(*) AS c FROM notulen')->fetch()['c'];
$totalDraft = (int) $pdo->query("SELECT COUNT(*) AS c FROM notulen WHERE status = 'draft'")->fetch()['c'];
$totalFinal = (int) $pdo->query("SELECT COUNT(*) AS c FROM notulen WHERE status = 'final'")->fetch()['c'];

$bulanIni = $pdo->prepare("SELECT COUNT(*) AS c FROM notulen WHERE strftime('%Y-%m', tanggal) = strftime('%Y-%m', 'now', 'localtime')");
$bulanIni->execute();
$totalBulanIni = (int) $bulanIni->fetch()['c'];

$recent = $pdo->query(
    'SELECT id, judul, tanggal, status, pemimpin FROM notulen ORDER BY tanggal DESC, id DESC LIMIT 5'
)->fetchAll();

renderHeader('Dashboard', $user);
?>
<section class="page-head">
    <div>
        <h1>Selamat datang, <?= e($user['full_name']) ?></h1>
        <p class="muted">Ringkasan aktivitas notulen rapat BPTI.</p>
    </div>
    <a href="<?= e(baseUrl('notulen_form.php')) ?>" class="btn btn-primary">+ Buat Notulen Baru</a>
</section>

<section class="stats">
    <div class="stat-card">
        <span class="stat-label">Total Notulen</span>
        <span class="stat-value"><?= $totalNotulen ?></span>
    </div>
    <div class="stat-card">
        <span class="stat-label">Bulan Ini</span>
        <span class="stat-value"><?= $totalBulanIni ?></span>
    </div>
    <div class="stat-card">
        <span class="stat-label">Status Draft</span>
        <span class="stat-value"><?= $totalDraft ?></span>
    </div>
    <div class="stat-card">
        <span class="stat-label">Status Final</span>
        <span class="stat-value"><?= $totalFinal ?></span>
    </div>
</section>

<section class="card">
    <div class="card-head">
        <h2>Notulen Terbaru</h2>
        <a href="<?= e(baseUrl('notulen_list.php')) ?>" class="link">Lihat semua →</a>
    </div>
    <?php if (!$recent): ?>
        <p class="muted">Belum ada notulen. Mulai dengan membuat notulen baru.</p>
    <?php else: ?>
        <table class="table">
            <thead>
                <tr><th>Judul</th><th>Tanggal</th><th>Pemimpin</th><th>Status</th><th></th></tr>
            </thead>
            <tbody>
                <?php foreach ($recent as $r): ?>
                    <tr>
                        <td><?= e($r['judul']) ?></td>
                        <td><?= e($r['tanggal']) ?></td>
                        <td><?= e($r['pemimpin'] ?? '-') ?></td>
                        <td><span class="badge badge-<?= e($r['status']) ?>"><?= e(ucfirst($r['status'])) ?></span></td>
                        <td><a class="link" href="<?= e(baseUrl('notulen_view.php?id=' . $r['id'])) ?>">Lihat</a></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</section>
<?php renderFooter();
