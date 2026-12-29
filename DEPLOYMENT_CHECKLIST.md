# قائمة النشر وبوابة الإصدار

هذه هي **بوابة الإصدار** المختصرة: نفّذ البنود بالترتيب قبل أي نشر إنتاجي.
للتفاصيل الكاملة راجع [دليل نشر Railway](docs/RAILWAY_DEPLOYMENT.md) و[إعداد الإنتاج](docs/RAILWAY_PRODUCTION_SETUP.md)، وللمتغيرات راجع [`.env.production.example`](.env.production.example).

> الاستضافة الحالية: الـ API وقاعدة البيانات على **Railway**، والواجهة على **Cloudflare Pages**.
> قاعدة Aiven السابقة حُذفت ولم تعد مصدراً أو خطة رجوع.

---

## 1. قبل الدمج (على الفرع/PR)

- [ ] نجاح CI بالكامل (اختبارات PHP 8.1/8.2 مع MySQL، `composer audit`، بناء الواجهة، `npm audit`).
- [ ] `composer validate --no-check-publish` بلا تحذيرات.
- [ ] تشغيل محلي ناجح: `composer test` و(`npm run test && npm run build` في `SmartSys-Frontend/`).
- [ ] كل migration جديد له اختبار تكامل MySQL ويمر على مخطط اختبار مؤقت.
- [ ] لا أسرار أو ملفات `.env` حقيقية مُضافة إلى Git.

## 2. قاعدة البيانات والنسخ الاحتياطي

- [ ] **نسخة احتياطية حديثة ومُختبَرة الاستعادة** قبل أي migration على الإنتاج.
- [ ] مراجعة migrations المعلّقة: `php database/migrate.php status`.
- [ ] تطبيق migrations في نافذة صيانة، مع التحقق من `MigrationSafetyGuard`.
- [ ] الاحتفاظ بنفس مفاتيح التشفير عند نقل البيانات: `JWT_SECRET`, `JWT_REFRESH_SECRET`, `TWO_FA_ENCRYPTION_KEY`, `ENCRYPTION_KEY`.

## 3. متغيرات الإنتاج (Railway)

- [ ] ضبط كل المتغيرات المطلوبة من [`.env.production.example`](.env.production.example) على خدمة الـ API.
- [ ] `APP_ENV=production` و`APP_DEBUG=false`.
- [ ] `CORS_ALLOWED_ORIGINS` يذكر نطاق الواجهة صراحةً (لا `*` مع `credentials`).
- [ ] `TRUSTED_PROXY_IPS` / `CLIENT_IP_HEADER` مضبوطة لعناوين Proxy الخاصة بـ Railway.
- [ ] مفاتيح جديدة وعشوائية (`openssl rand -hex 32`) — لا قيم `CHANGE_ME`.
- [ ] `PERSIST_DIR=/data` مع Volume مركّب على `/data` للمرفقات.

## 4. بعد النشر (تحقق)

- [ ] `/check` (حياة التطبيق) يستجيب 200 — يغطّيه healthcheck في `railway.toml`.
- [ ] `/health` (جاهزية قاعدة البيانات) يستجيب 200 عبر أداة Uptime.
- [ ] تسجيل دخول حقيقي + جلسة كاشير + عملية بيع/شراء تجريبية على بيئة غير إنتاجية بياناتها.
- [ ] الواجهة على Cloudflare تمرّر `/api/*` بنجاح (لا أخطاء CORS/كوكي).
- [ ] رصد السجلات وSentry (إن كان مفعّلاً) لأي أخطاء بعد النشر.

## 5. التراجع (Rollback)

- [ ] خطة رجوع واضحة: إعادة نسخة الكود السابقة + استعادة النسخة الاحتياطية عند الحاجة.
- [ ] توثيق أي migration غير قابل للتراجع قبل التطبيق.

---

آخر تحديث: 2026-12-29
