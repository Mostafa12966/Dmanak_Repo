# تشغيل المشروع على جهازك (XAMPP)

الخطوات دي بتشغل الباك إند و الفرونت على جهازك. مش محتاج أي حاجة على النت.

## ١. هات الكود

نزّل المشروع (الريبو) على جهازك، و خليه في مكان بسيط زي:

```
C:\xampp\htdocs\damanak
```

## ٢. شغّل XAMPP

افتح XAMPP Control Panel و دوس **Start** على **Apache** و على **MySQL**.

## ٣. اعمل الداتا بيز

1. افتح `http://localhost/phpmyadmin`
2. من الشمال دوس **New**
3. اسم الداتا بيز: `damanak`
4. اختار **utf8mb4_unicode_ci** و دوس **Create**

مش هتعمل جداول بإيدك، الـ migrations هتعملها.

## ٤. ظبط الباك إند

افتح CMD في فولدر الباك إند:

```bat
cd C:\xampp\htdocs\damanak\back-end
composer install
copy .env.example .env
php artisan key:generate
```

افتح ملف `.env` و غيّر السطور دي (سيب الباقي زي ما هو):

```
APP_URL=http://127.0.0.1:8000
FRONTEND_URL=http://127.0.0.1:5173

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=damanak
DB_USERNAME=root
DB_PASSWORD=

CORS_ALLOWED_ORIGINS=http://127.0.0.1:5173,http://localhost:5173
SANCTUM_STATEFUL_DOMAINS=127.0.0.1:5173,localhost:5173
```

لو حاطط باسورد لـ MySQL في XAMPP، حطّه في `DB_PASSWORD`.

بعد كده بالترتيب:

```bat
php artisan migrate
php artisan db:seed
php artisan storage:link
php artisan serve
```

آخر أمر هيفضل شغال و يقولك `Server running on http://127.0.0.1:8000`.
سيب الشاشة دي مفتوحة.

## ٥. بيانات الدخول للتجربة

الـ seed بيعمل الحسابات دي (الباسورد لكلهم: `password`):

| النوع | الإيميل |
| --- | --- |
| Super Admin | admin@damanak.test |
| صاحب محل | owner@damanak.test |
| فني | tech@damanak.test |
| عميل | customer@damanak.test |

أكواد التتبع للتجربة: `DM-DEMO000001` (متسلّم و عليه ضمان)، `DM-DEMO000002`
(تحت الإصلاح)، `DM-DEMO000003` (لسه مستلم).
الضمان: كود `DM-W-DEMO00000001` مع رقم `01000000003`.

## ٦. شغّل الفرونت

افتح CMD تاني (سيب الأول شغال):

```bat
cd C:\xampp\htdocs\damanak\front-end
npm install
copy .env.example .env
npm run dev
```

افتح `http://127.0.0.1:5173`.

## ٧. لو حصلت مشكلة

- **`could not find driver`**: افتح `php.ini` في XAMPP و شيل `;` من قدام
  `extension=pdo_mysql` و `extension=mysqli`، و بعدين وقّف Apache و شغّله تاني.
- **`Access denied for user root`**: فيه باسورد على MySQL، حطّه في `DB_PASSWORD`.
- **الصفحة بتفتح بس مفيش بيانات**: الباك إند مش شغال. اتأكد إن `php artisan serve`
  لسه مفتوح على `http://127.0.0.1:8000`.
- **`npm` مش موجود**: نزّل Node.js LTS من nodejs.org و بعدين افتح CMD جديد.
- **عايز تبدأ الداتا من الأول**: `php artisan migrate:fresh --seed` (بيمسح كل حاجة
  و يعيد الجداول و بيانات التجربة).

## لو فتحت اللينك الأونلاين

لو فتحت لينك الموقع المنشور و الباك إند شغال عندك، المتصفح ممكن يمنع الطلبات على
`127.0.0.1`. الحل: ضيف أصل الموقع في `CORS_ALLOWED_ORIGINS` في `.env`:

```
CORS_ALLOWED_ORIGINS=http://127.0.0.1:5173,http://localhost:5173,https://mamdouh-rabee.github.io
```

و بعدها `php artisan config:clear`. لو المتصفح فضل مانع، شغّل الفرونت عندك بـ
`npm run dev` و افتح `http://127.0.0.1:5173` بدل اللينك الأونلاين.

## ملاحظة

`php artisan db:seed` مخصص للتجربة على جهازك بس. لو المشروع هيتحط على سيرفر
حقيقي، غيّر باسوردات الحسابات دي أو امسحها.
