@php
    $demoCompany = \App\Models\Company::query()->where('slug', 'plomberie-dupont')->first();
    $pricing = app(\App\Services\Billing\Pricing::class);
    $monthlyPlan = $pricing->monthly();
    $yearlyPlan = $pricing->yearly();
    $trialMonths = \App\Services\Billing\Pricing::trialMonths();
@endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" class="scroll-smooth">
    <head>
        <meta charset="utf-8" />
        <meta name="viewport" content="width=device-width, initial-scale=1.0" />
        <title>{{ __('Rappelo – Plus aucun appel raté, même sur chantier') }}</title>
        <meta name="description" content="{{ __('Quand vous ne pouvez pas décrocher, votre client reçoit un SMS pour décrire sa demande. Vous répondez en un clic, il choisit son rendez-vous. Pour les artisans belges.') }}">
        <link rel="icon" href="/favicon.ico" sizes="any">
        <link rel="icon" href="/favicon.svg" type="image/svg+xml">
        <link rel="apple-touch-icon" href="/apple-touch-icon.png">
        <meta name="theme-color" content="#1b3a5c">
        @fonts
        @vite(['resources/css/app.css'])
    </head>
    <body class="bg-white text-zinc-900 antialiased">
        <header class="sticky top-0 z-30 border-b border-zinc-200/70 bg-white/90 backdrop-blur">
            <div class="mx-auto flex max-w-6xl items-center justify-between gap-3 px-4 py-3 sm:gap-4">
                <a href="{{ route('home') }}" class="flex shrink-0 items-center gap-2 font-semibold text-brand-900">
                    <span class="flex size-8 items-center justify-center rounded-md bg-brand-900 text-white">
                        <x-app-logo-icon class="size-5" />
                    </span>
                    <span class="max-[24rem]:sr-only">Rappelo</span>
                </a>
                <nav class="hidden items-center gap-6 text-sm text-zinc-600 md:flex">
                    <a href="#fonctionnement" class="hover:text-brand-900">{{ __('Comment ça marche') }}</a>
                    <a href="#tarif" class="hover:text-brand-900">{{ __('Tarif') }}</a>
                    <a href="#questions" class="hover:text-brand-900">{{ __('Questions') }}</a>
                </nav>
                <div class="flex items-center gap-2">
                    <nav class="hidden gap-1 text-xs sm:flex" aria-label="{{ __('Langue') }}">
                        @foreach (\App\Support\Locales::SUPPORTED as $code => $language)
                            <a href="{{ request()->fullUrlWithQuery(['lang' => $code]) }}" hreflang="{{ $code }}" lang="{{ $code }}" title="{{ $language }}"
                               @class(['rounded px-2 py-1 font-semibold uppercase', 'bg-brand-600 text-white' => app()->getLocale() === $code, 'text-zinc-500 hover:text-brand-700' => app()->getLocale() !== $code])>{{ $code }}</a>
                        @endforeach
                    </nav>
                    @auth
                        <a href="{{ route('dashboard') }}" class="inline-flex min-h-11 items-center rounded-lg bg-brand-600 px-4 text-sm font-semibold whitespace-nowrap text-white hover:bg-brand-700">{{ __('Mon espace') }}</a>
                    @else
                        <a href="{{ route('login') }}" class="inline-flex min-h-11 items-center rounded-lg px-2 text-sm font-medium whitespace-nowrap text-zinc-700 sm:px-3 hover:text-brand-900">{{ __('Se connecter') }}</a>
                        @if (Route::has('register'))
                            <a href="{{ route('register') }}" class="inline-flex min-h-11 items-center rounded-lg bg-brand-600 px-4 text-sm font-semibold whitespace-nowrap text-white hover:bg-brand-700">{{ __('Essai gratuit') }}</a>
                        @endif
                    @endauth
                </div>
            </div>
        </header>

        <main>
            {{-- Hero --}}
            <section class="bg-brand-900 text-white">
                <div class="mx-auto grid max-w-6xl items-center gap-12 px-4 py-16 md:grid-cols-2 md:py-24">
                    <div>
                        <p class="text-sm font-semibold uppercase tracking-wider text-brand-100">{{ __('Pour les plombiers, électriciens, serruriers, couvreurs…') }}</p>
                        <h1 class="mt-4 text-4xl font-bold leading-tight md:text-5xl">{{ __('Plus aucun appel raté, même sur chantier.') }}</h1>
                        <p class="mt-6 text-lg text-brand-100">
                            {{ __('Quand vous ne pouvez pas décrocher, votre client reçoit tout de suite un SMS pour décrire sa demande, photos comprises.') }}
                            {{ __('Vous répondez en un clic depuis votre GSM, il choisit son rendez-vous.') }}
                        </p>
                        <div class="mt-8 flex flex-wrap gap-3">
                            @if (Route::has('register'))
                                <a href="{{ route('register') }}" class="rounded-lg bg-white px-6 py-3.5 font-semibold text-brand-900 shadow-sm hover:bg-brand-50">
                                    {{ __('Essayer :months mois gratuitement', ['months' => $trialMonths]) }}
                                </a>
                            @endif
                            @if ($demoCompany)
                                <a href="{{ route('public.form', $demoCompany) }}" target="_blank" class="rounded-lg border border-white/40 px-6 py-3.5 font-semibold hover:bg-white/10">
                                    {{ __('Voir ce que reçoit votre client') }}
                                </a>
                            @endif
                        </div>
                        <p class="mt-4 text-sm text-brand-100">{{ __('Sans carte bancaire. Sans engagement. Installé en 10 minutes.') }}</p>
                    </div>

                    {{-- Phone mock-up --}}
                    <div class="mx-auto w-full max-w-xs">
                        <div class="rounded-[2.5rem] border-8 border-zinc-800 bg-zinc-100 p-4 shadow-2xl">
                            <div class="mb-4 text-center text-xs text-zinc-500">{{ __('Messages · maintenant') }}</div>
                            <div class="space-y-3">
                                <div class="mr-6 rounded-2xl rounded-tl-sm bg-white p-3 text-sm text-zinc-800 shadow-sm">
                                    {{ __('Bonjour, ici :company. Je suis sur chantier et je n\'ai pas pu décrocher. Décrivez votre demande ici, avec une photo si possible :', ['company' => 'Plomberie Dupont']) }}
                                    <span class="text-brand-600 underline">rappelo.be/d/plomberie-dupont</span>
                                </div>
                                <div class="ml-10 rounded-2xl rounded-tr-sm bg-brand-600 p-3 text-sm text-white shadow-sm">
                                    {{ __('Demande envoyée ✓ Fuite sous l\'évier, 2 photos') }}
                                </div>
                                <div class="mr-6 rounded-2xl rounded-tl-sm bg-white p-3 text-sm text-zinc-800 shadow-sm">
                                    {!! __(':company vous propose : :first, :second ou :third. Choisissez ici en un clic.', [
                                        'company' => 'Plomberie Dupont',
                                        'first' => '<strong>'.e(__('mardi 9h')).'</strong>',
                                        'second' => '<strong>'.e(__('mardi 14h')).'</strong>',
                                        'third' => '<strong>'.e(__('mercredi 8h')).'</strong>',
                                    ]) !!}
                                </div>
                                <div class="ml-10 rounded-2xl rounded-tr-sm bg-emerald-700 p-3 text-sm text-white shadow-sm">
                                    {{ __('Rendez-vous confirmé mardi à 9h ✓') }}
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            {{-- Problem --}}
            <section class="border-b border-zinc-100 bg-zinc-50">
                <div class="mx-auto grid max-w-6xl gap-6 px-4 py-12 text-center md:grid-cols-3">
                    @foreach ([
                        [__('Les mains prises'), __('Le téléphone sonne quand vous êtes sous un évier ou sur un toit.')],
                        [__('La messagerie'), __('Un client qui tombe sur un répondeur appelle souvent le suivant sur la liste.')],
                        [__('Le soir'), __('Il faut encore rappeler tout le monde, sans savoir pour quoi ni où.')],
                    ] as [$figure, $text])
                        <div>
                            <p class="text-2xl font-bold text-brand-900">{{ $figure }}</p>
                            <p class="mt-1 text-zinc-600">{{ $text }}</p>
                        </div>
                    @endforeach
                </div>
            </section>

            {{-- How it works --}}
            <section id="fonctionnement" class="mx-auto max-w-6xl px-4 py-16 md:py-24">
                <h2 class="text-center text-3xl font-bold text-brand-900">{{ __('Comment ça marche') }}</h2>
                <p class="mx-auto mt-3 max-w-2xl text-center text-zinc-600">{{ __('Vous gardez votre numéro. Rappelo ne prend le relais que quand vous ne décrochez pas.') }}</p>

                <ol class="mt-12 grid gap-6 md:grid-cols-4">
                    @foreach ([
                        [__('Appel manqué'), __('Vous ne décrochez pas : l\'appel est renvoyé vers votre numéro Rappelo. Le client entend un court message à votre nom.')],
                        [__('SMS au client'), __('Il reçoit aussitôt un lien vers votre formulaire : type de travaux, urgence, photos, code postal.')],
                        [__('Demande sur votre GSM'), __('Tout arrive classé, avec les photos. Vous proposez 1 à 3 créneaux, vous rappelez ou vous refusez poliment.')],
                        [__('Rendez-vous'), __('Le client choisit son créneau, reçoit la confirmation et un rappel la veille. Fini les lapins.')],
                    ] as [$title, $text])
                        <li class="rounded-2xl border border-zinc-200 p-6">
                            <span class="flex size-10 items-center justify-center rounded-full bg-brand-50 text-lg font-bold text-brand-700">{{ $loop->iteration }}</span>
                            <p class="mt-4 font-semibold text-brand-900">{{ $title }}</p>
                            <p class="mt-2 text-sm text-zinc-600">{{ $text }}</p>
                        </li>
                    @endforeach
                </ol>
            </section>

            {{-- Features --}}
            <section class="bg-brand-50">
                <div class="mx-auto max-w-6xl px-4 py-16 md:py-24">
                    <h2 class="text-center text-3xl font-bold text-brand-900">{{ __('Pensé pour le chantier') }}</h2>
                    <div class="mt-12 grid gap-6 md:grid-cols-3">
                        @foreach ([
                            [__('Urgences d\'abord'), __('Les demandes urgentes sont signalées en rouge et vous êtes relancé si vous ne les ouvrez pas. Les numéros d\'urgence (112, gaz) sont toujours rappelés au client.')],
                            [__('Une seule boîte de réception'), __('Appels manqués, site web, Facebook, Google, QR code sur la camionnette : toutes les demandes arrivent au même endroit.')],
                            [__('Votre zone, vos horaires'), __('Les demandes hors de vos codes postaux sont signalées. Le client sait quand vous répondrez.')],
                            [__('Sur votre site en 2 minutes'), __('Un bouton à copier-coller ou une iframe. Compatible WordPress, Wix, Facebook…')],
                            [__('Vos clients vous appartiennent'), __('Historique de chaque client, export CSV quand vous voulez. Données hébergées en Europe, effacées après 12 mois.')],
                            [__('Sans application à installer'), __('Ouvrez Rappelo dans le navigateur de votre GSM et ajoutez-le à l\'écran d\'accueil.')],
                        ] as [$title, $text])
                            <div class="rounded-2xl bg-white p-6 shadow-sm">
                                <p class="font-semibold text-brand-900">{{ $title }}</p>
                                <p class="mt-2 text-sm text-zinc-600">{{ $text }}</p>
                            </div>
                        @endforeach
                    </div>
                </div>
            </section>

            {{-- Pricing --}}
            <section id="tarif" class="mx-auto max-w-6xl px-4 py-16 md:py-24">
                <h2 class="text-center text-3xl font-bold text-brand-900">{{ __('Un seul tarif, tout compris') }}</h2>
                <div class="group/billing mx-auto mt-10 max-w-md rounded-3xl border-2 border-brand-600 p-8 shadow-lg">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <p class="text-sm font-semibold uppercase tracking-wide text-brand-600">{{ __('Formule Rappelo') }}</p>
                        @if ($yearlyPlan)
                            <fieldset class="inline-flex rounded-full bg-zinc-100 p-1 text-sm font-medium">
                                <legend class="sr-only">{{ __('Période de facturation') }}</legend>
                                <label class="cursor-pointer">
                                    <input type="radio" name="billing-period" value="month" class="peer sr-only" checked>
                                    <span class="block rounded-full px-3 py-1 text-zinc-600 peer-checked:bg-white peer-checked:text-brand-900 peer-checked:shadow-sm peer-focus-visible:ring-2 peer-focus-visible:ring-brand-600">{{ __('Mensuel') }}</span>
                                </label>
                                <label class="cursor-pointer">
                                    <input type="radio" name="billing-period" value="year" id="billing-yearly" class="peer sr-only">
                                    <span class="block rounded-full px-3 py-1 text-zinc-600 peer-checked:bg-white peer-checked:text-brand-900 peer-checked:shadow-sm peer-focus-visible:ring-2 peer-focus-visible:ring-brand-600">
                                        {{ __('Annuel') }}
                                        @if ($yearlyPlan->savingsComparedTo($monthlyPlan) > 0)
                                            <span class="ms-1 text-emerald-700">-{{ $yearlyPlan->savingsComparedTo($monthlyPlan) }} %</span>
                                        @endif
                                    </span>
                                </label>
                            </fieldset>
                        @endif
                    </div>
                    <div class="mt-4 group-has-[#billing-yearly:checked]/billing:hidden">
                        <p class="flex items-baseline gap-2">
                            <span class="text-5xl font-bold text-brand-900">{{ $monthlyPlan->formattedAmount() }}</span>
                            <span class="text-zinc-600">{{ __('HTVA / mois') }}</span>
                        </p>
                        <p class="mt-1 text-sm text-zinc-600">{{ __('Sans engagement, résiliable chaque mois.') }}</p>
                    </div>
                    @if ($yearlyPlan)
                        <div class="mt-4 hidden group-has-[#billing-yearly:checked]/billing:block">
                            <p class="flex items-baseline gap-2">
                                <span class="text-5xl font-bold text-brand-900">{{ $yearlyPlan->formattedAmount() }}</span>
                                <span class="text-zinc-600">{{ __('HTVA / an') }}</span>
                            </p>
                            <p class="mt-1 text-sm text-zinc-600">{{ __('Soit :price par mois, payé en une fois.', ['price' => $yearlyPlan->formattedMonthlyAmount()]) }}</p>
                        </div>
                    @endif
                    <p class="mt-2 font-medium text-emerald-700">{{ __(':months mois d\'essai gratuit, sans carte bancaire', ['months' => $trialMonths]) }}</p>
                    <ul class="mt-6 space-y-3 text-sm text-zinc-700">
                        @foreach ([
                            __('Numéro Rappelo et message vocal à votre nom'),
                            __('100 SMS inclus par mois'),
                            __('Formulaire pour votre site, Facebook, Google et QR code'),
                            __('Agenda, rappels la veille, fiche client'),
                            __('Facture avec TVA, résiliable en un clic'),
                        ] as $item)
                            <li class="flex gap-2">
                                <svg class="mt-0.5 size-4 shrink-0 text-emerald-600" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M16.704 4.153a.75.75 0 0 1 .143 1.052l-8 10.5a.75.75 0 0 1-1.127.075l-4.5-4.5a.75.75 0 0 1 1.06-1.06l3.894 3.893 7.48-9.817a.75.75 0 0 1 1.05-.143Z" clip-rule="evenodd" /></svg>
                                {{ $item }}
                            </li>
                        @endforeach
                    </ul>
                    @if (Route::has('register'))
                        <a href="{{ route('register') }}" class="mt-8 block rounded-lg bg-brand-600 px-6 py-3.5 text-center font-semibold text-white hover:bg-brand-700">{{ __('Commencer l\'essai gratuit') }}</a>
                    @endif
                </div>
            </section>

            {{-- FAQ --}}
            <section id="questions" class="border-t border-zinc-100 bg-zinc-50">
                <div class="mx-auto max-w-3xl px-4 py-16 md:py-24">
                    <h2 class="text-center text-3xl font-bold text-brand-900">{{ __('Questions fréquentes') }}</h2>
                    <div class="mt-10 space-y-3">
                        @foreach ([
                            [__('Est-ce que je dois changer de numéro ?'), __('Non. Vous gardez votre GSM. Un code à composer une fois (**61*…#) renvoie seulement les appels sans réponse vers Rappelo. ##61# pour arrêter.')],
                            [__('Et si le client appelle d\'un fixe ?'), __('Il entend votre message et peut laisser sa demande par le lien de votre site. Vous êtes prévenu de l\'appel pour rappeler vous-même.')],
                            [__('Rappelo gère-t-il les urgences ?'), __('Rappelo n\'est pas un service d\'urgence. Les demandes urgentes vous sont signalées en priorité, et le client reçoit toujours les numéros 112 et gaz en cas de danger.')],
                            [__('Que se passe-t-il après l\'essai ?'), __('Vous choisissez de vous abonner ou non. Sans abonnement, plus aucun SMS ne part : vos clients entendent simplement votre numéro.')],
                            [__('Puis-je arrêter quand je veux ?'), __('Oui, sans engagement. Vous résiliez depuis votre espace et pouvez exporter vos clients et vos demandes.')],
                            [__('Mes données sont-elles protégées ?'), __('Elles sont hébergées en Europe, conformes au RGPD, jamais revendues. Les demandes sont effacées automatiquement après 12 mois.')],
                        ] as [$question, $answer])
                            <details class="group rounded-xl bg-white p-5 shadow-sm">
                                <summary class="flex cursor-pointer list-none items-center justify-between gap-4 font-semibold text-brand-900">
                                    {{ $question }}
                                    <span class="text-brand-600 transition group-open:rotate-45">+</span>
                                </summary>
                                <p class="mt-3 text-sm text-zinc-600">{{ $answer }}</p>
                            </details>
                        @endforeach
                    </div>
                </div>
            </section>

            {{-- Final CTA --}}
            <section class="bg-brand-900 text-white">
                <div class="mx-auto max-w-4xl px-4 py-16 text-center">
                    <h2 class="text-3xl font-bold">{{ __('Le prochain appel manqué pourrait être un client.') }}</h2>
                    <p class="mt-3 text-brand-100">{{ __('Installez Rappelo aujourd\'hui, testez-le :months mois gratuitement.', ['months' => $trialMonths]) }}</p>
                    @if (Route::has('register'))
                        <a href="{{ route('register') }}" class="mt-8 inline-block rounded-lg bg-white px-6 py-3.5 font-semibold text-brand-900 hover:bg-brand-50">{{ __('Créer mon compte') }}</a>
                    @endif
                </div>
            </section>
        </main>

        <footer class="border-t border-zinc-200">
            <div class="mx-auto flex max-w-6xl flex-col gap-2 px-4 py-8 text-sm text-zinc-500 md:flex-row md:items-center md:justify-between">
                <div class="mb-2 sm:hidden">@include('public.language-switcher')</div>
                <p>© {{ date('Y') }} Rappelo · {{ __('Fait en Belgique') }}</p>
                <x-legal-links with-contact />
                <p>{!! __('Rappelo n\'est pas un service d\'urgence. Danger immédiat : :number.', ['number' => '<a href="tel:112" class="font-semibold underline">112</a>']) !!}</p>
            </div>
        </footer>
    </body>
</html>
