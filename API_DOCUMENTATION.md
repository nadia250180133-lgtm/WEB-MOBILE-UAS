# Dokumentasi REST API — LET'S PAY x WEB MOBILE UAS

Backend Laravel (`WEB MOBILE UAS`) bertindak sebagai pengelola database MySQL (`lets_pay`) dan penyedia REST API JSON (Laravel Sanctum Bearer Token) untuk aplikasi mobile Flutter `LET'S PAY`.

## Konfigurasi Server

1. Pastikan MySQL (XAMPP) aktif dan database `lets_pay` sudah tersedia.
2. Jalankan migrasi:
   ```bash
   php artisan migrate
   ```
3. Jalankan server API:
   ```bash
   php artisan serve --host=0.0.0.0 --port=8000
   ```
4. Konfigurasi base URL Flutter berada di `lib/core/api_config.dart`:
   - Android Emulator: `http://10.0.2.2:8000/api`
   - Web / Windows Desktop: `http://127.0.0.1:8000/api`
   - HP Fisik (WiFi sama): `flutter run --dart-define=API_BASE_URL=http://<IP_LAPTOP>:8000/api`

## Daftar Endpoint

| Method | Endpoint | Auth | Keterangan |
| :--- | :--- | :--- | :--- |
| `GET` | `/api/health` | Public | Cek status server |
| `POST` | `/api/auth/register` | Public | Registrasi akun baru (`name`, `nik`, `email`, `phone`, `password`, `pin`) |
| `POST` | `/api/auth/login` | Public | Login dengan Email / No HP / Nama (`identifier`, `password`) |
| `POST` | `/api/auth/logout` | Bearer | Hapus token sesi aktif |
| `GET` | `/api/profile` / `/api/auth/me` | Bearer | Ambil profil & saldo live user login |
| `PUT` | `/api/profile` / `/api/auth/profile` | Bearer | Perbarui `name`, `nik`, `email`, `phone` |
| `GET` | `/api/balance` | Bearer | Ambil saldo terbaru dari database |
| `GET` | `/api/accounts/lookup?accountNumber=...` | Bearer | Cek nama penerima Transfer Sesama LET'S PAY |
| `POST` | `/api/auth/verify-pin` | Bearer | Verifikasi PIN transaksi di server |
| `PUT` | `/api/auth/pin` | Bearer | Ubah PIN transaksi |
| `PUT` | `/api/auth/password` | Bearer | Ubah kata sandi |
| `PUT` | `/api/auth/settings` | Bearer | Sinkronisasi toggle pengaturan |
| `GET` | `/api/transactions` | Bearer | Riwayat transaksi milik user login |
| `GET` | `/api/transactions/{id}` | Bearer | Detail transaksi (hanya pemilik / admin) |
| `POST` | `/api/transactions/transfer` | Bearer | Transfer Sesama (otomatis kredit penerima) & Transfer Bank |
| `POST` | `/api/transactions/topup` | Bearer | Top Up E-Wallet (`debit`) atau Top Up Saldo (`credit`) |
| `POST` | `/api/transactions/virtual-account` | Bearer | Pembayaran Virtual Account |
| `POST` | `/api/transactions/pulsa-data` | Bearer | Pembelian Pulsa & Paket Data |
| `POST` | `/api/transactions/pln` | Bearer | Pembayaran PLN (Token Listrik menghasilkan token 20 digit di `details.tokenNumber`, Tagihan Listrik menyimpan `billingPeriod`) |
| `POST` | `/api/transactions/bpjs` | Bearer | Pembayaran BPJS Kesehatan |
| `POST` | `/api/transactions` | Bearer | Endpoint generik transaksi (QRIS & lainnya) |
| `GET` | `/api/notifications` | Bearer | Ambil notifikasi transaksi, promo, dan sholat |

## Keamanan & Konsistensi Data

- Password di-hash menggunakan Bcrypt (`Hash::make`) dan tidak pernah dikembalikan melalui API.
- PIN tidak pernah dikembalikan melalui API dan diverifikasi di server menggunakan `hash_equals`.
- Seluruh perubahan saldo menggunakan `DB::transaction` dengan `lockForUpdate()`.
- Transaksi ganda dicegah dengan idempotency key (`transactionNumber` / header `Idempotency-Key`).
- Collection Postman siap impor tersedia di `postman/collections/lets_pay_api.postman_collection.json`.
