<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use Symfony\Component\Process\Process;
use ZipArchive;

class BackupRunCommand extends Command
{
    protected $signature = 'backup:run {--keep=7 : Number of recent backup archives to retain}';

    protected $description = 'Create a compressed archive of the database dump and public storage files with retention pruning.';

    public function handle(): int
    {
        $backupDir = storage_path('app/backups');
        File::ensureDirectoryExists($backupDir);

        $timestamp = now()->format('Y-m-d-His');
        $archivePath = $backupDir.DIRECTORY_SEPARATOR."nix-backup-{$timestamp}.zip";

        $zip = new ZipArchive;
        if ($zip->open($archivePath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            $this->error("Unable to create backup archive at {$archivePath}");

            return self::FAILURE;
        }

        $sqlDump = $this->createDatabaseSnapshot();
        $zip->addFromString('database/database.sql', $sqlDump);

        $publicStorage = storage_path('app/public');
        if (is_dir($publicStorage)) {
            $iterator = new RecursiveIteratorIterator(
                new RecursiveDirectoryIterator($publicStorage, RecursiveDirectoryIterator::SKIP_DOTS)
            );
            foreach ($iterator as $file) {
                if ($file->isFile()) {
                    $relative = str_replace('\\', '/', substr($file->getPathname(), strlen($publicStorage) + 1));
                    $zip->addFile($file->getPathname(), 'storage/public/'.$relative);
                }
            }
        }

        $zip->close();

        $keep = max(1, (int) $this->option('keep'));
        $this->pruneOldBackups($backupDir, $keep);

        $this->info("Backup created: {$archivePath}");

        return self::SUCCESS;
    }

    protected function createDatabaseSnapshot(): string
    {
        $connectionName = (string) config('database.default');
        $config = (array) config("database.connections.{$connectionName}", []);
        $driver = (string) ($config['driver'] ?? '');

        if ($driver === 'sqlite') {
            $dbPath = (string) ($config['database'] ?? '');
            if ($dbPath !== ':memory:' && $dbPath !== '' && is_file($dbPath)) {
                return (string) file_get_contents($dbPath);
            }
        }

        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            $process = new Process([
                'mysqldump',
                '--single-transaction',
                '--quick',
                '--host='.(string) ($config['host'] ?? '127.0.0.1'),
                '--port='.(string) ($config['port'] ?? '3306'),
                '--user='.(string) ($config['username'] ?? ''),
                '--password='.(string) ($config['password'] ?? ''),
                (string) ($config['database'] ?? ''),
            ]);
            $process->setTimeout(120);
            $process->run();
            if ($process->isSuccessful() && trim($process->getOutput()) !== '') {
                return $process->getOutput();
            }
        }

        // Portable SQL fallback via PDO/Schema for SQLite :memory: or environments without mysqldump.
        $lines = ["-- NIX eCommerce Database Snapshot ({$driver}) @ ".now()->toIso8601String()];
        $pdo = DB::connection()->getPdo();

        $tables = match ($driver) {
            'sqlite' => DB::select("SELECT name FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%'"),
            'mysql', 'mariadb' => DB::select('SHOW TABLES'),
            default => [],
        };

        foreach ($tables as $row) {
            $table = (string) array_values((array) $row)[0];
            $rows = DB::table($table)->get();
            $lines[] = "-- Table: {$table} (rows: {$rows->count()})";
            foreach ($rows as $item) {
                $cols = array_keys((array) $item);
                $vals = array_map(fn ($v) => $v === null ? 'NULL' : $pdo->quote((string) $v), array_values((array) $item));
                $lines[] = sprintf(
                    'INSERT INTO `%s` (`%s`) VALUES (%s);',
                    $table,
                    implode('`, `', $cols),
                    implode(', ', $vals)
                );
            }
        }

        return implode("\n", $lines)."\n";
    }

    protected function pruneOldBackups(string $backupDir, int $keep): void
    {
        $archives = glob($backupDir.DIRECTORY_SEPARATOR.'nix-backup-*.zip') ?: [];
        rsort($archives);

        foreach (array_slice($archives, $keep) as $stale) {
            @unlink($stale);
        }
    }
}
