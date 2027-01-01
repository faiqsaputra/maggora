<?php

namespace App\Http\Requests\Restaurant;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RestaurantProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'restaurant';
    }

    protected function prepareForValidation(): void
    {
        $fields = [
            'business_name',
            'business_type',
            'phone',
            'business_address',
            'pickup_address',
        ];

        $data = [];

        foreach ($fields as $field) {
            if (is_string($this->input($field))) {
                $data[$field] = trim($this->input($field));
            }
        }

        $this->merge($data);
    }

    public function rules(): array
    {
        return [
            'business_name' => [
                'required',
                'string',
                'min:2',
                'max:255',
            ],
            'business_type' => [
                'required',
                'string',
                Rule::in([
                    'restaurant',
                    'catering',
                    'cafe',
                    'warung',
                    'hotel',
                    'umkm_kuliner',
                    'lainnya',
                ]),
            ],
            'phone' => [
                'required',
                'string',
                'max:20',
                'regex:/^[0-9+\s().-]{8,20}$/',
            ],
            'business_address' => [
                'required',
                'string',
                'min:5',
                'max:2000',
            ],
            'pickup_address' => [
                'required',
                'string',
                'min:5',
                'max:2000',
            ],
            'estimated_daily_waste_kg' => [
                'required',
                'numeric',
                'min:0.01',
                'max:99999999.99',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'business_name.required' => 'Nama usaha wajib diisi.',
            'business_name.min' => 'Nama usaha minimal 2 karakter.',
            'business_type.required' => 'Jenis usaha wajib dipilih.',
            'business_type.in' => 'Jenis usaha tidak valid.',
            'phone.required' => 'Nomor telepon wajib diisi.',
            'phone.regex' => 'Format nomor telepon tidak valid.',
            'business_address.required' => 'Alamat usaha wajib diisi.',
            'business_address.min' => 'Alamat usaha terlalu pendek.',
            'pickup_address.required' => 'Alamat penjemputan wajib diisi.',
            'pickup_address.min' => 'Alamat penjemputan terlalu pendek.',
            'estimated_daily_waste_kg.required' => 'Estimasi limbah harian wajib diisi.',
            'estimated_daily_waste_kg.numeric' => 'Estimasi limbah harus berupa angka.',
            'estimated_daily_waste_kg.min' => 'Estimasi limbah minimal 0,01 kg.',
            'estimated_daily_waste_kg.max' => 'Estimasi limbah melebihi batas yang diizinkan.',
        ];
    }
}