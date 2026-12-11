<?php

namespace Tests\Feature;

use Carbon\Carbon;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Process\PendingProcess;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use RuntimeException;
use Tests\TestCase;

class BackupDatabaseTest extends TestCase
{
    private string $directory;

    private string $sql = "CREATE TABLE exemplo (id INT);\nINSERT INTO exemplo VALUES (1);\n";

    private int $dumpExitCode = 0;

    private int $uploadExitCode = 0;

    private int $cleanupExitCode = 0;

    protected function setUp(): void
    {
        parent::setUp();

        $this->directory = storage_path('framework/testing/backup-'.bin2hex(random_bytes(8)));
        File::ensureDirectoryExists($this->directory);

        config([
            'database.default' => 'backup_test',
            'database.connections.backup_test' => [
                'driver' => 'mysql',
                'host' => 'localhost',
                'port' => '3307',
                'database' => 'sre_test',
                'username' => 'backup_user',
                'password' => 'secret-for-tests',
                'charset' => 'utf8mb4',
                'unix_socket' => '',
            ],
            'backup.path' => $this->directory,
            'backup.mysqldump' => 'mysqldump',
            'backup.timeout' => 3600,
            'backup.keep_days' => 28,
            'backup.rclone.binary' => 'rclone',
            'backup.rclone.config' => $this->directory.'/rclone config.conf',
            'backup.rclone.remote' => 'gdrive:backups',
            'backup.rclone.drive_folder_id' => '1yWugUqdrQT6ilylQ7SYXy8i_8msQHV14',
            'backup.rclone.keep_days' => 0,
        ]);

        Process::preventStrayProcesses();
        Process::fake(function (PendingProcess $process) {
            if ($process->command[0] === 'mysqldump') {
                foreach ($process->command as $argument) {
                    if (str_starts_with($argument, '--result-file=')) {
                        File::put(substr($argument, strlen('--result-file=')), $this->sql);
                    }
                }

                return Process::result(exitCode: $this->dumpExitCode, errorOutput: 'dump error');
            }

            return Process::result(
                exitCode: $process->command[1] === 'copy' ? $this->uploadExitCode : $this->cleanupExitCode,
                errorOutput: 'rclone error',
            );
        });
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        if (isset($this->directory) && is_dir($this->directory)) {
            File::delete(File::glob($this->directory.DIRECTORY_SEPARATOR.'*'));
            rmdir($this->directory);
        }

        parent::tearDown();
    }

    public function test_dump_is_compressed_and_uploaded_to_the_requested_drive_folder(): void
    {
        $this->sql = str_repeat($this->sql, 40000);

        $this->artisan('db:backup')->assertSuccessful();

        $files = File::glob($this->directory.DIRECTORY_SEPARATOR.'*.sql.gz');
        $this->assertCount(1, $files);
        $this->assertSame($this->sql, gzdecode(File::get($files[0])));
        $this->assertSame([], File::glob($this->directory.DIRECTORY_SEPARATOR.'*.part'));

        Process::assertRan(fn (PendingProcess $process) => $process->command === [
            'rclone', 'copy', $files[0], 'gdrive:backups',
            '--config='.$this->directory.'/rclone config.conf',
            '--drive-root-folder-id=1yWugUqdrQT6ilylQ7SYXy8i_8msQHV14',
        ]);
        Process::assertRan(fn (PendingProcess $process) => $process->command[0] === 'mysqldump'
            && $process->environment['MYSQL_PWD'] === 'secret-for-tests'
            && ! str_contains(implode(' ', $process->command), 'secret-for-tests')
            && in_array('--port=3307', $process->command, true)
            && in_array('--single-transaction', $process->command, true)
            && $process->timeout === 3600);
        Process::assertNotRan(fn (PendingProcess $process) => $process->command[1] === 'delete');
    }

    public function test_local_only_backup_does_not_require_rclone_configuration(): void
    {
        config(['backup.rclone.remote' => null]);

        $this->artisan('db:backup', ['--no-upload' => true])->assertSuccessful();

        $this->assertCount(1, File::glob($this->directory.'/*.sql.gz'));
        Process::assertNotRan(fn (PendingProcess $process) => $process->command[0] === 'rclone');
    }

    public function test_missing_remote_fails_before_creating_a_dump(): void
    {
        config(['backup.rclone.remote' => null]);

        $this->artisan('db:backup')->assertFailed();

        Process::assertNothingRan();
        $this->assertSame([], File::files($this->directory));
    }

    public function test_unsupported_database_fails_without_starting_processes(): void
    {
        config(['database.connections.backup_test.driver' => 'sqlite']);

        $this->artisan('db:backup')->assertFailed();

        Process::assertNothingRan();
    }

    public function test_failed_dump_removes_partial_files_and_preserves_previous_backups(): void
    {
        $oldDump = $this->createOldDump();
        $this->dumpExitCode = 1;

        $this->artisan('db:backup')->assertFailed();

        $this->assertFileExists($oldDump);
        $this->assertCount(1, File::files($this->directory));
        Process::assertNotRan(fn (PendingProcess $process) => $process->command[0] === 'rclone');
    }

    public function test_empty_dump_is_not_uploaded(): void
    {
        $this->sql = '';

        $this->artisan('db:backup')->assertFailed();

        $this->assertSame([], File::files($this->directory));
        Process::assertNotRan(fn (PendingProcess $process) => $process->command[0] === 'rclone');
    }

    public function test_process_exception_cleans_up_temporary_files(): void
    {
        Process::fake(fn () => throw new RuntimeException('Process unavailable'));

        $this->artisan('db:backup')->assertFailed();

        $this->assertSame([], File::files($this->directory));
    }

    public function test_upload_failure_preserves_new_and_old_backups_without_remote_cleanup(): void
    {
        $oldDump = $this->createOldDump();
        $this->uploadExitCode = 1;
        config(['backup.rclone.keep_days' => 90]);

        $this->artisan('db:backup')->assertFailed();

        $this->assertFileExists($oldDump);
        $this->assertCount(2, File::glob($this->directory.'/*.sql.gz'));
        Process::assertNotRan(fn (PendingProcess $process) => $process->command[1] === 'delete');
    }

    public function test_local_retention_removes_only_expired_dumps_after_success(): void
    {
        $oldDump = $this->createOldDump();
        $unrelated = $this->directory.'/notes.txt';
        File::put($unrelated, 'keep');
        touch($unrelated, now()->subDays(40)->getTimestamp());
        $recentDump = $this->directory.'/sre-recent.sql.gz';
        File::put($recentDump, gzencode('recent'));

        $this->artisan('db:backup')->assertSuccessful();

        $this->assertFileDoesNotExist($oldDump);
        $this->assertFileExists($unrelated);
        $this->assertFileExists($recentDump);
        $this->assertCount(2, File::glob($this->directory.'/*.sql.gz'));
    }

    public function test_zero_retention_keeps_all_backups(): void
    {
        $oldDump = $this->createOldDump();
        config(['backup.keep_days' => 0]);

        $this->artisan('db:backup')->assertSuccessful();

        $this->assertFileExists($oldDump);
        Process::assertNotRan(fn (PendingProcess $process) => $process->command[1] === 'delete');
    }

    public function test_remote_retention_uses_the_same_folder_and_config_and_limits_deletion(): void
    {
        config(['backup.rclone.keep_days' => 90]);

        $this->artisan('db:backup')->assertSuccessful();

        Process::assertRan(fn (PendingProcess $process) => $process->command === [
            'rclone', 'delete', 'gdrive:backups', '--min-age=90d',
            '--include=/sre-*.sql.gz', '--max-depth=1',
            '--config='.$this->directory.'/rclone config.conf',
            '--drive-root-folder-id=1yWugUqdrQT6ilylQ7SYXy8i_8msQHV14',
        ]);
    }

    public function test_remote_cleanup_failure_is_reported_and_keeps_local_copies(): void
    {
        $oldDump = $this->createOldDump();
        config(['backup.rclone.keep_days' => 90]);
        $this->cleanupExitCode = 1;

        $this->artisan('db:backup')->assertFailed();

        $this->assertFileExists($oldDump);
        $this->assertCount(2, File::glob($this->directory.'/*.sql.gz'));
    }

    public function test_database_url_is_used_instead_of_separate_connection_values(): void
    {
        config(['database.connections.backup_test.url' => 'mysql://url_user:url_password@db.example:3308/url_database']);

        $this->artisan('db:backup', ['--no-upload' => true])->assertSuccessful();

        Process::assertRan(fn (PendingProcess $process) => in_array('--host=db.example', $process->command, true)
            && in_array('--port=3308', $process->command, true)
            && in_array('--user=url_user', $process->command, true)
            && end($process->command) === 'url_database'
            && $process->environment['MYSQL_PWD'] === 'url_password');
    }

    public function test_mariadb_and_unix_socket_are_supported(): void
    {
        config([
            'database.connections.backup_test.driver' => 'mariadb',
            'database.connections.backup_test.unix_socket' => '/run/mysqld/mysqld.sock',
        ]);

        $this->artisan('db:backup', ['--no-upload' => true])->assertSuccessful();

        Process::assertRan(fn (PendingProcess $process) => in_array('--socket=/run/mysqld/mysqld.sock', $process->command, true)
            && ! in_array('--host=localhost', $process->command, true));
    }

    public function test_backups_started_in_the_same_second_have_distinct_names(): void
    {
        Carbon::setTestNow('2026-11-29 05:00:00');

        $this->artisan('db:backup', ['--no-upload' => true])->assertSuccessful();
        $this->artisan('db:backup', ['--no-upload' => true])->assertSuccessful();

        $this->assertCount(2, File::glob($this->directory.'/*.sql.gz'));
    }

    public function test_schedule_runs_only_on_sunday_at_two_in_fortaleza_when_enabled(): void
    {
        $schedule = $this->app->make(Schedule::class);
        $event = collect($schedule->events())->first(fn ($event) => str_contains($event->command ?? '', 'db:backup'));

        $this->assertNotNull($event);
        $this->assertSame('America/Fortaleza', $event->timezone);
        $this->assertTrue($event->withoutOverlapping);

        Carbon::setTestNow(Carbon::parse('2026-11-29 05:00:00', 'UTC'));
        $this->assertTrue($event->isDue($this->app));

        Carbon::setTestNow(Carbon::parse('2026-11-28 05:00:00', 'UTC'));
        $this->assertFalse($event->isDue($this->app));

        Carbon::setTestNow(Carbon::parse('2026-11-29 04:00:00', 'UTC'));
        $this->assertFalse($event->isDue($this->app));

        config(['backup.enabled' => false]);
        $this->assertFalse($event->filtersPass($this->app));

        config(['backup.enabled' => true]);
        $this->assertTrue($event->filtersPass($this->app));
    }

    private function createOldDump(): string
    {
        $path = $this->directory.'/sre-old.sql.gz';
        File::put($path, gzencode('previous backup'));
        touch($path, now()->subDays(40)->getTimestamp());

        return $path;
    }
}
