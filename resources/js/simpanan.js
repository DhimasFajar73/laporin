/* Pilihan yang diingat di perangkat ini. Bila browser memblokir penyimpanan, pilihan berlaku sampai halaman ditutup. */
const sementara = new Map();

export function ambil(kunci, bawaan = null) {
    if (sementara.has(kunci)) return sementara.get(kunci) ?? bawaan;
    try {
        return localStorage.getItem(`laporin:${kunci}`) ?? bawaan;
    } catch {
        return bawaan;
    }
}

export function simpan(kunci, nilai) {
    try {
        if (nilai === null) localStorage.removeItem(`laporin:${kunci}`);
        else localStorage.setItem(`laporin:${kunci}`, nilai);
    } catch {
        sementara.set(kunci, nilai);
    }
}
