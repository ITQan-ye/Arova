-- ========================================================
-- AROVA Platform Sample & Test Data
-- Default Password for all test accounts: Password@123
-- Hash: $2y$10$J6RRbtISSpUwPhgKJKk/DuN1BFtx0/PQupjG8CEC6Xf4sv.8rmrvm
--
-- تحذير مهم (WARNING):
-- يستخدم هذا الملف فقط إذا كنت أنشأت قاعدة بيانات فارغة من database/schema.sql.
-- لا تقم باستيراده فوق database/arova_db.sql لأن arova_db.sql يحتوي مسبقاً على هذه الحسابات!
-- ========================================================

USE `arova_db`;

-- 1. Admin Account (Serial: 1001)
INSERT INTO `users` (`id`, `username`, `full_name`, `phone_number`, `email`, `password_hash`, `role`, `status`, `created_at`) VALUES
(1, '1001', 'مدير النظام (إدارة المنصة)', '774718164', 'admin@avora.ye', '$2y$10$J6RRbtISSpUwPhgKJKk/DuN1BFtx0/PQupjG8CEC6Xf4sv.8rmrvm', 'admin', 'active', NOW());

-- 2. Employee Account (Serial: 1002)
INSERT INTO `users` (`id`, `username`, `full_name`, `phone_number`, `email`, `password_hash`, `role`, `status`, `created_at`) VALUES
(2, '1002', 'أحمد الرقابي (موظف تشغيل ومتابعة)', '771002002', 'employee@avora.ye', '$2y$10$J6RRbtISSpUwPhgKJKk/DuN1BFtx0/PQupjG8CEC6Xf4sv.8rmrvm', 'employee', 'active', NOW());

INSERT INTO `employees` (`user_id`, `job_title`, `department`) VALUES
(2, 'مشرف متابعة الطلبات والشكاوى', 'قسم الجودة والرقابة');

-- 3. Tailor Account (Serial: 3001)
INSERT INTO `users` (`id`, `username`, `full_name`, `phone_number`, `email`, `password_hash`, `role`, `status`, `created_at`) VALUES
(3, '3001', 'دار خياطة وتصميم حلاوة', '770112201', 'halawa@avora.ye', '$2y$10$J6RRbtISSpUwPhgKJKk/DuN1BFtx0/PQupjG8CEC6Xf4sv.8rmrvm', 'tailor', 'active', NOW());

INSERT INTO `tailors` (`user_id`, `shop_name`, `city`, `address`, `specialization`, `years_of_experience`, `bio`, `rating_avg`, `rating_count`, `is_verified`) VALUES
(3, 'دار خياطة وتصميم حلاوة', 'صنعاء', 'شارع حدة - برج الملكة', 'فساتين سهرة وأعراس', 10, 'خبرة في تصميم وخياطة أرقى فساتين السهرة والأعراس بأدق المقاييس.', 4.90, 28, 1);

-- 4. Fabric Shop Account (Serial: 4001)
INSERT INTO `users` (`id`, `username`, `full_name`, `phone_number`, `email`, `password_hash`, `role`, `status`, `created_at`) VALUES
(4, '4001', 'متجر الحرير الملكي للأقمشة الفاخرة', '771122331', 'silk.palace@avora.ye', '$2y$10$J6RRbtISSpUwPhgKJKk/DuN1BFtx0/PQupjG8CEC6Xf4sv.8rmrvm', 'fabric_shop', 'active', NOW());

INSERT INTO `fabric_shops` (`user_id`, `shop_name`, `city`, `address`, `contact_person`, `rating_avg`, `rating_count`, `is_verified`) VALUES
(4, 'متجر الحرير الملكي للأقمشة الفاخرة', 'صنعاء', 'شارع القصر - سوق الأقمشة', 'الأستاذ عبده الشريف', 4.85, 42, 1);

-- 5. Suspended Account for Testing Login Denial (Serial: 2999)
INSERT INTO `users` (`id`, `username`, `full_name`, `phone_number`, `email`, `password_hash`, `role`, `status`, `created_at`) VALUES
(5, '2999', 'حساب عميلة موقوف للاختبار', '772999999', 'suspended@avora.ye', '$2y$10$J6RRbtISSpUwPhgKJKk/DuN1BFtx0/PQupjG8CEC6Xf4sv.8rmrvm', 'customer', 'suspended', NOW());

INSERT INTO `customers` (`user_id`, `city`) VALUES (5, 'صنعاء');

-- Update Sequence Counters to match seeded data:
UPDATE `user_sequences` SET `current_number` = 1002 WHERE `role_type` = 'admin_employee';
UPDATE `user_sequences` SET `current_number` = 3001 WHERE `role_type` = 'tailor';
UPDATE `user_sequences` SET `current_number` = 4001 WHERE `role_type` = 'fabric_shop';
UPDATE `user_sequences` SET `current_number` = 2000 WHERE `role_type` = 'customer';
