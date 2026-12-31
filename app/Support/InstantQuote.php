<?php

namespace App\Support;

use App\Models\Lead;
use App\Models\Package;
use App\Models\Service;
use App\Models\Setting;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Support\Facades\URL;

/**
 * Builds an instant indicative written quotation directly from a submitted Lead's
 * selected published Package and/or Service prices so customers get immediate clarity.
 */
final class InstantQuote
{
    /**
     * @return array{
     *     reference: string,
     *     issued_date: string,
     *     valid_until: string,
     *     client_name: string,
     *     client_email: string,
     *     client_phone: ?string,
     *     organisation: ?string,
     *     lines: list<array{label: string, description: ?string, amount_label: string, amount_cents: ?int, is_starting: bool}>,
     *     has_priced_items: bool,
     *     has_starting_prices: bool,
     *     subtotal_cents: int,
     *     subtotal_label: ?string,
     *     renewal_cents: ?int,
     *     renewal_label: ?string,
     *     statutory_note: ?string,
     *     turnaround: ?string,
     *     pdf_url: string,
     *     whatsapp_url: ?string,
     *     issuer_name: string,
     *     issuer_phone: ?string,
     *     issuer_email: ?string,
     *     issuer_address: ?string,
     * }
     */
    public static function forLead(Lead $lead): array
    {
        $lead->loadMissing('service');

        $lines = [];
        $subtotalCents = 0;
        $hasPriced = false;
        $hasStarting = false;
        $renewalCents = null;
        $statutoryNote = null;
        $turnaround = null;

        $snapshot = $lead->package_snapshot;
        if (is_array($snapshot) && ! empty($snapshot['name'])) {
            $firstYear = $snapshot['first_year_cents'] ?? null;
            $renewal = isset($snapshot['renewal_cents']) && $snapshot['renewal_cents'] > 0
                ? $snapshot['renewal_cents']
                : null;

            $pricingLines = is_array($snapshot['pricing_lines'] ?? null) ? $snapshot['pricing_lines'] : [];
            if ($pricingLines !== []) {
                foreach ($pricingLines as $item) {
                    if (! is_array($item) || empty($item['label'])) {
                        continue;
                    }
                    $cents = isset($item['amount_cents']) && is_numeric($item['amount_cents']) ? (int) $item['amount_cents'] : null;
                    $lines[] = [
                        'label' => (string) $item['label'],
                        'description' => isset($item['note']) && is_string($item['note']) ? $item['note'] : (string) $snapshot['name'],
                        'amount_label' => $cents !== null ? Package::formatUsd($cents) : 'Confirmed on review',
                        'amount_cents' => $cents,
                        'is_starting' => false,
                    ];
                }
            } else {
                $lines[] = [
                    'label' => (string) $snapshot['name'],
                    'description' => 'Published ITM package scope',
                    'amount_label' => $firstYear !== null ? Package::formatUsd($firstYear) : 'Quoted after brief review',
                    'amount_cents' => $firstYear,
                    'is_starting' => false,
                ];
            }

            if ($firstYear !== null) {
                $subtotalCents += $firstYear;
                $hasPriced = true;
            }
            if ($renewal !== null) {
                $renewalCents = $renewal;
            }
        }

        $service = $lead->service;
        if ($service instanceof Service) {
            $cents = $service->price_cents;
            $isStarting = (bool) $service->price_is_starting;
            $amountLabel = $service->formattedPrice() ?: 'Quoted after scope review';

            $lines[] = [
                'label' => $service->name,
                'description' => $service->summary ?: null,
                'amount_label' => $amountLabel,
                'amount_cents' => $cents,
                'is_starting' => $isStarting,
            ];

            if ($cents !== null) {
                $subtotalCents += $cents;
                $hasPriced = true;
                if ($isStarting) {
                    $hasStarting = true;
                }
            }

            if (filled($service->statutory_fee_summary)) {
                $statutoryNote = (string) $service->statutory_fee_summary;
            } elseif (filled($service->charges_note)) {
                $statutoryNote = (string) $service->charges_note;
            }

            if (filled($service->typical_turnaround)) {
                $turnaround = (string) $service->typical_turnaround;
            }
        }

        $subtotalLabel = $hasPriced
            ? ($hasStarting ? 'From ' : '').Package::formatUsd($subtotalCents)
            : null;

        $renewalLabel = $renewalCents !== null
            ? Package::formatUsd($renewalCents).' / year'
            : null;

        $pdfUrl = URL::temporarySignedRoute(
            'quote.instant-pdf',
            now()->addDays(14),
            ['lead' => $lead->id],
        );

        $summaryParts = ["Hi ITM Business Solutions, I just generated Instant Quotation {$lead->reference}"];
        if ($lines !== []) {
            $names = array_map(fn (array $row): string => $row['label'], array_slice($lines, 0, 3));
            $summaryParts[] = 'for '.implode(', ', $names);
        }
        if ($subtotalLabel !== null) {
            $summaryParts[] = "({$subtotalLabel})";
        }
        $summaryParts[] = 'and would like to proceed.';

        return [
            'reference' => $lead->reference,
            'issued_date' => ($lead->created_at ?? now())->format('j M Y'),
            'valid_until' => ($lead->created_at ?? now())->copy()->addDays(14)->format('j M Y'),
            'client_name' => $lead->name,
            'client_email' => $lead->email,
            'client_phone' => $lead->phone,
            'organisation' => $lead->organisation_name,
            'lines' => $lines,
            'has_priced_items' => $hasPriced,
            'has_starting_prices' => $hasStarting,
            'subtotal_cents' => $subtotalCents,
            'subtotal_label' => $subtotalLabel,
            'renewal_cents' => $renewalCents,
            'renewal_label' => $renewalLabel,
            'statutory_note' => $statutoryNote,
            'turnaround' => $turnaround,
            'pdf_url' => $pdfUrl,
            'whatsapp_url' => WhatsAppLink::url(implode(' ', $summaryParts)),
            'issuer_name' => Setting::get('company.legal_name') ?: (string) config('app.name'),
            'issuer_phone' => Setting::get('contact.phone'),
            'issuer_email' => Setting::get('contact.email'),
            'issuer_address' => Setting::get('contact.address'),
        ];
    }

    public static function renderPdf(Lead $lead): string
    {
        $quote = self::forLead($lead);

        $options = new Options;
        $options->set('defaultFont', 'DejaVu Sans');
        $options->set('isRemoteEnabled', false);
        $options->set('isPhpEnabled', false);
        $options->set('isJavascriptEnabled', false);
        $options->set('isHtml5ParserEnabled', true);

        $pdf = new Dompdf($options);
        $pdf->setPaper('A4');
        $pdf->loadHtml(view('pages.public.instant-quote-pdf', [
            'lead' => $lead,
            'quote' => $quote,
        ])->render());
        $pdf->render();

        return $pdf->output();
    }
}
