"""
Bangun resources/data/peta-kendari.json (batas 11 kecamatan & 65 kelurahan Kota Kendari sebagai jalur SVG) untuk peta
demografi beranda dan halaman /demografi.

Sumber batas: https://github.com/cahyadsn/wilayah_boundaries (MIT), kode & nama sesuai Kepmendagri No. 300.2.2-2430
Tahun 2025. Unduh dua berkas ini ke folder kosong, lalu jalankan:

  curl -LO https://raw.githubusercontent.com/cahyadsn/wilayah_boundaries/main/db/kec/wilayah_boundaries_kec_74.sql
  curl -LO https://raw.githubusercontent.com/cahyadsn/wilayah_boundaries/main/db/kel/74/wilayah_boundaries_kel_74.71.sql
  python3 -I database/data/bangun-peta-kendari.py <folder-unduhan> resources/data/peta-kendari.json

Batas kecamatan di sumber terlalu kasar (7–15 titik), jadi dibentuk dari gabungan kelurahannya: sisi yang dipakai dua
kelurahan dalam satu kecamatan adalah sisi dalam dan dibuang, sisanya dirangkai jadi cincin. Berkas kec_74 hanya dipakai
untuk nama kecamatan.

Proyeksi equirectangular (lintang Kendari ±4°, distorsi diabaikan), lebar 1000 satuan; garis disederhanakan dengan
Douglas–Peucker. Titik label tiap wilayah = titik terdalam di dalam poligon (bukan centroid, yang bisa jatuh di luar).
`warna` = indeks 0–3 pewarnaan peta: wilayah yang berbagi sisi batas tidak pernah sewarna.
"""
import json
import math
import re
import sys

folder, keluar = sys.argv[1:3]
LEBAR = 1000.0
AWALAN = '74.71.'


def baca(path):
    isi = open(path, encoding='utf-8').read()
    pola = r"\('(" + re.escape(AWALAN) + r"[0-9.]*)','([^']*)',[-0-9.]+,[-0-9.]+,'(\[.*?\])'\)"
    return {kode: (nama, json.loads(jalur)) for kode, nama, jalur in re.findall(pola, isi)}


def cincin(jalur):
    """Semua cincin (daftar titik [lat, lng]) dari Polygon/MultiPolygon bersarang."""
    if isinstance(jalur[0][0], (int, float)):
        return [jalur]
    return [c for bagian in jalur for c in cincin(bagian)]


kel = {k: v for k, v in baca(f'{folder}/wilayah_boundaries_kel_74.71.sql').items() if k.count('.') == 3}


def kotak_pengganti(jalur):
    """Sumber memakai persegi 4 titik di sekitar satu titik bagi kelurahan yang batasnya belum ada (mis. Wundumbatu)."""
    c = cincin(jalur)
    return len(c) == 1 and len(c[0]) <= 5 and len({round(t[0], 6) for t in c[0]}) == 2 and len({round(t[1], 6) for t in c[0]}) == 2


tanpa_batas = {k for k, (_, j) in kel.items() if kotak_pengganti(j)}


def gabung(daftar_cincin):
    """Garis luar gabungan beberapa poligon yang bersebelahan (sisi bersama saling meniadakan)."""
    hitung = {}
    for c in daftar_cincin:
        t = [(round(a, 7), round(b, 7)) for a, b in c]
        for i in range(len(t)):
            if t[i - 1] != t[i]:
                kunci = tuple(sorted((t[i - 1], t[i])))
                hitung[kunci] = hitung.get(kunci, 0) + 1
    tetangga = {}
    for (a, b), n in hitung.items():
        if n == 1:
            tetangga.setdefault(a, []).append(b)
            tetangga.setdefault(b, []).append(a)
    hasil = []
    while any(tetangga.values()):
        awal = next(v for v, n in tetangga.items() if n)
        jalur, kini = [awal], awal
        while True:
            berikut = tetangga[kini].pop()
            tetangga[berikut].remove(kini)
            if berikut == awal:
                break
            jalur.append(berikut)
            kini = berikut
            if not tetangga[kini]:
                break
        if len(jalur) >= 3:
            hasil.append([list(t) for t in jalur])
    return hasil


nama_kec = {k: v[0] for k, v in baca(f'{folder}/wilayah_boundaries_kec_74.sql').items() if k.count('.') == 2}
kec = {k: (nama, gabung([c for kk, (_, j) in kel.items() if kk.startswith(k + '.') and kk not in tanpa_batas for c in cincin(j)]))
       for k, nama in nama_kec.items()}

semua = [t for _, j in list(kec.values()) + [v for k, v in kel.items() if k not in tanpa_batas] for c in cincin(j) for t in c]
min_lat, max_lat = min(t[0] for t in semua), max(t[0] for t in semua)
min_lng, max_lng = min(t[1] for t in semua), max(t[1] for t in semua)
kos = math.cos(math.radians((min_lat + max_lat) / 2))
skala = LEBAR / ((max_lng - min_lng) * kos)
TINGGI = round((max_lat - min_lat) * skala, 1)


def proyeksi(t):
    return ((t[1] - min_lng) * kos * skala, (max_lat - t[0]) * skala)


def jarak_ke_garis(p, a, b):
    (x, y), (x1, y1), (x2, y2) = p, a, b
    dx, dy = x2 - x1, y2 - y1
    if dx == dy == 0:
        return math.hypot(x - x1, y - y1)
    u = max(0, min(1, ((x - x1) * dx + (y - y1) * dy) / (dx * dx + dy * dy)))
    return math.hypot(x - (x1 + u * dx), y - (y1 + u * dy))


def sederhanakan(titik, eps):
    if len(titik) < 3:
        return titik
    tumpukan, simpan = [(0, len(titik) - 1)], {0, len(titik) - 1}
    while tumpukan:
        a, b = tumpukan.pop()
        jauh, idx = 0, None
        for i in range(a + 1, b):
            d = jarak_ke_garis(titik[i], titik[a], titik[b])
            if d > jauh:
                jauh, idx = d, i
        if idx is not None and jauh > eps:
            simpan.add(idx)
            tumpukan += [(a, idx), (idx, b)]
    return [titik[i] for i in sorted(simpan)]


def luas_cincin(c):
    return abs(sum(c[i][0] * c[i - 1][1] - c[i - 1][0] * c[i][1] for i in range(len(c)))) / 2


def di_dalam(p, cincin_):
    x, y, dalam = p[0], p[1], False
    for c in cincin_:
        for i in range(len(c)):
            (x1, y1), (x2, y2) = c[i - 1], c[i]
            if (y1 > y) != (y2 > y) and x < (x2 - x1) * (y - y1) / (y2 - y1) + x1:
                dalam = not dalam
    return dalam


def titik_label(cincin_):
    """Titik terdalam (jarak terjauh dari tepi) pada poligon terbesar, cari grid lalu perhalus."""
    besar = max(cincin_, key=luas_cincin)
    xs, ys = [t[0] for t in besar], [t[1] for t in besar]
    terbaik, jarak_terbaik = (sum(xs) / len(xs), sum(ys) / len(ys)), -1
    x0, x1, y0, y1 = min(xs), max(xs), min(ys), max(ys)
    for putaran in range(3):
        langkah = 24
        for i in range(langkah + 1):
            for j in range(langkah + 1):
                p = (x0 + (x1 - x0) * i / langkah, y0 + (y1 - y0) * j / langkah)
                if not di_dalam(p, [besar]):
                    continue
                d = min(jarak_ke_garis(p, besar[k - 1], besar[k]) for k in range(len(besar)))
                if d > jarak_terbaik:
                    terbaik, jarak_terbaik = p, d
        lebar_, tinggi_ = (x1 - x0) / 4, (y1 - y0) / 4
        x0, x1, y0, y1 = terbaik[0] - lebar_, terbaik[0] + lebar_, terbaik[1] - tinggi_, terbaik[1] + tinggi_
    return [round(terbaik[0], 1), round(terbaik[1], 1)]


def fitur(nama, jalur, eps, luas_min):
    if kotak_pengganti(jalur):
        # Tanpa batas: hanya titik tengah kotak (posisi perkiraan) untuk penanda di peta.
        x, y = proyeksi((sum(t[0] for t in jalur[:4]) / 4, sum(t[1] for t in jalur[:4]) / 4))
        return {'nama': nama, 'd': '', 'bbox': None, 'label': [round(x, 1), round(y, 1)], 'tanpaBatas': True}
    hasil = []
    for c in cincin(jalur):
        p = sederhanakan([proyeksi(t) for t in c], eps)
        if len(p) >= 3 and luas_cincin(p) >= luas_min:
            hasil.append(p)
    d = ''.join('M' + 'L'.join(f'{x:.1f} {y:.1f}' for x, y in c) + 'Z' for c in hasil)
    xs = [x for c in hasil for x, _ in c]
    ys = [y for c in hasil for _, y in c]
    return {
        'nama': nama,
        'd': d.replace('.0 ', ' ').replace('.0L', 'L').replace('.0Z', 'Z'),
        'bbox': [round(min(xs), 1), round(min(ys), 1), round(max(xs), 1), round(max(ys), 1)],
        'label': titik_label(hasil),
    }


def sisi(jalur):
    """Sisi (pasangan titik dibulatkan) dari semua cincin, untuk mencari wilayah bertetangga."""
    hasil = set()
    for c in cincin(jalur):
        t = [(round(a, 7), round(b, 7)) for a, b in c]
        hasil |= {tuple(sorted((t[i - 1], t[i]))) for i in range(len(t)) if t[i - 1] != t[i]}
    return hasil


def warnai(kode_jalur):
    """Indeks warna 0–3 (pewarnaan rakus, wilayah terbanyak tetangga dulu) supaya wilayah bertetangga tidak sewarna."""
    sisi_ = {k: sisi(j) for k, j in kode_jalur.items()}
    tetangga = {k: {l for l in sisi_ if l != k and sisi_[k] & sisi_[l]} for k in sisi_}
    warna = {}
    for k in sorted(tetangga, key=lambda k: (-len(tetangga[k]), k)):
        dipakai = {warna[l] for l in tetangga[k] if l in warna}
        warna[k] = next(i for i in range(8) if i not in dipakai)
    return warna


# Kecamatan: dari gabungan kelurahan (titik sama persis dengan kelurahan tetangga di kecamatan lain).
warna_kec = warnai({k: j for k, (_, j) in kec.items()})
# Kelurahan: diwarnai di antara sesama kelurahan satu kecamatan (peta detail hanya menampilkan satu kecamatan).
warna_kel = {}
for k_kec in kec:
    warna_kel |= warnai({k: j for k, (_, j) in kel.items() if k.startswith(k_kec + '.') and k not in tanpa_batas})

data = {
    'sumber': 'Batas wilayah: Kepmendagri No. 300.2.2-2430 Tahun 2025, data github.com/cahyadsn/wilayah_boundaries (MIT)',
    'viewBox': [0, 0, LEBAR, TINGGI],
    # Cincin kecil di kecamatan = celah tipis antarkelurahan yang sisinya tidak berimpit sempurna; dibuang.
    'kecamatan': {k: {**fitur(n, j, 0.5, 25.0), 'warna': warna_kec[k]} for k, (n, j) in sorted(kec.items())},
    'kelurahan': {k: {**fitur(n, j, 0.25, 2.0), 'warna': warna_kel.get(k, 0)} for k, (n, j) in sorted(kel.items())},
}
json.dump(data, open(keluar, 'w', encoding='utf-8'), ensure_ascii=False, separators=(',', ':'))
print(f'{len(data["kecamatan"])} kecamatan, {len(data["kelurahan"])} kelurahan, viewBox 0 0 {LEBAR:g} {TINGGI}')
