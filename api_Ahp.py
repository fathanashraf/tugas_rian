from fastapi import FastAPI, HTTPException
from pydantic import BaseModel
import math

app = FastAPI()

# Struktur data yang diterima dari Laravel
class AhpData(BaseModel):
    kriteria: list
    alternatif: list
    matriks_x: dict

@app.post("/hitung-ahp")
def hitung(data: AhpData):
    kriteria = data.kriteria
    alternatif = data.alternatif
    matriks_x = data.matriks_x

    n_kriteria = len(kriteria)
    n_alternatif = len(alternatif)

    if n_kriteria == 0 or n_alternatif == 0:
        raise HTTPException(status_code=400, detail="Data kriteria atau alternatif kosong.")

    # TAHAP 1: Menghitung Bobot Kriteria (Metode Pendekatan AHP Normalisasi Matriks)
    # Jika pada tabel kriteria sudah ada kolom 'bobot' dari database, kita normalisasikan bobot tersebut,
    # atau kita asumsikan bobot kriteria diambil langsung dari proporsi nilai relatifnya.
    total_bobot_db = sum(float(k.get('bobot', 1)) for k in kriteria)
    bobot_kriteria = {}
    
    for k in kriteria:
        k_id = str(k['id'])
        raw_bobot = float(k.get('bobot', 1))
        # Normalisasi bobot kriteria agar totalnya = 1.0
        bobot_kriteria[k_id] = round(raw_bobot / total_bobot_db if total_bobot_db > 0 else (1 / n_kriteria), 4)

    # TAHAP 2: Normalisasi Matriks Keputusan Alternatif terhadap Kriteria (Sum Kolom)
    # Dalam AHP, normalisasi dilakukan dengan membagi nilai alternatif dengan jumlah total nilai pada kolom kriteria tersebut.
    jumlah_kolom_kriteria = {}
    for k in kriteria:
        k_id = str(k['id'])
        total_kolom = sum(float(matriks_x[str(a['id'])][k_id]) for a in alternatif)
        jumlah_kolom_kriteria[k_id] = total_kolom

    matriks_normalisasi = {}
    for a in alternatif:
        a_id = str(a['id'])
        matriks_normalisasi[a_id] = {}
        for k in kriteria:
            k_id = str(k['id'])
            nilai_x = float(matriks_x[a_id][k_id])
            total_kol = jumlah_kolom_kriteria[k_id]

            if total_kol != 0:
                matriks_normalisasi[a_id][k_id] = round(nilai_x / total_kol, 4)
            else:
                matriks_normalisasi[a_id][k_id] = 0.0

    # TAHAP 3: Menghitung Bobot Prioritas Lokal & Global (Matriks Terbobot)
    # Mengalikan matriks normalisasi alternatif dengan bobot prioritas kriteria
    matriks_terbobot = {}
    for a in alternatif:
        a_id = str(a['id'])
        matriks_terbobot[a_id] = {}
        for k in kriteria:
            k_id = str(k['id'])
            matriks_terbobot[a_id][k_id] = round(matriks_normalisasi[a_id][k_id] * bobot_kriteria[k_id], 4)

    # TAHAP 4: Menghitung Nilai Vektor Preferensi / Skor Akhir (Skor Sintesis Global)
    # Jumlahkan seluruh nilai terbobot per alternatif
    hasil_akhir = []
    for a in alternatif:
        a_id = str(a['id'])
        skor_total = sum(matriks_terbobot[a_id][str(k['id'])] for k in kriteria)
        
        hasil_akhir.append({
            "id": a['id'],
            "name": a['nama_alternatif'],
            "nilai_v": round(skor_total, 4)
        })

    # TAHAP 5: Perangkingan (Urutkan dari nilai tertinggi ke terendah)
    hasil_akhir = sorted(hasil_akhir, key=lambda x: x['nilai_v'], reverse=True)

    # Kirim hasil perhitungan kembali ke Laravel
    return {
        "bobot_kriteria": bobot_kriteria,
        "jumlah_kolom_kriteria": jumlah_kolom_kriteria,
        "matriks_normalisasi": matriks_normalisasi,
        "matriks_terbobot": matriks_terbobot,
        "hasil_akhir": hasil_akhir,
    }