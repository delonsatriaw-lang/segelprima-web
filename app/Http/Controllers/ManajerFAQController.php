<?php

namespace App\Http\Controllers;

use App\Models\Faq;
use Illuminate\Http\Request;

/**
 * ManajerFAQ (class diagram): +mengelolaFAQ()
 * FAQ (class diagram): +tambah() +ubah() +hapus()
 * Halaman admin: MenuKelolaFAQ (tampilDaftarFAQ, tampilFormFAQ)
 */
class ManajerFAQController extends Controller
{
    public function mengelolaFAQ(Request $request)
    {
        $items = Faq::orderBy('kategori_faq')->orderBy('id_faq')->get();
        $edit = $request->filled('edit') ? Faq::find($request->query('edit')) : null;
        $kategori = Faq::query()->distinct()->orderBy('kategori_faq')->pluck('kategori_faq');

        return view('admin.faq.index', compact('items', 'edit', 'kategori'));
    }

    private function aturan(): array
    {
        return [
            'kategori_faq' => 'required|string|max:64',
            'pertanyaan' => 'required|string|max:1000',
            'jawaban' => 'required|string|max:3000',
            'kata_kunci' => 'nullable|string|max:255',
        ];
    }

    public function tambah(Request $request)
    {
        $data = $request->validate($this->aturan());
        $data['id_admin'] = auth('admin')->id();
        $data['status_aktif'] = $request->boolean('status_aktif');

        Faq::create($data);

        return redirect()->route('admin.faq.index')->with('success', 'FAQ berhasil ditambahkan.');
    }

    public function ubah(Request $request, Faq $faq)
    {
        $data = $request->validate($this->aturan());
        $data['status_aktif'] = $request->boolean('status_aktif');

        $faq->update($data);

        return redirect()->route('admin.faq.index')->with('success', 'FAQ berhasil diperbarui.');
    }

    public function hapus(Faq $faq)
    {
        return $this->hapusData($faq, route('admin.faq.index'));
    }
}
