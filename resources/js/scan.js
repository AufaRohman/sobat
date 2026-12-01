// Kolom scan barcode.
// - Scanner USB bekerja seperti keyboard: mengetik isi barcode lalu menekan Enter.
// - Tombol kamera: memindai dengan kamera HP/laptop (untuk demo tanpa alat scan).
// Kolom: <input data-scan>. Saat scan selesai, kolom memicu event "scan" dengan detail = teks.
// Tambah data-scan-kirim agar formulir langsung dikirim setelah scan.

function kirimScan(input) {
    const teks = input.value;
    if (!teks.trim()) return;
    input.dispatchEvent(new CustomEvent('scan', { detail: teks, bubbles: true }));
    // <input data-scan data-scan-kirim>: langsung kirim formulirnya (halaman tanpa JavaScript khusus).
    if ('scanKirim' in input.dataset && input.form) {
        input.readOnly = true;
        input.form.requestSubmit();
    }
}

let pemindai = null;

async function bukaKamera(input) {
    const { Html5Qrcode, Html5QrcodeSupportedFormats: F } = await import('html5-qrcode');

    const dialog = document.createElement('dialog');
    dialog.className = 'w-full max-w-md rounded-xl p-0 backdrop:bg-slate-900/60';
    dialog.innerHTML = `
        <div class="flex items-center justify-between border-b border-slate-100 px-4 py-3">
            <p class="font-medium">Arahkan kamera ke barcode</p>
            <button type="button" data-tutup class="rounded-md px-2 py-1 text-sm text-slate-600 hover:bg-slate-100">Tutup</button>
        </div>
        <div id="area-kamera" class="aspect-square w-full bg-slate-900"></div>
        <p class="px-4 py-3 text-xs text-slate-500">Mendukung DataMatrix (barcode 2D BPOM), QR, Code 128, dan EAN.</p>`;
    document.body.appendChild(dialog);
    dialog.showModal();

    const tutup = async () => {
        try { await pemindai?.stop(); } catch (_) { /* sudah berhenti */ }
        pemindai = null;
        dialog.close();
        dialog.remove();
    };
    dialog.querySelector('[data-tutup]').addEventListener('click', tutup);
    dialog.addEventListener('cancel', tutup);

    pemindai = new Html5Qrcode('area-kamera', {
        formatsToSupport: [F.DATA_MATRIX, F.QR_CODE, F.CODE_128, F.EAN_13, F.EAN_8],
        verbose: false,
    });
    try {
        await pemindai.start({ facingMode: 'environment' }, { fps: 10, qrbox: 240 }, async (teks) => {
            input.value = teks;
            await tutup();
            input.focus();
            kirimScan(input);
        });
    } catch (e) {
        dialog.querySelector('#area-kamera').innerHTML =
            '<p class="p-6 text-center text-sm text-white">Kamera tidak bisa dibuka. Izinkan akses kamera di browser, atau gunakan scanner USB / ketik manual.</p>';
    }
}

export function pasangKolomScan(akar = document) {
    akar.querySelectorAll('input[data-scan]:not([data-scan-siap])').forEach((input) => {
        input.dataset.scanSiap = '1';
        input.autocomplete = 'off';
        input.addEventListener('keydown', (e) => {
            if (e.key === 'Enter') {
                e.preventDefault();
                kirimScan(input);
            }
        });

        const tombol = document.createElement('button');
        tombol.type = 'button';
        tombol.title = 'Pindai dengan kamera';
        tombol.setAttribute('aria-label', 'Pindai dengan kamera');
        tombol.className = 'shrink-0 rounded-md border border-slate-300 bg-white px-3 text-slate-600 hover:bg-slate-50';
        tombol.innerHTML = '<svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 8V5a2 2 0 012-2h3M16 3h3a2 2 0 012 2v3M21 16v3a2 2 0 01-2 2h-3M8 21H5a2 2 0 01-2-2v-3M7 12h10"/></svg>';
        tombol.addEventListener('click', () => bukaKamera(input));

        const bungkus = document.createElement('div');
        bungkus.className = 'flex gap-2';
        input.parentNode.insertBefore(bungkus, input);
        bungkus.append(input, tombol);
    });
}
