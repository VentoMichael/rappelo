<?php

namespace App\Support;

use App\Models\Appointment;
use Carbon\CarbonInterface;

/**
 * An appointment as an iCalendar file (RFC 5545), which every phone and
 * computer can add to its own calendar.
 */
class CalendarEvent
{
    public function __construct(private readonly Appointment $appointment) {}

    public function toIcs(): string
    {
        $lead = $this->appointment->lead;
        $company = $this->appointment->company;

        $lines = [
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'PRODID:-//Rappelo//Rappelo//FR',
            'METHOD:PUBLISH',
            'BEGIN:VEVENT',
            // Same id for every appointment of a request: adding a moved one replaces the first.
            "UID:rappelo-{$lead->id}@".parse_url((string) config('app.url'), PHP_URL_HOST),
            "SEQUENCE:{$this->appointment->id}",
            'DTSTAMP:'.$this->date(now()),
            'DTSTART:'.$this->date($this->appointment->starts_at),
            'DTEND:'.$this->date($this->appointment->ends_at),
            'SUMMARY:'.$this->escape("{$company->name} – {$lead->title()}"),
            'DESCRIPTION:'.$this->escape($company->formattedPhone()."\n".$lead->trackingUrl()),
        ];

        if (filled($lead->customer->address)) {
            $lines[] = 'LOCATION:'.$this->escape(trim("{$lead->customer->address}, {$lead->customer->postcode}", ', '));
        }

        array_push($lines, 'END:VEVENT', 'END:VCALENDAR');

        return implode("\r\n", array_map($this->fold(...), $lines))."\r\n";
    }

    private function date(CarbonInterface $date): string
    {
        return $date->copy()->utc()->format('Ymd\THis\Z');
    }

    private function escape(string $text): string
    {
        return str_replace(['\\', ';', ',', "\r\n", "\n", "\r"], ['\\\\', '\;', '\,', '\n', '\n', '\n'], $text);
    }

    /**
     * Lines hold 75 bytes at most; the rest continues on the next one after a space.
     */
    private function fold(string $line): string
    {
        $folded = [];

        while (strlen($line) > 74) {
            $part = mb_strcut($line, 0, 74);
            $folded[] = $part;
            $line = substr($line, strlen($part));
        }

        return implode("\r\n ", [...$folded, $line]);
    }
}
