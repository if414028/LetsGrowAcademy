# Metode pembayaran

Subscription, pembayaran kelas/event, dan Grow Ads memakai daftar metode aktif yang sama melalui `GatewayPricing`. Konfigurasi berada di `config/subscription.php` dan dapat diubah dengan `SUBSCRIPTION_PAYMENT_METHODS` untuk ketiga fitur tersebut.

## Metode aktif

Dashboard Midtrans Production menampilkan delapan metode aktif pada 17 Desember 2026.

| Metode | Kode konfigurasi |
| --- | --- |
| CIMB Niaga Virtual Account | `cimb_va` |
| BNI Virtual Account | `bni_va` |
| BRI Virtual Account | `bri_va` |
| Mandiri Bill Payment | `echannel` |
| PermataBank Virtual Account | `permata_va` |
| BSI Virtual Account | `bsi_va` |
| GoPay Dynamic QRIS | `gopay_qris` |
| GoPay | `gopay` |

Metode lain dalam katalog dapat ditawarkan setelah disetujui di dashboard dan ditambahkan ke konfigurasi aplikasi.

## Perilaku checkout

- Subscription dan event memvalidasi pilihan pelanggan sebelum membuat tagihan. GoPay membuka aplikasi melalui `deeplink`. GoPay Dynamic QRIS memakai kanal Snap `gopay` dengan `uiMode: qr`. Academy menanggung biaya QRIS dan PPN atas biaya tersebut.
- Grow Ads memakai kanal Snap `gopay` sekali untuk kedua metode. Dengan keduanya aktif, Snap memakai mode `auto` dan menentukan tampilan GoPay atau QRIS berdasarkan perangkat. Daftar kanal dikirim saat membuat transaksi dan saat membuka popup. Konfigurasi kosong menghentikan pembuatan transaksi baru.
- Snapshot tagihan subscription dan event yang sudah dibuat dipakai saat pelanggan melanjutkan pembayaran.

Parameter checkout mengikuti [referensi request Snap](https://docs.midtrans.com/reference/request-body-json-parameter) dan [referensi Snap JS](https://docs.midtrans.com/reference/snap-js). Mode GoPay dijelaskan pada [panduan fitur checkout](https://docs.midtrans.com/docs/snap-advanced-feature).

## Bahasa UI

UI aplikasi menggunakan nama metode, rincian biaya, dan tindakan seperti **Bayar Sekarang**, **Lanjutkan pembayaran**, serta **Cek status pembayaran**. Nama gateway tidak ditampilkan dalam instruksi, tombol, status, atau pesan kesalahan, termasuk halaman Admin. URL script, identifier integrasi, webhook, dan log tetap memakai nama teknis yang diperlukan. Tampilan popup yang disediakan pihak gateway tetap mengikuti kemampuan serta pengaturannya sendiri.

Penerapan skill `ui-ux-pro-max` berfokus pada pilihan yang tersedia, label jelas, serta feedback saat pembayaran dibuka. Prinsip Apple diterapkan pada penulisan dan aksesibilitas web: `writing.md › Getting started`, “Be clear”; `writing.md › Best practices`, “Be action oriented”; `buttons.md › Content`, “Ensure that each button clearly communicates its purpose.” Navigasi native Apple tidak diterapkan pada aplikasi web.

## Deploy Production

1. Jika database target pernah dipakai untuk checkout Sandbox, selesaikan atau rekonsiliasi transaksi Sandbox yang masih pending sebelum cutover. Token Snap dan pengecekan status terikat ke environment tempat order dibuat.
2. Siapkan konfigurasi di server produksi. Isi `MIDTRANS_CLIENT_KEY`, `MIDTRANS_SERVER_KEY`, dan `MIDTRANS_SIGNATURE_SECRET_KEY` dari **Settings → Access Keys** pada merchant Production melalui penyimpanan konfigurasi server. Aplikasi memakai Server Key untuk API dan Signature Secret Key untuk memverifikasi webhook. Gunakan nilai berikut untuk domain publik aplikasi. [Dokumentasi Access Keys](https://docs.midtrans.com/docs/access-keys)

   ```dotenv
   APP_URL=https://letsgrowacademy.id
   MIDTRANS_IS_PRODUCTION=true
   MIDTRANS_FINISH_URL="${APP_URL}/subscription/payment-finish"
   SUBSCRIPTION_PAYMENT_METHODS=cimb_va,bni_va,bri_va,echannel,permata_va,bsi_va,gopay_qris,gopay
   ```

3. Deploy versi yang memuat ketiga alur pembayaran, jalankan `php artisan migrate --force`, `php artisan config:cache`, dan `npm run build`. Periksa bahwa `php artisan route:list --path=payments/midtrans/notification` menampilkan route `POST`.
4. Di Midtrans Production, buka **Settings → Payment → Notification URL** dan simpan `https://letsgrowacademy.id/payments/midtrans/notification` pada **Payment notification URL** setelah endpoint tersedia tanpa redirect. Verifikasi dengan notifikasi uji dari dashboard. Endpoint mengembalikan HTTP `200` untuk notifikasi uji yang bertanda tangan valid. [Panduan webhook Midtrans](https://docs.midtrans.com/docs/https-notification-webhooks)
5. Periksa pilihan metode pada Subscription, event, dan Grow Ads. Untuk verifikasi pembayaran end-to-end, pastikan order, nominal, dan status terverifikasi di aplikasi setelah settlement uji yang disetujui.

Tes otomatis memakai mock API dan mencakup metode aktif, penolakan metode nonaktif, daftar kanal Grow Ads, snapshot tagihan, serta callback dan webhook.
