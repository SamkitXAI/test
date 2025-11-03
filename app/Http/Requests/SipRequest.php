<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SipRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Auth handled elsewhere; allow this request to validate the payload.
        return true;
    }

    public function rules(): array
    {
        return [
            'monthly_investment'   => ['required', 'numeric', 'min:1'],
            'expected_return_pct'  => ['required', 'numeric', 'between:0,30'],
            'years'                => ['required', 'integer', 'between:1,50'],
            'save'                 => ['sometimes', 'boolean'], // optional flag
        ];
    }

    public function messages(): array
    {
        return [
            'monthly_investment.required'  => 'Monthly investment is required.',
            'monthly_investment.numeric'   => 'Monthly investment must be a number.',
            'monthly_investment.min'       => 'Monthly investment must be at least 1.',
            'expected_return_pct.required' => 'Expected return (%) is required.',
            'expected_return_pct.numeric'  => 'Expected return (%) must be a number.',
            'expected_return_pct.between'  => 'Expected return (%) must be between 0 and 30.',
            'years.required'               => 'Years is required.',
            'years.integer'                => 'Years must be an integer.',
            'years.between'                => 'Years must be between 1 and 50.',
            'save.boolean'                 => 'Save must be true/false.',
        ];
    }

    // Normalize common truthy/falsey strings from forms/JS
    protected function prepareForValidation(): void
    {
        if ($this->has('save')) {
            $this->merge([
                'save' => filter_var($this->input('save'), FILTER_VALIDATE_BOOL, FILTER_NULL_ON_FAILURE),
            ]);
        }
    }
}
