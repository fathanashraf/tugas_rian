@extends('layouts.user')

@section('content')
<div class="container py-4">
    <div class="card shadow-sm border-0 mb-4">
        <div class="card-header bg-primary text-white fw-bold">
            <h4 class="mb-0">KUESIONER PERBANDINGAN BERPASANGAN KRITERIA (AHP)</h4>
        </div>
        <div class="card-body">
            <p class="text-muted mb-3">
                <strong>Silahkan centang pilihan Anda:</strong><br>
                Di antara kriteria-kriteria berikut, manakah kriteria yang lebih penting menurut Anda dalam proses penilaian? Mohon diberi skala berdasarkan preferensi Anda, seberapa penting kriteria (A) terhadap Kriteria (B).
            </p>

            <form action="/simpan-kuesioner" method="POST">
                @csrf

                <div class="table-responsive">
                    <table class="table table-bordered align-middle text-center table-sm" style="font-size: 13px;">
                        <thead class="table-dark">
                            <tr>
                                <th rowspan="2" class="align-middle" style="width: 50px;">No</th>
                                <th rowspan="2" class="align-middle" style="width: 180px;">Kriteria (A)</th>
                                <th colspan="17" class="text-center">Skala Preferensi</th>
                                <th rowspan="2" class="align-middle" style="width: 180px;">Kriteria (B)</th>
                            </tr>
                            <tr>
                                <!-- Skala Kriteria A Lebih Penting (9 s/d 2) -->
                                <th class="bg-secondary text-white">9</th>
                                <th class="bg-secondary text-white">8</th>
                                <th class="bg-secondary text-white">7</th>
                                <th class="bg-secondary text-white">6</th>
                                <th class="bg-secondary text-white">5</th>
                                <th class="bg-secondary text-white">4</th>
                                <th class="bg-secondary text-white">3</th>
                                <th class="bg-secondary text-white">2</th>
                                <!-- Sama Penting (1) -->
                                <th class="bg-success text-white">1</th>
                                <!-- Skala Kriteria B Lebih Penting (2 s/d 9) -->
                                <th class="bg-secondary text-white">2</th>
                                <th class="bg-secondary text-white">3</th>
                                <th class="bg-secondary text-white">4</th>
                                <th class="bg-secondary text-white">5</th>
                                <th class="bg-secondary text-white">6</th>
                                <th class="bg-secondary text-white">7</th>
                                <th class="bg-secondary text-white">8</th>
                                <th class="bg-secondary text-white">9</th>
                            </tr>
                        </thead>
                        <tbody>
                           @foreach ($pasangan_kriteria as $index => $p)
    @php
        $k1 = $p->kriteria1;
        $k2 = $p->kriteria2;
        if(!$k1 || !$k2) continue;
        $input_name = "jawaban[{$k1->id}-{$k2->id}]";
    @endphp
    <tr>
        <td class="fw-bold">{{ $index + 1 }}.</td>
        <td class="text-start fw-semibold">
            {{ $k1->nama_kriteria }}
            <br><small class="text-muted fw-normal" style="font-size: 11px;">{{ $p->teks_pertanyaan }}</small>
        </td>

        <!-- Skor A Lebih Penting (9 turun ke 2) -->
        @for ($s = 9; $s >= 2; $s--)
            <td>
                <input type="radio" name="{{ $input_name }}" value="{{ $s }}" required>
            </td>
        @endfor

        <!-- Sama Penting (1) -->
        <td class="bg-light">
            <input type="radio" name="{{ $input_name }}" value="1" required>
        </td>

        <!-- Skor B Lebih Penting (2 naik ke 9, disimpan sebagai nilai negatif atau invers) -->
        @for ($s = 2; $s <= 9; $s++)
            <td>
                <input type="radio" name="{{ $input_name }}" value="{{ -$s }}" required>
            </td>
        @endfor

        <td class="text-end fw-semibold">{{ $k2->nama_kriteria }}</td>
    </tr>
@endforeach
                        </tbody>
                    </table>
                </div>

                <div class="text-end mt-4">
                    <button type="submit" class="btn btn-success px-5 py-2 fw-bold shadow-sm">Simpan & Hitung Hasil</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
