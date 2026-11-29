<?php

namespace App\Http\Controllers;

use App\Models\Alternatif;
use App\Models\Kriteria;
use App\Models\Pertanyaan;
use App\Models\Skala;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class FormController extends Controller
{
    public function index(Request $request)
    {
        $kriteria = Kriteria::orderBy('id', 'asc')->get();
        $alternatif = Alternatif::orderBy('id', 'asc')->get();
        $skala = Skala::orderBy('nilai', 'asc')->get();

        // Ambil daftar pertanyaan perbandingan berpasangan
        $pasangan_kriteria = Pertanyaan::with(['kriteria1', 'kriteria2'])
            ->orderBy('id', 'asc')
            ->get();

        // Jika pertanyaan belum ada dan kriteria minimal 2, buat otomatis kombinasi pasangan
        if ($pasangan_kriteria->isEmpty() && $kriteria->count() >= 2) {
            for ($i = 0; $i < $kriteria->count(); $i++) {
                for ($j = $i + 1; $j < $kriteria->count(); $j++) {
                    Pertanyaan::create([
                        'kriteria_1_id' => $kriteria[$i]->id,
                        'kriteria_2_id' => $kriteria[$j]->id,
                        'teks_pertanyaan' => "Seberapa penting kriteria {$kriteria[$i]->nama_kriteria} dibandingkan {$kriteria[$j]->nama_kriteria}?",
                    ]);
                }
            }

            $pasangan_kriteria = Pertanyaan::with(['kriteria1', 'kriteria2'])
                ->orderBy('id', 'asc')
                ->get();
        }

        // Ambil jawaban user yang sedang login (jika sudah pernah mengisi) agar form terisi kembali
        $jawaban_tersimpan = [];
        if (Auth::check()) {
            $rows = DB::table('hasil_kuesioners')
                ->where('user_id', Auth::id())
                ->get();

            foreach ($rows as $row) {
                $key = "{$row->kriteria_1_id}-{$row->kriteria_2_id}";
                $jawaban_tersimpan[$key] = $row->nilai;
            }
        }

        return view('form.index', compact(
            'kriteria',
            'alternatif',
            'skala',
            'pasangan_kriteria',
            'jawaban_tersimpan'
        ));
    }
}