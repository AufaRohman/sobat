// Menggambar barcode untuk label & barcode uji.
// Pemakaian: <canvas data-barcode="gs1datamatrix" data-teks="(01)...(17)...(10)..."></canvas>
// Jenis: gs1datamatrix (kemasan BPOM), datamatrix, code128 (label rak/batch).
// bwip-js besar (~1 MB), jadi hanya dimuat di halaman yang memang punya barcode.
export async function gambarSemuaBarcode(akar = document) {
    const daftar = akar.querySelectorAll('canvas[data-barcode]');
    if (!daftar.length) return;
    const { default: bwipjs } = await import('bwip-js');
    daftar.forEach((kanvas) => {
        const jenis = kanvas.dataset.barcode;
        try {
            const opsi = { bcid: jenis, text: kanvas.dataset.teks, scale: Number(kanvas.dataset.skala || 3) };
            // Barcode 1D: beri tinggi dan teks di bawahnya. Barcode 2D menentukan ukurannya sendiri
            // (bwip-js menolak opsi height bernilai undefined).
            if (jenis === 'code128') Object.assign(opsi, { height: 12, includetext: true, textxalign: 'center', textsize: 9 });
            bwipjs.toCanvas(kanvas, opsi);
            kanvas.dataset.tergambar = '1';
        } catch (e) {
            console.error('Gagal menggambar barcode', kanvas.dataset.teks, e);
        }
    });
}
