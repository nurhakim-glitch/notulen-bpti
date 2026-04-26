<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
$user = requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method not allowed.');
}
requireCsrf();

$id = (int) ($_POST['id'] ?? 0);
if ($id <= 0) {
    flash('error', 'ID tidak valid.');
    header('Location: ' . baseUrl('notulen_list.php'));
    exit;
}

$stmt = db()->prepare('DELETE FROM notulen WHERE id = ?');
$stmt->execute([$id]);

flash('success', 'Notulen berhasil dihapus.');
header('Location: ' . baseUrl('notulen_list.php'));
