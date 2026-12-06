<?php

namespace App\Http\Controllers;

use App\Models\Pertanyaan;
use Illuminate\Http\Request;

/**
 * Sisi publik form pertanyaan di landing page. Pengelolaan oleh admin ada di PertanyaanController.
 */
class QuestionController extends Controller
{
    public function store(Request $request)
    {
        $data = $request->validate([
            'nama' => 'required|max:10',
            'email' => ['required', 'email'],
            'pertanyaan' => 'required|max:300|min:8',
        ], [
            'nama.required' => 'Nama tidak boleh kosong',
            'email.email' => 'Email Tidak valid'
        ]);

        Pertanyaan::create($data + ['status' => Pertanyaan::STATUS_BARU]);

        // Post-Redirect-Get: refresh halaman terima kasih tidak menyimpan pertanyaan dua kali.
        return redirect()->route('question.thanks')->with('pertanyaan_terkirim', $data);
    }

    public function thanks(Request $request)
    {
        $data = $request->session()->get('pertanyaan_terkirim');

        if (! $data) {
            return redirect()->route('home');
        }

        return view('home-question-respon', $data);
    }
}
