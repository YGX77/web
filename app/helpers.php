<?php

use App\Models\Setting;

if (! function_exists('setting')) {
    function setting(string $key, $default = null)
    {
        try {
            return Setting::get($key, $default);
        } catch (\Throwable) {
            return $default;
        }
    }
}

if (! function_exists('feature')) {
    /** Whether a platform feature is switched on (Admin → الميزات). */
    function feature(string $key): bool
    {
        return app(\App\Support\Features::class)->enabled($key);
    }
}

if (! function_exists('money')) {
    function money($amount, ?string $currency = null): string
    {
        $currency ??= config('lms.currency');
        $amount = (float) $amount;

        return ($amount == floor($amount) ? number_format($amount) : number_format($amount, 2)).' '.$currency;
    }
}

if (! function_exists('lines')) {
    /** Splits a multi-line text field into a clean array. */
    function lines(?string $text): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', (string) $text))));
    }
}
