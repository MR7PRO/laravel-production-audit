# Chirper | تدقيق مشروع Laravel وتحسينه

**تطوير الويب 3 · أيهم أيمن إسماعيل الهور · 12 ديسمبر 2026**

مشروع منشورات قصيرة بني على [Chirper للمطور Marcus Rangel](https://github.com/marcusvbrangel/chirper/tree/6f6819add5d2aeb07f40950db5fba4e6be34e2c5) بترخيص [MIT](LICENSE). اخترته لأنه يجمع تسجيل الدخول وسياسات الملكية وواجهات Blade وعلاقة مستخدم بعدة منشورات وعمليات الإنشاء والقراءة والتعديل والحذف. حُفظت [نسخة البداية](https://github.com/MR7PRO/laravel-production-audit/tree/fde02a2359d3085f927e9a8c05cb990857e52a28) قبل الإصلاح، واستُبعد ملف GitHub Actions الأصلي حتى لا يعمل تلقائيًا في المستودع الجديد.

**القرار الهندسي** — اجتاز التطبيق اختبارات التشغيل المحلي. يتطلب الإطلاق ترقية Laravel 10 المنتهي الدعم ومعالجة تنبيهات الحزم المتبقية. اقرأ [سجل التحسينات والأولويات](docs/IMPROVEMENTS.md) و[مقارنة الكود](https://github.com/MR7PRO/laravel-production-audit/compare/1acc58824f22bdcdd5f0ee7cea7f613e3a04f7a2...34a7c43c2ffa17074b6a35e04e3ff5238f381312).

| المؤشر | قبل الإصلاح | بعد الإصلاح |
|---|---:|---:|
| نجاح اختبارات المنشورات نفسها | 5 من 12 | 12 من 12 |
| وسيط معالجة الصفحة الأولى | 43.735 ms | 19.751 ms |
| ارتفاع ذروة ذاكرة PHP فوق بداية الطلب | 4,971,056 بايت | 2,811,120 بايت |
| المنشورات المعروضة من أصل 500 | 500 | 20 مع تنقّل |
| عدد استعلامات الصفحة | 2 | 2 |
| تنبيهات Composer بما فيها التطوير | 106 | 42 |
| حزم npm المتأثرة | 19 | 6 |

**نجحت الحزمة الكاملة في 37 اختبارًا و121 تحققًا**، وتكررت النتيجة من نسخة جديدة. يعرض [تقرير الأداء](docs/PERFORMANCE_REPORT.md) ظروف القياس وحدوده.

## ملفات التسليم

| التقرير | ما يثبته |
|---|---|
| [SECURITY_REPORT.md](docs/SECURITY_REPORT.md) | صلاحيات المالك والبريد والتحقق من التنبيهات الكاذبة والمخاطر المتبقية |
| [PERFORMANCE_REPORT.md](docs/PERFORMANCE_REPORT.md) | الزمن والذاكرة والتخزين المؤقت وعينات القياس |
| [DATABASE_REPORT.md](docs/DATABASE_REPORT.md) | استعلامات Eloquent وخطة SQLite والفهرس القابل للتراجع |
| [CODE_REVIEW_REPORT.md](docs/CODE_REVIEW_REPORT.md) | حدود المسؤوليات وتوحيد التحقق |
| [TESTING_REPORT.md](docs/TESTING_REPORT.md) | اختبارات الحالات الوظيفية والحدود وتجربة المتصفح |
| [IMPROVEMENTS.md](docs/IMPROVEMENTS.md) | أسباب المشاكل وأولوياتها ونتائج الإصلاح وروابط الالتزامات |
| [SKILLS.md](docs/SKILLS.md) | مصادر المهارات الخمس وتطبيقها في Codex وإعادة الفحص |

[القياسات الأولى](docs/evidence/before) · [نتائج إعادة الفحص](docs/evidence/after) · [الاختبارات الجديدة](tests/Feature/ChirpTest.php) · [المهارات المثبتة](.claude/skills)

## التشغيل المحلي

التجربة موثقة على PHP 8.2.32 وComposer 2 وNode.js 24 وnpm 11. يلزم تفعيل PDO SQLite وSQLite3 وmbstring وXML وDOM وOpenSSL وإضافات Laravel المعتادة. يتطلب التثبيت اتصالًا بمستودعات الحزم. أوامر إعداد البيئة التالية مخصّصة لنسخة جديدة فقط.

```bash
git clone https://github.com/MR7PRO/laravel-production-audit.git
cd laravel-production-audit
php -r "copy('.env.example', '.env'); touch('database/database.sqlite');"
php -r "file_put_contents('.env', str_replace(['DB_CONNECTION=mysql', 'DB_DATABASE=laravel'], ['DB_CONNECTION=sqlite', 'DB_DATABASE='.realpath('database/database.sqlite')], file_get_contents('.env')));"
composer install --no-interaction --prefer-dist
php artisan key:generate
php artisan migrate
npm ci --ignore-scripts --no-audit --no-fund
npm run build
php artisan test
php artisan serve --host=127.0.0.1 --port=8000
```

1. افتح [صفحة التسجيل المحلية](http://127.0.0.1:8000/register) بحساب تجريبي. يستخدم القالب MAIL_MAILER=log.
2. افتح أحدث رابط تحقق في `storage/logs/laravel.log` على الجهاز نفسه. لا تشارك الرابط أو ملف البيئة أو السجل.
3. اختر **Chirps**، واكتب رسالة ثم عدّلها واحذفها من قائمة النقاط. لا توجد بيانات دخول ثابتة.
4. لإعادة الاختبارات فقط، استخدم `php artisan test --filter=ChirpTest`. عند وجود إعدادات مخبأة في نسخة التطوير نفّذ `php artisan config:clear` أولًا.

![لقطة فعلية من النسخة المحلية ببيانات تجريبية](docs/evidence/after/feed.png)

## حدود العمل

استخدم Codex خمس مهارات جاهزة، وفصل جمع الأدلة عن تعديل التطبيق. استُعملت بيانات اصطناعية وطلبات محلية. لم يُنشر التطبيق على خادم عام ولم تُجر اختبارات ضغط أو فحوص لخدمة خارجية. لا يشمل المستودع ملفات البيئة أو قاعدة البيانات المحلية أو مجلدات تبعيات التشغيل.
