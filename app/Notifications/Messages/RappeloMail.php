<?php

namespace App\Notifications\Messages;

use App\Models\Company;
use Illuminate\Notifications\Messages\MailMessage;

/**
 * An e-mail with a coloured header, and the one thing to remember (a time, a
 * client) in a box of its own.
 */
class RappeloMail extends MailMessage
{
    /**
     * @param  'brand'|'success'|'warning'|'danger'  $tone
     */
    public function tone(string $tone): static
    {
        $this->viewData['tone'] = $tone;

        return $this;
    }

    /**
     * The title in the header, when the subject does not fit there.
     */
    public function headline(string $headline): static
    {
        $this->viewData['headline'] = $headline;

        return $this;
    }

    public function highlight(string ...$lines): static
    {
        $this->viewData['highlight'] = array_values(array_filter($lines, filled(...)));

        return $this;
    }

    /**
     * A code to dial, shown first in the box, exactly as given: Markdown would
     * take the stars of "**61*" for bold text.
     */
    public function dialCode(string $code): static
    {
        $this->viewData['dialCode'] = $code;

        return $this;
    }

    public function codeToDial(): ?string
    {
        return $this->viewData['dialCode'] ?? null;
    }

    /**
     * The client knows their artisan, not Rappelo: the e-mail carries the artisan's name.
     */
    public function onBehalfOf(Company $company): static
    {
        $this->viewData['company'] = $company;

        return $this;
    }

    /**
     * @return list<string>
     */
    public function highlightedLines(): array
    {
        return $this->viewData['highlight'] ?? [];
    }
}
