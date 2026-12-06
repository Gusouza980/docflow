<?php

namespace App\Http\Requests\Web;

use Illuminate\Support\Arr;

class UpdateProposalRequest extends StoreProposalRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return Arr::except(parent::rules(), ['status']);
    }
}
