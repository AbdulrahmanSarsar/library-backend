<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>دخول لوحة التحكم - مكتبتي</title>

    <!-- خط Tajawal -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@400;500;700;800&display=swap" rel="stylesheet">

    <!-- Tailwind CSS CDN -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        :root {
            --bg-page: #F5EEF4;
            /* خلفية الصفحة الموف الفاتح */
            --bg-card: #FFFFFF;
            /* خلفية البطاقات */
            --primary: #6D3B63;
            /* البنفسجي الأساسي */
            --primary-dark: #4A2545;
            /* درجة أغمق */
            --primary-soft: #EBDCE8;
            /* موف فاتح ناعم */
            --text-main: #2D182A;
            /* النص الأساسي */
            --text-muted: #7B6A78;
            /* النص الفرعي */
            --border-color: #E8DDE6;
            /* الحدود */
        }

        body {
            font-family: 'Tajawal', sans-serif;
            background-color: var(--bg-page);
            color: var(--text-main);
        }

        .bookshelf-bg {
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
        }

        .btn-primary {
            background: linear-gradient(90deg, var(--primary) 0%, var(--primary-dark) 100%);
            color: #FFFFFF;
            transition: transform 0.15s ease, box-shadow 0.2s ease;
        }

        .btn-primary:hover {
            transform: translateY(-1px);
            box-shadow: 0 8px 20px rgba(109, 59, 99, 0.3);
        }
    </style>
</head>

<body class="min-h-screen flex">

    <!-- النصف الأيمن: نموذج تسجيل الدخول -->
    <div class="w-full lg:w-1/2 flex flex-col justify-between p-8 sm:p-12 relative">
        <!-- زر تبديل اللغة في الأعلى -->
        <div class="flex justify-end">
            <div
                class="flex items-center bg-white rounded-xl p-1 border border-[var(--border-color)] shadow-sm text-xs font-bold">
                <button onclick="setLang('ar')" id="btn-ar"
                    class="px-3 py-1.5 rounded-lg bg-[var(--primary-soft)] text-[var(--primary-dark)]">ع</button>
                <button onclick="setLang('en')" id="btn-en"
                    class="px-3 py-1.5 rounded-lg text-[var(--text-muted)]">EN</button>
            </div>
        </div>

        <!-- النموذج بالمنتصف -->
        <div class="w-full max-w-md mx-auto my-auto">
            <!-- شعار المكتبة -->
            <div class="w-12 h-12 rounded-2xl flex items-center justify-center text-white font-bold text-2xl mb-6 shadow-md"
                style="background-color: var(--primary);">
                م
            </div>

            <h1 id="title-text" class="text-3xl font-extrabold mb-2" style="color: var(--text-main);">دخول لوحة التحكم
            </h1>
            <p id="subtitle-text" class="text-sm mb-8" style="color: var(--text-muted);">أدخل بياناتك لإدارة الكتب
                والطلبات والمستعيرين</p>

            <!-- في Laravel Blade نستبدل action بـ {{ route('admin.login') }} ونضيف @csrf -->
            @include('admin.partials.messages')
<form action="{{ route('admin.login.submit') }}" method="POST" class="space-y-5">
@csrf
                <div>
                    <label id="label-email" for="identifier" class="block text-sm font-bold mb-2">رقم الموبايل</label>
                    <div class="relative">
                        <input id="identifier" name="phone" value="{{ old('phone') }}" type="tel" autocomplete="username" placeholder="0933 000 111"
                            class="w-full bg-white rounded-xl py-3 ps-4 pe-11 text-sm border border-[var(--border-color)] focus:outline-none focus:ring-2 focus:ring-[var(--primary-soft)] focus:border-[var(--primary)]"
                            required>
                        <span
                            class="absolute top-1/2 -translate-y-1/2 end-3.5 text-[var(--text-muted)]">&#128222;</span>
                    </div>
                </div>

                <div>
                    <label id="label-password" for="password" class="block text-sm font-bold mb-2">كلمة المرور</label>
                    <div class="relative">
                        <input id="password" name="password" type="password" autocomplete="current-password" placeholder="••••••••••"
                            class="w-full bg-white rounded-xl py-3 ps-4 pe-11 text-sm border border-[var(--border-color)] focus:outline-none focus:ring-2 focus:ring-[var(--primary-soft)] focus:border-[var(--primary)]"
                            required>
                        <button type="button" onclick="togglePassword()"
                            class="absolute top-1/2 -translate-y-1/2 end-3.5 text-[var(--text-muted)] hover:text-[var(--primary)]">
                            &#128065;
                        </button>
                    </div>
                </div>

                <div class="flex items-center justify-between text-sm">
                    <label class="flex items-center gap-2 cursor-pointer select-none">
                        <input type="checkbox" name="remember" value="1" class="w-4 h-4 rounded accent-[#6D3B63]">
                        <span id="label-remember" style="color: var(--text-muted);">تذكرني على هذا الجهاز</span>
                    </label>
                </div>

                <button id="btn-submit" type="submit"
                    class="w-full btn-primary font-bold py-3.5 rounded-xl text-sm shadow-sm">
                    دخول
                </button>
            </form>
        </div>

        <p class="text-center text-xs" style="color: var(--text-muted);">مكتبتي &copy; 2026</p>
    </div>

    <!-- النصف الأيسر: صورة وتصميم رف الكتب باللون البنفسجي -->
    <div class="hidden lg:flex w-1/2 bookshelf-bg relative overflow-hidden flex-col justify-between p-12 text-white">
        <div class="mt-16 z-10 max-w-md">
            <h2 id="hero-title" class="text-4xl font-extrabold leading-snug mb-4">
                كل كتاب رحلة،<br>ونحن نعرف متى يعود.
            </h2>
            <p id="hero-subtitle" class="text-white/80 text-base">
                أدر الكتب والطلبات والإرجاع من مكان واحد بكل سهولة.
            </p>
        </div>

        <!-- رسم مبسط لرف الكتب بألوان متناسقة مع الهوية -->
        <div class="w-full flex items-end justify-center gap-2.5 h-64 pt-8 border-b-[10px] border-black/20">
            <div class="w-10 h-36 rounded-t-md bg-[#9E5B8E] shadow-lg flex flex-col justify-between py-4 px-2">
                <div class="h-0.5 bg-white/30"></div>
                <div class="h-0.5 bg-white/30"></div>
            </div>
            <div class="w-12 h-48 rounded-t-md bg-[#3D213A] shadow-lg flex flex-col justify-end pb-6 px-2">
                <div class="h-0.5 bg-white/25 mb-1"></div>
                <div class="h-0.5 bg-white/25"></div>
            </div>
            <div class="w-9 h-44 rounded-t-md bg-[#B87B4B] shadow-lg flex flex-col justify-center px-1.5">
                <div class="h-0.5 bg-white/35 mb-1"></div>
                <div class="h-0.5 bg-white/35"></div>
            </div>
            <div class="w-14 h-40 rounded-t-md bg-[#2E1A30] shadow-lg flex flex-col justify-center px-2">
                <div class="h-0.5 bg-white/25 mb-1.5"></div>
                <div class="h-0.5 bg-white/25"></div>
            </div>
            <div class="w-11 h-52 rounded-t-md bg-[#7D4F85] shadow-lg flex flex-col justify-center px-2">
                <div class="h-0.5 bg-white/30 mb-1"></div>
            </div>
            <div class="w-12 h-44 rounded-t-md bg-[#3B737D] shadow-lg flex flex-col justify-center px-2">
                <div class="h-0.5 bg-white/30 mb-1"></div>
                <div class="h-0.5 bg-white/30"></div>
            </div>
            <div class="w-10 h-56 rounded-t-md bg-[#C482B2] shadow-lg flex flex-col justify-start pt-8 px-2">
                <div class="h-0.5 bg-white/35 mb-1"></div>
                <div class="h-0.5 bg-white/35"></div>
            </div>
            <div class="w-12 h-32 rounded-t-md bg-[#4A2545] shadow-lg flex flex-col justify-center px-2">
                <div class="h-0.5 bg-white/25"></div>
            </div>
        </div>
    </div>

    <script>
        function togglePassword() {
            const input = document.getElementById('password');
            input.type = input.type === 'password' ? 'text' : 'password';
        }

        function setLang(lang) {
            const html = document.documentElement;
            const isAr = lang === 'ar';
            html.lang = lang;
            html.dir = isAr ? 'rtl' : 'ltr';

            document.getElementById('btn-ar').className = isAr
                ? 'px-3 py-1.5 rounded-lg bg-[var(--primary-soft)] text-[var(--primary-dark)]'
                : 'px-3 py-1.5 rounded-lg text-[var(--text-muted)]';
            document.getElementById('btn-en').className = !isAr
                ? 'px-3 py-1.5 rounded-lg bg-[var(--primary-soft)] text-[var(--primary-dark)]'
                : 'px-3 py-1.5 rounded-lg text-[var(--text-muted)]';

            document.getElementById('title-text').textContent = isAr ? 'دخول لوحة التحكم' : 'Dashboard Login';
            document.getElementById('subtitle-text').textContent = isAr ? 'أدخل بياناتك لإدارة الكتب والطلبات والمستعيرين' : 'Enter your credentials to manage books, orders and borrowers';
            document.getElementById('label-email').textContent = isAr ? 'رقم الموبايل' : 'Phone number';
            document.getElementById('label-password').textContent = isAr ? 'كلمة المرور' : 'Password';
            document.getElementById('label-remember').textContent = isAr ? 'تذكرني على هذا الجهاز' : 'Remember me on this device';
            document.getElementById('btn-submit').textContent = isAr ? 'دخول' : 'Sign In';
            document.getElementById('hero-title').innerHTML = isAr ? 'كل كتاب رحلة،<br>ونحن نعرف متى يعود.' : 'Every book is a journey,<br>and we know when it returns.';
            document.getElementById('hero-subtitle').textContent = isAr ? 'أدر الكتب والطلبات والإرجاع من مكان واحد بكل سهولة.' : 'Manage books, orders and returns from one place effortlessly.';
        }
    </script>
</body>

</html>