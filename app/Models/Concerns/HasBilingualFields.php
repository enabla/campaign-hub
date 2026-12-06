<?php

namespace App\Models\Concerns;

trait HasBilingualFields
{
    public function trans(string $field): mixed
    {
        $enField = "{$field}_en";
        $swField = "{$field}_sw";

        if (
            app()->getLocale() === 'sw'
            && ($this->sw_status ?? 'approved') === 'approved'
            && ! blank($this->{$swField} ?? null)
        ) {
            return $this->{$swField};
        }

        return $this->{$enField} ?? null;
    }
}