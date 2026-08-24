<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class CheckoutRequest extends FormRequest
{
   
    public function authorize(): bool
    {
        
        return true; 
    }

    /**
     * Dapatkan aturan validasi yang berlaku untuk request ini.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array|string>
     */
    public function rules(): array
    {
        // Pindahkan semua aturan validasi dari controller ke sini
        return [
            'peminjam_member_id'   => 'required|string',
            'peminjam_member_name' => 'required|string',
            'items'                => 'required|array|min:1',
            'items.*.denda_final'  => 'required|numeric|min:0',
            'items.*.judul'        => 'required|string',
            'items.*.item_code'    => 'required|string',
            'items.*.keterlambatan'=> 'required|numeric',
            'items.*.keterangan'   => 'nullable|string|max:500',
        ];
    }

    /**
     *
     * @return array
     */
    public function messages(): array
    {
        return [
            'items.required' => 'Tidak ada item yang dipilih untuk checkout.',
            'items.*.denda_final.required' => 'Setiap item harus memiliki nilai denda final.',
            'items.*.denda_final.min' => 'Denda final tidak boleh minus.',
        ];
    }
}