<?php

namespace App\Http\Controllers;

use App\Models\LogAktivitas;
use Illuminate\Support\Facades\DB;
use PDO;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DatabaseBackupController extends Controller
{
    public function download(): StreamedResponse
    {
        if (! auth()->user()?->isAdmin() || auth()->user()?->isDokter()) {
            abort(403, 'Akses ditolak. Hanya Administrator yang berhak mengunduh backup database.');
        }

        $fileName = 'Backup_Database_PKM_Kalijudan_'.now()->format('Ymd_His').'.sql';

        LogAktivitas::catat('BACKUP_DATABASE', "Mengunduh backup database ({$fileName}).");

        return response()->streamDownload(function (): void {
            if (function_exists('set_time_limit')) {
                @set_time_limit(0);
            }

            $connection = DB::connection();
            $driver = $connection->getDriverName();
            $pdo = $connection->getPdo();

            echo "-- Backup Database Aplikasi SERABI (Sistem Informasi Pasien Rujuk Balik)\n";
            echo '-- Waktu: '.now()->format('Y-m-d H:i:s')."\n";
            echo "-- Driver: {$driver}\n\n";

            if ($driver === 'sqlite') {
                $this->dumpSqlite($pdo);

                return;
            }

            $this->dumpMysql($pdo);
        }, $fileName, [
            'Content-Type' => 'application/sql; charset=UTF-8',
        ]);
    }

    private function dumpMysql(PDO $pdo): void
    {
        echo "SET SQL_MODE = \"NO_AUTO_VALUE_ON_ZERO\";\n";
        echo "SET FOREIGN_KEY_CHECKS = 0;\n";
        echo "START TRANSACTION;\n\n";

        $tables = $pdo->query("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'")->fetchAll(PDO::FETCH_COLUMN);

        foreach ($tables as $table) {
            $escapedTable = str_replace('`', '``', (string) $table);
            $createRow = $pdo->query("SHOW CREATE TABLE `{$escapedTable}`")->fetch(PDO::FETCH_NUM);
            $createSql = $createRow[1] ?? null;

            if (! $createSql) {
                continue;
            }

            echo "-- --------------------------------------------------------\n";
            echo "-- Struktur tabel `{$escapedTable}`\n";
            echo "-- --------------------------------------------------------\n\n";
            echo "DROP TABLE IF EXISTS `{$escapedTable}`;\n";
            echo $createSql.";\n\n";

            $this->streamTableInserts($pdo, $escapedTable, '`');
        }

        echo "COMMIT;\n";
        echo "SET FOREIGN_KEY_CHECKS = 1;\n";
    }

    private function dumpSqlite(PDO $pdo): void
    {
        echo "PRAGMA foreign_keys = OFF;\n";
        echo "BEGIN TRANSACTION;\n\n";

        $tables = $pdo->query("SELECT name, sql FROM sqlite_master WHERE type = 'table' AND name NOT LIKE 'sqlite_%' ORDER BY name")
            ->fetchAll(PDO::FETCH_ASSOC);

        foreach ($tables as $tableInfo) {
            $table = (string) ($tableInfo['name'] ?? '');
            $createSql = (string) ($tableInfo['sql'] ?? '');
            if ($table === '' || $createSql === '') {
                continue;
            }

            $escapedTable = str_replace('"', '""', $table);
            echo "-- Struktur tabel \"{$escapedTable}\"\n";
            echo "DROP TABLE IF EXISTS \"{$escapedTable}\";\n";
            echo $createSql.";\n\n";

            $this->streamTableInserts($pdo, $escapedTable, '"');
        }

        echo "COMMIT;\n";
        echo "PRAGMA foreign_keys = ON;\n";
    }

    private function streamTableInserts(PDO $pdo, string $table, string $quote): void
    {
        $stmt = $pdo->query("SELECT * FROM {$quote}{$table}{$quote}");
        if (! $stmt) {
            return;
        }

        $batch = [];
        $columnsSql = null;

        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            if ($columnsSql === null) {
                $cols = array_map(
                    fn (string $col): string => $quote.str_replace($quote, $quote.$quote, $col).$quote,
                    array_keys($row)
                );
                $columnsSql = implode(', ', $cols);
            }

            $values = array_map(function (mixed $val) use ($pdo): string {
                if ($val === null) {
                    return 'NULL';
                }
                if (is_bool($val)) {
                    return $val ? '1' : '0';
                }
                if (is_int($val) || is_float($val)) {
                    return (string) $val;
                }

                return $pdo->quote((string) $val);
            }, array_values($row));

            $batch[] = '('.implode(', ', $values).')';

            if (count($batch) >= 100) {
                echo "INSERT INTO {$quote}{$table}{$quote} ({$columnsSql}) VALUES\n".implode(",\n", $batch).";\n\n";
                $batch = [];
            }
        }

        if ($batch !== [] && $columnsSql !== null) {
            echo "INSERT INTO {$quote}{$table}{$quote} ({$columnsSql}) VALUES\n".implode(",\n", $batch).";\n\n";
        }
    }
}
