<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Form Perbandingan Kriteria (AHP)</title>
</head>
<body>
    <h1>Form Perbandingan Berpasangan Kriteria</h1>

    @if (session('success'))
        <p style="color: green;">{{ session('success') }}</p>
    @endif

    @if (session('error'))
        <p style="color: red;">{{ session('error') }}</p>
    @endif

    @if ($pasangan_kriteria->isEmpty())
        <p>Belum ada pertanyaan kuesioner. Pastikan minimal ada 2 data kriteria.</p>
    @else
        <form action="{{ route('kuesioner.simpan') }}" method="POST">
            @csrf

            @foreach ($pasangan_kriteria as $index => $item)
                @php
                    $k1Id = $item->kriteria_1_id;
                    $k2Id = $item->kriteria_2_id;
                    $pairKey = "{$k1Id}-{$k2Id}";
                    $namaK1 = $item->kriteria1->nama_kriteria ?? "Kriteria {$k1Id}";
                    $namaK2 = $item->kriteria2->nama_kriteria ?? "Kriteria {$k2Id}";
                    $selectedVal = old("jawaban.{$pairKey}", $jawaban_tersimpan[$pairKey] ?? null);
                @endphp

                <fieldset style="margin-bottom: 16px; padding: 12px;">
                    <legend><strong>Pertanyaan {{ $index + 1 }}:</strong> {{ $namaK1 }} vs {{ $namaK2 }}</legend>
                    <p>
                        {{ $item->teks_pertanyaan ?? "Seberapa penting {$namaK1} terhadap {$namaK2}?" }}
                    </p>

                    <label for="jawab_{{ $pairKey }}">Pilih Skala:</label>
                    <select name="jawaban[{{ $pairKey }}]" id="jawab_{{ $pairKey }}" required>
                        <option value="">-- Pilih Nilai Skala --</option>
                        @foreach ($skala as $s)
                            <option value="{{ $s->nilai }}" {{ (string) $selectedVal === (string) $s->nilai ? 'selected' : '' }}>
                                {{ $s->nilai }} - {{ $s->keterangan ?? $s->nama_skala ?? '' }}
                            </option>
                        @endforeach
                    </select>
                </fieldset>
            @endforeach

            <button type="submit">Simpan Jawaban</button>
        </form>
    @endif

    <hr>
    <h3>Ringkasan Data Master</h3>
    <p>Total Kriteria: {{ $kriteria->count() }} | Total Alternatif: {{ $alternatif->count() }} | Total Skala: {{ $skala->count() }}</p>
</body>
</html>