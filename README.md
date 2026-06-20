# Human Resource Analytics Dashboard

Project mata kuliah **Pemrograman Web Lanjut** untuk menganalisis risiko attrition karyawan dengan Laravel 13, MySQL, Chart.js, scheduler sync, dan fallback CSV.

**Universitas Dian Nusantara**  
**Kelompok 3 - Human Resource Analytics**

| Nama | NIM |
| --- | --- |
| Septian Dwi Saputra | 411232056 |
| Tiara Adisa Marcianda | 411232040 |
| Izatul Janah | 411232019 |

## Deskripsi

Dashboard ini membantu tim Human Resource membaca risiko karyawan keluar dari perusahaan.

Target utama:

```text
Attrition_Risk_Level
0 = Low Risk
1 = Medium Risk
2 = High Risk
```

Pada versi awal dashboard membaca CSV lokal. Pada versi pengembangan ini, sumber utama diubah menjadi **database MySQL server**. CSV tetap tersedia sebagai fallback/import awal, tetapi dashboard utama membaca data dari tabel `employees`.

Sistem mendukung sinkronisasi data HR dari:

- API HRIS atau JSON API.
- Google Sheets yang dipublish sebagai CSV.
- CSV online URL.
- External MySQL.
- CSV lokal fallback untuk import awal.

Tidak ada data palsu atau angka dummy yang dibuat oleh aplikasi.

## Fitur Utama

- Dashboard KPI: total karyawan, Low/Medium/High Risk, persentase High Risk, rata-rata income, jam kerja, satisfaction, dan work-life balance.
- Visualisasi Chart.js: distribusi risiko, High Risk per job role, workload, projects, satisfaction/WLB, usia, department risk, dan monthly sync trend.
- Server-side pagination dan filter data karyawan.
- Tabel prioritas karyawan High Risk dengan rekomendasi HR.
- Admin data source management.
- Sync log lengkap.
- Import CSV manual sebagai fallback.
- Export data karyawan dan High Risk dalam CSV kompatibel Excel.
- Print-friendly PDF summary.
- Artisan command `hr:sync` dan `hr:check-db`.
- Laravel Scheduler untuk sync otomatis 24 jam.
- Versi Netlify static demo tetap tersedia.

## Struktur Data

Migration utama:

- `employees`
- `hr_data_sources`
- `hr_sync_logs`

Kolom penting `employees`:

- `employee_id`, `full_name`, `age`, `gender`, `department`, `job_role`
- `monthly_income`, `monthly_work_hours`, `projects_count`
- `job_satisfaction`, `work_life_balance`
- `attrition_risk_level`, `attrition_risk_label`
- `source_name`, `source_url`, `imported_at`, `synced_at`, `unique_hash`

`unique_hash` dipakai untuk mencegah duplikasi data. `attrition_risk_label` otomatis mengikuti `attrition_risk_level`.

## Install Lokal

```bash
composer install
cp .env.example .env
php artisan key:generate
npm install
php artisan migrate
php artisan db:seed
php artisan hr:sync
php artisan serve --host=0.0.0.0 --port=8000
npm run dev
```

Akses:

```text
http://127.0.0.1:8000
```

Login diatur dari `.env`. Simpan password dalam bentuk hash:

```env
LOGIN_USERNAME=admin
LOGIN_PASSWORD_HASH=isi_hash_password
LOGIN_ROLE=admin
```

Buat hash password:

```bash
php -r 'echo password_hash("password_baru", PASSWORD_BCRYPT), PHP_EOL;'
```

## Konfigurasi Database MySQL Server

Semua koneksi database wajib melalui `.env`.

```env
DB_CONNECTION=mysql
DB_HOST=alamat_mysql_server
DB_PORT=3306
DB_DATABASE=nama_database
DB_USERNAME=username_database
DB_PASSWORD=password_database
```

Jangan hardcode credential database di file PHP. Jika MySQL berada di server lain, ubah `DB_HOST` sesuai alamat server tersebut, lalu jalankan migration dan seed di server.

## Akses Admin

Halaman **Pengaturan**, **Sumber Data**, **Import Manual**, dan **Riwayat Sync** hanya dapat dibuka oleh akun role `admin`. User biasa tetap bisa membaca dashboard dan export, tetapi tidak bisa mengubah konfigurasi atau menjalankan sync manual.

## Data Source HR

Admin dapat mengatur sumber data di halaman **Sumber Data**.

Tipe yang didukung:

- `csv_url`
- `json_api`
- `google_sheet_csv`
- `mysql_external`
- `local_csv_fallback`

Contoh external MySQL:

```text
mysql://host-db:3306/nama_database?table=employees
```

Credential external MySQL disimpan pada field API Key/Credential, misalnya:

```json
{"username":"user","password":"password"}
```

API key tidak ditampilkan di frontend dashboard.

## Sync Manual

Sinkronisasi semua source yang sudah due:

```bash
php artisan hr:sync
```

Paksa sync semua source aktif:

```bash
php artisan hr:sync --force
```

Sync source tertentu:

```bash
php artisan hr:sync 1 --force
```

Kirim ke queue:

```bash
php artisan hr:sync --queue --force
php artisan queue:work --tries=3 --timeout=120
```

## Scheduler 24 Jam

Scheduler sudah disiapkan di `routes/console.php` untuk menjalankan `hr:sync` setiap 15 menit.

Cron production:

```cron
* * * * * cd /path-to-project && php artisan schedule:run >> /dev/null 2>&1
```

Jika memakai queue async, jalankan worker:

```bash
php artisan queue:work --tries=3 --timeout=120
```

Contoh Supervisor:

```ini
[program:hr-analytics-worker]
process_name=%(program_name)s_%(process_num)02d
command=php /path-to-project/artisan queue:work --tries=3 --timeout=120
autostart=true
autorestart=true
stopasgroup=true
killasgroup=true
user=www-data
numprocs=1
redirect_stderr=true
stdout_logfile=/path-to-project/storage/logs/worker.log
stopwaitsecs=130
```

## Cek Database Server

```bash
php artisan hr:check-db
```

Command ini mengecek:

- Koneksi ke MySQL.
- Database yang sedang digunakan.
- Total data `employees`.
- Total source aktif.
- Last sync time dan status.
- Status migration.

## Cara Cek Data Masuk

Melalui artisan:

```bash
php artisan hr:check-db
```

Melalui MySQL:

```sql
SELECT COUNT(*) FROM employees;
SELECT COUNT(*) FROM hr_data_sources WHERE is_active = 1;
SELECT * FROM hr_sync_logs ORDER BY id DESC LIMIT 5;
```

Melalui dashboard:

- Buka halaman Dashboard.
- Cek `Last sync`.
- Buka halaman Sync Logs.
- Buka halaman Data Karyawan.

## Endpoint API Laravel

Endpoint lama tetap ada:

```text
GET /api/hr-analytics
```

Endpoint tambahan:

```text
GET  /api/hr-analytics/kpi
GET  /api/hr-analytics/charts
GET  /api/hr-analytics/employees
GET  /api/hr-analytics/sync-logs
POST /api/hr-analytics/sync-now
```

Format utama:

```json
{
  "metadata": {
    "title": "Human Resource Analytics",
    "dataset_rows": 15000,
    "target": "Attrition_Risk_Level: 0 Low, 1 Medium, 2 High",
    "last_synced_at": "...",
    "data_source": "database"
  },
  "kpi": {},
  "charts": {},
  "tables": {},
  "filters": {},
  "sync": {}
}
```

## Export

- Data karyawan: `/exports/employees.csv`
- High Risk employees: `/exports/high-risk.csv`
- PDF summary: `/exports/summary-pdf`

PDF summary berupa halaman print-friendly. Buka halaman tersebut lalu pilih print/save as PDF dari browser.

## Deploy Production

Install awal server:

```bash
composer install --no-dev --optimize-autoloader
cp .env.example .env
php artisan key:generate
php artisan migrate --force
php artisan db:seed --force
php artisan storage:link
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan optimize
php artisan hr:sync --force
```

Update project di server:

```bash
git pull origin main
composer install --no-dev --optimize-autoloader
npm install
npm run build
php artisan migrate --force
php artisan config:clear
php artisan cache:clear
php artisan route:clear
php artisan view:clear
php artisan optimize
```

Pastikan:

- `.env` tidak ikut ke GitHub.
- `APP_ENV=production`.
- `APP_DEBUG=false`.
- Permission `storage` dan `bootstrap/cache` benar.
- Cron scheduler aktif.
- Queue worker aktif jika memakai queue async.

## Netlify Static Demo

Netlify standar tidak menjalankan Laravel/PHP, MySQL, queue worker, atau scheduler. Folder `netlify` dipertahankan sebagai demo frontend static.

Jalankan lokal:

```bash
npm run static:dev
```

Build static:

```bash
npm run static:build
```

Perbedaan:

- Laravel version: full backend, MySQL, sync otomatis, source management, log, API.
- Netlify version: static demo yang membaca CSV lokal dari `netlify/data`.

## Keamanan

- Semua input data source divalidasi.
- API key tidak diekspos ke frontend.
- Output Blade menggunakan escaping default Laravel.
- Data eksternal dibersihkan dari HTML.
- Tombol sync manual memakai rate limit.
- `.env`, log, vendor, node_modules, build, dan dist diabaikan oleh `.gitignore`.

## Penjelasan Singkat untuk Dosen

Pada versi awal, dashboard membaca data dari CSV lokal. Pada versi pengembangan, sistem diubah menjadi berbasis MySQL server agar data tidak bergantung pada file CSV. CSV hanya digunakan sebagai fallback atau import awal. Setelah data masuk ke database, dashboard membaca data langsung dari MySQL server.

Sistem juga mendukung sinkronisasi otomatis dari sumber online seperti API HRIS, Google Sheets CSV URL, JSON endpoint, CSV online, atau external MySQL yang dikonfigurasi admin. Laravel Scheduler menjalankan proses sinkronisasi secara berkala di server, sehingga data dapat diperbarui otomatis selama 24 jam tanpa upload manual dari laptop.

## File Dokumentasi Tambahan

- `AUDIT_FIX_REPORT.md` berisi ringkasan audit, perbaikan, dan validasi yang sudah dilakukan.
- `DEPLOYMENT_SERVER.md` berisi langkah deploy server, konfigurasi MySQL production, cron scheduler, dan checklist setelah deploy.

## Catatan ZIP Final

ZIP final sengaja tidak menyertakan `.env`, `.git`, `vendor`, `node_modules`, cache, log, dan file sampah Mac. Setelah ekstrak ZIP, jalankan kembali `composer install` dan `npm install` sesuai instruksi install.
