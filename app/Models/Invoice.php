<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Invoice extends Model
{
    protected $fillable = [
        'invoice_number',
        'cayan_quote_id',
        'quote_number',
        'client_name',
        'subtotal',
        'vat_rate',
        'vat_amount',
        'total',
        'status',
        'paid_at',
        'quote_snapshot', // full JSON of the cayan-l quote at time of verification, for audit
        'verified_at',
    ];

    protected $casts = [
        'subtotal'       => 'float',
        'vat_rate'       => 'float',
        'vat_amount'     => 'float',
        'total'          => 'float',
        'paid_at' => 'datetime',
        'quote_snapshot' => 'array',
        'verified_at'    => 'datetime',
    ];

    public function items()
    {
        return $this->hasMany(InvoiceItem::class);
    }

    public static function nextNumber(): string
    {
        $last = self::orderBy('id', 'desc')->value('invoice_number');
        if (! $last) {
            return 'INV-0001';
        }
        preg_match('/(\d+)$/', $last, $m);
        $n = isset($m[1]) ? intval($m[1]) + 1 : 1;

        return 'INV-' . str_pad((string) $n, 4, '0', STR_PAD_LEFT);
    }

    public function payments()
    {
        return $this->hasMany(Payment::class)->orderBy('paid_on')->orderBy('id');
    }

    public function getAmountPaidAttribute()
    {
        return (float) $this->payments()->sum('amount');
    }

    public function getBalanceAttribute()
    {
        return round((float) $this->total - $this->amount_paid, 2);
    }

    public function events()
    {
        return $this->hasMany(InvoiceEvent::class)->orderByDesc('created_at')->orderByDesc('id');
    }

    /** Record something that happened to this invoice. $actor is "sync" or the login name. */
    public function logEvent(string $type, string $description, ?string $actor = null, array $meta = []): void
    {
        $this->events()->create([
            'type'        => $type,
            'description' => $description,
            'actor'       => $actor,
            'meta'        => $meta ?: null,
        ]);
    }
}
