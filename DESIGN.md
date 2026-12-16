# Din Mockup

**Status** — Rancangan v0.1 untuk ditinjau · 9 Desember 2026

## Tahap proyek saat ini

**SDLC — Implementasi lokal.** PRD v0.15 menjadi acuan pengembangan lokal. WordPress dan Elementor Free sudah dipasang di Docker. Satu templat Detail Elementor Free ("Din Mockup Detail", ID 316) sudah diterapkan ke semua URL `/mockup-assets/…/` dengan lima blok Container yang dapat dipindahkan — Galeri, Judul dan spesifikasi, Lisensi dan unduhan, Deskripsi, Rekomendasi — memakai header, footer, dan CSS bersama templat koleksi. Urutan ponsel (judul → pratinjau → lisensi → Download PSD → deskripsi → rekomendasi), dua kolom desktop/tablet, dan keadaan tanpa paket sudah diverifikasi visual di localhost (tangkapan di `artifacts/visual-detail/`).

Tahap paket unduhan sudah terimplementasi lokal: langkah **Upload** di wizard **Add New Mockup** (Mockups → Add New Mockup) memvalidasi ZIP (minimal satu PSD yang lolos pemeriksaan header dan satu gambar cover), menyimpan paket secara privat, mengisi jumlah PSD, ukuran ZIP, dimensi kanvas, dan Orientation dari paket, menggantikan paket terbit secara atomik, dan mengunduhnya tanpa akun lewat endpoint `dm_download` dengan status "Preparing download…".

Pemilihan preview dari ZIP juga sudah terimplementasi lokal: gambar JPG/PNG/WebP dalam paket diekstrak ke penyimpanan privat (variasi 800/1600 px dibuat otomatis), ditampilkan sebagai thumbnail beserta nama file dan dimensinya di langkah **Previews** wizard, dan pengelola memilih satu **Main Preview** (tampil sebagai **★ Cover**) plus gambar **Gallery** tambahan; urutan galeri mengikuti urutan pemilihan, dan alt text wajib untuk semua pilihan. Hanya gambar terpilih yang diterbitkan, disajikan lewat endpoint `dm_preview` yang memeriksa status terbit — gambar tak terpilih, pratinjau draf, dan URL file privat langsung ditolak, sehingga penarikan mockup ikut memblokir URL pratinjaunya. Penggantian paket memetakan ulang pilihan berdasarkan nama entri yang sama. Publikasi mockup baru di WP Admin mensyaratkan paket valid, nama, koleksi, dan kategori terisi, serta Main Preview terpilih dengan alt text. Konfirmasi hak distribusi tidak lagi berupa kotak centang: wizard mengirimkannya otomatis saat **Publish**; mockup yang sudah terbit tidak berubah statusnya saat disunting rutin.

Desain sudah mencakup beranda, direktori koleksi, katalog dan filter, Detail, halaman informasi, Contact, serta alur pengelolaan aset. Keputusan yang sudah tercatat meliputi satu templat Detail Elementor Free dengan lima blok yang bisa dipindahkan, serta alur unggah, penggantian paket ZIP terbit, penarikan, dan publikasi ulang.

Ketentuan dan teks final 3 poin **Din Mockup Free License** sudah disepakati. URL **Full Version** per aset masih perlu disiapkan bila tersedia, dan aset rilis masih perlu disiapkan menuju target sepuluh aset awal yang fleksibel; berkas panduan PDF boleh menyusul setelah rilis MVP. Penerapan templat Detail pada setiap URL mockup dan urutan blok di ponsel sudah terverifikasi di staging localhost; yang masih tersisa ialah percobaan drag-and-drop blok secara manual di editor Elementor dan verifikasi hosting produksi sebelum domain publik diarahkan.

## Ringkasan produk

Din Mockup membantu desainer, kreator, dan pemilik usaha menemukan mockup, memeriksa isi paket dan lisensi, lalu mengunduh PSD gratis tanpa akun. Antarmuka publik menggunakan bahasa Inggris. Alur utama berjalan dari pencarian atau koleksi ke halaman detail dan unduhan.

Dokumen ini mencatat desain dan perilaku yang sudah dibahas. PRD mengatur cakupan MVP, sedangkan rencana teknis memuat usulan implementasi WordPress. Bila tampilan contoh Figma berbeda dengan keputusan yang tercatat di sini, gunakan keputusan di dokumen ini untuk MVP. [PRD v0.15](PRD.md) · [Rencana teknis WordPress](docs/superpowers/plans/2026-12-01-free-mockup-wordpress.md)

## Acuan Figma

Frame desktop di bagian **Main Design** menggunakan kanvas 1440 px. Nama aset, gambar, spesifikasi, dan angka hasil di frame adalah contoh. Katalog rilis menampilkan data dan aset yang telah diperiksa. Direktori koleksi dan perilaku layar kecil mengikuti keputusan di dokumen ini. [Figma Main Design](https://www.figma.com/design/iF9X0uf5VATqITNWlfwihX/Mockup-3D?node-id=245-5936)

| Halaman atau komponen | Acuan tata letak |
| --- | --- |
| Beranda | [Hero Tipografi · 177:2066](https://www.figma.com/design/iF9X0uf5VATqITNWlfwihX/Mockup-3D?node-id=177-2066) |
| Koleksi | [Studio Showcase · 185:3626](https://www.figma.com/design/iF9X0uf5VATqITNWlfwihX/Mockup-3D?node-id=185-3626) |
| Pencarian | [Hasil pencarian · 185:3704](https://www.figma.com/design/iF9X0uf5VATqITNWlfwihX/Mockup-3D?node-id=185-3704) · [Panel Filters terbuka · 185:4385](https://www.figma.com/design/iF9X0uf5VATqITNWlfwihX/Mockup-3D?node-id=185-4385) |
| Sidebar dan filter | [Sidebar Main Design · 275:1625](https://www.figma.com/design/iF9X0uf5VATqITNWlfwihX/Mockup-3D?node-id=275-1625) · [Panel Filters · 198:3140](https://www.figma.com/design/iF9X0uf5VATqITNWlfwihX/Mockup-3D?node-id=198-3140) |
| Detail | [US standard business card · 177:1792](https://www.figma.com/design/iF9X0uf5VATqITNWlfwihX/Mockup-3D?node-id=177-1792) |
| Informasi | [About · 177:1893](https://www.figma.com/design/iF9X0uf5VATqITNWlfwihX/Mockup-3D?node-id=177-1893) · [Help · 177:1909](https://www.figma.com/design/iF9X0uf5VATqITNWlfwihX/Mockup-3D?node-id=177-1909) · [FAQ · 177:1925](https://www.figma.com/design/iF9X0uf5VATqITNWlfwihX/Mockup-3D?node-id=177-1925) · [License · 177:1941](https://www.figma.com/design/iF9X0uf5VATqITNWlfwihX/Mockup-3D?node-id=177-1941) · [Contact · 177:1962](https://www.figma.com/design/iF9X0uf5VATqITNWlfwihX/Mockup-3D?node-id=177-1962) |

## Identitas visual

Gunakan **Plus Jakarta Sans** untuk seluruh teks UI. Judul dan label panel **Filters** juga memakai Plus Jakarta Sans.

| Font | Penggunaan | Ukuran pada frame Detail desktop |
| --- | --- | --- |
| **Plus Jakarta Sans Bold** | Wordmark Din Mockup, judul halaman, dan judul kartu | Wordmark 23 px |
| **Plus Jakarta Sans Regular** | Navigasi, breadcrumb, deskripsi, dan teks pendukung | Navigasi 18 px, breadcrumb 13 px |

[Tipografi Figma](https://www.figma.com/design/iF9X0uf5VATqITNWlfwihX/Mockup-3D?node-id=218-3510) · [Frame Detail](https://www.figma.com/design/iF9X0uf5VATqITNWlfwihX/Mockup-3D?node-id=177-1792)

| Variabel Figma | HEX | Penggunaan |
| --- | --- | --- |
| `Color/Ink` | `#181C23` | Teks utama dan latar footer |
| `Color/Muted` | `#545D6C` | Teks sekunder dan breadcrumb |
| `Color/Primary action` | `#2563EB` | Tombol utama seperti Search, Apply, dan Download PSD |
| `Color/Active text` | `#1D4ED8` | Tautan dan teks aktif |
| `Color/Active surface` | `#EFF6FF` | Latar pilihan aktif dan panel informasi |
| `Color/Canvas`, `Color/Paper`, `Color/Primary content` | `#FFFFFF` | Kanvas, permukaan kartu, dan teks pada tombol utama |
| `Color/Control border` | `#8994A4` | Garis batas kolom pencarian dan kontrol filter |
| `Color/Base border` | `#D9DEE6` | Garis batas kartu dan panel |
| `Color/Soft` | `#EEF0F3` | Garis pemisah halus |

[Palet warna Figma](https://www.figma.com/design/iF9X0uf5VATqITNWlfwihX/Mockup-3D?node-id=100-1792)

Terapkan tema terang untuk build awal MVP. Dukungan tema sesuai preferensi browser dapat ditambahkan pada pengembangan berikutnya. Gunakan bentuk pil untuk tombol, chip, dan kontrol filter, serta radius 20 px pada kartu. Pratinjau utama Detail memiliki radius 12 px pada acuan desktop. Header terang memuat merek Din Mockup dan navigasi. Footer gelap mengelompokkan tautan Mockups, About, Help, dan Information.

Gunakan hierarki Figma dengan judul hero dominan, judul bagian tebal, dan teks bantu lebih kecil. Pada acuan 1440 px, area utama katalog dan Detail memiliki margin samping 64 px. Sidebar katalog berukuran 240 px pada acuan desktop. Pertahankan tiga kolom kartu di samping sidebar ketika ruang mencukupi dan gunakan ukuran yang menyesuaikan viewport.

## Beranda dan direktori koleksi

- **Beranda** memakai hero tipografi terpusat, kolom pencarian, bagian koleksi bergambar, dan **Latest mockups**. Pertahankan judul “Bring Your Designs to Life with Awesome Mockups” dan subjudul Figma “Find the perfect mockup for your next project. High-quality, easy to customize, and completely free to download”.
- Di ponsel, susun hero Beranda dalam satu kolom dengan urutan **judul → subjudul → Search**. Ratakan judul dan subjudul ke kiri, sejajar dengan tepi kolom Search. Ukuran judul berubah secara fluid dalam rentang **32–44 px**, dengan pemenggalan baris alami. Kolom **Search** memakai lebar penuh area konten dan tampil sebelum bagian koleksi.
- **Search** dapat dikirim dengan tombol atau Enter. Pangkas spasi kata kunci. Pencarian kosong membuka katalog. Tautan **View all mockups** muncul di akhir bagian **Latest mockups** jika ada lebih dari enam mockup terbit. Tautan tersebut dan menu **Latest uploads** menuju katalog semua mockup dengan urutan **Latest** dan tanpa kata kunci atau filter sebelumnya.
- **Browse all collections** tampil setiap kali bagian koleksi terlihat di Beranda dan membuka direktori lengkap. Di ponsel, letakkan tautan tepat di bawah judul bagian koleksi, sebelum kartu pertama. Direktori memakai kartu seragam berisi cover dan nama koleksi. Seluruh kartu dapat dibuka. Acuan kelompok awal ialah Studio, Packaging, Urban, Simple, dan Scene Creator Kit. Tampilkan koleksi yang materinya sudah siap diterbitkan.
- Pengelola menetapkan satu urutan koleksi di WP Admin untuk Beranda, **All Collections**, dan menu **Collections**. Beranda menampilkan maksimal **lima kartu koleksi** yang memiliki mockup terbit, mengikuti urutan tersebut. **Latest mockups** menampilkan maksimal enam mockup berdasarkan tanggal publikasi. Di ponsel, kartu koleksi pertama yang memenuhi syarat tampil selebar area konten. Kartu berikutnya memakai dua kolom jika muat, dan satu kolom jika ruang kurang. Pada grid dua kolom, kartu terakhir yang sendirian tetap selebar satu kolom dan rata kiri.
- Jika belum ada mockup terbit, pertahankan hero dan kolom **Search**, lalu tampilkan **“No mockups yet.”** di bawahnya. Tampilkan bagian koleksi dan **Latest mockups** ketika sudah ada konten untuk masing-masing bagian.
- **All Collections** dan menu **Collections** tetap menampilkan koleksi yang sudah dipublikasikan meski kosong. Kartu All Collections memakai bingkai 4:3 dengan `object-fit: cover`. Di ponsel, gunakan dua kolom jika tiap kartu bisa mendapat lebar minimal 150 px. Gunakan satu kolom bila ruang kurang.
- Sampul khusus dari WP Admin dipakai pada kartu dan banner koleksi. Jika tidak ada sampul khusus, gunakan **Main Preview** dari mockup terbit terbaru di koleksi. Jika keduanya tidak ada, tampilkan nama koleksi di atas latar netral. Di halaman koleksi ponsel, tampilkan **gambar → judul → deskripsi**. Deskripsi tampil bila tersedia, di bawah judul, pada latar putih.
- Pada ponsel, header menampilkan Din Mockup dan tombol menu. Navbar ikut tergulir bersama halaman dan keluar dari layar saat pengunjung menggulir ke bawah. Tombol menu membuka daftar tautan vertikal tepat di bawah navbar dan mendorong konten ke bawah. Menekan tombol lagi menutup daftar. Akses **Collections** pada halaman katalog berada di toolbar katalog.
- Saat menu ponsel terbuka, **Esc** menutup daftar dan mengembalikan fokus ke tombol menu. **Tab** dapat bergerak dari tautan terakhir ke konten halaman.
- Pada tablet, tampilkan semua tautan navbar dalam satu baris selama muat di samping merek **Din Mockup**. Jika ruang kurang, gunakan tombol menu dengan daftar vertikal seperti di ponsel.
- Tandai tautan halaman aktif di navbar dan koleksi aktif di menu **Collections** dengan teks biru dan bobot lebih tebal. Tandai **Mockups** sebagai bagian aktif saat pengunjung berada di katalog, direktori koleksi, halaman koleksi, hasil pencarian, **Featured**, atau **Detail**. Sampaikan status aktif kepada pembaca layar.
- Saat hover, gunakan biru primary `#2563EB` untuk teks menu di latar terang seperti header dan biru muda `#BFDBFE` di latar gelap seperti footer.
- Tautkan merek **Din Mockup** di header dan footer ke **Beranda** dari setiap halaman.
- Tautan **Mockups** di navbar membuka halaman pertama katalog semua mockup dengan urutan **Latest**, tanpa membawa kata kunci atau filter dari halaman sebelumnya.
- Di ponsel, susun kelompok tautan footer dari atas ke bawah dalam satu kolom. Tampilkan judul setiap kelompok dan semua tautannya.
- Pada tablet, pertahankan susunan footer desktop selama kelompok tautan muat. Jika ruang kurang, susun kelompok menjadi dua kolom, lalu satu kolom jika dua kolom tidak muat. Judul kelompok dan semua tautan tetap terlihat.

## Katalog, koleksi, dan pencarian

Gunakan susunan Main Design dengan hero bergambar dan breadcrumb pada koleksi dan hasil pencarian, panel pencarian di bawahnya, sidebar di kiri, lalu judul hasil, hitungan, urutan, filter, dan grid. Gunakan kartu mockup yang dapat dibuka ke Detail dengan **gambar pratinjau 4:3** (`object-fit: cover`) dan judul. Judul tampil maksimal dua baris dan memakai elipsis bila lebih panjang. Judul lengkap tersedia sebagai nama tautan aksesibel dan di Detail. Format, ukuran, dan jumlah file ditampilkan di Detail.

Sidebar katalog dan pencarian memakai komponen Main Design tanpa item **All collections**. **Featured** menggantikan **Favorites** dan memakai kontrol katalog dengan cakupan mockup terbit yang ditandai pengelola dari semua koleksi. Urutan awalnya **Latest**. Sembunyikan item menu **Featured** ketika belum ada mockup terbit yang ditandai. Pertahankan pengelompokan **Browse**, **Collections**, dan **Resources**. Jika belum ada koleksi terbit, sembunyikan kelompok **Collections** dan pertahankan **Browse** serta **Resources**.

**Collection** menentukan cakupan navigasi, seperti Studio. Setiap mockup punya satu koleksi. **Category** menentukan jenis mockup, seperti Business Cards, dan satu mockup bisa memiliki beberapa kategori tanpa muncul ganda dalam hasil. Pindah koleksi mereset kata kunci dan filter, memakai **Latest**, dan membuka halaman pertama.

Cegah penarikan koleksi selama masih ada mockup terbit di dalamnya. Pengelola harus memindahkan setiap mockup terbit ke koleksi terbit lain atau menarik mockup tersebut sebelum menarik koleksinya.

Selama koleksi ditarik, cadangkan slug terakhir dan semua alias untuk koleksi asal. Koleksi lain tidak dapat menggunakan slug atau alias tersebut. Saat koleksi diterbitkan kembali, pulihkan URL dengan slug terakhir. Semua alias lama kembali melakukan redirect **301** langsung ke URL tersebut.

Mockup hanya dapat diterbitkan jika koleksinya berstatus terbit. Draf mockup yang terhubung ke koleksi yang ditarik tetap bisa disimpan dan dipratinjau secara privat, tetapi penerbitannya memerlukan koleksi lain yang sudah terbit atau penerbitan ulang koleksi asal.

Gunakan breadcrumb **Home → All Collections → [nama koleksi]** pada halaman koleksi. **All Collections** membuka direktori koleksi dan nama koleksi terakhir menandai halaman yang sedang dibuka.

Perubahan nama koleksi mempertahankan slug yang ada sampai pengelola mengubahnya secara manual. Simpan setiap slug sebelumnya sebagai alias yang merujuk ke ID koleksi asal. Setiap URL lama mengarah langsung ke URL dengan slug yang sedang aktif melalui redirect **301**, termasuk setelah beberapa kali perubahan slug. Redirect mempertahankan kata kunci, filter yang masih valid, urutan, dan nomor halaman dari URL asal. Jika nomor halaman sudah tidak tersedia, gunakan aturan halaman terakhir yang masih ada. Menu, kartu koleksi, dan breadcrumb memakai URL aktif.

Gunakan **Home → Mockups → Search results** saat pencarian mencakup seluruh katalog. Saat pencarian dibatasi ke koleksi, gunakan **Home → All Collections → [nama koleksi] → Search results**.

Di ponsel, breadcrumb hanya menampilkan tautan ke halaman induk sebelum judul halaman. Pada halaman koleksi, gunakan **‹ All Collections**. Pada hasil pencarian dalam koleksi, gunakan **‹ [nama koleksi]**, misalnya **‹ Studio**. Pada hasil pencarian seluruh katalog, gunakan **‹ Mockups**. Pada Detail, tautan mengarah ke koleksi yang ditetapkan untuk mockup.

Pengunjung menjalankan pencarian dengan **Search** atau Enter. Placeholder katalog adalah **“Search mockups”**. Dalam koleksi, gunakan placeholder seperti **“Search in Studio”** dan judul hasil seperti **“Search results in Studio”**. Mengganti kata kunci mempertahankan cakupan, filter aktif, dan urutan pilihan pengguna selama masih tersedia, lalu membuka halaman pertama. Mengirim kolom kosong di koleksi tetap membuka koleksi yang sama dengan filter aktif.

Di ponsel, tombol kirim berupa ikon kaca pembesar di sisi kanan kolom dengan nama aksesibel **Search**. Ketuk ikon atau tekan Enter untuk menjalankan pencarian.

Saat kolom pencarian berisi teks, tampilkan ikon **×** dengan nama aksesibel **Clear search**. Mengaktifkan ikon mengosongkan kolom dan mengembalikan fokus ke kolom. Hasil dan URL baru diperbarui saat pencarian dikirim.

### Filter, urutan, dan paginasi

| Kontrol | Perilaku |
| --- | --- |
| **Filters**, **Category**, **Orientation** | Buka panel Filters yang sama. Pintasan Category dan Orientation di desktop memfokuskan kontrol terkait. Orientation menawarkan Landscape, Portrait, dan Square. Ambil opsi dari mockup terbit dalam cakupan halaman dan pertahankan daftar opsi saat pilihan belum diterapkan. Sembunyikan kelompok Category atau Orientation jika hanya punya satu opsi atau kosong. Sembunyikan tombol Filters jika semua kelompok tersembunyi. **File format** disembunyikan selama PSD adalah satu-satunya format aset. **Size** berada di luar MVP. |
| **Apply** | Simpan pilihan sebagai perubahan sementara. Apply aktif ketika pilihan berbeda dari filter yang sedang berlaku. Satu kali Apply memperbarui URL dan membuka halaman pertama. Menutup panel sebelum Apply membuang perubahan sementara. Saat dibuka lagi, panel menampilkan pilihan aktif. |
| Pilihan ganda | Dalam satu kelompok, cocokkan salah satu pilihan. Antarkelompok aktif, cocokkan seluruh kelompok. Kelompok kosong tidak membatasi hasil. |
| Chip aktif dan **Clear all** | Tombol × melepas satu pilihan. Clear all melepas semua filter. Kedua aksi langsung memperbarui URL dan membuka halaman pertama dengan kata kunci, cakupan dan urutan yang sama. Chip tetap bisa dihapus jika kelompoknya tersembunyi. Di ponsel, chip turun baris dengan Clear all di akhir daftar. |
| Urutan | **Most relevant** tersedia dan menjadi bawaan saat ada kata kunci. **Latest** menjadi bawaan saat kata kunci kosong, termasuk saat kata kunci dikosongkan ketika Most relevant aktif. Tampilkan **Sort** di toolbar desktop dan ponsel jika tersedia lebih dari satu pilihan urutan. Sembunyikan kontrol saat **Latest** menjadi satu-satunya pilihan. Perubahan urutan berlaku langsung, mempertahankan filter yang sudah aktif, dan mereset halaman. Pilihan filter yang masih tertunda tetap menunggu Apply. |
| Hitungan dan halaman | Jika ada hasil, tampilkan total hasil yang cocok dari semua halaman di atas grid. Jika hasil kosong, tampilkan pesan keadaan kosong dan sembunyikan hitungan total. Tampilkan 12 mockup per halaman dan paginasi bila hasil melebihi 12. Gunakan chevron dengan nama aksesibel **Previous page** dan **Next page**. Desktop menampilkan nomor halaman, ponsel menampilkan indikator seperti **Page 2 of 5**. |

Pertahankan kata kunci, filter aktif, urutan, dan halaman di URL. Untuk tautan lama, pertahankan opsi filter yang masih terdaftar dan abaikan hanya opsi yang sudah dihapus. Nomor halaman di luar hasil yang tersedia membuka halaman terakhir yang masih ada dengan keadaan pencarian yang sama. Jika tidak ada hasil, gunakan keadaan kosong. Pencarian dari Beranda membuka halaman tujuan dari bagian atas agar judul dan cakupannya terlihat. Pencarian dari katalog atau halaman koleksi, pergantian halaman, Apply, Clear all, penghapusan chip, dan perubahan Sort membawa pengunjung ke awal bagian hasil. Saat pengunjung kembali dari Detail, pulihkan keadaan hasil dan posisi gulir sebelumnya. Ikuti rencana teknis untuk pencocokan kata kunci dan pengurutan yang stabil.

### Layar kecil dan akses keyboard

- Pada tablet, tampilkan sidebar **Collections** secara permanen hanya jika ruang di sampingnya cukup untuk tiga kartu mockup dengan lebar minimal **220 px per kartu**, termasuk jarak antarkartu. Saat sidebar tampil permanen, gunakan panel **Filters** versi desktop. Bila ruang kurang, buka **Collections** sebagai panel sementara dari kiri dan **Filters** dari bawah seperti di ponsel.
- Saat sidebar tablet menjadi panel sementara, grid memakai tiga kolom jika ruang cukup untuk tiga kartu selebar minimal **220 px per kartu** beserta jarak antarkartu. Jika tidak muat, gunakan dua kolom dengan lebar minimal **150 px per kartu**, lalu satu kolom saat dua kartu tidak muat.
- Pada halaman koleksi di ponsel, letakkan kolom **Search** setelah judul dan deskripsi koleksi, sebelum toolbar **Collections**, **Filters**, dan **Sort**. Jika deskripsi kosong, letakkan Search langsung setelah judul.
- Pada ponsel, toolbar memiliki tombol **Collections** untuk panel kiri dan **Filters** untuk panel dari bawah. Tampilkan tombol **Collections** hanya jika ada minimal satu koleksi terbit, termasuk koleksi yang belum berisi mockup. Biarkan **Apply** terlihat saat daftar opsi filter digulir. Kartu memakai dua kolom fleksibel bila tiap kartu dapat berukuran minimal 150 px, dan satu kolom bila ruang lebih sempit.
- Susun kontrol toolbar ponsel dalam urutan **Collections → Filters → Sort**. Tampilkan dalam satu baris jika muat. Jika ruangnya kurang, kontrol yang tidak muat turun ke baris berikutnya dengan urutan yang sama, tanpa gulir horizontal. Sembunyikan baris toolbar jika tidak ada kontrol yang tampil. Chip filter aktif dan **Clear all** tetap tersedia jika ada filter yang bisa dihapus.
- Panel sementara Collections dan Filters menerima fokus saat dibuka dan menjaga Tab di dalam panel. Esc menutup panel dan mengembalikan fokus ke pemicu. Sediakan fokus yang terlihat, nama aksesibel untuk tombol ikon, label untuk bidang formulir, dan teks alternatif untuk gambar informatif. Perubahan hasil dan pesan kesalahan harus dapat diketahui pengguna keyboard dan pembaca layar.

## Detail dan unduhan

### Templat Detail di Elementor Free

Gunakan satu templat Detail bersama untuk seluruh mockup. Pengelola dapat mengatur tata letak dan jarak dengan drag-and-drop Container di Elementor Free. Setiap Container memuat widget Shortcode yang menampilkan data mockup sesuai URL Detail. Pengelola mengisi data per aset di WP Admin. Perubahan tata letak pada templat berlaku untuk semua mockup.

| Blok | Isi | Posisi awal di desktop |
| --- | --- | --- |
| **Galeri** | Gambar utama dan thumbnail jika tersedia | Kolom kiri |
| **Judul dan spesifikasi** | Judul, format, jumlah file PSD, ukuran ZIP, dan spesifikasi yang tersedia | Kolom kanan, bagian atas |
| **Lisensi dan unduhan** | Nama lisensi, View license, Download PSD, dan Full Version jika URL tersedia | Kolom kanan, di bawah Judul dan spesifikasi |
| **Deskripsi** | Deskripsi lengkap mockup | Di bawah kedua kolom |
| **Rekomendasi** | More similar mockups | Di bawah Deskripsi |

Kelima blok dapat dipindahkan sebagai unit. Saat blok **Lisensi dan unduhan** dipindahkan, nama lisensi, View license, dan tombol unduh ikut berpindah bersama. Pertahankan urutan ponsel yang disepakati, termasuk galeri setelah judul dan sebelum spesifikasi. Cara menampilkan urutan tersebut dari lima blok, menerapkan templat otomatis ke setiap URL Detail, dan menampilkan pratinjau dengan data contoh perlu diverifikasi di Elementor Free lokal.

### Tampilan dan perilaku

- Pada desktop, gunakan breadcrumb dan tata letak dua kolom dengan gambar di kiri serta informasi dan aksi di kanan. Tampilkan gambar utama dalam rasio aslinya dan perlihatkan seluruh gambar. Bila tersedia beberapa pratinjau, tampilkan gambar pertama sebagai utama dan sediakan thumbnail yang dapat dipilih. Sembunyikan strip thumbnail bila hanya ada satu gambar.
- Pada tablet, gunakan dua kolom jika ruang konten cukup untuk pratinjau selebar minimal **360 px** dan informasi selebar minimal **320 px**, ditambah jarak antarkolom. Jika ruangnya kurang, gunakan susunan satu kolom seperti di ponsel.
- Di layar sempit, thumbnail galeri tetap dalam satu baris yang bisa digeser secara horizontal. Gulir horizontal hanya berlaku di dalam strip thumbnail.
- Di desktop, tampilkan chevron kiri dan kanan jika strip thumbnail melebihi lebar yang tersedia. Chevron menggeser strip thumbnail. Pengunjung memilih thumbnail untuk mengganti gambar utama.
- Tandai thumbnail yang sedang ditampilkan sebagai gambar utama dengan garis tepi biru `#2563EB`. Sampaikan status terpilih pada kontrol thumbnail kepada pembaca layar.
- Saat thumbnail dipilih, ganti gambar utama tanpa menggeser halaman atau memindahkan fokus dari thumbnail. Jika thumbnail terpilih terlihat sebagian, geser hanya strip thumbnail hingga thumbnail itu terlihat penuh.
- Bingkai gambar utama mengikuti rasio **Main Preview** dan mempertahankan ukuran yang sama saat thumbnail diganti. Setiap gambar tampil utuh dengan rasio aslinya di dalam bingkai (`object-fit: contain`).
- Galeri MVP menampilkan pratinjau di halaman **Detail**. Pengunjung mengganti gambar utama melalui thumbnail. Tampilan layar penuh berada di luar cakupan MVP.
- Breadcrumb Detail memakai koleksi yang ditetapkan pengelola. URL Detail tetap sama saat judul atau koleksi diubah dan saat mockup diterbitkan kembali.
- Pada ponsel, urutannya adalah **judul → pratinjau → format, ukuran ZIP, dan lisensi → Download PSD → deskripsi lengkap → rekomendasi**. Tampilkan jumlah file PSD dan spesifikasi yang relevan bila tersedia. Tempatkan nama lisensi dan **View license** tepat di atas **Download PSD**.
- **Download PSD** memulai unduhan ZIP di browser tanpa memindahkan pengunjung dari Detail. Satu ZIP memuat sedikitnya satu PSD dan satu gambar cover, termasuk untuk paket yang hanya berisi satu PSD. **PSD** adalah format aset. **ZIP** adalah paket unduhan.
- Selama server menyiapkan ZIP, nonaktifkan tombol unduh sementara dan tampilkan **“Preparing download…”**. Setelah pengiriman ZIP dimulai, browser menampilkan progres unduhan.
- Ambil jumlah PSD dan ukuran ZIP dari paket aktif. Tampilkan setiap dimensi kanvas yang berbeda satu kali, misalnya `3000 × 2000 px` dan `2000 × 3000 px`. Nama lisensi **Din Mockup Free License** dan tautan **View license** tampil di atas tombol unduh. **View license** memindahkan pengunjung ke halaman **License** di tab yang sama. Tombol Kembali di browser membuka kembali halaman Detail sebelumnya.
- URL **Full Version** bersifat opsional per mockup terbit; mockup boleh terbit tanpanya. Tampilkan **Full Version** sebagai aksi sekunder hanya jika URL tersedia; jika URL kosong, jangan tampilkan tombolnya sama sekali, bukan menonaktifkannya. Letakkan di samping Download PSD pada desktop dan di bawahnya pada ponsel. Jika tujuannya situs lain, buka di tab baru dan beri indikator bahwa tautan membuka tab baru.
- **More similar mockups** menampilkan maksimal enam mockup aktif. Prioritaskan kategori yang sama, lalu gunakan koleksi yang sama sebagai cadangan bila kategori tidak memberi rekomendasi.

## About, Help, FAQ, License, dan Contact

Kelima halaman memakai header dan footer bersama serta banner pengantar berwarna biru muda sesuai Main Design.

| Halaman | Isi dan perilaku |
| --- | --- |
| **About** | Jelaskan tujuan katalog dan cara menelusuri koleksi. **Browse mockups** kembali ke katalog. |
| **Help** | Urutkan panduan dari **cara menemukan dan mengunduh mockup → Download troubleshooting → cara mengedit Smart Object di Photoshop**. Bagian pertama juga menjelaskan cara memeriksa Detail. Letakkan **Contact us** di akhir Download troubleshooting untuk membuka formulir **Contact**. Tombol **Download PDF** selalu terlihat di akhir bagian **Smart Object**, setelah langkah-langkah panduan. Jika PDF tersedia, tombol langsung mengunduh berkas melalui browser dan pengunjung tetap di halaman **Help**. Rilis MVP boleh terbit tanpa berkas PDF. Jika berkas belum tersedia, tombol dinonaktifkan dan tampilkan “PDF guide is not available yet.” di dekatnya; PDF dapat ditambahkan kemudian. |
| **FAQ** | Gunakan satu daftar akordeon yang dapat dioperasikan dengan keyboard. Urutkan pertanyaan dari **cara mengunduh → cara menggunakan PSD → lisensi**. Semua jawaban tertutup saat halaman dibuka. Beberapa jawaban dapat dibuka bersamaan. Letakkan tautan **Contact us** di bawah daftar pertanyaan menuju formulir **Contact**. |
| **License** | Tampilkan ketentuan **Din Mockup Free License** yang berlaku untuk semua mockup MVP: gratis untuk proyek pribadi dan komersial (termasuk proyek klien), tanpa kewajiban atribusi, serta dilarang menjual kembali atau mendistribusikan ulang file PSD/ZIP aslinya sebagai aset terpisah. **View license** di setiap Detail menuju halaman yang sama. Letakkan tautan **Contact us** di bawah ketentuan lisensi menuju formulir **Contact**. Teks finalnya memakai format 3 poin singkat: **Allowed:** Free for personal and commercial projects, including client work. **Not allowed:** Do not resell, redistribute, or host the original PSD/ZIP files as standalone assets. **Attribution:** Not required. |
| **Contact** | **Email** dan **Message** wajib. **Mockup link** opsional. Pada alur **Detail → Get help → Contact us**, isi Mockup link dengan URL publik halaman Detail yang bermasalah. Pengunjung bisa mengubah atau mengosongkannya. Saat Contact dibuka langsung, kolom ini kosong. Gunakan **Send message** dan validasi di server. Tampilkan pesan validasi di bawah kolom terkait dan pindahkan fokus ke kolom pertama yang bermasalah. Pertahankan input bila pengiriman gagal. **Status lokal:** terimplementasi dengan plugin tambahan **MetForm 4.3.9 (gratis)** — formulir “Contact — Din Mockup” (Email*, Mockup link, Message*, Send message) menggantikan form statis di halaman Contact; submission tersimpan sebagai MetForm Entry dan notifikasi email admin aktif. Validasi wajib/format email ditegakkan di server melalui filter `mf_after_validation_check` di plugin inti (validasi bawaan MetForm hanya di browser), dan Mockup link terisi dari parameter `?mockup=` melalui glue JS kecil karena opsi bawaan MetForm adalah fitur Pro. Belum termasuk: SMTP produksi (email staging lokal tidak terkirim), captcha anti-spam, dan penerimaan pesan uji oleh penerima operasional — semuanya bagian verifikasi hosting produksi. |

Fitur editor online berada di luar MVP. Untuk rilis, sesuaikan teks dan tautan contoh terkait editor online yang terlihat di About, Help, FAQ, dan footer. Pertahankan subjudul hero beranda yang sudah disepakati.

## Keadaan kosong dan gagal

| Keadaan | Pesan dan tindakan |
| --- | --- |
| Katalog tanpa mockup terbit | Pertahankan judul **Mockups** dan kolom **Search**. Tampilkan “No mockups yet.” di area hasil jika katalog dibuka tanpa kata kunci atau filter. |
| Pencarian tanpa hasil | “No mockups found”. Pertahankan kata kunci dan filter aktif. **Clear all** menghapus filter dan mempertahankan kata kunci. Dalam koleksi, **Search all collections** memperluas cakupan sambil membawa kata kunci dan filter aktif. |
| Koleksi kosong | Pertahankan judul koleksi. Tampilkan “No mockups in this collection yet.” dan **Browse all collections**. |
| Koleksi ditarik | Saat pengunjung membuka URL terakhir atau URL lama yang merujuk ke koleksi yang ditarik, tampilkan “This collection is no longer available.” dan tautan **Browse all collections**. |
| URL koleksi tidak dikenal | Tampilkan “Collection not found.” dan tautan **Browse all collections** ke direktori koleksi. |
| Direktori koleksi kosong | Pertahankan judul **All Collections**, lalu tampilkan “No collections yet.” dan tautan **Back to home** ke Beranda. |
| Featured kosong | Jika belum ada unggulan terbit, tampilkan “No featured mockups yet.” dan **Browse mockups**. Jika sudah ada unggulan tetapi pencarian tidak menemukan hasil, tampilkan **Search all mockups** dengan kata kunci dan filter aktif yang sama. |
| Gambar kartu gagal dimuat | Tampilkan “Preview unavailable” di bingkai 4:3. Judul dan tautan kartu tetap tersedia. |
| Gambar utama Detail gagal dimuat | Coba gambar berikutnya dalam galeri. Jika semua gambar gagal, tampilkan “Preview unavailable”. Download PSD tetap aktif selama ZIP tersedia. |
| Katalog gagal dimuat | “We couldn’t load the mockups. Please try again.” dan **Try again** dengan keadaan pencarian yang sama. Bila hasil dimuat asinkron, tampilkan status pemuatan. |
| File hilang atau unduhan gagal | Jika file sedang tidak tersedia, nonaktifkan **Download PSD** dan tampilkan “This file is currently unavailable.” serta **Get help**. Jika penyiapan unduhan gagal sementara, tampilkan “We couldn’t start the download. Please try again.” dan **Get help** di dekat tombol. Aktifkan kembali **Download PSD** agar pengunjung bisa mencoba lagi. Tautan **Get help** langsung menuju bagian **Download troubleshooting** di halaman **Help**. |
| Mockup ditarik | “This mockup is no longer available.” dan **Browse mockups**. |
| URL mockup tidak dikenal | “Mockup not found.” dan **Browse mockups**. |
| Contact diterima | Setelah server mengonfirmasi pengiriman, kosongkan semua kolom dan tampilkan “Thanks for your message.” di atas formulir pada halaman **Contact** yang sama. |
| Contact sedang dikirim | Tampilkan **“Sending…”** pada tombol **Send message** dan nonaktifkan tombol sampai server merespons. |
| Contact gagal | Tampilkan “We couldn’t send your message. Please try again.” di atas formulir dan pindahkan fokus ke pesan itu. Aktifkan kembali **Send message** dan pertahankan isi formulir untuk percobaan ulang. |

## Unggah dan publikasi di WordPress

1. Langkah **Upload** wizard menampilkan batas **50 MB** per paket (`DIN_MOCKUP_MAX_PACKAGE_BYTES`, sesuai perkiraan di PRD) dan memeriksanya sebelum transfer. Tampilkan persentase saat mengunggah satu ZIP dan **Checking ZIP…** saat pemeriksaan dimulai. Periksa apakah ZIP bisa dibuka, berisi minimal satu PSD dan satu gambar yang dapat dijadikan cover, serta semua PSD lolos pemeriksaan. Jika gagal, tampilkan alasannya di langkah Upload, termasuk nama PSD yang gagal bila relevan. Entri baru tetap **Draft**. Simpan ZIP yang valid secara privat.
2. Tampilkan thumbnail dan nama file beserta foldernya untuk JPG/JPEG, PNG, dan WebP yang valid dalam ZIP. Pengelola memilih satu **Main Preview** dan gambar galeri tambahan secara manual. Nama file bebas dan gambar boleh ada di tingkat teratas atau dalam folder. Urutan galeri mengikuti urutan pemilihan di wizard. Alt text wajib untuk semua gambar yang dipilih. Hanya gambar pilihan yang dipublikasikan sebagai pratinjau, dengan ukuran sesuai kartu, thumbnail, atau Detail. Isi bundel unduhan tetap seperti saat diunggah.
3. Hitung jumlah PSD, ukuran ZIP, dan dimensi kanvas dari paket saat pemeriksaan. Isi **Orientation** dari seluruh PSD dalam ZIP. Pengelola bisa mengganti hasil deteksi dengan pilihan manual, yang kemudian dipakai oleh filter publik. Saat ZIP baru diunggah, mulai dari hasil deteksi paket baru. Pengelola menetapkan satu koleksi dan bisa memilih beberapa kategori.
4. **Save Draft** menyimpan ZIP yang sudah lolos, gambar yang sudah dipilih, dan metadata agar dapat dilanjutkan tanpa unggah ulang. **Preview** membuka tampilan Detail privat bagi pengguna yang punya izin mengedit mockup, baik untuk draf awal maupun perubahan pada mockup terbit. Saat pengelola mencoba menerbitkan paket yang belum lengkap, tampilkan daftar persyaratan yang bisa diklik menuju bidang terkait dan simpan isian yang ada.
5. Sebelum publikasi paket baru, wizard menampilkan catatan bahwa paket didistribusikan di bawah **Din Mockup Free License**. Tidak ada kotak centang: konfirmasi hak distribusi tersimpan otomatis saat pengelola menekan **Publish** atau **Update**. Saat paket terbit diganti, versi lama tetap tersedia sampai ZIP baru lolos, cover dipilih, persyaratan lengkap, dan pengelola menekan **Update**. ZIP, pratinjau, dan metadata paket baru mulai berlaku bersamaan. Kegagalan atau pembatalan mempertahankan versi yang sedang terbit.
6. **Withdraw** meminta konfirmasi dan menghentikan tampilan di katalog, pencarian, rekomendasi, dan sitemap. Permintaan baru ke URL unduhan dan URL langsung pratinjau ditolak. Data dan ZIP tetap tersimpan secara privat. Pengelola bisa memakai Preview privat dan menerbitkan kembali mockup pada URL Detail yang sama setelah pemeriksaan publikasi lolos.

WordPress dan Elementor Free merupakan platform yang disepakati. Lingkungan Docker lokal sudah memakai WordPress 7.2.0, PHP 8.3, dan Elementor Free 4.4.3. Rencana teknis mengusulkan plugin katalog untuk data, filter, dan unduhan. Perilaku tersebut menjadi kriteria penerimaan terlepas dari komponen yang digunakan.

## Keputusan dan verifikasi yang masih terbuka

| Hal | Status |
| --- | --- |
| Ketentuan lisensi | Penggunaan pribadi/komersial, tanpa kewajiban atribusi, larangan distribusi ulang, dan teks final 3 poin Din Mockup Free License sudah disepakati. |
| Tujuan **Full Version** dan berkas **Download PDF** | URL **Full Version** opsional per mockup terbit; tombolnya tidak ditampilkan bila URL kosong. Siapkan berkas panduan jika tersedia. Rilis MVP boleh terbit tanpa berkas PDF dengan tombol nonaktif dan pesan yang ditetapkan; PDF dapat ditambahkan kemudian. Gunakan perilaku yang sudah ditetapkan ketika tujuan belum ada. **Status lokal:** perilaku tombol **Full Version** sudah terimplementasi (tampil hanya bila URL terisi, tab baru untuk situs eksternal); tombol **Download PDF** di Help terverifikasi nonaktif dengan pesan “PDF guide is not available yet.” — pengkabelan URL PDF menyusul ketika berkas tersedia. |
| PDF readme dalam paket ZIP | PDF berisi panduan pemasangan PSD dikirim di dalam ZIP paket apa adanya (tidak memengaruhi validasi PSD/preview). Untuk tahap ini tidak ada tombol panduan terpisah di halaman Detail; konten panduannya ditampilkan di halaman **FAQ**. |
| Keadaan mockup ditarik / URL tidak dikenal | **Sudah terimplementasi lokal:** URL `/mockup-assets/…/` untuk mockup yang ditarik menampilkan “This mockup is no longer available.” dan untuk slug yang tidak dikenal menampilkan “Mockup not found.” — keduanya di dalam kerangka Detail bersama (header/footer) dengan tautan **Browse mockups**, status HTTP 404, tanpa galeri, unduhan, atau rekomendasi yang bocor. |
| Aset rilis dan hosting | Sepuluh aset awal adalah target, bukan kuota wajib: yang terbit hanyalah aset yang lolos hak distribusi dan pemeriksaan paket, walaupun jumlahnya kurang dari sepuluh; jangan memaksakan aset yang belum lolos. Hak distribusi ditegaskan per paket saat diterbitkan atau diganti, secara otomatis lewat wizard, sehingga tanggung jawab atas hak tetap pada pengelola yang menerbitkan; aset tanpa konfirmasi tetap tidak terbit, dan kegagalan satu aset tidak menghalangi aset lain yang sudah lolos. Domain publik adalah domain produksi final yang terpisah dari staging; staging berada di localhost. Domain produksi final baru boleh diarahkan hanya setelah verifikasi hosting produksi di Crocweb Cloud Plus lolos: versi PHP yang aktif, penyimpanan privat, transfer ZIP sekitar 50 MB, serta pengiriman Contact. Localhost adalah staging untuk uji situs. **Menunggu input pemilik:** nama domain produksi final, daftar dan berkas aset rilis yang sudah lolos periksa, akses hosting Crocweb untuk verifikasi produksi, masa retensi data kontak/metrik, dan perkiraan volume unduhan. |

## Uji penerimaan desain

- Cocokkan beranda, katalog, Detail, dan halaman informasi dengan frame acuan pada desktop. Uji juga panel, grid, dan urutan Detail pada tablet dan ponsel tanpa gulir horizontal.
- Uji satu alur beranda → pencarian atau koleksi → Apply → Detail → lisensi → unduhan ZIP. Cek hitungan total, paginasi, urutan, URL, serta pemulihan filter dan posisi gulir saat kembali.
- Uji panel dengan keyboard, tombol Esc, pengembalian fokus, serta keadaan tanpa hasil dan gagal. Uji Contact dengan input valid, tidak valid, dan kegagalan pengiriman.
- Uji unggah satu ZIP, pemilihan dan urutan gambar, simpan dan lanjutkan draf, Preview privat, dan penggantian paket. Gunakan contoh ZIP dengan satu PSD gagal diperiksa dan contoh PSD berbeda orientasi. Uji penarikan akses pada URL unduhan dan URL langsung gambar lama, lalu uji publikasi ulang dengan URL Detail yang sama.
