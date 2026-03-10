-- ============================================================
-- Migration: Create instructor_profile table
-- Run this in phpMyAdmin or MySQL CLI for sweet_sensation_lms
-- ============================================================

CREATE TABLE IF NOT EXISTS `instructor_profile` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(150) NOT NULL DEFAULT 'Priya Sharma',
  `title` varchar(150) NOT NULL DEFAULT 'Master Baker & Founder',
  `bio` text DEFAULT NULL,
  `tagline` varchar(255) NOT NULL DEFAULT 'I can''t wait to see what you create. Happy baking!',
  `photo` varchar(255) DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Insert default instructor data (safe if table already has a row)
INSERT INTO `instructor_profile` (`name`, `title`, `bio`, `tagline`, `photo`)
SELECT 'Priya Sharma', 'Master Baker & Founder',
       'Growing up in a vegetarian household, finding high-quality eggless cakes was always a struggle. In 2018, I decided to take matters into my own hands. Sweet Sensation was born out of a desire to share these secrets. Today, we are a community of over 5,000 students, proving that you don\'t need eggs to bake world-class desserts.',
       'I can\'t wait to see what you create. Happy baking!',
       NULL
WHERE NOT EXISTS (SELECT 1 FROM `instructor_profile`);
