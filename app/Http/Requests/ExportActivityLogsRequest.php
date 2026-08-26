<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ExportActivityLogsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'keyword' => ['nullable', 'string', 'max:255'],
            'ip_filter' => ['nullable', 'string', 'max:255'],
            'template_path' => ['nullable', 'string'],
            'saved_filter' => ['nullable', 'string'],
        ];
    }
}
