# طريقة الشغل بالفريق

## القاعدة الأساسية
- ما حدا بيكتب مباشرة على `main`. الـ branch مقفول.
- كل شغل بيصير على branch خاص فيه، وبعدين بينفتح **Pull Request** عليه.
- الـ PR ما بينضم إلا إذا:
  1. **مدير الريبو** وافق عليه (Approve).
  2. الـ CI صار أخضر.
  3. انحلّت كل التعليقات.
- `main` = النسخة اللي على السيرفر. أي شي بينضم لـ `main` بالباك بينزل على السيرفر تلقائياً.

## خطوات أي مهمة

```bash
# 1) جيب آخر نسخة
git checkout main
git pull

# 2) افتح branch باسم واضح
git checkout -b feature/B3-create-order      # ميزة
git checkout -b fix/order-total-rounding     # إصلاح
git checkout -b contract/add-book-isbn       # تعديل عقد الـ API بس

# 3) اشتغل، وسوّي commit على دفعات صغيرة
git add .
git commit -m "feat(orders): create order endpoint (B3)"

# 4) قبل ما ترفع، جيب آخر main وحلّ التعارضات عندك
git fetch origin
git rebase origin/main

# 5) ارفع وافتح PR
git push -u origin feature/B3-create-order
```

بعدها افتح الريبو على GitHub، واضغط **Compare & pull request**، وعبّي القالب.

## رسائل الـ commit
بنستخدم الصيغة `نوع(مكان): وصف قصير` بالإنكليزي:
`feat`, `fix`, `refactor`, `test`, `docs`, `chore`, `style`.
أمثلة:
- `feat(auth): login with phone`
- `fix(basket): keep return date after restart`

## مراجعة الكود
- لما يطلب المدير تعديلات، عدّل على نفس الـ branch واعمل push. الـ PR بيتحدّث لحاله.
- ما تسكّر محادثة فتحها المراجع، خليه هو يسكّرها.
- خلي الـ PR صغير. أحسن شي يكون تحت 400 سطر. الـ PR الكبير بيتأخر بالمراجعة.

## عقد الـ API
- المرجع الوحيد هو `docs/api/openapi.yaml` بريبو الباك.
- أي تغيير بالـ JSON بيبلش بـ PR على العقد أولاً (branch اسمه `contract/...`).
- فريق الفلاتر بيقدر يشتغل قبل ما يخلص الباك بسيرفر وهمي:
  `npm run docs:mock`، ورابطه `http://127.0.0.1:4010`.

## ممنوعات
- رفع ملف `.env` أو أي كلمة سر أو مفتاح.
- `git push --force` على `main` (مقفول أصلاً).
- دمج الـ PR تبعك بنفسك.
