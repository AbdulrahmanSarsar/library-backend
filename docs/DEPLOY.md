# النشر التلقائي على Hostinger (SSH)

## كيف بيمشي النشر

```
PR ← موافقة المدير ← Merge على main
        │
        ▼
GitHub Actions (.github/workflows/deploy.yml)
  1. الاختبارات + فحص العقد (ci.yml)       ← إذا فشلت، ما بيصير نشر
  2. composer install --no-dev + npm run build + بناء صفحة /docs
  3. بيحط الموقع بوضع الصيانة (php artisan down)
  4. rsync عن طريق SSH: بينقل بس الملفات اللي تغيّرت
  5. scripts/release.sh على السيرفر: migrate + optimize + storage:link + up
  6. GET /api/v1/health ← بيتأكد إن السيرفر عم يشغّل نفس الـ commit
```

الملفات اللي **ما بتنمسّ أبداً** وقت النشر: `.env`، ومجلد `storage/` (فيه الصور اللي رفعها المستخدمون واللوغ)، والرابط `public/storage`.

بنية الملفات على السيرفر:

```
~/domains/api.yourdomain.com/
├── laravel/          ← المشروع كله (DEPLOY_PATH)
│   ├── .env
│   └── public/
└── public_html  →  laravel/public   (رابط رمزي)
```

---

## الإعداد لمرة وحدة (مدير الريبو)

### ١. hPanel

1. **الدومين:** إذا بدك دومين فرعي، روح على **Domains ← Subdomains** واعمل `api.yourdomain.com`.
2. **PHP:** من **Advanced ← PHP Configuration** للدومين، اختار **8.3 أو أحدث**.
3. **قاعدة البيانات:** من **Databases ← Management** اعمل قاعدة بيانات ومستخدم. سجّل الاسمين وكلمة السر. Hostinger بيزيد قبلهم بادئة متل `u123456789_`.
4. **SSH:** من **Advanced ← SSH Access**:
   - اضغط **Enable** إذا مو مفعّل.
   - سجّل **IP** و**Port** (غالباً `65002`) و**Username** (متل `u123456789`).
   - من **SSH Keys ← Add SSH key** الصق **مفتاح النشر العام** اللي بعطيك ياه. هاد المفتاح بيستخدمه GitHub ليدخل على السيرفر.

### ٢. تجهيز السيرفر (أمر واحد)

ادخل على السيرفر بـ SSH، من الـ PowerShell عندك أو من **Browser terminal** بـ hPanel:

```bash
ssh -p 65002 u123456789@IP
```

وبعدين شغّل هالأمر (بدّل الدومين):

```bash
bash <(curl -fsSL https://raw.githubusercontent.com/AbdulrahmanSarsar/library-backend/main/scripts/server-setup.sh) api.yourdomain.com
```

الأمر بيسألك عن اسم القاعدة واسم المستخدم وكلمة السر، وبعدها:
- بيعمل مجلد `laravel`.
- بيربط `public_html` بـ `laravel/public`، وإذا كان في `public_html` قديم بياخد منه نسخة احتياطية.
- بيكتب ملف `.env` ومعه `APP_KEY` جديد.

### ٣. GitHub

افتح الريبو، وروح على **Settings ← Secrets and variables ← Actions**:

| النوع | الاسم | القيمة |
|---|---|---|
| Secret | `SSH_HOST` | الـ IP من صفحة SSH Access |
| Secret | `SSH_PORT` | `65002` |
| Secret | `SSH_USER` | `u123456789` |
| Secret | `SSH_PRIVATE_KEY` | المفتاح الخاص تبع النشر. هاد بيكون محطوط من قبل |
| Variable | `DEPLOY_PATH` | `domains/api.yourdomain.com/laravel` |
| Variable | `APP_URL` | `https://api.yourdomain.com` (بدون `/` بالآخر) |

النشر ما بيشتغل إلا إذا `APP_URL` موجود. بعد ما تحطه، روح على **Actions ← Deploy ← Run workflow** لتعمل أول نشر.

### ٤. Cron Jobs (تذكير الإرجاع والإشعارات)

من **Advanced ← Cron Jobs**، اختار **Custom**، وضيف هالأمرين، كل واحد بيشتغل كل دقيقة (`* * * * *`):

```
/opt/alt/php83/usr/bin/php /home/u123456789/domains/api.yourdomain.com/laravel/artisan schedule:run
/opt/alt/php83/usr/bin/php /home/u123456789/domains/api.yourdomain.com/laravel/artisan queue:work --stop-when-empty --max-time=50
```

> على Hostinger، أمر `php` العادي بسطر الأوامر ممكن يكون نسخته أقدم من نسخة الموقع (مثلاً 8.2 والموقع 8.3). مشان هيك الـ cron بيستخدم مسار PHP 8.3 بشكل صريح. لتعرف المسار الصح عندك، شغّل:
> `cd ~/domains/<domain>/laravel && bash scripts/release.sh php-path`

---

## مشاكل متوقعة

| المشكلة | الحل |
|---|---|
| `Set up the SSH key` أو `rsync` فشلوا بـ Permission denied | المفتاح العام مو مضاف بـ hPanel، أو `SSH_USER` أو `SSH_PORT` غلط |
| `Maintenance mode on` فشلت | لسا ما شغّلت `server-setup.sh`، فملف `.env` مو موجود |
| `release.sh` فشل عند `migrate` | بيانات القاعدة غلط بالـ `.env`. صلّحها بـ `nano ~/domains/<domain>/laravel/.env` |
| الموقع بيطلّع 403 أو صفحة Hostinger الافتراضية | `public_html` مو مربوط. شغّل `server-setup.sh` مرة تانية |
| بدك ترجع لنسخة قديمة | على GitHub اعمل **Revert** للـ PR، وادمجه، وهو بينشر لحاله. (الـ migrations ما بترجع لحالها، فانتبه) |
