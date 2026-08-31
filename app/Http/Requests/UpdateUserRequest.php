<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('user'));
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($this->route('user'))],
            'role' => ['required', Rule::in(['administrator', 'staff'])],
            'status' => ['required', Rule::in(['active', 'inactive'])],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function ($validator) {
            /** @var User $target */
            $target = $this->route('user');
            $actor = $this->user();

            $roleChangingAway = $this->input('role') !== 'administrator' && $target->role === 'administrator';
            $statusChangingToInactive = $this->input('status') === 'inactive' && $target->status === 'active';

            if ($actor->id === $target->id) {
                if ($statusChangingToInactive) {
                    $validator->errors()->add('status', 'You cannot deactivate your own account.');
                }
                if ($roleChangingAway) {
                    $validator->errors()->add('role', 'You cannot remove your own administrator role.');
                }
                return;
            }

            if (($roleChangingAway || $statusChangingToInactive) && ! $actor->can('deactivate', $target) && ! $actor->can('changeRole', $target)) {
                $validator->errors()->add('role', 'This is the last active administrator. Assign another administrator before changing this.');
            }
        });
    }
}