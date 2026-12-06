<?php

namespace App\Http\Requests\Web;

use App\Support\WebOrganizationContext;
use Illuminate\Foundation\Http\FormRequest;

class StoreOnboardingTemplateRequest extends FormRequest
{
    public function authorize(): bool
    {
        $membership = app(WebOrganizationContext::class)->membership($this);

        return $membership !== null && ($membership->isAdmin() || $membership->isManager());
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'is_active' => ['sometimes', 'boolean'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.title' => ['required', 'string', 'max:255'],
            'items.*.description' => ['nullable', 'string', 'max:2000'],
            'items.*.due_in_days' => ['nullable', 'integer', 'min:0', 'max:365'],
        ];
    }
}
