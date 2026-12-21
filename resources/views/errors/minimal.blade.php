<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="robots" content="noindex">
        <title>@yield('title') – Rappelo</title>
        <link rel="icon" href="/favicon.svg" type="image/svg+xml">
        <style>
            body { margin: 0; min-height: 100vh; display: flex; align-items: center; justify-content: center; background: #f4f4f5; color: #18181b; font-family: system-ui, -apple-system, "Segoe UI", sans-serif; }
            .card { max-width: 26rem; margin: 1.5rem; padding: 2.5rem 2rem; background: #fff; border-radius: 1rem; box-shadow: 0 1px 3px rgba(0,0,0,.08); text-align: center; }
            .logo { display: inline-flex; width: 3rem; height: 3rem; align-items: center; justify-content: center; border-radius: .75rem; background: #1b3a5c; color: #fff; }
            .code { margin-top: 1.25rem; font-size: .875rem; font-weight: 600; letter-spacing: .05em; color: #2a6fb0; }
            h1 { margin: .5rem 0 0; font-size: 1.375rem; color: #1b3a5c; }
            p { margin: 1rem 0 0; color: #52525b; line-height: 1.5; }
            a.button { display: inline-block; margin-top: 1.5rem; padding: .75rem 1.25rem; border-radius: .5rem; background: #2a6fb0; color: #fff; font-weight: 600; text-decoration: none; }
            .safety { margin-top: 1.5rem; font-size: .75rem; color: #71717a; }
        </style>
    </head>
    <body>
        <main class="card">
            <span class="logo"><x-app-logo-icon style="width:1.5rem;height:1.5rem" /></span>
            <div class="code">@yield('code')</div>
            <h1>@yield('message')</h1>
            <p>
                @switch(trim($__env->yieldContent('code')))
                    @case('404') {{ __('Cette page n\'existe pas ou n\'existe plus. Vérifiez le lien reçu.') }} @break
                    @case('419') {{ __('La page est restée ouverte trop longtemps. Rechargez-la et recommencez.') }} @break
                    @case('429') {{ __('Trop de tentatives en peu de temps. Patientez une minute avant de réessayer.') }} @break
                    @case('503') {{ __('Rappelo est en maintenance pour quelques minutes. Merci de votre patience.') }} @break
                    @case('500') {{ __('Un problème est survenu de notre côté. Nous sommes prévenus. Réessayez dans un instant.') }} @break
                    @default
                        @if (($exception ?? null) instanceof \Illuminate\Routing\Exceptions\InvalidSignatureException)
                            {!! __('Les liens de connexion sont valables :hours heures. :link.', ['hours' => e(config('rappelo.magic_link_hours')), 'link' => '<a href="'.e(route('login-link.create')).'">'.e(__('Demandez un nouveau lien')).'</a>']) !!}
                        @else
                            {{ __('Vous n\'avez pas accès à cette page.') }}
                        @endif
                @endswitch
            </p>
            <a class="button" href="{{ url('/') }}">{{ __('Retour à l\'accueil') }}</a>
            <div class="safety">{{ __('Danger immédiat : appelez le 112.') }}</div>
        </main>
    </body>
</html>
