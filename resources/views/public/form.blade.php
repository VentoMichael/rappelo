@php
    $fieldClass = 'mt-1 block w-full rounded-lg border border-zinc-300 bg-white px-3 py-2.5 text-base shadow-sm focus:border-brand-600 focus:ring-2 focus:ring-brand-100 focus:outline-none';
    $labelClass = 'block text-sm font-medium text-zinc-800';
    $selectedServiceType = (int) ($input['service_type_id'] ?? ($serviceTypes->count() === 1 ? $serviceTypes->first()->id : 0));
@endphp

<x-layouts::public :title="__('Demande – :name', ['name' => $company->name])" :embedded="$embedded">
    @unless ($embedded)
        @include('public.company-header', ['company' => $company])
    @endunless

    @include('public.safety-banner')

    @if (! $company->isOperational())
        <div class="mt-5 rounded-xl bg-white p-6 text-center shadow-sm">
            <p class="text-lg">{{ __('Pour joindre :name, appelez le', ['name' => $company->name]) }}</p>
            <a href="tel:{{ $company->phone }}" class="mt-3 inline-block text-2xl font-bold text-brand-700">{{ $company->formattedPhone() }}</a>
        </div>
    @else
        @if ($call)
            <p class="mt-5 rounded-xl bg-brand-50 px-4 py-3 text-sm text-brand-900">
                {{ __('Merci pour votre appel. Décrivez votre demande ci-dessous : :name vous répond rapidement.', ['name' => $company->name]) }}
            </p>
        @endif

        @if ($errors->any())
            <div class="mt-5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">
                <p class="font-semibold">{{ __('Il manque quelques informations :') }}</p>
                <ul class="mt-1 list-disc pl-5">
                    @foreach ($errors->all() as $message)
                        <li>{{ $message }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" enctype="multipart/form-data" id="lead-form"
              action="{{ route($embedded ? 'public.embed.store' : 'public.form.store', $company) }}"
              class="mt-5 space-y-6 rounded-xl bg-white p-4 shadow-sm sm:p-6">
            <input type="hidden" name="src" value="{{ $source->value }}">
            <input type="hidden" name="lang" value="{{ app()->getLocale() }}">
            @if ($call)
                <input type="hidden" name="appel" value="{{ $call->public_token }}">
            @endif

            {{-- Honeypot: humans never see this field. --}}
            <div class="absolute -left-[9999px]" aria-hidden="true">
                <label>{{ __('Ne pas remplir') }} <input type="text" name="website" tabindex="-1" autocomplete="off"></label>
            </div>

            @if ($serviceTypes->isNotEmpty())
                <fieldset>
                    <legend class="{{ $labelClass }}">{{ __('Type d\'intervention') }}</legend>
                    <div class="mt-2 grid gap-2 sm:grid-cols-2">
                        @foreach ($serviceTypes as $serviceType)
                            <label class="flex cursor-pointer items-center gap-3 rounded-lg border border-zinc-300 px-3 py-3 has-checked:border-brand-600 has-checked:bg-brand-50">
                                <input type="radio" name="service_type_id" value="{{ $serviceType->id }}"
                                       data-urgent-allowed="{{ $serviceType->is_urgent_allowed ? '1' : '0' }}"
                                       @checked($selectedServiceType === $serviceType->id) class="size-4 accent-brand-600">
                                <span>{{ $serviceType->label }}</span>
                            </label>
                        @endforeach
                    </div>
                </fieldset>
            @endif

            @if ($company->accepts_urgent)
                <div>
                    <label class="flex items-start gap-3 rounded-lg border border-amber-300 bg-amber-50 px-3 py-3">
                        <input type="checkbox" name="is_urgent" value="1" id="is-urgent" @checked(! empty($input['is_urgent'])) class="mt-1 size-4 accent-amber-600">
                        <span>
                            <span class="font-medium">{{ __('C\'est urgent') }}</span>
                            <span class="block text-sm text-zinc-600">{{ __('Fuite active, plus de chauffage, porte bloquée…') }}</span>
                        </span>
                    </label>
                    <div id="urgent-call" class="mt-3 hidden rounded-lg bg-amber-100 p-4 text-center">
                        <p class="text-sm text-amber-900">{{ __('Pour une urgence, le plus rapide est d\'appeler directement :') }}</p>
                        <a href="tel:{{ $company->phone }}" class="mt-2 inline-flex items-center justify-center rounded-lg bg-amber-600 px-5 py-3 text-lg font-semibold text-white">
                            {{ __('Appeler maintenant · :phone', ['phone' => $company->formattedPhone()]) }}
                        </a>
                        <p class="mt-2 text-xs text-amber-900">{{ __('Vous pouvez aussi envoyer le formulaire : :name sera prévenu immédiatement.', ['name' => $company->name]) }}</p>
                    </div>
                    <p id="urgent-not-allowed" class="mt-2 hidden text-sm text-zinc-600">{{ __('Ce type d\'intervention n\'est pas traité en urgence.') }}</p>
                </div>
            @else
                <p class="rounded-lg bg-zinc-100 px-3 py-3 text-sm text-zinc-700">
                    {{ __(':name ne fait pas d\'interventions urgentes. Votre demande sera traitée selon ses horaires.', ['name' => $company->name]) }}
                </p>
            @endif

            @foreach ($serviceTypes->filter(fn ($serviceType) => filled($serviceType->triage_questions)) as $serviceType)
                <fieldset class="triage hidden space-y-3" data-service-type="{{ $serviceType->id }}" disabled>
                    <legend class="{{ $labelClass }}">{{ __('Quelques questions rapides') }}</legend>
                    @foreach ($serviceType->triage_questions as $index => $question)
                        <div>
                            <p class="text-sm text-zinc-700">{{ $question }}</p>
                            <div class="mt-1 flex flex-wrap gap-2">
                                @foreach ($triageAnswers as $answer)
                                    <label class="cursor-pointer rounded-full border border-zinc-300 px-3 py-1.5 text-sm has-checked:border-brand-600 has-checked:bg-brand-50">
                                        <input type="radio" class="sr-only" name="triage[{{ $index }}]" value="{{ $answer }}" @checked(($input['triage'][$index] ?? null) === $answer)>
                                        {{ __($answer) }}
                                    </label>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </fieldset>
            @endforeach

            <div>
                <label for="description" class="{{ $labelClass }}">{{ __('Décrivez votre demande') }}</label>
                <textarea id="description" name="description" rows="4" required maxlength="3000" class="{{ $fieldClass }}"
                          placeholder="{{ __('Ex. : fuite sous l\'évier de la cuisine depuis ce matin.') }}">{{ $input['description'] ?? '' }}</textarea>
            </div>

            <div>
                <label for="photos" class="{{ $labelClass }}">{{ __('Photos') }} <span class="font-normal text-zinc-500">{{ __('(facultatif, 5 maximum)') }}</span></label>
                <input id="photos" type="file" name="photos[]" accept="image/*" multiple
                       class="mt-1 block w-full text-sm file:mr-3 file:rounded-lg file:border-0 file:bg-brand-50 file:px-4 file:py-2.5 file:font-medium file:text-brand-700">
                <p class="mt-1 text-xs text-zinc-500">{{ __('Une photo aide l\'artisan à venir avec le bon matériel.') }}</p>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <label for="name" class="{{ $labelClass }}">{{ __('Nom') }}</label>
                    <input id="name" name="name" required autocomplete="name" value="{{ $input['name'] ?? '' }}" class="{{ $fieldClass }}">
                </div>
                <div>
                    <label for="phone" class="{{ $labelClass }}">{{ __('Téléphone') }}</label>
                    <input id="phone" name="phone" type="tel" autocomplete="tel" value="{{ $input['phone'] ?? '' }}" class="{{ $fieldClass }}" placeholder="0470 12 34 56">
                </div>
                <div>
                    <label for="email" class="{{ $labelClass }}">{{ __('E-mail') }} <span class="font-normal text-zinc-500">{{ __('(facultatif)') }}</span></label>
                    <input id="email" name="email" type="email" autocomplete="email" value="{{ $input['email'] ?? '' }}" class="{{ $fieldClass }}">
                </div>
                <div>
                    <label for="address" class="{{ $labelClass }}">{{ __('Adresse') }} <span class="font-normal text-zinc-500">{{ __('(facultatif)') }}</span></label>
                    <input id="address" name="address" autocomplete="street-address" value="{{ $input['address'] ?? '' }}" class="{{ $fieldClass }}">
                </div>
                <div>
                    <label for="postcode" class="{{ $labelClass }}">{{ __('Code postal') }}</label>
                    <input id="postcode" name="postcode" required inputmode="numeric" maxlength="4" autocomplete="postal-code" value="{{ $input['postcode'] ?? '' }}" class="{{ $fieldClass }}">
                </div>
            </div>

            <label class="flex items-start gap-3 text-sm text-zinc-700">
                <input type="checkbox" name="consent" value="1" required @checked(! empty($input['consent'])) class="mt-0.5 size-4 accent-brand-600">
                <span>{{ __('J\'accepte que ces informations soient transmises à :name pour traiter ma demande. Elles sont supprimées après :months mois.', ['name' => $company->name, 'months' => config('rappelo.retention_months')]) }}</span>
            </label>

            @if ($turnstileSiteKey)
                <div class="cf-turnstile" data-sitekey="{{ $turnstileSiteKey }}" data-language="{{ app()->getLocale() }}" data-size="flexible"></div>
                <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
            @endif
            @error('captcha')
                <p class="rounded-lg bg-red-50 p-3 text-sm text-red-700">{{ $message }}</p>
            @enderror

            <div>
                <button type="submit" class="w-full rounded-lg bg-brand-600 px-5 py-3.5 text-lg font-semibold text-white shadow-sm hover:bg-brand-700 disabled:opacity-60">
                    {{ __('Envoyer ma demande') }}
                </button>
                <p class="mt-2 text-center text-sm text-zinc-600">{{ $responsePromise }}</p>
            </div>
        </form>

        <script>
            (function () {
                var form = document.getElementById('lead-form');
                var urgent = document.getElementById('is-urgent');
                var urgentCall = document.getElementById('urgent-call');
                var urgentNotAllowed = document.getElementById('urgent-not-allowed');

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
                    form.querySelector('button[type="submit"]').disabled = true;
                    form.querySelector('button[type="submit"]').textContent = @js(__('Envoi en cours…'));
                });
                refresh();
            })();
        </script>
    @endif
</x-layouts::public>
