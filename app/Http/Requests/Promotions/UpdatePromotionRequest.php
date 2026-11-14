<?php

namespace App\Http\Requests\Promotions;

use App\Models\Promotion;

class UpdatePromotionRequest extends PromotionRequest
{
    public function authorize(): bool
    {
        $promotion = $this->promotionForValidation();

        return $promotion !== null && ($this->user()?->can('update', $promotion) ?? false);
    }

    protected function promotionForValidation(): ?Promotion
    {
        $promotion = $this->route('promotion');

        if ($promotion instanceof Promotion) {
            return $promotion;
        }

        return is_numeric($promotion) ? Promotion::find($promotion) : null;
    }
}
