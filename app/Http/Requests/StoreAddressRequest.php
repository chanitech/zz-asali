<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAddressRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'label' => ['nullable', 'string', 'max:60'],
            'recipient_name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'regex:/^\+?[0-9\s\-]{7,20}$/'],
            'line1' => ['required', 'string', 'max:255'],
            'line2' => ['nullable', 'string', 'max:255'],
            'city' => ['required', 'string', 'max:120'],
            'region' => ['required', Rule::in(config('shop.regions'))],
            'postal_code' => ['nullable', 'string', 'max:20'],
            'is_default' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'phone.regex' => __('Enter a valid phone number, like +255 712 345 678.'),
            'region.required' => __('Choose your region.'),
            'region.in' => __('Choose your region from the list.'),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'label' => __('label'),
            'recipient_name' => __('name'),
            'phone' => __('phone'),
            'line1' => __('address'),
            'line2' => __('address line 2'),
            'city' => __('city'),
            'region' => __('region'),
            'postal_code' => __('postal code'),
        ];
    }
}
