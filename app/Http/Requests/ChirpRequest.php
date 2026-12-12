<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ChirpRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Both routes already require an authenticated, verified user.
        return $this->routeIs('chirps.store')
            || $this->user()->can('update', $this->route('chirp'));
    }

    public function rules(): array
    {
        return ['message' => ['required', 'string', 'max:255']];
    }
}
