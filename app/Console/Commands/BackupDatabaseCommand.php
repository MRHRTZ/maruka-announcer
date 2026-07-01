<?php

namespace App\Console\Commands;

use DateTimeInterface;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class BackupDatabaseCommand extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'db:backup
        {filename? : Nama file backup .sql}
        {--path=backups : Folder tujuan relatif terhadap storage/app}
        {--force : Paksa pakai nama backup.sql dan timpa file lama}';

    /**
     * The console command description.
     */
    protected $description = 'Backup database aktif ke file SQL';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $connection = DB::connection();
        $driver = $connection->getDriverName();

        if (! in_array($driver, ['mysql', 'mariadb'], true)) {
            $this->error("Command ini hanya mendukung MySQL/MariaDB. Driver aktif saat ini: {$driver}");

            return self::FAILURE;
        }

        $database = $connection->getDatabaseName();
        $fileName = (string) ($this->argument('filename') ?: ('backup-' . now()->format('Ymd-His') . '.sql'));

        if (! str_ends_with(strtolower($fileName), '.sql')) {
            $fileName .= '.sql';
        }

        if ($this->option('force')) {
            $fileName = 'backup.sql';
        }

        $relativePath = trim((string) $this->option('path'), "\\/");
        $directory = storage_path('app' . DIRECTORY_SEPARATOR . $relativePath);

        if (! is_dir($directory) && ! mkdir($directory, 0777, true) && ! is_dir($directory)) {
            throw new RuntimeException("Tidak bisa membuat folder backup: {$directory}");
        }

        $fullPath = $directory . DIRECTORY_SEPARATOR . $fileName;
        $sql = $this->buildDump($connection, $database);

        file_put_contents($fullPath, $sql);

        if ($this->option('force')) {
            $this->info("Backup database berhasil diperbarui: {$fullPath}");
        } else {
            $this->info("Backup database berhasil dibuat: {$fullPath}");
        }

        return self::SUCCESS;
    }

    /**
     * Build SQL dump for the current database.
     */
    protected function buildDump($connection, string $database): string
    {
        $pdo = $connection->getPdo();

        $tables = collect(DB::select(
            'SELECT TABLE_NAME AS table_name
             FROM information_schema.tables
             WHERE table_schema = ? AND table_type = ?
             ORDER BY TABLE_NAME',
            [$database, 'BASE TABLE']
        ))->pluck('table_name')->all();

        $lines = [
            '-- --------------------------------------------------------',
            '-- Database backup',
            '-- Database : ' . $database,
            '-- Generated: ' . now()->toDateTimeString(),
            '-- Driver   : ' . $connection->getDriverName(),
            '-- --------------------------------------------------------',
            '',
            'SET NAMES utf8mb4;',
            'SET FOREIGN_KEY_CHECKS = 0;',
            '',
        ];

        foreach ($tables as $table) {
            $tableName = $this->quoteIdentifier($table);

            $lines[] = 'DROP TABLE IF EXISTS ' . $tableName . ';';

            $createTable = DB::selectOne('SHOW CREATE TABLE ' . $tableName);
            $createTableArray = (array) $createTable;
            $createSql = $createTableArray['Create Table']
                ?? $createTableArray['Create View']
                ?? (array_values($createTableArray)[1] ?? null);

            if (! is_string($createSql) || $createSql === '') {
                throw new RuntimeException("Gagal mengambil struktur tabel: {$table}");
            }

            $lines[] = $createSql . ';';
            $lines[] = '';

            $columns = $connection->getSchemaBuilder()->getColumnListing($table);

            if ($columns === []) {
                continue;
            }

            $columnList = implode(', ', array_map([$this, 'quoteIdentifier'], $columns));

            foreach ($connection->table($table)->cursor() as $row) {
                $rowArray = (array) $row;
                $values = [];

                foreach ($columns as $column) {
                    $values[] = $this->formatValue($rowArray[$column] ?? null, $pdo);
                }

                $lines[] = 'INSERT INTO ' . $tableName . ' (' . $columnList . ') VALUES (' . implode(', ', $values) . ');';
            }

            $lines[] = '';
        }

        $lines[] = 'SET FOREIGN_KEY_CHECKS = 1;' . PHP_EOL;

        return implode(PHP_EOL, $lines);
    }

    /**
     * Quote a MySQL identifier safely.
     */
    protected function quoteIdentifier(string $value): string
    {
        return '`' . str_replace('`', '``', $value) . '`';
    }

    /**
     * Format a value so it can be written as valid SQL.
     */
    protected function formatValue(mixed $value, $pdo): string
    {
        if ($value === null) {
            return 'NULL';
        }

        if ($value instanceof DateTimeInterface) {
            return $pdo->quote($value->format('Y-m-d H:i:s'));
        }

        if (is_bool($value)) {
            return $value ? '1' : '0';
        }

        if (is_resource($value)) {
            $value = stream_get_contents($value);
        }

        if (is_int($value) || is_float($value)) {
            return (string) $value;
        }

        return $pdo->quote((string) $value);
    }
}