<?php

namespace App\Http\Requests\Web;

use App\Models\Lead;
use Illuminate\Foundation\Http\FormRequest;

class ConvertLeadRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Lead::class) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'start_onboarding' => ['sometimes', 'boolean'],
        ];
    }
}
