# Role Kit

Template PHP untuk login, logout, akses multi-role dan middleware. API JSON dan panel Blade menggunakan policy yang sama. Tambah role dari panel tanpa membuat middleware, migration, enum atau dashboard baru.

## Mulai di lokal

Gunakan PHP 8.3+, Composer, dan pdo_sqlite. Untuk checkout baru dengan database kosong, jalankan perintah berikut.

```sh
composer install
cp -n .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
php artisan serve
```

Buka [login](http://127.0.0.1:8000/login). Blade menggunakan cookie sesi dan CSRF. Aset tersedia langsung di `public/app.css`. Tidak ada langkah npm.

Akun demo hanya untuk lingkungan lokal atau tes. Kata sandinya `demo-local-123`. Seeder melewati email yang sudah ada.

| Email | Role | Contoh akses |
| --- | --- | --- |
| admin@example.test | admin | Kelola role, izin, akun dan laporan |
| user@example.test | user | Dashboard dan profil sendiri |
| role-1@example.test | role-1 | Baca laporan |
| role-2@example.test | role-2 | Unduh CSV |
| multi@example.test | role-1 dan role-2 | Baca dan unduh |

Untuk upgrade dari versi lama, cadangkan database lalu jalankan `php artisan migrate` pada koneksi yang tepat. Pertahankan APP_KEY. Migrasi memindahkan nilai `users.role` ke `role_user` sebelum menghapus kolom enum. Akun `other` mempertahankan role tanpa izin tambahan. Rollback menolak penugasan yang tidak bisa diwakili skema lama. Simpan ekspor JSON sebelum rollback karena skema lama tidak menyimpan definisi izin.

## Coba API tanpa browser

Contoh memakai shell dan PHP untuk mengambil token dari respons. Kirim `Content-Type: application/json` untuk body JSON. Bearer berlaku delapan jam. Logout hanya mencabut token yang dikirim.

```sh
BASE=http://127.0.0.1:8000/api/v1
TOKEN=$(curl -fsS "$BASE/login" -H 'Content-Type: application/json' \
  -d '{"email":"multi@example.test","password":"demo-local-123"}' \
  | php -r 'echo json_decode(stream_get_contents(STDIN), true, flags: JSON_THROW_ON_ERROR)["data"]["token"];')
curl -i -H "Authorization: Bearer $TOKEN" "$BASE/me"
curl -i -H "Authorization: Bearer $TOKEN" "$BASE/reports"
curl -i -H "Authorization: Bearer $TOKEN" "$BASE/reports/export"
curl -i -H "Authorization: Bearer $TOKEN" "$BASE/roles"  # 403
curl -i -X POST -H "Authorization: Bearer $TOKEN" "$BASE/logout"  # 204
curl -i -H "Authorization: Bearer $TOKEN" "$BASE/me"  # 401
```

Semua path di bawah relatif terhadap `/api/v1`. Respons sukses memakai `data` kecuali unduhan dan respons 204. Kesalahan memakai `message`. Login gagal atau token invalid menghasilkan 401, izin kurang 403, data tidak ditemukan 404, konflik 409 dan input invalid 422.

| Metode dan path | Izin | Input atau hasil |
| --- | --- | --- |
| POST /register | Publik | name, email, password, password_confirmation. Selalu mendapat user. |
| POST /login | Publik | email dan password menghasilkan token, token_type, expires_at |
| GET /me | Login | Identitas, roles dan permissions |
| POST /logout | Login | 204 |
| GET /reports | reports.read | Data contoh JSON |
| GET /reports/export | reports.export | File contoh CSV |
| GET /roles | access.manage | Semua role dan katalog izin |
| POST /roles | access.manage | code, name, permissions[] |
| PUT /roles/{code} | access.manage | name dan permissions[] mengganti nilai lama |
| DELETE /roles/{code} | access.manage | Hanya role bebas yang tidak dilindungi |
| GET /roles/export | access.manage | Dokumen role versi 1 |
| POST /roles/import | access.manage | Isi file JSON langsung, maksimum 1 MiB |
| GET /users | users.read | q dan page opsional, 20 akun per halaman |
| GET /users/{id} | users.read | Akun dan kode role |
| PATCH /users/{id} | users.update | name, email dan password opsional untuk mengganti sandi |
| PUT /users/{id}/roles | access.manage | `{"roles":["role-1","role-2"]}` mengganti seluruh penugasan. `[]` mencabut semua. |
| DELETE /users/{id} | users.delete | Hapus akun dan token |

## Menambah role dan izin

1. Login admin, buka **Kelola role → Tambah role**. Gunakan kode `reviewer`, nama Reviewer dan izin `reports.read`.
2. Buka **Pasang role ke akun**, pilih akun, centang Reviewer dan simpan. Lihat `GET /me` dengan token akun itu. Perubahan berlaku pada permintaan berikutnya.
3. Untuk menambah operasi baru, tambahkan kunci dan label di [katalog izin](contracts/permissions.json). Pasang middleware pada operasi di [rute bersama](routes/access.php), lalu centang izin di panel. Untuk operasi sensitif, periksa juga izin dan target dalam use case sebelum menulis data.

```php
Route::get('invoices', InvoiceController::class)
    ->middleware('permission:invoices.read');
```

Gabungkan seluruh izin role akun. Bila middleware meminta beberapa izin, misalnya `permission:users.read,users.update`, semuanya wajib tersedia. Izin kosong dan tidak dikenal ditolak. Admin memakai daftar izin eksplisit. Berikan `access.manage` hanya kepada pengelola tepercaya karena izin ini bisa memberikan semua role, termasuk admin. Role pengelola juga harus memiliki `users.read`.

Role `admin` dan `user` dilindungi karena dipakai untuk pemulihan akses dan pendaftaran publik. Tidak boleh mencabut admin terakhir. Role publik tidak boleh mengelola akun atau akses. Lepaskan role lain dari semua akun sebelum menghapusnya.

## Portabilitas dan batas komponen

- [Core](app/Core) berisi policy, validasi role dan dokumen. [Application](app/Application) mengatur use case dan transaksi lewat [Ports](app/Ports). Ketiganya PHP murni.
- [Adapters/In](app/Adapters/In) menangani HTTP, autentikasi web dan pemetaan respons. [Adapters/Out](app/Adapters/Out) menghubungkan database dan token Sanctum. [Provider](app/Providers/AppServiceProvider.php) menyambungkan implementasi.
- Ekspor hanya membawa `version` dan `roles`. Kode role diawali huruf kecil, diikuti huruf kecil, angka, tanda minus atau garis bawah, maksimal 64 karakter. Impor memperbarui berdasarkan kode dalam satu transaksi. Kode lain dan penugasan akun tidak berubah. Akun, password, token dan sesi tidak ikut diekspor.
- Untuk pindah bahasa, gunakan [contoh dokumen](contracts/roles.v1.json), katalog izin dan [kasus keputusan](contracts/access-cases.v1.json) yang sama. Implementasikan union izin, pemeriksaan semua izin wajib dan adapter autentikasi serta penyimpanan di bahasa tujuan. Kode PHP tetap perlu ditulis ulang.
- `composer test` memeriksa batas dependensi dan menjalankan tes Pest di SQLite memori. `php scripts/check-boundaries.php` dapat dijalankan tanpa Laravel.
