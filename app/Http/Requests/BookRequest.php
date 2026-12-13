<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BookRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isManager() ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['isbn' => preg_replace('/[^0-9Xx]/', '', (string) $this->isbn)]);
    }

    public function rules(): array
    {
        $bookId = $this->route('book')?->id;

        return [
            'title' => ['required', 'string', 'max:255'],
            'isbn' => ['required', 'regex:/^(\d{9}[\dXx]|\d{13})$/', Rule::unique('books', 'isbn')->ignore($bookId)],
            'description' => ['required', 'string', 'min:10', 'max:5000'],
            'authors' => ['required', 'string', 'max:255'],
            'publisher' => ['nullable', 'string', 'max:255'],
            'published_year' => ['nullable', 'integer', 'min:1000', 'max:' . (date('Y') + 1)],
            'category_id' => ['required', 'exists:categories,id'],
            'add_copies' => [$bookId ? 'nullable' : 'required', 'integer', 'min:' . ($bookId ? 0 : 1), 'max:50'],
        ];
    }

    public function attributes(): array
    {
        return [
            'title' => 'Номын нэр', 'isbn' => 'ISBN', 'description' => 'Агуулга', 'authors' => 'Зохиогч',
            'publisher' => 'Хэвлэлийн газар', 'published_year' => 'Хэвлэсэн он', 'category_id' => 'Ангилал',
            'add_copies' => 'Хувийн тоо',
        ];
    }

    public function messages(): array
    {
        return [
            'required' => ':attribute заавал бөглөнө.',
            'isbn.regex' => 'ISBN 10 эсвэл 13 оронтой байна.',
            'isbn.unique' => 'Энэ ISBN-тэй ном бүртгэлтэй байна.',
            'integer' => ':attribute тоо байна.',
            'min' => ':attribute хэт бага байна.',
            'max' => ':attribute хэт их байна.',
        ];
    }
}
