# Design System SOBAT

> Dibuat dengan skill `ui-ux-pro-max` (`--design-system`, density 8, motion 2, variance 3).
> **Bagian "Penyesuaian SOBAT" di bawah ini MENGALAHKAN hasil generator** di bagian setelahnya.

## Penyesuaian SOBAT (wajib diikuti)

| Topik | Hasil generator | Dipakai di SOBAT | Alasan |
|---|---|---|---|
| Warna merek | Hijau farmasi `#15803D`, latar `#F0FDF4`, border `#BBF7D0` | **Teal** (`teal-700` `#0F766E` tombol/aktif, `teal-50` sorotan), latar `slate-50`, border `slate-200` | Hijau/kuning/merah sudah punya arti klinis (status kedaluwarsa Tabel 3.3). Warna merek tidak boleh memakai hue status. |
| Warna status | – | Hijau `emerald`, Kuning `amber`, Merah `red`, Terkunci `slate` – **selalu dengan ikon + teks arti** | Aturan UX "Color Only" (High): informasi tidak boleh hanya lewat warna. |
| Aksen/info | `#0369A1` | `sky-700` untuk info & tautan sekunder | Sesuai generator. |
| Font isi & judul | Fira Sans (isi), Fira Code (judul) | **Fira Sans** untuk isi **dan** judul | Judul monospace sulit dibaca untuk kalimat bahasa Indonesia. |
| Font kode | Fira Code | **Fira Code** untuk no. batch, GTIN, kode rak, label | Membedakan 0/O dan 1/l saat petugas mencocokkan kode. |
| Sumber font | Google Fonts | **Di-bundle** lewat `@fontsource` | Jaringan RS bisa tanpa internet. |
| Pola halaman | Trust & Authority + Conversion (landing page) | **Tidak dipakai** | SOBAT aplikasi internal, bukan halaman pemasaran. |
| Motion | Scroll reveal GSAP | **Tidak ada animasi dekoratif**; transisi 150–200 ms hanya untuk hover/menu; hormati `prefers-reduced-motion` | Alat kerja harus cepat dan tenang. |

### Aturan komponen
- Teks isi minimal 12 px; teks penting (kode rak, status) minimal 14 px.
- Kontras teks minimal 4.5:1. Jangan memakai `slate-400` untuk teks; minimal `slate-500`.
- Setiap tombol/tautan punya fokus terlihat (`focus-visible` ring teal) dan area klik minimal 24×24 px.
- Tombol aksi async: nonaktif + label "Memproses…" selama menunggu (cegah klik ganda).
- Kolom scan: tampilkan status "Memeriksa…" saat menunggu server, lalu hasil berhasil/gagal dengan ikon.
- Galat form: pesan di bawah kolom (aria-describedby) + ringkasan galat di atas yang menerima fokus.
- Tabel lebar: gulir horizontal di layar kecil; angka rata kanan `tabular-nums`.
- Ikon: SVG garis (komponen `<x-ikon>`), tanpa emoji.

### Bahasa visual (skill `ui-styling`, jalur Tailwind-only)
shadcn/ui khusus React, jadi tidak dipakai. Gayanya ditiru dengan Tailwind:
- **Permukaan merek** (panel login, kartu sapaan dashboard): gradien `from-teal-700 via-teal-800/900 to-slate-900/950`
  + lapisan `pola-titik` di **div terpisah** (utilitas pola menimpa `background-image`). Hanya di sini, jangan di kartu biasa.
- **Menu samping gelap** `slate-950`, item aktif `bg-white/10` + bar teal-400 di kiri. Teks di atas gelap minimal `slate-400`.
- **Kartu/tabel**: `rounded-2xl bg-white shadow-kartu ring-1 ring-slate-200/80`; hover `shadow-angkat` (200 ms).
- **Tombol primer** `shadow-tombol`; input `rounded-lg` dengan fokus `ring-4 ring-teal-600/15`.
- **Kode** (rak, batch) tampil sebagai "chip": `rounded-md bg-slate-100 px-1.5 font-mono font-semibold`.
- Komponen baru: `<x-logo>`, `<x-status-ed>`.

---

# Hasil generator (acuan, lihat penyesuaian di atas)

> **LOGIC:** When building a specific page, first check `design-system/pages/[page-name].md`.
> If that file exists, its rules **override** this Master file.
> If not, strictly follow the rules below.

---

**Project:** SOBAT
**Generated:** 2026-11-19 10:18:17
**Category:** Pharmacy/Drug Store
**Design Dials:** Variance 3/10 (Centered / Minimal) | Motion 2/10 (Subtle) | Density 8/10 (Dense / Dashboard)

---

## Global Rules

### Color Palette

| Role | Hex | CSS Variable |
|------|-----|--------------|
| Primary | `#15803D` | `--color-primary` |
| On Primary | `#FFFFFF` | `--color-on-primary` |
| Secondary | `#22C55E` | `--color-secondary` |
| On Secondary | `#0F172A` | `--color-on-secondary` |
| Accent/CTA | `#0369A1` | `--color-accent` |
| On Accent/CTA | `#FFFFFF` | `--color-on-accent` |
| Background | `#F0FDF4` | `--color-background` |
| Foreground | `#14532D` | `--color-foreground` |
| Card | `#FFFFFF` | `--color-card` |
| Card Foreground | `#14532D` | `--color-card-foreground` |
| Muted | `#E8F0F1` | `--color-muted` |
| Muted Foreground | `#475569` | `--color-muted-foreground` |
| Border | `#BBF7D0` | `--color-border` |
| Destructive | `#DC2626` | `--color-destructive` |
| On Destructive | `#FFFFFF` | `--color-on-destructive` |
| Ring | `#15803D` | `--color-ring` |

**Color Notes:** Pharmacy green + trust blue

### Typography

- **Heading Font:** Fira Code
- **Body Font:** Fira Sans
- **Mood:** dashboard, data, analytics, code, technical, precise
- **Google Fonts:** [Fira Code + Fira Sans](https://fonts.googleapis.com/css2?family=Fira+Code:wght@400;500;600;700&family=Fira+Sans:wght@300;400;500;600;700&display=swap)

**CSS Import:**
```css
@import url('https://fonts.googleapis.com/css2?family=Fira+Code:wght@400;500;600;700&family=Fira+Sans:wght@300;400;500;600;700&display=swap');
```

### Spacing Variables

*Density: 8/10 — Dense / Dashboard*

| Token | Value | Usage |
|-------|-------|-------|
| `--space-xs` | `2px` / `0.125rem` | Tight gaps |
| `--space-sm` | `4px` / `0.25rem` | Icon gaps, inline spacing |
| `--space-md` | `8px` / `0.5rem` | Standard padding |
| `--space-lg` | `12px` / `0.75rem` | Section padding |
| `--space-xl` | `16px` / `1rem` | Large gaps |
| `--space-2xl` | `24px` / `1.5rem` | Section margins |
| `--space-3xl` | `32px` / `2rem` | Hero padding |

### Shadow Depths

| Level | Value | Usage |
|-------|-------|-------|
| `--shadow-sm` | `0 1px 2px rgba(0,0,0,0.05)` | Subtle lift |
| `--shadow-md` | `0 4px 6px rgba(0,0,0,0.1)` | Cards, buttons |
| `--shadow-lg` | `0 10px 15px rgba(0,0,0,0.1)` | Modals, dropdowns |
| `--shadow-xl` | `0 20px 25px rgba(0,0,0,0.15)` | Hero images, featured cards |

---

## Component Specs

### Buttons

```css
/* Primary Button */
.btn-primary {
  background: #0369A1;
  color: #FFFFFF;
  padding: 12px 24px;
  border-radius: 8px;
  font-weight: 600;
  transition: all 200ms ease;
  cursor: pointer;
}

.btn-primary:hover {
  opacity: 0.9;
  transform: translateY(-1px);
}

/* Secondary Button */
.btn-secondary {
  background: transparent;
  color: #15803D;
  border: 2px solid #15803D;
  padding: 12px 24px;
  border-radius: 8px;
  font-weight: 600;
  transition: all 200ms ease;
  cursor: pointer;
}
```

### Cards

```css
.card {
  background: #F0FDF4;
  border-radius: 12px;
  padding: 24px;
  box-shadow: var(--shadow-md);
  transition: all 200ms ease;
  cursor: pointer;
}

.card:hover {
  box-shadow: var(--shadow-lg);
  transform: translateY(-2px);
}
```

### Inputs

```css
.input {
  padding: 12px 16px;
  border: 1px solid #E2E8F0;
  border-radius: 8px;
  font-size: 16px;
  transition: border-color 200ms ease;
}

.input:focus {
  border-color: #15803D;
  outline: none;
  box-shadow: 0 0 0 3px #15803D20;
}
```

### Modals

```css
.modal-overlay {
  background: rgba(0, 0, 0, 0.5);
  backdrop-filter: blur(4px);
}

.modal {
  background: white;
  border-radius: 16px;
  padding: 32px;
  box-shadow: var(--shadow-xl);
  max-width: 500px;
  width: 90%;
}
```

---

## Style Guidelines

**Style:** Minimalism & Swiss Style

**Keywords:** Clean, simple, spacious, functional, white space, high contrast, geometric, sans-serif, grid-based, essential

**Best For:** Enterprise apps, dashboards, documentation sites, SaaS platforms, professional tools

**Key Effects:** Subtle hover (200-250ms), smooth transitions, sharp shadows if any, clear type hierarchy, fast loading

### Page Pattern

**Pattern Name:** Trust & Authority + Conversion

- **Conversion Strategy:** Security badges. Case studies. Transparent pricing. Low-friction form. Provide pause/stop and stop the logo carousel on focus, hover, and reduced motion. Previous/next controls provide the keyboard equivalent; pause offscreen/hidden and render a static logo set under reduced motion.
- **CTA Placement:** Contact Sales / Get Quote (primary) + Nav
- **Section Order:** Hero (mission/credibility) > Proof (logos, certs, stats) > Solution overview > Clear CTA path

---

## Motion

**Scroll Reveal** (Subtle) — Trigger: scroll (viewport enter) | Duration: 300-400ms | Easing: `power1.out`

```js
gsap.from(el, { opacity: 0, y: 12, duration: 0.35, ease: 'power1.out', scrollTrigger: { trigger: el, start: 'top 90%', toggleActions: 'play none none reverse' } });
```

**Framework notes:** Requires the ScrollTrigger plugin registered once via gsap.registerPlugin(ScrollTrigger); Use matchMedia('(prefers-reduced-motion: reduce)') to skip non-essential motion and render the final state immediately

- ✅ Keep the y offset small (8-16px) so it reads as a fade, not a slide
- ❌ Don't reveal below-the-fold content needed for SEO/crawlers as invisible-by-default without a no-JS fallback
- ⚡ toggleActions 'play none none reverse' avoids re-triggering on every scroll direction change

---

## Anti-Patterns (Do NOT Use)

- ❌ Confusing layout
- ❌ Privacy concerns
- ❌ AI purple/pink gradients

### Additional Forbidden Patterns

- ❌ **Emojis as icons** — Use SVG icons (Heroicons, Lucide, Simple Icons)
- ❌ **Missing cursor:pointer** — All clickable elements must have cursor:pointer
- ❌ **Layout-shifting hovers** — Avoid scale transforms that shift layout
- ❌ **Low contrast text** — Maintain 4.5:1 minimum contrast ratio
- ❌ **Instant state changes** — Always use transitions (150-300ms)
- ❌ **Invisible focus states** — Focus states must be visible for a11y

---

## Pre-Delivery Checklist

Before delivering any UI code, verify:

- [ ] No emojis used as icons (use SVG instead)
- [ ] All icons from consistent icon set (Heroicons/Lucide)
- [ ] `cursor-pointer` on all clickable elements
- [ ] Hover states with smooth transitions (150-300ms)
- [ ] Light mode: text contrast 4.5:1 minimum
- [ ] Focus states visible for keyboard navigation
- [ ] `prefers-reduced-motion` respected
- [ ] Responsive: 375px, 768px, 1024px, 1440px
- [ ] No content hidden behind fixed navbars
- [ ] No horizontal scroll on mobile
