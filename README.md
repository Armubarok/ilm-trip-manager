# ILM Tours Trip Management

Plugin WordPress untuk mengelola paket perjalanan (*Trip Packages*), destinasi, hotel, galeri, registrasi, dan pencatatan pembayaran untuk ILM Tours. Plugin ini dirancang sebagai pengganti arsitektur ACF + Fluent Forms dengan struktur native WordPress dan kompatibilitas Elementor.

## Fitur Utama

- **Custom Post Types (CPT) Native** — Mengelola `trip-packages`, `destination`, dan `hotel` langsung dari dashboard admin WordPress.
- **Database Meta & Pembayaran Custom** — Tabel khusus `{prefix}ilm_payment_entries` untuk menyimpan permintaan/entri pembayaran secara terstruktur.
- **Lapisan Kompatibilitas ACF** — `class-ilm-acf-compat.php` menjaga agar layout Elementor yang sebelumnya mengandalkan field ACF tetap berjalan.
- **Galeri Admin** — Pengelolaan galeri media perjalanan langsung melalui panel admin plugin.
- **Email Notifikasi** — Utilitas pengiriman email untuk alur registrasi/pembayaran.
- **Alat Migrasi** — Kelas `tools/class-ilm-migration.php` untuk membantu migrasi data lama ke struktur baru.

## Struktur Folder

```text
ilm-trip-manager/
├── ilm-trip-manager.php            # Entry point, autoloader PSR-like, dan hook aktivasi
├── admin/
│   ├── class-ilm-admin.php         # Menu & halaman pengaturan admin
│   ├── class-ilm-gallery-admin.php # Antarmuka pengelolaan galeri
│   └── class-ilm-payment-entries-list.php # Tabel daftar entri pembayaran
├── frontend/
│   └── class-ilm-shortcodes.php    # Shortcode form registrasi & pembayaran
├── includes/
│   ├── class-ilm-acf-compat.php    # Kompatibilitas field untuk Elementor
│   ├── class-ilm-core.php          # Bootstrap & inisialisasi hook plugin
│   ├── class-ilm-cpt.php           # Registrasi CPT (trip-packages, destination, hotel)
│   ├── class-ilm-db.php            # Pembuatan & query tabel database custom
│   ├── class-ilm-email.php         # Pengiriman email notifikasi
│   ├── class-ilm-gallery.php       # Logika data galeri
│   ├── class-ilm-meta.php          # Pengelolaan metadata custom
│   └── class-ilm-payment.php       # Logika pencatatan pembayaran
└── tools/
    └── class-ilm-migration.php     # Utilitas migrasi data
```

## Instalasi & Persyaratan

- WordPress dengan PHP 7.4+ (disarankan PHP 8.0+)

Langkah instalasi:
1. Upload folder `ilm-trip-manager` ke direktori `/wp-content/plugins/`.
2. Aktifkan plugin melalui menu **Plugins** di WordPress Admin.
3. Saat diaktifkan, plugin otomatis membuat tabel database yang dibutuhkan dan menjalankan `flush_rewrite_rules()`.

## Penggunaan

- **Trips, Destinations, Hotels** — Kelola melalui menu **ILM Tours** di dashboard WordPress Admin.
- **Pengaturan Pembayaran** — Atur tautan Stripe dan lokasi kantor melalui **ILM Tours → Settings**.
- **Dokumen Registrasi** — Upload file PDF registrasi global melalui **ILM Tours → Settings**.

### Shortcode

| Shortcode | Fungsi |
| --- | --- |
| `[ilm_registration_form]` | Menampilkan tombol/tautan formulir registrasi perjalanan |
| `[ilm_payment_form]` | Menampilkan formulir pilihan dan konfirmasi pembayaran |

### Kustomisasi Logo PayNow

URL logo PayNow pada form pembayaran tidak di-hardcode ke domain staging. Anda dapat mengaturnya melalui filter `ilm_trip_paynow_logo_url` di theme atau plugin kustom:

```php
add_filter( 'ilm_trip_paynow_logo_url', function () {
    return 'https://domain-anda.com/path/to/paynow-logo.png';
} );
```

## Catatan Keamanan

- Tidak ada credential API, tautan pembayaran produksi, atau data sensitif yang disimpan di repository ini.
- Seluruh konfigurasi sensitif (seperti tautan pembayaran Stripe dan alamat kantor) diisi melalui menu pengaturan WordPress Admin.
