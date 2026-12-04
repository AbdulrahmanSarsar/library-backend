# النشر التلقائي على استضافة cPanel

## كيف بيمشي النشر

```
PR ← موافقة المدير ← Merge على main
        │
        ▼
GitHub Actions (deploy.yml)
  1. الاختبارات + فحص العقد (ci.yml)       ← إذا فشلت، بيوقف النشر
  2. composer install --no-dev + npm run build + بناء /docs
  3. رفع الملفات اللي تغيّرت بس، عن طريق FTP
  4. POST /api/_deploy  ← migrate + optimize + storage:link
  5. GET /api/v1/health ← بيتأكد إن السيرفر عم يشغّل نفس الـ commit
```

الملفات اللي **ما بتنمسّ أبداً** وقت النشر: ملف `.env`، والصور اللي رفعها المستخدمون (`storage/app`)، وملفات اللوغ.

---

## الإعداد لمرة وحدة (مدير الريبو)

### ١. على cPanel

1. **PHP:** من *MultiPHP Manager* أو *Select PHP Version* اختار **8.3 أو أحدث**، وفعّل الإضافات `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `bcmath`, `ctype`, `tokenizer`, `xml`, `curl`.
2. **قاعدة البيانات:** من *MySQL Databases*:
   - اعمل قاعدة بيانات، مثلاً `user_library`.
   - اعمل مستخدم إله كلمة سر قوية.
   - اربط المستخدم بالقاعدة وعطيه **ALL PRIVILEGES**.
3. **الدومين:** من *Domains* أو *Subdomains* اعمل `api.yourdomain.com`، وخلّي **Document Root** يكون `library-api/public`.
   > إذا ما فيك تغيّر الـ Document Root، قلّي لأعطيك ملف `.htaccess` بديل.
4. **حساب FTP:** من *FTP Accounts* اعمل حساب مخصص، وخلّي مجلده هو مجلد البيت. سجّل اسم السيرفر واسم المستخدم وكلمة السر.
5. **ملف `.env`:** من *File Manager* افتح المجلد `library-api/`. إذا مو موجود اعمله، واعمل جواه ملف اسمه `.env`:

   ```dotenv
   APP_NAME="Library API"
   APP_ENV=production
   APP_DEBUG=false
   APP_KEY=            # الصق ناتج: php artisan key:generate --show
   APP_URL=https://api.yourdomain.com
   APP_LOCALE=ar
   APP_FALLBACK_LOCALE=en

   DB_CONNECTION=mysql
   DB_HOST=localhost
   DB_PORT=3306
   DB_DATABASE=user_library
   DB_USERNAME=user_library
   DB_PASSWORD=...

   SESSION_DRIVER=database
   CACHE_STORE=database
   QUEUE_CONNECTION=database
   FILESYSTEM_DISK=public
   LOG_CHANNEL=daily
   LOG_LEVEL=warning

   DEPLOY_TOKEN=       # الصق ناتج: php -r "echo bin2hex(random_bytes(32));"
   ```
6. **Cron Jobs** (لتذكير الإرجاع والإشعارات): ضيف هالسطرين، كل واحد بيشتغل كل دقيقة (`* * * * *`):

   ```
   /usr/local/bin/php /home/USERNAME/library-api/artisan schedule:run >> /dev/null 2>&1
   /usr/local/bin/php /home/USERNAME/library-api/artisan queue:work --stop-when-empty --max-time=50 >> /dev/null 2>&1
   ```
   (بدّل `USERNAME` باسم حساب cPanel. ومسار PHP بيطلع بـ *Cron Jobs* أو *Terminal*.)

### ٢. على GitHub

افتح الريبو، وروح على **Settings ← Secrets and variables ← Actions**:

| النوع | الاسم | القيمة |
|---|---|---|
| Secret | `FTP_SERVER` | مثلاً `ftp.yourdomain.com` |
| Secret | `FTP_USERNAME` | اسم مستخدم الـ FTP |
| Secret | `FTP_PASSWORD` | كلمة سر الـ FTP |
| Secret | `DEPLOY_TOKEN` | **نفس** القيمة اللي حطيتها بالـ `.env` |
| Variable | `APP_URL` | `https://api.yourdomain.com` (بدون `/` بالآخر) |
| Variable | `FTP_SERVER_DIR` | `library-api/` (لازم ينتهي بـ `/`) |
| Variable | `FTP_PROTOCOL` | `ftps`، وإذا الاستضافة ما بتدعمه حط `ftp` |

بعدها روح على **Actions ← Deploy ← Run workflow** لتعمل أول نشر.

---

## مشاكل متوقعة

| المشكلة | الحل |
|---|---|
| خطوة `_deploy` رجعت 404 | `DEPLOY_TOKEN` بالـ `.env` مو نفسه بـ GitHub، أو `.env` مو موجود |
| خطوة `_deploy` رجعت 500 عند `migrate` | بيانات القاعدة غلط بالـ `.env` |
| صور الأغلفة ما عم تبيّن | الاستضافة مانعة الـ symlink. اعمل الرابط من *Terminal* بـ `php artisan storage:link`، أو اسألني عن البديل |
| فحص الـ health فشل بس الموقع شغّال | في كاش. شغّل الـ workflow مرة تانية |
| بدك ترجع لنسخة قديمة | على GitHub اعمل **Revert** للـ PR، وادمجه، وهو بينشر لحاله. (الـ migrations ما بترجع لحالها، فانتبه) |
