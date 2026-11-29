<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Kriteria;
use App\Models\Alternatif;
use App\Models\Skala;
use App\Models\Pertanyaan;
use Illuminate\Support\Facades\DB;

class MasterController extends Controller
{
    public function index()
    {
        $kriteria = Kriteria::all();
        $alternatif = Alternatif::all();
        $skala = Skala::orderBy('nilai', 'asc')->get(); 
        $pertanyaan = Pertanyaan::with(['kriteria1', 'kriteria2'])->get();
        
        $total_alternatif = $alternatif->count();
        $total_kriteria = $kriteria->count();
        $total_responden = DB::table('hasil_kuesioners')
                            ->distinct('user_id')
                            ->count('user_id');
        
        return view('admin.index', compact('kriteria', 'alternatif', 'skala', 'pertanyaan', 'total_alternatif', 'total_kriteria', 'total_responden'));
    }

    public function storeAlternatif(Request $request)
    {
        $request->validate(['nama_alternatif' => 'required']);
        Alternatif::create(['nama_alternatif' => $request->nama_alternatif]);
        return redirect('/admin')->with('success', 'Alternatif berhasil ditambahkan!');
    }

    public function destroyAlternatif($id)
    {
        Alternatif::findOrFail($id)->delete();
        return redirect()->back()->with('success', 'Data alternatif berhasil dihapus!');
    }

    public function storeKriteria(Request $request)
    {
        $request->validate([
            'nama_kriteria' => 'required',
            'bobot' => 'required|numeric'
        ]);

        Kriteria::create([
            'nama_kriteria' => $request->nama_kriteria,
            'bobot' => $request->bobot
        ]);
        return redirect('/admin')->with('success', 'Kriteria berhasil ditambahkan!');
    }

    public function destroyKriteria($id)
    {
        Kriteria::findOrFail($id)->delete();
        return redirect()->back()->with('success', 'Data kriteria berhasil dihapus!');
    }

    public function storeSkala(Request $request)
    {
        $request->validate([
            'nilai' => 'required|numeric',
            'keterangan' => 'required'
        ]);

        Skala::create([
            'nilai' => $request->nilai,
            'keterangan' => $request->keterangan
        ]);
        return redirect('/admin')->with('success', 'Skala berhasil ditambahkan!');
    }

    public function destroySkala($id)
    {
        Skala::findOrFail($id)->delete();
        return redirect()->back()->with('success', 'Skala berhasil dihapus!');
    }

    public function storePertanyaan(Request $request)
    {
        $request->validate([
            'kriteria_1_id' => 'required',
            'kriteria_2_id' => 'required',
            'teks_pertanyaan' => 'required'
        ]);

        Pertanyaan::create([
            'kriteria_1_id' => $request->kriteria_1_id,
            'kriteria_2_id' => $request->kriteria_2_id,
            'teks_pertanyaan' => $request->teks_pertanyaan
        ]);
        
        return redirect('/admin')->with('success', 'Pertanyaan kuesioner berhasil ditambahkan!');
    }

    public function updatePertanyaan(Request $request, $id)
    {
        $request->validate([
            'teks_pertanyaan' => 'required'
        ]);

        $pertanyaan = Pertanyaan::findOrFail($id);
        $pertanyaan->update([
            'teks_pertanyaan' => $request->teks_pertanyaan
        ]);

        return redirect('/admin')->with('success', 'Pertanyaan berhasil diperbarui!');
    }

    public function destroyPertanyaan($id)
    {
        Pertanyaan::findOrFail($id)->delete();
        return redirect()->back()->with('success', 'Pertanyaan berhasil dihapus!');
    }
}