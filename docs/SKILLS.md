# مصادر المهارات وسجل الاستخدام

استُخدم Codex في مساحة العمل السحابية. حُفظت خمس مهارات منشورة مسبقًا في [مجلد المشروع](../.claude/skills) مع ملفات التعليمات والمراجع وتراخيص MIT. قُرئت التعليمات وطُبّقت على المشروع مباشرة، وشُغّلت سكربتات المهارات الأربع التي تُرفق سكربتات. لا يتطلب ذلك تثبيت Claude Code.

| المجال | المهارة المثبتة | التطبيق والدليل |
|---|---|---|
| الأمان | [laravel-security-review](../.claude/skills/laravel-security-review/SKILL.md) | قراءة ساكنة محلية ومراجعة الوسيط والسياسة والتحقق والحزم. [قبل](evidence/before/laravel-security-review.json) · [بعد](evidence/after/laravel-security-review.json) |
| الأداء | [laravel-performance](../.claude/skills/laravel-performance/SKILL.md) | مراجعة الإعدادات والتحميل والذاكرة، وقياس صفحة حقيقية داخل التطبيق. [قبل](evidence/before/laravel-performance.json) · [بعد](evidence/after/laravel-performance.json) |
| قاعدة البيانات | [eloquent-n-plus-one](../.claude/skills/eloquent-n-plus-one/SKILL.md) | تحليل سجل طلب واحد ومقارنته بخطة SQLite. [قبل](evidence/before/eloquent-n-plus-one.json) · [بعد](evidence/after/eloquent-n-plus-one.json) |
| جودة الكود | [laravel-best-practices](../.claude/skills/laravel-best-practices/SKILL.md) | مراجعة القواعد مقابل الكود ثم الفرق. لا يوجد سكربت لهذه المهارة. [قبل](evidence/before/review.md) · [بعد](evidence/after/review.md) |
| الاختبارات | [laravel-testing](../.claude/skills/laravel-testing/SKILL.md) | رصد أنماط الاختبار، ثم مقارنة التغطية بالمسارات وتشغيل PHPUnit. [قبل](evidence/before/laravel-testing.json) · [بعد](evidence/after/laravel-testing.json) |

## أصل النسخ وسلامة التشغيل

- [Saizul Amin · laravel-php-skills](https://github.com/saizul/laravel-php-skills/tree/7424ec98c3c51f1035b7117a32dcd4aef012fa72/skills) مصدر المهارات ذات السكربتات. نُسخت المجلدات كما هي وأُرفق ترخيص المصدر مع كل منها. روجعت الاستيرادات وعمليات القراءة والكتابة ونقاط الدخول قبل التشغيل. تقرأ البرامج المحلية ملفات المشروع أو سجل استعلامات اصطناعي وتكتب النتائج إلى المخرج القياسي.
- [Laravel Boost](https://github.com/laravel/boost/tree/1caa4f209ed16a0d0cee120813db9f9af078c522/.ai/laravel/skill/laravel-best-practices) مصدر قواعد المراجعة. نُقلت القواعد بصيغة Markdown. حُوّلت قوالب Blade المرفقة إلى ملفات md لتعمل روابط الفهرس دون تثبيت Boost، واستُبدلت تعليمات طباعة الأوامر بنصوصها. بقي ملف SKILL.md الأصلي. استُبعدت تقنيات الإصدارات الأحدث غير المناسبة لـLaravel 10.
- حُصرت التجربة في قاعدة محلية ومستخدمين وهميين. بخلاف تنزيل الحزم والرجوع إلى فهارس التنبيهات، لم تُوجَّه الفحوص إلى خدمة خارجية. تُستخدم المراجع كإرشادات، ولا تُنفّذ أمثلتها تلقائيًا.

## إعادة الفحص

بعد خطوات التشغيل في [README](../README.md)، استخدم Python 3.10 أو أحدث وPHP 8.2. اختر مجلدًا جديدًا حتى تبقى أدلة التسليم الأصلية محفوظة.

```bash
python tools/measure.py storage/app/recheck
python tools/review.py storage/app/recheck
php artisan test
composer audit --locked
npm audit
```

تخرج أدوات الفحص الساكن بالرمز 1 عند تجاوز عتبة التنبيهات. يحفظ [مشغّل المراجعة](../tools/review.py) JSON للرمزين 0 و1 ويتوقف عند إخفاق تقني. يُقرأ كل تنبيه في سياقه. تُعاد مهارة المراجعة الخامسة بفتح قواعدها ومقارنة الفرق مع [قائمة المراجعة](evidence/after/review.md). قد تتغير أعداد التنبيهات مع تحديث قواعد البيانات العامة.

لإعادة القياس الأصلي استخدم نسخة منفصلة من الالتزام `c1f8100` مع خطوات التثبيت ذاتها واضبط البريد محليًا على log. لإعادة إخفاقات الاختبارات استخدم `1acc588` في نسخة منفصلة، وشغّل اختبارات المنشورات وحدها. لا تُشغّل نسخة البداية على واجهة عامة.

## تطبيق منهج المساق

من مرجع Professional Vibe Coding المرفق استُخدمت فكرة إعادة استعمال المهارات من المحاضرة 006، وضبط نطاق التغيير من 012، وتثبيت شروط القياس من 015، وتتبع السبب من 017. بدأ العمل بقراءة مستقلة عن الإصلاح وأُعيدت الاختبارات نفسها بعد التغيير.
