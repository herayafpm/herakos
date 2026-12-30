<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Inquiry extends Model
{
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'property_id',
        'unit_id',
        'name',
        'email',
        'phone',
        'message',
        'status',
    ];

    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            'new' => 'Baru',
            'contacted' => 'Dihubungi',
            'closed' => 'Selesai',
            default => ucfirst((string) $this->status),
        };
    }
}
