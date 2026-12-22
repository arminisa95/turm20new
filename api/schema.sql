-- Turm20 CMS Database Schema for World4You MySQL
-- Run this in phpMyAdmin or MySQL CLI to create tables

CREATE TABLE IF NOT EXISTS `termine` (
    `id` VARCHAR(50) PRIMARY KEY,
    `day_name` VARCHAR(20) NOT NULL,
    `date_str` VARCHAR(10) NOT NULL,
    `time_str` VARCHAR(20) DEFAULT '',
    `title` VARCHAR(255) NOT NULL,
    `ticket_url` VARCHAR(500) NOT NULL,
    `sold_out` TINYINT(1) DEFAULT 0,
    INDEX `date_str` (`date_str`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `programs` (
    `id` VARCHAR(50) PRIMARY KEY,
    `title` VARCHAR(255) NOT NULL,
    `subtitle` VARCHAR(255),
    `url` VARCHAR(255) NOT NULL,
    INDEX `title` (`title`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `videos` (
    `id` VARCHAR(50) PRIMARY KEY,
    `title` VARCHAR(255) NOT NULL,
    `subtitle` VARCHAR(255),
    `url` VARCHAR(500) NOT NULL,
    `is_hero` TINYINT(1) DEFAULT 0,
    `sort_order` INT DEFAULT 0,
    INDEX `is_hero` (`is_hero`),
    INDEX `sort_order` (`sort_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert default programs (optional - you can manage via admin panel)
INSERT IGNORE INTO `programs` (`id`, `title`, `subtitle`, `url`) VALUES
('hamlet-2027', 'Hamlet – Prinzessin von Dänemark', 'Frei nach W. Shakespeare · Bearbeitung: David Jentgens (2027)', 'hamlet.html');

-- Insert correct termine for Sommertheater 2027
INSERT IGNORE INTO `termine` (`id`, `day_name`, `date_str`, `time_str`, `title`, `ticket_url`, `sold_out`) VALUES
('h27-1',  'Samstag',    '10.07.', '19:30 Uhr', 'Hamlet – Prinzessin von Dänemark', 'https://kupfticket.com/events/hamlet-prinzessin-von-daenemark-c9bf8c69e2', 0),
('h27-2',  'Sonntag',    '11.07.', '19:30 Uhr', 'Hamlet – Prinzessin von Dänemark', 'https://kupfticket.com/events/hamlet-prinzessin-von-daenemark-fd68758619', 0),
('h27-3',  'Mittwoch',   '14.07.', '19:30 Uhr', 'Hamlet – Prinzessin von Dänemark', 'https://kupfticket.com/events/hamlet-prinzessin-von-daenemark-caf28d397e', 0),
('h27-4',  'Donnerstag', '15.07.', '19:30 Uhr', 'Hamlet – Prinzessin von Dänemark', 'https://kupfticket.com/events/hamlet-prinzessin-von-daenemark-6c9ef547eb', 0),
('h27-5',  'Freitag',    '16.07.', '19:30 Uhr', 'Hamlet – Prinzessin von Dänemark', 'https://kupfticket.com/events/hamlet-prinzessin-von-daenemark-92d9c3335f', 0),
('h27-6',  'Samstag',    '17.07.', '19:30 Uhr', 'Hamlet – Prinzessin von Dänemark', 'https://kupfticket.com/events/hamlet-prinzessin-von-daenemark-6a8b7a0be1', 0),
('h27-7',  'Sonntag',    '18.07.', '19:30 Uhr', 'Hamlet – Prinzessin von Dänemark', 'https://kupfticket.com/events/hamlet-prinzessin-von-daenemark-34d762748e', 0),
('h27-8',  'Mittwoch',   '21.07.', '19:30 Uhr', 'Hamlet – Prinzessin von Dänemark', 'https://kupfticket.com/events/hamlet-prinzessin-von-daenemark-8554e11272', 0),
('h27-9',  'Donnerstag', '22.07.', '19:30 Uhr', 'Hamlet – Prinzessin von Dänemark', 'https://kupfticket.com/events/hamlet-prinzessin-von-daenemark-7f58884c5e', 0),
('h27-10', 'Freitag',    '23.07.', '19:30 Uhr', 'Hamlet – Prinzessin von Dänemark', 'https://kupfticket.com/events/hamlet-prinzessin-von-daenemark-2652da699e', 0),
('h27-11', 'Samstag',    '24.07.', '19:30 Uhr', 'Hamlet – Prinzessin von Dänemark', 'https://kupfticket.com/events/hamlet-prinzessin-von-daenemark-27d677cd1a', 0);

-- Insert sample hero video (you can change this via admin panel)
-- Note: Replace 'videos/hero-video.mp4' with your actual video path after uploading
INSERT IGNORE INTO `videos` (`id`, `title`, `subtitle`, `url`, `is_hero`, `sort_order`) VALUES
('hero-1', 'Turm 20', 'Theater & Kulturverein · Linz', 'videos/hero-video.mp4', 1, 0);
