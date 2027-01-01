<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PlatformSetting extends Model
{
    protected $primaryKey = 'key';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'key',
        'value',
        'type',
        'updated_by',
    ];

    public static function getValue(string $key, mixed $default = null): mixed
    {
        $record = static::find($key);
        if (! $record) {
            return $default;
        }

        return match ($record->type) {
            'boolean' => filter_var($record->value, FILTER_VALIDATE_BOOLEAN),
            'integer' => (int) $record->value,
            default => $record->value,
        };
    }

    public static function setValue(string $key, mixed $value, string $type = 'string', ?string $updatedBy = null): void
    {
        $stored = $type === 'boolean' ? ($value ? '1' : '0') : (string) ($value ?? '');

        static::updateOrCreate(
            ['key' => $key],
            [
                'value' => $stored,
                'type' => $type,
                'updated_by' => $updatedBy,
            ]
        );
    }
}
