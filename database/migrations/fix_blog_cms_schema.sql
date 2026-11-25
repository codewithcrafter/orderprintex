-- =====================================================================
-- ORDERPRINTEX Blog CMS Database Schema Migration
-- Fixes:
-- 1. Blog creation error: Unknown column 'featured_image_alt' in 'blog_posts'
-- 2. Blog editing error: Table 'blog_post_faqs' doesn't exist
-- 3. Missing SEO and OpenGraph metadata columns in 'blog_posts'
--
-- Safe to execute more than once (Idempotent). Zero data loss.
-- Compatible with MySQL 5.7+, MySQL 8.0+, MariaDB 10.2+ (Hostinger / cPanel / phpMyAdmin)
-- =====================================================================

-- Step 1: Create blog_post_faqs table if it does not exist
CREATE TABLE IF NOT EXISTS `blog_post_faqs` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `post_id` INT(11) NOT NULL,
  `question` VARCHAR(500) NOT NULL,
  `answer` TEXT NOT NULL,
  `display_order` INT(11) DEFAULT 1,
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_post_id` (`post_id`),
  CONSTRAINT `fk_blog_faqs_post` FOREIGN KEY (`post_id`) REFERENCES `blog_posts` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Step 2: Safe Procedure to Add Missing Columns to blog_posts
DROP PROCEDURE IF EXISTS `AddBlogCmsColumnIfNotExists`;

DELIMITER $$
CREATE PROCEDURE `AddBlogCmsColumnIfNotExists`(
    IN in_table_name VARCHAR(64),
    IN in_column_name VARCHAR(64),
    IN in_column_definition VARCHAR(255)
)
BEGIN
    IF NOT EXISTS (
        SELECT 1 FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE()
          AND TABLE_NAME = in_table_name
          AND COLUMN_NAME = in_column_name
    ) THEN
        SET @sql = CONCAT('ALTER TABLE `', in_table_name, '` ADD COLUMN `', in_column_name, '` ', in_column_definition);
        PREPARE stmt FROM @sql;
        EXECUTE stmt;
        DEALLOCATE PREPARE stmt;
    END IF;
END $$
DELIMITER ;

-- Execute procedure for all Blog CMS columns
CALL AddBlogCmsColumnIfNotExists('blog_posts', 'featured_image_alt', 'VARCHAR(255) NULL AFTER `featured_image`');
CALL AddBlogCmsColumnIfNotExists('blog_posts', 'tags', 'VARCHAR(255) NULL AFTER `featured_image_alt`');
CALL AddBlogCmsColumnIfNotExists('blog_posts', 'published_at', 'DATETIME NULL AFTER `is_sample`');
CALL AddBlogCmsColumnIfNotExists('blog_posts', 'seo_keywords', 'VARCHAR(255) NULL AFTER `seo_description`');
CALL AddBlogCmsColumnIfNotExists('blog_posts', 'canonical_url', 'VARCHAR(500) NULL AFTER `seo_keywords`');
CALL AddBlogCmsColumnIfNotExists('blog_posts', 'og_title', 'VARCHAR(255) NULL AFTER `canonical_url`');
CALL AddBlogCmsColumnIfNotExists('blog_posts', 'og_description', 'TEXT NULL AFTER `og_title`');
CALL AddBlogCmsColumnIfNotExists('blog_posts', 'og_image', 'VARCHAR(255) NULL AFTER `og_description`');

-- Clean up temporary procedure
DROP PROCEDURE IF EXISTS `AddBlogCmsColumnIfNotExists`;

-- Step 3: Seed default FAQs if table is empty (INSERT IGNORE preserves any existing data)
INSERT IGNORE INTO `blog_post_faqs` (`id`, `post_id`, `question`, `answer`, `display_order`, `created_at`) VALUES
(1, 1, 'What is DTF printing and how does it work?', 'Direct-to-Film (DTF) printing prints full-color pigment ink onto a PET film, backed by hot-melt adhesive powder and heat-cured. It is then transferred to garments using a heat press.', 1, '2026-11-17 09:15:20'),
(2, 1, 'How durable are DTF transfers on fabrics?', 'OrderPrintex DTF transfers withstand 50+ commercial wash cycles without cracking, peeling, or fading when applied according to heat-press specifications.', 2, '2026-11-17 09:15:20'),
(3, 1, 'Can DTF transfers be applied to all fabric types?', 'Yes, DTF prints bond flawlessly to 100% cotton, polyester, poly-blends, nylon, canvas, denim, and fleece in both light and dark colors.', 3, '2026-11-17 09:15:20'),
(4, 2, 'What surfaces are compatible with UV DTF decals?', 'UV DTF decals adhere permanently to non-porous hard surfaces including glass, stainless steel, ceramic, acrylic, wood, leather, and rigid plastic without requiring heat.', 1, '2026-11-17 09:15:20'),
(5, 2, 'Are UV DTF decals waterproof and scratch resistant?', 'Yes, cured with dual LED-UV lamps and sealed with spot gloss varnish, UV DTF decals are 100% waterproof, dish-washable, and resistant to everyday abrasion.', 2, '2026-11-17 09:15:20'),
(6, 3, 'Which T-shirt printing technique is best for small bulk orders?', 'DTF printing is ideal for small to medium batch runs (1 to 500 pcs) because it eliminates setup screen charges and prints unlimited colors.', 1, '2026-11-17 09:15:20'),
(7, 3, 'What file resolution is needed for T-shirt printing?', 'We recommend 300 DPI vector PDF, AI, or transparent PNG files scaled to 100% of final print dimensions.', 2, '2026-11-17 09:15:20'),
(8, 4, 'When is screen printing cheaper than DTF?', 'Screen printing becomes more economical at very large volume runs (500+ identical garments) with 1 or 2 solid ink colors due to rapid per-impression printing speeds.', 1, '2026-11-17 09:15:20'),
(9, 4, 'Does DTF have a heavy rubbery hand feel?', 'No, modern calibrated DTF printing with ultra-fine TPU powder delivers a soft, breathable hand feel that flexes naturally with the fabric.', 2, '2026-11-17 09:15:20'),
(10, 5, 'How do corporate printed T-shirts improve brand visibility?', 'Branded T-shirts turn employees and event attendees into walking brand advocates, projecting cohesive professionalism and creating memorable brand recall.', 1, '2026-11-17 09:15:20'),
(11, 5, 'What turnaround time does OrderPrintex offer for bulk corporate T-shirts?', 'Standard turnaround for bulk corporate orders is 2 to 4 business days with PAN-India express courier dispatch from our New Delhi production facility.', 2, '2026-11-17 09:15:20');
