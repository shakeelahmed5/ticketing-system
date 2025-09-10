<?php

namespace App\Http\Requests;

use App\Models\Ticket;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateTicketRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'status' => ['sometimes', 'string', Rule::in(Ticket::getStatuses())],
            'category' => ['sometimes', 'nullable', 'string', Rule::in(array_keys(\App\Support\TicketCategories::all()))],
            'note' => ['sometimes', 'nullable', 'string', 'max:5000'],
        ];
    }

    /**
     * Get custom messages for validator errors.
     */
    public function messages(): array
    {
        return [
            'status.in' => 'The selected status is invalid.',
            'category.in' => 'The selected category is invalid.',
            'note.max' => 'The note may not be greater than 5000 characters.',
        ];
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        // If category is being updated by user, set category_source to 'user'
        if ($this->has('category') && $this->category !== null) {
            $this->merge([
                'category_source' => 'user'
            ]);
        }
    }
}
