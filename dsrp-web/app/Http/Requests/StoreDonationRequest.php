<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreDonationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('items'))) {
            $decoded = json_decode($this->input('items'), true);
            if (is_array($decoded)) {
                $this->merge(['items' => $decoded]);
            }
        }
    }

    public function rules(): array
    {
        return [
            'donation_date' => ['required', 'date'],
            'sumber_donasi' => ['required', 'string', 'max:50'],
            'payment_channel_id' => ['nullable', 'exists:payment_channels,id'],
            'payment_channel_name' => ['required_without:payment_channel_id', 'nullable', 'string', 'max:50'],
            'donor_name' => ['required', 'string', 'max:180'],
            'donor_phone' => ['nullable', 'string', 'max:50'],
            'donor_email' => ['nullable', 'email', 'max:150'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'proof_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'user_id' => ['nullable', 'exists:users,id'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.donation_package_id' => ['nullable', 'exists:donation_packages,id'],
            'items.*.item_name' => ['required_without:items.*.donation_package_id', 'nullable', 'string', 'max:150'],
            'items.*.unit_price' => ['required', 'integer', 'min:100'],
            'items.*.qty' => ['required', 'integer', 'min:1', 'max:1000'],
        ];
    }
}
