-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Aug 13, 2025 at 09:06 PM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `watchlist_db`
--

DELIMITER $$
--
-- Procedures
--
CREATE DEFINER=`root`@`localhost` PROCEDURE `GetRecommendations` (IN `user_genre` VARCHAR(100))   BEGIN
    SELECT title, type, year, rating, notes
    FROM watchlist_items
    WHERE genre = user_genre 
    AND status = 'Completed' 
    AND rating >= 4
    ORDER BY rating DESC, year DESC
    LIMIT 5;
END$$

--
-- Functions
--
CREATE DEFINER=`root`@`localhost` FUNCTION `GetCompletionPercentage` () RETURNS DECIMAL(5,2) DETERMINISTIC READS SQL DATA BEGIN
    DECLARE total_count INT;
    DECLARE completed_count INT;
    DECLARE percentage DECIMAL(5,2);
    
    SELECT COUNT(*) INTO total_count FROM watchlist_items;
    SELECT COUNT(*) INTO completed_count FROM watchlist_items WHERE status = 'Completed';
    
    IF total_count = 0 THEN
        SET percentage = 0.00;
    ELSE
        SET percentage = (completed_count * 100.0) / total_count;
    END IF;
    
    RETURN percentage;
END$$

DELIMITER ;

-- --------------------------------------------------------

--
-- Stand-in structure for view `genre_stats`
-- (See below for the actual view)
--
CREATE TABLE `genre_stats` (
`genre` varchar(100)
,`item_count` bigint(21)
,`avg_rating` decimal(14,4)
,`completed_count` bigint(21)
);

-- --------------------------------------------------------

--
-- Table structure for table `watchlist_items`
--

CREATE TABLE `watchlist_items` (
  `id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `type` enum('Movie','TV Show') NOT NULL,
  `genre` varchar(100) NOT NULL,
  `year` int(11) DEFAULT NULL,
  `status` enum('Want to Watch','Watching','Completed') NOT NULL DEFAULT 'Want to Watch',
  `rating` int(11) DEFAULT NULL CHECK (`rating` >= 1 and `rating` <= 5),
  `notes` text DEFAULT NULL,
  `date_added` timestamp NOT NULL DEFAULT current_timestamp(),
  `date_updated` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `watchlist_items`
--

INSERT INTO `watchlist_items` (`id`, `title`, `type`, `genre`, `year`, `status`, `rating`, `notes`, `date_added`, `date_updated`) VALUES
(1, 'The Matrix', 'Movie', 'Sci-Fi', 1999, 'Completed', 5, 'Mind-blowing movie that changed everything!', '2025-08-13 19:06:03', '2025-08-13 19:06:03'),
(2, 'Stranger Things', 'TV Show', 'Sci-Fi', 2016, 'Watching', NULL, 'Currently on Season 3, loving the 80s vibes', '2025-08-13 19:06:03', '2025-08-13 19:06:03'),
(3, 'Dune', 'Movie', 'Sci-Fi', 2021, 'Want to Watch', NULL, 'Heard great things about this adaptation', '2025-08-13 19:06:03', '2025-08-13 19:06:03'),
(4, 'Breaking Bad', 'TV Show', 'Drama', 2008, 'Completed', 5, 'One of the best TV series ever made', '2025-08-13 19:06:03', '2025-08-13 19:06:03'),
(5, 'Inception', 'Movie', 'Sci-Fi', 2010, 'Completed', 4, 'Complex but brilliant storyline', '2025-08-13 19:06:03', '2025-08-13 19:06:03'),
(6, 'The Office', 'TV Show', 'Comedy', 2005, 'Completed', 4, 'Great comedy series, very rewatchable', '2025-08-13 19:06:03', '2025-08-13 19:06:03'),
(7, 'Interstellar', 'Movie', 'Sci-Fi', 2014, 'Want to Watch', NULL, 'Christopher Nolan movie about space', '2025-08-13 19:06:03', '2025-08-13 19:06:03'),
(8, 'Game of Thrones', 'TV Show', 'Fantasy', 2011, 'Completed', 3, 'Great until the final seasons', '2025-08-13 19:06:03', '2025-08-13 19:06:03'),
(9, 'Parasite', 'Movie', 'Thriller', 2019, 'Want to Watch', NULL, 'Oscar winner, heard great things', '2025-08-13 19:06:03', '2025-08-13 19:06:03'),
(10, 'The Mandalorian', 'TV Show', 'Sci-Fi', 2019, 'Watching', 4, 'Great Star Wars content', '2025-08-13 19:06:03', '2025-08-13 19:06:03');

--
-- Triggers `watchlist_items`
--
DELIMITER $$
CREATE TRIGGER `update_timestamp` BEFORE UPDATE ON `watchlist_items` FOR EACH ROW BEGIN
    SET NEW.date_updated = CURRENT_TIMESTAMP;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Stand-in structure for view `watchlist_stats`
-- (See below for the actual view)
--
CREATE TABLE `watchlist_stats` (
`total_items` bigint(21)
,`completed_count` bigint(21)
,`watching_count` bigint(21)
,`want_to_watch_count` bigint(21)
,`average_rating` decimal(14,4)
,`movies_count` bigint(21)
,`tv_shows_count` bigint(21)
);

-- --------------------------------------------------------

--
-- Structure for view `genre_stats`
--
DROP TABLE IF EXISTS `genre_stats`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `genre_stats`  AS SELECT `watchlist_items`.`genre` AS `genre`, count(0) AS `item_count`, avg(case when `watchlist_items`.`rating` is not null then `watchlist_items`.`rating` end) AS `avg_rating`, count(case when `watchlist_items`.`status` = 'Completed' then 1 end) AS `completed_count` FROM `watchlist_items` GROUP BY `watchlist_items`.`genre` ORDER BY count(0) DESC ;

-- --------------------------------------------------------

--
-- Structure for view `watchlist_stats`
--
DROP TABLE IF EXISTS `watchlist_stats`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `watchlist_stats`  AS SELECT count(0) AS `total_items`, count(case when `watchlist_items`.`status` = 'Completed' then 1 end) AS `completed_count`, count(case when `watchlist_items`.`status` = 'Watching' then 1 end) AS `watching_count`, count(case when `watchlist_items`.`status` = 'Want to Watch' then 1 end) AS `want_to_watch_count`, avg(case when `watchlist_items`.`rating` is not null then `watchlist_items`.`rating` end) AS `average_rating`, count(case when `watchlist_items`.`type` = 'Movie' then 1 end) AS `movies_count`, count(case when `watchlist_items`.`type` = 'TV Show' then 1 end) AS `tv_shows_count` FROM `watchlist_items` ;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `watchlist_items`
--
ALTER TABLE `watchlist_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_status` (`status`),
  ADD KEY `idx_genre` (`genre`),
  ADD KEY `idx_type` (`type`),
  ADD KEY `idx_year` (`year`),
  ADD KEY `idx_date_added` (`date_added`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `watchlist_items`
--
ALTER TABLE `watchlist_items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
