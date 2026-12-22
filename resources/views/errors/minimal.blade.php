@php
    $code = trim($__env->yieldContent('code'));
    $isExpiredLink = ($exception ?? null) instanceof \Illuminate\Routing\Exceptions\InvalidSignatureException;
@endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="robots" content="noindex">
        <meta name="theme-color" content="#1b3a5c">
        <title>@yield('title') – Rappelo</title>
        <link rel="icon" href="/favicon.svg" type="image/svg+xml">
        {{-- Self-contained styles: this page must render even when the asset build is broken. --}}
        <style>
            :root { color-scheme: light dark; --bg: #f5f5f5; --card: #fff; --border: #e5e5e5; --text: #171717; --muted: #525252; --soft: #737373; --brand: #2a6fb0; --brand-hover: #22598e; --navy: #1b3a5c; --tint: #eef4fa; }
            @media (prefers-color-scheme: dark) {
                :root { --bg: #0a0a0a; --card: #171717; --border: #262626; --text: #fafafa; --muted: #a3a3a3; --soft: #a3a3a3; --navy: #2a6fb0; --tint: #10233a; }
            }
            * { box-sizing: border-box; }
            body { margin: 0; min-height: 100vh; min-height: 100dvh; display: flex; flex-direction: column; align-items: center; justify-content: center; padding: 1.5rem 1rem; background: var(--bg); color: var(--text); font-family: 'Instrument Sans', ui-sans-serif, system-ui, -apple-system, "Segoe UI", sans-serif; -webkit-font-smoothing: antialiased; }
            .brand { display: inline-flex; align-items: center; gap: .625rem; margin-bottom: 1.5rem; color: var(--text); font-weight: 600; font-size: 1.125rem; text-decoration: none; border-radius: .5rem; }
            .brand span { display: inline-flex; width: 2.25rem; height: 2.25rem; align-items: center; justify-content: center; border-radius: .625rem; background: var(--navy); color: #fff; }
            .card { width: 100%; max-width: 28rem; padding: 2.25rem 1.75rem 2rem; background: var(--card); border: 1px solid var(--border); border-radius: 1rem; box-shadow: 0 1px 2px rgba(0,0,0,.04); text-align: center; }
            .code { display: inline-block; padding: .25rem .75rem; border-radius: 999px; background: var(--tint); color: var(--brand); font-size: .8125rem; font-weight: 600; letter-spacing: .04em; font-variant-numeric: tabular-nums; }
            h1 { margin: 1rem 0 0; font-size: 1.5rem; line-height: 1.25; font-weight: 600; letter-spacing: -.01em; text-wrap: balance; }
            p { margin: .75rem 0 0; color: var(--muted); line-height: 1.55; }
            p a { color: var(--brand); font-weight: 600; }
            .actions { display: flex; flex-direction: column; gap: .5rem; margin-top: 1.75rem; }
            .button { display: inline-flex; min-height: 3rem; align-items: center; justify-content: center; gap: .5rem; padding: 0 1.25rem; border-radius: .75rem; font: inherit; font-weight: 600; white-space: nowrap; text-decoration: none; cursor: pointer; border: 1px solid transparent; }
            .button.primary { background: var(--brand); color: #fff; }
            .button.primary:hover { background: var(--brand-hover); }
            .button.secondary { background: transparent; color: var(--text); border-color: var(--border); }
            .button.secondary:hover { background: var(--bg); }
            .button:focus-visible, .brand:focus-visible, p a:focus-visible { outline: 2px solid var(--brand); outline-offset: 2px; }
            .button svg { width: 1.125rem; height: 1.125rem; }
            .safety { margin-top: 1.5rem; font-size: .8125rem; color: var(--soft); }
            .safety a { color: inherit; font-weight: 600; }
            @media (min-width: 480px) { .card { padding: 2.75rem 2.5rem 2.5rem; } }
        </style>
    </head>
    <body>
        <a class="brand" href="{{ url('/') }}">
            <span><x-app-logo-icon style="width:1.25rem;height:1.25rem" /></span>
            Rappelo
        </a>

        <main class="card">
            <div class="code">{{ __('Erreur :code', ['code' => $code]) }}</div>
            <h1>@yield('message')</h1>
            <p>
                @switch($code)
                    @case('404') {{ __('Cette page n\'existe pas ou n\'existe plus. Vérifiez le lien reçu.') }} @break
                    @case('413') {{ __('Vos photos sont trop lourdes. Revenez en arrière, retirez-en une ou deux et renvoyez.') }} @break
                    @case('419') {{ __('La page est restée ouverte trop longtemps. Rechargez-la et recommencez.') }} @break
                    @case('429') {{ __('Trop de tentatives en peu de temps. Patientez une minute avant de réessayer.') }} @break
                    @case('503') {{ __('Rappelo est en maintenance pour quelques minutes. Merci de votre patience.') }} @break
                    @case('500') {{ __('Un problème est survenu de notre côté. Nous sommes prévenus. Réessayez dans un instant.') }} @break
                    @default
                        @if ($isExpiredLink)
                            {!! __('Les liens de connexion sont valables :hours heures. :link.', ['hours' => e(config('rappelo.magic_link_hours')), 'link' => '<a href="'.e(route('login-link.create')).'">'.e(__('Demandez un nouveau lien')).'</a>']) !!}
                        @else
                            {{ __('Vous n\'avez pas accès à cette page.') }}
                        @endif
                @endswitch
            </p>

            <div class="actions">
                @if (in_array($code, ['419', '429', '500', '503'], true))
                    <a class="button primary" href="{{ request()->isMethod('GET') ? url()->current() : url()->previous() }}">
                        <svg viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M15.312 11.424a5.5 5.5 0 0 1-9.201 2.466l-.312-.311h2.433a.75.75 0 0 0 0-1.5H3.989a.75.75 0 0 0-.75.75v4.242a.75.75 0 0 0 1.5 0v-2.43l.31.31a7 7 0 0 0 11.712-3.138.75.75 0 0 0-1.449-.39Zm1.23-3.723a.75.75 0 0 0 .219-.53V2.929a.75.75 0 0 0-1.5 0V5.36l-.31-.31A7 7 0 0 0 3.239 8.188a.75.75 0 1 0 1.448.389A5.5 5.5 0 0 1 13.89 6.11l.311.31h-2.432a.75.75 0 0 0 0 1.5h4.243a.75.75 0 0 0 .53-.219Z" clip-rule="evenodd" /></svg>
                        {{ __('Réessayer') }}
                    </a>
                    <a class="button secondary" href="{{ url('/') }}">{{ __('Retour à l\'accueil') }}</a>
                @elseif ($isExpiredLink)
                    <a class="button primary" href="{{ route('login-link.create') }}">{{ __('Demandez un nouveau lien') }}</a>
                    <a class="button secondary" href="{{ url('/') }}">{{ __('Retour à l\'accueil') }}</a>
                @else
                    <a class="button primary" href="{{ url('/') }}">
                        <svg viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M9.293 2.293a1 1 0 0 1 1.414 0l7 7A1 1 0 0 1 17 11h-1v6a1 1 0 0 1-1 1h-2a1 1 0 0 1-1-1v-3a1 1 0 0 0-1-1H9a1 1 0 0 0-1 1v3a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1v-6H3a1 1 0 0 1-.707-1.707l7-7Z" clip-rule="evenodd" /></svg>
                        {{ __('Retour à l\'accueil') }}
                    </a>
                    <button type="button" class="button secondary" onclick="history.back()" id="back-button" hidden>
                        <svg viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M17 10a.75.75 0 0 1-.75.75H5.612l4.158 3.96a.75.75 0 1 1-1.04 1.08l-5.5-5.25a.75.75 0 0 1 0-1.08l5.5-5.25a.75.75 0 1 1 1.04 1.08L5.612 9.25H16.25A.75.75 0 0 1 17 10Z" clip-rule="evenodd" /></svg>
                        {{ __('Page précédente') }}
                    </button>
                    <script>if (history.length > 1) { document.getElementById('back-button').hidden = false; }</script>
                @endif
            </div>
        </main>

        <p class="safety">{!! __('Danger immédiat : :number.', ['number' => '<a href="tel:112">112</a>']) !!}</p>
    </body>
</html>
