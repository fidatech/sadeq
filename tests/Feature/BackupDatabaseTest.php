<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use PDO;
use Tests\TestCase;

/** The nightly copy holds the data, and only old copies are removed. */
class BackupDatabaseTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_copy_can_be_opened_and_old_ones_go(): void
    {
        if (DB::connection()->getDriverName() !== 'sqlite') {
            $this->markTestSkipped('The copy of SQLite is checked here.');
        }
        // VACUUM INTO needs to be outside a transaction, and the test runs in one
        DB::commit();
        $path = storage_path('framework/testing/backup-'.getmypid());
        $this->app->useStoragePath($path);
        try {
            File::ensureDirectoryExists($path.'/app/backups');
            touch($path.'/app/backups/db-old.sql.gz', now()->subDays(60)->getTimestamp());
            touch($path.'/app/backups/db-recent.sql.gz', now()->subDays(2)->getTimestamp());

            $this->artisan('backup:database')->assertSuccessful();

            $this->assertFileDoesNotExist($path.'/app/backups/db-old.sql.gz');
            $this->assertFileExists($path.'/app/backups/db-recent.sql.gz');
            $copies = glob($path.'/app/backups/db-*.sqlite.gz');
            $this->assertCount(1, $copies);
            file_put_contents($path.'/copy.sqlite', gzdecode(file_get_contents($copies[0])));
            $copy = new PDO('sqlite:'.$path.'/copy.sqlite');
            $this->assertSame(DB::table('migrations')->count(), (int) $copy->query('select count(*) from migrations')->fetchColumn());
        } finally {
            File::deleteDirectory($path);
            DB::beginTransaction();
        }
    }
}
