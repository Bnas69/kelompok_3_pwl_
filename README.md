# Human Resource Analytics Dashboard

Project mata kuliah **Pemrograman Web Lanjut** untuk menganalisis risiko attrition karyawan dengan Laravel 13, MySQL, Chart.js, scheduler sync, dan fallback CSV.

**Universitas Dian Nusantara**  
**Kelompok 3 - Human Resource Analytics**

| Nama | NIM |
| --- | --- |
| Septian Dwi Saputra | 411232056 |
| Tiara Adisa Marcianda | 411232040 |
| Izatul Janah | 411232019 |


## Lokal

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

