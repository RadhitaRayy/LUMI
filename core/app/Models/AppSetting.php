<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * Platform settings managed from Lumi Console. Always a single row.
 *
 * @property bool $registration_open
 * @property bool $require_email_verification
 * @property int $default_daily_quota
 * @property float $default_monthly_credits
 * @property string|null $system_prompt
 * @property string|null $web_search_driver
 * @property string|null $web_search_api_key
 * @property bool $web_search_enabled
 * @property bool $image_gen_enabled
 * @property string|null $image_gen_driver
 * @property string|null $image_gen_model
 * @property string|null $image_gen_api_key
 * @property string|null $image_gen_account_id
 * @property float $image_gen_credits
 */
#[Fillable([
    'registration_open',
    'require_email_verification',
    'default_daily_quota',
    'default_monthly_credits',
    'system_prompt',
    'web_search_driver',
    'web_search_api_key',
    'web_search_enabled',
    'image_gen_enabled',
    'image_gen_driver',
    'image_gen_model',
    'image_gen_api_key',
    'image_gen_account_id',
    'image_gen_credits',
])]
class AppSetting extends Model
{
    protected function casts(): array
    {
        return [
            'registration_open' => 'boolean',
            'require_email_verification' => 'boolean',
            'default_daily_quota' => 'integer',
            'default_monthly_credits' => 'float',
            'web_search_api_key' => 'encrypted',
            'web_search_enabled' => 'boolean',
            'image_gen_enabled' => 'boolean',
            'image_gen_api_key' => 'encrypted',
            'image_gen_credits' => 'float',
        ];
    }

    /** The settings row, created with defaults if it is missing. */
    public static function current(): self
    {
        return static::query()->oldest('id')->first()
            ?? static::query()->create([
                'registration_open' => true,
                'require_email_verification' => true,
                'default_daily_quota' => 30,
                'default_monthly_credits' => 500.00,
            ])->refresh();
    }
}
