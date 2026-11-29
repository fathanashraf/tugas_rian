@extends('layouts.admin')

@section('content')
    <!-- Script MathJax bawaan untuk merender rumus matematika -->
    <script src="https://polyfill.io/v3/polyfill.min.js?features=es6"></script>
    <script id="MathJax-script" async src="https://cdn.jsdelivr.net/npm/mathjax@3/es5/tex-mml-chtml.js"></script>

    <h3 class="mb-4 fw-bold">Detail Perhitungan AHP (Analytical Hierarchy Process)</h3>

    <p class="text-muted mb-4">
        Metode <strong>AHP</strong> menentukan alternatif terbaik berdasarkan pembobotan kriteria dan normalisasi matriks keputusan (penjumlahan kolom), kemudian menghitung skor prioritas global untuk tiap alternatif. 
        Perhitungan dilakukan dalam <strong>4 tahap utama</strong>.
    </p>

    @php
        $contoh_a = $alternatif->first();
        $contoh_k = $kriteria->first();
    @endphp

    <!-- ================= HASIL AKHIR ================= -->
    <div class="card mb-4 shadow-sm border-0">
        <div class="card-header bg-success text-white fw-bold">Hasil Akhir Perangkingan AHP</div>
        <div class="card-body p-0">
            <table class="table table-bordered mb-0">
                <thead class="table-dark text-center">
                    <tr>
                        <th style="width:100px">Peringkat</th>
                        <th>Nama Alternatif</th>
                        <th style="width:180px">Skor Prioritas (Nilai V)</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($hasil_akhir as $index => $hasil)
                    <tr class="{{ $index === 0 ? 'table-success fw-bold' : '' }} text-center">
                        <td>{{ $index + 1 }}</td>
                        <td class="text-start">{{ $hasil['name'] ?? $hasil['nama'] ?? '-' }}</td>
                        <td>{{ $hasil['nilai_v'] }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <!-- ================= TAHAP 1 ================= -->
    <div class="card mb-4 shadow-sm border-0">
        <div class="card-header bg-white fw-bold">1. Matriks Keputusan (X) & Bobot Kriteria</div>
        <div class="card-body">
            <p class="mb-2"><strong>Tujuan tahap ini:</strong> Menyusun nilai rata-rata kuesioner dan menentukan bobot prioritas setiap kriteria ($w$).</p>
            <p class="mb-3">$$ w_j = \frac{\text{Bobot Raw}}{\sum \text{Bobot Raw}} $$</p>

            @if($contoh_a && $contoh_k)
            <div class="alert alert-light border mb-3">
                <strong>💡 Contoh Data:</strong> Alternatif <strong>{{ $contoh_a->nama_alternatif }}</strong> pada kriteria <strong>{{ $contoh_k->nama_kriteria }}</strong> memiliki nilai rata-rata sebesar <strong>{{ $matriks_x[$contoh_a->id][$contoh_k->id] ?? 0 }}</strong>.
            </div>
            @endif

            <div class="table-responsive mb-3">
                <table class="table table-bordered table-sm mb-0">
                    <thead class="table-dark">
                        <tr>
                            <th>Keterangan / Kriteria</th>
                            @foreach ($kriteria as $k)
                                <th class="text-center">{{ $k->nama_kriteria }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td class="fw-semibold">Bobot Kriteria ($w$)</td>
                            @foreach ($kriteria as $k)
                                <td class="text-center">{{ $bobot_kriteria[$k->id] ?? 0 }}</td>
                            @endforeach
                        </tr>
                    </tbody>
                </table>
            </div>

            <p class="mb-2"><strong>Matriks Nilai Keputusan (X):</strong></p>
            <div class="table-responsive">
                <table class="table table-bordered table-sm mb-0">
                    <thead class="table-dark">
                        <tr>
                            <th>Alternatif</th>
                            @foreach ($kriteria as $k)
                                <th class="text-center">{{ $k->nama_kriteria }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($alternatif as $a)
                        <tr>
                            <td>{{ $a->nama_alternatif }}</td>
                            @foreach ($kriteria as $k)
                                <td class="text-center">{{ $matriks_x[$a->id][$k->id] ?? 0 }}</td>
                            @endforeach
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- ================= TAHAP 2 ================= -->
    <div class="card mb-4 shadow-sm border-0">
        <div class="card-header bg-white fw-bold">2. Matriks Normalisasi Kolom</div>
        <div class="card-body">
            <p class="mb-2"><strong>Tujuan tahap ini:</strong> Membagi setiap nilai elemen dalam matriks keputusan dengan jumlah total nilai pada kolom kriteria tersebut.</p>
            <p class="mb-3">$$ r_{ij} = \frac{x_{ij}}{\sum_{i=1}^{m} x_{ij}} $$</p>

            <div class="table-responsive mb-4">
                <table class="table table-bordered table-sm mb-0">
                    <thead class="table-dark">
                        <tr>
                            <th style="width:160px">Jumlah Total Kolom (Σx)</th>
                            @foreach ($kriteria as $k)
                                <th class="text-center">{{ $k->nama_kriteria }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td class="fw-semibold">Total Kolom</td>
                            @foreach ($kriteria as $k)
                                <td class="text-center">{{ $jumlah_kolom_kriteria[$k->id] ?? 0 }}</td>
                            @endforeach
                        </tr>
                    </tbody>
                </table>
            </div>

            <p class="mb-2"><strong>Hasil Matriks Normalisasi:</strong></p>
            <div class="table-responsive">
                <table class="table table-bordered table-sm mb-0">
                    <thead class="table-dark">
                        <tr>
                            <th>Alternatif</th>
                            @foreach ($kriteria as $k)
                                <th class="text-center">{{ $k->nama_kriteria }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($alternatif as $a)
                        <tr>
                            <td>{{ $a->nama_alternatif }}</td>
                            @foreach ($kriteria as $k)
                                <td class="text-center">{{ $matriks_normalisasi[$a->id][$k->id] ?? 0 }}</td>
                            @endforeach
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- ================= TAHAP 3 ================= -->
    <div class="card mb-4 shadow-sm border-0">
        <div class="card-header bg-white fw-bold">3. Matriks Terbobot (Normalisasi × Bobot Kriteria)</div>
        <div class="card-body">
            <p class="mb-2"><strong>Tujuan tahap ini:</strong> Mengalikan hasil normalisasi matriks dengan bobot prioritas masing-masing kriteria.</p>
            <p class="mb-3">$$ y_{ij} = r_{ij} \times w_j $$</p>

            <div class="table-responsive">
                <table class="table table-bordered table-sm mb-0">
                    <thead class="table-dark">
                        <tr>
                            <th>Alternatif</th>
                            @foreach ($kriteria as $k)
                                <th class="text-center">
                                    {{ $k->nama_kriteria }}<br>
                                    <small class="fw-normal">(w={{ $bobot_kriteria[$k->id] ?? 0 }})</small>
                                </th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($alternatif as $a)
                        <tr>
                            <td>{{ $a->nama_alternatif }}</td>
                            @foreach ($kriteria as $k)
                                <td class="text-center">{{ $matriks_terbobot[$a->id][$k->id] ?? 0 }}</td>
                            @endforeach
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- ================= TAHAP 4 ================= -->
    <div class="card mb-4 shadow-sm border-0">
        <div class="card-header bg-white fw-bold">4. Sintesis Prioritas & Skor Akhir Alternatif</div>
        <div class="card-body">
            <p class="mb-2"><strong>Tujuan tahap ini:</strong> Menjumlahkan nilai terbobot pada setiap baris alternatif untuk mendapatkan skor preferensi global.</p>
            <p class="mb-3">$$ V_i = \sum_{j=1}^{n} (r_{ij} \times w_j) $$</p>

            <div class="table-responsive">
                <table class="table table-bordered table-sm mb-0">
                    <thead class="table-dark">
                        <tr>
                            <th>Alternatif</th>
                            <th class="text-center">Proses Penjumlahan Nilai Terbobot per Kriteria</th>
                            <th class="text-center" style="width: 150px;">Skor Akhir (V)</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($alternatif as $a)
                        @php
                            $total_skor = 0;
                            foreach ($kriteria as $k) {
                                $total_skor += $matriks_terbobot[$a->id][$k->id] ?? 0;
                            }
                        @endphp
                        <tr>
                            <td>{{ $a->nama_alternatif }}</td>
                            <td>
                                <small class="text-muted">
                                    @foreach ($kriteria as $i => $k)
                                        {{ $matriks_terbobot[$a->id][$k->id] ?? 0 }} {{ $i < count($kriteria) - 1 ? '+' : '' }}
                                    @endforeach
                                </small>
                            </td>
                            <td class="text-center fw-bold text-success">{{ round($total_skor, 4) }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection