# وثيقة تصميم وهندسة قاعدة البيانات (Database Architecture & Design)
## منصة AROVA لإدارة دورة طلبات تفصيل الأزياء النسائية

---

## 1. تحليل ومقارنة المخطط الأصلي (Graduation Book ERD Analysis)

في وثيقة مشروع التخرج الأصلية (الصفحات 54-57)، تم اعتماد الجداول الأساسية التالية:
1. `Users` (user_id, email, password, phone_number, role)
2. `Clients` (client_id, user_id, saved_measurements)
3. `Tailors` (tailor_id, user_id, shop_name, specialization, bio)
4. `Fabric_Shops` (shop_id, user_id, shop_address)
5. `Orders` (order_id, client_id, tailor_id, design_id, fabric_id, status, tailoring_price, delivery_date, created_at)
6. `Designs` (design_id, tailor_id, image_uri, description)
7. `Fabrics` (fabric_id, shop_id, fabric_type, price_per_meter, is_available)
8. `Appointments` (appoint_id, order_id, appointment_date, status)
9. `Feedback` (feedback_id, order_id, rating, comment, feedback_type)
10. `Order_Measurements` (order_measurement_id, order_id, chest, waist, hips, shoulder_width, sleeve_length, dress_length, agreed_at_visit, is_locked)
11. `Order_Details` (order_detail_id, order_id, design_details, tailoring_specs, final_agreed_details)

### التحسينات الهندسية المضافة في AROVA (Architectural Enhancements)
لتحقيق معايير الأنظمة الإدارية الاحترافية والمتطلبات الواردة في الماستر برومبت، تم تحسين المخطط دون إسقاط أي كيان:
- **نظام الترقيم التسلسلي الآمن (`user_sequences`)**: لمنع تكرار الأرقام (1001، 2001، 3001، 4001) تحت ضغط التسجيل المتزامن عبر استعلامات ذرية بقفل السطور.
- **تفكيك المقاسات وتجميدها**: حفظ المقاسات المأخوذة في الزيارة داخل جدول `order_measurements` مع عزلها التام عن جدول مقاسات العميلة في الملف الشخصي `measurements`؛ لضمان عدم تأثر الطلبات القديمة أو حدوث تلاعب بالمقاسات المتفق عليها.
- **التفريق بين معرض الأعمال (Portfolio) وتصاميم الطلب (Designs)**: معرض الأعمال لعرض إبداعات سابقة، والتصاميم هي كاتالوج معروض للطلب المباشر.
- **سجل تاريخ الحالات (Audit History)**: فك الارتباط بين الحالة الحالية وسجل التغييرات (`order_status_history` و `fabric_order_status_history`) لتسجيل من عدل الحالة ومتى وسبب التعديل.
- **فصل سجل الاعتماد (`order_approvals`)**: لتوثيق اللحظة الدقيقة التي وافقت فيها العميلة على المسودة النهائية.
- **سجل المدفوعات اليدوية (`payments`)**: توثيق الدفع المستلم خارج المنصة مع بيان النوع (`tailoring` أو `fabric`) والطرف المسجل.
- **دورة طلبات التعديل (`alteration_requests`)**: إدارة طلبات التعديل بعد التجربة مع صور الخلل وحالات المعالجة.
- **منع تكرار التقييم**: فرض قيد فريد `UNIQUE(order_id, target_type)` لمنع التقييم المتكرر لنفس الجهة عن الطلب نفسه.

---

## 2. مخطط الكيانات والعلاقات (Entity Relationship Diagram - Conceptual)

```mermaid
erDiagram
    USERS ||--o| CUSTOMERS : extends
    USERS ||--o| TAILORS : extends
    USERS ||--o| FABRIC_SHOPS : extends
    USERS ||--o| EMPLOYEES : extends
    USERS ||--o{ NOTIFICATIONS : receives
    USERS ||--o{ ACTIVITY_LOGS : performs

    TAILORS ||--o{ DESIGNS : creates
    TAILORS ||--o{ PORTFOLIOS : owns
    TAILORS ||--o{ APPOINTMENT_SLOTS : defines

    CUSTOMERS ||--o{ ORDERS : places
    TAILORS ||--o{ ORDERS : executes
    ORDERS ||--o{ ORDER_IMAGES : contains
    ORDERS ||--|| ORDER_DETAILS : specifies
    ORDERS ||--|| ORDER_MEASUREMENTS : locks
    ORDERS ||--o{ ORDER_STATUS_HISTORY : tracks
    ORDERS ||--o{ ORDER_APPROVALS : audits
    ORDERS ||--o{ APPOINTMENTS : books
    ORDERS ||--o| ORDER_FABRICS : includes
    ORDERS ||--o{ ALTERATION_REQUESTS : may_have
    ORDERS ||--o{ PAYMENTS : records
    ORDERS ||--o{ FEEDBACK : receives

    FABRIC_SHOPS ||--o{ FABRICS : stocks
    FABRICS ||--o{ ORDER_FABRICS : supplies
    ORDER_FABRICS ||--o{ FABRIC_STATUS_HISTORY : tracks
```

---

## 3. تفاصيل الجداول والحقول والقيود (Data Schema Specifications)

### 3.1 جدول تسلسلات المستخدمين (`user_sequences`)
يستخدم لضمان توليد تسلسلي فريد ذري (Atomic Concurrency-safe Sequence Generation).
- `role_type` VARCHAR(20) PRIMARY KEY ('admin_employee', 'customer', 'tailor', 'fabric_shop')
- `current_number` INT NOT NULL (Initial: 1000, 2000, 3000, 4000)
- `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP

### 3.2 جدول المستخدمين الأساسي (`users`)
- `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY
- `serial_number` VARCHAR(20) NOT NULL UNIQUE (e.g. '2001', '3001')
- `full_name` VARCHAR(100) NOT NULL
- `phone_number` VARCHAR(20) NOT NULL UNIQUE
- `email` VARCHAR(100) NOT NULL UNIQUE
- `password_hash` VARCHAR(255) NOT NULL
- `role` ENUM('admin', 'employee', 'customer', 'tailor', 'fabric_shop') NOT NULL
- `avatar` VARCHAR(255) NULL
- `status` ENUM('active', 'inactive', 'pending_approval', 'suspended') DEFAULT 'active'
- `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
- `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP

### 3.3 جدول بيانات العميلات (`customers`)
- `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY
- `user_id` INT UNSIGNED NOT NULL UNIQUE (FK -> users.id CASCADE)
- `city` VARCHAR(50) NULL
- `address` TEXT NULL
- `notes` TEXT NULL

### 3.4 جدول مقاسات العميلة المرجعية المحفوظة (`customer_saved_measurements`)
- `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY
- `customer_id` INT UNSIGNED NOT NULL (FK -> customers.id CASCADE)
- `title` VARCHAR(50) DEFAULT 'المقاس الأساسي'
- `chest` DECIMAL(5,2) NULL
- `waist` DECIMAL(5,2) NULL
- `hips` DECIMAL(5,2) NULL
- `shoulder_width` DECIMAL(5,2) NULL
- `sleeve_length` DECIMAL(5,2) NULL
- `dress_length` DECIMAL(5,2) NULL
- `additional_notes` TEXT NULL
- `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP

### 3.5 جدول الخياطين (`tailors`)
- `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY
- `user_id` INT UNSIGNED NOT NULL UNIQUE (FK -> users.id CASCADE)
- `shop_name` VARCHAR(150) NOT NULL
- `city` VARCHAR(50) NOT NULL
- `address` TEXT NOT NULL
- `specialization` VARCHAR(150) NOT NULL
- `years_of_experience` INT DEFAULT 0
- `bio` TEXT NULL
- `rating_avg` DECIMAL(3,2) DEFAULT 0.00
- `rating_count` INT UNSIGNED DEFAULT 0
- `is_verified` TINYINT(1) DEFAULT 0

### 3.6 جدول متاجر الأقمشة (`fabric_shops`)
- `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY
- `user_id` INT UNSIGNED NOT NULL UNIQUE (FK -> users.id CASCADE)
- `shop_name` VARCHAR(150) NOT NULL
- `city` VARCHAR(50) NOT NULL
- `address` TEXT NOT NULL
- `contact_person` VARCHAR(100) NULL
- `rating_avg` DECIMAL(3,2) DEFAULT 0.00
- `rating_count` INT UNSIGNED DEFAULT 0
- `is_verified` TINYINT(1) DEFAULT 0

### 3.7 جدول الموظفين (`employees`)
- `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY
- `user_id` INT UNSIGNED NOT NULL UNIQUE (FK -> users.id CASCADE)
- `job_title` VARCHAR(100) NOT NULL
- `department` VARCHAR(100) DEFAULT 'إدارة العمليات والشكاوى'
- `permissions_json` JSON NULL

### 3.8 جدول التصاميم المنشورة للطلب (`designs`)
- `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY
- `tailor_id` INT UNSIGNED NOT NULL (FK -> tailors.id CASCADE)
- `title` VARCHAR(150) NOT NULL
- `category` VARCHAR(50) NOT NULL (فساتين، عبايات، سهرات...)
- `description` TEXT NOT NULL
- `primary_image` VARCHAR(255) NOT NULL
- `estimated_days` INT DEFAULT 7
- `base_price` DECIMAL(10,2) NULL
- `is_active` TINYINT(1) DEFAULT 1
- `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP

### 3.9 جدول معرض أعمال الخياط (`portfolios`)
- `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY
- `tailor_id` INT UNSIGNED NOT NULL (FK -> tailors.id CASCADE)
- `title` VARCHAR(150) NOT NULL
- `category` VARCHAR(50) NULL
- `description` TEXT NULL
- `image_path` VARCHAR(255) NOT NULL
- `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP

### 3.10 جدول فترات المواعيد المتاحة للخياط (`appointment_slots`)
- `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY
- `tailor_id` INT UNSIGNED NOT NULL (FK -> tailors.id CASCADE)
- `slot_date` DATE NOT NULL
- `start_time` TIME NOT NULL
- `end_time` TIME NOT NULL
- `is_booked` TINYINT(1) DEFAULT 0
- `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP

### 3.11 جدول الطلبات الرئيسي (`orders`)
- `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY
- `order_number` VARCHAR(30) NOT NULL UNIQUE (e.g. 'ORD-2026-0001')
- `customer_id` INT UNSIGNED NOT NULL (FK -> customers.id RESTRICT)
- `tailor_id` INT UNSIGNED NOT NULL (FK -> tailors.id RESTRICT)
- `design_id` INT UNSIGNED NULL (FK -> designs.id SET NULL)
- `design_source` ENUM('platform_design', 'custom_upload') NOT NULL
- `item_type` VARCHAR(50) NOT NULL (فستان، عباية، جلابية، سهرة، طقم، أخرى)
- `fabric_source` ENUM('customer_provided', 'shop_purchase') NOT NULL
- `status` ENUM(
    'draft',
    'pending_tailor_review',
    'rejected',
    'accepted',
    'awaiting_appointment',
    'appointment_confirmed',
    'visit_completed',
    'awaiting_customer_approval',
    'revision_requested',
    'approved',
    'awaiting_fabric',
    'ready_to_start',
    'in_progress',
    'ready_for_fitting',
    'alteration_requested',
    'ready_for_delivery',
    'completed',
    'cancelled'
  ) NOT NULL DEFAULT 'pending_tailor_review'
- `execution_stage` ENUM('none', 'cutting', 'sewing', 'fitting', 'final_finishing') DEFAULT 'none'
- `tailoring_price` DECIMAL(10,2) NULL
- `delivery_date` DATE NULL
- `rejection_reason` TEXT NULL
- `notes` TEXT NULL
- `completed_at` DATETIME NULL
- `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
- `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP

### 3.12 جدول صور الطلب والتصاميم المرفقة (`order_images`)
- `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY
- `order_id` INT UNSIGNED NOT NULL (FK -> orders.id CASCADE)
- `image_path` VARCHAR(255) NOT NULL
- `caption` VARCHAR(150) NULL
- `stage` ENUM('initial_design', 'customer_reference', 'tailor_progress', 'final_piece') DEFAULT 'initial_design'
- `uploaded_by` INT UNSIGNED NOT NULL (FK -> users.id)
- `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP

### 3.13 جدول مقاسات الطلب المجمدة (`order_measurements`)
- `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY
- `order_id` INT UNSIGNED NOT NULL UNIQUE (FK -> orders.id CASCADE)
- `chest` DECIMAL(5,2) NULL
- `waist` DECIMAL(5,2) NULL
- `hips` DECIMAL(5,2) NULL
- `shoulder_width` DECIMAL(5,2) NULL
- `sleeve_length` DECIMAL(5,2) NULL
- `dress_length` DECIMAL(5,2) NULL
- `notes` TEXT NULL
- `agreed_at_visit` TINYINT(1) DEFAULT 0
- `is_locked` TINYINT(1) DEFAULT 0
- `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP

### 3.14 جدول تفاصيل الطلب الفنية والزيارة (`order_details`)
- `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY
- `order_id` INT UNSIGNED NOT NULL UNIQUE (FK -> orders.id CASCADE)
- `design_description` TEXT NULL
- `tailoring_specs` TEXT NULL
- `agreed_alterations` TEXT NULL
- `fabric_type_required` VARCHAR(100) NULL
- `meters_required` DECIMAL(5,2) NULL
- `special_instructions` TEXT NULL
- `updated_by` INT UNSIGNED NOT NULL (FK -> users.id)
- `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP

### 3.15 جدول مواعيد الزيارات الميدانية (`appointments`)
- `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY
- `order_id` INT UNSIGNED NOT NULL (FK -> orders.id CASCADE)
- `slot_id` INT UNSIGNED NULL (FK -> appointment_slots.id SET NULL)
- `customer_id` INT UNSIGNED NOT NULL (FK -> customers.id)
- `tailor_id` INT UNSIGNED NOT NULL (FK -> tailors.id)
- `appointment_date` DATETIME NOT NULL
- `status` ENUM('pending', 'confirmed', 'completed', 'cancelled') DEFAULT 'pending'
- `cancellation_reason` TEXT NULL
- `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP

### 3.16 جدول سجل اعتمادات الطلب (`order_approvals`)
- `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY
- `order_id` INT UNSIGNED NOT NULL (FK -> orders.id CASCADE)
- `user_id` INT UNSIGNED NOT NULL (FK -> users.id)
- `approval_type` ENUM('final_details_approval', 'revision_request') NOT NULL
- `status` ENUM('approved', 'rejected') NOT NULL
- `notes` TEXT NULL
- `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP

### 3.17 جدول سجل تاريخ حالات الطلب (`order_status_history`)
- `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY
- `order_id` INT UNSIGNED NOT NULL (FK -> orders.id CASCADE)
- `old_status` VARCHAR(50) NULL
- `new_status` VARCHAR(50) NOT NULL
- `action_title` VARCHAR(100) NOT NULL
- `notes` TEXT NULL
- `changed_by` INT UNSIGNED NOT NULL (FK -> users.id)
- `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP

### 3.18 جداول الأقمشة (`fabrics` & `order_fabrics`)
- **`fabrics`**:
  - `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY
  - `shop_id` INT UNSIGNED NOT NULL (FK -> fabric_shops.id CASCADE)
  - `name` VARCHAR(150) NOT NULL
  - `category` VARCHAR(50) NOT NULL (حرير، شيفون، دانتيل، كريب، قطن...)
  - `color` VARCHAR(50) NOT NULL
  - `price_per_meter` DECIMAL(10,2) NOT NULL
  - `available_meters` DECIMAL(8,2) DEFAULT 0.00
  - `image_path` VARCHAR(255) NOT NULL
  - `description` TEXT NULL
  - `is_available` TINYINT(1) DEFAULT 1
  - `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
- **`order_fabrics`**:
  - `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY
  - `order_id` INT UNSIGNED NOT NULL UNIQUE (FK -> orders.id CASCADE)
  - `fabric_id` INT UNSIGNED NULL (FK -> fabrics.id SET NULL)
  - `shop_id` INT UNSIGNED NULL (FK -> fabric_shops.id SET NULL)
  - `meters_ordered` DECIMAL(5,2) NOT NULL
  - `unit_price` DECIMAL(10,2) NOT NULL
  - `total_price` DECIMAL(10,2) NOT NULL
  - `status` ENUM(
      'not_selected',
      'awaiting_shop_review',
      'awaiting_payment',
      'paid',
      'preparing',
      'ready',
      'sent_to_tailor',
      'received_by_tailor',
      'cancelled'
    ) NOT NULL DEFAULT 'awaiting_shop_review'
  - `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
  - `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP

### 3.19 جدول سجل المدفوعات اليدوية التنظيمية (`payments`)
- `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY
- `order_id` INT UNSIGNED NOT NULL (FK -> orders.id CASCADE)
- `payment_for` ENUM('tailoring', 'fabric') NOT NULL
- `payer_user_id` INT UNSIGNED NOT NULL (FK -> users.id)
- `receiver_user_id` INT UNSIGNED NOT NULL (FK -> users.id)
- `amount` DECIMAL(10,2) NOT NULL
- `status` ENUM('unpaid', 'paid', 'not_required') DEFAULT 'unpaid'
- `payment_method_note` VARCHAR(100) DEFAULT 'استلام نقدي / تحويل يدوي مباشر'
- `recorded_by_user_id` INT UNSIGNED NOT NULL (FK -> users.id)
- `recorded_at` DATETIME DEFAULT CURRENT_TIMESTAMP

### 3.20 جدول طلبات التعديل بعد التجربة (`alteration_requests`)
- `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY
- `order_id` INT UNSIGNED NOT NULL (FK -> orders.id CASCADE)
- `customer_id` INT UNSIGNED NOT NULL (FK -> customers.id)
- `description` TEXT NOT NULL
- `image_path` VARCHAR(255) NULL
- `status` ENUM('pending', 'accepted', 'in_progress', 'resolved', 'rejected') DEFAULT 'pending'
- `tailor_response` TEXT NULL
- `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
- `resolved_at` DATETIME NULL

### 3.21 جدول التقييمات (`feedback`)
- `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY
- `order_id` INT UNSIGNED NOT NULL (FK -> orders.id CASCADE)
- `customer_id` INT UNSIGNED NOT NULL (FK -> customers.id)
- `target_type` ENUM('tailor', 'fabric_shop', 'platform') NOT NULL
- `target_id` INT UNSIGNED NULL
- `rating` TINYINT UNSIGNED NOT NULL (1 to 5)
- `comment` TEXT NULL
- `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
- `CONSTRAINT unique_order_target UNIQUE (order_id, target_type)`

### 3.22 جدول الشكاوى والشكاوي (`complaints`)
- `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY
- `complaint_number` VARCHAR(30) NOT NULL UNIQUE
- `order_id` INT UNSIGNED NULL (FK -> orders.id SET NULL)
- `complainant_user_id` INT UNSIGNED NOT NULL (FK -> users.id)
- `against_user_id` INT UNSIGNED NULL (FK -> users.id)
- `subject` VARCHAR(150) NOT NULL
- `description` TEXT NOT NULL
- `status` ENUM('open', 'under_review', 'action_taken', 'resolved', 'closed') DEFAULT 'open'
- `admin_notes` TEXT NULL
- `resolution` TEXT NULL
- `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
- `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP

### 3.23 جدول الإشعارات الداخلية (`notifications`)
- `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY
- `user_id` INT UNSIGNED NOT NULL (FK -> users.id CASCADE)
- `title` VARCHAR(150) NOT NULL
- `message` TEXT NOT NULL
- `link` VARCHAR(255) NULL
- `type` VARCHAR(50) DEFAULT 'system'
- `is_read` TINYINT(1) DEFAULT 0
- `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
- `INDEX idx_user_unread (user_id, is_read)`

