<?php

namespace App\Models\Concerns;

trait HasTranslations
{
    abstract public function getAttribute($key);

    public function trans(string $field, ?string $locale = null): ?string
    {
        $locale ??= app()->getLocale();
        $fallbackLocale = config('app.fallback_locale', 'en');

        $localizedValue = $this->getAttribute("{$field}_{$locale}");
        if (is_string($localizedValue) && $localizedValue !== '') {
            return $localizedValue;
        }

        if ($locale !== $fallbackLocale) {
            $fallbackValue = $this->getAttribute("{$field}_{$fallbackLocale}");
            if (is_string($fallbackValue) && $fallbackValue !== '') {
                return $fallbackValue;
            }
        }

        $baseValue = $this->getAttribute($field);

        return is_string($baseValue) && $baseValue !== '' ? $baseValue : null;
    }
}