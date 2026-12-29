<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

#[Signature('rappelo:backup')]
#[Description('Save a compressed copy of the SQLite database, and delete the old copies')]
class BackupDatabase extends Command
{
    public const CACHE_KEY = 'rappelo-heartbeat:backup';

    private const FOLDER = 'backups';

    public function handle(): int
    {
        if (DB::connection()->getDriverName() !== 'sqlite') {
            $this->error('Cette commande sauvegarde SQLite. Pour une autre base, utilisez la sauvegarde de votre hébergeur.');

            return self::FAILURE;
        }

        $temporaryFile = storage_path('framework/cache/backup-'.uniqid().'.sqlite');
        $name = self::FOLDER.'/rappelo-'.now()->format('Y-m-d-His').'.sqlite.gz';

        try {
            // A consistent copy, even while the app writes.
            DB::statement('VACUUM INTO ?', [$temporaryFile]);
            chmod($temporaryFile, 0600);
            $this->store($temporaryFile, $name);
        } finally {
            File::delete($temporaryFile);
        }

        $this->deleteOldCopies();
        Cache::forever(self::CACHE_KEY, now()->getTimestamp());
        $this->info("Sauvegarde : {$name}");

        return self::SUCCESS;
    }

    private function store(string $file, string $name): void
    {
        $compressed = $file.'.gz';

        try {
            $source = fopen($file, 'rb') ?: throw new RuntimeException('The database copy cannot be read.');
            $target = gzopen($compressed, 'wb6') ?: throw new RuntimeException('The backup cannot be written.');
            stream_copy_to_stream($source, $target);
            fclose($source);
            gzclose($target);

            $stream = fopen($compressed, 'rb') ?: throw new RuntimeException('The backup cannot be read.');
            Storage::disk(config('rappelo.backup.disk'))->writeStream($name, $stream, ['visibility' => 'private'])
                ?: throw new RuntimeException('The backup could not be stored.');
        } finally {
            File::delete($compressed);
        }
    }

    private function deleteOldCopies(): void
    {
        $disk = Storage::disk(config('rappelo.backup.disk'));
        $limit = now()->subDays(config('rappelo.backup.keep_days'))->getTimestamp();

        foreach ($disk->files(self::FOLDER) as $file) {
            if (str_ends_with($file, '.sqlite.gz') && $disk->lastModified($file) < $limit) {
                $disk->delete($file);
            }
        }
    }
}
