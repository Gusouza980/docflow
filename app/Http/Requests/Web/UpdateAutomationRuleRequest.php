<?php

namespace App\Http\Requests\Web;

use Illuminate\Foundation\Http\FormRequest;

class UpdateAutomationRuleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->route('automationRule')) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'task_template_id' => ['nullable', 'integer', 'exists:task_templates,id'],
            'message_template_id' => ['nullable', 'integer', 'exists:message_templates,id'],
        ];
    }
}
