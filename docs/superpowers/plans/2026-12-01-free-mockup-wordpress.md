# Rencana Teknis WordPress — Din Mockup

**Status** — Disetujui oleh pemilik proyek sebagai acuan pengembangan lokal pada 2 Desember 2026. Implementasi belum dimulai dan menunggu instruksi terpisah.  
**Dasar** — [PRD v0.15](../../../PRD.md), disetujui sebagai dasar perencanaan.  
**Tujuan** — Menyediakan katalog berbahasa Inggris untuk mencari, menyaring, melihat lisensi, dan mengunduh mockup PSD secara gratis tanpa akun.  
**Arsitektur yang diusulkan** — WordPress baru pada Crocweb Cloud Plus, tema PHP khusus untuk tampilan Figma, dan plugin proyek untuk data katalog serta aturan publikasi, unduhan, dan kontak.
**Lingkungan pengembangan** — Pengembangan dan pengujian awal memakai instalasi WordPress lokal yang berjalan di Docker. Perilaku yang bergantung pada hosting diverifikasi pada staging Crocweb Cloud Plus sebelum rilis.

Editor online, pembayaran, dan akun pengunjung berada di luar MVP. Instalasi, perubahan hosting, dan publikasi dikerjakan setelah ada instruksi terpisah.

## 1. Keputusan teknis

| Bagian | Rancangan |
|---|---|
| Tema `din-mockup` | Tema WordPress dengan templat PHP dan CSS responsif. Header, footer, kartu, dan kontrol katalog digunakan ulang. Konten About, Help, FAQ, License, dan Contact dikelola sebagai halaman WordPress. FAQ dapat memakai elemen HTML `details` dan `summary`. |
| Plugin `din-mockup-core` | Mendaftarkan tipe konten, bidang, taksonomi, dan aturan publikasi. Menyediakan pencarian katalog, rute unduhan, dan pemrosesan Contact. Data katalog tetap terdaftar saat tema diganti. |
| Model data | Custom post type `dm_mockup` untuk judul, slug, deskripsi, tanggal, dan status. Taksonomi koleksi dan tag, ditambah taksonomi untuk filter yang memang terlihat di desain dan memerlukan nilai berulang. Metadata bertipe untuk format, spesifikasi, lisensi, rujukan pratinjau, dan paket. Gunakan tabel bawaan WordPress. |
| Akses pengelola | Pemilik proyek memakai akun WordPress dengan izin untuk mengelola mockup dan media. Perubahan konten, status, atau paket memerlukan izin pada aset dan verifikasi permintaan. File pratinjau menggunakan Media Library. |
| Alur publik | Halaman dirender di server. Formulir pencarian dan filter menggunakan GET sehingga URL dapat dibagikan dan dibuka ulang. JavaScript dapat menambah interaksi dropdown sesuai Figma. |
| Rilis | Target 10 mockup yang disiapkan pemilik proyek, masing-masing diperkirakan 50 MB. Jika tiap mockup memiliki satu paket, perkiraan awalnya sekitar 500 MB untuk paket saja. Ruang untuk pratinjau, cadangan, dan salinan sementara dihitung terpisah saat pengujian hosting. |

- **Lokasi tema yang diusulkan** — `wp-content/themes/din-mockup/` dengan `front-page.php`, `archive-dm_mockup.php`, `taxonomy-dm_collection.php`, `single-dm_mockup.php`, dan `page.php`. Arsip dan koleksi memakai komponen kartu serta kontrol katalog yang sama.
- **Lokasi plugin yang diusulkan** — `wp-content/plugins/din-mockup-core/` dengan berkas induk dan modul untuk katalog, unduhan, serta Contact. Gunakan `dm_collection` untuk taksonomi koleksi. Simpan konfigurasi rahasia di sisi server.

Rancangan plugin mengikuti panduan WordPress untuk menjaga portabilitas tipe konten. Templat tema mengikuti hierarki WordPress untuk beranda, arsip, taksonomi, dan detail.
[Custom Post Types](https://developer.wordpress.org/plugins/post-types/registering-custom-post-types/) · [Template Hierarchy](https://developer.wordpress.org/themes/templates/template-hierarchy/)

## 2. Rute, data, dan perilaku

| Rute yang diusulkan | Perilaku |
|---|---|
| `/` | Beranda dengan pencarian, tautan koleksi, dan mockup terbaru. Tautan Browse all mockups membuka katalog Latest Uploads. Salinan beranda mengarahkan pengunjung ke unduhan PSD. |
| `/mockups/` | Tujuan menu Latest Uploads. Katalog langsung menampilkan semua mockup yang diterbitkan, dari yang terbaru secara bawaan. |
| `/collections/<slug>/` | Halaman koleksi. Cakupan koleksi dipertahankan saat menerapkan filter atau menghapus semuanya. |
| `/mockups/?q=<kata-kunci>` | Pencarian katalog. Parameter GET menyimpan kata kunci, filter, urutan, dan halaman. Kata kunci kosong menuju katalog. |
| `/mockups/<slug>/` | Detail, galeri, spesifikasi, lisensi, unduhan, dan rekomendasi dari aset aktif. Aset yang sudah ditarik menampilkan pesan berbahasa Inggris dan tautan kembali ke katalog. |
| `/download/<id>/` | Unduhan publik berdasarkan ID mockup. Rute memeriksa status dan file aktif pada setiap permintaan. |
| `/about/`, `/help/`, `/faq/`, `/license/`, `/contact/` | Halaman informasi dan formulir Contact. |

- **Sidebar koleksi dan hasil pencarian** — Ikuti komponen sidebar Main Design pada frame Studio dan dua tampilan Business cards (`185:3626`, `185:3704`, `185:4385`). Sidebar menampilkan bagian Collections tanpa item All collections. Pada acuan desktop, jarak antara Favorites dan garis pemisah adalah 13 px setelah ruang kosong 32 px ditutup. [Komponen Figma Main Design](https://www.figma.com/design/iF9X0uf5VATqITNWlfwihX/Mockup-3D?node-id=275-1625&m=dev)
- **Pencarian dan filter** — Sebelum pekerjaan tema dimulai, petakan label, opsi, nilai default, dan urutan dari frame koleksi dan pencarian Main Design (`185:3626`, `185:3704`, `185:4385`). Gunakan daftar opsi yang divalidasi dan data katalog terbit. Untuk katalog awal, ambil kandidat terbit dalam cakupan koleksi melalui WordPress, lalu cocokkan kata kunci pada judul, tag, kategori, dan format dengan mengabaikan kapitalisasi. Terapkan filter, urutkan hasil secara stabil, lalu hitung dan paginasi. Gunakan ID sebagai pemecah seri. Saat filter atau urutan berubah, kembali ke halaman pertama. Uji perilaku Clear all dan tombol Kembali.
- **Pilihan filter** — Pengunjung dapat memilih beberapa opsi sekaligus dalam satu kelompok filter. Hasil memenuhi kelompok tersebut jika cocok dengan minimal satu opsi yang dipilih (OR). Hasil akhir harus memenuhi setiap kelompok yang memiliki minimal satu opsi terpilih (AND). Kelompok tanpa opsi terpilih tidak membatasi hasil. Simpan semua opsi yang dipilih di URL dan pulihkan pilihan tersebut saat halaman dimuat ulang atau saat pengguna kembali.
- **Terapkan filter** — Perubahan pilihan di kontrol filter menunggu tombol Apply. Saat Apply ditekan, kirim semua pilihan dalam satu permintaan GET, perbarui URL, dan tampilkan halaman pertama hasil. Uji bahwa mengubah beberapa pilihan tidak meminta hasil baru sebelum Apply dan bahwa satu klik Apply menerapkan semuanya.
- **Clear all** — Kosongkan pilihan filter dan langsung perbarui hasil dengan satu permintaan GET. Hapus parameter filter dari URL dan tampilkan halaman pertama. Pertahankan kata kunci, cakupan koleksi, dan pengurutan. Uji bahwa hasil dan URL diperbarui segera setelah Clear all ditekan.
- **Hapus satu filter aktif** — Saat pengunjung menekan × pada opsi yang sudah diterapkan, langsung perbarui hasil dengan satu permintaan GET. Hapus hanya opsi tersebut dari URL dan tampilkan halaman pertama. Pertahankan opsi aktif lainnya, kata kunci, cakupan koleksi, dan pengurutan. Uji bahwa hasil dan URL diperbarui tanpa menekan Apply.
- **Pengurutan** — Untuk pencarian dengan kata kunci, urutan bawaan menampilkan mockup paling relevan terlebih dahulu. Kecocokan pada judul diberi prioritas atas kecocokan yang hanya ditemukan pada tag, kategori, atau format. Jika relevansi setara, urutkan berdasarkan judul A–Z. Jika judul juga sama, gunakan ID sebagai pemecah seri terakhir agar urutannya stabil. Saat pengunjung memilih urutan baru, langsung perbarui URL dan tampilkan halaman pertama hasil dalam urutan baru melalui satu permintaan GET. Pertahankan kata kunci, cakupan koleksi, dan filter yang sudah diterapkan. Uji bahwa kecocokan pada judul mengungguli kecocokan pada tag saja, hasil dengan relevansi setara tampil A–Z, dan perubahan urutan tidak ikut menerapkan perubahan filter yang tertunda.
- **Urutan bawaan katalog tanpa kata kunci** — Tampilkan mockup berdasarkan tanggal publikasi, dari yang terbaru. Gunakan ID sebagai pemecah seri jika tanggal publikasi sama. Uji urutan tersebut saat katalog dibuka tanpa kata kunci dan tanpa opsi pengurutan yang dipilih.
- **Publikasi** — Simpan pratinjau, paket, lisensi, dan status verifikasi dalam data aset. Blokir publikasi sampai bidang wajib lengkap dan pemilik mengonfirmasi pemeriksaan isi paket dan hak distribusi. Alur admin memakai status draf, terbit, dan penarikan. Untuk aset yang pernah terbit, simpan penanda penarikan agar URL lamanya menampilkan status penarikan tanpa membuka konten draf. Keluarkan aset draf dan ditarik dari katalog, hasil pencarian, rekomendasi, dan sitemap.
- **SEO** — Gunakan URL bersih dan stabil untuk koleksi dan detail publik. Usulan awal memakai `noindex` untuk hasil pencarian dan kombinasi filter, dengan sitemap berisi halaman publik yang layak diindeks. Tetapkan URL absolut setelah domain dipilih.

## 3. Penyimpanan dan unduhan PSD

[spekulasi][belum terverifikasi] Opsi sementara untuk rilis adalah satu file `.zip` per mockup berisi PSD dan file pendamping. Format unduhan final masih menunggu keputusan pemilik proyek.

1. **Simpan paket di Crocweb Cloud Plus** dalam direktori di luar akar situs, dengan akses baca bagi proses PHP. Simpan ID atau nama internal yang dibuat aplikasi di metadata privat. Pertahankan nama asli secara terpisah untuk nama file unduhan.
2. **Unggah dengan izin pengelola**. Verifikasi ukuran, jenis paket sesuai keputusan format, dan lokasi penyimpanan. Uji jalur unggah pada akun hosting dengan paket sekitar 50 MB. Periksa batas WordPress, PHP (`upload_max_filesize` dan `post_max_size`), batas server, ruang disk, serta waktu respons. Jika unggah lewat WordPress belum memadai, verifikasi opsi transfer file privat yang tersedia pada akun Crocweb sebelum menetapkan alur operasional.
3. **Kirim file setelah pengecekan status**. Rute mengikat ID ke mockup terbit dan paket aktif, memeriksa bahwa path berada di direktori penyimpanan, lalu mengirim file secara bertahap sebagai lampiran tanpa memuat seluruh paket ke memori. Jika aset atau file tidak tersedia, tampilkan pesan dan tautan Help. Uji transfer lewat browser pada staging untuk mendeteksi timeout atau file terpotong.
4. **Ganti atau tarik paket**. Perbarui referensi aktif hanya setelah paket pengganti lengkap dan terbaca. Saat aset ditarik, tolak permintaan unduhan baru melalui URL yang lama. Terapkan `no-store` pada respons unduhan dan kecualikan rutenya dari cache hosting. Bersihkan cache halaman publik terkait, lalu uji URL lama dari sesi tanpa login setelah cache sempat terisi. Salinan yang sudah diterima pengunjung berada di luar kendali situs.

Konfigurasi aktual Cloud Plus dan keberhasilan transfer belum diperiksa. Panduan WordPress menjelaskan batas unggah per file dan batas ukuran total permintaan PHP.
[WordPress PHP Optimization](https://developer.wordpress.org/advanced-administration/performance/php/)

## 4. Kontak dan pengukuran

- **Contact** — Email pengunjung dan pesan wajib, tautan aset opsional. Validasi di server, pertahankan input jika gagal, dan batasi spam dengan honeypot dan pembatasan pengiriman. Gunakan alamat pengirim milik situs dan alamat pengunjung sebagai `Reply-To`. Kirim ke pemilik proyek melalui transport email yang diuji di staging. Pesan sukses berarti sistem menerima pengiriman. Bukti rilis adalah pesan masuk ke kotak surat pemilik. [Dokumentasi `wp_mail()`](https://developer.wordpress.org/reference/functions/wp_mail/)
- **Retensi** — Usulan awal tanpa salinan pesan di database WordPress. Tetapkan masa simpan kotak surat dan log yang berkaitan sebelum rilis. Catat kegagalan teknis tanpa isi pesan atau kata kunci mentah.
- **Pengukuran** — Metrik produk dan volume unduhan masih terbuka. Rencana hanya mencakup diagnostik minimum untuk kegagalan unduhan dan pengiriman Contact. Tambahkan pengukuran produk setelah peristiwa yang dibutuhkan dan kebijakan pelacakan disetujui.

## 5. Urutan pekerjaan dan bukti penerimaan

| Tahap | Pekerjaan setelah diizinkan | Bukti yang diperiksa |
|---|---|---|
| 1. Fondasi | Siapkan instalasi WordPress baru di Docker, petakan frame Figma, dan siapkan satu entri mockup dengan paket uji sementara untuk pengujian awal. | Situs dan wp-admin dapat diakses dari browser di komputer pengembangan, versi WordPress dan PHP dalam container tercatat, dan opsi katalog dipetakan ke frame desain. |
| 2. Katalog dan penerbitan | Buat plugin katalog, bidang admin, dan templat beranda, arsip, koleksi, pencarian, serta detail. | FR-01–05 dan FR-09–10. Pengelola dapat menerbitkan satu mockup lengkap. Data tidak lengkap tetap draf. Pencarian diuji pada judul, tag, kategori, dan format. Jika A dan B dipilih dalam satu kelompok, hasil yang cocok dengan salah satu atau keduanya lolos kelompok itu dan tampil satu kali. Jika C dipilih di kelompok lain, hanya hasil yang cocok dengan (A atau B) dan C yang tampil. Mengosongkan kelompok C menghapus batasan tersebut. Hitungan, urutan, keadaan kosong, dan tombol Kembali berfungsi. |
| 3. Unduhan | Gunakan paket uji sementara di Docker untuk menguji alur unggah hingga unduh, termasuk penggantian dan penarikan paket. | FR-06 dan FR-09–10. Paket uji sekitar 50 MB dapat diunggah, diunduh tanpa login, dan dibuka. File hilang ditangani. Percobaan membuka file privat secara langsung gagal. URL lama menolak unduhan baru setelah aset ditarik, termasuk ketika cache sudah terisi. |
| 4. Halaman informasi dan SEO | Lengkapi About, Help, FAQ, License, dan Contact. Verifikasi rendering responsif, akses keyboard, dan kebijakan indeks. | FR-07–08 dan FR-11. Pesan uji diterima pemilik. Input invalid dan gagal kirim ditangani. Desktop, tablet, dan ponsel diuji. Sitemap dan metadata halaman publik diperiksa. |
| 5. Persiapan rilis | Siapkan 10 aset rilis, domain, HTTPS, kebijakan retensi, serta cadangan database dan file privat. Ulangi uji yang bergantung pada hosting di staging Crocweb, lalu verifikasi produksi setelah publikasi diizinkan. | Versi WordPress/PHP, penyimpanan privat, batas unggah, transfer paket, cache, dan email terverifikasi di staging. Setiap paket, metadata, pratinjau, dan lisensi lolos pemeriksaan. Katalog publik hanya memuat aset rilis yang lolos pemeriksaan. Cadangan dapat dipulihkan. Setelah publikasi, periksa halaman, unduhan, dan Contact melalui URL publik. |

## 6. Keputusan dan verifikasi yang masih terbuka

- **Dapat dirinci saat persiapan pengembangan** — Nama dan perilaku opsi filter sesuai Figma, format unduhan final (ZIP berisi PSD dan file pendamping masih menjadi opsi sementara), dan versi WordPress serta PHP yang didukung Cloud Plus.
- **Perlu verifikasi di hosting** — Direktori privat, batas unggah, waktu transfer, aturan cache, kuota, cadangan, dan transport email. Kebutuhan kuota transfer belum bisa dihitung sampai tersedia perkiraan volume unduhan.
- **Perlu diputuskan sebelum rilis** — Domain publik, daftar 10 aset yang siap beserta lisensinya, dan masa retensi data kontak. Metrik produk dapat ditentukan ketika tujuan pengukuran sudah disepakati.
