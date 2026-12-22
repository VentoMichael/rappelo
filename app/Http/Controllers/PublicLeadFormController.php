<?php

namespace App\Http\Controllers;

use App\Actions\Leads\CreateLead;
use App\Enums\LeadSource;
use App\Enums\LeadStatus;
use App\Models\Call;
use App\Models\Company;
use App\Models\Lead;
use App\Models\ServiceType;
use App\Rules\ValidPhoneNumber;
use App\Services\Turnstile;
use App\Support\Locales;
use App\Support\PhoneNumber;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\MessageBag;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

/**
 * The public request form. It runs without session or CSRF token so it
 * keeps working inside an iframe on the artisan's site, where browsers
 * often block third-party cookies. Spam is held back by a honeypot field,
 * rate limiting and, when configured, Cloudflare Turnstile.
 */
class PublicLeadFormController extends Controller
{
    public const TRIAGE_ANSWERS = ['Oui', 'Non', 'Je ne sais pas'];

    private const REQUESTS_PER_CONTACT_PER_HOUR = 5;

    public function __construct(private Turnstile $turnstile) {}

    /**
     * Without an explicit ?lang= or a browser language we speak, the form
     * uses the artisan's language.
     */
    private function useCompanyLocaleByDefault(Request $request, Company $company): void
    {
        if (! Locales::isSupported($request->input('lang')) && Locales::fromBrowser($request) === null) {
            App::setLocale($company->preferredLocale());
        }
    }

    public function show(Request $request, Company $company): Response
    {
        $input = $this->inputFromDeclinedLead($company, $request->query('demande'));

        return $this->form($request, $company, embedded: false, input: $input, isForwarded: $input !== []);
    }

    /**
     * A client whose request was declined does not type it again for another
     * artisan. The token is the secret one of their tracking page.
     *
     * @return array<string, mixed>
     */
    private function inputFromDeclinedLead(Company $company, mixed $token): array
    {
        if (! is_string($token) || $token === '') {
            return [];
        }

        $lead = Lead::query()
            ->withoutGlobalScopes()
            ->with(['serviceType' => fn ($query) => $query->withoutGlobalScopes(), 'customer' => fn ($query) => $query->withoutGlobalScopes()])
            ->where('public_token', $token)
            ->where('status', LeadStatus::Declined)
            ->first();

        if ($lead === null) {
            return [];
        }

        return [
            'service_type_id' => $this->serviceTypes($company)->firstWhere('label', $lead->serviceType?->label)?->id,
            'is_urgent' => $lead->is_urgent,
            'description' => $lead->description,
            'name' => $lead->customer->name,
            'phone' => $lead->customer->phone === null ? null : PhoneNumber::format($lead->customer->phone),
            'email' => $lead->customer->email,
            'address' => $lead->customer->address,
            'postcode' => $lead->customer->postcode,
        ];
    }

    public function embed(Request $request, Company $company): Response
    {
        return $this->withFramingPolicy($this->form($request, $company, embedded: true), $company);
    }

    public function store(Request $request, Company $company, CreateLead $createLead): Response|RedirectResponse
    {
        return $this->submit($request, $company, $createLead, embedded: false);
    }

    public function storeEmbed(Request $request, Company $company, CreateLead $createLead): Response|RedirectResponse
    {
        return $this->withFramingPolicy($this->submit($request, $company, $createLead, embedded: true), $company);
    }

    /**
     * @param  array<string, mixed>  $input
     */
    private function form(Request $request, Company $company, bool $embedded, array $input = [], ?MessageBag $errors = null, int $status = 200, bool $isForwarded = false): Response
    {
        $this->useCompanyLocaleByDefault($request, $company);
        $call = $this->callFromLink($company, $request->input('appel'));

        $view = view('public.form', [
            'company' => $company,
            'serviceTypes' => $this->serviceTypes($company),
            'embedded' => $embedded,
            'isForwarded' => $isForwarded,
            'source' => $this->source($request, $call),
            'call' => $call,
            'input' => $input + ['phone' => $call?->from_number ? PhoneNumber::format($call->from_number) : null],
            'triageAnswers' => self::TRIAGE_ANSWERS,
            'responsePromise' => $company->responsePromise(),
            'turnstileSiteKey' => $this->turnstile->isEnabled() ? $this->turnstile->siteKey() : null,
        ]);

        $view->withErrors($errors ?? new MessageBag);

        return response($view, $status);
    }

    private function submit(Request $request, Company $company, CreateLead $createLead, bool $embedded): Response|RedirectResponse
    {
        abort_unless($company->isOperational(), 404);
        $this->useCompanyLocaleByDefault($request, $company);

        if (filled($request->input('website'))) {
            return $this->thanks($company, null, $embedded);
        }

        if (! $this->turnstile->passes($request->string('cf-turnstile-response')->toString(), $request->ip())) {
            $errors = new MessageBag(['captcha' => __('La vérification anti-robot n\'a pas abouti. Réessayez, ou appelez directement le :phone.', ['phone' => $company->formattedPhone()])]);

            return $this->form($request, $company, $embedded, $request->except('photos'), $errors, 422);
        }

        $serviceTypes = $this->serviceTypes($company);
        $validator = Validator::make($request->all(), $this->rules($company, $serviceTypes), $this->messages());

        if ($validator->fails()) {
            return $this->form($request, $company, $embedded, $request->except('photos'), $validator->errors(), 422);
        }

        $data = $validator->validated();
        $contactField = filled($data['phone'] ?? null) ? 'phone' : 'email';
        $contact = PhoneNumber::normalize($data['phone'] ?? null) ?? mb_strtolower((string) $data['email']);

        $alreadySent = $this->alreadySent($company, $contactField, $contact, $data['description']);

        if ($alreadySent !== null) {
            return $this->received($company, $alreadySent, $embedded);
        }

        // Each request texts or e-mails this contact: nobody may use the form to flood someone.
        if (! RateLimiter::attempt('lead-contact:'.sha1($contact), self::REQUESTS_PER_CONTACT_PER_HOUR, fn (): bool => true, 3600)) {
            $errors = new MessageBag([$contactField => __('Plusieurs demandes viennent déjà d\'être envoyées avec ces coordonnées. Appelez directement le :phone.', ['phone' => $company->formattedPhone()])]);

            return $this->form($request, $company, $embedded, $request->except('photos'), $errors, 429);
        }

        $serviceType = $serviceTypes->firstWhere('id', (int) ($data['service_type_id'] ?? 0));
        $call = $this->callFromLink($company, $data['appel'] ?? null);

        $lead = $createLead->handle(
            $company,
            [
                'name' => $data['name'],
                'phone' => $data['phone'] ?? null,
                'email' => $data['email'] ?? null,
                'address' => $data['address'] ?? null,
                'postcode' => $data['postcode'],
                'description' => $data['description'],
                'service_type_id' => $serviceType?->id,
                'is_urgent' => $request->boolean('is_urgent') && $company->accepts_urgent && ($serviceType->is_urgent_allowed ?? true),
                'triage_answers' => $this->triageAnswers($serviceType, $data['triage'] ?? []),
            ],
            $this->source($request, $call),
            $request->file('photos', []),
            $call,
        );

        return $this->received($company, $lead, $embedded);
    }

    private function received(Company $company, Lead $lead, bool $embedded): Response|RedirectResponse
    {
        return $embedded
            ? $this->thanks($company, $lead, embedded: true)
            : redirect()->route('tracking.show', ['token' => $lead->public_token, 'nouveau' => 1]);
    }

    /**
     * The same request sent twice, by a double tap or a page sent again on a slow
     * network: the artisan must not receive it twice.
     */
    private function alreadySent(Company $company, string $contactField, string $contact, string $description): ?Lead
    {
        return Lead::query()
            ->withoutGlobalScopes()
            ->where('company_id', $company->id)
            ->where('description', $description)
            ->where('created_at', '>=', now()->subMinutes(10))
            ->whereHas('customer', fn (Builder $query): Builder => $query->withoutGlobalScopes()->where($contactField, $contact))
            ->first();
    }

    private function thanks(Company $company, ?Lead $lead, bool $embedded): Response
    {
        return response(view('public.thanks', [
            'company' => $company,
            'lead' => $lead,
            'embedded' => $embedded,
            'responsePromise' => $company->responsePromise(),
        ]));
    }

    /**
     * @param  Collection<int, ServiceType>  $serviceTypes
     * @return array<string, mixed>
     */
    private function rules(Company $company, Collection $serviceTypes): array
    {
        return [
            'service_type_id' => [$serviceTypes->isEmpty() ? 'nullable' : 'required', 'integer', Rule::in($serviceTypes->pluck('id'))],
            'is_urgent' => ['nullable', 'boolean'],
            'triage' => ['nullable', 'array'],
            'triage.*' => ['nullable', 'string', Rule::in(self::TRIAGE_ANSWERS)],
            'description' => ['required', 'string', 'max:3000'],
            'photos' => ['nullable', 'array', 'max:5'],
            'photos.*' => ['file', 'mimes:jpg,jpeg,png,webp,heic,heif', 'max:12288'],
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['nullable', 'required_without:email', 'string', 'max:30', new ValidPhoneNumber],
            'email' => ['nullable', 'email', 'max:190'],
            'address' => ['nullable', 'string', 'max:190'],
            'postcode' => ['required', 'regex:/^\d{4}$/'],
            'consent' => ['accepted'],
            'appel' => ['nullable', 'string', 'max:32'],
        ];
    }

    /**
     * @return array<string, string>
     */
    private function messages(): array
    {
        return [
            'service_type_id.required' => __('Choisissez le type d\'intervention.'),
            'service_type_id.in' => __('Choisissez le type d\'intervention.'),
            'description.required' => __('Décrivez votre demande en quelques mots.'),
            'description.max' => __('La description est trop longue (3000 caractères maximum).'),
            'photos.max' => __('Vous pouvez envoyer 5 photos au maximum.'),
            'photos.*.mimes' => __('Les photos doivent être au format JPG, PNG, WEBP ou HEIC.'),
            'photos.*.uploaded' => __('Une photo est trop lourde pour être envoyée. Retirez-la ou choisissez-en une plus petite.'),
            'photos.*.max' => __('Chaque photo doit faire moins de 12 Mo.'),
            'name.required' => __('Indiquez votre nom.'),
            'phone.required_without' => __('Indiquez un numéro de téléphone ou une adresse e-mail.'),
            'email.email' => __('Cette adresse e-mail ne semble pas valide.'),
            'postcode.required' => __('Indiquez votre code postal.'),
            'postcode.regex' => __('Le code postal doit compter 4 chiffres.'),
            'consent.accepted' => __('Merci d\'accepter que vos données soient transmises à l\'artisan.'),
        ];
    }

    /**
     * @return Collection<int, ServiceType>
     */
    private function serviceTypes(Company $company): Collection
    {
        return $company->serviceTypes()->where('active', true)->orderBy('label')->get();
    }

    /**
     * Keep only answers to questions the service type actually asks, keyed by the question.
     *
     * @param  array<int|string, string|null>  $answers
     * @return array<string, string>
     */
    private function triageAnswers(?ServiceType $serviceType, array $answers): array
    {
        $result = [];

        foreach ($serviceType->triage_questions ?? [] as $index => $question) {
            if (filled($answers[$index] ?? null)) {
                $result[$question] = $answers[$index];
            }
        }

        return $result;
    }

    private function callFromLink(Company $company, mixed $token): ?Call
    {
        if (! is_string($token) || $token === '') {
            return null;
        }

        return Call::query()
            ->withoutGlobalScopes()
            ->where('company_id', $company->id)
            ->where('public_token', $token)
            ->whereNull('lead_id')
            ->first();
    }

    private function source(Request $request, ?Call $call): LeadSource
    {
        if ($call !== null) {
            return LeadSource::Call;
        }

        return LeadSource::fromLink($request->input('src'));
    }

    /**
     * The embed form may be framed by the artisan's own sites (or anywhere if none are listed).
     *
     * @template TResponse of SymfonyResponse
     *
     * @param  TResponse  $response
     * @return TResponse
     */
    private function withFramingPolicy(SymfonyResponse $response, Company $company): SymfonyResponse
    {
        $ancestors = blank($company->allowed_embed_domains)
            ? '*'
            : implode(' ', array_map(fn (string $domain): string => 'https://'.$domain, $company->allowed_embed_domains));

        $response->headers->set('Content-Security-Policy', "frame-ancestors 'self' {$ancestors}");

        return $response;
    }
}
