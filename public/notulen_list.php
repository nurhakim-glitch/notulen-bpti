<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/layout.php';
$user = requireLogin();

$q = trim((string) ($_GET['q'] ?? ''));
$status = (string) ($_GET['status'] ?? '');

$where = [];
$params = [];
if ($q !== '') {
    $where[] = '(judul LIKE :q OR pembahasan LIKE :q OR keputusan LIKE :q OR pemimpin LIKE :q)';
    $params[':q'] = '%' . $q . '%';
}
if ($status === 'draft' || $status === 'final') {
    $where[] = 'status = :status';
    $params[':status'] = $status;
}
$sql = 'SELECT id, judul, tanggal, pemimpin, status FROM notulen';
if ($where) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}
$sql .= ' ORDER BY tanggal DESC, id DESC';

$stmt = db()->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

renderHeader('Daftar Notulen', $user);
?>
<section class="page-head">
    <div>
        <h1>Daftar Notulen</h1>
        <p class="muted">Cari dan kelola seluruh notulen rapat.</p>
    </div>
    <a href="<?= e(baseUrl('notulen_form.php')) ?>" class="btn btn-primary">+ Notulen Baru</a>
</section>

<form class="filterbar" method="get">
    <input type="search" name="q" placeholder="Cari judul, pemimpin, pembahasan..." value="<?= e($q) ?>">
    <select name="status">
        <option value="">Semua status</option>
        <option value="draft" <?= $status === 'draft' ? 'selected' : '' ?>>Draft</option>
        <option value="final" <?= $status === 'final' ? 'selected' : '' ?>>Final</option>
    </select>
    <button class="btn" type="submit">Filter</button>
    <?php if ($q !== '' || $status !== ''): ?>
        <a class="link" href="<?= e(baseUrl('notulen_list.php')) ?>">Reset</a>
    <?php endif; ?>
</form>

<section class="card">
    <?php if (!$rows): ?>
        <p class="muted">Tidak ada notulen yang cocok.</p>
    <?php else: ?>
        <table class="table">
            <thead>
                <tr><th>Judul</th><th>Tanggal</th><th>Pemimpin</th><th>Status</th><th></th></tr>
            </thead>
            <tbody>
                <?php foreach ($rows as $r): ?>
                    <tr>
                        <td><a class="link strong" href="<?= e(baseUrl('notulen_view.php?id=' . $r['id'])) ?>"><?= e($r['judul']) ?></a></td>
                        <td><?= e($r['tanggal']) ?></td>
                        <td><?= e($r['pemimpin'] ?? '-') ?></td>
                        <td><span class="badge badge-<?= e($r['status']) ?>"><?= e(ucfirst($r['status'])) ?></span></td>
                        <td class="row-actions">
                            <a class="link" href="<?= e(baseUrl('notulen_view.php?id=' . $r['id'])) ?>">Lihat</a>
                            <a class="link" href="<?= e(baseUrl('notulen_form.php?id=' . $r['id'])) ?>">Edit</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</section>
<?php renderFooter();
