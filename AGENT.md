# AGENT.md — Din Mockup

Panduan ringkas ini ditujukan untuk agent atau developer yang melanjutkan pengembangan proyek **Din Mockup** di `D:\Wordpress\free-mockup`.

## 1. Ringkasan Proyek

**Din Mockup** adalah situs katalog mockup PSD gratis berbasis **WordPress** (dengan **Elementor Free** dan plugin kustom `din-mockup-core`).
- **Tujuan MVP:** Pengunjung dapat mencari atau menelusuri koleksi, menyaring hasil, melihat detail dan lisensi, lalu mengunduh paket PSD gratis tanpa membuat akun.
- **Bahasa antarmuka publik:** Bahasa Inggris.
- **Bahasa dokumen spesifikasi:** Bahasa Indonesia (`PRD.md`, `DESIGN.md`, rencana teknis).
- **Target hosting produksi:** Crocweb (paket Cloud Plus), domain publik belum ditentukan.

## 2. Status Proyek Saat Ini

Berdasarkan `PRD.md`, `DESIGN.md`, dan kode di repositori:
- **Dokumen acuan sudah tersedia:**
  - `PRD.md` (v0.15) — kebutuhan fungsional (`FR-01` s/d `FR-11`), model konten, dan kriteria penerimaan.
  - `DESIGN.md` (v0.1) — keputusan desain UI/UX, token visual (font `Plus Jakarta Sans`, warna Figma), perilaku responsif (desktop/tablet/mobile), dan acuan frame Figma.
  - `docs/superpowers/plans/2026-12-01-free-mockup-wordpress.md` — rencana teknis arsitektur WordPress, rute, filter, penyimpanan & unduhan PSD, serta tahapan kerja.
- **Yang sudah berjalan di lokal:**
  - Lingkungan Docker (`compose.yaml`) untuk WordPress (`wordpress:7.2.0-php8.3-apache`) + MariaDB (`10.11.20`) pada `http://127.0.0.1:8084`.
  - Template pratinjau Elementor Free di `elementor-exports/` (termasuk aset gambar, ikon SVG, dan font `Plus Jakarta Sans`).
  - Plugin kustom `wp-content/plugins/din-mockup-core/` yang mendaftarkan CPT `dm_mockup`, taksonomi `dm_collection`, `dm_mockup_category`, `dm_orientation`, serta rendering dinamis koleksi melalui shortcode `[dm_collection part="..."]` dan template bersama `elementor-exports/collection-shared.json`.
  - Skrip setup koleksi lokal (`scripts/setup-local-collections.php`, `scripts/collection-templates.cjs`) dan smoke test (`tests/collections-smoke.cjs`).
- **Status verifikasi terakhir (2026-12-10):** Docker Desktop dan kedua container sehat. `node tests/collections-smoke.cjs` lolos: lima slug memakai satu template, pencarian/filter, redirect halaman lama, dan 404 diverifikasi. PHP lint untuk plugin dan skrip seeder juga lolos di container. Ini bukti lokal saja, bukan bukti hosting.
- **Batas implementasi koleksi saat ini:** item contoh lokal disediakan oleh seeder; route koleksi memakai template Elementor tersimpan `Collection — Shared` (template ID lokal 312 pada saat verifikasi) dan shortcode. JSON di `elementor-exports/collection-shared.json` adalah ekspor pendamping; perubahan template aktif di lokal dilakukan melalui editor Elementor template bersama. Lima JSON koleksi lama adalah snapshot statis untuk impor/preview.
- **Permalink lokal:** struktur `/%postname%/` diperlukan untuk route taxonomy `/collections/<slug>/`. Lima URL halaman lama `/?pagename=<slug>` diarahkan ke route koleksi yang sesuai.
- **Jangan menyamakan bukti lokal dengan kesiapan produksi:** CRUD koleksi/editor, halaman detail dinamis, unduhan nyata, pencarian global, kontak, lisensi final, dan hosting belum terverifikasi/selesai.
- **Yang masih perlu dilanjutkan / belum selesai:**
  - Implementasi penuh fitur katalog utama, pencarian global, halaman Detail mockup dinamis, alur unduhan PSD (`/download/<id>/`), halaman informasi (`About`, `Help`, `FAQ`, `License`), dan formulir `Contact` sesuai `PRD.md` & `DESIGN.md`.
  - Keputusan & materi yang masih terbuka: ketentuan final **Din Mockup Free License**, URL **Full Version**, berkas panduan PDF, dan 10 aset mockup rilis pertama.

## 3. Struktur Direktori & File Penting

```text
D:\Wordpress\free-mockup\
├── AGENT.md                          # Konteks proyek untuk agent (file ini)
├── PRD.md                            # Product Requirements Document (v0.15)
├── DESIGN.md                         # Keputusan desain UI/UX & acuan Figma (v0.1)
├── compose.yaml                      # Konfigurasi Docker (WordPress + MariaDB)
├── .env                              # Variabel password DB lokal (jangan di-commit)
├── docs/
│   └── superpowers/plans/
│       └── 2026-12-01-free-mockup-wordpress.md  # Rencana teknis implementasi WordPress
├── wp-content/
│   └── plugins/
│       └── din-mockup-core/
│           ├── din-mockup-core.php   # Registrasi CPT, taksonomi, redirect & hook
│           └── collection-view.php   # Logika tampilan/shortcode koleksi dinamis
├── elementor-exports/                # Ekspor JSON template Elementor Free & README.md
│   ├── README.md                     # Daftar halaman pratinjau & cara impor template
│   ├── collection-shared.json        # Template Elementor bersama untuk halaman koleksi
│   └── assets/                       # Gambar, ikon SVG, dan font Plus Jakarta Sans
├── scripts/
│   ├── collection-templates.cjs      # Generator template koleksi bersama (Node.js)
│   └── setup-local-collections.php   # Seeder taksonomi koleksi & fixture mockup lokal
└── tests/
    └── collections-smoke.cjs         # Smoke test HTTP untuk koleksi, filter, redirect, 404
```

## 4. Lingkungan Lokal & Cara Menjalankan

- **URL lokal:** `http://127.0.0.1:8084`
- **Service Docker (`compose.yaml`):**
  - `wordpress`: `wordpress:7.2.0-php8.3-apache` (port `127.0.0.1:8084:80`, DB `din_mockup`, user `din_mockup`)
  - `db`: `mariadb:10.11.20`
  - Membutuhkan variabel `.env`: `DIN_MOCKUP_DB_PASSWORD` dan `DIN_MOCKUP_DB_ROOT_PASSWORD`.
- **Menjalankan container:**
  ```powershell
  docker compose up -d
  ```
  Jangan gunakan `docker compose down -v`; perintah itu menghapus volume database/uploads lokal.
- **Menjalankan smoke test koleksi:**
  ```powershell
  node tests/collections-smoke.cjs
  ```
  (Dapat menggunakan env `DIN_MOCKUP_URL`, default `http://127.0.0.1:8084`.)

## 5. Konvensi Teknis & Desain

- **Custom Post Type & Taksonomi (`din-mockup-core.php`):**
  - CPT: `dm_mockup` (rewrite slug `mockup-assets`, `show_in_rest => true`).
  - Taksonomi publik: `dm_collection` (rewrite slug `collections`, meta `_dm_cover_url`, `_dm_collection_order`).
  - Taksonomi filter internal: `dm_mockup_category` dan `dm_orientation`.
- **Identitas Visual (`DESIGN.md`):**
  - Font: `Plus Jakarta Sans` (Bold & Regular).
  - Warna utama: Ink `#181C23`, Muted `#545D6C`, Primary Action `#2563EB`, Active Text `#1D4ED8`, Active Surface `#EFF6FF`, Border `#D9DEE6` / `#8994A4`, Canvas `#FFFFFF`.
  - Gaya komponen: tombol/chip/filter berbentuk pil, kartu radius `20px`, pratinjau Detail radius `12px`, tema terang.
- **Aturan Filter & Pencarian:**
  - Parameter `GET` di URL agar dapat dibagikan dan dipulihkan saat reload / tombol Back.
  - Dalam satu kelompok filter berlaku logika **OR**; antarkelompok berlaku logika **AND**.
  - Aset berstatus draf atau ditarik (*withdrawn*) tidak boleh muncul di katalog, pencarian, rekomendasi, maupun sitemap.

## 6. Panduan untuk Agent Berikutnya

1. **Baca dokumen acuan terlebih dahulu:** Periksa `PRD.md`, `DESIGN.md`, dan `docs/superpowers/plans/2026-12-01-free-mockup-wordpress.md` sebelum mengubah arsitektur atau UI.
2. **Jangan ubah cakupan MVP tanpa konfirmasi:** Editor online, pembayaran, dan akun pengunjung berada di luar cakupan MVP.
3. **Pastikan kompatibel dengan WordPress & Elementor Free:** Jangan bergantung pada fitur Elementor Pro.
4. **Verifikasi setiap perubahan:** Pastikan container Docker berjalan, cek tampilan di `http://127.0.0.1:8084`, dan jalankan `node tests/collections-smoke.cjs` setelah perubahan pada fitur koleksi/rute.
5. **Lindungi kredensial:** Jangan membaca, mencetak, atau menuliskan nilai rahasia dari `.env` ke dokumentasi atau output.
6. **Kelanjutan kerja:** Mulai dengan memeriksa `docker compose ps`, file plugin dan status WordPress lokal. Jangan menebak perubahan DB bila container belum aktif. Setelah aktif, buka `/collections/`, lalu jalankan smoke test. Jangan menghapus/mereset volume Docker.
