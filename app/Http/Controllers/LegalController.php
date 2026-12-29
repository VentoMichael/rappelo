<?php

namespace App\Http\Controllers;

use App\Support\Locales;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Date;

/**
 * Privacy policy, terms and legal notice. The texts are written per language in
 * resources/views/legal; the company details come from RAPPELO_SELLER_*.
 */
class LegalController extends Controller
{
    public function privacy(): View
    {
        return $this->page('privacy', __('Politique de confidentialité'));
    }

    public function terms(): View
    {
        return $this->page('terms', __('Conditions générales'));
    }

    public function notice(): View
    {
        return $this->page('notice', __('Mentions légales'));
    }

    private function page(string $page, string $title): View
    {
        $locale = Locales::isSupported(App::getLocale()) ? App::getLocale() : Locales::DEFAULT;

        $seller = config('rappelo.peppol.seller');
        $hasAddress = filled($seller['address']) && filled($seller['postcode']) && filled($seller['city']);

        return view('legal.page', [
            'title' => $title,
            'content' => "legal.{$locale}.{$page}",
            'updatedAt' => Date::parse(config('rappelo.legal.updated_at'))->locale($locale),
            'seller' => $seller,
            'address' => $hasAddress ? "{$seller['address']}, {$seller['postcode']} {$seller['city']}" : null,
            'host' => config('rappelo.legal.host'),
            'mailProvider' => config('rappelo.legal.mail_provider'),
            'retentionMonths' => config('rappelo.retention_months'),
            'cancelledDays' => config('rappelo.cancelled_retention_days'),
            'graceDays' => config('rappelo.grace_days'),
            'trialDays' => config('rappelo.trial_days'),
            'backupDays' => config('rappelo.backup.keep_days'),
            'usesTurnstile' => filled(config('rappelo.turnstile.site_key')),
        ]);
    }
}
