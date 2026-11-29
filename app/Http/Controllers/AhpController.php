<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Alternatif;
use App\Models\Kriteria;
use App\Models\Skala;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Auth;

class AhpController extends Controller
{
    // 1. Tampilkan Halaman Kuesioner Berpasangan
    public function kuesioner()
{
    $kriteria = Kriteria::all();
    $skala = Skala::orderBy('nilai', 'asc')->get(); 
    
    // Ambil daftar pertanyaan yang sudah diatur oleh admin
    $pasangan_kriteria = \App\Models\Pertanyaan::with(['kriteria1', 'kriteria2'])->get();
    
    // Jika admin belum membuat pertanyaan kuesioner, buat otomatis secara default dari kombinasi kriteria
    if ($pasangan_kriteria->isEmpty() && count($kriteria) >= 2) {
        for ($i = 0; $i < count($kriteria); $i++) {
            for ($j = $i + 1; $j < count($kriteria); $j++) {
                \App\Models\Pertanyaan::create([
                    'kriteria_1_id' => $kriteria[$i]->id,
                    'kriteria_2_id' => $kriteria[$j]->id,
                    'teks_pertanyaan' => "Seberapa penting kriteria {$kriteria[$i]->nama_kriteria} terhadap {$kriteria[$j]->nama_kriteria}?"
                ]);
            }
        }
        $pasangan_kriteria = \App\Models\Pertanyaan::with(['kriteria1', 'kriteria2'])->get();
    }
    
    return view('user.kuesioner', compact('kriteria', 'pasangan_kriteria', 'skala')); 
}

    // 2. Simpan Jawaban Kuesioner
public function simpanKuesioner(Request $request)
{
    $request->validate([
        'jawaban' => 'required|array',
    ]);

    $user_id = Auth::id();

    foreach ($request->jawaban as $pair_key => $nilai) {
        list($k1_id, $k2_id) = explode('-', $pair_key);

        DB::table('hasil_kuesioners')->updateOrInsert(
            [
                'user_id' => $user_id,
                'kriteria_1_id' => $k1_id,
                'kriteria_2_id' => $k2_id,
            ],
            [
                'nilai' => $nilai,
            ]
        );
    }
    
    return redirect('/hasil')->with('success', 'Jawaban kuesioner berhasil disimpan!');
}

    // 3. Halaman Hasil untuk User (Metode AHP)
    public function hasil()
    {
        $kriteria = Kriteria::all();
        $alternatif = Alternatif::all();

        if ($kriteria->isEmpty() || $alternatif->isEmpty()) {
            return redirect('/')->with('error', 'Data kriteria atau alternatif masih kosong!');
        }

        // Ambil rata-rata jawaban perbandingan berpasangan kriteria dari semua responden
        $q_hasil = DB::table('hasil_kuesioners')
            ->select('kriteria_1_id', 'kriteria_2_id', DB::raw('AVG(nilai) as rata2'))
            ->groupBy('kriteria_1_id', 'kriteria_2_id')
            ->get();

        // Susun matriks perbandingan berpasangan kriteria (n x n)
        $matriks_perbandingan = [];
        foreach ($kriteria as $ki) {
            foreach ($kriteria as $kj) {
                if ($ki->id == $kj->id) {
                    $matriks_perbandingan[$ki->id][$kj->id] = 1.0;
                } else {
                    $matriks_perbandingan[$ki->id][$kj->id] = 1.0; // Default
                }
            }
        }

        foreach ($q_hasil as $row) {
            $val = floatval($row->rata2);
            $matriks_perbandingan[$row->kriteria_1_id][$row->kriteria_2_id] = $val;
            // Kebaikannya (invers) untuk sel simetri seberang diagonal
            if ($val != 0) {
                $matriks_perbandingan[$row->kriteria_2_id][$row->kriteria_1_id] = round(1 / $val, 4);
            } else {
                $matriks_perbandingan[$row->kriteria_2_id][$row->kriteria_1_id] = 0;
            }
        }

        // Bungkus data untuk dikirim ke Python FastAPI
        $payload_matriks = new \stdClass();
        foreach ($matriks_perbandingan as $k1_id => $k_vals) {
            $payload_matriks->{$k1_id} = (object) $k_vals;
        }

        $payload = [
            'kriteria' => $kriteria->toArray(),
            'alternatif' => $alternatif->toArray(),
            'matriks_perbandingan' => $payload_matriks
        ];

        // Minta Python menghitung hasilnya menggunakan AHP
        try {
            $response = Http::post('http://127.0.0.1:8001/hitung-ahp', $payload);
            if (!$response->successful()) {
                dd('Error dari Python API:', $response->json());
            }
            $hasil_python = $response->json();
        } catch (\Exception $e) {
            dd('Server Python (Uvicorn) belum menyala! Error: ' . $e->getMessage());
        }

        return view('user.hasil', $hasil_python);
    }

    // 4. Halaman Perhitungan untuk Admin (Metode AHP)
    public function hitungAhp()
    {
        $kriteria = Kriteria::all();
        $alternatif = Alternatif::all();

        if ($kriteria->isEmpty() || $alternatif->isEmpty()) {
            return redirect('/admin')->with('error', 'Data Kriteria atau Alternatif masih kosong!');
        }

        // Ambil rata-rata jawaban kuesioner perbandingan berpasangan
        $q_hasil = DB::table('hasil_kuesioners')
            ->select('kriteria_1_id', 'kriteria_2_id', DB::raw('AVG(nilai) as rata2'))
            ->groupBy('kriteria_1_id', 'kriteria_2_id')
            ->get();

        $matriks_perbandingan = [];
        foreach ($kriteria as $ki) {
            foreach ($kriteria as $kj) {
                if ($ki->id == $kj->id) {
                    $matriks_perbandingan[$ki->id][$kj->id] = 1.0;
                } else {
                    $matriks_perbandingan[$ki->id][$kj->id] = 1.0;
                }
            }
        }

        foreach ($q_hasil as $row) {
            $val = floatval($row->rata2);
            $matriks_perbandingan[$row->kriteria_1_id][$row->kriteria_2_id] = $val;
            if ($val != 0) {
                $matriks_perbandingan[$row->kriteria_2_id][$row->kriteria_1_id] = round(1 / $val, 4);
            } else {
                $matriks_perbandingan[$row->kriteria_2_id][$row->kriteria_1_id] = 0;
            }
        }

        $payload_matriks = new \stdClass();
        foreach ($matriks_perbandingan as $k1_id => $k_vals) {
            $payload_matriks->{$k1_id} = (object) $k_vals;
        }

        $payload = [
            'kriteria' => $kriteria->toArray(),
            'alternatif' => $alternatif->toArray(),
            'matriks_perbandingan' => $payload_matriks
        ];

        try {
            $response = Http::post('http://127.0.0.1:8001/hitung-ahp', $payload);
            
            if (!$response->successful()) {
                dd([
                    'PESAN' => 'Error dari sistem Python (FastAPI) untuk AHP!',
                    'STATUS_CODE' => $response->status(),
                    'DETAIL_ERROR' => $response->json() ?? $response->body()
                ]);
            }

            $hasil_python = $response->json();
            
            if (!is_array($hasil_python)) {
                dd("ERROR: Python tidak mengembalikan format data JSON AHP yang benar.", $response->body());
            }
            
        } catch (\Exception $e) {
            dd([
                'PESAN' => 'Koneksi Terputus! Server Python (Uvicorn) sepertinya belum menyala.',
                'TIPS' => 'Pastikan script Python untuk AHP sudah aktif di port 8001.',
                'DETAIL_SISTEM' => $e->getMessage()
            ]);
        }

        $data_ke_view = array_merge([
            'kriteria' => $kriteria,
            'alternatif' => $alternatif,
            'matriks_perbandingan' => $matriks_perbandingan 
        ], $hasil_python);

        return view('admin.perhitungan', $data_ke_view);
    }
}