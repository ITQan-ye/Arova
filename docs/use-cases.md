# وثيقة حالات الاستخدام (Use Cases Specification)
## منصة AROVA لإدارة طلبات تفصيل الأزياء النسائية

---

## 1. مصفوفة الممثلين (Actors Matrix)

| الممثل (Actor) | الوصف والدور | بادئة الرقم التسلسلي |
|---|---|---|
| **العميلة (Customer)** | المستخدم النهائي الذي يبحث عن التصاميم والخياطين، ينشئ طلب التفصيل، يحجز الزيارة، يعتمد التفاصيل والمقاسات، يختار القماش، ويتابع التنفيذ، ويؤكد الاستلام ويقيم الخدمة. | `2001+` |
| **الخياط (Tailor)** | مقدم الخدمة الفنية والحرفية؛ يراجع الطلبات، ينظم مواعيده، يوثق الزيارة والمقاسات والتكلفة والموعد، يستلم القماش، يدير مراحل الخياطة والتعديلات، ويسجل قبض أجرته. | `3001+` |
| **متجر الأقمشة (Fabric Shop)** | المزود التجاري للأقمشة؛ يعرض كتالوج الأقمشة، يستقبل طلبات القماش المرتبطة بالطلبات، يسجل استلام المبلغ، يجهز القماش ويرسله للخياط. | `4001+` |
| **مدير النظام (Admin)** | المشرف العام على المنصة؛ يدير المستخدمين، يعتمد الحسابات المهنية، يراقب سير العمليات والتقارير العامة، ويفصل في الشكاوى. | `1001+` |
| **موظف المنصة (Employee)** | كادر إداري تنفيذي بصلاحيات يحددها المدير لمتابعة الحسابات أو الشكاوى أو التحقق من المحتوى. | `1001+` |
| **المستخدم العام (Guest)** | زائر الموقع العام الذي يستكشف الواجهات، التصاميم، الخياطين، والمتاجر قبل تسجيل الدخول. | غير مسجل |

---

## 2. جدول حالات الاستخدام وحزمها (Use Cases Inventory)

### الحزمة الأولى: المصادقة وإدارة الحسابات (Authentication & Account Management)
- **UC-AUTH-01**: تسجيل حساب عميلة جديدة (Register Customer).
- **UC-AUTH-02**: تسجيل الدخول الموحد (Unified Login).
- **UC-AUTH-03**: تسجيل الخروج الآمن (Logout).
- **UC-AUTH-04**: استرجاع وتعيين كلمة المرور (Password Reset).
- **UC-AUTH-05**: إدارة الملف الشخصي والمقاسات المحفوظة للعميلة (Manage Profile & Measurements).
- **UC-AUTH-06**: إدارة الملف المهني ومعرض الأعمال والتصاميم للخياط (Manage Tailor Profile & Portfolio).
- **UC-AUTH-07**: إدارة الملف التجاري وكتالوج المعروضات لمتجر الأقمشة (Manage Fabric Shop Profile & Catalog).

### الحزمة الثانية: الاستكشاف وإنشاء طلب التفصيل (Exploration & Order Creation)
- **UC-ORD-01**: استكشاف وتصفية الخياطين والتصاميم والأقمشة (Explore Catalog).
- **UC-ORD-02**: إنشاء وإرسال طلب تفصيل جديد (Create Custom Order).
- **UC-ORD-03**: مراجعة الخياط للطلب والقبول/الرفض المبدئي (Review & Accept/Reject Order).

### الحزمة الثالثة: المواعيد وتوثيق الزيارة (Appointments & Visit Documentation)
- **UC-APP-01**: إدارة المواعيد المتاحة للخياط (Manage Available Slots).
- **UC-APP-02**: حجز موعد زيارة من قبل العميلة (Book Visit Appointment).
- **UC-APP-03**: توثيق تفاصيل الزيارة الميدانية والمقاسات الدقيقة (Document Visit Details & Measurements).
- **UC-APP-04**: اعتماد التفاصيل النهائية من العميلة أو طلب تعديلها (Approve Final Details or Request Revision).

### الحزمة الرابعة: مسار توفير القماش (Fabric Provisioning Flow)
- **UC-FAB-01**: إدارة كتالوج الأقمشة من المتجر (Manage Fabric Offerings).
- **UC-FAB-02**: اختيار وشراء القماش للطلب (Select Fabric for Order).
- **UC-FAB-03**: مراجعة متجر الأقمشة وتسجيل استلام الدفع اليدوي (Record Fabric Payment).
- **UC-FAB-04**: تجهيز القماش وإرساله للخياط (Prepare & Dispatch Fabric).
- **UC-FAB-05**: تأكيد الخياط استلام القماش (Confirm Fabric Receipt by Tailor).

### الحزمة الخامسة: تنفيذ الخياطة والتجربة والتسليم (Execution, Fitting & Delivery)
- **UC-EXE-01**: بدء وتحديث مراحل تنفيذ الخياطة (Update Tailoring Execution Stages).
- **UC-EXE-02**: تجربة القطعة وتقديم طلب تعديل (Request Alteration after Fitting).
- **UC-EXE-03**: معالجة طلب التعديل وإنهائه من الخياط (Process Alteration).
- **UC-EXE-04**: تسجيل الخياط لاستلام أجرة التفصيل اليدوية (Record Tailoring Payment).
- **UC-EXE-05**: قبول القطعة وتأكيد الاستلام الفعلي النهائي (Confirm Final Delivery & Acceptance).

### الحزمة السادسة: التقييم والشكاوى والإشراف الإداري (Feedback, Complaints & Administration)
- **UC-ADM-01**: تقديم تقييمات ثلاثية مستقلة (خياط، متجر، منصة) (Submit Feedback & Ratings).
- **UC-ADM-02**: تقديم ومتابعة شكوى (File & Track Complaint).
- **UC-ADM-03**: لوحة مؤشرات الإدارة والتقارير (Admin Dashboard & Reports).
- **UC-ADM-04**: إدارة المستخدمين واعتماد الخياطين والمتاجر (Manage Users & Approvals).
- **UC-ADM-05**: إدارة الشكاوى وإجراءات الحل الإداري (Manage Complaints & Resolution).
- **UC-ADM-06**: إدارة الموظفين وتخصيص الصلاحيات (Manage Employees & Permissions).
- **UC-NOT-01**: تصفح وقراءة الإشعارات الداخلية (Browse & Mark Notifications).

---

## 3. التوصيف التفصيلي لأهم حالات الاستخدام (Detailed Use Case Specifications)

### UC-AUTH-02: تسجيل الدخول الموحد (Unified Login)
- **الممثل الأساسي**: جميع أنواع المستخدمين (عميلة، خياط، متجر، مدير، موظف).
- **الهدف**: التحقق من هوية المستخدم وتوجيهه ً إلى لوحة التحكم الخاصة بدوره.
- **الشروط المسبقة**: وجود حساب مسجل ونشط للمستخدم.
- **المدخلات**: المعرف (رقم تسلسلي، أو رقم الجوال، أو البريد الإلكتروني) + كلمة المرور.
- **المسار الأساسي (Main Flow)**:
  1. يفتح المستخدم صفحة تسجيل الدخول `auth/login.php`.
  2. يدخل المعرف وكلمة المرور ويضغط "تسجيل الدخول".
  3. يتحقق الخادم من صحة المدخلات ورمز CSRF.
  4. يستعلم الخادم عن المستخدم في جدول `users` عبر المعرف المدخل.
  5. في حال المطابقة، يتحقق الخادم من كلمة المرور عبر `password_verify`.
  6. يتحقق الخادم من أن الحساب نشط (`status = 'active'`).
  7. يتم تجديد الجلسة `session_regenerate_id(true)` وتخزين بيانات الهوية والدور والصلاحيات في `$_SESSION`.
  8. يوجه النظام المستخدم تلقائياً حسب قيمة `role`:
     - `admin` -> `modules/admin/dashboard.php`
     - `employee` -> `modules/employee/dashboard.php`
     - `customer` -> `modules/customer/dashboard.php`
     - `tailor` -> `modules/tailor/dashboard.php`
     - `fabric_shop` -> `modules/fabric-shop/dashboard.php`
- **المسارات البديلة (Alternative Flows)**:
  - **4a**: بيانات الدخول غير صحيحة -> عرض رسالة خطأ واضحة، وزيادة عداد المحاولات الخاطئة لحماية الحساب.
  - **6a**: الحساب معطل أو غير  من الإدارة -> منع الدخول وعرض رسالة تنبهه لمراجعة الإدارة.

---

### UC-ORD-02: إنشاء وإرسال طلب تفصيل جديد (Create Custom Order)
- **الممثل الأساسي**: العميلة (Customer).
- **الهدف**: بدء دورة طلب التفصيل وربطه بالخياط المختار ومواصفات التصميم ومصدر القماش.
- **الشروط المسبقة**: تسجيل دخول العميلة بنجاح.
- **المسار الأساسي (Main Flow)**:
  1. تدخل العميلة إلى صفحة `modules/customer/create-order.php`.
  2. تختار مصدر التصميم:
     - أ) تصميم خاص بها: ترفع صورة أو عدة صور للتصميم، وتكتب الوصف والملاحظات.
     - ب) تصميم من المنصة: تختار التصميم المنشور من قائمة تصاميم الخياط مع ملاحظاتها وتعديلاتها المرغوبة.
  3. تحدد نوع القطعة (فستان، عباية، جلابية، طقم، تنورة/بلوزة، أخرى).
  4. تحدد مصدر القماش (قماش متوفر لديها مسبقاً، أو شراء قماش من متجر مسجل).
  5. ترفق المقاسات الأولية المتوفرة لديها إن رغبت (أو تستدعي مقاساتها المحفوظة).
  6. تختار الخياط المراد إرسال الطلب إليه من قائمة الخياطين الين.
  7. تضغط "إرسال طلب التفصيل".
  8. يبدأ الخادم Transaction:
     - يتم إدراج السجل في جدول `orders` برقم طلب تسلسلي وحالة مبدئية `pending_tailor_review`.
     - يتم حفظ صور التصميم في مسار `uploads/orders/` وتسجيلها في جدول `order_images`.
     - يتم حفظ بيانات المقاسات الأولية في `order_measurements`.
     - يتم تسجيل الحركة الأولى في جدول `order_status_history`.
     - يتم إنشاء إشعار داخلي للخياط المختار في جدول `notifications`.
     - يتم تأكيد المعاملة (Commit).
  9. يتم توجيه العميلة لصفحة تفاصيل الطلب `modules/customer/order-details.php?id=...` مع رسالة نجاح.

---

### UC-APP-03: توثيق تفاصيل الزيارة الميدانية والمقاسات (Document Visit Details)
- **الممثل الأساسي**: الخياط (Tailor).
- **الهدف**: تثبيت المقاسات الدقيقة المأخوذة يدوياً وتفاصيل التكلفة والموعد والقماش بعد مقابلة العميلة وجهاً لوجه.
- **الشروط المسبقة**: قبول الطلب مسبقاً، وحجز وتأكيد موعد الزيارة، وحضور العميلة لمقر الخياط.
- **المسار الأساسي (Main Flow)**:
  1. يفتح الخياط تفاصيل الطلب `modules/tailor/order-details.php?id=...` ويضغط "توثيق تفاصيل الزيارة".
  2. يدخل المقاسات التفصيلية في حقولها الرقمية المنفصلة (محيط الصدر، محيط الخصر، محيط الورك، عرض الكتفين، طول الكم، الطول الكلي، ملاحظات القياس الخاصة).
  3. يحدد أجرة التفصيل المتفق عليها بالريال (قيمة رقمية محددة).
  4. يحدد موعد التسليم النهائي المتوقع للقطعة.
  5. يحدد متطلبات القماش بدقة (نوع القماش المقترح والكمية المطلوبة بالأمتار).
  6. يوثق التعديلات المتفق عليها على التصميم وملاحظات التنفيذ.
  7. يضغط "تثبيت تفاصيل الزيارة وحفظ المسودة النهائية".
  8. يبدأ الخادم Transaction:
     - تحديث حقول `tailoring_price` و `delivery_date` في جدول `orders`.
     - حفظ المقاسات المأخوذة في `order_measurements` وتجميدها كنسخة خاصة بالطلب مع علامة `agreed_at_visit = 1`.
     - تسجيل التفاصيل الفنية في جدول `order_details`.
     - تحديث حالة الطلب إلى `awaiting_customer_approval`.
     - تسجيل الحدث في `order_status_history`.
     - إرسال إشعار فوري للعميلة بضرورة مراجعة واعتماد تفاصيل الطلب.
     - تأكيد المعاملة (Commit).

---

### UC-APP-04: اعتماد التفاصيل النهائية من العميلة (Approve Final Details)
- **الممثل الأساسي**: العميلة (Customer).
- **الهدف**: مراجعة واعتماد المقاسات والتكلفة والموعد ومواصفات القماش قبل السماح بالبدء الفعلي.
- **الشروط المسبقة**: الطلب في حالة `awaiting_customer_approval`.
- **المسار الأساسي (Main Flow)**:
  1. تتلقى العميلة الإشعار وتفتح شاشة `modules/customer/final-order-approval.php?id=...`.
  2. تشاهد بياناً شاملاً ومفصلاً: التصميم، المقاسات الدقيقة المأخوذة، متطلبات القماش، التكلفة، وموعد التسليم.
  3. تضغط على زر "اعتماد التفاصيل وبدء الإجراءات".
  4. يتحقق الخادم من الجلسة والصلاحية، ويبدأ Transaction:
     - تحديث حالة الطلب إلى `approved` أو `awaiting_fabric` وفق مسار القماش.
     - تسجيل الاعتماد وتاريخه ومستخدمه في `order_approvals`.
     - تسجيل الانتقال في `order_status_history`.
     - إشعار الخياط باعتماد العميلة للتفاصيل.
     - الالتزام بالمعاملة (Commit).
- **المسار البديل (طلب تعديل التفاصيل)**:
  - 3a. إذا رأت العميلة اختلافاً في التكلفة أو المقاسات أو الموعد:
    1. تضغط على "طلب تعديل التفاصيل".
    2. تكتب سبب الاعتراض والتعديلات المطلوبة بالتفصيل.
    3. يحدّث النظام حالة الطلب إلى `revision_requested`.
    4. يُرسل إشعار للخياط بالملاحظات لفتح المسودة وتعديلها وإعادة إرسالها للاعتماد.

---

### UC-EXE-01 & 02: تنفيذ الخياطة والتجربة والتعديلات (Execution & Alterations)
- **الممثلون**: الخياط والعميلة.
- **الشروط المسبقة**: استيفاء الشروط الثلاثة: (قبول الخياط + اعتماد العميلة النهائي + تأكيد استلام القماش بواسطة الخياط).
- **المسار الأساسي**:
  1. بعد تحقق الشروط ينتقل الطلب إلى `ready_to_start`.
  2. يقوم الخياط بتحديث مراحل التنفيذ مرحلياً:
     - قيد القص (`cutting`)
     - قيد الخياطة والتجميع (`sewing`)
     - جاهز للتجربة (`ready_for_fitting`) مع إمكانية رفع صور لتقدم العمل.
  3. تتلقى العميلة إشعاراً للحضور وتجربة القطعة.
  4. عند التجربة:
     - **الحالة (أ) - مناسبة تماماً**: تضغط العميلة "قبول القطعة بعد التجربة" وتنتقل للخطوة التالية.
     - **الحالة (ب) - تحتاج تعديلاً**: ترفع العميلة من لوحتها طلب تعديل `alteration_request` تشرح فيه موضع التعديل (مثل تضييق الخصر، تقصير الطول) مع إمكانية رفع صورة توضيحية.
     - يراجع الخياط طلب التعديل وينفذه ويحدّث حالته إلى `resolved`.
     - يعاد إشعار العميلة لتجربة القطعة مجدداً حتى اعتمادها.

---

### UC-EXE-04 & 05: تسجيل الأجرة والاستلام النهائي (Payment & Final Delivery)
- **الممثلون**: الخياط والعميلة.
- **المسار الأساسي**:
  1. يقوم الخياط بتسجيل استلام أجرة التفصيل يدوياً خارج المنصة (`recorded_by_tailor`) في جدول `payments`.
  2. بعد استلام العميلة للقطعة فعلياً وتجربتها وقبولها، تضغط العميلة في صفحة الطلب "تأكيد استلام القطعة وإغلاق الطلب".
  3. يتحقق النظام من استيفاء جميع المراحل وقبول القطعة، ثم يحدّث حالة الطلب إلى `completed` ويسجل تاريخ ووقت الإغلاق.
  4. تفتح المنصة تلقائياً واجهة التقييم للعميلة لتقييم الخياط ومتجر الأقمشة والمنصة.

---

## 4. مصفوفة الربط الشاملة (Traceability Matrix: Use Cases -> Pages -> Actions -> Tables)

| كود حالة الاستخدام | اسم حالة الاستخدام | صفحات العرض (Frontend/Views) | معالجات الإجراءات (Actions/Controllers) | جداول قاعدة البيانات المرتبطة |
|---|---|---|---|---|
| **UC-AUTH-01** | تسجيل عميلة جديدة | `auth/register.php` | `actions/auth/register.php` | `users`, `user_sequences`, `customers` |
| **UC-AUTH-02** | تسجيل الدخول الموحد | `auth/login.php` | `actions/auth/login.php` | `users`, `activity_logs` |
| **UC-AUTH-03** | تسجيل الخروج | - | `auth/logout.php` | `users`, `activity_logs` |
| **UC-AUTH-05** | إدارة ملف ومقاسات العميلة | `modules/customer/profile.php`, `modules/customer/measurements.php` | `actions/customer/update-profile.php`, `actions/customer/save-measurements.php` | `users`, `customers`, `measurements` |
| **UC-AUTH-06** | إدارة ملف وأعمال الخياط | `modules/tailor/profile.php`, `modules/tailor/portfolio.php`, `modules/tailor/designs.php` | `actions/tailor/update-profile.php`, `actions/tailor/save-portfolio.php`, `actions/tailor/save-design.php` | `users`, `tailors`, `specialties`, `portfolios`, `portfolio_images`, `designs` |
| **UC-AUTH-07** | إدارة ملف ومعروضات المتجر | `modules/fabric-shop/profile.php`, `modules/fabric-shop/fabrics.php` | `actions/fabric-shop/update-profile.php`, `actions/fabric-shop/save-fabric.php` | `users`, `fabric_shops`, `fabrics`, `fabric_categories` |
| **UC-ORD-01** | استكشاف  والخياطين | `designs.php`, `tailors.php`, `fabric-shops.php`, `design-details.php`, `tailor-profile.php` | - (Read Only Service) | `designs`, `tailors`, `users`, `specialties`, `fabrics`, `fabric_shops`, `feedback` |
| **UC-ORD-02** | إنشاء طلب تفصيل | `modules/customer/create-order.php` | `actions/customer/create-order.php` | `orders`, `order_images`, `order_measurements`, `order_status_history`, `notifications` |
| **UC-ORD-03** | مراجعة وقبول/رفض الطلب | `modules/tailor/orders.php`, `modules/tailor/order-details.php` | `actions/tailor/review-order.php` | `orders`, `order_status_history`, `notifications` |
| **UC-APP-01** | إدارة مواعيد الخياط | `modules/tailor/appointments.php` | `actions/tailor/manage-slots.php` | `appointment_slots` |
| **UC-APP-02** | حجز موعد الزيارة | `modules/customer/book-appointment.php` | `actions/customer/book-appointment.php` | `appointments`, `appointment_slots`, `orders`, `order_status_history`, `notifications` |
| **UC-APP-03** | توثيق الزيارة والمقاسات | `modules/tailor/visit-details.php` | `actions/tailor/save-visit-details.php` | `orders`, `order_details`, `order_measurements`, `order_status_history`, `notifications` |
| **UC-APP-04** | اعتماد التفاصيل النهائية | `modules/customer/final-order-approval.php` | `actions/customer/approve-details.php` | `orders`, `order_approvals`, `order_status_history`, `notifications` |
| **UC-FAB-02** | اختيار قماش للطلب | `modules/customer/select-fabric.php` | `actions/customer/order-fabric.php` | `order_fabrics`, `fabrics`, `orders`, `order_status_history`, `notifications` |
| **UC-FAB-03** | تسجيل دفع القماش يدوياً | `modules/fabric-shop/fabric-order-details.php` | `actions/fabric-shop/record-payment.php` | `order_fabrics`, `payments`, `fabric_order_status_history`, `notifications` |
| **UC-FAB-04** | تجهيز وإرسال القماش | `modules/fabric-shop/fabric-order-details.php` | `actions/fabric-shop/update-fabric-status.php` | `order_fabrics`, `fabric_order_status_history`, `notifications` |
| **UC-FAB-05** | تأكيد الخياط استلام القماش | `modules/tailor/order-details.php` | `actions/tailor/confirm-fabric.php` | `orders`, `order_fabrics`, `order_status_history`, `notifications` |
| **UC-EXE-01** | تحديث مراحل التنفيذ | `modules/tailor/order-details.php` | `actions/tailor/update-execution.php` | `orders`, `order_status_history`, `notifications` |
| **UC-EXE-02** | طلب تعديل بعد التجربة | `modules/customer/order-details.php` | `actions/customer/request-alteration.php` | `alteration_requests`, `alteration_images`, `orders`, `order_status_history`, `notifications` |
| **UC-EXE-03** | معالجة طلب التعديل | `modules/tailor/alterations.php` | `actions/tailor/process-alteration.php` | `alteration_requests`, `orders`, `order_status_history`, `notifications` |
| **UC-EXE-04** | تسجيل الخياط استلام الأجرة | `modules/tailor/order-details.php` | `actions/tailor/record-payment.php` | `orders`, `payments`, `notifications` |
| **UC-EXE-05** | تأكيد الاستلام وإغلاق الطلب | `modules/customer/order-details.php` | `actions/customer/confirm-delivery.php` | `orders`, `order_status_history`, `notifications` |
| **UC-ADM-01** | تقديم التقييمات | `modules/customer/feedback.php` | `actions/customer/save-feedback.php` | `feedback`, `orders` |
| **UC-ADM-02** | رفع شكوى ومتابعتها | `modules/customer/complaints.php` | `actions/customer/file-complaint.php` | `complaints`, `complaint_updates`, `notifications` |
| **UC-ADM-03** | لوحة الإدارة والتقارير | `modules/admin/dashboard.php`, `modules/admin/reports.php` | - | جميع الجداول ذات الصلة |
| **UC-ADM-04** | إدارة الحسابات والاعتماد | `modules/admin/users.php`, `modules/admin/tailors.php`, `modules/admin/fabric-shops.php` | `actions/admin/manage-user.php` | `users`, `tailors`, `fabric_shops`, `customers`, `employees` |
| **UC-ADM-05** | معالجة الشكاوى إدارياً | `modules/admin/complaints.php` | `actions/admin/resolve-complaint.php` | `complaints`, `complaint_updates`, `notifications` |
| **UC-ADM-06** | إدارة الموظفين والصلاحيات | `modules/admin/employees.php`, `modules/admin/roles-permissions.php` | `actions/admin/manage-employee.php` | `users`, `employees`, `permissions`, `user_permissions` |
| **UC-NOT-01** | قراءة وتصفح الإشعارات | `modules/*/notifications.php` | `actions/shared/mark-notifications.php` | `notifications`, `notification_reads` |

