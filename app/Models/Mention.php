<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $listen_id
 * @property int $user_id
 * @property string $platform
 * @property string $external_id
 * @property string $author_name
 * @property string $author_handle
 * @property string $body
 * @property string $url
 * @property Carbon|null $posted_at
 * @property bool $sensitive
 * @property bool $drafting
 * @property string|null $reply_reason
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'listen_id',
    'user_id',
    'platform',
    'external_id',
    'author_name',
    'author_handle',
    'body',
    'url',
    'posted_at',
    'sensitive',
    'drafting',
    'reply_reason',
])]
class Mention extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'posted_at' => 'datetime',
            'sensitive' => 'boolean',
            'drafting' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<Listen, $this>
     */
    public function listen(): BelongsTo
    {
        return $this->belongsTo(Listen::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return HasOne<Suggestion, $this>
     */
    public function suggestion(): HasOne
    {
        return $this->hasOne(Suggestion::class);
    }
}
