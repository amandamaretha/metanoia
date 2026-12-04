<?php

namespace App\Http\Requests;

use App\Models\JenisSampah;
use App\Support\Rupiah;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use InvalidArgumentException;

class UpdateJenisSampahRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('petugas')?->jabatan === 'pengelola';
    }

    protected function prepareForValidation(): void
    {
        $parsePrice = function ($val) {
            if (is_string($val)) {
                try {
                    return Rupiah::parse($val);
                } catch (InvalidArgumentException) {
                    return $val;
                }
            }

            return $val;
        };

        if (is_string($this->kode)) {
            $this->merge(['kode' => trim($this->kode)]);
        }

        if ($this->has('harga_sudah_dipilah') || $this->has('harga_belum_dipilah') || $this->has('harga_campuran')) {
            $this->merge([
                'harga_sudah_dipilah' => $parsePrice($this->harga_sudah_dipilah),
                'harga_belum_dipilah' => $parsePrice($this->harga_belum_dipilah),
                'harga_campuran' => $parsePrice($this->harga_campuran),
            ]);
        } else {
            $this->merge([
                'harga' => $parsePrice($this->harga),
            ]);
        }
    }

    public function rules(): array
    {
        $routeParam = $this->route('jenis_sampah');
        $id = $routeParam instanceof JenisSampah ? $routeParam->id : $routeParam;

        $rules = [
            'nama' => ['required', 'string', 'max:255'],
            'kode' => ['required', 'string', 'max:50', Rule::unique('jenis_sampah', 'kode')->ignore($id)],
            'deskripsi' => ['nullable', 'string'],
            'harga' => ['required', 'integer', 'min:1'],
            'gambar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];

        if ($this->has('harga_sudah_dipilah') || $this->has('harga_belum_dipilah') || $this->has('harga_campuran')) {
            unset($rules['harga']);
            $rules['harga_sudah_dipilah'] = ['required', 'integer', 'min:1'];
            $rules['harga_belum_dipilah'] = ['required', 'integer', 'min:1'];
            $rules['harga_campuran'] = ['required', 'integer', 'min:1'];
        }

        return $rules;
    }

    public function messages(): array
    {
        return [
            'nama.required' => 'Nama produk wajib diisi.',
            'kode.required' => 'Kode produk wajib diisi.',
            'kode.unique' => 'Kode produk sudah dipakai.',
            'harga.required' => 'Harga produk wajib diisi.',
            'harga.integer' => 'Harga produk harus berupa bilangan bulat.',
            'harga.min' => 'Harga produk harus berupa bilangan bulat positif.',
            'harga_sudah_dipilah.required' => 'Harga kondisi sudah dipilah wajib diisi.',
            'harga_sudah_dipilah.min' => 'Harga kondisi sudah dipilah harus berupa bilangan bulat positif.',
            'harga_belum_dipilah.required' => 'Harga kondisi belum dipilah wajib diisi.',
            'harga_belum_dipilah.min' => 'Harga kondisi belum dipilah harus berupa bilangan bulat positif.',
            'harga_campuran.required' => 'Harga kondisi campuran wajib diisi.',
            'harga_campuran.min' => 'Harga kondisi campuran harus berupa bilangan bulat positif.',
            'gambar.image' => 'File gambar harus berformat gambar valid.',
            'gambar.mimes' => 'Format gambar harus berupa jpg, jpeg, png, atau webp.',
            'gambar.max' => 'Ukuran gambar maksimal 2 MB.',
        ];
    }
}
