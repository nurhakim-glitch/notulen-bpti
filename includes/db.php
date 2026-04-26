<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';

function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    if (!is_dir(DATA_PATH)) {
        mkdir(DATA_PATH, 0775, true);
    }

    $needsInit = !file_exists(DB_PATH);

    $pdo = new PDO('sqlite:' . DB_PATH);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->exec('PRAGMA foreign_keys = ON');

    if ($needsInit) {
        initializeSchema($pdo);
        seedDefaultAdmin($pdo);
    }

    runMigrations($pdo);

    return $pdo;
}

function runMigrations(PDO $pdo): void
{
    $pdo->exec(<<<SQL
        CREATE TABLE IF NOT EXISTS foto (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            notulen_id INTEGER NOT NULL,
            slot INTEGER NOT NULL,
            filename TEXT NOT NULL,
            created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
            UNIQUE(notulen_id, slot),
            FOREIGN KEY (notulen_id) REFERENCES notulen(id) ON DELETE CASCADE
        );
        CREATE INDEX IF NOT EXISTS idx_foto_notulen ON foto(notulen_id);
    SQL);
}

function initializeSchema(PDO $pdo): void
{
    $pdo->exec(<<<SQL
        CREATE TABLE users (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            username TEXT UNIQUE NOT NULL,
            password_hash TEXT NOT NULL,
            full_name TEXT NOT NULL,
            role TEXT NOT NULL DEFAULT 'staff',
            created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
        );

        CREATE TABLE notulen (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            judul TEXT NOT NULL,
            tanggal TEXT NOT NULL,
            waktu_mulai TEXT,
            waktu_selesai TEXT,
            tempat TEXT,
            pemimpin TEXT,
            notulis TEXT,
            agenda TEXT,
            pembahasan TEXT,
            keputusan TEXT,
            tindak_lanjut TEXT,
            status TEXT NOT NULL DEFAULT 'draft',
            created_by INTEGER,
            created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
        );

        CREATE TABLE peserta (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            notulen_id INTEGER NOT NULL,
            nama TEXT NOT NULL,
            jabatan TEXT,
            kehadiran TEXT NOT NULL DEFAULT 'hadir',
            FOREIGN KEY (notulen_id) REFERENCES notulen(id) ON DELETE CASCADE
        );

        CREATE INDEX idx_notulen_tanggal ON notulen(tanggal DESC);
        CREATE INDEX idx_notulen_status ON notulen(status);
        CREATE INDEX idx_peserta_notulen ON peserta(notulen_id);
    SQL);
}

function seedDefaultAdmin(PDO $pdo): void
{
    $stmt = $pdo->prepare(
        'INSERT INTO users (username, password_hash, full_name, role) VALUES (?, ?, ?, ?)'
    );
    $stmt->execute([
        'admin',
        password_hash('admin123', PASSWORD_DEFAULT),
        'Administrator BPTI',
        'admin',
    ]);
}
