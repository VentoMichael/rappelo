<?php

use App\Console\Commands\BackupDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * SQLite refuses to copy a database inside the transaction of a test, so the
 * command works on a small database of its own.
 */
beforeEach(function () {
    Storage::fake('local');
    $this->file = tempnam(sys_get_temp_dir(), 'rappelo');
    Config::set('database.connections.backup_source', ['driver' => 'sqlite', 'database' => $this->file, 'prefix' => '']);
    $this->defaultConnection = DB::getDefaultConnection();
    DB::connection('backup_source')->statement('create table companies (name text)');
    DB::connection('backup_source')->table('companies')->insert(['name' => 'Plomberie Dupont']);
    DB::setDefaultConnection('backup_source');
});

afterEach(function () {
    DB::setDefaultConnection($this->defaultConnection);
    DB::purge('backup_source');
    unlink($this->file);
});

test('the backup can be restored', function () {
    $this->artisan('rappelo:backup')->assertSuccessful();

    [$backup] = Storage::disk('local')->files('backups');
    $restored = tempnam(sys_get_temp_dir(), 'rappelo');
    file_put_contents($restored, gzdecode(Storage::disk('local')->get($backup)));

    expect((new PDO("sqlite:{$restored}"))->query('select name from companies')->fetchColumn())->toBe('Plomberie Dupont')
        ->and(Cache::get(BackupDatabase::CACHE_KEY))->toBeInt();
    unlink($restored);
});

test('old backups are deleted, other files stay', function () {
    $disk = Storage::disk('local');

    foreach (['backups/rappelo-old.sqlite.gz', 'backups/notes.txt'] as $file) {
        $disk->put($file, 'x');
        touch($disk->path($file), now()->subDays(config('rappelo.backup.keep_days') + 1)->getTimestamp());
    }

    $this->artisan('rappelo:backup')->assertSuccessful();

    $disk->assertMissing('backups/rappelo-old.sqlite.gz');
    $disk->assertExists('backups/notes.txt');
    expect($disk->files('backups'))->toHaveCount(2);
});
