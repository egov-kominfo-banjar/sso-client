# SSO Client Banjar Kabupaten

Package Laravel untuk integrasi Single Sign-On (SSO) dengan server SSO Banjar Kabupaten (`sso.banjarkab.go.id`).

## Fitur

- Login via SSO server Banjar Kabupaten
- Auto-resolve user berdasarkan tipe (ASN/NIP, Masyarakat/NIK, Perusahaan/NIB)
- Migration otomatis menambahkan field `nik`, `nip`, `email` ke tabel `users` (jika belum ada)
- Sinkronisasi data user dari SSO ke lokal
- Konfigurasi fleksibel via `.env`
- Health check endpoint
- Support Laravel 10, 11, dan 12

## Instalasi

### 1. Tambahkan Package ke Project

Tambahkan repository GitHub di `composer.json` project Laravel Anda:

```json
{
    "repositories": [
        {
            "type": "vcs",
            "url": "https://github.com/egov-kominfo-banjar/sso-client.git"
        }
    ]
}
```

Lalu jalankan:

```bash
composer require banjarkab/sso-client:@dev
```

> **Catatan:** Jika repository bersifat **private**, pastikan Anda sudah mengkonfigurasi
> GitHub token di Composer. Lihat bagian [Repository Private](#repository-private) di bawah.

### 2. Publish Config

```bash
php artisan vendor:publish --tag=sso-config
```

### 3. Jalankan Migration

```bash
php artisan migrate
```

Migration akan menambahkan kolom berikut ke tabel `users` (hanya jika belum ada):
- `nik` — Nomor Induk Kependudukan (varchar 16, nullable, unique)
- `nip` — Nomor Induk Pegawai (varchar 18, nullable, unique)
- `email` — Alamat email (jika belum ada)

### 4. Konfigurasi `.env`

```env
SSO_ENABLED=true
SSO_SERVER_URL=https://sso.banjarkab.go.id
SSO_CLIENT_ID=your-client-id
SSO_CLIENT_SECRET=your-client-secret
SSO_REDIRECT_URI=https://yourdomain.banjarkab.go.id/auth/sso/callback
SSO_REDIRECT_AFTER_LOGIN=/dashboard
SSO_ADMIN_STRATEGY=first
SSO_LOGIN_ROUTE=login
SSO_DASHBOARD_ROUTE=dashboard
```

## Konfigurasi

| Variable | Default | Deskripsi |
|---|---|---|
| `SSO_ENABLED` | `true` | Aktifkan/nonaktifkan SSO |
| `SSO_SERVER_URL` | `https://sso.banjarkab.go.id` | URL server SSO |
| `SSO_CLIENT_ID` | — | Client ID dari admin SSO |
| `SSO_CLIENT_SECRET` | — | Client Secret dari admin SSO |
| `SSO_REDIRECT_URI` | `https://subdomain.banjarkab.go.id/auth/sso/callback` | Callback URL |
| `SSO_REDIRECT_AFTER_LOGIN` | `/dashboard` | Redirect setelah login |
| `SSO_USER_MODEL` | `App\Models\User` | Model User |
| `SSO_ROUTE_PREFIX` | `auth/sso` | Prefix route SSO |
| `SSO_ADMIN_STRATEGY` | `first` | Strategi admin: `role`, `first`, `disabled` |
| `SSO_LOGIN_ROUTE` | `login` | Nama route login |
| `SSO_DASHBOARD_ROUTE` | `dashboard` | Nama route dashboard |

## Routes

Package mendaftarkan route berikut secara otomatis:

| Method | URI | Name | Deskripsi |
|---|---|---|---|
| GET | `/auth/sso` | `sso.login` | Redirect ke halaman login SSO |
| GET | `/auth/sso/callback` | `sso.callback` | Callback dari SSO server |
| POST | `/auth/sso/logout` | `sso.logout` | Logout dari SSO |
| GET | `/api/sso/health` | `sso.health` | Health check endpoint |

## Penggunaan

### Tombol Login SSO di Blade

```html
<a href="{{ route('sso.login') }}" class="btn btn-primary">
    Login dengan SSO Banjar
</a>
```

### Tombol Logout

```html
<form method="POST" action="{{ route('sso.logout') }}">
    @csrf
    <button type="submit">Logout</button>
</form>
```

### Admin Strategy

- **`first`** — Login sebagai user pertama di database (untuk development)
- **`role`** — Cari user dengan role `admin` (membutuhkan `spatie/laravel-permission`)
- **`disabled`** — Tidak melakukan auto-login admin

## Alur SSO

```
1. User klik "Login SSO" → GET /auth/sso
2. Redirect ke SSO Server → sso.banjarkab.go.id/sso-login?redirect_uri=...
3. User login di SSO Server
4. SSO Server redirect → /auth/sso/callback?sso_token=xxx
5. Package verifikasi token ke SSO Server API
6. Cari user lokal berdasarkan NIP/NIK/NIB/Email
7. Login user & redirect ke dashboard
```

## Publish Migration (Opsional)

Jika ingin memodifikasi migration sebelum dijalankan:

```bash
php artisan vendor:publish --tag=sso-migrations
```

## Repository Private

Jika repository `egov-kominfo-banjar/sso-client` bersifat **private**, Anda perlu mengkonfigurasi GitHub token agar Composer bisa mengaksesnya.

### Cara 1: GitHub Personal Access Token (PAT)

```bash
composer config --global github-oauth.github.com ghp_YOUR_PERSONAL_ACCESS_TOKEN
```

### Cara 2: Auth di `auth.json` project

Buat file `auth.json` di root project Laravel (jangan commit ke git):

```json
{
    "github-oauth": {
        "github.com": "ghp_YOUR_PERSONAL_ACCESS_TOKEN"
    }
}
```

Tambahkan `auth.json` ke `.gitignore`:

```
auth.json
```

### Cara 3: Deploy Key (untuk CI/CD)

Gunakan SSH deploy key di repository dan ubah URL menjadi SSH:

```json
{
    "repositories": [
        {
            "type": "vcs",
            "url": "git@github.com:egov-kominfo-banjar/sso-client.git"
        }
    ]
}
```

## Upload ke GitHub

```bash
cd packages/banjar-sso-client
git init
git remote add origin https://github.com/egov-kominfo-banjar/sso-client.git
git add .
git commit -m "Initial commit: SSO Client Package Banjar Kabupaten"
git branch -M main
git push -u origin main

# Buat tag versi (opsional, recommended)
git tag v1.0.0
git push --tags
```

Setelah ada tag, project lain bisa install versi spesifik:

```bash
composer require banjarkab/sso-client:^1.0
```

## Lisensi

MIT License
