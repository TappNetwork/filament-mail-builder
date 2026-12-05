<?php

namespace Tapp\FilamentMailBuilder\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Tapp\FilamentMailBuilder\Database\Factories\EmailTemplateFactory;

class EmailTemplate extends Model
{
    use HasFactory;

    protected $table = 'email_templates';

    protected $fillable = [
        'key',
        'name',
        'subject',
        'preview_text',
        'blocks',
        'variables',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'blocks' => 'array',
            'variables' => 'array',
        ];
    }

    protected static function newFactory(): EmailTemplateFactory
    {
        return EmailTemplateFactory::new();
    }

    /**
     * Variable defaults keyed by name.
     *
     * @return array<string, string>
     */
    public function variableDefaults(): array
    {
        $defaults = [];

        foreach ($this->variables ?? [] as $variable) {
            if (! is_array($variable) || empty($variable['name'])) {
                continue;
            }

            $defaults[(string) $variable['name']] = (string) ($variable['default'] ?? '');
        }

        return $defaults;
    }

    public function duplicate(?string $newKey = null): self
    {
        $copy = $this->replicate(['key']);
        $copy->key = $newKey ?: $this->key.'-copy';
        $copy->name = $this->name.' (copy)';
        $copy->save();

        return $copy;
    }
}
