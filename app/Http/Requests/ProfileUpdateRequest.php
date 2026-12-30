<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProfileUpdateRequest extends FormRequest
{
    public function rules(): array
    {
        $user = $this->user();

        $phoneRules = in_array($user->role, ['customer', 'agent'], true)
            ? ['required', 'string', 'max:20', 'regex:/^[0-9]+$/']
            : ['sometimes', 'nullable', 'string', 'max:20'];

        $phoneRules[] = Rule::unique('users', 'phone')->ignore($user->id);

        return [
            'name' => ['required', 'string', 'max:255'],

            'email' => [
                'required',
                'string',
                'lowercase',
                'email',
                'max:255',
                Rule::unique(User::class)->ignore($user->id),
            ],

            'phone' => $phoneRules,
        ];
    }
}
