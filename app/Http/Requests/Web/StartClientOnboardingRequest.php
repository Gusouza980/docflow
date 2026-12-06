<?php

namespace App\Http\Requests\Web;

use App\Support\WebOrganizationContext;
use Illuminate\Foundation\Http\FormRequest;

class StartClientOnboardingRequest extends FormRequest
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
            'client_id' => ['required', 'integer', 'exists:clients,id'],
        ];
    }
}
