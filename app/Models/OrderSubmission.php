<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderSubmission extends Model
{
    protected $fillable = [
        'order_id',
        'source_type',
        'source_text',
        'agent',
        'status',
        'result',
        'processing_time_ms',
        'error_message',
        'reviewed_at',
    ];

    protected $casts = [
        'result' => 'array',
        'processing_time_ms' => 'float',
        'reviewed_at' => 'datetime',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
