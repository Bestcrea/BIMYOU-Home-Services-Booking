<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\PropertyInquiryStatus;
use App\Enums\PropertyInquiryType;
use Database\Factories\PropertyInquiryFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PropertyInquiry extends Model
{
    /** @use HasFactory<PropertyInquiryFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'property_id',
        'user_id',
        'type',
        'name',
        'email',
        'phone',
        'message',
        'preferred_at',
        'scheduled_at',
        'response_note',
        'status',
        'read_at',
        'responded_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => PropertyInquiryType::class,
            'status' => PropertyInquiryStatus::class,
            'preferred_at' => 'datetime',
            'scheduled_at' => 'datetime',
            'responded_at' => 'datetime',
            'read_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Property, $this>
     */
    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
