-- ========================================================
-- AROVA Platform Sample & Test Data (Phase 2)
-- Default Password for all test accounts: Password123!
-- Hash: $2y$10$0qVV7nyDllRwOgdkugeKmOGQ9wybqYuTee7refh5nES5WdqYBt.Au
-- ========================================================

USE `AROVA_db`;

-- 1. Admin Account (Serial: 1001)
INSERT INTO `users` (`id`, `username`, `full_name`, `phone_number`, `email`, `password_hash`, `role`, `status`, `created_at`) VALUES
(1, '1001', 'م. أروى الإدريسي (مدير المنصة)', '771001001', 'admin@AROVA.com', '$2y$10$0qVV7nyDllRwOgdkugeKmOGQ9wybqYuTee7refh5nES5WdqYBt.Au', 'admin', 'active', NOW());

-- 2. Employee Account (Serial: 1002)
INSERT INTO `users` (`id`, `username`, `full_name`, `phone_number`, `email`, `password_hash`, `role`, `status`, `created_at`) VALUES
(2, '1002', 'أحمد الرقابي (موظف تشغيل ومتابعة)', '771002002', 'employee@AROVA.com', '$2y$10$0qVV7nyDllRwOgdkugeKmOGQ9wybqYuTee7refh5nES5WdqYBt.Au', 'employee', 'active', NOW());

INSERT INTO `employees` (`user_id`, `job_title`, `department`) VALUES
(2, 'مشرف متابعة الطلبات والشكاوى', 'قسم الجودة والرقابة');

-- 3. Tailor Account (Serial: 3001)
INSERT INTO `users` (`id`, `username`, `full_name`, `phone_number`, `email`, `password_hash`, `role`, `status`, `created_at`) VALUES
(3, '3001', 'خياط دار الأناقة للخياطة النسائية', '773001001', 'elegance@AROVA.com', '$2y$10$0qVV7nyDllRwOgdkugeKmOGQ9wybqYuTee7refh5nES5WdqYBt.Au', 'tailor', 'active', NOW());

INSERT INTO `tailors` (`user_id`, `shop_name`, `city`, `address`, `specialization`, `years_of_experience`, `bio`, `rating_avg`, `rating_count`, `is_verified`) VALUES
(3, 'خياط دار الأناقة', 'صنعاء', 'شارع حدة - بجوار مجمع الرويشان', 'فساتين سهرة وأعراس وعبايات راقية', 12, 'خبرة تزيد عن 12 عاماً في خياطة وتصميم وتطريز أرقى فساتين السهرة والأعراس النسائية بأدق المقاييس.', 4.90, 28, 1);

-- 4. Fabric Shop Account (Serial: 4001)
INSERT INTO `users` (`id`, `username`, `full_name`, `phone_number`, `email`, `password_hash`, `role`, `status`, `created_at`) VALUES
(4, '4001', 'متجر الحرير الملكي للأقمشة الفاخرة', '774001001', 'silk@AROVA.com', '$2y$10$0qVV7nyDllRwOgdkugeKmOGQ9wybqYuTee7refh5nES5WdqYBt.Au', 'fabric_shop', 'active', NOW());

INSERT INTO `fabric_shops` (`user_id`, `shop_name`, `city`, `address`, `contact_person`, `rating_avg`, `rating_count`, `is_verified`) VALUES
(4, 'الحرير الملكي للأقمشة', 'صنعاء', 'شارع القصر - سوق الأقمشة', 'الأستاذ عبده الشريف', 4.85, 42, 1);

-- 5. Suspended Account for Testing Login Denial (Serial: 2999)
INSERT INTO `users` (`id`, `username`, `full_name`, `phone_number`, `email`, `password_hash`, `role`, `status`, `created_at`) VALUES
(5, '2999', 'حساب عميلة موقوف للاختبار', '772999999', 'suspended@AROVA.com', '$2y$10$0qVV7nyDllRwOgdkugeKmOGQ9wybqYuTee7refh5nES5WdqYBt.Au', 'customer', 'suspended', NOW());

-- Update Sequence Counters to match seeded data:
UPDATE `user_sequences` SET `current_number` = 1002 WHERE `role_type` = 'admin_employee';
UPDATE `user_sequences` SET `current_number` = 3001 WHERE `role_type` = 'tailor';
UPDATE `user_sequences` SET `current_number` = 4001 WHERE `role_type` = 'fabric_shop';
UPDATE `user_sequences` SET `current_number` = 2000 WHERE `role_type` = 'customer';

