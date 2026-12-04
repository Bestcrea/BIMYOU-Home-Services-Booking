<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Favorite extends Model
{
    public const SERVICE = 'service';

    public const PROPERTY = 'property';

    public const PROFESSIONAL = 'professional';

    public const AGENT = 'agent';

    public const TYPES = [self::SERVICE, self::PROPERTY, self::PROFESSIONAL, self::AGENT];

    /**
     * @var list<string>
     */
    protected $fillable = ['user_id', 'type', 'target_id'];

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
