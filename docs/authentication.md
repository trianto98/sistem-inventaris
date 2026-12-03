
# Authentication & Authorization

## 1. Overview

Sistem Inventaris menggunakan session-based authentication
dengan Laravel, PostgreSQL, Blade, Tailwind CSS, dan Vite.

Authentication menangani identitas pengguna, sedangkan
authorization mengatur hak akses berdasarkan role dan status akun.

## 2. User Roles

| Role | Tanggung Jawab |
|---|---|
| Superadmin | Administrasi dan pengelolaan sistem |
| Admin | Operasional inventaris dan persetujuan |
| User | Pengajuan peminjaman dan pengembalian |

Role tidak dapat ditentukan melalui registrasi publik.

## 3. Account Status

| Status | Keterangan |
|---|---|
| pending | Menunggu persetujuan Administrator |
| active | Memiliki akses sesuai role |
| rejected | Registrasi ditolak |
| inactive | Akses akun dinonaktifkan |

Hanya akun aktif yang dapat mengakses dashboard
dan fitur operasional yang dilindungi.

## 4. Registration Workflow

1. Guest mengisi formulir registrasi.
2. Sistem memvalidasi data pengguna.
3. Password disimpan menggunakan hashing.
4. Role ditetapkan sebagai user.
5. Status ditetapkan sebagai pending.
6. Administrator aktif menerima notifikasi.
7. Pengguna diarahkan ke halaman Account Status.

## 5. Account Approval

Admin dan Superadmin aktif dapat memproses registrasi
pengguna biasa yang berstatus pending.

Persetujuan mengubah status akun menjadi active.

Penolakan mengubah status akun menjadi rejected
dan membutuhkan alasan penolakan.

Proses approval menggunakan database transaction
dan row-level locking.

Setiap keputusan menghasilkan approval record,
database notification, dan activity log.

## 6. Authentication Routes

| Method | URI |
|---|---|
| GET | /login |
| POST | /login |
| GET | /register |
| POST | /register |
| GET | /account-status |
| POST | /logout |
| GET | /dashboard |
| GET | /admin/account-approvals |
| PATCH | /admin/account-approvals/{user} |

## 7. Middleware

- auth: memastikan pengguna telah login.
- guest: membatasi akses untuk pengguna yang belum login.
- active: memastikan akun berstatus active.
- role: memeriksa role yang diperbolehkan.
- no-cache: mencegah penyimpanan response sensitif.
- throttle: membatasi percobaan request tertentu.

## 8. Session Security

- Session driver: database.
- Session lifetime: 30 menit.
- Session encryption: enabled.
- Session serialization: JSON.
- HttpOnly cookie: enabled.
- SameSite cookie: lax.
- Session ID diperbarui setelah authentication.
- Session diinvalidasi ketika logout.
- CSRF token diperbarui ketika logout.

Production wajib menggunakan HTTPS dan Secure Cookie.

## 9. Login Security

Login menggunakan validasi kredensial dan rate limiting.

Email dinormalisasi sebelum proses authentication.

Pesan kesalahan login tidak membedakan antara
email yang tidak terdaftar dan password yang salah.

## 10. Password Policy

- Minimal 12 karakter.
- Maksimal 72 byte.
- Konfirmasi password diperlukan saat registrasi.
- Password disimpan menggunakan hashing.
- Password tidak boleh muncul dalam old input atau audit log.

## 11. Audit Trail

Aktivitas yang dicatat meliputi:

- superadmin_created
- registered
- login_success
- login_failed
- logout
- account_approved
- account_rejected

Password, session ID, dan CSRF token tidak disimpan
dalam activity log.

## 12. Superadmin Initialization

Gunakan Artisan command:

    php artisan app:create-superadmin

Password dimasukkan secara interaktif.

Jangan menyimpan credential Superadmin pada source code.

## 13. Automated Testing

Jalankan seluruh pengujian:

    php artisan test

Jalankan pengujian authentication:

    php artisan test --testsuite=Feature --filter=Auth

Database testing:

    inventaris_test

Database testing dipisahkan dari database development.

## 14. Frontend

Authentication menggunakan reusable Blade Components,
Tailwind CSS, Vite, dan JavaScript.

Halaman authentication:

- Login
- Registration
- Account Status
- Account Approval

Logo organisasi disimpan sebagai static public asset.

## 15. Production Security Checklist

- APP_ENV=production
- APP_DEBUG=false
- HTTPS enabled
- SESSION_SECURE_COOKIE=true
- Trusted proxy configuration verified
- Database credentials protected
- Application dependencies audited
- Database backup configured

## 16. Current Limitations

- Email verification belum diimplementasikan.
- Password reset belum diimplementasikan.
- Multi-factor authentication belum tersedia.
- Manajemen perubahan role belum tersedia.
- Notification Center belum tersedia.
- Concurrent approval testing dengan dua koneksi
  database secara bersamaan belum dilakukan.
- Production HTTPS dan deployment security
  akan diselesaikan pada tahap deployment.

