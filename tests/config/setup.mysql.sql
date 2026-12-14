SET NAMES utf8mb4;
SET time_zone = '+00:00';

DROP TABLE IF EXISTS `users`;
DROP TABLE IF EXISTS `tags`;

CREATE TABLE `tags` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(60) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_czech_ci;

CREATE TABLE `users` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `username` varchar(60) NOT NULL,
  `password` varchar(60) NOT NULL,
  `type` varchar(20) NOT NULL,
  `level` varchar(10) NULL,
  `profile` text NOT NULL,
  `metadata` text NOT NULL,
  `created_at` datetime NOT NULL,
  `updated_at` datetime NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_czech_ci;

INSERT INTO `users` (`username`, `password`, `type`, `profile`, `metadata`, `created_at`) VALUES
('john.doe', 'a94a8fe5ccb19ba61c4c0873d391e987982fbbd3', 'manager', '{"array": [1, 2, 3], "boolean": true, "color": "gold", "null": null, "number": 123, "object": {"a": "b", "c": "d"}, "string": "Hello World"}', 'a:3:{s:7:"created";s:16:"2020-10-28 12:04";s:7:"updated";s:16:"2020-11-01 11:21";s:5:"photo";N;}', '2020-10-28 12:04:00');
