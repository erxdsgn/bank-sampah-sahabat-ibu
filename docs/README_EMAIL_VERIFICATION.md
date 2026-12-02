# Troubleshooting: SMTP Gmail dan Email Verification Laravel

## 1. Deskripsi Permasalahan

Pada pengembangan aplikasi Bank Sampah Gemi, ditemukan beberapa kendala pada proses pengiriman dan verifikasi email pengguna.

Permasalahan yang terjadi:

1. Laravel gagal terhubung dengan SMTP Gmail.
2. Email berhasil dikirim, tetapi tautan konfirmasi mengarah ke `localhost`.
3. Ketika tautan konfirmasi diarahkan ke domain Ngrok, muncul pesan `Invalid Signature`.
4. Pengguna tidak dapat menyelesaikan proses verifikasi email melalui browser.

Dokumentasi ini menjelaskan konfigurasi dan solusi yang diterapkan agar proses pengiriman serta verifikasi email dapat berjalan pada lingkungan pengembangan lokal.

---

## 2. Permasalahan 1: SMTP Gmail Gagal Terhubung

### Gejala

Ketika melakukan pengujian pengiriman email melalui Laravel Tinker, muncul error:

```text
Symfony\Component\Mailer\Exception\TransportException

Connection could not be established with host
"ssl://smtp.gmail.com:587".

SSL operation failed: wrong version number
```

### Penyebab

Konfigurasi enkripsi SSL tidak sesuai dengan port SMTP yang digunakan.

Gmail menggunakan:
- Port 465 untuk SSL.
- Port 587 untuk STARTTLS/TLS.

Pada kasus ini, port yang digunakan adalah 587, tetapi koneksi dipaksa menggunakan SSL.

### Solusi

Buka file `.env` Laravel dan sesuaikan konfigurasi SMTP Gmail:

```env
MAIL_MAILER=smtp
MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_USERNAME=EMAIL_PENGIRIM@gmail.com
MAIL_PASSWORD=APP_PASSWORD_GMAIL
MAIL_ENCRYPTION=tls
MAIL_SCHEME=null

MAIL_FROM_ADDRESS=EMAIL_PENGIRIM@gmail.com
MAIL_FROM_NAME="Bank Sampah Sahabat Ibu"
```

**Catatan:**
- `MAIL_USERNAME` merupakan akun Gmail yang digunakan untuk mengirim email.
- `MAIL_PASSWORD` menggunakan Google App Password, bukan password login Gmail biasa.
- Email penerima dapat menggunakan alamat Gmail yang berbeda.
- Jangan mengunggah App Password ke repository publik.

Jika konfigurasi `config/mail.php` masih menggunakan scheme SSL secara langsung, sesuaikan agar membaca konfigurasi dari `.env`.

Contoh:

```php
'scheme' => env('MAIL_SCHEME'),
```

Kemudian bersihkan cache konfigurasi:

```bash
php artisan optimize:clear
```

### Pengujian SMTP

Lakukan pengujian menggunakan Laravel Tinker:

```bash
php artisan tinker
```

Kemudian:

```php
Mail::raw('Tes email dari Bank Sampah Gemi', function ($message) {
    $message->to('EMAIL_PENERIMA@gmail.com')
            ->subject('Tes SMTP Gemi');
});
```

Jika tidak muncul error dan email diterima, konfigurasi SMTP berhasil.

---

## 3. Permasalahan 2: Tautan Verifikasi Mengarah ke Localhost

### Gejala

Email verifikasi berhasil dikirim dan diterima oleh Gmail.

Namun, ketika tombol konfirmasi diklik, browser membuka alamat seperti:

```text
http://localhost:8000/api/email/verify/...
```

Kemudian Chrome menampilkan:

```text
This site can't be reached
```

### Penyebab

Project Laravel masih berjalan secara lokal menggunakan:

```bash
php artisan serve
```

Server hanya dapat diakses melalui komputer lokal. Sementara itu, ketika penerima mengeklik tautan email, browser perlu mengakses server Laravel melalui alamat yang dapat dijangkau.

### Solusi: Menggunakan Ngrok

Ngrok digunakan untuk membuat tunnel agar server Laravel lokal dapat diakses melalui alamat HTTPS publik sementara.

#### A. Instalasi Ngrok

Instalasi pada Linux Mint:

```bash
curl -s https://ngrok-agent.s3.amazonaws.com/ngrok.asc | \
sudo tee /etc/apt/trusted.gpg.d/ngrok.asc >/dev/null
```

Tambahkan repository:

```bash
echo "deb https://ngrok-agent.s3.amazonaws.com buster main" | \
sudo tee /etc/apt/sources.list.d/ngrok.list
```

Instal Ngrok:

```bash
sudo apt update
sudo apt install ngrok
```

Periksa instalasi:

```bash
ngrok version
```

#### B. Hubungkan akun Ngrok

Dapatkan Authtoken melalui dashboard Ngrok.

Kemudian jalankan:

```bash
ngrok config add-authtoken TOKEN_NGROK
```

Jangan membagikan Authtoken kepada orang lain.

#### C. Jalankan Laravel dan Ngrok

Terminal pertama:

```bash
php artisan serve
```

Server Laravel berjalan pada:

```text
http://127.0.0.1:8000
```

Terminal kedua:

```bash
ngrok http 8000
```

Ngrok akan menghasilkan alamat publik HTTPS, misalnya:

```text
https://domain-ngrok.ngrok-free.dev
```

#### D. Sesuaikan APP_URL

Buka file `.env` Laravel:

```env
APP_URL=https://domain-ngrok.ngrok-free.dev
```

Gunakan alamat HTTPS yang benar-benar diberikan oleh Ngrok.

Kemudian jalankan:

```bash
php artisan optimize:clear
```

---

## 4. Permasalahan 3: Invalid Signature

### Gejala

Setelah domain Ngrok diterapkan, tautan verifikasi email sudah mengarah ke alamat HTTPS Ngrok.

Namun, ketika tombol konfirmasi diklik, Laravel menampilkan:

```text
Invalid Signature
```

### Penyebab

Laravel menggunakan signed URL untuk melindungi tautan verifikasi email.

Pada lingkungan pengembangan yang menggunakan reverse proxy seperti Ngrok, informasi host dan protokol yang diterima Laravel dapat berbeda dari informasi ketika URL dibuat.

Perbedaan tersebut dapat menyebabkan validasi signature gagal.

### Solusi 1: Menyesuaikan URL Verifikasi

Pada `AuthController.php`, proses pengiriman email menggunakan fungsi:

```php
private function sendConfirmationLink(User $user): void
{
    URL::forceRootUrl(config('app.url'));
    URL::forceScheme('https');

    $verifyUrl = URL::temporarySignedRoute(
        'verification.verify.link',
        now()->addMinutes(60),
        [
            'id'   => $user->getKey(),
            'hash' => sha1($user->getEmailForVerification()),
        ]
    );

    Mail::to($user->email)->send(
        new ConfirmEmailMail($user->username, $verifyUrl)
    );
}
```

Penjelasan:

- `URL::forceRootUrl()` memaksa Laravel menggunakan URL aplikasi dari konfigurasi `APP_URL`.
- `URL::forceScheme('https')` memastikan URL menggunakan protokol HTTPS.
- `URL::temporarySignedRoute()` menghasilkan URL bertanda tangan yang memiliki batas waktu 60 menit.
- `sha1()` menghasilkan hash dari email pengguna untuk validasi identitas email.

### Solusi 2: Mengatur Trusted Proxies

Buka file:

```text
bootstrap/app.php
```

Tambahkan konfigurasi Trusted Proxies pada bagian `withMiddleware()`:

```php
->withMiddleware(function (Middleware $middleware): void {

    $middleware->trustProxies(
        at: '*',
        headers: Request::HEADER_X_FORWARDED_FOR |
                 Request::HEADER_X_FORWARDED_HOST |
                 Request::HEADER_X_FORWARDED_PORT |
                 Request::HEADER_X_FORWARDED_PROTO
    );

    $middleware->web(append: [
        SetAppLanguage::class,
    ]);

})
```

Konfigurasi tersebut membuat Laravel mempercayai informasi forwarded header dari proxy, termasuk host dan protokol HTTPS.

**Catatan keamanan:** Pengaturan `at: '*'` digunakan dalam lingkungan pengembangan melalui Ngrok. Untuk deployment produksi, batasi trusted proxies hanya pada proxy yang benar-benar dipercaya.

Setelah konfigurasi selesai, jalankan:

```bash
php artisan optimize:clear
```

---

## 5. Route Verifikasi Email

Route verifikasi yang digunakan pada aplikasi:

```php
Route::get('/email/verify/{id}/{hash}', [
    AuthController::class,
    'verifyEmailLink'
])
->middleware(['signed'])
->name('verification.verify.link');
```

Pada implementasi proyek, route tersebut terdaftar sebagai:

```text
GET|HEAD api/email/verify/{id}/{hash}

verification.verify.link
Api\AuthController@verifyEmailLink
```

Middleware yang digunakan:

```text
api
Illuminate\Routing\Middleware\ValidateSignature
```

### Fungsi verifyEmailLink()

Fungsi ini bertanggung jawab untuk memvalidasi tautan dan memperbarui status verifikasi email.

```php
public function verifyEmailLink(Request $request, $id, $hash)
{
    $user = User::findOrFail($id);

    if (!hash_equals(
        sha1($user->getEmailForVerification()),
        (string) $hash
    )) {
        return response('Link konfirmasi tidak valid.', 403);
    }

    if (is_null($user->email_verified_at)) {
        $user->forceFill([
            'email_verified_at' => now(),
        ])->save();
    }

    return response()->view('emails.verified-success', [
        'appName' => 'Bank Sampah Gemi',
    ]);
}
```

Penjelasan:

1. Laravel mencari pengguna berdasarkan ID.
2. Hash email pengguna dibandingkan dengan hash yang terdapat pada URL.
3. Jika hash tidak cocok, sistem mengembalikan respons 403.
4. Jika email belum terverifikasi, kolom `email_verified_at` diperbarui.
5. Pengguna diarahkan ke halaman sukses verifikasi.

---

## 6. Alur Kerja Email Verification

Alur verifikasi email pada Bank Sampah Gemi:

1. Pengguna melakukan registrasi melalui aplikasi Flutter.
2. Flutter mengirimkan data registrasi ke Laravel API.
3. Laravel menyimpan data pengguna ke database.
4. Laravel memanggil fungsi `sendConfirmationLink()`.
5. Laravel membuat signed URL menggunakan domain Ngrok.
6. Laravel mengirim email melalui SMTP Gmail.
7. Pengguna menerima email verifikasi.
8. Pengguna mengeklik tombol konfirmasi.
9. Browser membuka endpoint verifikasi Laravel melalui Ngrok.
10. Laravel memvalidasi signature dan hash email.
11. Kolom `email_verified_at` diperbarui.
12. Sistem menampilkan halaman sukses verifikasi.

---

## 7. Checklist Pengujian

Sebelum melakukan pengujian registrasi, pastikan:

- [ ] Konfigurasi SMTP Gmail sudah benar.
- [ ] Google App Password sudah diatur.
- [ ] Laravel berjalan menggunakan `php artisan serve`.
- [ ] Ngrok berjalan menggunakan `ngrok http 8000`.
- [ ] APP_URL menggunakan domain Ngrok aktif.
- [ ] Trusted Proxies sudah dikonfigurasi.
- [ ] Cache Laravel sudah dibersihkan.
- [ ] URL email menggunakan HTTPS Ngrok.
- [ ] Parameter `expires` dan `signature` tersedia.
- [ ] Email berhasil diverifikasi.
- [ ] Kolom `email_verified_at` terisi.

## 8. Catatan Pengembangan

- Ngrok Free menggunakan alamat publik sementara yang dapat berubah ketika tunnel dimulai ulang.
- Jika alamat Ngrok berubah, perbarui `APP_URL` pada `.env`.
- Email verifikasi yang sudah dikirim sebelumnya tetap menggunakan URL lama.
- Untuk pengujian, gunakan email verifikasi baru setelah konfigurasi diperbarui.
- Terminal Laravel dan Ngrok harus tetap aktif selama proses pengujian.
- Pada lingkungan produksi, gunakan domain dan hosting yang dapat diakses secara publik.

---

**Status:** Berhasil diperbaiki dan diuji pada lingkungan pengembangan lokal.
