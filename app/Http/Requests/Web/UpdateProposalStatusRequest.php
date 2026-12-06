<?php

namespace App\Http\Requests\Web;

use App\Models\Lead;
use App\Models\Proposal;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProposalStatusRequest extends FormRequest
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
            'status' => ['required', 'string', Rule::in(array_keys(Proposal::statusLabels()))],
            'create_contract' => ['sometimes', 'boolean'],
        ];
    }
}
