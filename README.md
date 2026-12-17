# 👗 منصة أروفا | AROVA
### المنصة الرقمية المتكاملة لإدارة وتفصيل الأزياء النسائية ومتاجر الأقمشة الفاخرة

<p align="center">
  <img src="public/img/logo.png" alt="AROVA Logo" width="140" style="border-radius: 12px; margin-bottom: 10px;" />
</p>

<p align="center">
  <img src="https://img.shields.io/badge/PHP-8.2%2B-777BB4?style=for-the-badge&logo=php&logoColor=white" alt="PHP 8.2+" />
  <img src="https://img.shields.io/badge/MySQL-8.0%2F10.4-4479A1?style=for-the-badge&logo=mysql&logoColor=white" alt="MySQL" />
  <img src="https://img.shields.io/badge/XAMPP-Supported-FB7A24?style=for-the-badge&logo=xampp&logoColor=white" alt="XAMPP" />
  <img src="https://img.shields.io/badge/Google%20Gemini-AI%20Assistant-8E75C2?style=for-the-badge&logo=google&logoColor=white" alt="Gemini AI" />
  <img src="https://img.shields.io/badge/Architecture-Modular%20PHP-612147?style=for-the-badge" alt="Architecture" />
</p>

---

## 📖 نبذة عن المشروع (About The Project)

**AROVA** هي منظومة متكاملة متخصصة في قطاع الأزياء الراقية وتفصيل الفساتين النسائية، تعمل على تنظيم دورة العمل بالكامل وحوكمتها رقمياً بين أربعة أطراف رئيسية:
1. **العميلات (Customers):** تجربة تسوق وتفصيل مريحة، اختيار الأقمشة والموديلات، تسجيل المقاسات المخصصة، وتتبع الإنجاز لحظة بلحظة.
2. **الخياطين ومصممي الأزياء (Tailors):** إدارة المشاغل، مراجعة وتعديل طلبات التفصيل، توثيق جلسات القياس والبروفة، وجدولة المواعيد.
3. **متاجر الأقمشة الفاخرة (Fabric Shops):** عرض الخامات والأقمشة، إدارة المخزون بالأمتار، وإصدار أذونات القص والتسليم للمشاغل.
4. **إدارة المنصة (Super Admin):** إشراف مالي وتشغيلي متكامل، حوكمة العمولات والسياسات، والتحكم بواجهات العرض والعملة.

---

## ✨ المميزات الرئيسية (Key Features)

### 1. تجربة العميلة (Customer Portal)
- تصفح معارض التصاميم الحصرية وأحدث الموديلات.
- إمكانية طلب تفصيل تصميم معروض أو رفع تصميم خارجي خاص.
- خيار توريد القماش من متاجر المنصة المتخصصة أو توفير قماش خاص.
- نظام متقدم للمقاسات يتيح حفظ أكثر من ملف مقاسات مع تصاميم ورسوم توضيحية لكل جزء (الرقبة، الصدر، الخصر، الطول...).
- حجز مواعيد الزيارة، أخذ المقاسات، وجلسات البروفة والتجربة.
- شريط زمني تفاعلي لتتبع مراحل تنفيذ الفستان خطوة بخطوة.
- محفظة الفواتير وسداد الدفعات والعربون إلكترونياً أو نقداً.

### 2. بوابة الخياط والمشغل (Tailor Portal)
- لوحة تحكم ذكية تلخص الطلبات النشطة، الإيرادات، والمواعيد القادمة.
- استلام الطلبات وتسعيرها وتحديد موعد التسليم المبدئي والنهائي (بدون حذف عشوائي للطلبات الواردة).
- **فحص واعتماد أو رفض القماش** في المشغل مع إتاحة دورة استبدال القماش وحفظ سجل القماش السابق والبديل.
- توثيق مقاسات الزيارات واحتساب **إجمالي التكلفة على العميلة** (أجرة الخياطة + قيمة القماش من المتجر).
- **شريط حالات وتتبع تفاعلي** يتيح تعديل مرحلة الخياطة والتنفيذ مباشرة بالنقر على أيقونة المرحلة وإشعار العميلة فورياً.
- **الحسابات المالية وتسديد المتاجر ("الذي لك والذي عليك"):** كشف مستقل بالمتبقي عند العميلات والمستحقات غير المسددة لمتاجر الأقمشة مع إمكانية التسديد للمتجر بعد التسليم أو في أي وقت.
- إدارة معرض التصاميم الخاص بالمشغل مع دعم صور متعددة لكل تصميم وتصنيفات مخصصة، ورفع صورة/شعار المشغل.

### 3. بوابة متجر الأقمشة (Fabric Shop Portal)
- معرض ودليل شامل للأقمشة بتصميم موحّد مع لوحتي العميلة والخياط، مع شريط بحث وفلترة موحّد ومبدّل عرض (جدول / بطاقات).
- **شريط حالات وتتبع تفاعلي** في تفاصيل إذن الصرف لتحديث حالة التجهيز والإرسال بالنقر على أيقونة المرحلة وإشعار الخياط والعميلة.
- تتبع المستحقات المالية المسددة من الخياطين والمستحقات غير المسددة مع جرد الأمتار والمخزون.

### 4. لوحة تحكم الإدارة العامة (Admin Control Panel)
- لوحة إحصائية لحظية لمؤشرات الأداء، الإيرادات، وتدفق الطلبات.
- التحقق وتفعيل حسابات المشاغل والمتاجر ومراجعة وثائقهم.
- **نظام إعدادات المنصة المبوب (Tabs System):**
  - **واجهة الهيرو والصفحة الرئيسية:** التحكم بالنصوص، الشارات، الأزرار، ورفع صور الموديلات المفرغة مع معاينة مباشرة.
  - **السياسات المالية وعملة المنصة:** تحديد العملة الرسمية للمنصة وموقع رمزها (قبل/بعد الرقم)، ونسب العمولات.
  - **سياسات التفصيل والمواعيد:** ضوابط الحجز، القياس المنزلي، والأقمشة الخارجية.
  - **الأمان والدعم الفني:** سياسات الدخول، اتفاقيات مستوى الخدمة (SLA)، وإدارة النزاعات والشكاوى.

### 5. المساعد الذكي (AI Smart Assistant)
- مساعد ذكي مدعوم بنموذج **Google Gemini** يقدم استشارات فورية حول تناسق الأقمشة، النصائح لاختيار التصميم الملائم، ودعم الاستفسارات للعميلات والخياطين.

---

## 🛠 المتطلبات التقنية للتشغيل (System Requirements)

- **بيئة الخادم المحلي:** حزمة [XAMPP](https://www.apachefriends.org/) (Apache + MariaDB/MySQL).
- **إصدار PHP:** الإصدار `8.2` أو أحدث.
- **ملحقات PHP المطلوبة:**
  - `pdo_mysql`
  - `mbstring`
  - `curl`
  - `openssl`
  - `fileinfo`
- **محرك قواعد البيانات:** MySQL 8.0+ أو MariaDB 10.4+.
- **متصفح حديث:** Chrome, Edge, Firefox, Safari.

---

## 🚀 طريقة التنزيل والتشغيل محلياً باستخدام XAMPP (Installation & Setup)

اتبع الخطوات المرتبة التالية لتشغيل المشروع بنجاح على جهازك:

### الخطوة 1: استنساخ أو نسخ المشروع إلى مجلد XAMPP
افتح سطر الأوامر (Terminal / PowerShell) وقم باستنساخ المستودع مباشرة داخل مجلد `htdocs`:
```bash
cd C:\xampp\htdocs
git clone https://github.com/ITQan-ye/Arova.git Arova
```
> أو قم بتنزيل ملف المشروع بصيغة ZIP وفك الضغط داخل:  
> `C:\xampp\htdocs\Arova`

---

### الخطوة 2: تشغيل خدمات XAMPP
1. افتح تطبيق **XAMPP Control Panel**.
2. قم بتشغيل خدمة **Apache** بالضغط على **Start**.
3. قم بتشغيل خدمة **MySQL** بالضغط على **Start**.
4. تأكد من إضاءة كلا الخدمتين باللون الأخضر.

---

### الخطوة 3: إنشاء قاعدة البيانات واستيراد البيانات
1. افتح المتصفح وانتقل إلى أداة phpMyAdmin:  
   `http://localhost/phpmyadmin/`
2. اضغط على **قواعد البيانات (Databases)** من الشريط العلوي.
3. أنشئ قاعدة بيانات جديدة باسم:
   ```sql
   arova_db
   ```
   *(مع اختيار الترميز `utf8mb4_unicode_ci`)*.
4. ادخل إلى قاعدة البيانات `arova_db`، ثم اختر تبويب **استيراد (Import)**.
5. اضغط على **اختيار ملف (Choose File)** واختر الملف الكامل الجاهز للتشغيل:
   ```
   C:\xampp\htdocs\Arova\database\arova_db.sql
   ```
6. اضغط على زر **تنفيذ (Import / Go)** في الأسفل وانتظر حتى يكتمل الاستيراد بنجاح.

> [!CAUTION]
> **تنبيه مهم حول ملفات SQL:**
> - يُستخدم ملف `database/arova_db.sql` مباشرة للاستيراد الشامل (يحتوي على البنية + الحسابات + التصاميم + الأقمشة).
> - يحتوي ملف `database/schema.sql` على أوامر `DROP TABLE` لإعادة إنشاء الهيكل فقط؛ فلا تقم بتشغيله فوق قاعدة بيانات تحتوي على بيانات فعلية.
> - لا تقم باستيراد `database/sample_data.sql` فوق `database/arova_db.sql` لتجنب تعارض المعرّفات المكررة.

> **بديل سريع عبر سطر الأوامر (PowerShell / CMD):**
> ```bash
> C:\xampp\mysql\bin\mysql.exe -u root -e "CREATE DATABASE IF NOT EXISTS arova_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
> C:\xampp\mysql\bin\mysql.exe -u root arova_db < C:\xampp\htdocs\Arova\database\arova_db.sql
> ```

---

### الخطوة 4: تهيئة ملف البيئة (.env)
1. داخل مجلد المشروع `C:\xampp\htdocs\Arova`، ستجد ملفاً باسم `.env.example`.
2. قم بنسخ الملف وتسميته `.env`:
   ```bash
   cp .env.example .env
   ```
3. افتح ملف `.env` وتأكد من ضبط البيانات (الإعدادات الافتراضية لـ XAMPP جاهزة للعمل مباشرة):
   ```env
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_NAME=arova_db
   DB_USER=root
   DB_PASS=

   APP_ENV=local
   APP_DEBUG=true

   # اختياري: مفتاح Gemini لتفعيل المساعد الذكي
   GEMINI_API_KEY=your_gemini_api_key_here
   ```

---

### الخطوة 5: فتح وتشغيل المشروع
افتح المتصفح وانتقل إلى الرابط التالي:
```
http://localhost/Arova/
```
تهانينا! ستظهر لك واجهة المنصة الرئيسية التفاعلية فوراً.

---

## 🔄 آلية العمل لتنزيل وتطبيق التحديثات الجديدة من GitHub (Updating Locally)

إذا كان المشروع مثبّتاً لديك مسبقاً على XAMPP وتريد سحب أحدث التعديلات وتطبيقها بأمان دون فقدان إعداداتك، اتبع الخطوات التالية:

### 1. أخذ نسخة احتياطية سريعة قبل التحديث (موصى به)
لحفظ بيانات قاعدة البيانات المحلية قبل أي تحديث:
```bash
C:\xampp\mysql\bin\mysqldump.exe -u root arova_db > C:\xampp\htdocs\arova_backup.sql
```

### 2. سحب أحدث التعديلات البرمجية من GitHub
انتقل إلى مجلد المشروع ثم اسحب التحديثات من الفرع الرئيسي `main`:
```bash
cd C:\xampp\htdocs\Arova
git fetch origin
git pull origin main
```
> [!TIP]
> **في حال وجود تعديلات محلية تمنع السحب:**
> - لحفظ تعديلاتك مؤقتاً ثم السحب واسترجاعها:
>   ```bash
>   git stash
>   git pull origin main
>   git stash pop
>   ```
> - أو لاعتماد نسخة GitHub بالكامل (تجاهل أي تعديلات محلية مع الحفاظ على `.env` و`uploads/` غير المتأثرة بالـ `.gitignore`):
>   ```bash
>   git fetch origin
>   git reset --hard origin/main
>   ```

### 3. تحديث قاعدة البيانات محلياً
اختر **إحدى الطريقتين** التاليتين حسب وضع قاعدة بياناتك:
- **الطريقة (أ) — تحديث قاعدة بيانات قائمة دون مسح بياناتك الحالية:**
  افتح تبويب **SQL** في `phpMyAdmin` داخل `arova_db` (أو نفذ عبر MySQL CLI) لتطبيق أعمدة التسوية الجديدة إذا لم تكن مضافة بعد:
  ```sql
  ALTER TABLE `order_fabrics`
    ADD COLUMN IF NOT EXISTS `shop_settlement_status` ENUM('unpaid','paid','not_required') NOT NULL DEFAULT 'unpaid' AFTER `rejected_at`,
    ADD COLUMN IF NOT EXISTS `shop_settled_at` DATETIME NULL AFTER `shop_settlement_status`,
    ADD COLUMN IF NOT EXISTS `shop_settlement_note` VARCHAR(255) NULL AFTER `shop_settled_at`,
    ADD COLUMN IF NOT EXISTS `shop_payment_id` INT UNSIGNED NULL AFTER `shop_settlement_note`;
  ```
- **الطريقة (ب) — إعادة استيراد القاعدة الكاملة المحدّثة (للبيئة التجريبية):**
  ```bash
  C:\xampp\mysql\bin\mysql.exe -u root arova_db < C:\xampp\htdocs\Arova\database\arova_db.sql
  ```

### 4. التأكد من الإعدادات والاختبار بعد التحديث
1. تأكد أن ملف `.env` ما زال موجوداً ومضبوطاً (`DB_NAME=arova_db`) — ملاحظة: ملف `.env` محمي ضمن `.gitignore` ولا يتأثر بتحديثات Git.
2. شغّل حزمة التحقق والاختبارات الآلية للتأكد من سلامة القاعدة والمسارات والصلاحيات:
   ```bash
   C:\xampp\php\php.exe C:\xampp\htdocs\Arova\tests\test_audit_fixes.php
   ```
3. افتح المنصة عبر `http://localhost/Arova/` واضغط **`Ctrl + F5`** في المتصفح لتفريغ الكاش وتحميل أحدث ملفات الـ CSS والـ JavaScript (`tailor.css`, `form-validation.js`, `searchable-select.js`).

---

## 🔑 الحسابات الافتراضية الجاهزة للتجربة (Default Credentials)

يمكن تسجيل الدخول بأي من الطرق الثلاث (**الرقم التسلسلي**، **رقم الجوال**، أو **البريد الإلكتروني**) مع كلمة المرور الموحدة **`Password@123`**:

| الدور (Role) | الرقم التسلسلي (Username) | البريد الإلكتروني (Email) | كلمة المرور | الوصف |
| :--- | :--- | :--- | :--- | :--- |
| **مدير النظام (Admin)** | `1001` | `admin@avora.ye` | `Password@123` | لوحة التحكم والإشراف العام وإعدادات المنصة |
| **موظف التشغيل (Employee)** | `1002` | `employee@avora.ye` | `Password@123` | متابعة العمليات اليومية والطلبات |
| **خياط / مشغل 1 (Tailor)** | `3001` | `halawa@avora.ye` | `Password@123` | دار خياطة وتصميم حلاوة (مع تصاميم ومواعيد) |
| **خياط / مشغل 2 (Tailor)** | `3002` | `arwa.tailor@avora.ye` | `Password@123` | مشغل أروى الملكي للخياطة الراقية |
| **خياط / مشغل 3 (Tailor)** | `3003` | `rawaa@avora.ye` | `Password@123` | أتيليه روعة الشرق للأزياء |
| **خياط / مشغل 4 (Tailor)** | `3004` | `lamasat@avora.ye` | `Password@123` | مشغل لمسات حريرية للتفصيل المبتكر |
| **متجر أقمشة 1 (Fabric Shop)** | `4001` | `silk.palace@avora.ye` | `Password@123` | متجر الحرير الملكي للأقمشة الفاخرة |
| **متجر أقمشة 2 (Fabric Shop)** | `4002` | `velvet.touch@avora.ye` | `Password@123` | بوتيك الأقمشة المخملية والدانتيل |
| **متجر أقمشة 3 (Fabric Shop)** | `4003` | `aden.couture@avora.ye` | `Password@123` | قصر أقمشة عدن كوتور |
| **متجر أقمشة 4 (Fabric Shop)** | `4004` | `asala.fabrics@avora.ye` | `Password@123` | مركز الأصالة للأقمشة والتطاريز |
| **عميلة 1 (Customer)** | `2001` | `sara@avora.ye` | `Password@123` | سارة أحمد الشامي (مع ملف مقاسات) |
| **عميلة 2 (Customer)** | `2002` | `noura@avora.ye` | `Password@123` | نورة صالح العولقي (مع ملف مقاسات) |

---

## 📂 هيكلية مجلدات المشروع (Project Structure)

```text
Arova/
├── actions/                  # مسارات معالجة العمليات ونقاط الـ API
├── app/                      # الخدمات البرمجية المركزية (الترقيم، المنطق البرمجي)
│   └── Services/
│       ├── GeminiService.php # تكامل الذكاء الاصطناعي مع Gemini
│       └── SequenceService.php # توليد الأرقام التسلسلية الذرية للطلبات
├── auth/                     # مصادقة المستخدمين (الدخول، الخروج، التسجيل، استعادة كلمة المرور)
│   ├── forgot-password.php
│   ├── login.php
│   ├── logout.php
│   └── register.php
├── config/                   # ملفات التهيئة (قاعدة البيانات، روابط المنصة، الجلسات)
│   ├── app.php
│   └── database.php
├── database/                 # مخطط قاعدة البيانات وملف الاستيراد الشامل
│   ├── arova_db.sql          # ملف قاعدة البيانات الكامل الجاهز للاستيراد (44 جدولاً + التحديثات)
│   └── schema.sql            # هيكل الجداول الكامل للتثبيت النظيف
├── includes/                 # الترويسات والقوائم والمساعدات العامة والحماية
│   ├── fabric-status-helpers.php # حالات الأقمشة الموحدة ودورة الاستبدال وتسوية المتاجر
│   ├── upload-helper.php     # التحقق الأمني من الصور المرفوعة (finfo_file + getimagesize)
│   ├── tailor-helpers.php    # مساعدات الخياطين ومراحل التنفيذ التفاعلية
│   ├── customer-helpers.php
│   └── csrf.php
├── modules/                  # الوحدات الوظيفية المستقلة لكل دور
│   ├── admin/                # لوحة الإدارة العامة والإعدادات
│   ├── customer/             # بوابة العميلات وطلب التفصيل وتتبع الطلب
│   ├── employee/             # بوابة فريق التشغيل والمتابعة اليومية
│   ├── fabric-shop/          # بوابة متاجر وموردي الأقمشة (متوافقة بالكامل مع النظام الموحد)
│   └── tailor/               # بوابة الخياطين وجدولة المقاسات والمراحل وحسابات المتاجر
├── public/                   # الأصول العامة (CSS, JavaScript, Images, Fonts)
│   ├── css/
│   ├── js/
│   │   └── base/
│   │       ├── form-validation.js # تمييز أخطاء الحقول وتمرير الشاشة للخطأ
│   │       └── searchable-select.js
│   └── img/
├── tests/                    # اختبارات التحقق التلقائي للمنصة
│   └── test_audit_fixes.php  # فحص الأمان، القاعدة، سير العمل، والعمليات المالية
├── uploads/                  # مجلد تخزين وسائط المستخدمين والصور المرفوعة
│   ├── alterations/
│   ├── avatars/
│   ├── designs/
│   ├── fabrics/
│   ├── hero/
│   ├── orders/
│   ├── portfolios/
│   ├── shops/
│   └── tailors/
├── .env.example              # نموذج متغيرات البيئة
├── .gitignore                # استثناءات Git
├── index.php                 # الصفحة الرئيسية (Landing Page & Hero Slider)
├── privacy.php               # صفحة سياسة الخصوصية وحماية البيانات
├── terms.php                 # صفحة شروط وأحكام استخدام المنصة
└── README.md                 # دليل التوثيق والتشغيل الشامل
```

---

## 🛡 الأمان والخصوصية (Security & Architecture)

- **Prepared Statements (PDO):** حماية كاملة ومطلقة ضد هجمات حقن قواعد البيانات (SQL Injection).
- **XSS & CSRF Protection:** تعقيم كافة المخرجات باستخدام `htmlspecialchars` والتحقق من الجلسات والرموز المميزة.
- **BCRYPT Hashing:** تشفير كلمات المرور باستخدام أحدث معايير التشفير الآمن `PASSWORD_BCRYPT`.
- **Role-Based Access Control (RBAC):** عزل تام وصارم بين بوابات المستخدمين وفقاً للصلاحيات والأدوار.
- **Zero Framework Dependency:** مبني بكود PHP 8.2 نقي وعالي الكفاءة والأداء بدون ثقل مكتبات طرف ثالث غير ضرورية.

---

## 🤝 المساهمة والتطوير (Contribution)

نرحب بكافة المساهمات والمقترحات لتطوير المنصة:
1. قم بعمل Fork للمشروع.
2. أنشئ فرعاً لميزتك الجديدة: `git checkout -b feature/NewFeature`.
3. قم بعمل Commit لتغييراتك: `git commit -m 'Add new feature'`.
4. ارفع الفرع إلى GitHub: `git push origin feature/NewFeature`.
5. افتح طلب دمج (Pull Request).

---

## 📄 الترخيص (License)

هذا المشروع مطور ومخصص للاستخدام البرمجي والمهني. جميع الحقوق محفوظة لمنصة **AROVA** © 2026.

# Arova
