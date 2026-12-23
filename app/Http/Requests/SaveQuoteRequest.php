<?php

namespace App\Http\Requests;

use App\Models\Customer;
use App\Models\Enquiry;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

class SaveQuoteRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'customer_id' => ['required', 'integer', $this->mine(Customer::class)],
            'enquiry_id' => ['nullable', 'integer', $this->mine(Enquiry::class)],
            'title' => ['required', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'valid_until' => ['required', 'date_format:Y-m-d'],
            'lines' => ['required', 'array', 'min:1', 'max:60'],
            'lines.*.description' => ['required', 'string', 'max:160'],
            'lines.*.quantity_hundredths' => ['required', 'integer', 'min:1', 'max:1000000'],
            'lines.*.unit' => ['required', 'string', 'max:20'],
            'lines.*.unit_price_cents' => ['required', 'integer', 'min:0', 'max:100000000'],
            'lines.*.is_optional' => ['boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'customer_id.required' => 'Choose a customer.',
            'title.required' => 'Say what the job is.',
            'lines.required' => 'Add at least one line.',
            'lines.*.description.required' => 'Describe this line.',
            'lines.*.quantity_hundredths.*' => 'Enter a quantity above zero.',
            'lines.*.unit_price_cents.*' => 'Enter a price.',
        ];
    }

    /** Looks the record up through its model, so another business's id fails. */
    private function mine(string $model): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) use ($model) {
            if (! $model::whereKey($value)->exists()) {
                $fail('That record no longer exists.');
            }
        };
    }
}
