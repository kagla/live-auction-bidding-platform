<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreAutoBidRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $auction = $this->route('auction');
        $minAmount = bcadd($auction->current_price, $auction->bid_increment, 2);

        return [
            'max_amount' => ['required', 'numeric', 'min:' . $minAmount],
        ];
    }

    public function messages(): array
    {
        $auction = $this->route('auction');
        $minAmount = bcadd($auction->current_price, $auction->bid_increment, 2);

        return [
            'max_amount.required' => '최대 입찰 금액을 입력해주세요.',
            'max_amount.numeric' => '최대 입찰 금액은 숫자여야 합니다.',
            'max_amount.min' => '최대 입찰 금액은 최소 ' . number_format($minAmount) . '원 이상이어야 합니다.',
        ];
    }
}
