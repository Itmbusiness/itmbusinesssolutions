<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property CarbonInterface $issued_on
 * @property CarbonInterface|null $due_on
 */
#[Fillable(['customer_id', 'lead_id', 'invoice_id', 'quotation_id', 'client_quote_id', 'created_by', 'type', 'layout', 'number', 'issued_on', 'due_on', 'title', 'items', 'total_cents', 'customer_snapshot', 'issuer_snapshot', 'notes', 'payment_method', 'payment_reference'])]
class BusinessDocument extends Model
{
    protected function casts(): array
    {
        return [
            'issued_on' => 'date',
            'due_on' => 'date',
            'items' => 'array',
            'customer_snapshot' => 'array',
            'issuer_snapshot' => 'array',
            'total_cents' => 'integer',
        ];
    }

    /** @return BelongsTo<Customer, $this> */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /** @return BelongsTo<BusinessDocument, $this> */
    public function invoice(): BelongsTo
    {
        return $this->belongsTo(self::class, 'invoice_id');
    }

    /** @return BelongsTo<BusinessDocument, $this> */
    public function quotation(): BelongsTo
    {
        return $this->belongsTo(self::class, 'quotation_id');
    }

    /** @return BelongsTo<ClientQuote, $this> */
    public function clientQuote(): BelongsTo
    {
        return $this->belongsTo(ClientQuote::class);
    }

    /** @return HasMany<BusinessDocument, $this> */
    public function invoices(): HasMany
    {
        return $this->hasMany(self::class, 'quotation_id')->where('type', 'invoice');
    }

    /** @return HasMany<BusinessDocument, $this> */
    public function receipts(): HasMany
    {
        return $this->hasMany(self::class, 'invoice_id')->where('type', 'receipt');
    }

    public function paidCents(): int
    {
        return (int) $this->receipts()->sum('total_cents');
    }

    public function balanceCents(): int
    {
        return max(0, $this->total_cents - $this->paidCents());
    }

    public static function usd(int $cents): string
    {
        return 'US$'.number_format($cents / 100, 2);
    }

    public static function numberFor(self $document): string
    {
        $prefix = ['quotation' => 'QUO', 'invoice' => 'INV', 'receipt' => 'REC'][$document->type];

        return sprintf('ITM-%s-%s-%06d', $prefix, $document->issued_on->format('Y'), $document->id);
    }
}
