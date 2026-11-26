<?php

namespace App\Http\Requests\Consultation;

use App\Enums\StatusKonsultasi;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateConsultationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isGuruBk() === true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->filled('tanggal') && $this->filled('jam') && ! $this->filled('jadwal_konsultasi')) {
            $this->merge(['jadwal_konsultasi' => $this->input('tanggal').' '.$this->input('jam')]);
        }
    }

    public function rules(): array
    {
        return [
            'status_konsultasi' => ['required', Rule::enum(StatusKonsultasi::class)],
            'jadwal_konsultasi' => ['nullable', 'date', 'after_or_equal:now'],
            'tanggal' => ['nullable', 'date_format:Y-m-d'],
            'jam' => ['nullable', 'date_format:H:i'],
        ];
    }

    public function messages(): array
    {
        return [
            'status_konsultasi.required' => 'Status konsultasi wajib dipilih.',
            'status_konsultasi.enum' => 'Status konsultasi tidak valid.',
            'jadwal_konsultasi.date' => 'Format jadwal tidak valid.',
            'jadwal_konsultasi.after_or_equal' => 'Jadwal baru tidak boleh di masa lalu.',
        ];
    }
}
