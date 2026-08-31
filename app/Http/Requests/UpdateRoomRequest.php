<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateRoomRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('room'));
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'room_number' => [
                'required', 'string', 'max:50',
                Rule::unique('rooms')
                    ->where(fn ($q) => $q->where('building', $this->building))
                    ->ignore($this->route('room')),
            ],
            'building' => ['required', 'string', 'max:255'],
            'floor' => ['required', 'string', 'max:255'],
            'capacity' => ['required', 'integer', 'min:1'],
            'description' => ['nullable', 'string'],
            'status' => ['required', Rule::in(['available', 'unavailable', 'maintenance'])],
            'features' => ['nullable', 'array'],
            'features.*' => [Rule::in(['Projector', 'TV', 'Whiteboard', 'Air Conditioning', 'Computer', 'Sound System'])],
        ];
    }

    public function messages(): array
    {
        return [
            'room_number.unique' => 'This room number is already in use in this building.',
        ];
    }
}