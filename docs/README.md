# دليل الوثائق

هذا المجلد يحتوي على الوثائق الأساسية لفهم المشروع، مع التركيز على البنية التقنية، سير التطوير، والأنماط المتبعة داخل SmartSys.

## محتويات الوثائق

- [قائمة النشر وبوابة الإصدار](../DEPLOYMENT_CHECKLIST.md) — المصدر الحالي لحالة الجاهزية والخطوات المطلوبة قبل التسليم.
- [DEVELOPER_GUIDE.md](./DEVELOPER_GUIDE.md) — دليل التطوير العام، نقطة بداية للمطور الجديد.
- [DEVELOPER_HANDOFF.md](./DEVELOPER_HANDOFF.md) — حالة التحقق الحالية والخطوات المتبقية للمطور قبل اختبار السيرفر والنشر.
- [ETA_INTEGRATION.md](./ETA_INTEGRATION.md) — أساس تكامل ETA المصري، متطلبات PreProduction وحدود التوقيع والإرسال.
- [PROJECT_ARCHITECTURE.md](./PROJECT_ARCHITECTURE.md) — وصف بنية المشروع وطبقات التطبيق.
- [AUDIT_TRAIL.md](./AUDIT_TRAIL.md) — سجل المراجعات والتنقيحات المهمة.
- [PERMISSIONS.md](./PERMISSIONS.md) — نظرة على صلاحيات المستخدم ونطاق الوصول.
- [تقرير الاختبارات الحية للصلاحيات 2026-12-04](./live-permissions-test-report-2026-12-04.md) — نتائج اختبار الأدوار الحية وسجلات QA المحفوظة والبنود غير المكتملة.
- [SETTINGS_REFERENCE.md](./SETTINGS_REFERENCE.md) — إشارات الإعدادات العامة.
- [LIQUIDITY_POLICY.md](./LIQUIDITY_POLICY.md) — سياسة السيولة والاستقرار المالي.
- [OWNER_CONTRIBUTIONS.md](./OWNER_CONTRIBUTIONS.md) — ملاحظات المساهمة وصاحب المشروع.
- [PLATFORM_ADMINISTRATION.md](./PLATFORM_ADMINISTRATION.md) — إدارة المستأجرين، تدقيق المنصة، ومراقبة Railway.
- [RAILWAY_DEPLOYMENT.md](./RAILWAY_DEPLOYMENT.md) — نشر Railway (API + MySQL + Cloudflare Pages).
- [RAILWAY_PRODUCTION_SETUP.md](./RAILWAY_PRODUCTION_SETUP.md) — إعداد الإنتاج على Railway.
- [SCALABILITY.md](./SCALABILITY.md) — السعة والأداء.
- [multi-currency.md](./multi-currency.md) — دعم العملات المتعددة.

## مبدأ التنظيم

- توضع الوثائق التشغيلية المهمة هنا.
- تُبقي الوثائق العامة في الجذر على الحد الأدنى فقط.
- تُحذف الملفات المتكررة أو المؤقتة بعد نقل المعلومات الضرورية إلى هذه الوثائق الأساسية.

## نقطة البداية

لأي مطور جديد، أفضل بداية هي:

1. قراءة [DEVELOPER_GUIDE.md](./DEVELOPER_GUIDE.md)
2. قراءة [PROJECT_ARCHITECTURE.md](./PROJECT_ARCHITECTURE.md)
3. مراجعة [database/README.md](../database/README.md)
4. التشغيل المحلي باستخدام تعليمات [README.md](../README.md)
5. قبل أي نشر، نفّذ [قائمة النشر وبوابة الإصدار](../DEPLOYMENT_CHECKLIST.md).
