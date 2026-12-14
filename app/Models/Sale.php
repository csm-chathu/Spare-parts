<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Sale extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'branch_id', 'invoice_number', 'customer_id', 'user_id', 'subtotal',
        'discount', 'tax', 'tax_rate', 'maintenance_amount', 'total',
        'payment_method', 'payment_status', 'sale_type', 'delivery_status',
        'booking_expires_at', 'delivered_at', 'amount_paid', 'notes',
        'is_draft', 'journal_entry_id', 'sold_at', 'view_token',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $model) {
            if (empty($model->view_token)) {
                $model->view_token = Str::random(32);
            }
        });
    }

    protected $casts = [
        'sold_at'            => 'datetime',
        'booking_expires_at' => 'date',
        'delivered_at'       => 'datetime',
        'subtotal'            => 'float',
        'discount'            => 'float',
        'tax'                 => 'float',
        'tax_rate'            => 'float',
        'maintenance_amount'  => 'float',
        'total'               => 'float',
        'amount_paid'         => 'float',
        'is_draft'            => 'boolean',
    ];

    /** Completed invoices can be edited for this long after they are created */
    public const EDIT_WINDOW_MINUTES = 15;

    /**
     * Seconds left to edit a completed invoice. Counted from its first ledger entry, which is when a
     * draft became an invoice; later edits replace that entry but do not restart the clock.
     */
    public function getEditSecondsLeftAttribute(): int
    {
        // A recorded customer payment has its own ledger entry, so the invoice is locked after it
        if ($this->is_draft || JournalEntry::where('reference_type', 'CustomerPayment')->where('reference_id', $this->id)->exists()) {
            return 0;
        }
        $invoicedAt = JournalEntry::withTrashed()
            ->where('reference_type', 'Sale')
            ->where('reference_id', $this->id)
            ->min('created_at');
        $deadline = Carbon::parse($invoicedAt ?? $this->created_at)->addMinutes(self::EDIT_WINDOW_MINUTES);

        return max(0, $deadline->getTimestamp() - now()->getTimestamp());
    }

    /** Invoices a customer still owes money on. Uncollected bookings are settled on delivery instead. */
    public function scopeDue($query)
    {
        return $query->where('is_draft', false)
            ->whereIn('payment_status', ['pending', 'partial'])
            ->where(fn($q) => $q->where('sale_type', '!=', 'booking')->orWhere('delivery_status', '!=', 'booked'));
    }

    /** When the completed invoice was last edited (from the audit log), or null if never */
    public function getEditedAtAttribute(): ?string
    {
        return AuditLog::where('model_type', 'Sale')
            ->where('model_id', $this->id)
            ->where('action', 'sale_updated')
            ->latest('id')
            ->first()?->created_at?->toIso8601String();
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function items()
    {
        return $this->hasMany(SaleItem::class);
    }

    public function customerBill()
    {
        return $this->hasOne(CustomerBill::class);
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function journalEntry()
    {
        return $this->belongsTo(JournalEntry::class);
    }

    public function returns()
    {
        return $this->hasMany(SaleReturn::class);
    }
}
