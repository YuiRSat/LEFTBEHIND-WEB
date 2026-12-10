<?php

use App\Models\Setting;

if (! function_exists('get_setting')) {
    function get_setting(string $key, ?string $default = null): ?string
    {
        return Setting::where('user_id', auth()->id())->where('key', $key)->value('value') ?? $default;
    }
}

if (! function_exists('put_setting')) {
    function put_setting(string $key, string $value): void
    {
        Setting::updateOrCreate(['user_id' => auth()->id(), 'key' => $key], ['value' => $value]);
    }
}
