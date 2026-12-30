<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PropertyQris extends Model
{
    use HasFactory;

    protected $table = 'property_qris';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'property_id',
        'payload',
        'merchant_name',
        'merchant_city',
        'nmid',
        'is_active',
        'verified_at',
        'updated_by',
    ];

    /**
     * @var list<string>
     */
    protected $hidden = [
        'payload',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'payload' => 'encrypted',
            'is_active' => 'boolean',
            'verified_at' => 'datetime',
        ];
    }

    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
