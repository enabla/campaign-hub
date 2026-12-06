<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCitizenViewRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'website_hp' => ['nullable', 'string', 'max:255'], // Honeypot: a filled value is silently discarded by the controller
            'ward_id' => [
                'required',
                'integer',
                Rule::exists('wards', 'id')->where(function ($query): void {
                    $query->whereIn('id', \App\Support\PublicWardScope::query()->select('id'));
                }),
            ],
            'village_id' => [
                'nullable',
                'integer',
                Rule::exists('villages', 'id')->where(fn ($query) => $query->where('ward_id', $this->input('ward_id'))),
            ],
            'custom_village_name' => ['nullable', 'string', 'max:120'],
            'sector_id' => ['nullable', 'integer', Rule::exists('sectors', 'id')],
            'raw_custom_topic' => ['nullable', 'string', 'max:150', 'required_without:sector_id'],
            'sentiment' => ['nullable', 'string', Rule::in(['urgent', 'concern', 'suggestion', 'appreciation'])],
            'message' => ['required', 'string', 'min:10', 'max:2500'],
            'citizen_name' => ['nullable', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:25'],
            'consent_given' => ['accepted'],
        ];
    }
}