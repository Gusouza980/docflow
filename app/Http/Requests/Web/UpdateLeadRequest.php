<?php

namespace App\Http\Requests\Web;

use Illuminate\Support\Arr;

/**
 * Editing a lead never moves it in the funnel: stage changes go through
 * the dedicated stage endpoint (which also fires automations).
 */
class UpdateLeadRequest extends StoreLeadRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return Arr::except(parent::rules(), ['stage', 'lost_reason']);
    }
}
