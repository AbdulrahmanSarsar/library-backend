# Library API — الباك (Laravel 12)

هاد الريبو فيه واجهة الـ API لتطبيق استعارة الكتب، وفيه كمان لوحة تحكم صاحب المكتبة (Blade).

- **توثيق الـ API (بالعربي):** [`docs/api/API.md`](docs/api/API.md)، وهو نفسه على https://library.almanarsoft.com/docs/
- **كيف نشتغل سوا:** [`CONTRIBUTING.md`](CONTRIBUTING.md)

## التشغيل محلياً

```bash
git clone <repo-url> library-backend
cd library-backend
composer install
cp .env.example .env
php artisan key:generate
# SQLite جاهز افتراضياً. لاستخدام MySQL عدّل DB_* بملف .env
php artisan migrate --seed
php artisan serve          # http://127.0.0.1:8000
```

فحص سريع: `http://127.0.0.1:8000/api/v1/health`

## أوامر مفيدة

| الأمر | شو بيعمل |
|---|---|
| `php artisan test` | بيشغّل الاختبارات |
| `vendor/bin/pint` | بيرتّب الكود |
| `npm run docs:build` | بيحدّث صفحة `/docs` من `API.md` |

## النشر
أي دمج على `main` بيمرّ على الاختبارات، وإذا نجحت بينزل على سيرفر Hostinger تلقائياً عن طريق SSH من GitHub Actions (`.github/workflows/deploy.yml`). التفاصيل بـ [`docs/DEPLOY.md`](docs/DEPLOY.md).
