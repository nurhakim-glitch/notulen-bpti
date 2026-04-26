<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/layout.php';
$user = requireLogin();
$pdo = db();

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$stmt = $pdo->prepare('SELECT * FROM notulen WHERE id = ?');
$stmt->execute([$id]);
$n = $stmt->fetch();
if (!$n) {
    flash('error', 'Notulen tidak ditemukan.');
    header('Location: ' . baseUrl('notulen_list.php'));
    exit;
}
$pStmt = $pdo->prepare('SELECT nama, jabatan, kehadiran FROM peserta WHERE notulen_id = ? ORDER BY id');
$pStmt->execute([$id]);
$peserta = $pStmt->fetchAll();
$fotos = fetchFotos($id);

function nl2p(?string $text): string
{
    $text = trim((string) $text);
    if ($text === '') return '<p class="muted">-</p>';
    $parts = preg_split("/\r?\n\r?\n+/", $text) ?: [];
    if (!$parts) return '<p>' . nl2br(e($text)) . '</p>';
    $html = '';
    foreach ($parts as $p) {
        $html .= '<p>' . nl2br(e(trim($p))) . '</p>';
    }
    return $html;
}

renderHeader($n['judul'], $user);
?>
<section class="page-head no-print">
    <div>
        <h1><?= e($n['judul']) ?></h1>
        <p class="muted">
            <span class="badge badge-<?= e($n['status']) ?>"><?= e(ucfirst($n['status'])) ?></span>
            · <?= e($n['tanggal']) ?>
            <?php if ($n['waktu_mulai']): ?> · <?= e($n['waktu_mulai']) ?>–<?= e($n['waktu_selesai'] ?? '') ?> WIB<?php endif; ?>
        </p>
    </div>
    <div class="action-row">
        <a href="<?= e(baseUrl('notulen_form.php?id=' . $n['id'])) ?>" class="btn">Edit</a>
        <button onclick="window.print()" class="btn btn-primary">Cetak</button>
        <a href="<?= e(baseUrl('notulen_list.php')) ?>" class="btn btn-ghost">← Kembali</a>
    </div>
</section>

<article class="card notulen-doc">
    <header class="doc-head">
        <h2>NOTULEN RAPAT</h2>
        <p><?= e(APP_FULL_NAME) ?><br><?= e(APP_ORG) ?></p>
    </header>

    <table class="meta">
        <tr><th>Judul</th><td><?= e($n['judul']) ?></td></tr>
        <tr><th>Tanggal</th><td><?= e($n['tanggal']) ?></td></tr>
        <tr><th>Waktu</th><td><?= e($n['waktu_mulai'] ?? '-') ?> – <?= e($n['waktu_selesai'] ?? '-') ?> WIB</td></tr>
        <tr><th>Tempat</th><td><?= e($n['tempat'] ?? '-') ?></td></tr>
        <tr><th>Pemimpin</th><td><?= e($n['pemimpin'] ?? '-') ?></td></tr>
        <tr><th>Notulis</th><td><?= e($n['notulis'] ?? '-') ?></td></tr>
    </table>

    <h3>Peserta</h3>
    <?php if (!$peserta): ?>
        <p class="muted">Tidak ada peserta tercatat.</p>
    <?php else: ?>
        <table class="table compact">
            <thead><tr><th>#</th><th>Nama</th><th>Jabatan</th><th>Kehadiran</th></tr></thead>
            <tbody>
            <?php foreach ($peserta as $i => $p): ?>
                <tr>
                    <td><?= $i + 1 ?></td>
                    <td><?= e($p['nama']) ?></td>
                    <td><?= e($p['jabatan'] ?? '-') ?></td>
                    <td><?= e(str_replace('_', ' ', ucfirst($p['kehadiran']))) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>

    <h3>Agenda</h3>
    <?= nl2p($n['agenda']) ?>

    <h3>Pembahasan</h3>
    <?= nl2p($n['pembahasan']) ?>

    <h3>Keputusan</h3>
    <?= nl2p($n['keputusan']) ?>

    <h3>Tindak Lanjut</h3>
    <?= nl2p($n['tindak_lanjut']) ?>

    <h3>Dokumentasi Foto</h3>
    <div class="foto-grid foto-grid-view">
        <?php for ($s = 1; $s <= FOTO_SLOTS; $s++):
            $current = $fotos[$s] ?? null; ?>
            <div class="foto-slot foto-slot-view">
                <?php if ($current): ?>
                    <a href="<?= e(fotoUrl($id, $current)) ?>" target="_blank" rel="noopener">
                        <img src="<?= e(fotoUrl($id, $current)) ?>" alt="Foto <?= $s ?>">
                    </a>
                <?php else: ?>
                    <span class="foto-placeholder">Foto <?= $s ?></span>
                <?php endif; ?>
            </div>
        <?php endfor; ?>
    </div>

    <footer class="doc-foot">
        <div>
            <p>Pemimpin Rapat,</p>
            <div class="sign-space"></div>
            <p><strong><?= e($n['pemimpin'] ?? '..............................') ?></strong></p>
        </div>
        <div>
            <p>Notulis,</p>
            <div class="sign-space"></div>
            <p><strong><?= e($n['notulis'] ?? '..............................') ?></strong></p>
        </div>
    </footer>
</article>
<?php renderFooter();
