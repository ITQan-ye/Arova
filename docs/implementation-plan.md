# وثيقة خطة التنفيذ المنهجية (Master Implementation Plan)
## منصة AROVA لإدارة دورة طلبات تفصيل الأزياء النسائية

---

## 1. المنهجية العامة والتسلسل الصارم

تعتمد خطة التطوير والتنفيذ على إنجاز النظام وفق 10 مراحل متتابعة ومتماسكة، بحيث لا يتم الانتقال إلى مرحلة إلا بعد التأكد من اكتمال سابقتها واختبارها عملياً:

```text
[المرحلة 1: التحليل والتأسيس] ──> (اكتملت الآن)
        │
        ▼
[المرحلة 2: هندسة قاعدة البيانات ونظام المصادقة والصلاحيات]
        │
        ▼
[المرحلة 3: الواجهات العامة والاستكشاف]
        │
        ▼
[المرحلة 4: لوحة العميلة وإنشاء الطلبات وحجز المواعيد]
        │
        ▼
[المرحلة 5: لوحة الخياط وتوثيق الزيارة والمقاسات والتنفيذ]
        │
        ▼
[المرحلة 6: لوحة متجر الأقمشة وإدارة وتجهيز الأقمشة]
        │
        ▼
[المرحلة 7: لوحة الإدارة العامة والموظفين والتقارير]
        │
        ▼
[المرحلة 8: الربط البيني الشامل وتكامل الحالات والإشعارات]
        │
        ▼
[المرحلة 9: الاختبارات الوظيفية ودورة الطلب المتكاملة من الألف للياء]
        │
        ▼
[المرحلة 10: التوثيق النهائي و التشغيل والتسليم]
```

---

## 2. تفصيل مراحل التنفيذ

### المرحلة 1: التحليل والتأسيس (Analysis & Inception) — [الحالة: مكتملة]
- فحص مجلد المشروع والتأكد من البدء النظيف من الصفر.
- قراءة وفحص وثيقة مشروع التخرج (جامعة العلوم والتكنولوجيا - 2026/2027) بشكل كامل ودقيق.
- استخراج المتطلبات الوظيفية وغير الوظيفية، الممثلين، وحالات الاستخدام (UC).
- إعداد وثائق التحليل في مجلد `docs/`:
  - `requirements.md`: المتطلبات الوظيفية وغير الوظيفية ومحددات النطاق.
  - `use-cases.md`: مصفوفة حالات الاستخدام وجدول الربط بالصفحات والجداول.
  - `workflow.md`: دورة حياة الطلب الإحدى عشرة وآلة الحالات وقواعد الانتقال.
  - `database-design.md`: المخطط الهندسي لقاعدة البيانات المحسنة وتفاصيل الحقول والقيود.
  - `implementation-plan.md`: خطة التطوير والمراحل التفصيلية.
- تجهيز البنية التحتية للمجلدات الأساسية للمشروع.

---

### المرحلة 2: قاعدة البيانات ونظام المصادقة والصلاحيات (Database & Auth System) — [الحالة: مكتملة بنجاح 100%]
- **ما تم إنجازه فعلياً**:
  - إنشاء وتطبيق ملف قاعدة البيانات [`database/schema.sql`](file:///c:/Users/AQ/Desktop/ITQan%20Projects/Arova/database/schema.sql) وإنشاء قاعدة البيانات `AROVA_db` بـ 23 جدولاً وقيود المفاتيح الأجنبية والفهارس ومحرك InnoDB مع utf8mb4.
  - تطبيق ملف البيانات التجريبية [`database/sample_data.sql`](file:///c:/Users/AQ/Desktop/ITQan%20Projects/Arova/database/sample_data.sql) وتوثيق الحسابات في [`docs/demo-accounts.md`](file:///c:/Users/AQ/Desktop/ITQan%20Projects/Arova/docs/demo-accounts.md).
  - إعداد اتصال PDO الآمن والموحد في [`config/database.php`](file:///c:/Users/AQ/Desktop/ITQan%20Projects/Arova/config/database.php) وإعدادات التطبيق في [`config/app.php`](file:///c:/Users/AQ/Desktop/ITQan%20Projects/Arova/config/app.php).
  - تطوير نظام الترقيم التسلسلي الذري الآمن بالتزامن في [`app/Services/SequenceService.php`](file:///c:/Users/AQ/Desktop/ITQan%20Projects/Arova/app/Services/SequenceService.php).
  - بناء وتفعيل مكتبات الأمان والحماية:
    - [`includes/auth.php`](file:///c:/Users/AQ/Desktop/ITQan%20Projects/Arova/includes/auth.php) (الجلسات الآمنة، تسجيل الدخول، تسجيل الخروج، وتتبع محاولات الدخول الخاطئة لمنع هجمات التخمين).
    - [`includes/permissions.php`](file:///c:/Users/AQ/Desktop/ITQan%20Projects/Arova/includes/permissions.php) (التحقق من الدور، حماية الصفحات، التوجيه الذكي، ومنع الوصول غير المصرح به).
    - [`includes/csrf.php`](file:///c:/Users/AQ/Desktop/ITQan%20Projects/Arova/includes/csrf.php) (توليد والتحقق من رموز CSRF).
    - [`includes/validation.php`](file:///c:/Users/AQ/Desktop/ITQan%20Projects/Arova/includes/validation.php) (تنظيف المدخلات، الحماية من XSS، والتحقق من الهواتف وكلمات المرور).
  - تصميم وبرمجة واجهات المصادقة وفق الهوية البصرية الة (Burgundy & Beige):
    - [`auth/register.php`](file:///c:/Users/AQ/Desktop/ITQan%20Projects/Arova/auth/register.php) ومعالجتها [`actions/auth/register-action.php`](file:///c:/Users/AQ/Desktop/ITQan%20Projects/Arova/actions/auth/register-action.php).
    - [`auth/login.php`](file:///c:/Users/AQ/Desktop/ITQan%20Projects/Arova/auth/login.php) ومعالجتها [`actions/auth/login-action.php`](file:///c:/Users/AQ/Desktop/ITQan%20Projects/Arova/actions/auth/login-action.php).
    - [`auth/logout.php`](file:///c:/Users/AQ/Desktop/ITQan%20Projects/Arova/auth/logout.php).
  - بناء واجهات اختبار لوحات التحكم المقيدة بالصلاحيات لكافة الأدوار الخمسة:
    - [`modules/customer/dashboard.php`](file:///c:/Users/AQ/Desktop/ITQan%20Projects/Arova/modules/customer/dashboard.php)
    - [`modules/tailor/dashboard.php`](file:///c:/Users/AQ/Desktop/ITQan%20Projects/Arova/modules/tailor/dashboard.php)
    - [`modules/fabric-shop/dashboard.php`](file:///c:/Users/AQ/Desktop/ITQan%20Projects/Arova/modules/fabric-shop/dashboard.php)
    - [`modules/admin/dashboard.php`](file:///c:/Users/AQ/Desktop/ITQan%20Projects/Arova/modules/admin/dashboard.php)
    - [`modules/employee/dashboard.php`](file:///c:/Users/AQ/Desktop/ITQan%20Projects/Arova/modules/employee/dashboard.php)
  - تنفيذ واجتياز حزمة الاختبارات الشاملة (14 اختباراً آلياً) بنسبة نجاح 100% في [`tests/test_phase2.php`](file:///c:/Users/AQ/Desktop/ITQan%20Projects/Arova/tests/test_phase2.php).

---

### المرحلة 3: الواجهات العامة للمنصة (Public Pages & Identity)
- **الأهداف**:
  - بناء نظام التصميم المشترك وقالب الهوية البصرية (Burgundy & Beige) في `public/css/base/` ومكونات الـ Navbar والـ Footer في `includes/`.
  - تصميم الصفحة الرئيسية `index.php` لعرض مزايا المنصة، أحدث التصاميم، نخبة الخياطين، ومتاجر الأقمشة.
  - بناء صفحات التصفح والاستكشاف مع الفلاتر:
    - `designs.php` و `design-details.php`
    - `tailors.php` و `tailor-profile.php`
    - `fabric-shops.php` و `shop-details.php`
  - بناء الصفحات التعريفية والتنظيمية: `about.php`, `how-it-works.php`, `faq.php`, `terms.php`, `contact.php`.

---

### المرحلة 4: لوحة تحكم العميلة (Customer Module)
- **الأهداف**:
  - بناء واجهة لوحة العميلة `modules/customer/dashboard.php` وإحصائيات طلباتها والمواعيد القادمة.
  - إدارة الملف الشخصي والمقاسات المحفوظة `profile.php`, `measurements.php`.
  - واجهة إنشاء طلب تفصيل جديد `create-order.php` وتحديد مصدر التصميم ومصدر القماش ورفع الصور.
  - واجهة قائمة طلباتي `orders.php` وصفحة تفاصيل الطلب المركزية `order-details.php` متضمنة الـ Timeline وحالة كل مرحلة.
  - واجهة حجز مواعيد الزيارة الميدانية `book-appointment.php` وجدول مواعيدي `appointments.php`.
  - شاشة اعتماد التفاصيل النهائية والمقاسات `final-order-approval.php` (موافقة أو طلب تعديل).
  - واجهة اختيار وشراء القماش للطلب `select-fabric.php` وتتبع حالة القماش.
  - واجهة تقديم طلبات التعديل بعد التجربة `alterations.php` ومتابعتها.
  - شاشة تأكيد الاستلام النهائي، وتقديم التقييمات `feedback.php`، وتقديم الشكاوى `complaints.php`.

---

### المرحلة 5: لوحة تحكم الخياط (Tailor Module)
- **الأهداف**:
  - لوحة تحكم الخياط `modules/tailor/dashboard.php` وإحصائيات الطلبات والمواعيد.
  - إدارة الملف المهني والتخصصات `profile.php`.
  - إدارة معرض الأعمال السابقة `portfolio.php` والتمييز الصارم بينه وبين تصاميم الطلب `designs.php`.
  - إدارة جدول الفترات الزمنية للمواعيد `appointments.php` وإضافة أوقات الزيارة المتاحة.
  - استقبال ومراجعة الطلبات وقبولها أو رفضها مع السبب `orders.php`, `order-details.php`.
  - واجهة توثيق تفاصيل الزيارة الميدانية `visit-details.php` وإدخال المقاسات المأخوذة يدوياً والتكلفة والموعد ومتطلبات القماش.
  - شاشة تأكيد استلام القماش (من العميلة أو من المتجر).
  - تحديث وتتبع مراحل تنفيذ الخياطة (جاهز للبدء -> قص -> خياطة -> جاهز للتجربة -> جاهز للتسليم) مع رفع صور الإنجاز.
  - معالجة طلبات التعديل بعد التجربة.
  - تسجيل استلام أجرة التفصيل يدوياً خارج المنصة.

---

### المرحلة 6: لوحة تحكم متجر الأقمشة (Fabric Shop Module)
- **الأهداف**:
  - لوحة تحكم المتجر `modules/fabric-shop/dashboard.php` ومؤشرات الطلبات والمخزون.
  - إدارة الملف التجاري للمتجر `profile.php`.
  - إدارة معروضات الأقمشة (إضافة قماش، الخامة، اللون، سعر المتر، الصور، التوفر) `fabrics.php`.
  - إدارة طلبات الأقمشة الواردة من العميلات `incoming-orders.php`, `fabric-order-details.php`.
  - تسجيل استلام ثمن القماش يدوياً خارج المنصة.
  - تحديث حالة تجهيز القماش وإرساله إلى خياط الخياط ال للطلب.

---

### المرحلة 7: لوحة تحكم الإدارة والموظفين (Admin & Employee Module)
- **الأهداف**:
  - لوحة الإدارة الرئيسية `modules/admin/dashboard.php` وإحصائيات المنصة الشاملة.
  - إدارة المستخدمين والعميلات والخياطين والمتاجر وتفعيل أو تعليق الحسابات واعتماد المهنيين.
  - الإشراف العام على الطلبات ومتابعة السجل التاريخي دون التدخل الفني.
  - الإشراف على المحتوى المنشور وحجب المخالفات.
  - إدارة الشكاوى وتوثيق الإجراءات والحلول الإدارية `complaints.php`.
  - إدارة حسابات الموظفين وتعيين الصلاحيات `employees.php`, `roles-permissions.php`.
  - لوحة تحكم مستقلة للموظف `modules/employee/dashboard.php` تخضع للصلاحيات الممنوحة.
  - تقارير إحصائية تشغيلية مبسطة `reports.php`.

---

### المرحلة 8: الربط البيني الشامل وتكامل الحالات والإشعارات (Integration & Event Engine)
- **الأهداف**:
  - بناء محرك الإشعارات `app/Services/NotificationService.php` وربطه بكافة الأحداث والعمليات.
  - بناء محرك انتقالات حالات الطلب والقماش `app/Services/OrderStateMachine.php`.
  - التحقق من مزامنة وتحديث واجهات كافة الأطراف فور حدوث أي إجراء من الطرف الآخر عند تحميل البيانات من قاعدة البيانات.
  - التأكد من عدم إمكانية وصول أي مستخدم إلى بيانات أو طلبات مستخدم آخر دون علاقة تعاقدية بالطلب.

---

### المرحلة 9: الاختبارات الشاملة والسيناريو الكامل (End-to-End Testing)
- **الأهداف**:
  - تنفيذ سيناريو تجريبي واقعي كامل من البداية وحتى الإغلاق والتقييم:
    1. تسجيل عميلة جديدة وتوليد رقم تسلسلي (2001).
    2. اعتماد حساب خياط (3001) وحساب متجر أقمشة (4001).
    3. نشر تصميم من الخياط ونشر أقمشة من المتجر.
    4. إنشاء الطلب من العميلة.
    5. قبول الطلب من الخياط.
    6. حجز موعد الزيارة وتأكيده.
    7. إدخال المقاسات والتكلفة والموعد في الزيارة.
    8. اعتماد التفاصيل النهائية من العميلة.
    9. شراء القماش وتسجيل الدفع اليدوي بالمتجر وتجهيزه وإرساله للخياط.
    10. تأكيد الخياط استلام القماش وبدء مراحل الخياطة.
    11. تجربة القطعة، تسجيل طلب تعديل ومعالجته.
    12. قبول القطعة، تسجيل الأجرة، وتأكيد الاستلام النهائي.
    13. تقديم التقييمات الثلاثية.
  - اختبار المسارات السلبية والاستثناءات (رفض الطلب، إلغاء الموعد، تكرار التقييم، محاولات التخطي البرمجي للحالات).

---

### المرحلة 10: التوثيق والتسليم النهائي (Documentation & Delivery)
- إعداد  التثبيت والتشغيل `docs/setup-guide.md`.
- إعداد بيانات تسجيل الدخول التجريبية لكافة الأدوار `docs/demo-accounts.md`.
- تقرير مخرجات الاختبارات ونتائج التحقق.

