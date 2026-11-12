#  التشغيل المحلي لمنصة AROVA (Local Environment Setup)

تم إعداد وتجهيز بيئة التشغيل المحلية لمنصة **AROVA** للعمل بكفاءة على خادم XAMPP المحلي (Apache 2.4+ و PHP 8.2+ و MySQL).

---

## 1. المسار الفعلي للمشروع (Physical Path)

- **مسار مجلد المشروع الفعلي:**
  ```text
  C:\xampp\htdocs\Arova
  ```
- **وصلة الربط المباشرة (Junction Link):**
  ```text
  C:\xampp\htdocs\AROVA -> C:\xampp\htdocs\Arova
  ```
  *(تم إنشاء Junction Link بنظام الملفات NTFS لضمان عمل المشروع بالاسمين `AROVA` و `Arova` دون أي تعارض).*

---

## 2. روابط التشغيل الة (Application URLs)

يمكن تشغيل المشروع واستعراضه عبر الروابط التالية:

| الواجهة | الرابط ال |
|---|---|
| **الصفحة الرئيسية للمنصة** | `http://localhost/AROVA/` أو `http://localhost/AROVA/index.php` |
| **** | `http://localhost/AROVA/auth/login.php` |
| **إنشاء حساب عميلة جديدة** | `http://localhost/AROVA/auth/register.php` |
| **استعراض التصاميم** | `http://localhost/AROVA/designs.php` |
| **استعراض الخياطين** | `http://localhost/AROVA/tailors.php` |
| **استعراض متاجر الأقمشة** | `http://localhost/AROVA/fabric-shops.php` |
| **من نحن** | `http://localhost/AROVA/about.php` |
| **كيف تعمل المنصة** | `http://localhost/AROVA/how-it-works.php` |
| **تواصل معنا** | `http://localhost/AROVA/contact.php` |
| **الأسئلة الشائعة** | `http://localhost/AROVA/faq.php` |

---

## 3. سبب خطأ 404 السابق وكيف تم إصلاحه

### سبب المشكلة:
1. كان الطلب يتم على `http://localhost/auth/login.php` مباشرة مفترضاً أن المشروع في جذر `htdocs`، في حين أن ملفات المشروع تقع داخل المجلد الفرعي `C:\xampp\htdocs\Arova`.
2. دالة `getBaseUrl()` في `config/app.php` كانت تعتمد على مقارنة فهارس المسارات بواسطة `strpos` دون توحيد الفواصل المائلة (`\` مقابل `/`) على نظام ويندوز، مما جعل النظام يُنتج روابط تبدأ من الجذر `http://localhost/` بدون المجلد الفرعي.

### المعالجة المنفذة:
1. تحديث `config/app.php` بنظام ديناميكي يكتشف المسار المباشر تلقائياً (`detectBaseUrl()`) ويعمل بسلاسة تامة سواء كان المشروع في مجلد فرعي (`/AROVA/` أو `/Arova/`) أو ضمن نطاق وهمي (Virtual Host) أو عبر خادم PHP المدمج.
2. إنشاء وصلة مجلد (Directory Junction) باسم `C:\xampp\htdocs\AROVA` تشير إلى `C:\xampp\htdocs\Arova` ليصبح بالإمكان استخدام الرابط القياسي `http://localhost/AROVA/...`.

---

## 4. تشغيل خوادم Apache و MySQL

### عبر لوحة تحكم XAMPP:
1. افتح **XAMPP Control Panel**.
2. تأكد من تشغيل خدمتي **Apache** و **MySQL** (يظهر المؤشر الأخضر وStatus: Running).

### عبر سطر الأوامر (PowerShell):
```powershell
# التحقق من أن الخدمات قيد التشغيل:
Get-Process -Name httpd, mysqld

# فحص المنافذ 80 و 3306:
netstat -ano | findstr "LISTENING" | findstr ":80 :3306"
```

---

## 5. إعداد قاعدة البيانات (Database Configuration)

- **اسم قاعدة البيانات:** `AROVA_db`
- **ترميز المحارف ال:** `utf8mb4` مع `utf8mb4_unicode_ci` لدعم اللغة العربية بدقة تامة.
- **ملف هيكل الجداول:** `database/schema.sql` (يتضمن 41 جدولاً تشمل كافة دورة الطلب والكيانات).
- **ملف البيانات الأولية:** `database/sample_data.sql`.
- **بيانات الاتصال في `config/database.php`:**
  - المضيف (Host): `127.0.0.1`
  - المنفذ (Port): `3306`
  - اسم المستخدم: `root`
  - كلمة المرور: فارغة افتراضياً في XAMPP

---

## 6. الحسابات التجريبية للمنصة (Demo Accounts)

كلمة المرور الموحدة لجميع الحسابات: `Password123!`

- **مدير المنصة:** الرقم التسلسلي `1001` أو هاتف `771001001`
- **موظف التشغيل:** الرقم التسلسلي `1002` أو هاتف `771002002`
- **خياط خياطة:** الرقم التسلسلي `3001` أو هاتف `773001001`
- **متجر أقمشة:** الرقم التسلسلي `4001` أو هاتف `774001001`
- **عميلة:** الرقم التسلسلي `2001` أو هاتف `772001001`

