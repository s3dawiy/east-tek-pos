# تقرير شامل بجميع الملفات المعدلة (Comprehensive Changes Report)

يقدم هذا التقرير توثيقاً دقيقاً وشاملاً لكافة الملفات التي تم تعديلها في المشروع، مقسمة حسب المهام البرمجية والوظيفية التي تم إنجازها.

---

## فهرس المهام المنجزة

1. [المهمة 1: تغيير مسمى «المستحق / المتبقي» إلى «مرجوع» في فواتير وعمليات الإرجاع](#1-المهمة-الأولى-تغيير-المستحق-إلى-مرجوع-في-فواتير-الإرجاع)
2. [المهمة 2: تفعيل التفاعل المباشر للشريط العلوي وتسمية «مرتجعات»](#2-المهمة-الثانية-ربط-الشريط-العلوي-وتعديل-كلمة-مرتجعات)
3. [المهمة 3: إصلاح مشكلة عدم ظهور بيانات تقرير ملخص المندوبين](#3-المهمة-الثالثة-إصلاح-تقرير-ملخص-المندوبين)

---

## 1. المهمة الأولى: تغيير «المستحق» إلى «مرجوع» في فواتير الإرجاع

**الهدف:** عند إجراء عملية إرجاع (أو إذا كان إجمالي الفاتورة سالباً)، يجب أن تظهر خانة المتبقي/المستحق تحت مسمى **«مرجوع»** في شاشة نقطة البيع، ونافذة الدفع، وقوالب الطباعة الحرارية والعادية (A4)، وتقارير المبيعات.

### الملفات المعدلة:

#### 1. [InvoiceTemplateController.php](file:///c:/xampp/htdocs/pos.east-tek/app/Http/Controllers/API/InvoiceTemplateController.php)
* **المسار:** `app/Http/Controllers/API/InvoiceTemplateController.php`
* **نوع التعديل:** Backend / Printing Controller
* **التفاصيل:** تعديل دالة `getInvoiceTemplateData` ودوال معالجة قوالب الفواتير بحيث يتم فحص حالة الفاتورة؛ إذا كانت فاتورة إرجاع (`returns` أو `total < 0`)، يتم استبدال نص تسمية حقل الاستحقاق `due_amount` بكلمة **«مرجوع»** بدلاً من «المستحق».

#### 2. [InvoiceTemplateTrait.php](file:///c:/xampp/htdocs/pos.east-tek/app/Http/Traits/InvoiceTemplateTrait.php)
* **المسار:** `app/Http/Traits/InvoiceTemplateTrait.php`
* **نوع التعديل:** Backend / Trait
* **التفاصيل:** تحديث دالة بناء نصوص واستبدال متغيرات القالب (`templateVariableReplacement`) لفرض كلمة **«مرجوع»** كقيمة لحقل `due` و `due_amount` عند طباعة فواتير الإرجاع.

#### 3. [SalesController.php](file:///c:/xampp/htdocs/pos.east-tek/app/Http/Controllers/API/SalesController.php)
* **المسار:** `app/Http/Controllers/API/SalesController.php`
* **نوع التعديل:** Backend / Sales API
* **التفاصيل:** في دالة جلب قائمة المبيعات ومراجعة حالات الدفع، تم إضافة شرط لتغيير `payment_status` إلى **«مرجوع»** إذا كان إجمالي الفاتورة سالباً أو كانت عملية إرجاع.

#### 4. [ReportController.php](file:///c:/xampp/htdocs/pos.east-tek/app/Http/Controllers/API/ReportController.php)
* **المسار:** `app/Http/Controllers/API/ReportController.php`
* **نوع التعديل:** Backend / Reports API
* **التفاصيل:** في تقارير المبيعات، ضبط حالة الفاتورة على **«مرجوع»** للفواتير المرتجعة تلقائياً.

#### 5. [app.blade.php](file:///c:/xampp/htdocs/pos.east-tek/resources/views/layouts/app.blade.php)
* **المسار:** `resources/views/layouts/app.blade.php`
* **نوع التعديل:** Blade Template
* **التفاصيل:** تحديث نصوص الترجمة الممررة لواجهة Vue لربط نصوص الاستحقاق بالإرجاع.

#### 6. [PaymentDetails.vue](file:///c:/xampp/htdocs/pos.east-tek/resources/assets/js/components/salesOrReceives/payment/PaymentDetails.vue)
* **المسار:** `resources/assets/js/components/salesOrReceives/payment/PaymentDetails.vue`
* **نوع التعديل:** Vue Component
* **التفاصيل:** في شاشة تفاصيل الدفع وإتمام الفاتورة، تم تعديل عنوان حقل المبلغ المتبقي ليظهر **«مرجوع»** ديناميكياً إذا كانت الفاتورة إرجاعاً أو إجمالي المبلغ بالسالب:
  ```html
  {{ returnCondition || grandTotal < 0 ? 'مرجوع' : trans('lang.due') }}
  ```

#### 7. [PaymentDetailsMixin.js](file:///c:/xampp/htdocs/pos.east-tek/resources/assets/js/components/salesOrReceives/mixin/PaymentDetailsMixin.js)
* **المسار:** `resources/assets/js/components/salesOrReceives/mixin/PaymentDetailsMixin.js`
* **نوع التعديل:** Vue Mixin
* **التفاصيل:** تمرير حالة الإرجاع `returnCondition` وتجهيز المتغيرات الحسابية لضمان توافق الدفعات مع المرتجعات.

#### 8. [PrePrintReceipt.vue](file:///c:/xampp/htdocs/pos.east-tek/resources/assets/js/components/salesOrReceives/prePrintReceipt/PrePrintReceipt.vue)
* **المسار:** `resources/assets/js/components/salesOrReceives/prePrintReceipt/PrePrintReceipt.vue`
* **نوع التعديل:** Vue Component
* **التفاصيل:** في معاينة الطباعة العادية، استبدال تسمية المبلغ المستحق بـ **«مرجوع»** للفواتير المرتجعة.

#### 9. [ThermalPreprintReceipt.vue](file:///c:/xampp/htdocs/pos.east-tek/resources/assets/js/components/salesOrReceives/prePrintReceipt/ThermalPreprintReceipt.vue)
* **المسار:** `resources/assets/js/components/salesOrReceives/prePrintReceipt/ThermalPreprintReceipt.vue`
* **نوع التعديل:** Vue Component
* **التفاصيل:** في معاينة طباعة الإيصال الحراري (POS Thermal Receipt)، استبدال تسمية المبلغ المستحق بـ **«مرجوع»**.

---

## 2. المهمة الثانية: ربط الشريط العلوي وتعديل كلمة «مرتجعات»

**الهدف:**
1. جعل شريط التنقل العلوي الأيسر (Breadcrumb) مربوطاً وتفاعلياً بنسبة 100% بحيث يحدّث اسمه فوراً عند اختيار أي عنصر من القائمة المنبثقة (المبيعات، مرتجعات، قائمة المبيعات، قائمة الشحنات، نوع العميل، السجل النقدي).
2. إظهار كلمة **«مرتجعات»** (بدون «الـ») بدلاً من «المبيعات» أو «المرتجعات».
3. حل خطأ Intelephense في [footer.blade.php](file:///c:/xampp/htdocs/pos.east-tek/resources/views/layouts/include/footer.blade.php).

### الملفات المعدلة:

#### 10. [footer.blade.php](file:///c:/xampp/htdocs/pos.east-tek/resources/views/layouts/include/footer.blade.php)
* **المسار:** `resources/views/layouts/include/footer.blade.php`
* **نوع التعديل:** Blade Template / Script Cleanup
* **التفاصيل:**
  - **حذف الكود المعطل للتفاعلية:** تم حذف أكواد JavaScript يدوية كانت تنفذ عند `DOMContentLoaded` وتقوم بالكتابة المباشرة (`salesLink.innerHTML = "المبيعات"`)، مما كان يكسر الـ Virtual DOM لـ Vue.js ويجعل الشريط يظل ثابتاً ولا يتغير.
  - **حل خطأ `Undefined method getAppPublicPath`:** تعديل `@inject('app', ...)` إلى `@inject('settingApp', ...)` وإضافة توثيق PHPDoc المناسب لتلافي التعارض مع متغير لارافيل المحجوز `$this->app`.

#### 11. [custom.php](file:///c:/xampp/htdocs/pos.east-tek/resources/lang/arabic/custom.php)
* **المسار:** `resources/lang/arabic/custom.php`
* **نوع التعديل:** Localization
* **التفاصيل:** تعيين `'returns' => 'مرتجعات'` لضمان ظهور الكلمة بشكل نقي وموحد في جميع القوائم والنوافذ المنبثقة وعناوين الصفحات.

#### 12. [SalesOrPurchaseMixin.js](file:///c:/xampp/htdocs/pos.east-tek/resources/assets/js/components/salesOrReceives/mixin/SalesOrPurchaseMixin.js)
* **المسار:** `resources/assets/js/components/salesOrReceives/mixin/SalesOrPurchaseMixin.js`
* **نوع التعديل:** Vue Mixin
* **التفاصيل:**
  - تعديل دالة `getSalesOrReturnTypeName` ودالة `getReceiveOrReturnTypeName` لترجع مباشرة الكلمة المحددة: **`مرتجعات`** عند اختيار نمط الإرجاع.
  - التأكد من تفاعلية `salesOrReturnType` وتحديثها الفوري عند الضغط على أي عنصر في النافذة.

#### 13. [SalesOrPurchase.vue](file:///c:/xampp/htdocs/pos.east-tek/resources/assets/js/components/salesOrReceives/SalesOrPurchase.vue)
* **المسار:** `resources/assets/js/components/salesOrReceives/SalesOrPurchase.vue`
* **نوع التعديل:** Vue Component
* **التفاصيل:**
  - معالجة الفاصل المزدوج الفارغ (`> >`) بإضافة شرط عدم إظهار عنصر السجل النقدي إذا لم يكن الاسم متوفراً بعد.
  - ترجمة «Main Cash Register» نقياً إلى «السجل النقدي الرئيسي» عبر Vue مباشرة.

---

## 3. المهمة الثالثة: إصلاح تقرير ملخص المندوبين

**الهدف:** حل مشكلة ظهور «تقرير ملخص المندوبين» فارغاً تماماً وجعله يعرض كافة بيانات المبيعات والمرتجعات والمقبوضات والمتبقي للمندوبين بدقة.

### الملفات المعدلة:

#### 14. [Order.php](file:///c:/xampp/htdocs/pos.east-tek/app/Models/Order.php)
* **المسار:** `app/Models/Order.php`
* **نوع التعديل:** Eloquent Model / Database Query
* **التفاصيل:**
  - **تأمين الترتيب:** فحص معامل `$columnSortedBy` واعتماد `'asc'` افتراضياً عند إرساله فارغاً، مما قضى على خطأ لارافيل القاتل: `InvalidArgumentException: Order direction must be "asc" or "desc"`.
  - **إصلاح فلتر الفروع:** التحقق من أن قيمة الفلتر لا تساوي `'all'` ولا فارغة قبل تطبيق شرط `where('orders.branch_id', ...)`.
  - **شمول فواتير المندوب:** استبدال `where('orders.type', '=', 'agent')` بـ `whereNotNull('orders.agent_id')` وربط جدول المندوبين `join('agents', ...)` لضمان احتساب فواتير المندوبين حتى وإن كانت مسجلة لعملاء في الـ POS.
  - **تحديث `getAgentTotalByType`:** ربط احتساب الإجماليات (مبيعات، مرتجعات، دفعات) بفلتر الفروع في حال تم تحديده.

#### 15. [ReportController.php](file:///c:/xampp/htdocs/pos.east-tek/app/Http/Controllers/API/ReportController.php)
* **المسار:** `app/Http/Controllers/API/ReportController.php`
* **نوع التعديل:** Backend / Reports Controller
* **التفاصيل:**
  - في دالة `agentSummaryReport`: تعيين قيم افتراضية آمنة للمتغيرات (`columnKey`, `columnSortedBy`, `rowLimit`, `rowOffset`) لمنع انهيار الدالة.
  - إضافة مفتاح `filter_key` جنباً إلى جنب مع `name` لصفوف الإجماليات لدعم التصدير والتوافق مع الـ Datatable.

#### 16. [agentsSummaryReports.vue](file:///c:/xampp/htdocs/pos.east-tek/resources/assets/js/components/reports/agentsSummaryReports.vue)
* **المسار:** `resources/assets/js/components/reports/agentsSummaryReports.vue`
* **نوع التعديل:** Vue Component
* **التفاصيل:**
  - تحديد إعدادات الترتيب الافتراضية للجدول لمنع إرسال قيم فارغة:
    `sortedBy: 'name'`, `sortedType: 'ASC'`, `sortingOrder: 'asc'`.
  - ضبط مفتاح الإجماليات: `summationKey: ['name']`.

---

## 4. ملفات البناء والأصول (Compiled Assets)

#### 17. [app.js](file:///c:/xampp/htdocs/pos.east-tek/public/js/app.js)
* **المسار:** `public/js/app.js`
* **نوع التعديل:** JavaScript Bundle
* **التفاصيل:** تم تجميعه تلقائياً عبر أمر `npm run dev` ليحتوي على كافة تعديلات مكونات Vue.js والـ Mixins المحدثة.

---

## ملخص إحصائي للتعديلات

| نوع الملف | عدد الملفات | الملفات |
| :--- | :---: | :--- |
| **PHP Controllers & Traits** | 4 | `InvoiceTemplateController.php`, `InvoiceTemplateTrait.php`, `SalesController.php`, `ReportController.php` |
| **PHP Models** | 1 | `Order.php` |
| **Blade Views** | 2 | `app.blade.php`, `footer.blade.php` |
| **Language Files** | 1 | `custom.php` |
| **Vue Components & Mixins** | 7 | `PaymentDetails.vue`, `PaymentDetailsMixin.js`, `PrePrintReceipt.vue`, `ThermalPreprintReceipt.vue`, `SalesOrPurchase.vue`, `SalesOrPurchaseMixin.js`, `agentsSummaryReports.vue` |
| **Compiled Bundles** | 1 | `app.js` |
| **الإجمالي** | **16 ملفاً** | — |
