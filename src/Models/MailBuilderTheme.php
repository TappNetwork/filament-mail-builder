<?php

namespace Tapp\FilamentMailBuilder\Models;

use Illuminate\Database\Eloquent\Model;

class MailBuilderTheme extends Model
{
    protected $table = 'mail_builder_themes';

    protected $fillable = [
        'settings',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'settings' => 'array',
        ];
    }
}
