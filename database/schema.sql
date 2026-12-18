-- ========================================================
-- AROVA Platform Database Schema
-- Database Name: arova_db
-- Engine: InnoDB
-- Charset: utf8mb4
-- Collation: utf8mb4_unicode_ci
--
-- تحذير مهم (WARNING):
-- يحتوي هذا الملف على أوامر DROP TABLE IF EXISTS لإعادة بناء الجداول من الصفر.
-- لا تقم بتشغيله على قاعدة بيانات تحتوي على بيانات فعلية مهمة!
-- للاستيراد الفوري للنظام مع البيانات المبدئية استخدم: database/arova_db.sql
-- ========================================================

CREATE DATABASE IF NOT EXISTS `arova_db` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `arova_db`;

SET FOREIGN_KEY_CHECKS = 0;

-- Drop tables if re-creating
DROP TABLE IF EXISTS `notification_reads`;
DROP TABLE IF EXISTS `notifications`;
DROP TABLE IF EXISTS `activity_logs`;
DROP TABLE IF EXISTS `login_attempts`;
DROP TABLE IF EXISTS `system_settings`;
DROP TABLE IF EXISTS `customer_settings`;
DROP TABLE IF EXISTS `tailor_settings`;
DROP TABLE IF EXISTS `fabric_shop_settings`;
DROP TABLE IF EXISTS `complaint_updates`;
DROP TABLE IF EXISTS `complaints`;
DROP TABLE IF EXISTS `feedback`;
DROP TABLE IF EXISTS `alteration_images`;
DROP TABLE IF EXISTS `alteration_requests`;
DROP TABLE IF EXISTS `payments`;
DROP TABLE IF EXISTS `fabric_order_status_history`;
DROP TABLE IF EXISTS `order_fabrics`;
DROP TABLE IF EXISTS `fabric_images`;
DROP TABLE IF EXISTS `fabrics`;
DROP TABLE IF EXISTS `fabric_categories`;
DROP TABLE IF EXISTS `order_status_history`;
DROP TABLE IF EXISTS `order_approvals`;
DROP TABLE IF EXISTS `appointments`;
DROP TABLE IF EXISTS `appointment_slots`;
DROP TABLE IF EXISTS `order_measurements`;
DROP TABLE IF EXISTS `measurements`;
DROP TABLE IF EXISTS `order_details`;
DROP TABLE IF EXISTS `order_images`;
DROP TABLE IF EXISTS `orders`;
DROP TABLE IF EXISTS `tailor_specialties`;
DROP TABLE IF EXISTS `specialties`;
DROP TABLE IF EXISTS `portfolio_images`;
DROP TABLE IF EXISTS `portfolios`;
DROP TABLE IF EXISTS `design_images`;
DROP TABLE IF EXISTS `designs`;
DROP TABLE IF EXISTS `employees`;
DROP TABLE IF EXISTS `fabric_shops`;
DROP TABLE IF EXISTS `tailors`;
DROP TABLE IF EXISTS `customers`;
DROP TABLE IF EXISTS `user_permissions`;
DROP TABLE IF EXISTS `role_permissions`;
DROP TABLE IF EXISTS `permissions`;
DROP TABLE IF EXISTS `roles`;
DROP TABLE IF EXISTS `user_sequences`;
DROP TABLE IF EXISTS `users`;

SET FOREIGN_KEY_CHECKS = 1;

-- --------------------------------------------------------
-- 1. جدول تسلسلات المستخدمين (User Sequences)
-- يضمن التوليد الذري الآمن للأرقام التسلسلية مع القفل (Concurrency-Safe)
-- --------------------------------------------------------
CREATE TABLE `user_sequences` (
    `role_type` VARCHAR(30) NOT NULL PRIMARY KEY,
    `current_number` INT NOT NULL,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `user_sequences` (`role_type`, `current_number`) VALUES
('admin_employee', 1000),
('customer', 2000),
('tailor', 3000),
('fabric_shop', 4000);

-- --------------------------------------------------------
-- 2. جدول المستخدمين الموحد (Users Table)
-- username يحفظ الرقم التسلسلي الفريد (2001, 3001, 4001, 1001)
-- --------------------------------------------------------
CREATE TABLE `users` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `username` VARCHAR(50) NOT NULL UNIQUE COMMENT 'الرقم التسلسلي الفريد للدخول',
    `full_name` VARCHAR(100) NOT NULL,
    `phone_number` VARCHAR(20) NOT NULL UNIQUE,
    `email` VARCHAR(100) NULL UNIQUE,
    `password_hash` VARCHAR(255) NOT NULL,
    `role` ENUM('admin', 'employee', 'customer', 'tailor', 'fabric_shop') NOT NULL,
    `avatar` VARCHAR(255) NULL,
    `status` ENUM('active', 'inactive', 'pending_approval', 'suspended') DEFAULT 'active',
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_users_role` (`role`),
    INDEX `idx_users_phone` (`phone_number`),
    INDEX `idx_users_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 3. الأدوار والصلاحيات (RBAC System)
-- --------------------------------------------------------
CREATE TABLE `roles` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(50) NOT NULL UNIQUE,
    `display_name` VARCHAR(100) NOT NULL,
    `description` TEXT NULL,
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `roles` (`name`, `display_name`, `description`) VALUES
('admin', 'مدير النظام', 'صلاحيات كاملة لإدارة المنصة والمستخدمين والإعدادات'),
('employee', 'موظف المنصة', 'صلاحيات إدارية وتشغيلية محددة لمتابعة الطلبات والشكاوى'),
('customer', 'عميلة', 'صلاحيات إنشاء الطلبات وتصفح التصاميم وحجز المواعيد والاعتماد'),
('tailor', 'خياط', 'صلاحيات استقبال الطلبات، إدارة المقاسات والمواعيد والتنفيذ'),
('fabric_shop', 'متجر أقمشة', 'صلاحيات إدارة الأقمشة واستقبال طلبات القماش وتجهيزها');

CREATE TABLE `permissions` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `code` VARCHAR(100) NOT NULL UNIQUE,
    `name` VARCHAR(150) NOT NULL,
    `category` VARCHAR(50) NOT NULL,
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `permissions` (`code`, `name`, `category`) VALUES
('users.manage', 'إدارة المستخدمين والاعتمادات', 'admin'),
('orders.view_all', 'مشاهدة كافة الطلبات إدارياً', 'admin'),
('complaints.manage', 'معالجة الشكاوى والشكاوي', 'admin'),
('reports.view', 'عرض التقارير التشغيلية والإحصائيات', 'admin'),
('settings.manage', 'إدارة إعدادات النظام العامة', 'admin'),
('employees.manage', 'إدارة الموظفين والصلاحيات', 'admin');

CREATE TABLE `role_permissions` (
    `role_id` INT UNSIGNED NOT NULL,
    `permission_id` INT UNSIGNED NOT NULL,
    PRIMARY KEY (`role_id`, `permission_id`),
    FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE,
    FOREIGN KEY (`permission_id`) REFERENCES `permissions` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `user_permissions` (
    `user_id` INT UNSIGNED NOT NULL,
    `permission_id` INT UNSIGNED NOT NULL,
    PRIMARY KEY (`user_id`, `permission_id`),
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
    FOREIGN KEY (`permission_id`) REFERENCES `permissions` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 4. جداول بيانات الأطراف (Actor Profile Tables)
-- --------------------------------------------------------
CREATE TABLE `customers` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT UNSIGNED NOT NULL UNIQUE,
    `city` VARCHAR(100) NULL,
    `address` TEXT NULL,
    `notes` TEXT NULL,
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `tailors` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT UNSIGNED NOT NULL UNIQUE,
    `shop_name` VARCHAR(150) NOT NULL,
    `city` VARCHAR(100) NOT NULL,
    `address` TEXT NOT NULL,
    `specialization` VARCHAR(150) NOT NULL DEFAULT 'فساتين وعبايات',
    `years_of_experience` INT UNSIGNED DEFAULT 0,
    `bio` TEXT NULL,
    `shop_image` VARCHAR(255) NULL,
    `rating_avg` DECIMAL(3,2) DEFAULT 0.00,
    `rating_count` INT UNSIGNED DEFAULT 0,
    `is_verified` TINYINT(1) DEFAULT 1,
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `fabric_shops` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT UNSIGNED NOT NULL UNIQUE,
    `shop_name` VARCHAR(150) NOT NULL,
    `city` VARCHAR(100) NOT NULL,
    `address` TEXT NOT NULL,
    `shop_image` VARCHAR(255) NULL,
    `contact_person` VARCHAR(100) NULL,
    `rating_avg` DECIMAL(3,2) DEFAULT 0.00,
    `rating_count` INT UNSIGNED DEFAULT 0,
    `is_verified` TINYINT(1) DEFAULT 1,
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `employees` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT UNSIGNED NOT NULL UNIQUE,
    `job_title` VARCHAR(100) NOT NULL DEFAULT 'مسؤول متابعة وتشغيل',
    `department` VARCHAR(100) NOT NULL DEFAULT 'خدمة العملاء والشكاوى',
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 5. التخصصات ومعرض الأعمال والتصاميم (Specialties, Portfolios, Designs)
-- --------------------------------------------------------
CREATE TABLE `specialties` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(100) NOT NULL UNIQUE,
    `description` VARCHAR(255) NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `specialties` (`name`, `description`) VALUES
('فساتين سهرة ومناسبات', 'تصميم وخياطة فساتين السهرة والأعراس بتطريز متقن'),
('عبايات وشيلات راقية', 'تفصيل العبايات الخليجية والعملية بمختلف القصات'),
('جلابيات واستقبال', 'أزياء تراثية وعصرية للمناسبات العائلية والاستقبال'),
('أطقم رسمية وبدلات', 'أطقم نسائية راقية للعمل والمؤتمرات'),
('خياطة وتعديل عام', 'كافة أعمال التفصيل والتعديل الدقيق');

CREATE TABLE `tailor_specialties` (
    `tailor_id` INT UNSIGNED NOT NULL,
    `specialty_id` INT UNSIGNED NOT NULL,
    PRIMARY KEY (`tailor_id`, `specialty_id`),
    FOREIGN KEY (`tailor_id`) REFERENCES `tailors` (`id`) ON DELETE CASCADE,
    FOREIGN KEY (`specialty_id`) REFERENCES `specialties` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `portfolios` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `tailor_id` INT UNSIGNED NOT NULL,
    `title` VARCHAR(150) NOT NULL,
    `category` VARCHAR(50) NULL,
    `description` TEXT NULL,
    `image_path` VARCHAR(255) NOT NULL,
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`tailor_id`) REFERENCES `tailors` (`id`) ON DELETE CASCADE,
    INDEX `idx_portfolio_tailor` (`tailor_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `portfolio_images` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `portfolio_id` INT UNSIGNED NOT NULL,
    `image_path` VARCHAR(255) NOT NULL,
    `caption` VARCHAR(150) NULL,
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`portfolio_id`) REFERENCES `portfolios` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `designs` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `tailor_id` INT UNSIGNED NOT NULL,
    `title` VARCHAR(150) NOT NULL,
    `category` VARCHAR(50) NOT NULL,
    `description` TEXT NOT NULL,
    `primary_image` VARCHAR(255) NOT NULL,
    `estimated_days` INT UNSIGNED DEFAULT 7,
    `base_price` DECIMAL(10,2) NULL,
    `is_active` TINYINT(1) DEFAULT 1,
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`tailor_id`) REFERENCES `tailors` (`id`) ON DELETE CASCADE,
    INDEX `idx_designs_tailor` (`tailor_id`),
    INDEX `idx_designs_category` (`category`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `design_images` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `design_id` INT UNSIGNED NOT NULL,
    `image_path` VARCHAR(255) NOT NULL,
    `caption` VARCHAR(150) NULL,
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`design_id`) REFERENCES `designs` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 6. المقاسات المرجعية المحفوظة للعميلة (Customer Saved Measurements)
-- --------------------------------------------------------
CREATE TABLE `measurements` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `customer_id` INT UNSIGNED NOT NULL,
    `title` VARCHAR(100) DEFAULT 'المقاس الأساسي',
    `chest` DECIMAL(5,2) NULL COMMENT 'محيط الصدر بالسم',
    `waist` DECIMAL(5,2) NULL COMMENT 'محيط الخصر بالسم',
    `hips` DECIMAL(5,2) NULL COMMENT 'محيط الورك بالسم',
    `shoulder_width` DECIMAL(5,2) NULL COMMENT 'عرض الكتفين بالسم',
    `sleeve_length` DECIMAL(5,2) NULL COMMENT 'طول الكم بالسم',
    `dress_length` DECIMAL(5,2) NULL COMMENT 'الطول الكلي بالسم',
    `notes` TEXT NULL,
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 7. فترات المواعيد وجدول الزيارات (Appointment Slots & Appointments)
-- --------------------------------------------------------
CREATE TABLE `appointment_slots` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `tailor_id` INT UNSIGNED NOT NULL,
    `slot_date` DATE NOT NULL,
    `start_time` TIME NOT NULL,
    `end_time` TIME NOT NULL,
    `is_booked` TINYINT(1) DEFAULT 0,
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`tailor_id`) REFERENCES `tailors` (`id`) ON DELETE CASCADE,
    INDEX `idx_slots_tailor_date` (`tailor_id`, `slot_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 8. جدول الطلبات الرئيسي (Orders Table)
-- --------------------------------------------------------
CREATE TABLE `orders` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `order_number` VARCHAR(30) NOT NULL UNIQUE COMMENT 'رمز تتبع فريد e.g. ORD-2026-0001',
    `customer_id` INT UNSIGNED NOT NULL,
    `tailor_id` INT UNSIGNED NOT NULL,
    `design_id` INT UNSIGNED NULL,
    `design_source` ENUM('platform_design', 'custom_upload') NOT NULL,
    `item_type` VARCHAR(50) NOT NULL,
    `fabric_source` ENUM('customer_provided', 'shop_purchase') NOT NULL,
    `status` ENUM(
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
    ) NOT NULL DEFAULT 'pending_tailor_review',
    `execution_stage` ENUM('none', 'cutting', 'sewing', 'fitting', 'final_finishing') DEFAULT 'none',
    `tailoring_price` DECIMAL(10,2) NULL,
    `delivery_date` DATE NULL,
    `rejection_reason` TEXT NULL,
    `notes` TEXT NULL,
    `completed_at` DATETIME NULL,
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE RESTRICT,
    FOREIGN KEY (`tailor_id`) REFERENCES `tailors` (`id`) ON DELETE RESTRICT,
    FOREIGN KEY (`design_id`) REFERENCES `designs` (`id`) ON DELETE SET NULL,
    INDEX `idx_orders_customer` (`customer_id`),
    INDEX `idx_orders_tailor` (`tailor_id`),
    INDEX `idx_orders_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `order_images` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `order_id` INT UNSIGNED NOT NULL,
    `image_path` VARCHAR(255) NOT NULL,
    `caption` VARCHAR(150) NULL,
    `stage` ENUM('initial_design', 'customer_reference', 'tailor_progress', 'final_piece') DEFAULT 'initial_design',
    `uploaded_by` INT UNSIGNED NOT NULL,
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
    FOREIGN KEY (`uploaded_by`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 9. مقاسات وتفاصيل الطلب المجمدة (Frozen Order Details & Measurements)
-- --------------------------------------------------------
CREATE TABLE `order_measurements` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `order_id` INT UNSIGNED NOT NULL UNIQUE,
    `chest` DECIMAL(5,2) NULL,
    `waist` DECIMAL(5,2) NULL,
    `hips` DECIMAL(5,2) NULL,
    `shoulder_width` DECIMAL(5,2) NULL,
    `sleeve_length` DECIMAL(5,2) NULL,
    `dress_length` DECIMAL(5,2) NULL,
    `notes` TEXT NULL,
    `agreed_at_visit` TINYINT(1) DEFAULT 0,
    `is_locked` TINYINT(1) DEFAULT 0,
    `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `order_details` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `order_id` INT UNSIGNED NOT NULL UNIQUE,
    `design_description` TEXT NULL,
    `tailoring_specs` TEXT NULL,
    `agreed_alterations` TEXT NULL,
    `fabric_type_required` VARCHAR(100) NULL,
    `meters_required` DECIMAL(5,2) NULL,
    `special_instructions` TEXT NULL,
    `updated_by` INT UNSIGNED NOT NULL,
    `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
    FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `appointments` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `order_id` INT UNSIGNED NOT NULL,
    `slot_id` INT UNSIGNED NULL,
    `customer_id` INT UNSIGNED NOT NULL,
    `tailor_id` INT UNSIGNED NOT NULL,
    `appointment_date` DATETIME NOT NULL,
    `status` ENUM('pending', 'confirmed', 'completed', 'cancelled') DEFAULT 'pending',
    `cancellation_reason` TEXT NULL,
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
    FOREIGN KEY (`slot_id`) REFERENCES `appointment_slots` (`id`) ON DELETE SET NULL,
    FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE CASCADE,
    FOREIGN KEY (`tailor_id`) REFERENCES `tailors` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `order_approvals` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `order_id` INT UNSIGNED NOT NULL,
    `user_id` INT UNSIGNED NOT NULL,
    `approval_type` ENUM('final_details_approval', 'revision_request') NOT NULL,
    `status` ENUM('approved', 'rejected') NOT NULL,
    `notes` TEXT NULL,
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `order_status_history` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `order_id` INT UNSIGNED NOT NULL,
    `old_status` VARCHAR(50) NULL,
    `new_status` VARCHAR(50) NOT NULL,
    `action_title` VARCHAR(100) NOT NULL,
    `notes` TEXT NULL,
    `changed_by` INT UNSIGNED NOT NULL,
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
    FOREIGN KEY (`changed_by`) REFERENCES `users` (`id`) ON DELETE CASCADE,
    INDEX `idx_history_order` (`order_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 10. الأقمشة وطلبات الأقمشة (Fabrics & Fabric Orders)
-- --------------------------------------------------------
CREATE TABLE `fabric_categories` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(100) NOT NULL UNIQUE,
    `description` VARCHAR(255) NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `fabric_categories` (`name`, `description`) VALUES
('حرير طبيعي وصناعي', 'أقمشة حريرية ناعمة وفاخرة للمناسبات'),
('شيفون وكريب', 'أقمشة خفيفة وانسيابية للفساتين والعبايات'),
('دانتيل وتل وتطريز', 'أقمشة مشغولة ومزخرفة للسهرات'),
('قطن ولينن وكتان', 'أقمشة صيفية مريحة وباردة'),
('مخمل وجوخ وصوف', 'أقمشة شتوية فخمة ودافئة');

CREATE TABLE `fabrics` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `shop_id` INT UNSIGNED NOT NULL,
    `category_id` INT UNSIGNED NULL,
    `name` VARCHAR(150) NOT NULL,
    `fabric_type` VARCHAR(100) NOT NULL,
    `color` VARCHAR(50) NOT NULL,
    `price_per_meter` DECIMAL(10,2) NOT NULL,
    `available_meters` DECIMAL(8,2) DEFAULT 0.00,
    `image_path` VARCHAR(255) NOT NULL,
    `description` TEXT NULL,
    `is_available` TINYINT(1) DEFAULT 1,
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`shop_id`) REFERENCES `fabric_shops` (`id`) ON DELETE CASCADE,
    FOREIGN KEY (`category_id`) REFERENCES `fabric_categories` (`id`) ON DELETE SET NULL,
    INDEX `idx_fabrics_shop` (`shop_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `fabric_images` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `fabric_id` INT UNSIGNED NOT NULL,
    `image_path` VARCHAR(255) NOT NULL,
    `caption` VARCHAR(150) NULL,
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`fabric_id`) REFERENCES `fabrics` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `order_fabrics` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `order_id` INT UNSIGNED NOT NULL,
    `fabric_id` INT UNSIGNED NULL,
    `shop_id` INT UNSIGNED NULL,
    `meters_ordered` DECIMAL(5,2) NOT NULL,
    `unit_price` DECIMAL(10,2) NOT NULL,
    `total_price` DECIMAL(10,2) NOT NULL,
    `status` VARCHAR(50) NOT NULL DEFAULT 'awaiting_shop_review',
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `previous_order_fabric_id` INT UNSIGNED NULL,
    `rejection_reason` TEXT NULL,
    `rejected_by` INT UNSIGNED NULL,
    `rejected_at` DATETIME NULL,
    `shop_settlement_status` ENUM('unpaid', 'paid', 'not_required') NOT NULL DEFAULT 'unpaid',
    `shop_settled_at` DATETIME NULL,
    `shop_settlement_note` VARCHAR(255) NULL,
    `shop_payment_id` INT UNSIGNED NULL,
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_of_order_id` (`order_id`),
    FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
    FOREIGN KEY (`fabric_id`) REFERENCES `fabrics` (`id`) ON DELETE SET NULL,
    FOREIGN KEY (`shop_id`) REFERENCES `fabric_shops` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `fabric_order_status_history` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `order_fabric_id` INT UNSIGNED NOT NULL,
    `old_status` VARCHAR(50) NULL,
    `new_status` VARCHAR(50) NOT NULL,
    `notes` TEXT NULL,
    `changed_by` INT UNSIGNED NOT NULL,
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`order_fabric_id`) REFERENCES `order_fabrics` (`id`) ON DELETE CASCADE,
    FOREIGN KEY (`changed_by`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 11. سجل المدفوعات اليدوية التنظيمية (Manual Payments Ledger)
-- --------------------------------------------------------
CREATE TABLE `payments` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `order_id` INT UNSIGNED NOT NULL,
    `payment_for` ENUM('tailoring', 'fabric') NOT NULL,
    `payer_user_id` INT UNSIGNED NOT NULL,
    `receiver_user_id` INT UNSIGNED NOT NULL,
    `amount` DECIMAL(10,2) NOT NULL,
    `status` ENUM('unpaid', 'paid', 'not_required') DEFAULT 'unpaid',
    `payment_method_note` VARCHAR(150) DEFAULT 'استلام نقدي / تحويل يدوي خارج المنصة',
    `recorded_by_user_id` INT UNSIGNED NOT NULL,
    `recorded_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
    FOREIGN KEY (`payer_user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
    FOREIGN KEY (`receiver_user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
    FOREIGN KEY (`recorded_by_user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
    INDEX `idx_payments_order` (`order_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 12. طلبات التعديل والتجربة (Alterations)
-- --------------------------------------------------------
CREATE TABLE `alteration_requests` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `order_id` INT UNSIGNED NOT NULL,
    `customer_id` INT UNSIGNED NOT NULL,
    `description` TEXT NOT NULL,
    `image_path` VARCHAR(255) NULL,
    `status` ENUM('pending', 'accepted', 'in_progress', 'resolved', 'rejected') DEFAULT 'pending',
    `tailor_response` TEXT NULL,
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    `resolved_at` DATETIME NULL,
    FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
    FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `alteration_images` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `alteration_id` INT UNSIGNED NOT NULL,
    `image_path` VARCHAR(255) NOT NULL,
    `caption` VARCHAR(150) NULL,
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`alteration_id`) REFERENCES `alteration_requests` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 13. التقييمات والشكاوى (Feedback & Complaints)
-- --------------------------------------------------------
CREATE TABLE `feedback` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `order_id` INT UNSIGNED NOT NULL,
    `customer_id` INT UNSIGNED NOT NULL,
    `target_type` ENUM('tailor', 'fabric_shop', 'platform') NOT NULL,
    `target_id` INT UNSIGNED NULL,
    `rating` TINYINT UNSIGNED NOT NULL COMMENT 'من 1 إلى 5 نجوم',
    `comment` TEXT NULL,
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
    FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE CASCADE,
    CONSTRAINT `unique_order_feedback_target` UNIQUE (`order_id`, `target_type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `complaints` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `complaint_number` VARCHAR(30) NOT NULL UNIQUE,
    `order_id` INT UNSIGNED NULL,
    `complainant_user_id` INT UNSIGNED NOT NULL,
    `against_user_id` INT UNSIGNED NULL,
    `subject` VARCHAR(150) NOT NULL,
    `description` TEXT NOT NULL,
    `status` ENUM('open', 'under_review', 'action_taken', 'resolved', 'closed') DEFAULT 'open',
    `admin_notes` TEXT NULL,
    `resolution` TEXT NULL,
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE SET NULL,
    FOREIGN KEY (`complainant_user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
    FOREIGN KEY (`against_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `complaint_updates` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `complaint_id` INT UNSIGNED NOT NULL,
    `user_id` INT UNSIGNED NOT NULL,
    `message` TEXT NOT NULL,
    `is_internal_admin` TINYINT(1) DEFAULT 0,
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`complaint_id`) REFERENCES `complaints` (`id`) ON DELETE CASCADE,
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 14. الإشعارات وسجلات الأنشطة وحماية النظام (Notifications & Logs)
-- --------------------------------------------------------
CREATE TABLE `notifications` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT UNSIGNED NOT NULL,
    `title` VARCHAR(150) NOT NULL,
    `message` TEXT NOT NULL,
    `link` VARCHAR(255) NULL,
    `type` VARCHAR(50) DEFAULT 'system',
    `is_read` TINYINT(1) DEFAULT 0,
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
    INDEX `idx_notif_user_read` (`user_id`, `is_read`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `notification_reads` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `notification_id` INT UNSIGNED NOT NULL,
    `user_id` INT UNSIGNED NOT NULL,
    `read_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`notification_id`) REFERENCES `notifications` (`id`) ON DELETE CASCADE,
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `activity_logs` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT UNSIGNED NULL,
    `action` VARCHAR(100) NOT NULL,
    `details` TEXT NULL,
    `ip_address` VARCHAR(45) NULL,
    `user_agent` VARCHAR(255) NULL,
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
    INDEX `idx_logs_user` (`user_id`),
    INDEX `idx_logs_action` (`action`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `login_attempts` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `identifier` VARCHAR(100) NOT NULL,
    `ip_address` VARCHAR(45) NOT NULL,
    `attempted_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    `is_successful` TINYINT(1) DEFAULT 0,
    INDEX `idx_attempts_ip` (`ip_address`, `attempted_at`),
    INDEX `idx_attempts_user` (`identifier`, `attempted_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `system_settings` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `setting_key` VARCHAR(50) NOT NULL UNIQUE,
    `setting_value` TEXT NULL,
    `setting_group` VARCHAR(50) DEFAULT 'general',
    `description` VARCHAR(255) NULL,
    `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `customer_settings` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `customer_id` INT UNSIGNED NOT NULL,
    `setting_key` VARCHAR(50) NOT NULL,
    `setting_value` TEXT NULL,
    `updated_at` DATETIME DEFAULT NULL,
    UNIQUE KEY `uq_customer_key` (`customer_id`, `setting_key`),
    INDEX `idx_customer_id` (`customer_id`),
    FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `tailor_settings` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `tailor_id` INT UNSIGNED NOT NULL,
    `setting_key` VARCHAR(50) NOT NULL,
    `setting_value` TEXT NULL,
    `updated_at` DATETIME DEFAULT NULL,
    UNIQUE KEY `uq_tailor_key` (`tailor_id`, `setting_key`),
    INDEX `idx_tailor_id` (`tailor_id`),
    FOREIGN KEY (`tailor_id`) REFERENCES `tailors` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `fabric_shop_settings` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `shop_id` INT UNSIGNED NOT NULL,
    `setting_key` VARCHAR(50) NOT NULL,
    `setting_value` TEXT NULL,
    `updated_at` DATETIME DEFAULT NULL,
    UNIQUE KEY `uk_shop_setting` (`shop_id`, `setting_key`),
    FOREIGN KEY (`shop_id`) REFERENCES `fabric_shops` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `system_settings` (`setting_key`, `setting_value`, `setting_group`, `description`) VALUES
('site_name', 'AROVA', 'general', 'اسم المنصة الرسمي'),
('site_tagline', 'المنصة الرائدة لإدارة وتفصيل الأزياء النسائية', 'general', 'الوصف المختصر'),
('max_login_attempts', '5', 'security', 'أقصى عدد محاولات دخول خاطئة قبل الحظر المؤقت'),
('lockout_time_minutes', '15', 'security', 'مدة الحظر المؤقت بالدقائق'),
('customer_auto_active', '1', 'security', 'تفعيل حساب العميلة مباشرة عند التسجيل (1=نعم)'),
('hero_image', 'hero_fashion.png', 'hero', 'صورة الشريحة الأولى في واجهة الهيرو'),
('hero_slide2_image', 'hero_fashion2.png', 'hero', 'صورة الشريحة الثانية في واجهة الهيرو'),
('hero_slide3_badge', 'أقمشة أصلية وخامات حصرية', 'hero', 'نص الشارة الترويجية للشريحة الثالثة في الهيرو'),
('hero_slide3_title', 'أفخر أنواع الحرير <span class="text-gradient">والدانتيل والأقمشة العالمية</span>', 'hero', 'العنوان الرئيسي للشريحة الثالثة في واجهة الهيرو'),
('hero_slide3_description', 'تنسيق مباشر ومضمون مع كبرى متاجر الأقمشة لتوريد الخامة المختارة لخياط التفصيل مع فحص دقيق للجودة والمواصفات.', 'hero', 'الوصف الترويجي للشريحة الثالثة في واجهة الهيرو'),
('hero_slide3_image', 'img/f3.png', 'hero', 'صورة الشريحة الثالثة في واجهة الهيرو'),
('auth_login_image', 'img/fashion2.png', 'hero', 'صورة واجهة صفحة تسجيل الدخول'),
('auth_register_image', 'img/f3.png', 'hero', 'صورة واجهة صفحة إنشاء حساب جديد');

