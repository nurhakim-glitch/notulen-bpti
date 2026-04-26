<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/layout.php';
$user = requireLogin();
$pdo = db();

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$isEdit = $id > 0;

$notulen = [
    'judul' => '', 'tanggal' => date('Y-m-d'), 'waktu_mulai' => '09:00', 'waktu_selesai' => '10:00',
    'tempat' => 'Ruang Rapat BPTI', 'pemimpin' => '', 'notulis' => $user['full_name'],
    'agenda' => '', 'pembahasan' => '', 'keputusan' => '', 'tindak_lanjut' => '', 'status' => 'draft',
];
$peserta = [];
$fotos = [];

if ($isEdit) {
    $stmt = $pdo->prepare('SELECT * FROM notulen WHERE id = ?');
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    if (!$row) {
        flash('error', 'Notulen tidak ditemukan.');
        header('Location: ' . baseUrl('notulen_list.php'));
        exit;
    }
    $notulen = array_merge($notulen, $row);
    $pStmt = $pdo->prepare('SELECT nama, jabatan, kehadiran FROM peserta WHERE notulen_id = ? ORDER BY id');
    $pStmt->execute([$id]);
    $peserta = $pStmt->fetchAll();
    $fotos = fetchFotos($id);
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrf();

    $fields = ['judul', 'tanggal', 'waktu_mulai', 'waktu_selesai', 'tempat', 'pemimpin', 'notulis',
               'agenda', 'pembahasan', 'keputusan', 'tindak_lanjut', 'status'];
    foreach ($fields as $f) {
        $notulen[$f] = trim((string) ($_POST[$f] ?? ''));
    }

    if ($notulen['judul'] === '') $errors[] = 'Judul wajib diisi.';
    if ($notulen['tanggal'] === '') $errors[] = 'Tanggal wajib diisi.';
    if (!in_array($notulen['status'], ['draft', 'final'], true)) $notulen['status'] = 'draft';

    $pesertaNama = $_POST['peserta_nama'] ?? [];
    $pesertaJabatan = $_POST['peserta_jabatan'] ?? [];
    $pesertaKehadiran = $_POST['peserta_kehadiran'] ?? [];
    $peserta = [];
    foreach ($pesertaNama as $i => $nama) {
        $nama = trim((string) $nama);
        if ($nama === '') continue;
        $peserta[] = [
            'nama' => $nama,
            'jabatan' => trim((string) ($pesertaJabatan[$i] ?? '')),
            'kehadiran' => in_array($pesertaKehadiran[$i] ?? '', ['hadir', 'izin', 'tidak_hadir'], true)
                ? $pesertaKehadiran[$i] : 'hadir',
        ];
    }

    if (!$errors) {
        $pdo->beginTransaction();
        try {
            if ($isEdit) {
                $sql = 'UPDATE notulen SET judul=:judul, tanggal=:tanggal, waktu_mulai=:waktu_mulai,
                        waktu_selesai=:waktu_selesai, tempat=:tempat, pemimpin=:pemimpin, notulis=:notulis,
                        agenda=:agenda, pembahasan=:pembahasan, keputusan=:keputusan,
                        tindak_lanjut=:tindak_lanjut, status=:status, updated_at=CURRENT_TIMESTAMP
                        WHERE id=:id';
                $stmt = $pdo->prepare($sql);
                $stmt->execute([
                    ':judul' => $notulen['judul'], ':tanggal' => $notulen['tanggal'],
                    ':waktu_mulai' => $notulen['waktu_mulai'], ':waktu_selesai' => $notulen['waktu_selesai'],
                    ':tempat' => $notulen['tempat'], ':pemimpin' => $notulen['pemimpin'],
                    ':notulis' => $notulen['notulis'], ':agenda' => $notulen['agenda'],
                    ':pembahasan' => $notulen['pembahasan'], ':keputusan' => $notulen['keputusan'],
                    ':tindak_lanjut' => $notulen['tindak_lanjut'], ':status' => $notulen['status'],
                    ':id' => $id,
                ]);
                $pdo->prepare('DELETE FROM peserta WHERE notulen_id = ?')->execute([$id]);
                $notulenId = $id;
            } else {
                $sql = 'INSERT INTO notulen (judul, tanggal, waktu_mulai, waktu_selesai, tempat, pemimpin,
                        notulis, agenda, pembahasan, keputusan, tindak_lanjut, status, created_by)
                        VALUES (:judul, :tanggal, :waktu_mulai, :waktu_selesai, :tempat, :pemimpin,
                        :notulis, :agenda, :pembahasan, :keputusan, :tindak_lanjut, :status, :created_by)';
                $stmt = $pdo->prepare($sql);
                $stmt->execute([
                    ':judul' => $notulen['judul'], ':tanggal' => $notulen['tanggal'],
                    ':waktu_mulai' => $notulen['waktu_mulai'], ':waktu_selesai' => $notulen['waktu_selesai'],
                    ':tempat' => $notulen['tempat'], ':pemimpin' => $notulen['pemimpin'],
                    ':notulis' => $notulen['notulis'], ':agenda' => $notulen['agenda'],
                    ':pembahasan' => $notulen['pembahasan'], ':keputusan' => $notulen['keputusan'],
                    ':tindak_lanjut' => $notulen['tindak_lanjut'], ':status' => $notulen['status'],
                    ':created_by' => $user['id'],
                ]);
                $notulenId = (int) $pdo->lastInsertId();
            }

            $pStmt = $pdo->prepare(
                'INSERT INTO peserta (notulen_id, nama, jabatan, kehadiran) VALUES (?, ?, ?, ?)'
            );
            foreach ($peserta as $p) {
                $pStmt->execute([$notulenId, $p['nama'], $p['jabatan'], $p['kehadiran']]);
            }

            $pdo->commit();

            for ($s = 1; $s <= FOTO_SLOTS; $s++) {
                if (!empty($_POST['foto_remove'][$s])) {
                    deleteFotoSlot($notulenId, $s);
                }
                if (!empty($_FILES['foto']['name'][$s])) {
                    $file = [
                        'name'     => $_FILES['foto']['name'][$s],
                        'type'     => $_FILES['foto']['type'][$s],
                        'tmp_name' => $_FILES['foto']['tmp_name'][$s],
                        'error'    => $_FILES['foto']['error'][$s],
                        'size'     => $_FILES['foto']['size'][$s],
                    ];
                    if ($err = saveFotoUpload($notulenId, $s, $file)) {
                        flash('error', $err);
                    }
                }
            }
            flash('success', $isEdit ? 'Notulen berhasil diperbarui.' : 'Notulen berhasil dibuat.');
            header('Location: ' . baseUrl('notulen_view.php?id=' . $notulenId));
            exit;
        } catch (Throwable $ex) {
            $pdo->rollBack();
            $errors[] = 'Gagal menyimpan: ' . $ex->getMessage();
        }
    }
}

renderHeader($isEdit ? 'Edit Notulen' : 'Notulen Baru', $user);
?>
<section class="page-head">
    <div>
        <h1><?= $isEdit ? 'Edit Notulen' : 'Notulen Baru' ?></h1>
        <p class="muted">Lengkapi data rapat di bawah ini.</p>
    </div>
    <a href="<?= e(baseUrl('notulen_list.php')) ?>" class="btn btn-ghost">← Batal</a>
</section>

<?php if ($errors): ?>
    <div class="alert alert-error">
        <ul><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul>
    </div>
<?php endif; ?>

<form method="post" class="card form-grid" id="notulen-form" enctype="multipart/form-data">
    <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">

    <div class="full">
        <label>Judul Rapat *</label>
        <input type="text" name="judul" required value="<?= e($notulen['judul']) ?>" placeholder="Contoh: Rapat Koordinasi Bulanan BPTI">
    </div>

    <div>
        <label>Tanggal *</label>
        <input type="date" name="tanggal" required value="<?= e($notulen['tanggal']) ?>">
    </div>
    <div>
        <label>Waktu Mulai</label>
        <input type="time" name="waktu_mulai" value="<?= e($notulen['waktu_mulai']) ?>">
    </div>
    <div>
        <label>Waktu Selesai</label>
        <input type="time" name="waktu_selesai" value="<?= e($notulen['waktu_selesai']) ?>">
    </div>

    <div class="full">
        <label>Tempat</label>
        <input type="text" name="tempat" value="<?= e($notulen['tempat']) ?>">
    </div>

    <div>
        <label>Pemimpin Rapat</label>
        <input type="text" name="pemimpin" value="<?= e($notulen['pemimpin']) ?>">
    </div>
    <div>
        <label>Notulis</label>
        <input type="text" name="notulis" value="<?= e($notulen['notulis']) ?>">
    </div>
    <div>
        <label>Status</label>
        <select name="status">
            <option value="draft" <?= $notulen['status'] === 'draft' ? 'selected' : '' ?>>Draft</option>
            <option value="final" <?= $notulen['status'] === 'final' ? 'selected' : '' ?>>Final</option>
        </select>
    </div>

    <div class="full">
        <label>Agenda Rapat</label>
        <textarea name="agenda" rows="3" placeholder="Daftar agenda yang dibahas..."><?= e($notulen['agenda']) ?></textarea>
    </div>

    <div class="full">
        <label>Pembahasan</label>
        <textarea name="pembahasan" rows="6" placeholder="Ringkasan pembahasan rapat..."><?= e($notulen['pembahasan']) ?></textarea>
    </div>

    <div class="full">
        <label>Keputusan</label>
        <textarea name="keputusan" rows="4" placeholder="Keputusan yang diambil..."><?= e($notulen['keputusan']) ?></textarea>
    </div>

    <div class="full">
        <label>Tindak Lanjut</label>
        <textarea name="tindak_lanjut" rows="4" placeholder="Tindak lanjut & PIC..."><?= e($notulen['tindak_lanjut']) ?></textarea>
    </div>

    <div class="full">
        <div class="card-head">
            <h3>Peserta Rapat</h3>
            <button type="button" class="btn btn-ghost btn-sm" id="add-peserta">+ Tambah Peserta</button>
        </div>
        <div id="peserta-list">
            <?php
            $rendered = $peserta ?: [['nama' => '', 'jabatan' => '', 'kehadiran' => 'hadir']];
            foreach ($rendered as $p): ?>
                <div class="peserta-row">
                    <input type="text" name="peserta_nama[]" placeholder="Nama" value="<?= e($p['nama']) ?>">
                    <input type="text" name="peserta_jabatan[]" placeholder="Jabatan" value="<?= e($p['jabatan']) ?>">
                    <select name="peserta_kehadiran[]">
                        <option value="hadir" <?= $p['kehadiran'] === 'hadir' ? 'selected' : '' ?>>Hadir</option>
                        <option value="izin" <?= $p['kehadiran'] === 'izin' ? 'selected' : '' ?>>Izin</option>
                        <option value="tidak_hadir" <?= $p['kehadiran'] === 'tidak_hadir' ? 'selected' : '' ?>>Tidak Hadir</option>
                    </select>
                    <button type="button" class="btn btn-ghost btn-sm remove-peserta" aria-label="Hapus">×</button>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <div class="full">
        <div class="card-head">
            <h3>Dokumentasi Foto</h3>
            <span class="muted small">Maks. 5 MB per foto · JPG/PNG/WEBP/GIF</span>
        </div>
        <div class="foto-grid">
            <?php for ($s = 1; $s <= FOTO_SLOTS; $s++):
                $current = $fotos[$s] ?? null; ?>
                <div class="foto-slot">
                    <div class="foto-thumb">
                        <?php if ($current && $isEdit): ?>
                            <img src="<?= e(fotoUrl($id, $current)) ?>" alt="Foto <?= $s ?>">
                        <?php else: ?>
                            <span class="foto-placeholder">Foto <?= $s ?></span>
                        <?php endif; ?>
                    </div>
                    <input type="file" name="foto[<?= $s ?>]" accept="image/*">
                    <?php if ($current && $isEdit): ?>
                        <label class="foto-remove">
                            <input type="checkbox" name="foto_remove[<?= $s ?>]" value="1">
                            Hapus
                        </label>
                    <?php endif; ?>
                </div>
            <?php endfor; ?>
        </div>
    </div>

    <div class="full form-actions">
        <?php if ($isEdit): ?>
            <button type="button" class="btn btn-danger" id="delete-btn"
                    data-action="<?= e(baseUrl('notulen_delete.php')) ?>"
                    data-id="<?= $id ?>"
                    data-csrf="<?= e(csrfToken()) ?>">Hapus</button>
        <?php endif; ?>
        <button type="submit" class="btn btn-primary"><?= $isEdit ? 'Simpan Perubahan' : 'Simpan Notulen' ?></button>
    </div>
</form>

<script src="<?= e(baseUrl('assets/app.js')) ?>"></script>
<?php renderFooter();
