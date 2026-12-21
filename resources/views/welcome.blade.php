<x-layouts::public title="Plus aucun appel raté, même sur chantier">
    <div class="rounded-2xl bg-brand-900 px-6 py-10 text-white shadow-sm">
        <p class="text-sm font-semibold uppercase tracking-wide text-brand-100">Rappelo</p>
        <h1 class="mt-3 text-3xl font-bold leading-tight">Plus aucun appel raté, même sur chantier.</h1>
        <p class="mt-4 text-brand-100">Quand vous ne pouvez pas décrocher, votre client reçoit un SMS pour décrire sa demande, photos comprises. Vous répondez en un clic depuis votre GSM, il choisit son rendez-vous.</p>
        <div class="mt-6 flex flex-wrap gap-3">
            @auth
                <a href="{{ route('app.leads') }}" class="rounded-lg bg-white px-5 py-3 font-semibold text-brand-900">Mes demandes</a>
            @else
                <a href="{{ route('login') }}" class="rounded-lg bg-white px-5 py-3 font-semibold text-brand-900">Se connecter</a>
                @if (Route::has('register'))
                    <a href="{{ route('register') }}" class="rounded-lg border border-white/40 px-5 py-3 font-semibold">Essai gratuit</a>
                @endif
            @endauth
        </div>
    </div>

    <ol class="mt-6 space-y-3">
        @foreach ([
            ['Appel manqué', 'Les appels sans réponse sont renvoyés vers votre numéro Rappelo. Le client entend un court message et reçoit un SMS avec votre lien.'],
            ['Demande complète', 'Type d\'intervention, urgence, photos, adresse : tout arrive sur votre GSM. Le même formulaire va sur votre site, Facebook, Google et un QR code.'],
            ['Un clic', 'Vous proposez 1 à 3 créneaux, vous rappelez ou vous refusez poliment.'],
            ['Rendez-vous', 'Le client choisit, reçoit la confirmation et un rappel la veille.'],
        ] as [$title, $text])
            <li class="flex gap-4 rounded-xl bg-white p-4 shadow-sm">
                <span class="flex size-8 shrink-0 items-center justify-center rounded-full bg-brand-50 font-bold text-brand-700">{{ $loop->iteration }}</span>
                <div>
                    <p class="font-semibold text-brand-900">{{ $title }}</p>
                    <p class="text-sm text-zinc-600">{{ $text }}</p>
                </div>
            </li>
        @endforeach
    </ol>
</x-layouts::public>
