<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';

function currentUser(): ?array
{
    if (empty($_SESSION['user_id'])) {
        return null;
    }
    $stmt = db()->prepare('SELECT id, username, full_name, role FROM users WHERE id = ?');
    $stmt->execute([$_SESSION['user_id']]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function requireLogin(): array
{
    $user = currentUser();
    if (!$user) {
        header('Location: ' . baseUrl('login.php'));
        exit;
    }
    return $user;
}

function login(string $username, string $password): bool
{
    $stmt = db()->prepare('SELECT id, password_hash FROM users WHERE username = ?');
    $stmt->execute([$username]);
    $row = $stmt->fetch();
    if (!$row || !password_verify($password, $row['password_hash'])) {
        return false;
    }
    session_regenerate_id(true);
    $_SESSION['user_id'] = (int) $row['id'];
    return true;
}

function logout(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }
    session_destroy();
}

function csrfToken(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function verifyCsrf(?string $token): bool
{
    return is_string($token) && !empty($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $token);
}

function requireCsrf(): void
{
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && !verifyCsrf($_POST['csrf'] ?? null)) {
        http_response_code(419);
        exit('Token CSRF tidak valid. Silakan muat ulang halaman.');
    }
}

function baseUrl(string $path = ''): string
{
    $script = $_SERVER['SCRIPT_NAME'] ?? '';
    $dir = rtrim(str_replace('\\', '/', dirname($script)), '/');
    return ($dir === '' ? '' : $dir) . '/' . ltrim($path, '/');
}

function flash(string $type, ?string $message = null)
{
    if ($message === null) {
        $msg = $_SESSION['flash'][$type] ?? null;
        unset($_SESSION['flash'][$type]);
        return $msg;
    }
    $_SESSION['flash'][$type] = $message;
    return null;
}

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

const FOTO_SLOTS = 6;
const FOTO_MAX_BYTES = 5 * 1024 * 1024;
const FOTO_ALLOWED_MIME = [
    'image/jpeg' => 'jpg',
    'image/png'  => 'png',
    'image/webp' => 'webp',
    'image/gif'  => 'gif',
];

function fotoDir(int $notulenId): string
{
    return BASE_PATH . '/public/uploads/notulen/' . $notulenId;
}

function fotoUrl(int $notulenId, string $filename): string
{
    return baseUrl('uploads/notulen/' . $notulenId . '/' . $filename);
}

function fetchFotos(int $notulenId): array
{
    $stmt = db()->prepare('SELECT slot, filename FROM foto WHERE notulen_id = ? ORDER BY slot');
    $stmt->execute([$notulenId]);
    $out = [];
    foreach ($stmt->fetchAll() as $r) {
        $out[(int) $r['slot']] = $r['filename'];
    }
    return $out;
}

function deleteFotoSlot(int $notulenId, int $slot): void
{
    $stmt = db()->prepare('SELECT filename FROM foto WHERE notulen_id = ? AND slot = ?');
    $stmt->execute([$notulenId, $slot]);
    $row = $stmt->fetch();
    if ($row) {
        $path = fotoDir($notulenId) . '/' . $row['filename'];
        if (is_file($path)) @unlink($path);
        $del = db()->prepare('DELETE FROM foto WHERE notulen_id = ? AND slot = ?');
        $del->execute([$notulenId, $slot]);
    }
}

function saveFotoUpload(int $notulenId, int $slot, array $file): ?string
{
    if (!isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) return null;
    if ($file['error'] !== UPLOAD_ERR_OK) return 'Gagal upload foto slot ' . $slot . '.';
    if ($file['size'] > FOTO_MAX_BYTES) return 'Foto slot ' . $slot . ' lebih dari 5 MB.';

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']) ?: '';
    if (!isset(FOTO_ALLOWED_MIME[$mime])) {
        return 'Foto slot ' . $slot . ' bukan gambar yang valid (JPG/PNG/WEBP/GIF).';
    }
    $ext = FOTO_ALLOWED_MIME[$mime];

    $dir = fotoDir($notulenId);
    if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
        return 'Tidak dapat membuat folder upload.';
    }

    deleteFotoSlot($notulenId, $slot);

    $filename = sprintf('foto_%d_%s.%s', $slot, bin2hex(random_bytes(4)), $ext);
    $dest = $dir . '/' . $filename;
    if (!move_uploaded_file($file['tmp_name'], $dest)) {
        return 'Gagal menyimpan foto slot ' . $slot . '.';
    }

    $ins = db()->prepare('INSERT INTO foto (notulen_id, slot, filename) VALUES (?, ?, ?)');
    $ins->execute([$notulenId, $slot, $filename]);
    return null;
}
