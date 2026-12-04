# عقد الـ API — تطبيق استعارة الكتب

هاد الملف بيشرح العقد بين الباك (Laravel) والفرونت (Flutter).
**المرجع الرسمي هو [`openapi.yaml`](openapi.yaml)**. أي شي مكتوب هون بس تلخيص إله، وإذا اختلفوا، المعتمد هو `openapi.yaml`.

- النسخة المقروءة (Redoc): [`api-docs.html`](api-docs.html). وعلى السيرفر بتنفتح على `https://<server>/docs`.
- قيمة `Base URL`:
  - محلياً: `http://127.0.0.1:8000/api/v1`
  - من محاكي أندرويد: `http://10.0.2.2:8000/api/v1`
  - على السيرفر: `https://<server>/api/v1`

---

## ١. القاعدة الذهبية: العقد أولاً

1. أي تعديل على endpoint أو حقل أو status code أو enum **بيبلش بـ Pull Request على `docs/api/openapi.yaml`** بريبو الباك.
2. مدير الريبو بيراجعه وبيوافق عليه.
3. بعد الدمج، فريق الباك بينفّذه وفريق الفلاتر بيعدّل الموديلات. الشغلتين بيمشوا مع بعض، وما حدا بيستنى التاني.
4. ممنوع أي PR بالباك يغيّر شكل الـ JSON إذا ما عدّل `openapi.yaml` بنفس الـ PR. الـ CI بيفحص الملف (lint) بكل PR.

## ٢. الهيدرز

| Header | القيمة | متى |
|---|---|---|
| `Accept` | `application/json` | دائماً. وإذا نسيتوه، الباك بيجبره بـ middleware اسمه `force.json` |
| `Accept-Language` | `ar` أو `en` | دائماً. بيحدد لغة `message` و`label` وأسماء التصنيفات |
| `Authorization` | `Bearer 7\|Xk3...` | كل شي إلا `register` و`login` و`health` |
| `Content-Type` | `application/json` | إلا `POST /profile`، هاد بيكون `multipart/form-data` |

## ٣. شكل الرد (Envelope)

```json
// نجاح
{ "success": true, "message": "تم استلام طلبك", "data": { ... } }

// نجاح مع قائمة مرقّمة (20 عنصر بالصفحة)
{ "success": true, "message": "", "data": [ ... ],
  "meta": { "current_page": 1, "last_page": 4, "per_page": 20, "total": 73 } }

// خطأ
{ "success": false, "message": "البيانات غير صحيحة", "code": "validation_failed",
  "errors": { "items.1.return_date": ["موعد الإرجاع يجب أن يكون خلال 30 يوماً"] } }
```

**بالباك:** الأفضل كل الردود تطلع من مكان واحد، يعني `ApiResponse` trait أو macro بـ `JsonResource::wrap`، ومعه `Handler` موحّد للأخطاء بـ `bootstrap/app.php` → `withExceptions`.
**بالفلاتر:** `ApiClient` بيفكّ الـ envelope بمكان واحد. وإذا `success=false`، بيرمي `ApiException(code, message, errors)`.

## ٤. قواعد الحقول

- أسماء المفاتيح `snake_case`.
- الوقت ISO 8601 مع المنطقة: `2026-12-10T10:02:00+03:00`. والتاريخ لحاله: `2026-12-20`.
- المصاري رقم بالليرة السورية بدون رمز: `2500`.
- الـ enum بالطلب بيكون نص (`"card"`)، وبالرد كائن `{ "value": "card", "label": "بطاقة" }`. والـ `label` بيكون مترجم.
- الحقل الاختياري بيرجع `null`، **وما بينحذف من الرد أبداً**. هيك موديلات Dart بتضل ثابتة.
- الصور بترجع رابط كامل (`cover_url`, `avatar_url`)، أو `null`.

## ٥. أكواد الأخطاء

| HTTP | `code` | شو بيعمل التطبيق |
|---|---|---|
| 401 | `unauthenticated` | بيمسح التوكن وبيفتح شاشة الدخول |
| 401 | `invalid_credentials` | بيعرض الرسالة تحت حقل كلمة المرور (بس بالـ login) |
| 403 | `admin_not_allowed` | «حساب المدير بيفوت من لوحة التحكم» |
| 403 | `forbidden` | رسالة عامة ورجوع |
| 404 | `not_found` | شاشة «العنصر غير موجود» |
| 409 | `insufficient_stock` | رسالة الكمية، وبيعلّم الكتاب بالسلة |
| 409 | `invalid_transition` | بيحدّث الطلب من السيرفر |
| 422 | `validation_failed` | كل رسالة من `errors` بتنعرض تحت حقلها |
| 429 | `too_many_requests` | «استنى دقيقة»، وفي هيدر `Retry-After` |
| 500 | `server_error` | رسالة عامة مع زر «إعادة المحاولة» |

## ٦. جدول الـ Endpoints

| Method | Path | Auth | الوظيفة | المتطلب |
|---|---|:-:|---|---|
| POST | `/auth/register` | — | إنشاء حساب، والرد `201 {user, token}` | M1 |
| POST | `/auth/login` | — | دخول، والرد `{user, token}` | M2 |
| POST | `/auth/logout` | ✔ | خروج | M2 |
| GET | `/auth/me` | ✔ | المستخدم الحالي | M2 |
| GET | `/profile` | ✔ | الملف الشخصي مع العدّادات | — |
| POST | `/profile` | ✔ | تعديل (multipart مع avatar) | — |
| PUT | `/profile/password` | ✔ | تغيير كلمة المرور | — |
| PUT | `/profile/locale` | ✔ | لغة الإشعارات `ar\|en` | E3 |
| PUT | `/profile/fcm-token` | ✔ | توكن الجهاز | E1 |
| GET | `/categories` | ✔ | التصنيفات مع `books_count` | M4 |
| GET | `/categories/{id}/books` | ✔ | كتب التصنيف `?available&sort&page` | M4 |
| GET | `/books` | ✔ | قائمة عامة `?q&category_id&author_id&available&sort&page` | M4 |
| GET | `/books/{id}` | ✔ | التفاصيل مع `similar` | B2 |
| GET | `/search?q=` | ✔ | نتيجتها `{categories[], books[]}` | B1 |
| GET | `/orders` | ✔ | طلباتي `?status&page` | B4 |
| POST | `/orders` | ✔ | طلب استعارة | B3 |
| GET | `/orders/{id}` | ✔ | التفاصيل مع `timeline` | B4 |
| PATCH | `/orders/{id}/status` | ✔ | تأكيد الاستلام `{status:"received"}` | B4 |
| GET | `/borrowings` | ✔ | الأرشيف `?filter=active\|returned\|overdue` | — |
| GET | `/favorites` | ✔ | المفضلة | E2 |
| POST/DELETE | `/favorites/{bookId}` | ✔ | إضافة أو إزالة (idempotent) | E2 |
| GET | `/notifications` | ✔ | إشعاراتي | E1 |
| GET | `/notifications/unread-count` | ✔ | عدد غير المقروء | E1 |
| PATCH | `/notifications/{id}/read` | ✔ | تعليم واحد كمقروء | E1 |
| PATCH | `/notifications/read-all` | ✔ | تعليم الكل كمقروء | E1 |
| GET | `/stats?from&to&group_by` | ✔ | إحصائياتي | E4 |
| GET | `/health` | — | فحص السيرفر بعد كل نشر | — |

لوحة التحكم (Blade) مانها جزء من هاد العقد، لأنها بتشتغل بالـ session جوّا تطبيق Laravel نفسه.

## ٧. كيف نستخدم العقد عملياً

**الباك:**
- كل Resource (`BookResource`, `OrderResource`…) لازم يطابق الـ schema اللي بنفس الاسم بـ `openapi.yaml`.
- كل Form Request لازم يطابق الـ `*Request` schema اللي إله.
- بكل Feature test، قارنوا شكل الرد بـ `assertJsonStructure` مع الحقول المطلوبة (`required`) بالـ schema.

**الفلاتر:**
- كل موديل Dart بيقابل schema واحد. اكتبوا `fromJson` يدوياً، أو ولّدوه بـ `json_serializable`.
- المسارات كلها بـ `core/network/endpoints.dart`، وأسماء الدوال بالـ repositories متل الـ `operationId` (يعني `createOrder` و`confirmReceipt`…).
- لتشتغلوا قبل ما يخلص الباك: شغّلوا سيرفر وهمي من نفس العقد:
  ```bash
  npx @stoplight/prism-cli mock docs/api/openapi.yaml   # http://127.0.0.1:4010
  ```
  وبعدها بدّلوا `baseUrl` لـ `http://10.0.2.2:4010`.

## ٨. الإصدارات

- النسخة الحالية `v1`. التغيير اللي **بيضيف** شي (حقل جديد، endpoint جديد) بيضل ضمن `v1` وبيرفع `info.version` (`1.1.0`).
- التغيير اللي **بيكسر** شي (حذف حقل، تغيير نوعه أو معناه) ممنوع ضمن `v1`. إما بنضيف حقل جديد وبنترك القديم، أو بنعمل `v2`.
