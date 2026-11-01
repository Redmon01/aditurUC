-- Раздел секретаря: состав приказа и шаблон документа.
-- Выполнять после abiturient_db.sql (MariaDB 10.4+).

ALTER TABLE `orders`
  ADD COLUMN IF NOT EXISTS `template_id` int(10) UNSIGNED DEFAULT NULL AFTER `file_path`;

CREATE TABLE IF NOT EXISTS `order_items` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `order_id` int(10) UNSIGNED NOT NULL,
  `application_id` int(10) UNSIGNED NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_order_app` (`order_id`,`application_id`),
  KEY `application_id` (`application_id`),
  CONSTRAINT `order_items_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  CONSTRAINT `order_items_ibfk_2` FOREIGN KEY (`application_id`) REFERENCES `applications` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
