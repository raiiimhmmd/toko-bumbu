<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use PDO;

/**
 * FR-070: backup/restore tanpa mysqldump (berjalan di hosting tanpa SSH).
 * Format: satu perintah SQL per baris. Hanya data; struktur tabel dibuat oleh migration.
 */
class BackupService
{
    public const TABLES = [
        'users', 'categories', 'suppliers', 'products', 'sales', 'sale_items',
        'purchases', 'purchase_items', 'stock_movements', 'activity_logs',
    ];

    private const HEADER = '-- TOKO BUMBU BACKUP v1';

    public function dump(): string
    {
        $pdo = DB::connection()->getPdo();
        $out = [self::HEADER, '-- dibuat '.now()->toDateTimeString(), 'SET FOREIGN_KEY_CHECKS=0;'];

        foreach (self::TABLES as $table) {
            $out[] = "DELETE FROM `{$table}`;";
            DB::table($table)->orderBy('id')->chunk(500, function ($rows) use (&$out, $pdo, $table) {
                foreach ($rows as $row) {
                    $row = (array) $row;
                    $cols = implode('`, `', array_keys($row));
                    $vals = implode(', ', array_map(
                        fn ($v) => $v === null ? 'NULL' : $pdo->quote((string) $v),
                        array_values($row)
                    ));
                    $out[] = "INSERT INTO `{$table}` (`{$cols}`) VALUES ({$vals});";
                }
            });
        }

        $out[] = 'SET FOREIGN_KEY_CHECKS=1;';

        return implode("\n", $out)."\n";
    }

    public function restore(string $sql): int
    {
        $lines = preg_split('/\r\n|\r|\n/', trim($sql));

        if (($lines[0] ?? '') !== self::HEADER) {
            throw ValidationException::withMessages(['file' => 'File ini bukan hasil backup dari aplikasi Toko Bumbu.']);
        }

        $tables = implode('|', self::TABLES);
        $allowed = '/^(SET FOREIGN_KEY_CHECKS=[01];|DELETE FROM `('.$tables.')`;|INSERT INTO `('.$tables.')` \(.+\) VALUES \(.*\);)$/s';

        $statements = [];
        foreach ($lines as $line) {
            if ($line === '' || str_starts_with($line, '--')) {
                continue;
            }
            if (! preg_match($allowed, $line)) {
                throw ValidationException::withMessages(['file' => 'File backup berisi perintah yang tidak dikenali. Restore dibatalkan.']);
            }
            $statements[] = $line;
        }

        DB::connection()->getPdo()->setAttribute(PDO::ATTR_EMULATE_PREPARES, true);

        DB::transaction(function () use ($statements) {
            foreach ($statements as $sql) {
                DB::unprepared($sql);
            }
        });

        return count($statements);
    }
}
