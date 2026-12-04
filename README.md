# Library API — الباك (Laravel 12)

هاد الريبو فيه واجهة الـ API لتطبيق استعارة الكتب، وفيه كمان لوحة تحكم صاحب المكتبة (Blade).

- **عقد الـ API:** [`docs/api/openapi.yaml`](docs/api/openapi.yaml) هو المرجع، و[`docs/api/API.md`](docs/api/API.md) بيشرحه بالعربي.
- **التوثيق المقروء:** `http://127.0.0.1:8000/docs` محلياً، و`https://<server>/docs` على السيرفر.
- **طريقة الشغل بالفريق:** [`CONTRIBUTING.md`](CONTRIBUTING.md)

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
| `php artisan test` | يشغّل الاختبارات |
| `vendor/bin/pint` | يرتّب الكود (والـ CI بيفحصه) |
| `npm run docs:lint` | يفحص `openapi.yaml` |
| `npm run docs:build` | يبني صفحة `/docs` من العقد |
| `npm run docs:mock` | سيرفر وهمي من العقد على المنفذ 4010، لفريق الفلاتر |

## النشر
أي دمج على `main` بيمرّ على الاختبارات، وإذا نجحت بينزل على سيرفر Hostinger تلقائياً عن طريق SSH من GitHub Actions (`.github/workflows/deploy.yml`). التفاصيل بـ [`docs/DEPLOY.md`](docs/DEPLOY.md).
