<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateAuctionRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $auction = $this->route('auction');
        return $auction && $auction->user_id === $this->user()->id;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'images' => ['nullable', 'array'],
            'images.*' => ['image', 'mimes:jpeg,png,jpg,gif,webp', 'max:2048'],
            'starting_price' => ['required', 'numeric', 'min:0'],
            'bid_increment' => ['required', 'numeric', 'min:0'],
            'buy_now_price' => ['nullable', 'numeric', 'min:0', 'gt:starting_price'],
            'starts_at' => ['required', 'date', 'after_or_equal:' . now()->subMinutes(5)->toIso8601String()],
            'ends_at' => ['required', 'date', 'after:starts_at'],
            'category' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'title.required' => 'Judul barang wajib diisi.',
            'title.max' => 'Judul barang maksimal 255 karakter.',
            'starting_price.required' => 'Harga awal wajib diisi.',
            'starting_price.numeric' => 'Harga awal harus berupa angka.',
            'starting_price.min' => 'Harga awal tidak boleh negatif.',
            'bid_increment.required' => 'Kelipatan bid wajib diisi.',
            'bid_increment.numeric' => 'Kelipatan bid harus berupa angka.',
            'bid_increment.min' => 'Kelipatan bid tidak boleh negatif.',
            'buy_now_price.numeric' => 'Harga beli sekarang harus berupa angka.',
            'buy_now_price.min' => 'Harga beli sekarang tidak boleh negatif.',
            'buy_now_price.gt' => 'Harga beli sekarang harus lebih besar dari harga awal.',
            'starts_at.required' => 'Waktu mulai lelang wajib diisi.',
            'starts_at.date' => 'Format waktu mulai tidak valid.',
            'starts_at.after_or_equal' => 'Waktu mulai tidak boleh terlalu jauh di masa lalu.',
            'ends_at.required' => 'Waktu berakhir lelang wajib diisi.',
            'ends_at.date' => 'Format waktu berakhir tidak valid.',
            'ends_at.after' => 'Waktu berakhir harus setelah waktu mulai.',
            'images.*.image' => 'Berkas harus berupa gambar valid (JPEG, PNG, JPG, GIF, atau WEBP).',
            'images.*.mimes' => 'Format gambar harus berupa jpeg, png, jpg, gif, atau webp.',
            'images.*.max' => 'Ukuran gambar tidak boleh melebihi 2MB.',
        ];
    }
}
