---
name: "TemuBalik Design System"
description: "Sistem desain bersih, modern, dan profesional untuk TemuBalik — platform Lost & Found kampus universitas di Indonesia."
---

## Overview

TemuBalik adalah platform SaaS manajemen barang hilang dan temuan (Campus Lost & Found Information System) untuk lingkungan kampus universitas di Indonesia. Antarmuka dirancang agar terasa terpercaya, terstruktur, dan siap produksi — memadukan kejelasan visual dashboard fintech modern dengan keteraturan portal administrasi akademik.

Gaya desain yang diusung adalah **Corporate / Modern Minimalist**: ruang putih yang lega, hierarki tipografi yang tegas, kartu dengan sudut membulat lembut, batas tipis netral, serta penggunaan warna semantik yang disiplin tanpa gradien atau elemen dekoratif berlebihan.

## Colors

Palet warna TemuBalik berpusat pada **Deep Navy** (`#14213D`) untuk otoritas dan kejelasan struktural, dipadukan dengan **Royal Blue** (`#2563EB`) untuk aksi utama dan fokus interaktif, di atas kanvas **Soft Gray** (`#F7F9FC`) dan permukaan **White** (`#FFFFFF`). Warna status (**Success**, **Warning**, **Danger**) hanya digunakan untuk menandai status laporan dan klaim secara semantik.

- **Primary (`#14213D`):** Warna utama merek untuk navigasi, header tabel, dan elemen identitas kampus.
- **Secondary (`#2563EB`):** Aksi utama (CTA), tautan aktif, dan penanda fokus interaktif.
- **Surface & Background (`#FFFFFF`, `#F7F9FC`):** Lapisan bersih dengan kontras lembut antara kanvas dan kartu.
- **Text (`#172033`, `#687386`):** Dark Navy untuk keterbacaan utama dan Muted Gray untuk metadata sekunder.
- **Status (`#16A34A`, `#F59E0B`, `#DC2626`):** Hijau untuk terverifikasi/selesai, oranye untuk menunggu verifikasi, dan merah untuk ditolak/barang hilang.

```yaml
colors:
  primary: "#14213D"
  on-primary: "#FFFFFF"
  primary-container: "#EDF0FF"
  on-primary-container: "#0D1B36"
  secondary: "#2563EB"
  on-secondary: "#FFFFFF"
  secondary-container: "#EEF0FF"
  on-secondary-container: "#002A78"
  background: "#F7F9FC"
  on-background: "#172033"
  surface: "#FFFFFF"
  on-surface: "#172033"
  surface-container: "#F0F4FA"
  on-surface-container: "#172033"
  muted: "#687386"
  outline: "#CBD5E1"
  outline-variant: "#E2E8F0"
  success: "#16A34A"
  on-success: "#002109"
  success-container: "#DCFCE7"
  on-success-container: "#005320"
  warning: "#F59E0B"
  on-warning: "#2A1700"
  warning-container: "#FEF3C7"
  on-warning-container: "#653E00"
  danger: "#DC2626"
  on-danger: "#FFFFFF"
  danger-container: "#FEE2E2"
  on-danger-container: "#93000B"
```

## Typography

Sistem tipografi menggunakan **Plus Jakarta Sans** untuk judul dan label antarmuka guna memberikan karakter modern yang ramah namun profesional, dipasangkan dengan **Instrument Sans** untuk teks isi agar nyaman dibaca pada tabel data dan deskripsi panjang, serta **Geist Mono** untuk ID laporan (`#TB-2026-...`), NIM, dan angka tabular.

```yaml
typography:
  display-lg:
    fontFamily: "Plus Jakarta Sans"
    fontSize: 44px
    fontWeight: 700
    lineHeight: 52px
    letterSpacing: -0.75px
  display-lg-mobile:
    fontFamily: "Plus Jakarta Sans"
    fontSize: 30px
    fontWeight: 700
    lineHeight: 38px
    letterSpacing: -0.5px
  headline-lg:
    fontFamily: "Plus Jakarta Sans"
    fontSize: 28px
    fontWeight: 700
    lineHeight: 36px
    letterSpacing: -0.4px
  headline-md:
    fontFamily: "Plus Jakarta Sans"
    fontSize: 22px
    fontWeight: 700
    lineHeight: 30px
    letterSpacing: -0.25px
  title-lg:
    fontFamily: "Plus Jakarta Sans"
    fontSize: 18px
    fontWeight: 600
    lineHeight: 26px
    letterSpacing: -0.15px
  title-md:
    fontFamily: "Plus Jakarta Sans"
    fontSize: 16px
    fontWeight: 600
    lineHeight: 24px
    letterSpacing: 0px
  body-lg:
    fontFamily: "Instrument Sans"
    fontSize: 16px
    fontWeight: 400
    lineHeight: 24px
    letterSpacing: 0px
  body-md:
    fontFamily: "Instrument Sans"
    fontSize: 14px
    fontWeight: 400
    lineHeight: 20px
    letterSpacing: 0px
  body-sm:
    fontFamily: "Instrument Sans"
    fontSize: 13px
    fontWeight: 400
    lineHeight: 18px
    letterSpacing: 0px
  label-lg:
    fontFamily: "Plus Jakarta Sans"
    fontSize: 14px
    fontWeight: 600
    lineHeight: 20px
    letterSpacing: 0px
  label-md:
    fontFamily: "Plus Jakarta Sans"
    fontSize: 12px
    fontWeight: 600
    lineHeight: 16px
    letterSpacing: 0.1px
  label-sm:
    fontFamily: "Plus Jakarta Sans"
    fontSize: 12px
    fontWeight: 600
    lineHeight: 14px
    letterSpacing: 0.2px
  mono-md:
    fontFamily: "Geist Mono"
    fontSize: 13px
    fontWeight: 500
    lineHeight: 18px
    letterSpacing: 0px
```

## Layout & Spacing

Tata letak menggunakan **Fixed-Max-Width Grid** (`1280px`) untuk halaman publik dan **Sidebar + Fluid Main Workspace** (`260px` sidebar tetap pada desktop, drawer lipat pada tablet/mobile) untuk dashboard mahasiswa dan admin. Skala jarak berbasis kelipatan **4px / 8px** menjaga ritme visual yang konsisten antara padding dalam komponen dan jarak antarseksi.

```yaml
spacing:
  gutter-xs: 4px
  gutter-sm: 8px
  gutter-md: 16px
  gutter-lg: 24px
  gutter-xl: 32px
  section: 48px
  page-margin: 24px
```

## Elevation & Depth

Hierarki visual dibangun terutama melalui perbedaan permukaan (`#F7F9FC` vs `#FFFFFF`) dan **batas tipis netral** (`1px solid #E2E8F0`). Bayangan hanya digunakan secara halus (`0 1px 3px rgba(20, 33, 61, 0.05)`) pada kartu interaktif, dropdown, dan dialog konfirmasi agar antarmuka tetap ringan dan tidak berisik. Hindari bayangan berat atau efek kaca buram (glassmorphism).

## Shapes

Bahasa bentuk TemuBalik mengandalkan sudut membulat yang modern dan ramah (**10px–16px**) untuk kartu, kontainer tabel, dan formulir, serta sudut **10px** untuk tombol dan input agar seluruh kontrol terasa serasi. Badge status dan avatar menggunakan bentuk kapsul penuh (`9999px`).

```yaml
rounded:
  sm: 6px
  DEFAULT: 10px
  md: 12px
  lg: 16px
  xl: 20px
  full: 9999px
```

## Motion & Micro-interaction

Gerakan bersifat cepat, fungsional, dan tidak mencolok. Perubahan status hover tombol, baris tabel, dan fokus input merespons dalam 120ms, sedangkan pembukaan modal atau drawer menggunakan transisi masuk 200ms dengan kurva deselerasi halus. Tidak ada animasi berulang yang bersifat dekoratif.

```yaml
motion:
  state-change:
    duration: 120ms
    delay: 0ms
    timingFunction: ease-out
  surface-enter:
    duration: 200ms
    delay: 0ms
    timingFunction: cubic-bezier(0.2, 0, 0, 1)
  surface-exit:
    duration: 150ms
    delay: 0ms
    timingFunction: cubic-bezier(0.3, 0, 1, 1)
```

## Voice & Content Strategy

- **Nada bicara:** Profesional, membantu, ringkas, dan jelas (Bahasa Indonesia baku namun akrab bagi mahasiswa).
- **Kapitalisasi:** *Sentence case* untuk pesan dan deskripsi; *Title Case* ringkas untuk judul halaman, label navigasi, dan tombol aksi.
- **Terminologi konsisten:** Gunakan istilah *Barang Hilang*, *Barang Temuan*, *Ajukan Klaim*, *Menunggu Verifikasi*, *Terverifikasi*, dan *Ditolak* secara seragam di seluruh sistem.
- **Label aksi:** Gunakan kata kerja yang jelas (*Laporkan Barang*, *Ajukan Klaim Barang*, *Verifikasi Laporan*, *Setujui Klaim*).
- **Angka & tanggal:** Gunakan format tanggal Indonesia (`28 Des 2026` atau `28 Desember 2026`) dan angka tabular (`tabular-nums`) pada seluruh statistik dan tabel.

## Components

Component implementations live as individual HTML sticker sheet files in
`components/`. Each file contains the canonical, styled HTML components with
`<!-- COMPONENT: name -->` comment markers. Read each file before use.

- **Badge** → `@components/badge.html` — `badge-numeric`, `badge-dot`
- **Button** → `@components/button.html` — `button-primary`, `button-icon`, `button-with-icon`
- **Card** → `@components/card.html` — `card-elevated`, `card-action`, `card-interactive`, `card-interactive-2`
- **Input Field** → `@components/input-field.html` — `input-field-text`, `input-field-icon`
- **Table** → `@components/table.html` — `table-standard`, `table-interactive`, `table-selectable`
