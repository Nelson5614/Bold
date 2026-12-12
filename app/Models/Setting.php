<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    protected $fillable = ['key', 'value'];

    // The platforms the admin can fill in, in display order
    public const SOCIALS = [
        'whatsapp' => 'WhatsApp',
        'instagram' => 'Instagram',
        'facebook' => 'Facebook',
        'tiktok' => 'TikTok',
        'x' => 'X',
        'youtube' => 'YouTube',
        'pinterest' => 'Pinterest',
    ];

    public static function get(string $key): ?string
    {
        return once(fn () => static::pluck('value', 'key'))->get($key);
    }

    public static function put(string $key, ?string $value): void
    {
        static::updateOrCreate(['key' => $key], ['value' => $value]);
    }

    // Only the platforms that have a value: [{key, label, url, handle}]
    public static function socials(): array
    {
        return collect(self::SOCIALS)
            ->map(function ($label, $key) {
                $value = static::get($key);
                if (! $value) {
                    return null;
                }

                return [
                    'key' => $key,
                    'label' => $label,
                    'url' => $key === 'whatsapp' ? static::whatsappUrl() : $value,
                    'handle' => $key === 'whatsapp' ? static::whatsappDisplay() : null,
                ];
            })
            ->filter()
            ->values()
            ->all();
    }

    // wa.me link, optionally with a message already typed in
    public static function whatsappUrl(?string $message = null): ?string
    {
        $number = static::get('whatsapp');
        if (! $number) {
            return null;
        }

        return "https://wa.me/{$number}" . ($message ? '?text=' . rawurlencode($message) : '');
    }

    // 26659818064 -> +266 5981 8064
    public static function whatsappDisplay(): ?string
    {
        $number = static::get('whatsapp');
        if (! $number) {
            return null;
        }
        if (str_starts_with($number, '266') && strlen($number) === 11) {
            return '+266 ' . substr($number, 3, 4) . ' ' . substr($number, 7);
        }

        return '+' . $number;
    }
}
