@php
    $labelClass = 'block text-sm font-semibold text-zinc-900';
    $optionalClass = 'font-normal text-zinc-500';
    $fieldClass = fn (string $field): string => 'mt-2 block min-h-12 w-full rounded-xl border bg-white px-3.5 py-3 text-base text-zinc-900 shadow-xs transition placeholder:text-zinc-400 focus:outline-none focus:ring-4 '
        .($errors->has($field)
            ? 'border-red-400 focus:border-red-500 focus:ring-red-100'
            : 'border-zinc-300 focus:border-brand-600 focus:ring-brand-100');
    $invalid = fn (string $field): string => $errors->has($field) ? 'aria-invalid="true" aria-describedby="'.$field.'-error"' : '';
    $selectedServiceType = (int) ($input['service_type_id'] ?? ($serviceTypes->count() === 1 ? $serviceTypes->first()->id : 0));
    $errorAnchors = [
        'service_type_id' => 'service-type',
        'description' => 'description',
        'photos' => 'photos-field',
        'name' => 'name',
        'phone' => 'phone',
        'email' => 'email',
        'address' => 'address',
        'postcode' => 'postcode',
        'consent' => 'consent',
        'captcha' => 'captcha',
    ];
    $errorSummary = collect($errors->getMessages())
        ->flatMap(fn (array $messages, string $key) => collect($messages)->map(fn (string $message) => [
            'message' => $message,
            'anchor' => $errorAnchors[\Illuminate\Support\Str::before($key, '.')] ?? null,
        ]))
        ->unique('message');
    $photoError = $errors->first('photos') ?: $errors->first('photos.*');
    $sectionClass = 'rounded-2xl border border-zinc-200 bg-white p-4 shadow-xs sm:p-6';
    $stepNumberClass = 'flex size-7 shrink-0 items-center justify-center rounded-full bg-brand-50 text-sm font-semibold text-brand-700 tabular-nums';
@endphp

<x-layouts::public :title="__('Demande – :name', ['name' => $company->name])" :embedded="$embedded">
    @unless ($embedded)
        <x-slot:header>
            @include('public.company-header', ['company' => $company, 'promise' => $company->isOperational() ? $responsePromise : null])
        </x-slot:header>
    @endunless

    <div class="space-y-4">
        @include('public.safety-banner')

        @if (! $company->isOperational())
            <div class="{{ $sectionClass }} text-center">
                <span class="mx-auto flex size-12 items-center justify-center rounded-full bg-brand-50 text-brand-700">
                    <flux:icon.phone />
                </span>
                <p class="mt-4 text-lg text-zinc-800">{{ __('Pour joindre :name, appelez le', ['name' => $company->name]) }}</p>
                <a href="tel:{{ $company->phone }}"
                   class="mt-4 inline-flex min-h-14 w-full items-center justify-center gap-2 rounded-xl bg-brand-600 px-5 text-xl font-semibold text-white tabular-nums shadow-sm transition hover:bg-brand-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600 sm:w-auto">
                    <flux:icon.phone variant="mini" />
                    {{ $company->formattedPhone() }}
                </a>
            </div>
        @else
            @if ($call)
                <p class="flex gap-3 rounded-2xl border border-brand-100 bg-brand-50 px-4 py-3 text-sm leading-relaxed text-brand-900">
                    <flux:icon.chat-bubble-left-ellipsis variant="mini" class="mt-0.5 shrink-0 text-brand-600" />
                    <span>{{ __('Merci pour votre appel. Décrivez votre demande ci-dessous : :name vous répond rapidement.', ['name' => $company->name]) }}</span>
                </p>
            @endif

            @if ($errors->any())
                <div class="rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert" tabindex="-1" id="form-errors">
                    <p class="flex items-center gap-2 font-semibold text-red-900">
                        <flux:icon.exclamation-circle variant="mini" class="shrink-0 text-red-600" />
                        {{ __('Il manque quelques informations :') }}
                    </p>
                    <ul class="mt-2 space-y-1 pl-7">
                        @foreach ($errorSummary as $item)
                            <li class="list-disc">
                                @if ($item['anchor'])
                                    <a href="#{{ $item['anchor'] }}" class="underline underline-offset-2 hover:text-red-950">{{ $item['message'] }}</a>
                                @else
                                    {{ $item['message'] }}
                                @endif
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @if ($isForwarded)
                <div class="mb-4 flex gap-3 rounded-2xl border border-brand-200 bg-brand-50 px-4 py-3 text-brand-900" role="status">
                    <flux:icon.information-circle variant="mini" class="mt-0.5 shrink-0 text-brand-600" />
                    <p>{{ __('Nous avons repris votre demande. Relisez-la, ajoutez vos photos si besoin, puis envoyez-la à :name.', ['name' => $company->name]) }}</p>
                </div>
            @endif

            <form method="POST" enctype="multipart/form-data" id="lead-form"
                  action="{{ route($embedded ? 'public.embed.store' : 'public.form.store', $company) }}"
                  class="space-y-4">
                <input type="hidden" name="src" value="{{ $source->value }}">
                <input type="hidden" name="lang" value="{{ app()->getLocale() }}">
                @if ($call)
                    <input type="hidden" name="appel" value="{{ $call->public_token }}">
                @endif

                {{-- Honeypot: humans never see this field. --}}
                <div class="absolute -left-[9999px]" aria-hidden="true">
                    <label>{{ __('Ne pas remplir') }} <input type="text" name="website" tabindex="-1" autocomplete="off"></label>
                </div>

                {{-- 1. What is the problem? --}}
                <section class="{{ $sectionClass }} space-y-5" aria-labelledby="step-need-title">
                    <div class="flex items-center gap-3">
                        <span class="{{ $stepNumberClass }}" aria-hidden="true">1</span>
                        <h2 id="step-need-title" class="text-lg font-semibold tracking-tight text-zinc-900">{{ __('Quel est le problème ?') }}</h2>
                    </div>

                    @if ($serviceTypes->isNotEmpty())
                        <fieldset id="service-type" @if ($errors->has('service_type_id')) aria-describedby="service_type_id-error" @endif>
                            <legend class="{{ $labelClass }}">{{ __('Type d\'intervention') }}</legend>
                            <div class="mt-2 grid gap-2 sm:grid-cols-2">
                                @foreach ($serviceTypes as $serviceType)
                                    <label @class([
                                        'group relative flex min-h-14 cursor-pointer items-center gap-3 rounded-xl border bg-white px-4 py-3 transition',
                                        'hover:border-brand-300 hover:bg-brand-50/40',
                                        'has-checked:border-brand-600 has-checked:bg-brand-50 has-checked:ring-1 has-checked:ring-brand-600',
                                        'has-focus-visible:outline-2 has-focus-visible:outline-offset-2 has-focus-visible:outline-brand-600',
                                        'border-red-300' => $errors->has('service_type_id'),
                                        'border-zinc-300' => ! $errors->has('service_type_id'),
                                    ])>
                                        <input type="radio" name="service_type_id" value="{{ $serviceType->id }}"
                                               data-urgent-allowed="{{ $serviceType->is_urgent_allowed ? '1' : '0' }}"
                                               @checked($selectedServiceType === $serviceType->id) class="sr-only">
                                        <span class="flex size-5 shrink-0 items-center justify-center rounded-full border-2 border-zinc-300 bg-white transition group-has-checked:border-brand-600 group-has-checked:bg-brand-600" aria-hidden="true">
                                            <flux:icon.check variant="micro" class="size-3.5 text-white opacity-0 group-has-checked:opacity-100" />
                                        </span>
                                        <span class="text-base font-medium text-zinc-900">{{ $serviceType->label }}</span>
                                    </label>
                                @endforeach
                            </div>
                            @include('public.field-error', ['id' => 'service_type_id-error', 'message' => $errors->first('service_type_id')])
                        </fieldset>
                    @endif

                    @foreach ($serviceTypes->filter(fn ($serviceType) => filled($serviceType->triage_questions)) as $serviceType)
                        <fieldset class="triage hidden space-y-4 rounded-xl bg-zinc-50 p-4 ring-1 ring-zinc-200" data-service-type="{{ $serviceType->id }}" disabled>
                            <legend class="sr-only">{{ __('Quelques questions rapides') }}</legend>
                            <p class="{{ $labelClass }}" aria-hidden="true">{{ __('Quelques questions rapides') }}</p>
                            @foreach ($serviceType->triage_questions as $index => $question)
                                <fieldset>
                                    <legend class="text-sm text-zinc-700">{{ $question }}</legend>
                                    <div class="mt-2 flex flex-wrap gap-2">
                                        @foreach ($triageAnswers as $answer)
                                            <label class="inline-flex min-h-11 cursor-pointer items-center rounded-full border border-zinc-300 bg-white px-4 text-sm font-medium text-zinc-800 transition hover:border-brand-300 has-checked:border-brand-600 has-checked:bg-brand-600 has-checked:text-white has-focus-visible:outline-2 has-focus-visible:outline-offset-2 has-focus-visible:outline-brand-600">
                                                <input type="radio" class="sr-only" name="triage[{{ $index }}]" value="{{ $answer }}" @checked(($input['triage'][$index] ?? null) === $answer)>
                                                {{ __($answer) }}
                                            </label>
                                        @endforeach
                                    </div>
                                </fieldset>
                            @endforeach
                        </fieldset>
                    @endforeach

                    @if ($company->accepts_urgent)
                        <div>
                            <label for="is-urgent" class="group flex cursor-pointer items-center gap-3 rounded-xl border border-amber-200 bg-amber-50/50 p-4 transition hover:border-amber-300 has-checked:border-amber-500 has-checked:bg-amber-50 has-checked:ring-1 has-checked:ring-amber-500 has-disabled:cursor-not-allowed has-disabled:opacity-60 has-focus-visible:outline-2 has-focus-visible:outline-offset-2 has-focus-visible:outline-amber-600">
                                <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-amber-100 text-amber-700" aria-hidden="true">
                                    <flux:icon.bolt variant="mini" />
                                </span>
                                <span class="min-w-0 flex-1">
                                    <span class="block font-semibold text-zinc-900">{{ __('C\'est urgent') }}</span>
                                    <span class="block text-sm text-zinc-600">{{ __('Fuite active, plus de chauffage, porte bloquée…') }}</span>
                                </span>
                                <input type="checkbox" name="is_urgent" value="1" id="is-urgent" @checked(! empty($input['is_urgent'])) class="sr-only">
                                <span class="relative inline-flex h-7 w-12 shrink-0 items-center rounded-full bg-zinc-300 transition group-has-checked:bg-amber-600" aria-hidden="true">
                                    <span class="absolute left-0.5 size-6 rounded-full bg-white shadow-sm transition group-has-checked:translate-x-5"></span>
                                </span>
                            </label>
                            <div id="urgent-call" class="mt-3 hidden rounded-xl border border-amber-200 bg-amber-50 p-4 text-center">
                                <p class="text-sm text-amber-950">{{ __('Pour une urgence, le plus rapide est d\'appeler directement :') }}</p>
                                <a href="tel:{{ $company->phone }}"
                                   class="mt-3 inline-flex min-h-12 w-full items-center justify-center gap-2 rounded-xl bg-amber-700 px-5 text-base font-semibold text-white shadow-sm transition hover:bg-amber-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-amber-700 sm:w-auto">
                                    <flux:icon.phone variant="mini" />
                                    <span>{!! __('Appeler :phone', ['phone' => '<span class="whitespace-nowrap tabular-nums">'.e($company->formattedPhone()).'</span>']) !!}</span>
                                </a>
                                <p class="mt-3 text-xs text-amber-900">{{ __('Vous pouvez aussi envoyer le formulaire : :name sera prévenu immédiatement.', ['name' => $company->name]) }}</p>
                            </div>
                            <p id="urgent-not-allowed" class="mt-2 hidden text-sm text-zinc-600">{{ __('Ce type d\'intervention n\'est pas traité en urgence.') }}</p>
                        </div>
                    @else
                        <p class="flex gap-2 rounded-xl bg-zinc-100 px-4 py-3 text-sm text-zinc-700">
                            <flux:icon.information-circle variant="mini" class="mt-0.5 shrink-0 text-zinc-500" />
                            <span>{{ __(':name ne fait pas d\'interventions urgentes. Votre demande sera traitée selon ses horaires.', ['name' => $company->name]) }}</span>
                        </p>
                    @endif
                </section>

                {{-- 2. Description and photos --}}
                <section class="{{ $sectionClass }} space-y-5" aria-labelledby="step-description-title">
                    <div class="flex items-center gap-3">
                        <span class="{{ $stepNumberClass }}" aria-hidden="true">2</span>
                        <h2 id="step-description-title" class="text-lg font-semibold tracking-tight text-zinc-900">
                            <label for="description">{{ __('Décrivez votre demande') }}</label>
                        </h2>
                    </div>

                    <div>
                        <textarea id="description" name="description" rows="4" required maxlength="3000" {!! $invalid('description') !!}
                                  class="{{ $fieldClass('description') }} !mt-0 resize-y"
                                  placeholder="{{ __('Ex. : fuite sous l\'évier de la cuisine depuis ce matin.') }}">{{ $input['description'] ?? '' }}</textarea>
                        @include('public.field-error', ['id' => 'description-error', 'message' => $errors->first('description')])
                    </div>

                    <div id="photos-field">
                        <p class="{{ $labelClass }}">{{ __('Photos') }} <span class="{{ $optionalClass }}">{{ __('(facultatif, 5 maximum)') }}</span></p>
                        <p class="mt-1 text-sm text-zinc-500">{{ __('Une photo aide l\'artisan à venir avec le bon matériel.') }}</p>

                        <ul id="photo-previews" hidden class="mt-3 grid grid-cols-3 gap-2 sm:grid-cols-5" aria-label="{{ __('Photos') }}"></ul>
                        <p id="photo-count" hidden class="mt-2 text-sm font-medium text-zinc-700" aria-live="polite"></p>

                        <label for="photos" id="photo-dropzone" @class([
                            'mt-3 flex min-h-28 cursor-pointer flex-col items-center justify-center gap-2 rounded-xl border-2 border-dashed px-4 py-5 text-center transition',
                            'hover:border-brand-400 hover:bg-brand-50/60 has-focus-visible:outline-2 has-focus-visible:outline-offset-2 has-focus-visible:outline-brand-600',
                            'data-dragging:border-brand-600 data-dragging:bg-brand-50',
                            'border-red-300 bg-red-50/40' => filled($photoError),
                            'border-zinc-300 bg-zinc-50' => blank($photoError),
                        ])>
                            <span class="flex size-12 items-center justify-center rounded-full bg-white text-brand-600 shadow-xs ring-1 ring-zinc-200" aria-hidden="true">
                                <flux:icon.camera />
                            </span>
                            <span class="text-base font-semibold text-brand-700" id="photo-dropzone-label">{{ __('Ajouter des photos') }}</span>
                            <span class="text-sm text-zinc-500">{{ __('Prenez une photo ou choisissez-la dans votre galerie.') }}</span>
                            <input id="photos" type="file" name="photos[]" accept="image/*" multiple class="sr-only" @if (filled($photoError)) aria-invalid="true" aria-describedby="photos-error" @endif>
                        </label>
                        @include('public.field-error', ['id' => 'photos-error', 'message' => $photoError])

                        <template id="photo-preview-template">
                            <li class="relative aspect-square overflow-hidden rounded-xl bg-zinc-100 ring-1 ring-zinc-200">
                                <img alt="" class="size-full object-cover">
                                <span data-fallback hidden class="absolute inset-0 flex flex-col items-center justify-center gap-1 p-2 text-center text-zinc-500">
                                    <flux:icon.photo variant="mini" />
                                    <span data-name class="w-full truncate text-xs"></span>
                                </span>
                                <button type="button" data-remove aria-label="{{ __('Retirer cette photo') }}"
                                        class="absolute top-1.5 right-1.5 flex size-8 items-center justify-center rounded-full bg-zinc-900/75 text-white shadow-sm transition before:absolute before:-inset-1.5 hover:bg-zinc-900 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600">
                                    <flux:icon.x-mark variant="mini" />
                                </button>
                            </li>
                        </template>
                    </div>
                </section>

                {{-- 3. Contact details --}}
                <section class="{{ $sectionClass }} space-y-5" aria-labelledby="step-contact-title">
                    <div class="flex items-center gap-3">
                        <span class="{{ $stepNumberClass }}" aria-hidden="true">3</span>
                        <h2 id="step-contact-title" class="text-lg font-semibold tracking-tight text-zinc-900">{{ __('Vos coordonnées') }}</h2>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div class="sm:col-span-2">
                            <label for="name" class="{{ $labelClass }}">{{ __('Nom') }}</label>
                            <input id="name" name="name" required autocomplete="name" value="{{ $input['name'] ?? '' }}" class="{{ $fieldClass('name') }}" {!! $invalid('name') !!}>
                            @include('public.field-error', ['id' => 'name-error', 'message' => $errors->first('name')])
                        </div>
                        <div>
                            <label for="phone" class="{{ $labelClass }}">{{ __('Téléphone') }}</label>
                            <input id="phone" name="phone" type="tel" autocomplete="tel" value="{{ $input['phone'] ?? '' }}" class="{{ $fieldClass('phone') }} tabular-nums" placeholder="0470 12 34 56" {!! $invalid('phone') !!}>
                            @include('public.field-error', ['id' => 'phone-error', 'message' => $errors->first('phone')])
                        </div>
                        <div>
                            <label for="email" class="{{ $labelClass }}">{{ __('E-mail') }} <span class="{{ $optionalClass }}">{{ __('(facultatif)') }}</span></label>
                            <input id="email" name="email" type="email" autocomplete="email" value="{{ $input['email'] ?? '' }}" class="{{ $fieldClass('email') }}" {!! $invalid('email') !!}>
                            @include('public.field-error', ['id' => 'email-error', 'message' => $errors->first('email')])
                        </div>
                        <p class="-mt-2 flex items-start gap-1.5 text-sm text-zinc-500 sm:col-span-2">
                            <flux:icon.information-circle variant="micro" class="mt-0.5 shrink-0" />
                            {{ __('Un téléphone ou un e-mail suffit pour vous répondre.') }}
                        </p>
                        <div>
                            <label for="address" class="{{ $labelClass }}">{{ __('Adresse') }} <span class="{{ $optionalClass }}">{{ __('(facultatif)') }}</span></label>
                            <input id="address" name="address" autocomplete="street-address" value="{{ $input['address'] ?? '' }}" class="{{ $fieldClass('address') }}" {!! $invalid('address') !!}>
                            @include('public.field-error', ['id' => 'address-error', 'message' => $errors->first('address')])
                        </div>
                        <div>
                            <label for="postcode" class="{{ $labelClass }}">{{ __('Code postal') }}</label>
                            <input id="postcode" name="postcode" required inputmode="numeric" maxlength="4" autocomplete="postal-code" value="{{ $input['postcode'] ?? '' }}" class="{{ $fieldClass('postcode') }} tabular-nums" {!! $invalid('postcode') !!}>
                            @include('public.field-error', ['id' => 'postcode-error', 'message' => $errors->first('postcode')])
                        </div>
                    </div>
                </section>

                {{-- Consent and send --}}
                <div class="space-y-4">
                    <div>
                        <label for="consent" @class([
                            'flex cursor-pointer items-start gap-3 rounded-2xl border bg-white p-4 text-sm leading-relaxed text-zinc-700 shadow-xs transition has-checked:border-brand-300 has-checked:bg-brand-50/60',
                            'border-red-300' => $errors->has('consent'),
                            'border-zinc-200' => ! $errors->has('consent'),
                        ])>
                            <input type="checkbox" id="consent" name="consent" value="1" required @checked(! empty($input['consent'])) class="mt-0.5 size-5 shrink-0 accent-brand-600" {!! $invalid('consent') !!}>
                            <span>{{ __('J\'accepte que ces informations soient transmises à :name pour traiter ma demande. Elles sont supprimées après :months mois.', ['name' => $company->name, 'months' => config('rappelo.retention_months')]) }} <a href="{{ route('legal.privacy', ['lang' => app()->getLocale()]) }}" target="_blank" rel="noopener" class="font-medium text-brand-700 underline underline-offset-2">{{ __('Protection de vos données') }}</a></span>
                        </label>
                        @include('public.field-error', ['id' => 'consent-error', 'message' => $errors->first('consent')])
                    </div>

                    @if ($turnstileSiteKey)
                        <div class="cf-turnstile" data-sitekey="{{ $turnstileSiteKey }}" data-language="{{ app()->getLocale() }}" data-size="flexible"></div>
                        <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
                    @endif
                    @error('captcha')
                        <p id="captcha" class="flex gap-2 rounded-xl border border-red-200 bg-red-50 p-3 text-sm text-red-800" role="alert">
                            <flux:icon.exclamation-circle variant="mini" class="mt-0.5 shrink-0 text-red-600" />
                            <span>{{ $message }}</span>
                        </p>
                    @enderror

                    <div>
                        <button type="submit"
                                class="group inline-flex min-h-14 w-full items-center justify-center gap-2.5 rounded-xl bg-brand-600 px-5 text-lg font-semibold text-white shadow-sm transition hover:bg-brand-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600 active:scale-[0.99] disabled:cursor-wait disabled:bg-brand-500">
                            <svg class="hidden size-5 animate-spin group-disabled:block" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                <circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3" class="opacity-25" />
                                <path d="M22 12a10 10 0 0 0-10-10" stroke="currentColor" stroke-width="3" stroke-linecap="round" />
                            </svg>
                            <flux:icon.paper-airplane variant="mini" class="group-disabled:hidden" />
                            <span data-label>{{ __('Envoyer ma demande') }}</span>
                        </button>
                        <p class="mt-3 flex items-start justify-center gap-1.5 text-center text-sm text-zinc-600">
                            <flux:icon.clock variant="micro" class="mt-0.5 shrink-0 text-zinc-400" />
                            <span>{{ $responsePromise }}</span>
                        </p>
                    </div>
                </div>
            </form>

            <script>
                (function () {
                    var form = document.getElementById('lead-form');
                    var urgent = document.getElementById('is-urgent');
                    var urgentCall = document.getElementById('urgent-call');
                    var urgentNotAllowed = document.getElementById('urgent-not-allowed');
                    var submitButton = form.querySelector('button[type="submit"]');
                    var submitLabel = submitButton.querySelector('[data-label]');
                    var submitText = submitLabel.textContent;

                    function selectedType() {
                        return form.querySelector('input[name="service_type_id"]:checked');
                    }

                    function refresh() {
                        var type = selectedType();

                        form.querySelectorAll('.triage').forEach(function (block) {
                            var visible = type && block.dataset.serviceType === type.value;
                            block.classList.toggle('hidden', ! visible);
                            block.disabled = ! visible;
                        });

                        if (urgent) {
                            var allowed = ! type || type.dataset.urgentAllowed === '1';
                            urgent.disabled = ! allowed;
                            if (! allowed) { urgent.checked = false; }
                            urgentNotAllowed.classList.toggle('hidden', allowed);
                            urgentCall.classList.toggle('hidden', ! urgent.checked);
                        }
                    }

                    form.addEventListener('change', refresh);
                    form.addEventListener('submit', function () {
                        submitButton.disabled = true;
                        submitLabel.textContent = @js(__('Envoi en cours…'));
                    });
                    window.addEventListener('pageshow', function () {
                        submitButton.disabled = false;
                        submitLabel.textContent = submitText;
                    });
                    refresh();

                    var errors = document.getElementById('form-errors');
                    if (errors) { errors.focus(); }

                    /* Photo picker: previews, removal and a limit of 5, while keeping the native input. */
                    var max = 5;
                    var maxEdge = @js(\App\Support\PhotoOptimizer::MAX_EDGE);
                    var input = document.getElementById('photos');
                    var dropzone = document.getElementById('photo-dropzone');
                    var dropzoneLabel = document.getElementById('photo-dropzone-label');
                    var previews = document.getElementById('photo-previews');
                    var count = document.getElementById('photo-count');
                    var template = document.getElementById('photo-preview-template');
                    var texts = {
                        preparing: @js(__('Préparation des photos…')),
                        add: @js(__('Ajouter des photos')),
                        addMore: @js(__('Ajouter d\'autres photos')),
                        one: @js(__('1 photo sur :max')),
                        many: @js(__(':count photos sur :max')),
                        limit: @js(__('Vous pouvez envoyer 5 photos au maximum.')),
                    };
                    var canEdit = (function () {
                        try { return typeof DataTransfer === 'function' && new DataTransfer().items !== undefined; } catch (e) { return false; }
                    })();
                    var files = [];
                    var urls = [];
                    var limitReached = false;

                    function render() {
                        urls.forEach(function (url) { URL.revokeObjectURL(url); });
                        urls = [];
                        previews.innerHTML = '';

                        files.forEach(function (file, index) {
                            var item = template.content.firstElementChild.cloneNode(true);
                            var image = item.querySelector('img');
                            var fallback = item.querySelector('[data-fallback]');
                            var url = URL.createObjectURL(file);
                            urls.push(url);
                            item.querySelector('[data-name]').textContent = file.name;
                            image.onerror = function () {
                                image.hidden = true;
                                fallback.hidden = false;
                            };
                            image.src = url;
                            var remove = item.querySelector('[data-remove]');
                            if (canEdit) {
                                remove.addEventListener('click', function () {
                                    files.splice(index, 1);
                                    limitReached = false;
                                    sync();
                                    input.focus();
                                });
                            } else {
                                remove.remove();
                            }
                            previews.appendChild(item);
                        });

                        previews.hidden = files.length === 0;
                        count.hidden = files.length === 0;
                        count.textContent = (files.length === 1 ? texts.one : texts.many)
                            .replace(':count', files.length)
                            .replace(':max', max) + (limitReached ? ' · ' + texts.limit : '');
                        dropzone.hidden = canEdit && files.length >= max;
                        dropzoneLabel.textContent = files.length ? texts.addMore : texts.add;
                    }

                    function sync() {
                        if (canEdit) {
                            var transfer = new DataTransfer();
                            files.forEach(function (file) { transfer.items.add(file); });
                            input.files = transfer.files;
                        }
                        render();
                    }

                    /*
                     * Phone photos weigh several MB: shrink them here, so they leave fast on a
                     * mobile network and never exceed the server's limit. It also drops their
                     * GPS position. A photo the browser cannot read is sent as it is.
                     */
                    function shrink(file) {
                        return new Promise(function (resolve) {
                            var url = URL.createObjectURL(file);
                            var image = new Image();
                            var finish = function (result) { URL.revokeObjectURL(url); resolve(result); };
                            image.onerror = function () { finish(file); };
                            image.onload = function () {
                                try {
                                    var ratio = Math.min(1, maxEdge / Math.max(image.naturalWidth, image.naturalHeight));
                                    var canvas = document.createElement('canvas');
                                    canvas.width = Math.max(1, Math.round(image.naturalWidth * ratio));
                                    canvas.height = Math.max(1, Math.round(image.naturalHeight * ratio));
                                    var context = canvas.getContext('2d');
                                    context.fillStyle = '#fff';
                                    context.fillRect(0, 0, canvas.width, canvas.height);
                                    context.drawImage(image, 0, 0, canvas.width, canvas.height);
                                    canvas.toBlob(function (blob) {
                                        finish(blob ? new File([blob], file.name.replace(/\.[^.]*$/, '') + '.jpg', { type: 'image/jpeg' }) : file);
                                    }, 'image/jpeg', 0.85);
                                } catch (e) {
                                    finish(file);
                                }
                            };
                            image.src = url;
                        });
                    }

                    function addFiles(list) {
                        var incoming = Array.prototype.slice.call(list);
                        if (! canEdit) {
                            files = incoming;
                            limitReached = files.length > max;
                            render();
                            return;
                        }
                        var room = max - files.length;
                        limitReached = incoming.length > room;
                        setBusy(true);
                        Promise.all(incoming.slice(0, room).map(shrink)).then(function (ready) {
                            files = files.concat(ready).slice(0, max);
                            sync();
                            setBusy(false);
                        });
                    }

                    /* The request waits for the photos: sent too early, it would leave without them. */
                    function setBusy(busy) {
                        submitButton.disabled = busy;
                        input.disabled = busy;
                        submitLabel.textContent = busy ? texts.preparing : submitText;
                    }

                    input.addEventListener('change', function () { addFiles(input.files); });

                    ['dragenter', 'dragover'].forEach(function (name) {
                        dropzone.addEventListener(name, function (event) {
                            event.preventDefault();
                            dropzone.setAttribute('data-dragging', '');
                        });
                    });
                    ['dragleave', 'drop'].forEach(function (name) {
                        dropzone.addEventListener(name, function () { dropzone.removeAttribute('data-dragging'); });
                    });
                    dropzone.addEventListener('drop', function (event) {
                        event.preventDefault();
                        if (event.dataTransfer && event.dataTransfer.files.length) {
                            addFiles(event.dataTransfer.files);
                        }
                    });
                })();
            </script>
        @endif
    </div>
</x-layouts::public>
