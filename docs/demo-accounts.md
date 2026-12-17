# الحسابات التجريبية لمنصة AROVA (Demo Accounts)

> [!IMPORTANT]
> **كلمة المرور الموحدة لجميع الحسابات التجريبية في قاعدة البيانات (`database/arova_db.sql`):** `Password@123`  
> **ملاحظة الاستيراد:** لاستيراد قاعدة البيانات الجاهزة مع كافة الحسابات والأقمشة والتصاميم، استورد ملف `database/arova_db.sql` فقط ولا تستورد `sample_data.sql` فوقه.

---

## 1. جدول الحسابات التجريبية الفعلية

| الدور (Role) | الرقم التسلسلي (Username) | رقم الجوال (Phone) | البريد الإلكتروني (Email) | كلمة المرور | الغرض من الحساب |
| :--- | :--- | :--- | :--- | :--- | :--- |
| **مدير النظام (Admin)** | `1001` | `774718164` | `admin@avora.ye` | `Password@123` | لوحة التحكم العامة `modules/admin/dashboard.php` |
| **موظف المنصة (Employee)** | `1002` | `771002002` | `employee@avora.ye` | `Password@123` | لوحة الموظف `modules/employee/dashboard.php` |
| **خياط 1 (Tailor)** | `3001` | `770112201` | `halawa@avora.ye` | `Password@123` | دار خياطة وتصميم حلاوة `modules/tailor/dashboard.php` |
| **خياط 2 (Tailor)** | `3002` | `770223302` | `arwa.tailor@avora.ye` | `Password@123` | مشغل أروى الملكي للخياطة الراقية |
| **خياط 3 (Tailor)** | `3003` | `770334403` | `rawaa@avora.ye` | `Password@123` | أتيليه روعة الشرق للأزياء |
| **خياط 4 (Tailor)** | `3004` | `770445504` | `lamasat@avora.ye` | `Password@123` | مشغل لمسات حريرية للتفصيل المبتكر |
| **متجر أقمشة 1 (Fabric Shop)** | `4001` | `771122331` | `silk.palace@avora.ye` | `Password@123` | متجر الحرير الملكي `modules/fabric-shop/dashboard.php` |
| **متجر أقمشة 2 (Fabric Shop)** | `4002` | `772233442` | `velvet.touch@avora.ye` | `Password@123` | بوتيك الأقمشة المخملية والدانتيل |
| **متجر أقمشة 3 (Fabric Shop)** | `4003` | `773344553` | `aden.couture@avora.ye` | `Password@123` | قصر أقمشة عدن كوتور |
| **متجر أقمشة 4 (Fabric Shop)** | `4004` | `774455664` | `asala.fabrics@avora.ye` | `Password@123` | مركز الأصالة للأقمشة والتطاريز |
| **عميلة 1 (Customer)** | `2001` | `777111222` | `sara@avora.ye` | `Password@123` | سارة أحمد الشامي `modules/customer/dashboard.php` |
| **عميلة 2 (Customer)** | `2002` | `777333444` | `noura@avora.ye` | `Password@123` | نورة صالح العولقي |
| **حساب موقوف (Suspended)** | `2999` | `772999999` | `suspended@avora.ye` | `Password@123` | اختبار منع الحسابات الموقوفة من تسجيل الدخول |

---

## 2. طرق تسجيل الدخول المتاحة
يمكن للمستخدم تسجيل الدخول عبر واجهة `auth/login.php` بأي من الوسائل الثلاث:
1. **الرقم التسلسلي** (مثلاً: `1001`, `2001`, `3001`, `4001`) + كلمة المرور.
2. **رقم الجوال** (مثلاً: `777111222` أو `770112201`) + كلمة المرور.
3. **البريد الإلكتروني** (مثلاً: `sara@avora.ye` أو `halawa@avora.ye`) + كلمة المرور.
