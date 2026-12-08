<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderDocument extends Model
{
    public const TYPES = [
        'invoice' => 'Facture Client (A4)',
        'delivery_note' => 'Bon de Livraison (A4)',
        'preparation_slip' => 'Bon de Préparation & QC (A5)',
        'shipping_label' => 'Étiquette Thermique (100×150 mm)',
    ];

    public const PREFIXES = [
        'invoice' => 'FAC',
        'delivery_note' => 'BL',
        'preparation_slip' => 'BP',
        'shipping_label' => 'ETQ',
    ];

    protected $fillable = [
        'order_id',
        'document_type',
        'document_number',
        'reprint_count',
        'issued_by',
        'snapshot',
        'issued_at',
        'last_printed_at',
    ];

    protected $casts = [
        'snapshot' => 'array',
        'issued_at' => 'datetime',
        'last_printed_at' => 'datetime',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function issuer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'issued_by');
    }
}
