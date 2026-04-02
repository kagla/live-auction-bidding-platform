<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreAuctionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $rules = [
            'title' => ['required', 'max:255'],
            'description' => ['required'],
            'category_id' => ['required', 'exists:categories,id'],
            'starting_price' => ['required', 'numeric', 'min:1000'],
            'buy_now_price' => ['nullable', 'numeric', 'gt:starting_price'],
            'bid_increment' => ['required', 'numeric', 'min:100'],
            'starts_at' => ['required', 'date', 'after:now'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
        ];

        if ($this->isMethod('POST')) {
            $rules['images'] = ['required', 'array', 'min:1'];
            $rules['images.*'] = ['image', 'max:2048'];
        } else {
            $rules['images'] = ['nullable', 'array'];
            $rules['images.*'] = ['image', 'max:2048'];
        }

        return $rules;
    }

    public function messages(): array
    {
        return [
            'title.required' => '제목을 입력해주세요.',
            'title.max' => '제목은 최대 255자까지 입력 가능합니다.',
            'description.required' => '설명을 입력해주세요.',
            'images.required' => '이미지를 최소 1개 이상 업로드해주세요.',
            'images.min' => '이미지를 최소 1개 이상 업로드해주세요.',
            'images.*.image' => '유효한 이미지 파일을 업로드해주세요.',
            'images.*.max' => '이미지 파일 크기는 최대 2MB까지 가능합니다.',
            'category_id.required' => '카테고리를 선택해주세요.',
            'category_id.exists' => '유효한 카테고리를 선택해주세요.',
            'starting_price.required' => '시작 가격을 입력해주세요.',
            'starting_price.numeric' => '시작 가격은 숫자여야 합니다.',
            'starting_price.min' => '시작 가격은 최소 1,000원 이상이어야 합니다.',
            'buy_now_price.numeric' => '즉시 구매가는 숫자여야 합니다.',
            'buy_now_price.gt' => '즉시 구매가는 시작 가격보다 커야 합니다.',
            'bid_increment.required' => '입찰 단위를 입력해주세요.',
            'bid_increment.numeric' => '입찰 단위는 숫자여야 합니다.',
            'bid_increment.min' => '입찰 단위는 최소 100원 이상이어야 합니다.',
            'starts_at.required' => '시작 시간을 입력해주세요.',
            'starts_at.date' => '유효한 시작 시간을 입력해주세요.',
            'starts_at.after' => '시작 시간은 현재 시간 이후여야 합니다.',
            'ends_at.required' => '종료 시간을 입력해주세요.',
            'ends_at.date' => '유효한 종료 시간을 입력해주세요.',
            'ends_at.after' => '종료 시간은 시작 시간 이후여야 합니다.',
        ];
    }
}
