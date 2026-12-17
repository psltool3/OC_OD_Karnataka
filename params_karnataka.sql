-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 12, 2026 at 07:56 AM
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
-- Database: `karnataka`
--

-- --------------------------------------------------------

--
-- Table structure for table `params`
--

CREATE TABLE `params` (
  `name` varchar(100) NOT NULL,
  `value` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `params`
--

INSERT INTO `params` (`name`, `value`) VALUES
('From', 'Depot'),
('GS_AUTH_URL', 'https://kerala.pmgatishakti.gov.in/PMGatishaktiApiService/authenticate'),
('GS_DISTANCE_URL', 'https://kerala.pmgatishakti.gov.in/PMGatishaktiApiService/dfpdapi/roaddistance'),
('GS_PASSWORD', 'W9Vtb8WKkt3'),
('GS_USERNAME', 'DFPD_C'),
('Quantity_Warehouse', '100'),
('To', 'FPS'),
('UNREACHABLE_KM', '50000'),
('GS_TIMEOUT', '240'),
('GS_BATCH_SIZE', '1000'),
('MAX_DIST_KM', '2000'),
('COMMODITY_WHEAT', 'Atta'),
('COMMODITY_RICE', 'Rice'),
('COMMODITY_FRICE', 'FRice'),
('From1', 'FCI'),
('To1', 'Depot'),
('GS_TOKEN_VALIDITY', '600'),
('GS_WORKERS', '8'),
('COORD_DECIMALS', '4'),
('DB_LOOKUP_CHUNK', '500'),
('DB_SAVE_CHUNK', '5000'),
('WH_Used_Baseline1', '36'),
('FPS_Used_Baseline1', '242'),
('Demand_Baseline1', '3812898'),
('Total_QKM_Baseline1', '187065645'),
('Average_Distance_Baseline1', '49.06'),
('FLASK_PORT', '6012'),
('DB_TABLE', 'distance_cache_karnataka'),
('WH_Used_Baseline', '245'),
('FPS_Used_Baseline', '34691'),
('Demand_Baseline', '3812898'),
('Total_QKM_Baseline', '55921603'),
('Average_Distance_Baseline', '14.47'),
('state_name', 'Karnataka'),
('SCENARIO_NAME', 'District_Restriction'),
('BASELINE_WH_USED', '245'),
('BASELINE_FPS_USED', '34691'),
('BASELINE_DEMAND', '3812898'),
('BASELINE_TOTAL_QKM', '55921603'),
('BASELINE_AVG_DISTANCE', '14.47'),
('LEG1_SCENARIO_NAME', ''),
('LEG1_BASELINE_WH_USED', '0'),
('LEG1_BASELINE_FPS_USED', '0'),
('LEG1_BASELINE_DEMAND', '0'),
('LEG1_BASELINE_TOTAL_QKM', '0'),
('LEG1_BASELINE_AVG_DISTANCE', '0'),
('DB_TABLE1', 'distance_cache_karnataka_leg1'),
('LEG1_SCENARIO_NAME', 'optimize'),
('BASELINE_MILL_WH_USED', '2'),
('BASELINE_MILL_FPS_USED', '384'),
('BASELINE_MILL_DEMAND', '6,628'),
('BASELINE_MILL_TOTAL_QKM', '5,75,860'),
('BASELINE_MILL_AVG_DISTANCE', '86.88'),
('BASELINE_DEPOT_WH_USED', '2'),
('BASELINE_DEPOT_FPS_USED', '384'),
('BASELINE_DEPOT_DEMAND', '9,346'),
('BASELINE_DEPOT_TOTAL_QKM', '7,05,086'),
('BASELINE_DEPOT_AVG_DISTANCE', '75.44'),
('COMMODITY_ATTA', 'Atta'),
('WHEAT_FACTOR', '1.495'),
('DB_TABLE1', 'distance_cache_karnataka_leg1'),
('BASELINE_LEG1_WH_USED', '5'),
('BASELINE_LEG1_FPS_USED', '4'),
('BASELINE_LEG1_DEMAND', '15,974.41'),
('BASELINE_LEG1_TOTAL_QKM', '1,79,145.63'),
('BASELINE_LEG1_AVG_DISTANCE', '11.21'),
('COMMODITY_WHEAT1', 'Wheat'),
('COMMODITY_MILLETS', 'Ragi'),
('COMMODITY_JOWAR', 'Jowar'),
('SCENARIO_NAME', 'Intra'),
('BASELINE_WH_USED', '315'),
('BASELINE_FPS_USED', '20,214'),
('BASELINE_DEMAND', '25,45,157'),
('BASELINE_TOTAL_QKM', '6,73,00,04'),
('BASELINE_AVG_DISTANCE', '26.44'),
('TO_DEPOT', 'Depot'),
('LEG1_BASELINE_QKM', '12,03,59,384'),
('SOLVER_GAP', '0.01'),
('SOLVER_TIME_LIMIT', '600'),
('SCENARIO', 'Optimized'),
('SCENARIO_INTER', 'Inter'),
('SCENARIO_BASELINE', 'Baseline'),
('FROM_FCI', 'FCI');
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
