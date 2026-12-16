# Din Mockup

Situs katalog mockup PSD gratis berbasis WordPress. Pengunjung dapat menelusuri koleksi, menyaring hasil, melihat detail dan lisensi, lalu mengunduh paket PSD tanpa membuat akun.

- **Bahasa antarmuka publik:** Inggris
- **Bahasa dokumen:** Indonesia
- **Stack:** WordPress, Elementor Free, plugin kustom `din-mockup-core`, MariaDB, Docker

## Dokumen Acuan

| Dokumen | Isi |
|---|---|
| [`PRD.md`](PRD.md) | Kebutuhan produk, fitur `FR-01` sampai `FR-11`, dan kriteria penerimaan |
| [`DESIGN.md`](DESIGN.md) | Keputusan UI/UX, token visual, dan perilaku responsif |
| [`AGENT.md`](AGENT.md) | Konteks proyek, status terakhir, dan konvensi teknis |
| [`docs/superpowers/plans/`](docs/superpowers/plans/) | Rencana teknis dan tahapan kerja |

## Prasyarat

- Docker Desktop
- Node.js (untuk smoke test)
- PowerShell atau terminal lain dengan akses ke `docker`

## Menjalankan Secara Lokal

1. **Buat file `.env`** di root project. File ini tidak ikut di git.

   ```env
   DIN_MOCKUP_DB_PASSWORD=isi_password_user_db
   DIN_MOCKUP_DB_ROOT_PASSWORD=isi_password_root_db
   ```

2. **Jalankan container:**

   ```powershell
   docker compose up -d
   ```

3. **Buka** `http://127.0.0.1:8084`.

Layanan yang berjalan:

| Service | Image | Keterangan |
|---|---|---|
| `wordpress` | `wordpress:7.2.0-php8.3-apache` | Port `127.0.0.1:8084` |
| `db` | `mariadb:10.11.20` | Database `din_mockup` |

Plugin `din-mockup-core` di-mount langsung dari folder `wp-content/plugins/din-mockup-core`. Perubahan file di folder ini langsung terlihat di container, cukup refresh browser.

Username : dinmockup
Password : 1

> Jangan jalankan `docker compose down -v`. Perintah ini menghapus volume database dan uploads lokal.

## Pengujian

```powershell
node tests/collections-smoke.cjs
node tests/catalog-smoke.cjs
```

Smoke test membaca `DIN_MOCKUP_URL` dan memakai `http://127.0.0.1:8084` jika variabel tidak diisi.

Skrip tambahan di folder `scripts/`:

- `test-package-validation.php`: validasi paket ZIP.
- `test-catalog-filters.cjs`, `test-admin-wizard.cjs`, `test-contact-form.cjs`: pengujian fitur tertentu.
- `visual-check.cjs`, `check-*-responsive.cjs`: pemeriksaan tampilan desktop dan mobile.

Hasil screenshot pengujian disimpan di `artifacts/`, dan folder ini tidak ikut di git.

## Struktur Folder

```text
free-mockup/
├── compose.yaml                 # Docker: WordPress + MariaDB
├── docker/uploads.ini           # Konfigurasi PHP untuk upload
├── wp-content/plugins/
│   └── din-mockup-core/         # Plugin kustom (CPT, taksonomi, katalog, detail, admin)
├── elementor-exports/           # Template Elementor dan aset (JSON, SVG, font)
├── scripts/                     # Seeder, setup, dan skrip pengujian
├── tests/                       # Smoke test HTTP
├── docs/                        # Rencana teknis
├── PRD.md  DESIGN.md  AGENT.md
└── artifacts/                   # Screenshot & backup lokal (tidak di-commit)
```

## Catatan Permalink

Struktur permalink harus `/%postname%/` agar route koleksi `/collections/<slug>/` berfungsi.

## Status

Fitur katalog, koleksi, dan metadata kartu sudah berjalan di lokal. Pencarian global, halaman detail dinamis, alur unduhan PSD, dan formulir kontak masih dalam pengembangan. Lihat [`AGENT.md`](AGENT.md) untuk status yang lebih rinci.

Hasil lokal belum sama dengan kesiapan produksi. Target hosting produksi adalah Crocweb.
