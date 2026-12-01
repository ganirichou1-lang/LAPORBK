<?php

namespace App\Http\Requests\Category;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validasi ubah kategori masalah.
 */
class UpdateCategoryRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    /**
     * Menjalankan proses rules.
     */
    public function rules(): array
    {
        return [
            'nama_kategori' => [
                'required',
                'string',
                'min:3',
                'max:100',
                Rule::unique('tb_kategori_masalah', 'nama_kategori')
                    ->ignore($this->route('category'), 'id_kategori'),
            ],
        ];
    }
}
