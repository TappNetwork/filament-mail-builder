<?php

namespace Tapp\FilamentMailBuilder\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * A template key the app sends, pointing at the version that is live.
 *
 * @property int $id
 * @property string $key
 * @property string $name
 * @property int|null $published_version_id
 */
class EmailTemplate extends Model
{
    protected $table = 'email_templates';

    protected $fillable = [
        'key',
        'name',
    ];

    /**
     * @return HasMany<EmailTemplateVersion, $this>
     */
    public function versions(): HasMany
    {
        return $this->hasMany(EmailTemplateVersion::class)->orderByDesc('number');
    }

    /**
     * @return BelongsTo<EmailTemplateVersion, $this>
     */
    public function publishedVersion(): BelongsTo
    {
        return $this->belongsTo(EmailTemplateVersion::class, 'published_version_id');
    }

    /**
     * @return HasOne<EmailTemplateVersion, $this>
     */
    public function latestVersion(): HasOne
    {
        return $this->hasOne(EmailTemplateVersion::class)->latestOfMany('number');
    }
}
