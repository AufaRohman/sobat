// Halaman Penerimaan Baru (Obat Masuk, proposal 3.2.1).
const akar = document.getElementById('obat-masuk');
const csrf = document.querySelector('meta[name="csrf-token"]')?.content;
const $ = (sel) => akar.querySelector(sel);
const rupiah = (n) => 'Rp ' + Number(n || 0).toLocaleString('id-ID');

let draf = null;      // obat yang sedang dilengkapi
let daftar = [];      // item siap disimpan

async function kirim(url, data) {
    const res = await fetch(url, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrf },
        body: JSON.stringify(data),
    });
    const isi = await res.json().catch(() => ({}));
    return { ok: res.ok, isi };
}

const GAYA_PESAN = { galat: 'bg-red-50 text-red-800', ok: 'bg-emerald-50 text-emerald-800', info: 'bg-slate-100 text-slate-700' };
function pesan(el, teks, jenis = 'galat') {
    el.hidden = !teks;
    el.textContent = teks || '';
    el.className = 'mt-2 rounded-md px-3 py-2 text-sm ' + GAYA_PESAN[jenis] + (teks ? '' : ' hidden');
}

// Selama menunggu server: kolom dikunci + status "Memeriksa…" (mencegah scan/Enter ganda).
async function sambilMemeriksa(input, elPesan, fn) {
    if (input.dataset.sibuk) return;
    input.dataset.sibuk = '1';
    input.readOnly = true;
    input.setAttribute('aria-busy', 'true');
    pesan(elPesan, 'Memeriksa barcode…', 'info');
    try {
        await fn();
    } finally {
        delete input.dataset.sibuk;
        input.readOnly = false;
        input.removeAttribute('aria-busy');
    }
}

function tanggalMinimal() {
    const d = new Date();
    d.setDate(d.getDate() + Number(akar.dataset.minHari));
    return d.toISOString().slice(0, 10);
}

// ---------- 2. Scan kemasan ----------
$('#kode-kemasan').addEventListener('scan', (e) => sambilMemeriksa(e.target, $('[data-pesan-scan]'), async () => {
    const input = e.target;
    const { ok, isi } = await kirim(akar.dataset.urlScan, { kode: e.detail });
    input.value = '';
    if (!ok) return pesan($('[data-pesan-scan]'), isi.pesan || isi.message || 'Gagal membaca barcode.');

    if (daftar.some((i) => i.id_obat === isi.obat.id_obat && isi.no_batch && i.no_batch === isi.no_batch)) {
        return pesan($('[data-pesan-scan]'), `Batch ${isi.no_batch} sudah ada di daftar penerimaan ini.`);
    }
    pesan($('[data-pesan-scan]'), `${isi.obat.nama_obat} terbaca. Lengkapi data di bawah.`, 'ok');
    bukaDraf(isi);
}));

function bukaDraf(isi) {
    draf = { ...isi, id_lokasi: null, label_lokasi: null };
    const s = $('[data-draf]');
    s.hidden = false;
    s.querySelector('[data-f="nama_obat"]').textContent = isi.obat.nama_obat;
    s.querySelector('[data-f="golongan"]').textContent = isi.obat.golongan;
    s.querySelector('[data-f="kondisi_simpan"]').textContent = isi.obat.kondisi_simpan;
    s.querySelector('[data-tanda-lasa]').hidden = !isi.obat.is_lasa;
    s.querySelector('[data-tanda-khusus]').hidden = !isi.obat.khusus;
    s.querySelector('[data-f="harga_jual"]').textContent =
        Object.entries(isi.harga_jual).map(([p, h]) => `${p} ${h ? rupiah(h) : '(belum diisi)'}`).join(' · ');
    s.querySelector('[data-f="lokasi_rek"]').textContent = isi.rekomendasi?.label ?? 'Tidak ada slot';
    s.querySelector('[data-f="alasan"]').textContent = isi.alasan;

    const batch = $('#d_no_batch'), ed = $('#d_tgl_kedaluwarsa');
    batch.value = isi.no_batch ?? '';
    ed.value = isi.kedaluwarsa ?? '';
    ed.min = tanggalMinimal();
    // Data dari barcode 2D terisi otomatis dan dikunci (mengurangi salah ketik).
    batch.readOnly = ed.readOnly = !!isi.dari_barcode;
    [batch, ed].forEach((el) => el.classList.toggle('bg-slate-50', !!isi.dari_barcode));
    $('#d_jumlah').value = '';
    $('#d_harga_beli').value = '';
    $('#kode-rak').value = '';
    pesan($('[data-pesan-rak]'), '');
    cekSiapTambah();
    (isi.dari_barcode ? $('#d_jumlah') : batch).focus();
}

function tutupDraf() {
    draf = null;
    $('[data-draf]').hidden = true;
    $('#kode-kemasan').focus();
}
$('[data-batal-draf]').addEventListener('click', tutupDraf);

// ---------- 3. Validasi isian + scan rak ----------
function galatDraf() {
    if (!$('#d_no_batch').value.trim()) return 'Isi nomor batch.';
    const ed = $('#d_tgl_kedaluwarsa').value;
    if (!ed) return 'Isi tanggal kedaluwarsa.';
    if (ed < tanggalMinimal()) return `Masa simpan kurang dari ${akar.dataset.minHari} hari. Obat tidak dapat diterima.`;
    if (!(Number($('#d_jumlah').value) > 0)) return 'Jumlah harus lebih dari nol.';
    if ($('#d_harga_beli').value === '' || Number($('#d_harga_beli').value) < 0) return 'Isi harga beli.';
    if (daftar.some((i) => i.id_obat === draf.obat.id_obat && i.no_batch === $('#d_no_batch').value.trim()))
        return 'Nomor batch ini sudah ada di daftar.';
    if (!draf.id_lokasi) return 'Pindai barcode rak untuk konfirmasi lokasi.';
    return null;
}

function cekSiapTambah() {
    $('[data-tambah]').disabled = !draf || !!galatDraf();
}
['#d_no_batch', '#d_tgl_kedaluwarsa', '#d_jumlah', '#d_harga_beli'].forEach((s) => $(s).addEventListener('input', cekSiapTambah));

$('#kode-rak').addEventListener('scan', (e) => sambilMemeriksa(e.target, $('[data-pesan-rak]'), async () => {
    const { ok, isi } = await kirim(akar.dataset.urlRak, { kode: e.detail, id_obat: draf.obat.id_obat });
    if (!ok) {
        draf.id_lokasi = null;
        e.target.value = '';
        pesan($('[data-pesan-rak]'), isi.pesan || 'Rak tidak valid.');
    } else {
        draf.id_lokasi = isi.id_lokasi;
        draf.label_lokasi = isi.label;
        const beda = draf.rekomendasi && draf.rekomendasi.id_lokasi !== isi.id_lokasi;
        pesan($('[data-pesan-rak]'), `Lokasi ${isi.label} terkonfirmasi.` + (beda ? ' (berbeda dari rekomendasi, tetap sesuai aturan)' : ''), 'ok');
    }
    cekSiapTambah();
}));

$('[data-tambah]').addEventListener('click', () => {
    const g = galatDraf();
    if (g) return alert(g);
    daftar.push({
        id_obat: draf.obat.id_obat,
        nama_obat: draf.obat.nama_obat,
        no_batch: $('#d_no_batch').value.trim(),
        tgl_kedaluwarsa: $('#d_tgl_kedaluwarsa').value,
        jumlah: Number($('#d_jumlah').value),
        harga_beli: Number($('#d_harga_beli').value),
        id_lokasi: draf.id_lokasi,
        label_lokasi: draf.label_lokasi,
    });
    tampilkanDaftar();
    tutupDraf();
});

// ---------- 4. Daftar & simpan ----------
function tampilkanDaftar() {
    const ul = $('[data-daftar]');
    ul.innerHTML = '';
    daftar.forEach((i, idx) => {
        const li = document.createElement('li');
        li.dataset.indeks = idx;
        li.className = 'flex items-start justify-between gap-3 py-3';
        li.innerHTML = `
            <div class="min-w-0 text-sm">
                <p class="font-medium"></p>
                <p class="text-xs text-slate-500"><span class="font-mono"></span> · ED <span></span> · <span class="font-mono font-semibold text-teal-800"></span></p>
                <p class="text-xs tabular-nums text-slate-600"></p>
            </div>
            <button type="button" class="shrink-0 rounded-md px-2.5 py-1.5 text-sm text-red-700 hover:bg-red-50">Hapus</button>`;
        const p = li.querySelectorAll('p');
        p[0].textContent = i.nama_obat;
        const s = p[1].querySelectorAll('span');
        s[0].textContent = i.no_batch;
        s[1].textContent = i.tgl_kedaluwarsa.split('-').reverse().join('/');
        s[2].textContent = i.label_lokasi;
        p[2].textContent = `${i.jumlah.toLocaleString('id-ID')} × ${rupiah(i.harga_beli)}`;
        const hapus = li.querySelector('button');
        hapus.setAttribute('aria-label', `Hapus ${i.nama_obat} batch ${i.no_batch}`);
        hapus.addEventListener('click', () => { daftar.splice(idx, 1); tampilkanDaftar(); });
        ul.appendChild(li);
    });
    $('[data-kosong]').hidden = daftar.length > 0;
    $('[data-ringkasan]').hidden = daftar.length === 0;
    $('[data-total]').textContent = rupiah(daftar.reduce((t, i) => t + i.jumlah * i.harga_beli, 0));
    $('[data-simpan]').disabled = daftar.length === 0;
}

$('[data-simpan]').addEventListener('click', async (e) => {
    const tombol = e.currentTarget;
    const kotakGalat = $('[data-galat-simpan]');
    kotakGalat.hidden = true;
    tombol.disabled = true;
    tombol.textContent = 'Menyimpan…';

    const { ok, isi } = await kirim(akar.dataset.urlSimpan, {
        id_supplier: $('#id_supplier').value,
        no_faktur: $('#no_faktur').value,
        tgl_terima: $('#tgl_terima').value,
        item: daftar,
    });

    if (ok) {
        window.location = isi.url;
        return;
    }
    // Ringkasan galat di atas + tandai obat yang bermasalah langsung di daftarnya.
    const galat = isi.errors ?? { umum: [isi.message || 'Gagal menyimpan.'] };
    const ul = kotakGalat.querySelector('[data-daftar-galat]');
    ul.innerHTML = '';
    tampilkanDaftar();
    for (const [kolom, pesanGalat] of Object.entries(galat)) {
        const m = kolom.match(/^item\.(\d+)\./);
        const item = m && $(`[data-daftar] li[data-indeks="${m[1]}"]`);
        pesanGalat.forEach((g) => {
            const li = document.createElement('li');
            li.textContent = item ? `${daftar[m[1]].nama_obat} (${daftar[m[1]].no_batch}): ${g}` : g;
            ul.appendChild(li);
            if (item) {
                item.classList.add('rounded-md', 'bg-red-50', 'px-2', 'ring-1', 'ring-red-300');
                const p = document.createElement('p');
                p.className = 'mt-1 text-xs font-medium text-red-700';
                p.textContent = g;
                item.firstElementChild.appendChild(p);
            }
        });
    }
    kotakGalat.hidden = false;
    kotakGalat.focus();
    tombol.disabled = false;
    tombol.textContent = 'Simpan penerimaan & tambah stok';
});
