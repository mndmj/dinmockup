# PRD — Din Mockup

**Status** — Selesai sementara sebagai acuan pengembangan lokal (v0.15) · 2 Desember 2026  
**Nama produk** — Din Mockup  
**Proyek** — `D:\Wordpress\free-mockup`  
**Hosting** — Crocweb, paket Cloud Plus, untuk instalasi WordPress baru dan penyimpanan paket PSD  
**Domain publik** — Belum ditentukan  
**Acuan desain rilis** — [Figma Mockup 3D / Main Design](https://www.figma.com/design/iF9X0uf5VATqITNWlfwihX/Mockup-3D?node-id=245-5936&m=dev)

PRD ini mencatat keputusan MVP yang sudah dikonfirmasi dan menjadi acuan pengembangan lokal. Implementasi menunggu persetujuan terpisah. Bagian 2 mencatat bukti desain dan Bagian 11 mencatat keputusan yang masih terbuka.

## 1. Masalah, pengguna, dan tujuan

- **Masalah yang ingin diselesaikan** — Pengguna perlu menemukan mockup yang cocok, memahami isi dan izin penggunaan aset, serta mendapatkan file yang dapat dipakai.
- **Pengguna utama** — Desainer, kreator, dan pemilik usaha yang mencari mockup untuk mempresentasikan karya. Hipotesis pengguna ini berasal dari alur desain dan belum divalidasi melalui riset pengguna.
- **Pemilik dan pengelola katalog** — Pemilik proyek memiliki katalog dan memegang hak distribusinya. Ia mengelola katalog sendiri dan membutuhkan akses edit di WordPress untuk menyiapkan gambar, file, deskripsi, kategori, dan informasi lisensi.
- **Penerima pesan kontak** — Pemilik proyek menerima pesan dari formulir Contact.
- **Tujuan MVP** — Pengunjung dapat mencari atau menelusuri koleksi, menyaring hasil, memeriksa detail dan lisensi, lalu mengunduh aset PSD yang tersedia secara gratis tanpa membuat akun.
- **Ukuran hasil** — Jumlah pencarian, pencarian tanpa hasil, kunjungan detail, unduhan yang dimulai, dan kegagalan yang terdeteksi. Rasio kunjungan detail yang memulai unduhan membantu menilai alur. Keberhasilan penyimpanan di perangkat pengguna tidak dapat disimpulkan dari klik atau respons server saja. Pemilik produk menetapkan target setelah data dasar tersedia.

## 2. Cakupan desain yang terverifikasi

| Frame Figma | Peran dalam produk |
|---|---|
| 01B / Beranda — Hero Tipografi · `177:2066` | Pencarian utama, tautan koleksi, dan mockup terbaru |
| 02C / Daftar kategori — Studio Showcase · Dropdown filters · `185:3626` | Contoh halaman koleksi dan dropdown filter |
| 03C / Hasil pencarian — Business cards Showcase · `185:3704` | Hasil pencarian dan filter aktif |
| 03C / Hasil pencarian — Business cards Showcase · Dropdown filters · `185:4385` | Varian tampilan filter dalam alur hasil yang sama |
| 04 / Detail mockup — US standard business card · `177:1792` | Gambar, informasi PSD, lisensi, unduhan, dan rekomendasi |
| 05 / About · `177:1893` | Penjelasan produk |
| 06 / Help · `177:1909` | Panduan penggunaan, termasuk Photoshop Smart Object |
| 07 / FAQ · `177:1925` | Pertanyaan umum |
| 08 / License · `177:1941` | Cara menemukan dan membaca lisensi tiap aset |
| 09 / Contact · `177:1962` | Formulir dan petunjuk bantuan |

Metadata Figma memperlihatkan koleksi Studio, contoh pencarian Business cards, label PSD, dan teks promosi editor online. Jumlah hasil, nama aset, dimensi, dan isi paket pada desain adalah contoh. Aset rilis, isi file, dan hak distribusi perlu diverifikasi sebelum publikasi. Desain tingkat atas yang diperiksa menggunakan lebar 1440 px. Perilaku seluler perlu ditentukan saat implementasi.

## 3. Pendekatan dan ruang lingkup

| Pendekatan | Konsekuensi |
|---|---|
| Prototipe katalog statis | Cepat untuk meninjau navigasi dan visual. Pembaruan konten bergantung pada perubahan sumber, dan alur publikasi serta unduhan belum teruji secara operasional. |
| **MVP yang disepakati — Katalog WordPress** | Katalog fungsional pada instalasi WordPress baru, dengan aset nyata, unduhan PSD gratis, pengelolaan konten, dan jalur bantuan. |

MVP mencakup beranda, katalog dan koleksi, pencarian, detail dan unduhan, About, Help, FAQ, License, Contact, serta proses pengelolaan aset. Editor online berada di luar cakupan produk. Teks beranda untuk rilis harus mencerminkan alur unduhan PSD dan menghilangkan promosi editor online. Usulan tahap lanjutan mencakup akun pengunjung, favorit, dan unggahan publik. Verifikasi izin penggunaan merek, teks, foto, dan aset dari referensi yang akan dipublikasikan.

## 4. Alur pengguna

1. **Pencarian** — Beranda → masukkan kata kunci → hasil pencarian → saring atau urutkan → detail → periksa lisensi → unduh.
2. **Penelusuran** — Beranda atau navigasi → semua koleksi → koleksi → pilih kartu → detail → lihat rekomendasi atau unduh.
3. **Bantuan** — Help, FAQ, atau License → Contact jika pertanyaan belum terjawab → kirim pesan → terima status pengiriman.
4. **Penerbitan** — Pengelola memasukkan metadata, pratinjau, file, kategori, dan lisensi → memeriksa kelengkapan → menerbitkan → memperbarui atau menarik aset jika diperlukan.

## 5. Persyaratan fungsional dan kriteria penerimaan

| ID | Kebutuhan MVP | Kriteria penerimaan |
|---|---|---|
| FR-01 | Beranda dan navigasi | Pencarian dapat dikirim dengan tombol atau Enter. Tautan koleksi, kartu terbaru, dan tautan informasi membuka tujuan yang sesuai. Navigasi dan footer konsisten. |
| FR-02 | Katalog dan koleksi | Struktur daftar koleksi mengikuti Figma Main Design. Pengunjung dapat membuka daftar koleksi dan halaman koleksi yang diterbitkan. Kartu menampilkan judul dan pratinjau serta membuka detail yang tepat. Koleksi kosong menampilkan pesan dan jalan kembali ke katalog. |
| FR-03 | Pencarian | Usulan awal mencocokkan kata kunci pada judul, tag, kategori, dan format. Input dipangkas dan pencocokan tidak membedakan huruf besar kecil. Pengiriman kata kunci kosong membuka katalog. Hasil tanpa kecocokan mempertahankan kata kunci dan menyediakan jalan untuk mengubah pencarian atau membersihkan filter. |
| FR-04 | Filter dan urutan | Kontrol filter dan pilihan pengurutan mengikuti Figma Main Design. Nilai filter dan hitungan menggunakan metadata katalog yang diterbitkan. Halaman koleksi mempertahankan cakupan koleksinya. Pilihan yang aktif terlihat, dapat dihapus satu per satu atau dengan Clear all, dan dapat dipulihkan dari URL setelah muat ulang atau Kembali. |
| FR-05 | Detail mockup | Detail menampilkan judul, pratinjau, deskripsi, format, jumlah file, spesifikasi yang relevan, status ketersediaan, dan tautan lisensi aset. Rekomendasi mengarah ke aset aktif lainnya jika tersedia. |
| FR-06 | Unduhan | Semua aset PSD yang tersedia dapat diunduh gratis tanpa akun. File yang diterima sesuai judul, format, dan informasi paket yang diterbitkan. File hilang atau tidak tersedia menghasilkan pesan yang dapat dipahami dan jalur ke bantuan. |
| FR-07 | Halaman informasi | About menjelaskan produk. Help memuat cara memakai file dan menangani kendala unduhan. FAQ menyajikan tanya jawab yang dapat dinavigasi dengan keyboard. License menjelaskan cara menemukan ketentuan per aset dan mengarahkan pengguna ke kontak untuk pertanyaan. |
| FR-08 | Formulir Contact | Usulan bidang minimum adalah email dan pesan, dengan tautan aset opsional. Validasi berjalan di server. Saat pengiriman gagal, input dipertahankan dan pengguna dapat mencoba lagi. Pesan sukses muncul ketika sistem pengiriman menerima pesan. Rilis diuji sampai penerima operasional menerima satu pesan uji. |
| FR-09 | Pengelolaan katalog | Pengelola dapat menyiapkan, meninjau, menerbitkan, memperbarui, dan menarik aset melalui cara kerja yang dipilih. Aset wajib memenuhi data publikasi. Aset draf atau ditarik tidak muncul di pencarian, koleksi, sitemap, atau rekomendasi. Tautan detail yang ditarik menampilkan status yang jelas. |
| FR-10 | Keadaan dan navigasi ulang | Halaman menangani hasil kosong, item tidak ditemukan, file tidak tersedia, serta kegagalan server. Jika hasil dimuat asinkron, tampilkan status pemuatan. Kata kunci, filter, urutan, dan halaman hasil yang berlaku dapat dipulihkan saat pengunjung kembali dari detail. |
| FR-11 | Penemuan lewat mesin pencari | Halaman koleksi dan detail publik memakai URL stabil dan metadata yang sesuai konten. Sitemap berisi halaman publik yang layak diindeks. URL hasil pencarian atau kombinasi filter memiliki kebijakan indeks yang ditentukan dan diverifikasi. |

## 6. Model konten dan aturan publikasi

| Entitas | Data yang dibutuhkan |
|---|---|
| Mockup | ID, slug stabil, judul, deskripsi, koleksi, tag, format, tanggal publikasi, status, dan rujukan ke pratinjau, paket unduhan, serta lisensi |
| Pratinjau | Gambar, teks alternatif sesuai fungsi gambar, dan urutan tampil |
| Paket unduhan | Lokasi file, nama file, ukuran, isi paket atau jumlah file, dan spesifikasi yang relevan seperti dimensi atau Smart Object |
| Koleksi | Nama, slug, deskripsi, gambar bila tersedia, urutan, dan status |
| Lisensi | Nama dan sumber ketentuan yang berlaku, keterkaitan ke aset, atribusi jika diwajibkan, serta catatan verifikasi internal |
| Pesan kontak | Email, pesan, rujukan aset opsional, dan waktu penerimaan. Penyimpanan tambahan mengikuti kebutuhan operasional dan kebijakan retensi yang disetujui. |

- Publikasikan aset setelah pratinjau, paket yang bisa dibuka, metadata, dan hak distribusi telah diperiksa. Ketentuan ditampilkan sesuai aset, termasuk saat beberapa aset berasal dari sumber berbeda.
- Paket rilis diuji terhadap jumlah file dan format yang disebut pada detail. Bedakan paket lama yang diganti dari aset yang ditarik karena hak distribusi atau file bermasalah.
- Paket PSD disimpan di hosting yang sama dengan instalasi WordPress. Gunakan perkiraan 50 MB per paket untuk perencanaan kapasitas hosting. Saat aset ditarik, jalankan dan uji prosedur penanganan akses unduhan, termasuk URL lama dan cache yang dikendalikan proyek.
- Koleksi awal yang terlihat pada referensi ialah Studio, Packaging, Urban, Simple, dan Scene Creator Kit. Publikasikan koleksi sesuai inventaris dan materi yang siap.

## 7. Persyaratan lintas fitur

- **Responsif dan aksesibel** — Uji desktop, tablet, dan ponsel. Beranda, kartu, filter, navigasi, serta formulir harus tetap bisa dipakai tanpa gulir horizontal. Pastikan urutan fokus logis, fokus terlihat, kontrol dapat dioperasikan dengan keyboard, label dan pesan kesalahan jelas, serta gambar yang mengandung informasi memiliki teks alternatif. Uji perubahan hasil dan fokus dropdown melalui keyboard.
- **Kinerja** — Sajikan pratinjau sesuai ukuran tampilan, muat gambar di bawah layar saat dibutuhkan, dan pisahkan pemuatan halaman dari transfer paket PSD. Tetapkan anggaran ukuran halaman dan kondisi uji setelah dataset dan hosting tersedia.
- **Keamanan dan privasi** — Batasi operasi pengelola berdasarkan peran, validasi input server, lindungi formulir dari penyalahgunaan, simpan kredensial di lingkungan server, dan uji bahwa draf atau aset yang ditarik tidak dapat diakses lewat endpoint aplikasi. Catat kegagalan teknis dengan data minimum. Tetapkan akses, tujuan penggunaan, dan masa simpan data kontak dengan pemilik produk sebelum rilis.
- **Keandalan operasional** — Tentukan cara mendeteksi unduhan gagal. Verifikasi kapasitas penyimpanan, batas unggah, kuota dan biaya transfer, serta pemulihan katalog dan aset dari cadangan pada paket Crocweb Cloud Plus.
- **Bahasa** — Situs Din Mockup menggunakan bahasa Inggris untuk antarmuka dan konten publik. PRD ditulis dalam bahasa Indonesia.

## 8. Pengukuran

| Peristiwa | Yang dicatat |
|---|---|
| Pencarian dikirim | Jumlah pencarian dan jumlah hasil. Kebutuhan merekam kata kunci mentah ditentukan setelah peninjauan privasi. |
| Detail dibuka | ID aset dan sumber navigasi umum, misalnya koleksi atau hasil pencarian. |
| Unduhan dimulai | ID aset saat permintaan unduhan dimulai. |
| Unduhan gagal | ID aset dan jenis kegagalan yang dapat dideteksi oleh sistem. |

Definisikan rasio sebelum menilai hasil. Contoh awal adalah sesi yang memulai unduhan dibagi sesi yang mengunjungi detail. Metode pelacakan sesi, kebutuhan persetujuan, baseline, dan target disepakati sebelum pengukuran produksi.

## 9. Uji penerimaan rilis

| Skenario | Bukti yang harus tersedia |
|---|---|
| Pencarian dan filter | Kata kunci contoh yang benar-benar ada pada data rilis menampilkan hasil. Filter mengubah kartu dan hitungan. URL, tombol Kembali, hapus filter, dan hasil kosong bekerja. |
| Penelusuran dan detail | Dari beranda atau koleksi, pengunjung dapat membuka detail. Metadata cocok dengan aset, dan fitur rekomendasi hanya menampilkan aset aktif. |
| Unduhan | Pengunjung dapat mengunduh aset uji tanpa akun atau pembayaran, dan paket PSD dapat dibuka. Tautan atau file yang bermasalah ditangani. Aset yang ditarik hilang dari daftar dan prosedur penanganan akses unduhan lama berhasil. |
| Pengelolaan | Pengelola dapat menyimpan draf, menerbitkan, memperbarui, dan menarik satu aset. Akses publik terhadap konten draf diuji. |
| Bantuan | Tautan Help, FAQ, dan License berfungsi. Formulir diuji dengan data valid, tidak valid, dan kegagalan pengiriman. Pesan uji diterima pihak yang ditunjuk. |
| Aksesibilitas dan layar kecil | Alur penting diuji dengan keyboard dan pada ponsel. Fokus, filter, formulir, dan pesan kesalahan dapat digunakan. |

## 10. Urutan pekerjaan setelah PRD disetujui

1. **Siapkan sumber konten** — Siapkan 10 mockup untuk rilis pertama dan verifikasi lisensi tiap aset. Konfirmasi jalur unduhan.
2. **Bangun alur utama** — Terbitkan satu aset yang sudah diverifikasi dan uji dari beranda hingga unduhan sebelum memperluas katalog.
3. **Lengkapi operasional** — Hubungkan koleksi, filter, halaman informasi, kontak, pengelolaan aset, dan pengukuran yang disepakati.
4. **Verifikasi rilis** — Jalankan uji penerimaan dengan katalog rilis dan lingkungan hosting yang dipilih.

## 11. Keputusan terbuka dan dependensi

| Prioritas | Keputusan | Dampak |
|---|---|---|
| P0 | Pemilik proyek akan menyiapkan 10 mockup untuk rilis pertama. Daftar aset rilis perlu ditetapkan setelah paket PSD, pratinjau, metadata, dan lisensi siap diperiksa. | Menentukan kesiapan katalog awal. |
| P1 | Domain publik belum ditentukan. | Diperlukan untuk menetapkan URL publik dan memverifikasi HTTPS sebelum rilis. |
| P1 | Volume unduhan belum diketahui. | Kebutuhan kuota transfer hosting masih perlu dihitung setelah tersedia perkiraan atau data unduhan. Ukuran paket diperkirakan 50 MB. |
| P1 | Masa retensi data kontak dan metrik yang akan dipakai belum ditentukan. | Menentukan kebijakan penyimpanan data kontak dan pengukuran produk. |

Pilihan teknis seperti URL akhir, komponen, strategi pencarian, dan bentuk penyimpanan metadata dapat dirinci oleh tim implementasi setelah keputusan produk dan hosting tersedia.
