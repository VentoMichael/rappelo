<?php

namespace App\Http\Requests;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Minishlink\WebPush\ContentEncoding;

class StorePushSubscriptionRequest extends FormRequest
{
    /**
     * Push services of Chrome and Edge, Firefox, Windows and Apple. Our server
     * posts to the address the browser gives, so any other host is refused.
     */
    private const PUSH_HOSTS = ['fcm.googleapis.com', '*.push.services.mozilla.com', '*.notify.windows.com', '*.push.apple.com'];

    /**
     * Rappelo staff looking at an artisan's account must not receive their notifications.
     */
    public function authorize(): bool
    {
        return ! $this->session()->has('impersonator_id');
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'endpoint' => ['required', 'string', 'max:2048', 'url:https', function (string $attribute, mixed $value, Closure $fail): void {
                if (! Str::is(self::PUSH_HOSTS, (string) parse_url((string) $value, PHP_URL_HOST))) {
                    $fail(__('Ce navigateur n\'est pas pris en charge.'));
                }
            }],
            'keys.p256dh' => ['required', 'string', 'max:255'],
            'keys.auth' => ['required', 'string', 'max:255'],
            'encoding' => ['nullable', Rule::enum(ContentEncoding::class)],
        ];
    }
}
