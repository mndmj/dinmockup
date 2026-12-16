# Template Elementor Free Din Mockup

[Mulai dari beranda pratinjau](http://127.0.0.1:8084/?pagename=home)

File ekspor menyimpan rancangan Elementor beserta isi contoh. Pada situs dengan plugin Din Mockup Core aktif, beranda, Mockups, Featured, dan Search Results merender kartu serta pencarian dari katalog WordPress. Contact masih berupa pratinjau formulir.

Untuk mengelola unggulan, buka **WP Admin → Mockups**, edit mockup, lalu ubah centang **Featured → Show on the Featured page**. Kartu mockup membuka `/mockup-assets/<slug>/`. Pencarian global memakai `/search-results/?q=...` dan menyimpan filter serta urutan di URL. URL skenario pencarian lama diarahkan ke alur pencarian yang aktif.

## Halaman dan file JSON

| Tampilan | Pratinjau lokal | Template |
| --- | --- | --- |
| **Halaman utama** |  |  |
| Home | [Buka](http://127.0.0.1:8084/?pagename=home) | [home.json](./home.json) |
| All Collections | [Buka](http://127.0.0.1:8084/?pagename=collections) | [collections.json](./collections.json) |
| Mockups | [Buka](http://127.0.0.1:8084/?pagename=mockups) | [mockups.json](./mockups.json) |
| Featured | [Buka](http://127.0.0.1:8084/?pagename=featured) | [featured.json](./featured.json) |
| **Koleksi** |  |  |
| Studio mockups | [Buka](http://127.0.0.1:8084/collections/studio/) | [studio.json](./studio.json) |
| Packaging mockups | [Buka](http://127.0.0.1:8084/collections/packaging/) | [packaging.json](./packaging.json) |
| Urban mockups | [Buka](http://127.0.0.1:8084/collections/urban/) | [urban.json](./urban.json) |
| Simple mockups | [Buka](http://127.0.0.1:8084/collections/simple/) | [simple.json](./simple.json) |
| Scene Creator Kit mockups | [Buka](http://127.0.0.1:8084/collections/scene-creator-kit/) | [scene-creator-kit.json](./scene-creator-kit.json) |
| **Keadaan pencarian** |  |  |
| Search results | [Buka](http://127.0.0.1:8084/?pagename=search-results) | [search-results.json](./search-results.json) |
| Search results · Filters open | [Buka](http://127.0.0.1:8084/?pagename=search-filters) | [search-filters.json](./search-filters.json) |
| Search results · filter cleared | [Buka](http://127.0.0.1:8084/?pagename=search-clear) | [search-clear.json](./search-clear.json) |
| Search results · Studio | [Buka](http://127.0.0.1:8084/?pagename=search-studio) | [search-studio.json](./search-studio.json) |
| Search results · empty | [Buka](http://127.0.0.1:8084/?pagename=search-empty) | [search-empty.json](./search-empty.json) |
| **Contoh Detail** |  |  |
| US standard business card mockup | [Buka](http://127.0.0.1:8084/?pagename=us-standard-business-card) | [us-standard-business-card.json](./us-standard-business-card.json) |
| Concrete business card mockup | [Buka](http://127.0.0.1:8084/?pagename=concrete-business-card) | [concrete-business-card.json](./concrete-business-card.json) |
| Rounded business card mockup | [Buka](http://127.0.0.1:8084/?pagename=rounded-business-card) | [rounded-business-card.json](./rounded-business-card.json) |
| Stacked business card mockup | [Buka](http://127.0.0.1:8084/?pagename=stacked-business-card) | [stacked-business-card.json](./stacked-business-card.json) |
| Minimal stationery mockup | [Buka](http://127.0.0.1:8084/?pagename=minimal-stationery) | [minimal-stationery.json](./minimal-stationery.json) |
| Paper branding mockup | [Buka](http://127.0.0.1:8084/?pagename=paper-branding) | [paper-branding.json](./paper-branding.json) |
| Square business card mockup | [Buka](http://127.0.0.1:8084/?pagename=square-business-card) | [square-business-card.json](./square-business-card.json) |
| Front and back card mockup | [Buka](http://127.0.0.1:8084/?pagename=front-and-back-card) | [front-and-back-card.json](./front-and-back-card.json) |
| Cropped women’s t-shirt mockup | [Buka](http://127.0.0.1:8084/?pagename=cropped-womens-tee) | [cropped-womens-tee.json](./cropped-womens-tee.json) |
| Steel bus bench advertising mockup | [Buka](http://127.0.0.1:8084/?pagename=steel-bus-bench) | [steel-bus-bench.json](./steel-bus-bench.json) |
| Saddle-stitched brochure mockup | [Buka](http://127.0.0.1:8084/?pagename=saddle-stitched-brochure) | [saddle-stitched-brochure.json](./saddle-stitched-brochure.json) |
| **Halaman informasi** |  |  |
| About | [Buka](http://127.0.0.1:8084/?pagename=about) | [about.json](./about.json) |
| Help | [Buka](http://127.0.0.1:8084/?pagename=help) | [help.json](./help.json) |
| FAQ | [Buka](http://127.0.0.1:8084/?pagename=faq) | [faq.json](./faq.json) |
| License | [Buka](http://127.0.0.1:8084/?pagename=license) | [license.json](./license.json) |
| Contact | [Buka](http://127.0.0.1:8084/?pagename=contact) | [contact.json](./contact.json) |

## Impor ke WordPress lain

1. Pada WordPress yang terpasang di akar domain, salin isi folder [assets](./assets) ke `wp-content/uploads/din-mockup-preview/`. Jika WordPress berada di subfolder atau memakai lokasi uploads khusus, sesuaikan awalan URL gambar dan tautan pada template.
2. Impor file JSON lewat **Elementor → Templates → Import Templates**. Buat halaman WordPress, buka di Elementor dengan tata letak **Elementor Canvas**, lalu sisipkan template dari **My Templates**.
3. Gunakan slug `<nama-file>` untuk setiap halaman agar tautan antartampilan membuka tujuan yang sama. Contohnya, `home.json` memakai slug `home`.

Template memakai Container, Heading, Image, Text Editor, Button, dan widget HTML Elementor Free. Header dan footer tertanam di setiap halaman. Widget HTML berisi styling, navigasi, formulir contoh, dan interaksi pratinjau.

Route `/collections/<slug>/` merender data koleksi melalui satu template Elementor bersama. File lima koleksi di atas tetap merupakan snapshot statis untuk impor terpisah; template pendampingnya [collection-shared.json](./collection-shared.json). Pada instalasi lokal, template aktif adalah Saved Template **Collection — Shared** (ID 312 saat terakhir diverifikasi) dan dapat diedit di [editor Elementor lokal](http://127.0.0.1:8084/wp-admin/post.php?post=312&action=elementor). Route dinamis memerlukan plugin `din-mockup-core` dan seed data lokal.

Foto dan ilustrasi mengikuti contoh di Figma Main Design. Plus Jakarta Sans disertakan dengan [SIL Open Font License](./assets/OFL-Plus-Jakarta-Sans.txt).
