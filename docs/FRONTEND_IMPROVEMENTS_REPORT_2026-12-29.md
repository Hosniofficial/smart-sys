# تقرير الفروقات والتحسينات ومراجعة PRs #17–#20 — SmartSys

> التاريخ: 2026-12-29
>
> النطاق: التغييرات التي جُمعت في PRs #17–#20، مع فحص `SmartSys-Frontend` والـ backend المرتبط بها.
>
> حالة المستند: تحديث بعد مراجعة المصدر والفحص المحلي. حُفظت التصحيحات في commit على الفرع الحالي؛ لم يُنفذ merge.

---

## 1. الخلاصة التنفيذية

- **PR #17 و#18 و#19 مدموجان في `main`**، أما **PR #20 ما زال مفتوحًا** ولم تُدمج تغييرات رأسه في `main`.
- توحيد الأنماط والحركات المشتركة (Priority 4) **مكتمل ودُفع** في commit `f631260` داخل PR #20 فقط؛ لم تُعد إنشاؤها خلال هذه المراجعة.
- كشفت المراجعة **أربع مشكلات في تغييرات مدموجة**: ثلاثة أخطاء تشغيلية/توقيتية ومشكلة مظهر في بطاقات KPI، بالإضافة إلى **مشكلة في backend** أُصلحت فقط في PR #20.
- حُفظت **التصحيحات التي يمكن تأكيدها من المصدر** في commit على الفرع الحالي لمعالجة المشكلات المؤكدة. هذه التغييرات ليست جزءًا من `main` بعد.
- الفحص المحلي الحديث ناجح: ESLint، فحص `no-undef`، الاختبارات **55/55**، والبناء الإنتاجي. آخر CI معروف قبل هذه التصحيحات كان `UNSTABLE` بسبب قفل الحساب، وليس بسبب فشل اختبارات الكود.

> **مهم:** نجاح الفحص المحلي لا يعني أن PR #20 جاهز للدمج؛ يلزم إجراء اختبارات PHP وCI بعد حل قفل الحساب، ومراجعة بصرية نهائية للتغييرات التجميلية.

---

## 2. الحالة الفعلية للـ Pull Requests

| PR | الحالة | الـ commit/merge | نطاق التغييرات | هل هو في `main`؟ |
|---|---|---|---|---|
| **#17** | **MERGED** | merge `f04a4fd58ac34d258b76fc68a366b94af59da4fe` | 68 ملفات، +1609/−470: أدوات فحص، ESLint، تنظيف DRY، تغييرات backend | **نعم** |
| **#18** | **MERGED** | merge `6fa4c8961df03f7c735586fa14bd65877e935031` | 23 ملفات، +326/−397: `StatCard`/`StatCardB` وحذف `BaseSkeleton` | **نعم** |
| **#19** | **MERGED** | merge `da12d34273e7159a4de936bc9a208d5011eb8b56` | ملفان، +10/−24: ترحيل Customers وSuppliers إلى `StatCardB` | **نعم** |
| **#20** | **OPEN / UNSTABLE** | رأس المراجعة `f631260721adfbe741d4c5a58ee354e4962f883f` | 64 ملفات، +220/−574 بالنسبة إلى `main` قبل التصحيحات اللاحقة | **لا** |

**مرجعية المقارنة:** `origin/main` عند المراجعة هو `da12d34273e7159a4de936bc9a208d5011eb8b56`، ورأس PR #20 عند المراجعة هو `f631260721adfbe741d4c5a58ee354e4962f883f`. حُفظت التصحيحات اللاحقة فوقه في الفرع الحالي.

### commits الخاصة بـ PR #20 فقط

| Commit | المحتوى | الحالة |
|---|---|---|
| `1cd4bfb` | توسيع `StatCardB` وترحيل خمس صفحات | ما زال في PR #20 فقط |
| `b6e06a5` | استخدام `getAccounting()` داخل `getGLAccountByCode` | ما زال في PR #20 فقط |
| `f631260` | توحيد الأنيمشن و`scrollbars` (Priority 4) | مكتمل ودُفع، لكنه ما زال في PR #20 فقط |

---

## 3. حالة بطاقات KPI ومكوّنات `StatCard`

### 3.1 أرقام موثّقة من المصدر

| حالة الشجرة | عدد الصفحات التي تستخدم `StatCardB` | `ProductManagement` |
|---|---:|---|
| `main` بعد PR #19 | **20** | يستخدم `StatCard` (Design A) في النسخة المدموجة |
| رأس PR #20 `f631260` | **25** | يستخدم `StatCard` أيضًا |
| شجرة المراجعة المحلية بعد التصحيح | **26** | **يستخدم `StatCardB`** لاستعادة مظهره الأصلي |

`StatCard.vue` ما زال موجودًا في شجرة المراجعة المحلية، لكن **لا توجد صفحة تستخدمه حاليًا**. `BaseSkeleton.vue` حُذف في PR #18 ولا توجد مراجع له في المصدر الحالي.

### 3.2 ما هو مدموج فعلًا

- **PR #18:** تغيّرت 19 صفحة؛ **18** منها استخدمت `StatCardB`، و`ProductManagement` استخدم `StatCard`.
- **PR #19:** `CustomersManagement` و`SuppliersManagement` استخدمت `StatCardB`؛ لذلك لم تعد هاتان الصفحتان «مؤجلتين».
- المجموع في `main` بعد #19: **20 صفحة** تستخدم `StatCardB`.

### 3.3 ما هو موجود فقط في PR #20

تم في `1cd4bfb` ترحيل هذه الصفحات الخمس، مع props إضافية مثل `valueSize` و`valueColor` و`cardPadding` و`iconSize` و`leadingNone`:

- `reports/AccountingReports.vue`
- `reports/InventoryValueBybranch.vue`
- `superadmin/Plans.vue`
- `superadmin/Subscriptions.vue`
- `vouchers/CashVouchers.vue`

لذلك العبارة القديمة التي كانت تترك هذه الصفحات `inline` **غير صحيحة**؛ لكنها ما زالت غير مدموجة في `main` حتى دمج PR #20.

### 3.4 الصفحات ذات KPI المخصص

لم تعد كل بطاقات KPI موحّدة، ولا يجوز ادعاء «صفر تغيير بصري» لكل التطبيق. ما زالت هناك بطاقات مخصصة/`inline` في صفحات مثل:

`AccountStatement`، `ContactDetails`، `CashierDashboard`، `Dashboard`، `CashVouchersReport`، `InventoryValueReport`، `ProfitLossReport`، `SalesAnalyticsReport`، `SalesSummaryReport`، `admin/DataIntegrity` و`superadmin/Tenants`.

هذه الحالات تحتاج مراجعة بصرية مستقلة قبل توحيدها؛ ليست كل نسخة مطابقة لـ `StatCardB`.

---

## 4. نتائج المراجعة الشاملة

### 4.1 مشكلات مدموجة مؤكدة من المصدر

| الأولوية | الموقع | المشكلة والأثر | الإجراء المحلي |
|---|---|---|---|
| عالية | `views/returns/ReturnsManagement.vue` | PR #17 حذف استيراد `formatDateUsingNativeLocale` مع استمرار `formatDate` في استدعائه. يمكن أن يحدث `ReferenceError` عند عرض نتائج البحث. | أُعيد الاستيراد. |
| عالية | `views/sales/SalesApprovals.vue` | PR #17 حذف `let isMounting = true` مع بقاء `isMounting = false` داخل `onMounted`؛ إسناده في وضع strict mode يسبب `ReferenceError`. | حُذف الإسناد والتعليق الميت لأن الـ watcher ذاته أُزيل سابقًا. |
| عالية | `views/reports/AuditLogsReport.vue` | `watch(sortedLogs, ..., { immediate: true })` كان قبل `const sortedLogs = computed(...)`، ما يسبب `temporal dead zone` عند التهيئة. | نُقل الـ watch بعد تعريف `sortedLogs`. |
| متوسطة/بصرية | `views/products/ProductManagement.vue` (PR #18) | البنية الأصلية كانت Design B (`p-5`، `w-10 h-10`، `rounded-xl`)، بينما الترحيل إلى `StatCard` استخدم Design A مختلفًا (`p-6`، `w-14 h-14`، `rounded-2xl`). | استُخدم `StatCardB` مع `value-size="2xl"` و`mono` و`:card-shadow="false"` لاستعادة المظهر الأصلي. |

### 4.2 مشكلة backend مرتبطة بـ PR #17 و#20

في النسخة المدموجة من PR #17، كان `BaseHandler::getGLAccountByCode()` يستدعي:

```php
$this->accounting->getAccountByCode(...)
```

لكن `$accounting` خاص بـ `BaseHandler` ومحفوظ كـ `null` حتى التهيئة. داخل نطاق `BaseHandler` تكون الخاصية الخاصة متاحة مباشرة، لذلك لا يتم المرور عبر `__get()`؛ كانت قيمتها تبقى `null` قبل استدعاء `getAccounting()`، وكان المسار عرضة لفشل التهيئة الكسول.

**PR #20 commit `b6e06a5` يغيّر الاستدعاء إلى `getAccounting()`**، وهو الإصلاح الصحيح لخطأ Helper داخل `BaseHandler`. مستدعو المساعد (`OpeningBalanceHandler` و`ProductBranchHandler` و`ProductsHandler`) يمرون عبره بعد هذا الإصلاح. الوصول `$this->accounting` من داخل الـ subclasses مسار مختلف: بسبب خصوصية الخاصية في الـ parent قد يمر عبر `__get()`، لكنه لا يثبت تلقائيًا سلامته ويحتاج اختبار PHP مستقلًا. **هذا الإصلاح ما زال فقط في PR #20.**

### 4.3 تنظيفات التوافق التي أُعيد حفظها

- `BranchInventory.vue`: أُعيد `defineEmits(['inventory-updated'])` دون متغير غير مستخدم للحفاظ على العقد الأصلي. الوالد يستمع للحدث، لكن المكوّن لا يحتوي على `emit` مباشر حاليًا؛ لذلك إعادة الإعلان لا تُنفذ الحدث بنفسها، وتحتاج وظيفة الحدث إلى مراجعة مستقلة.
- `fetchSessions`: أُعيد المعامل الاختياري `_force`؛ لا يوجد مستدِع داخل المستودع يمرره، والمعامل لم يكن مستخدمًا في الجسم الأصلي.
- `useHistoryFilters`: أُعيد `_options`؛ جميع المستدعين يمررون `storagePrefix` فقط، ولم يكن `options` مستخدمًا أصلًا.
- `canViewSpecificStatement`: أُعيد `_branchId`؛ لا يوجد مستدِع داخل المستودع يمرره، ولم يكن مستخدمًا في منطق RBAC الأصلي.
- `logger.table`: أُعيد `_label` اختياريًا للمحافظة على توقيع الخدمة.

هذه الإضافات **تعزيز للتوافق** وليست ادعاء بوجود مستدِع مكسور داخل الكود الحالي.

### 4.4 مشكلات سابقة لم تُنشئها PRs #17–#20

- `services/logger.js` كان يستخدم `getLocalDateISO()` دون استيراد؛ أُضيف الاستيراد محليًا.
- `ReturnsManagement.vue` كان يحتوي على `typeof productStore !== 'undefined'` دون تعريف `productStore`؛ لذلك كان شرط إبطال الكاش غير مفعّل. أُنشئ الـ store عبر `useProductStore()` محليًا لتفعيل الإبطال المقصود. (`typeof` نفسه يمنع `ReferenceError`، لكن الإبطال كان متوقفًا.)

### 4.5 مراجع القوالب التي تحتاج مراجعة مستقلة

فحص compiler و diff أظهر ملاحظات استاتية موجودة أيضًا قبل PRs #17–#20؛ لذلك لا تُصنّف كتراجعات أدخلتها هذه PRs:

- `AccountStatement.vue`: compiler يحوّل `agingBreakdown` إلى `_ctx.agingBreakdown`، ولا يوجد تعريفه في `<script setup>`؛ التعريف الموجود هو `agingCounts` بمفاتيح مختلفة. هذه **ملاحظة استاتية سابقة** تحتاج تأكيد runtime عند عرض شبكة aging وتصحيحًا مستقلًا.
- `CashVouchers.vue`: compiler يحوّل `loadVouchers()` إلى `_ctx.loadVouchers()`، ولا توجد دالة بهذا الاسم؛ الدالة المعرّفة هي `fetchVouchers()`، والمرجع موجود أيضًا قبل هذه PRs. هذه ملاحظة استاتية سابقة عند تغيير حجم الصفحة، وليست تراجعًا أدخلته هذه PRs.
- `VoucherForm.vue`: `voucherDateRef` و`$emit` و`$slots` و`$attrs` ليست أدلة كافية على عطل؛ بعضها APIs صالحة في Vue أو template refs تحتاج تحققًا runtime. لم تُدرج في قائمة الأعطال المؤكدة.

---

## 5. فحص الـ API وbackend

- فحص المستدعين لـ `fetchSessions`: الاستخدامات الحالية تمرر صفرًا أو معاملة `params` فقط.
- فحص المستدعين لـ `useHistoryFilters`: جميع الاستخدامات الحالية تمرر `storagePrefix` فقط.
- فحص `canViewSpecificStatement`: لا يوجد مستدِع مباشر داخل `src` حاليًا؛ أُعيد التوقيع العام للحفاظ على التوافق.
- `config/database.php`: بعد PR #17 أصبح مصنع اتصال للـ PDO. الفحص الاستاتيكي للشجرة المراجعة لم يجد مستدعات مؤكدة لطرق `query`/`insert`/`update`/`selectWhere`/`delete` المحذوفة من wrapper `Database`؛ الاستخدامات الظاهرة لـ `query` تعود إلى كائنات `PDO`، لكن هذا لا يستبعد مستدعين خارجيين أو ديناميكيين.
- حالات إنشاء `Database` الواضحة هي `config/container.php` و`api/v1/crons/align_subscriptions_cron.php`، وكلاهما يقرأ `->pdo` فقط. و`BaseContactHandler` و`SubscriptionMiddleware` يفكان المغلّف إلى `pdo` أيضًا. أما `api/v1/crons/daily_expiry_alerts.php` فيستورد الملف لكنه ينشئ `PDO` مباشرة ولا يستخدم wrapper المحذوف.
- إزالة الحقن الضمني لـ `tenant_id` من مساعدات Wrapper تغير السلوك: أي مستدِع خارجي أو مسار لم يُراجع قد يفقد عزل المستأجر. يجب مراجعة قيود `tenant_id` في الاستعلامات الخام واختبارها، ولا ينبغي اعتبار تعليق الملف دليلًا كافيًا على السلامة.
- هذا فحص استاتيكي فقط: لم تتوفر `php` أو `composer` محليًا، لذلك لم تُنفذ PHPUnit أو فحص النمط PHP هنا.

---

## 6. فحص الأنيمشن والحركات المشتركة

- `shared-animations.css` واستيراده في `main.js` موجودان في PR #20 فقط، ولم يُعاد إنشاؤهما.
- فحص المصدر: لا توجد مراجع animation غير محلولة؛ الـ keyframes المحذوفة التي بقيت مراجعًا لها مطابقة للتعريفات المشتركة.
- التنويعات المحلية المختلفة، ومنها `modalIn` في `StockTransferModal.vue` و`StockAdjustmentModal.vue`، ما زالت محفوظة.
- فحص CSS بعد البناء الإنتاجي: **0 مراجع animation غير محلولة**، والتعريفات المشتركة `dropdownIn` و`fadeInRise` و`modalIn` حاضرة.
- اسم `fadeInRise` مقصود لتجنب تعارضه مع Tailwind utility `fadeIn` في `tailwind.config.js`.

---

## 7. التحقق المحلي وCI

### نجح محليًا بعد التصحيحات

| الأمر/الفحص | النتيجة |
|---|---|
| `npm run lint` | ✅ ناجح |
| `npx eslint src --rule 'no-undef: error'` | ✅ ناجح، 0 أخطاء |
| `npm test` | ✅ **55/55** |
| `npm run build` | ✅ ناجح؛ تحذير حجم chunks فقط |
| فحص animation في CSS المبني | ✅ 0 مراجع غير محلولة |
| `git diff --check` | ✅ ناجح |

### CI الحالي

تشغيل `52784978413` على رأس `f631260`:

- `PHP 8.1 tests`: fail
- `PHP 8.2 tests`: fail
- `Frontend build`: fail
- `Cloudflare Pages`: pass

الملاحظات (`annotations`) الخاصة بالـ jobs توضح أن سبب الفشل هو:

> The job was not started because your account is locked due to a billing issue.

لذلك **هذه ليست نتائج اختبارات فشلها الكود**، وكانت قبل commit التصحيحات؛ لا تُستخدم بدل تحقق CI جديد على رأس الفرع الحالي. تحميل السجلات عبر GitHub يعود `EOF` في هذه البيئة، لكن الملاحظات متاحة وموثقة أعلاه.

---

## 8. الحالة النهائية والخطوات المتبقية

- [x] توثيق PRs #17–#19 كـ **MERGED** وPR #20 كـ **OPEN**.
- [x] توثيق Priority 4 كـ مكتملة ودُفعت داخل PR #20 فقط.
- [x] تصحيح المشكلات المحلية التي أكدها المصدر.
- [x] نجاح الفحص المحلي للواجهة والاختبارات والبناء.
- [ ] حل قفل الحساب/الفوترة ثم إعادة CI واختبارات PHPUnit على PR #20.
- [ ] دمج PR #20 فقط بعد نجاح CI والمراجعة النهائية.
- [ ] تنفيذ QA بصري للـ KPI المتبقية قبل ادعاء توحيد شامل أو «صفر تغيير بصري».
- [x] حُفظت التغييرات المحلية في commit على الفرع الحالي، دون دمج PR #20.

> **الخلاصة:** التحسينات ليست كلها تجميلية؛ بعضها كشف أخطاء حقيقة في تغييرات مدموجة. التصحيحات المحلية تعالج ما يمكن تأكيده من المصدر، لكن حالة `main` وPR #20 يجب أن تظل منفصلة بوضوح.
