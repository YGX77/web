<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use ZipArchive;

/**
 * Creates storage/app/private/backups/backup-YYYYmmdd-His.zip containing a database dump and the
 * uploaded files, then keeps only the newest N archives (config lms.backup.keep).
 */
class BackupCommand extends Command
{
    protected $signature = 'lms:backup {--no-files : Skip uploaded files}';

    protected $description = 'Back up the database and uploaded files';

    public function handle(): int
    {
        $disk = Storage::disk(config('lms.backup.disk'));
        $disk->makeDirectory('backups');
        $tmp = storage_path('app/backup-tmp-'.uniqid());
        @mkdir($tmp, 0700, true);

        $dump = $this->dumpDatabase($tmp);
        if (! $dump) {
            $this->error('تعذر تصدير قاعدة البيانات.');

            return self::FAILURE;
        }

        $name = 'backups/backup-'.now()->format('Ymd-His').'.zip';
        $zipPath = $tmp.'/archive.zip';
        $zip = new ZipArchive;
        $zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        $zip->addFile($dump, basename($dump));
        if (! $this->option('no-files')) {
            foreach ([storage_path('app/public') => 'files/public', storage_path('app/private') => 'files/private'] as $dir => $prefix) {
                if (! is_dir($dir)) {
                    continue;
                }
                $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS));
                foreach ($it as $file) {
                    $relative = substr($file->getPathname(), strlen($dir) + 1);
                    if (str_starts_with($relative, 'backups') || str_starts_with($relative, 'backup-tmp')) {
                        continue;
                    }
                    $zip->addFile($file->getPathname(), $prefix.'/'.$relative);
                }
            }
        }
        $zip->close();

        $disk->put($name, fopen($zipPath, 'r'));
        array_map('unlink', glob($tmp.'/*'));
        @rmdir($tmp);

        $files = collect($disk->files('backups'))->sortDesc()->values();
        $files->slice((int) config('lms.backup.keep'))->each(fn ($f) => $disk->delete($f));

        $this->info('تم إنشاء النسخة الاحتياطية: '.basename($name));

        return self::SUCCESS;
    }

    private function dumpDatabase(string $dir): ?string
    {
        $connection = config('database.default');
        $config = config("database.connections.$connection");

        if ($config['driver'] === 'sqlite') {
            $target = $dir.'/database.sqlite';

            return copy($config['database'], $target) ? $target : null;
        }

        if (in_array($config['driver'], ['mysql', 'mariadb'], true)) {
            $target = $dir.'/database.sql';
            $result = Process::env(['MYSQL_PWD' => (string) $config['password']])->timeout(600)->run([
                'mysqldump', '--single-transaction', '--quick', '--no-tablespaces',
                '-h', $config['host'], '-P', (string) $config['port'], '-u', $config['username'],
                $config['database'], '--result-file='.$target,
            ]);

            return $result->successful() ? $target : null;
        }

        $this->warn('Unsupported driver for backup: '.$config['driver']);

        return null;
    }
}
