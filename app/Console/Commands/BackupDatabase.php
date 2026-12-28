<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use PDO;
use RuntimeException;

/**
 * A copy of the whole database, every night, under storage/app/backups (never reachable from the web,
 * and kept when the system is updated). Written by PHP itself: nothing has to be installed on the server.
 *
 * To put a copy back into an empty database:  gunzip -c FILE.sql.gz | mysql DATABASE
 */
class BackupDatabase extends Command
{
    protected $signature = 'backup:database {--keep=14 : days a copy is kept}';

    protected $description = 'Save a compressed copy of the database and remove the old copies';

    public function handle(): int
    {
        $dir = storage_path('app/backups');
        if (! is_dir($dir) && ! mkdir($dir, 0700, true) && ! is_dir($dir)) {
            throw new RuntimeException('The backup folder cannot be made: '.$dir);
        }
        $sqlite = DB::connection()->getDriverName() === 'sqlite';
        $file = $dir.'/db-'.now()->format('Ymd-His').($sqlite ? '.sqlite' : '.sql').'.gz';

        // written under another name first, so a copy that stopped half way is never taken for a whole one
        $part = $file.'.part';
        $old = umask(0077);
        try {
            $sqlite ? $this->copySqlite($part) : $this->dump(DB::connection()->getPdo(), $part);
            if (! rename($part, $file)) {
                throw new RuntimeException('The backup could not be kept: '.$file);
            }
        } finally {
            umask($old);
            @unlink($part);
        }

        // only after a new copy is there are old ones removed
        $limit = now()->subDays(max(1, (int) $this->option('keep')))->getTimestamp();
        foreach (glob($dir.'/db-*.gz') ?: [] as $copy) {
            if ($copy !== $file && filemtime($copy) < $limit) {
                @unlink($copy);
            }
        }
        $this->info('Saved '.basename($file).' ('.number_format(filesize($file) / 1024, 1).' KB)');

        return self::SUCCESS;
    }

    private function copySqlite(string $to): void
    {
        $copy = $to.'.db';
        @unlink($copy);
        DB::statement('VACUUM INTO '.DB::connection()->getPdo()->quote($copy));
        try {
            $this->write($to, function (callable $write) use ($copy) {
                $in = fopen($copy, 'rb');
                while (! feof($in)) {
                    $write((string) fread($in, 1 << 20));
                }
                fclose($in);
            });
        } finally {
            @unlink($copy);
        }
    }

    private function dump(PDO $pdo, string $to): void
    {
        $buffered = class_exists(\Pdo\Mysql::class) ? \Pdo\Mysql::ATTR_USE_BUFFERED_QUERY : PDO::MYSQL_ATTR_USE_BUFFERED_QUERY;
        // everything is read as it was at one moment, while people go on working
        $pdo->exec('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ');
        $pdo->exec('START TRANSACTION WITH CONSISTENT SNAPSHOT');
        try {
            $this->write($to, function (callable $write) use ($pdo, $buffered) {
                $write("SET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\nSET SQL_MODE='NO_AUTO_VALUE_ON_ZERO';\n");
                $name = fn (string $n) => '`'.str_replace('`', '``', $n).'`';
                $tables = $pdo->query("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'")->fetchAll(PDO::FETCH_NUM);
                foreach ($tables as [$table]) {
                    $create = $pdo->query('SHOW CREATE TABLE '.$name($table))->fetch(PDO::FETCH_NUM)[1];
                    $write('DROP TABLE IF EXISTS '.$name($table).";\n".$create.";\n");
                    // calculated columns are made by the database again, never written
                    $columns = [];
                    foreach ($pdo->query('SHOW COLUMNS FROM '.$name($table))->fetchAll(PDO::FETCH_ASSOC) as $column) {
                        if (! str_contains(strtoupper((string) $column['Extra']), ' GENERATED')) {
                            $columns[] = $name($column['Field']);
                        }
                    }
                    $list = implode(',', $columns);
                    $batch = [];
                    // row by row from the server, so a large table does not fill the memory
                    $pdo->setAttribute($buffered, false);
                    $rows = $pdo->query("SELECT $list FROM ".$name($table), PDO::FETCH_NUM);
                    foreach ($rows as $row) {
                        $batch[] = '('.implode(',', array_map(fn ($v) => $v === null ? 'NULL' : $pdo->quote((string) $v), $row)).')';
                        if (count($batch) === 200) {
                            $write('INSERT INTO '.$name($table)." ($list) VALUES ".implode(',', $batch).";\n");
                            $batch = [];
                        }
                    }
                    $rows->closeCursor();
                    $pdo->setAttribute($buffered, true);
                    if ($batch) {
                        $write('INSERT INTO '.$name($table)." ($list) VALUES ".implode(',', $batch).";\n");
                    }
                }
                $write("SET FOREIGN_KEY_CHECKS=1;\n");
            });
        } finally {
            $rows = null;
            $pdo->setAttribute($buffered, true);
            $pdo->exec('ROLLBACK');
        }
    }

    private function write(string $to, callable $body): void
    {
        $out = gzopen($to, 'wb6');
        if (! $out) {
            throw new RuntimeException('The backup cannot be written: '.$to);
        }
        try {
            $body(function (string $text) use ($out) {
                if ($text !== '' && gzwrite($out, $text) !== strlen($text)) {
                    throw new RuntimeException('The backup could not be written: is the disk full?');
                }
            });
        } finally {
            gzclose($out);
        }
    }
}
