<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Pengaturan platform (key/value) yang diubah admin dari aplikasi.
 */
class Setting extends Model
{
    protected $table = 'settings';

    protected $primaryKey = 'key';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $guarded = [];

    /** Mode moderasi beasiswa (docs/admin.md §3.1). */
    public const MODERATION_MODE = 'moderation_mode';

    public const MODERATION_MODES = [
        'setelah_tayang' => 'Setelah tayang',
        'sebelum_tayang' => 'Sebelum tayang',
    ];

    public static function get(string $key, ?string $default = null): ?string
    {
        return static::find($key)?->value ?? $default;
    }

    public static function put(string $key, ?string $value): void
    {
        static::updateOrCreate(['key' => $key], ['value' => $value]);
    }

    public static function moderationMode(): string
    {
        $mode = static::get(self::MODERATION_MODE, 'setelah_tayang');

        return array_key_exists($mode, self::MODERATION_MODES) ? $mode : 'setelah_tayang';
    }
}
