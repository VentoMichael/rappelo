<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\Sms\SmsManager;
use App\Support\MagicLink;
use BaconQrCode\Renderer\PlainTextRenderer;
use BaconQrCode\Writer;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Process\FakeInvokedProcess;
use Illuminate\Process\InvokedProcess;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Sleep;
use Symfony\Component\Process\ExecutableFinder;

/**
 * SMS links and phone notifications need an https address that a phone can
 * open. This starts everything behind a temporary Cloudflare tunnel, and shows
 * a QR code that signs the phone in.
 */
#[Signature('rappelo:live {--port=8010 : Local port} {--email= : Artisan to sign in as (default: the first one)}')]
#[Description('Open this development app on your phone: public https address, server, queue and scheduler')]
class LiveTest extends Command
{
    private const TUNNEL_TIMEOUT_SECONDS = 40;

    private const DNS_ATTEMPTS = 60;

    private const SECONDS_BETWEEN_DNS_ATTEMPTS = 3;

    private bool $shouldStop = false;

    public function handle(SmsManager $sms): int
    {
        $port = (int) $this->option('port');
        $cloudflared = (new ExecutableFinder)->find('cloudflared', extraDirs: [$_SERVER['HOME'].'/.local/bin']);
        $user = $this->artisanUser();

        $problem = match (true) {
            app()->isProduction() => 'Cette commande est réservée au développement.',
            app()->configurationIsCached() => 'La configuration est en cache. Lancez d\'abord : php artisan config:clear',
            file_exists(public_path('hot')) || $this->isPortTaken($port) => "« composer run dev » (ou un autre programme) utilise déjà le port {$port}. Arrêtez-le avec Ctrl+C, puis relancez cette commande.",
            default => null,
        };

        if ($problem !== null) {
            $this->components->error($problem);

            return self::FAILURE;
        }

        if ($user === null) {
            $this->components->error('Aucun artisan trouvé. Vérifiez --email, ou créez les données de démo.');

            return self::FAILURE;
        }

        if ($cloudflared === null) {
            $this->components->error('Il manque cloudflared (gratuit, sans compte). Installez-le, puis relancez la commande :');
            $this->line('mkdir -p ~/.local/bin && curl -L https://github.com/cloudflare/cloudflared/releases/latest/download/cloudflared-linux-amd64 -o ~/.local/bin/cloudflared && chmod +x ~/.local/bin/cloudflared');

            return self::FAILURE;
        }

        $this->components->task('Préparation des pages', fn (): bool => Process::timeout(120)->run(['npm', 'run', 'build'])->successful());

        $tunnel = Process::forever()->start([$cloudflared, 'tunnel', '--no-autoupdate', '--url', "http://localhost:{$port}"]);
        $url = $this->waitForUrl($tunnel);

        if ($url === null) {
            $tunnel->stop();
            $this->components->error('Le tunnel n\'a pas démarré. Vérifiez votre connexion et réessayez.');

            return self::FAILURE;
        }

        $isOnline = false;
        $this->components->task('Mise en ligne de l\'adresse (jusqu\'à 3 minutes)', function () use ($url, &$isOnline): bool {
            return $isOnline = $this->waitUntilOnline($url);
        });

        if (! $isOnline) {
            $this->components->warn('L\'adresse n\'est pas encore active. Si votre téléphone affiche « site inaccessible », attendez une minute et rechargez la page.');
        }

        // Errors must not show the content of .env on a public address.
        $environment = ['APP_URL' => $url, 'VAPID_SUBJECT' => $url, 'APP_DEBUG' => 'false'];
        $artisan = fn (string ...$arguments): InvokedProcess|FakeInvokedProcess => Process::forever()
            ->env($environment)
            ->start([PHP_BINARY, 'artisan', ...$arguments]);

        $processes = [
            'tunnel' => $tunnel,
            'serveur' => $artisan('serve', "--port={$port}", '--no-reload'),
            'file d\'attente' => $artisan('queue:work', '--sleep=1'),
            'tâches planifiées' => $artisan('schedule:work'),
        ];

        $this->trap([SIGINT, SIGTERM], function (): void {
            $this->shouldStop = true;
        });

        $this->showAccess($url, $user, $sms->isSimulated());

        return $this->watch($processes);
    }

    private function artisanUser(): ?User
    {
        return User::query()
            ->whereNotNull('company_id')
            ->where('is_admin', false)
            ->when($this->option('email'), fn ($query, $email) => $query->where('email', $email))
            ->oldest('id')
            ->first();
    }

    private function isPortTaken(int $port): bool
    {
        $connection = @fsockopen('localhost', $port, timeout: 1);

        if ($connection === false) {
            return false;
        }

        fclose($connection);

        return true;
    }

    private function waitForUrl(InvokedProcess|FakeInvokedProcess $tunnel): ?string
    {
        $deadline = now()->addSeconds(self::TUNNEL_TIMEOUT_SECONDS);

        while ($tunnel->running() && now()->isBefore($deadline)) {
            // Its own API address appears in error messages: that is not our address.
            if (preg_match('~https://(?!api\.)[a-z0-9-]+\.trycloudflare\.com~', $tunnel->output().$tunnel->errorOutput(), $match) === 1) {
                return $match[0];
            }

            Sleep::for(250)->milliseconds();
        }

        return null;
    }

    /**
     * Cloudflare announces the address up to a few minutes before it exists. A
     * phone that opens it too early remembers the failure, so the code is only
     * shown once the address is known. Asking over https keeps this computer's
     * own DNS from remembering the failure too.
     */
    private function waitUntilOnline(string $url): bool
    {
        for ($attempt = 1; $attempt <= self::DNS_ATTEMPTS; $attempt++) {
            $answer = rescue(fn (): mixed => Http::accept('application/dns-json')
                ->timeout(5)
                ->get('https://cloudflare-dns.com/dns-query', ['name' => parse_url($url, PHP_URL_HOST), 'type' => 'A'])
                ->json('Answer'), report: false);

            if (filled($answer)) {
                return true;
            }

            Sleep::for(self::SECONDS_BETWEEN_DNS_ATTEMPTS)->seconds();
        }

        return false;
    }

    private function showAccess(string $url, User $user, bool $smsAreSimulated): void
    {
        URL::forceRootUrl($url);
        URL::forceScheme('https');

        $this->newLine();

        // Black on white whatever the terminal's colours, or some phones cannot read the code.
        foreach (explode("\n", trim((new Writer(new PlainTextRenderer(1)))->writeString(MagicLink::forUser($user)), "\n")) as $line) {
            $this->line("<fg=black;bg=white>{$line}</>");
        }

        $this->newLine();
        $this->components->info("Scannez ce code avec votre téléphone : vous êtes connecté comme {$user->email}. Ouvrez ensuite le menu, puis « Tester Rappelo ».");
        $this->components->twoColumnDetail('Adresse', $url);
        $this->components->twoColumnDetail('SMS', $smsAreSimulated ? 'simulés (à lire dans « Tester Rappelo »)' : 'réels, via « '.config('rappelo.sms_driver').' »');
        $this->components->warn('Cette adresse est publique, comptes de démo compris. Arrêtez avec Ctrl+C dès que vous avez fini.');
    }

    /**
     * @param  array<string, InvokedProcess|FakeInvokedProcess>  $processes
     */
    private function watch(array $processes): int
    {
        do {
            Sleep::for(500)->milliseconds();
            $stopped = collect($processes)->filter(fn (InvokedProcess|FakeInvokedProcess $process): bool => ! $process->running())->keys()->first();
        } while (! $this->shouldStop && $stopped === null);

        // Ctrl+C also reaches the processes themselves: that is not a failure.
        $failed = $this->shouldStop ? null : $stopped;

        foreach ($processes as $process) {
            $process->stop(5);
        }

        if ($failed !== null) {
            $this->components->error("Arrêt : « {$failed} » s'est interrompu.");
            $this->line($processes[$failed]->errorOutput());

            return self::FAILURE;
        }

        $this->components->info('Tunnel fermé : l\'adresse ne fonctionne plus.');

        return self::SUCCESS;
    }
}
