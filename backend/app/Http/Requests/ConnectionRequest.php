<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ConnectionRequest extends FormRequest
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
            'name' => ['required', 'string', 'max:100'],
            'chatbot_url' => ['required', 'url:http,https', 'max:255'],
            'project_slug' => ['required', 'string', 'max:100'],
            'data_api_url' => ['required', 'url:http,https', 'max:255'],
            'secret' => [$this->route('connection') ? 'nullable' : 'required', 'string', 'max:255'],
        ];
    }
}
