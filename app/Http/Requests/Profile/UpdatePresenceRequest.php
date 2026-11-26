<?php

namespace App\Http\Requests\Profile;

use App\Enums\StatusOnline;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePresenceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isGuruBk() === true;
    }

    public function rules(): array
    {
        return ['status_online' => ['required', Rule::enum(StatusOnline::class)]];
    }
}
