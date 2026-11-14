<?php

namespace App\Http\Requests\Promotions;

use App\Models\Promotion;

class StorePromotionRequest extends PromotionRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Promotion::class) ?? false;
    }
}
