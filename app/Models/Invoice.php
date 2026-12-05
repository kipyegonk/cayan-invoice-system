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
        'due_date',
        'quote_snapshot', // full JSON of the cayan-l quote at time of verification, for audit
        'verified_at',
    ];

    protected $casts = [
        'subtotal'       => 'float',
        'vat_rate'       => 'float',
        'vat_amount'     => 'float',
        'total'          => 'float',
        'paid_at' => 'datetime',
        'due_date' => 'date',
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
        // An audit-log failure must never break the action being logged.
        try {
            $this->events()->create([
                'type'        => $type,
                'description' => $description,
                'actor'       => $actor,
                'meta'        => $meta ?: null,
            ]);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Could not write invoice event: ' . $e->getMessage());
        }
    }

    public static ?string $actorOverride = null;

    protected static function actor(): string
    {
        if (static::$actorOverride) {
            return static::$actorOverride;
        }
        return app()->runningInConsole() ? 'system' : (session('cayan_user.email') ?: 'web');
    }

    protected static function booted(): void
    {
        static::creating(function (Invoice $inv) {
            if (! $inv->due_date) {
                $inv->due_date = now('Africa/Nairobi')->addDays((int) config('services.invoices.due_days', 14))->toDateString();
            }
        });

        static::created(function (Invoice $inv) {
            $inv->logEvent('created', 'Invoice created from quote ' . ($inv->quote_number ?: '#' . $inv->cayan_quote_id), static::actor());
        });

        static::updated(function (Invoice $inv) {
            $actor = static::actor();

            if ($inv->wasChanged('status')) {
                $from = $inv->getOriginal('status');
                if ($inv->status === 'void') {
                    $inv->logEvent('voided', 'Voided: quote ' . $inv->quote_number . ' is no longer invoiceable in cayan-l', $actor);
                } elseif ($from === 'void') {
                    $inv->logEvent('reinstated', 'Reinstated: quote ' . $inv->quote_number . ' is invoiceable again', $actor);
                } elseif ($inv->status === 'paid') {
                    $inv->logEvent('paid', 'Invoice fully paid' . ($actor === 'sync' ? ' (quote was marked paid in cayan-l)' : ''), $actor);
                }
                return;
            }

            if ($inv->wasChanged('total')) {
                $inv->logEvent('updated', 'Updated from quote ' . $inv->quote_number . ': total changed from '
                    . number_format((float) $inv->getOriginal('total'), 2) . ' to ' . number_format((float) $inv->total, 2), $actor);
            } elseif ($inv->wasChanged('quote_snapshot')) {
                $inv->logEvent('updated', 'Quote ' . $inv->quote_number . ' was edited in cayan-l; invoice refreshed', $actor);
            }
        });
    }

    public function getIsOverdueAttribute(): bool
    {
        return in_array($this->status, ['unpaid', 'partial'], true)
            && $this->due_date !== null
            && $this->due_date->toDateString() < now('Africa/Nairobi')->toDateString();
    }
}
