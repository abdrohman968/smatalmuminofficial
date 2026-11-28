<?php

declare(strict_types=1);

namespace App\Core;

use PDO;
use Throwable;

final class MigrationRunner
{
    public function __construct(private PDO $db, private string $migrationsPath) {}

    public function initTable(): void
    {
        $this->db->exec("CREATE TABLE IF NOT EXISTS schema_migrations (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            version VARCHAR(190) NOT NULL UNIQUE,
            executed_at DATETIME NOT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    }

    public function getApplied(): array
    {
        $this->initTable();
        return $this->db->query("SELECT version FROM schema_migrations ORDER BY id ASC")->fetchAll(PDO::FETCH_COLUMN);
    }

    /**
     * Daftar file migrasi yang belum diterapkan (tanpa menjalankannya).
     */
    public function pending(): array
    {
        $applied = $this->getApplied();
        $files = glob($this->migrationsPath . '/*.{sql,php}', GLOB_BRACE) ?: [];
        sort($files);

        $pending = [];
        foreach ($files as $file) {
            $version = basename($file);
            if (!in_array($version, $applied, true)) {
                $pending[] = $version;
            }
        }

        return $pending;
    }

    public function run(): array
    {
        $this->initTable();
        $applied = $this->getApplied();
        $files = glob($this->migrationsPath . '/*.{sql,php}', GLOB_BRACE) ?: [];
        sort($files);

        $executed = [];

        foreach ($files as $file) {
            $version = basename($file);
            if (in_array($version, $applied, true)) {
                continue;
            }

            Logger::info("Executing migration: {$version}");

            if (str_ends_with($file, '.sql')) {
                $sql = file_get_contents($file);
                if ($sql !== false && trim($sql) !== '') {
                    // Split SQL by semicolons, ignoring semicolons inside quotes or statements
                    $this->executeSqlFile($sql);
                }
            } elseif (str_ends_with($file, '.php')) {
                $migration = require $file;
                if (is_callable($migration)) {
                    $migration($this->db);
                }
            }

            $stmt = $this->db->prepare("INSERT INTO schema_migrations (version, executed_at) VALUES (?, UTC_TIMESTAMP())");
            $stmt->execute([$version]);

            $executed[] = $version;
            Logger::info("Migration completed: {$version}");
        }

        return $executed;
    }

    private function executeSqlFile(string $sql): void
    {
        // Buang komentar baris penuh dulu, agar perintah sesudah header komentar tidak ikut terlewati.
        $sql = preg_replace('/^[ \t]*--.*$/m', '', $sql) ?? $sql;

        // Jalankan perintah demi perintah untuk mendukung DDL multi-statement MySQL
        $statements = array_filter(
            array_map('trim', explode(';', $sql)),
            fn($s) => $s !== ''
        );

        foreach ($statements as $statement) {
            if (trim($statement) === '') continue;
            $this->db->exec($statement);
        }
    }
}

