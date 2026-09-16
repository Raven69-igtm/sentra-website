<?php

namespace App\Console\Commands;

use App\Models\SystemSetting;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use PDO;

class BackupDatabase extends Command
{
    protected $signature = 'sentra:backup-db {--retention=14 : Retensi file backup dalam hari (0 untuk menonaktifkan pembersihan)}';

    protected $description = 'Buat backup SQL seluruh database SENTRA ke storage/backups dan perbarui timestamp last_backup_at';

    /**
     * Nama file terakhir yang berhasil dibuat pada eksekusi saat ini.
     */
    public static ?string $lastCreatedFile = null;

    public function handle(): int
    {
        self::$lastCreatedFile = null;

        $backupDir = storage_path('backups');
        if (! is_dir($backupDir) && ! @mkdir($backupDir, 0750, true) && ! is_dir($backupDir)) {
            $this->error("Gagal membuat direktori backup: {$backupDir}");

            return self::FAILURE;
        }

        // Pastikan file .sql tidak pernah ikut ter-commit ke git.
        $gitignore = $backupDir . DIRECTORY_SEPARATOR . '.gitignore';
        if (! file_exists($gitignore)) {
            @file_put_contents($gitignore, "*\n!.gitignore\n");
        }

        $timestamp = Carbon::now()->format('Ymd_His');
        $filename = "sentra_{$timestamp}.sql";
        $targetPath = $backupDir . DIRECTORY_SEPARATOR . $filename;

        try {
            $exported = $this->tryMysqldump($targetPath);

            if (! $exported) {
                $this->exportViaPdo($targetPath);
            }

            if (! is_file($targetPath) || filesize($targetPath) === 0) {
                @unlink($targetPath);
                $this->error('Berkas backup kosong atau gagal ditulis.');

                return self::FAILURE;
            }
        } catch (\Throwable $e) {
            @unlink($targetPath);
            $this->error('Gagal membuat backup database: ' . $e->getMessage());

            return self::FAILURE;
        }

        self::$lastCreatedFile = $filename;

        $retentionDays = max(0, (int) $this->option('retention'));
        $pruned = $retentionDays > 0 ? $this->pruneOldBackups($backupDir, $retentionDays) : 0;

        SystemSetting::set(
            'last_backup_at',
            Carbon::now()->toIso8601String(),
            'Backup Database Terakhir',
            'system'
        );

        $sizeKb = round(filesize($targetPath) / 1024, 1);
        $this->info("Backup selesai: {$filename} ({$sizeKb} KB)" . ($pruned > 0 ? " · {$pruned} arsip lama dihapus" : ''));

        return self::SUCCESS;
    }

    /**
     * Mencoba ekspor menggunakan binary mysqldump bila tersedia.
     * Password dikirim melalui variabel lingkungan MYSQL_PWD agar tidak
     * tampil pada daftar argumen proses.
     */
    private function tryMysqldump(string $targetPath): bool
    {
        $connectionName = config('database.default');
        $conn = config("database.connections.{$connectionName}");

        if (! is_array($conn) || ! in_array($conn['driver'] ?? '', ['mysql', 'mariadb'], true)) {
            return false;
        }

        $binary = $this->findMysqldumpBinary();
        if ($binary === null) {
            return false;
        }

        $host = (string) ($conn['host'] ?? '127.0.0.1');
        $port = (string) ($conn['port'] ?? '3306');
        $database = (string) ($conn['database'] ?? '');
        $username = (string) ($conn['username'] ?? '');
        $password = (string) ($conn['password'] ?? '');

        if ($database === '' || $username === '') {
            return false;
        }

        $cmd = [
            $binary,
            '--single-transaction',
            '--quick',
            '--default-character-set=utf8mb4',
            '--host=' . $host,
            '--port=' . $port,
            '--user=' . $username,
            $database,
        ];

        $descriptors = [
            0 => ['pipe', 'r'],
            1 => ['file', $targetPath, 'wb'],
            2 => ['pipe', 'w'],
        ];

        $env = array_merge($_ENV, $_SERVER, [
            'MYSQL_PWD' => $password,
        ]);
        // Filter hanya nilai skalar untuk proc_open di Windows.
        $env = array_filter($env, fn ($v) => is_scalar($v));

        $process = @proc_open($cmd, $descriptors, $pipes, base_path(), $env);
        if (! is_resource($process)) {
            return false;
        }

        @fclose($pipes[0]);
        $stderr = stream_get_contents($pipes[2]);
        @fclose($pipes[2]);
        $exitCode = proc_close($process);

        if ($exitCode !== 0 || ! is_file($targetPath) || filesize($targetPath) < 64) {
            @unlink($targetPath);

            return false;
        }

        return true;
    }

    private function findMysqldumpBinary(): ?string
    {
        $candidates = ['mysqldump'];

        if (PHP_OS_FAMILY === 'Windows') {
            foreach (glob('C:/laragon/bin/mysql/*/bin/mysqldump.exe') ?: [] as $path) {
                $candidates[] = $path;
            }
            foreach (glob('C:/xampp/mysql/bin/mysqldump.exe') ?: [] as $path) {
                $candidates[] = $path;
            }
        } else {
            $candidates[] = '/usr/bin/mysqldump';
            $candidates[] = '/usr/local/bin/mysqldump';
        }

        foreach ($candidates as $candidate) {
            if (str_contains($candidate, '/') || str_contains($candidate, '\\')) {
                if (is_file($candidate)) {
                    return $candidate;
                }
            } else {
                $whichCmd = PHP_OS_FAMILY === 'Windows' ? 'where mysqldump 2>NUL' : 'command -v mysqldump 2>/dev/null';
                $found = trim((string) @shell_exec($whichCmd));
                if ($found !== '') {
                    $first = trim(explode("\n", $found)[0]);
                    if ($first !== '' && is_file($first)) {
                        return $first;
                    }
                }
            }
        }

        return null;
    }

    /**
     * Fallback ekspor SQL murni lewat PDO (mendukung MySQL/MariaDB & SQLite)
     * agar backup selalu berhasil walau binary mysqldump tidak tersedia.
     */
    private function exportViaPdo(string $targetPath): void
    {
        $pdo = DB::connection()->getPdo();
        $driver = DB::connection()->getDriverName();
        $dbName = (string) DB::connection()->getDatabaseName();

        $handle = @fopen($targetPath, 'wb');
        if (! is_resource($handle)) {
            throw new \RuntimeException("Tidak dapat membuka berkas {$targetPath} untuk ditulis.");
        }

        try {
            fwrite($handle, "-- SENTRA Database Backup\n");
            fwrite($handle, '-- Generated at: ' . Carbon::now()->toIso8601String() . "\n");
            fwrite($handle, "-- Driver: {$driver} | Database: {$dbName}\n\n");

            if (in_array($driver, ['mysql', 'mariadb'], true)) {
                fwrite($handle, "SET NAMES utf8mb4;\n");
                fwrite($handle, "SET FOREIGN_KEY_CHECKS = 0;\n\n");

                $tables = $pdo->query('SHOW FULL TABLES WHERE Table_type = \'BASE TABLE\'')->fetchAll(PDO::FETCH_NUM);

                foreach ($tables as $row) {
                    $table = (string) $row[0];
                    $escapedTable = str_replace('`', '``', $table);

                    $createRow = $pdo->query("SHOW CREATE TABLE `{$escapedTable}`")->fetch(PDO::FETCH_NUM);
                    $createSql = $createRow[1] ?? null;

                    if (! $createSql) {
                        continue;
                    }

                    fwrite($handle, "-- Table structure for `{$escapedTable}`\n");
                    fwrite($handle, "DROP TABLE IF EXISTS `{$escapedTable}`;\n");
                    fwrite($handle, $createSql . ";\n\n");

                    $stmt = $pdo->query("SELECT * FROM `{$escapedTable}`");
                    $batch = [];
                    $columnsSql = null;

                    while (($record = $stmt->fetch(PDO::FETCH_ASSOC)) !== false) {
                        if ($columnsSql === null) {
                            $cols = array_map(
                                fn ($col) => '`' . str_replace('`', '``', (string) $col) . '`',
                                array_keys($record)
                            );
                            $columnsSql = implode(', ', $cols);
                        }

                        $values = array_map(function ($value) use ($pdo) {
                            if ($value === null) {
                                return 'NULL';
                            }

                            return $pdo->quote((string) $value);
                        }, array_values($record));

                        $batch[] = '(' . implode(', ', $values) . ')';

                        if (count($batch) >= 100) {
                            fwrite(
                                $handle,
                                "INSERT INTO `{$escapedTable}` ({$columnsSql}) VALUES\n"
                                . implode(",\n", $batch) . ";\n"
                            );
                            $batch = [];
                        }
                    }

                    if ($batch !== []) {
                        fwrite(
                            $handle,
                            "INSERT INTO `{$escapedTable}` ({$columnsSql}) VALUES\n"
                            . implode(",\n", $batch) . ";\n"
                        );
                    }

                    fwrite($handle, "\n");
                }

                fwrite($handle, "SET FOREIGN_KEY_CHECKS = 1;\n");
            } else {
                // Dukungan dasar SQLite (mis. environment pengujian)
                $tables = $pdo->query("SELECT name, sql FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%'")->fetchAll(PDO::FETCH_ASSOC);
                foreach ($tables as $tableInfo) {
                    $table = (string) $tableInfo['name'];
                    fwrite($handle, ($tableInfo['sql'] ?? '') . ";\n");
                    $stmt = $pdo->query('SELECT * FROM "' . str_replace('"', '""', $table) . '"');
                    while (($record = $stmt->fetch(PDO::FETCH_ASSOC)) !== false) {
                        $values = array_map(fn ($v) => $v === null ? 'NULL' : $pdo->quote((string) $v), array_values($record));
                        fwrite($handle, 'INSERT INTO "' . str_replace('"', '""', $table) . '" VALUES (' . implode(', ', $values) . ");\n");
                    }
                    fwrite($handle, "\n");
                }
            }
        } finally {
            fclose($handle);
        }
    }

    private function pruneOldBackups(string $backupDir, int $retentionDays): int
    {
        $cutoff = Carbon::now()->subDays($retentionDays)->getTimestamp();
        $deleted = 0;

        foreach (new \FilesystemIterator($backupDir) as $file) {
            if (! $file->isFile()) {
                continue;
            }

            $name = $file->getFilename();
            if (! preg_match('/^sentra_[0-9_]+\.sql(\.gz)?$/', $name)) {
                continue;
            }

            if ($file->getMTime() < $cutoff && @unlink($file->getPathname())) {
                $deleted++;
            }
        }

        return $deleted;
    }
}
