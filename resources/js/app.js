// Menu samping di layar kecil: buka/tutup.
const menu = document.getElementById('menu-samping');
const latar = document.querySelector('[data-latar-menu]');
const tombolBuka = document.querySelector('[data-buka-menu]');

function aturMenu(terbuka) {
    if (!menu) return;
    menu.classList.toggle('-translate-x-full', !terbuka);
    latar?.classList.toggle('hidden', !terbuka);
    tombolBuka?.setAttribute('aria-expanded', String(terbuka));
}

tombolBuka?.addEventListener('click', () => aturMenu(true));
document.querySelector('[data-tutup-menu]')?.addEventListener('click', () => aturMenu(false));
latar?.addEventListener('click', () => aturMenu(false));
document.addEventListener('keydown', (e) => e.key === 'Escape' && aturMenu(false));

import { gambarSemuaBarcode } from './barcode';
import { pasangKolomScan } from './scan';

gambarSemuaBarcode();
pasangKolomScan();
window.SOBAT = { gambarSemuaBarcode, pasangKolomScan };

// Skrip khusus halaman, dimuat hanya bila dibutuhkan.
if (document.getElementById('obat-masuk')) import('./obat-masuk');
