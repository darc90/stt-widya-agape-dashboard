# Desain v1.1.0: Tema Dashboard Baru + Fungsi Penuh Artikel

## Intent & Why
Mengaktifkan fungsi modul-modul Dashboard Custom STT Widya Agape, dimulai dari **Artikel** sesuai mockup desain Gemini (`referensi-desain-dashboard-artikel.jpg` di folder induk proyek). Modul lain (Foto, Biaya Fakultas, Jadwal Dosen, Jadwal Event) menyusul di rilis berikutnya memakai pola yang sudah disetujui user.

## Goals
- Tema visual dashboard mengikuti mockup: latar krem `#FAF8F5`, kartu/sidebar putih border `#E5E0D9` radius 12px, teks navy `#0B2242`, tombol hijau emerald `#0D6437`, aksen emas `#A37939`, font **Segoe UI** saja (`"Segoe UI", -apple-system, BlinkMacSystemFont, Roboto, sans-serif`) — permintaan eksplisit user, TANPA Google Fonts / Poppins.
- Sidebar: brand + subjudul "Portal Admin", menu Artikel aktif bergaya pale blue-gray + bar navy kiri + badge jumlah, bagian SISTEM (Pengaturan, WP Admin (Asli) khusus admin, Keluar), kartu profil user di bawah (avatar gradient inisial, titik hijau, nama, role). Badge jumlah data ditampilkan juga di menu utama lain (keputusan builder, konsisten).
- Topbar sticky putih: judul + subjudul dinamis per modul, tombol outline "Lihat Website", tombol hijau utama yang berubah sesuai modul ("+ Tulis Artikel" di Artikel).
- Modul Artikel (panel `#swda-artikel`) fungsi penuh:
  - 4 kartu ringkasan: Total Artikel, Sudah Terbit, Masih Draf, Terakhir Diperbarui (format tanggal Indonesia pendek, mis. `29 Des`).
  - Toolbar: pencarian langsung (client-side, cocokkan judul + penulis + kategori) dan pil filter `Semua / Terbit / Draf` (bekerja bersamaan dengan pencarian, tanpa reload).
  - Tabel: JUDUL (label kategori emas jika terisi), PENULIS (lingkaran inisial + nama), STATUS (pil Terbit hijau / Draf emas), TANGGAL (format `28 Okt 2026`), AKSI (ikon Edit pensil, ikon Hapus tong sampah dengan konfirmasi + nonce). Kosong → pesan ajakan menulis artikel pertama (tanpa data dummy).
  - Form Tulis / Edit Artikel (dibuka lewat URL `admin.php?page=swda-dashboard&swda_form=artikel&id=N` agar `wp_editor` dan Media Library terinisialisasi bersih):
    - Judul (`judul`, wajib).
    - Kategori (`kategori` baru, teks bebas + datalist saran: Kuliah Umum, Kerja Sama, Mutu Akademik, Pengumuman, Berita).
    - Isi (`isi`, `wp_editor()` TinyMCE + tombol media).
    - Penulis (`penulis`, default `display_name` user saat ini, bisa diubah).
    - Tanggal (`tanggal`, `datetime-local`, default sekarang).
    - Gambar Sampul (`gambar` URL, pemilih Media Library via `wp_enqueue_media()` + preview + tombol hapus gambar).
    - Status (`status` `publish`/`draft`) via 2 tombol submit: **Terbitkan** dan **Simpan sebagai Draf**, plus tombol **Batal / Kembali**.

## Non-Goals (v1.1.0)
- CRUD form untuk Foto, Biaya Fakultas, Jadwal Dosen, Jadwal Event (masih list + hapus, hanya ikut gaya visual baru).
- Pembuatan halaman otomatis di website publik, Elementor, atau desain ulang halaman publik (pertanyaan tampilan publik ditunda user — diputuskan setelah Artikel admin disetujui).
- Insert data contoh/dummy ke database live.

## Anti-Goals / Constraints
- Jangan redirect Administrator dari WP Admin asli (v1.0.3 sudah benar: admin tetap ke WP asli, non-admin `edit_pages` ke Dashboard Custom).
- Data tabel lama tidak boleh hilang saat migrasi skema.
- Semua handler POST jalan di `admin_init` (sebelum output HTML) dengan `check_admin_referer` + `current_user_can( SWDA_Admin::cap() )`, sanitasi input (`sanitize_text_field`, `wp_kses_post` untuk isi, `esc_url_raw` untuk URL gambar), lalu `wp_safe_redirect` + `exit`.
- Versi naik ke `1.1.0`, ZIP rilis berstruktur `stt-widya-agape-dashboard/...` dengan forward slash, push GitHub + Release asset agar PUC bisa update otomatis dari WP Admin.
- PHP tanpa CLI lokal: tulis PHP standar WP yang kompatibel PHP 7.4+ (tanpa tipe union/readonly/dll), review sintaks dengan teliti.

## Pendekatan yang Dipertimbangkan
1. **A (Dipilih user): Artikel dulu sebagai acuan** — tema baru + CRUD penuh Artikel di v1.1.0, 4 modul lain menyusul setelah user verifikasi. Paling cepat dapat umpan balik nyata dan mengurangi salah tebak field modul lain.
2. B: Sekaligus 5 modul — ditolak karena mockup baru ada untuk Artikel dan siklus umpan balik jadi lebih lambat.
3. C: CRUD dulu tanpa tema baru — ditolak karena mockup user jelas mencakup tema visual.

## Perubahan Teknis
- `class-swda-db.php`:
  - Tambah kolom `kategori varchar(80) NOT NULL DEFAULT ''` dan `updated_at datetime DEFAULT NULL` pada `swda_artikel`.
  - Beralih ke `dbDelta()` (`require_once ABSPATH . 'wp-admin/includes/upgrade.php'`) untuk semua 5 tabel (format SQL sesuai aturan `dbDelta`: spasi ganda `PRIMARY KEY`, KEY terpisah, tanpa backtick berlebih).
  - Perbaiki `maybe_install()` agar menyimpan `update_option( 'swda_db_version', SWDA_VERSION )` setelah `install()` (sekarang tidak disimpan sehingga `install()` dipanggil terus-menerus setiap load).
  - Isi `updated_at` yang masih NULL dari `COALESCE(tanggal, created_at)` sekali saat instalasi.
  - `uninstall()` tidak diubah perilaku default (data aman saat nonaktif).
- `class-swda-admin.php`:
  - Hook `admin_init` untuk `handle_actions()` (simpan `swda_save_artikel`, hapus `swda_delete_artikel`) — memindahkan proses hapus ke sini juga agar redirect bersih (mencegah duplikat submit saat refresh).
  - `enqueue()`: tambah `wp_enqueue_media()` dan font Poppins, versi asset pakai `SWDA_VERSION`.
  - `hide_wp_chrome_on_swda()` dipertahankan untuk halaman dashboard custom.
  - `SWDA_Admin::tabel()` tetap dipakai sementara untuk 4 modul lain, disesuaikan label kolomnya agar rapi (`Program Studi` bukan `Program_studi`, dll. — mapping kolom eksplisit, bukan `strtolower` label).
- `admin-view.php`:
  - Markup sidebar, topbar, user card sesuai mockup.
  - Panel Artikel: render form jika `$_GET['swda_form'] === 'artikel'` (baru atau `id` valid), selain itu render daftar + stat cards + toolbar + tabel.
  - 4 panel lain + Pengaturan tetap dirender dalam struktur panel baru.
- `class-swda-public.php` (perbaikan keamanan/akurasi minimal):
  - Shortcode `[swda_artikel]` WAJIB hanya menampilkan `status = 'publish'` (sebelumnya draft ikut tampil), urut `tanggal DESC, id DESC`, menampilkan `gambar` jika ada, badge `kategori`, dan `wpautop`/teks ringkas. Enqueue CSS publik kecil (`assets/public.css`) agar tidak tampil polos. Tidak mengubah struktur halaman publik.

## Verifikasi
- Setelah rilis `1.1.0` dan user klik Update di WP Admin:
  - Kartu ringkasan cocok dengan isi tabel; draft lama tidak tampil di shortcode publik.
  - Tulis artikel baru (status Terbit & Draf), Edit judul/kategori/gambar/status, pencarian + filter pil berfungsi bersamaan, Hapus dengan konfirmasi mengurangi jumlah.
  - Admin masih bisa buka WP Admin asli; non-admin tetap ke Dashboard Custom.
