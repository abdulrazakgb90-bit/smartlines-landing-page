<?php

namespace App\Support;

use App\Models\Lead;
use Illuminate\Database\Eloquent\Builder;

/**
 * Writes leads as CSV. Lead fields come from a public form, so any cell could start with
 * `=`, `+`, `-` or `@` and run as a formula when the file is opened in Excel or Sheets
 * (CSV/formula injection). Such cells get a leading apostrophe so they stay plain text.
 */
class LeadCsv
{
    /** @return array<int, string> */
    public static function headers(): array
    {
        return array_values((array) __('admin.leads.csv'));
    }

    /**
     * @param  resource  $handle
     * @param  Builder<Lead>  $query
     * @param  array<string, string>  $interests  slug => name
     */
    public static function write($handle, Builder $query, array $interests): void
    {
        self::row($handle, self::headers());

        $query->reorder('id', 'desc')->lazyById(500)->each(function (Lead $lead) use ($handle, $interests) {
            self::row($handle, [
                (string) $lead->id,
                (string) $lead->created_at?->format('Y-m-d H:i'),
                self::safe($lead->name),
                self::phone($lead->phone),
                self::safe($lead->email),
                self::safe($lead->company),
                self::safe($lead->interest ? ($interests[$lead->interest] ?? $lead->interest) : ''),
                $lead->contact_method ? __('contact.mail.methods.'.$lead->contact_method->value) : '',
                __('admin.leads.statuses.'.$lead->status->value),
                self::safe($lead->message),
            ]);
        });
    }

    /** A plain phone number such as +971501234567 is safe and should stay readable. */
    private static function phone(string $phone): string
    {
        return preg_match('/^\+?[0-9][0-9 ]*$/', $phone) === 1 ? $phone : self::safe($phone);
    }

    /** Neutralises a cell that a spreadsheet could read as a formula. */
    public static function safe(mixed $value): string
    {
        $text = (string) $value;

        // Spreadsheets ignore leading whitespace and control characters before deciding it is a formula.
        $first = ltrim($text, " \t\r\n\0\x0B");

        if ($text !== '' && (str_contains("=+-@\t\r", $text[0]) || ($first !== '' && str_contains('=+-@', $first[0])))) {
            return "'".$text;
        }

        return $text;
    }

    /**
     * @param  resource  $handle
     * @param  array<int, string>  $cells
     */
    private static function row($handle, array $cells): void
    {
        fputcsv($handle, $cells, ',', '"', '');
    }
}
