<?php

use App\Models\User;
use Illuminate\Process\PendingProcess;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Sleep;

beforeEach(function () {
    Sleep::fake();

    // The developer's own Vite server and tools must not change the result.
    $this->sandbox = storage_path('framework/testing/live-'.getmypid());
    File::ensureDirectoryExists("{$this->sandbox}/.local/bin");
    $this->app->usePublicPath($this->sandbox);
    $this->originalHome = $_SERVER['HOME'] ?? null;
    $this->originalPath = getenv('PATH');
    $_SERVER['HOME'] = $this->sandbox;
    putenv('PATH=/nowhere');

    $server = stream_socket_server('tcp://127.0.0.1:0');
    $this->freePort = (int) str(stream_socket_get_name($server, false))->afterLast(':')->value();
    fclose($server);
});

afterEach(function () {
    $_SERVER['HOME'] = $this->originalHome;
    putenv("PATH={$this->originalPath}");
    File::deleteDirectory($this->sandbox);
});

function installCloudflared(string $home): void
{
    File::put("{$home}/.local/bin/cloudflared", '#!/bin/sh');
    File::chmod("{$home}/.local/bin/cloudflared", 0755);
}

test('the app is started behind the public address, with its errors hidden, and the phone gets a login code', function () {
    installCloudflared($this->sandbox);
    $user = User::factory()->forCompany()->create();
    Http::fakeSequence('cloudflare-dns.com/*')
        ->push(['Status' => 3])
        ->push(['Status' => 0, 'Answer' => [['data' => '192.0.2.1']]]);
    Process::fake([
        '*cloudflared*' => Process::describe()
            ->errorOutput('failed to request https://api.trycloudflare.com/tunnel, retrying')
            ->errorOutput('Visit it at https://quiet-river.trycloudflare.com')
            ->iterations(5),
        '*' => Process::describe()->iterations(2),
    ]);

    $this->artisan('rappelo:live', ['--port' => $this->freePort])
        ->expectsOutputToContain($user->email)
        ->expectsOutputToContain('https://quiet-river.trycloudflare.com')
        ->expectsOutputToContain('Cette adresse est publique')
        ->doesntExpectOutputToContain('pas encore active');

    Http::assertSentCount(2);
    foreach (['serve', 'queue:work', 'schedule:work'] as $command) {
        Process::assertRan(fn (PendingProcess $process): bool => in_array($command, (array) $process->command, true)
            && $process->environment === ['APP_URL' => 'https://quiet-river.trycloudflare.com', 'VAPID_SUBJECT' => 'https://quiet-river.trycloudflare.com', 'APP_DEBUG' => 'false']);
    }
});

test('the developer is warned when the address is slow to exist', function () {
    installCloudflared($this->sandbox);
    User::factory()->forCompany()->create();
    Http::fake(['cloudflare-dns.com/*' => Http::response(['Status' => 3])]);
    Process::fake([
        '*cloudflared*' => Process::describe()->errorOutput('https://quiet-river.trycloudflare.com')->iterations(5),
        '*' => Process::describe()->iterations(2),
    ]);

    $this->artisan('rappelo:live', ['--port' => $this->freePort])
        ->expectsOutputToContain('pas encore active')
        ->expectsOutputToContain('https://quiet-river.trycloudflare.com');
});

test('nothing is put online when something is missing', function (Closure $arrange, string $explanation) {
    Process::fake();
    installCloudflared($this->sandbox);
    User::factory()->forCompany()->create();
    $arrange->call($this);

    $this->artisan('rappelo:live', ['--port' => $this->freePort])
        ->expectsOutputToContain($explanation)
        ->assertFailed();

    Process::assertNothingRan();
})->with([
    'in production' => [fn () => $this->app->detectEnvironment(fn (): string => 'production'), 'réservée au développement'],
    'while Vite runs' => [fn () => File::put("{$this->sandbox}/hot", ''), 'composer run dev'],
    'without any artisan' => [fn () => User::query()->delete(), 'Aucun artisan trouvé'],
    'without cloudflared' => [fn () => File::delete("{$this->sandbox}/.local/bin/cloudflared"), 'Il manque cloudflared'],
]);

test('a tunnel that does not open stops everything', function () {
    installCloudflared($this->sandbox);
    User::factory()->forCompany()->create();
    Process::fake(['*cloudflared*' => Process::describe()->errorOutput('no network')->iterations(1), '*' => Process::result()]);

    $this->artisan('rappelo:live', ['--port' => $this->freePort])
        ->expectsOutputToContain('Le tunnel n\'a pas démarré')
        ->assertFailed();

    Process::assertDidntRun(fn (PendingProcess $process): bool => in_array('serve', (array) $process->command, true));
});
