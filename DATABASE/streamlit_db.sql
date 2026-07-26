-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Jul 26, 2026 at 07:58 PM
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
-- Database: `streamlit_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `data_kesehatan_desa`
--

CREATE TABLE `data_kesehatan_desa` (
  `Desa` varchar(100) NOT NULL,
  `Total_Bayi_0_59_Bulan` int(11) NOT NULL,
  `Bayi_Gizi_Normal` int(11) NOT NULL,
  `Total_Ibu_Hamil` int(11) NOT NULL,
  `Ibu_Hamil_Kondisi_Normal` int(11) NOT NULL,
  `Bayi_Periksa_Kesehatan` int(11) NOT NULL,
  `Ibu_Periksa_Kehamilan_Nifas` int(11) NOT NULL,
  `Ketersediaan_Puskesmas_Tanpa_Rawat_Inap` enum('Ada','Tidak Ada') NOT NULL,
  `Ketersediaan_Puskesmas_Pembantu` enum('Ada','Tidak Ada') NOT NULL,
  `Ketersediaan_Rumah_Bersalin` enum('Ada','Tidak Ada') NOT NULL,
  `Jumlah_Posyandu` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `data_kesehatan_desa`
--

INSERT INTO `data_kesehatan_desa` (`Desa`, `Total_Bayi_0_59_Bulan`, `Bayi_Gizi_Normal`, `Total_Ibu_Hamil`, `Ibu_Hamil_Kondisi_Normal`, `Bayi_Periksa_Kesehatan`, `Ibu_Periksa_Kehamilan_Nifas`, `Ketersediaan_Puskesmas_Tanpa_Rawat_Inap`, `Ketersediaan_Puskesmas_Pembantu`, `Ketersediaan_Rumah_Bersalin`, `Jumlah_Posyandu`) VALUES
('SAMURANGAU', 4, 4, 10, 10, 4, 5, 'Ada', 'Ada', 'Ada', 1),
('BUSUI', 128, 114, 13, 10, 65, 10, 'Tidak Ada', 'Ada', 'Ada', 3),
('BATU KAJANG', 33, 33, 92, 88, 33, 66, 'Ada', 'Tidak Ada', 'Ada', 7),
('LEGAI', 6, 6, 5, 4, 5, 5, 'Ada', 'Ada', 'Ada', 2),
('SUNGAI TERIK', 204, 204, 47, 41, 204, 47, 'Tidak Ada', 'Ada', 'Ada', 2),
('KASUNGAI', 77, 72, 2, 2, 77, 2, 'Tidak Ada', 'Ada', 'Ada', 1),
('RANTAU BUTA', 0, 0, 0, 0, 0, 0, 'Tidak Ada', 'Ada', 'Tidak Ada', 1),
('RANTAU LAYUNG', 21, 21, 7, 0, 21, 7, 'Tidak Ada', 'Ada', 'Ada', 1),
('SONGKA', 8, 6, 1, 0, 8, 0, 'Ada', 'Ada', 'Ada', 2),
('KELADEN', 0, 0, 2, 2, 15, 0, 'Tidak Ada', 'Ada', 'Tidak Ada', 2),
('TANJUNG ARU', 26, 17, 38, 37, 1, 1, 'Ada', 'Ada', 'Tidak Ada', 4),
('LABUANGKALO', 59, 48, 4, 4, 59, 1, 'Tidak Ada', 'Ada', 'Ada', 1),
('LORI', 48, 7, 18, 14, 44, 14, 'Tidak Ada', 'Ada', 'Ada', 2),
('SELENGOT', 114, 91, 11, 10, 114, 11, 'Tidak Ada', 'Ada', 'Tidak Ada', 1),
('RANDOM', 0, 0, 8, 8, 0, 0, 'Tidak Ada', 'Ada', 'Tidak Ada', 1),
('SENIPAH', 0, 0, 2, 0, 0, 2, 'Ada', 'Ada', 'Ada', 1),
('LEMPESU', 55, 55, 11, 11, 0, 11, 'Tidak Ada', 'Ada', 'Tidak Ada', 1),
('BEKOSO', 63, 51, 40, 34, 63, 40, 'Ada', 'Ada', 'Ada', 3),
('DAMIT', 0, 0, 0, 0, 0, 0, 'Ada', 'Ada', 'Tidak Ada', 5),
('SUATANG', 21, 18, 13, 13, 21, 13, 'Ada', 'Ada', 'Ada', 4),
('SULILIRAN', 75, 58, 7, 7, 75, 3, 'Ada', 'Ada', 'Tidak Ada', 3),
('PASIR BELENGKONG', 17, 17, 21, 21, 17, 21, 'Ada', 'Ada', 'Ada', 3),
('SANGKURIMAN', 54, 54, 8, 8, 20, 8, 'Tidak Ada', 'Ada', 'Ada', 1),
('LABURAN', 0, 0, 0, 0, 0, 0, 'Tidak Ada', 'Ada', 'Ada', 1),
('SULILIRAN BARU', 21, 20, 14, 11, 21, 0, 'Ada', 'Tidak Ada', 'Ada', 8),
('KERESIK BURA', 10, 10, 21, 21, 0, 12, 'Ada', 'Ada', 'Ada', 6),
('LABURAN BARU', 13, 2, 0, 0, 13, 0, 'Ada', 'Ada', 'Ada', 4),
('SENIUNG JAYA', 4, 4, 14, 13, 4, 14, 'Ada', 'Ada', 'Ada', 2),
('SUNGE BATU', 15, 14, 4, 4, 15, 4, 'Tidak Ada', 'Ada', 'Tidak Ada', 1),
('OLONG PINANG', 30, 28, 20, 19, 30, 5, 'Ada', 'Ada', 'Ada', 2),
('SUATANG BARU', 41, 39, 7, 7, 41, 3, 'Tidak Ada', 'Ada', 'Ada', 1),
('JANJU', 24, 7, 27, 25, 21, 27, 'Tidak Ada', 'Ada', 'Ada', 5),
('TEPIAN BATANG', 0, 0, 24, 22, 0, 24, 'Tidak Ada', 'Ada', 'Tidak Ada', 7),
('TANAH PERIUK', 336, 336, 33, 28, 336, 33, 'Ada', 'Ada', 'Ada', 5),
('PEPARA', 50, 46, 12, 12, 50, 12, 'Tidak Ada', 'Ada', 'Ada', 3),
('SUNGAI TUAK', 190, 179, 24, 19, 190, 5, 'Tidak Ada', 'Ada', 'Tidak Ada', 2),
('SEMPULANG', 16, 0, 17, 17, 0, 17, 'Ada', 'Ada', 'Ada', 6),
('JONE', 104, 104, 14, 14, 104, 14, 'Tidak Ada', 'Ada', 'Tidak Ada', 7),
('RANTAU PANJANG', 4, 4, 0, 0, 4, 12, 'Ada', 'Ada', 'Ada', 6),
('MUARA PASIR', 194, 143, 24, 20, 194, 24, 'Ada', 'Tidak Ada', 'Ada', 4),
('PADANG PENGRAPAT', 51, 51, 34, 32, 48, 31, 'Ada', 'Tidak Ada', 'Ada', 8),
('PREPAT', 38, 36, 3, 3, 38, 3, 'Tidak Ada', 'Ada', 'Ada', 1),
('PULAU RANTAU', 38, 30, 3, 3, 31, 3, 'Tidak Ada', 'Ada', 'Tidak Ada', 4),
('SUNGAI LANGIR', 11, 11, 3, 1, 11, 3, 'Ada', 'Ada', 'Tidak Ada', 1),
('TAPIS', 0, 0, 0, 0, 0, 0, 'Tidak Ada', 'Ada', 'Ada', 5),
('SENAKEN', 46, 37, 38, 36, 46, 34, 'Tidak Ada', 'Ada', 'Tidak Ada', 8),
('LOLO', 100, 92, 15, 12, 100, 15, 'Tidak Ada', 'Ada', 'Ada', 3),
('SANDELEY', 10, 10, 6, 6, 10, 6, 'Tidak Ada', 'Ada', 'Ada', 4),
('HARAPAN BARU', 65, 37, 1, 1, 65, 1, 'Tidak Ada', 'Tidak Ada', 'Ada', 3),
('RANGAN', 23, 19, 9, 8, 23, 2, 'Tidak Ada', 'Ada', 'Tidak Ada', 4),
('MODANG', 63, 47, 15, 13, 63, 15, 'Tidak Ada', 'Ada', 'Tidak Ada', 2),
('PASIR MAYANG', 10, 3, 21, 19, 10, 21, 'Tidak Ada', 'Ada', 'Ada', 5),
('KERTA BUMI', 129, 104, 13, 12, 129, 13, 'Tidak Ada', 'Ada', 'Ada', 3),
('PONDONG BARU', 220, 220, 19, 16, 0, 2, 'Tidak Ada', 'Ada', 'Ada', 3),
('PADANG JAYA', 170, 133, 38, 38, 170, 35, 'Tidak Ada', 'Ada', 'Ada', 5),
('KENDAROM', 120, 88, 4, 3, 112, 4, 'Ada', 'Ada', 'Ada', 5),
('KLEMPANG SARI', 0, 0, 0, 0, 0, 0, 'Tidak Ada', 'Ada', 'Ada', 1),
('KELUANG PASER JAYA', 274, 264, 16, 16, 274, 16, 'Ada', 'Ada', 'Ada', 7),
('MUARA ADANG', 71, 12, 12, 2, 0, 12, 'Tidak Ada', 'Ada', 'Ada', 2),
('TELUK WARU', 87, 87, 9, 7, 52, 2, 'Tidak Ada', 'Ada', 'Ada', 2),
('TAJUR', 10, 10, 3, 3, 2, 0, 'Ada', 'Ada', 'Ada', 5),
('SEMUNTAI', 141, 141, 23, 23, 141, 7, 'Tidak Ada', 'Ada', 'Ada', 6),
('LOMBOK', 105, 104, 16, 15, 85, 8, 'Tidak Ada', 'Ada', 'Ada', 1),
('PAIT', 88, 88, 73, 73, 88, 73, 'Tidak Ada', 'Tidak Ada', 'Ada', 2),
('OLUNG', 37, 34, 17, 13, 37, 17, 'Tidak Ada', 'Ada', 'Ada', 2),
('KAYUNGO', 50, 45, 8, 8, 50, 8, 'Tidak Ada', 'Tidak Ada', 'Ada', 1),
('JEMPARING', 160, 160, 27, 26, 160, 16, 'Ada', 'Ada', 'Ada', 1),
('TIWEI', 21, 20, 9, 9, 14, 9, 'Tidak Ada', 'Ada', 'Ada', 2),
('BELIMBING', 10, 6, 9, 9, 10, 9, 'Tidak Ada', 'Ada', 'Ada', 2),
('LONG GELANG', 21, 21, 11, 11, 17, 11, 'Ada', 'Ada', 'Ada', 1),
('KRAYAN JAYA', 76, 76, 10, 9, 69, 10, 'Tidak Ada', 'Ada', 'Tidak Ada', 2),
('BUKIT SELOKA', 34, 34, 10, 10, 34, 0, 'Ada', 'Ada', 'Tidak Ada', 1),
('KRAYAN SENTOSA', 35, 35, 9, 9, 35, 9, 'Ada', 'Tidak Ada', 'Ada', 2),
('KRAYAN MAKMUR', 16, 16, 2, 1, 16, 2, 'Tidak Ada', 'Ada', 'Ada', 2),
('KAYUNGO SARI', 19, 19, 8, 6, 19, 8, 'Tidak Ada', 'Ada', 'Ada', 2),
('KRAYAN BAHAGIA', 63, 54, 25, 0, 46, 20, 'Tidak Ada', 'Ada', 'Ada', 3),
('SAWIT JAYA', 25, 25, 20, 4, 25, 20, 'Tidak Ada', 'Ada', 'Ada', 2),
('SEKUROU JAYA', 114, 59, 21, 20, 30, 0, 'Tidak Ada', 'Ada', 'Ada', 2),
('KERTA BHAKTI', 94, 83, 23, 20, 88, 23, 'Tidak Ada', 'Ada', 'Ada', 2),
('ADANG JAYA', 55, 55, 1, 0, 55, 1, 'Tidak Ada', 'Ada', 'Ada', 3),
('TAJER MULYA', 20, 11, 9, 9, 20, 9, 'Tidak Ada', 'Tidak Ada', 'Ada', 2),
('BREWE', 21, 18, 2, 2, 21, 2, 'Tidak Ada', 'Tidak Ada', 'Tidak Ada', 1),
('ATANG PAIT', 21, 21, 7, 7, 21, 6, 'Ada', 'Tidak Ada', 'Ada', 1),
('BATU BUTOK', 144, 137, 21, 9, 144, 21, 'Tidak Ada', 'Ada', 'Ada', 3),
('UKO', 23, 18, 7, 5, 23, 7, 'Tidak Ada', 'Ada', 'Ada', 2),
('MUARA LANGON', 42, 42, 4, 1, 0, 2, 'Tidak Ada', 'Tidak Ada', 'Tidak Ada', 4),
('BINANGON', 35, 35, 5, 5, 32, 5, 'Tidak Ada', 'Tidak Ada', 'Tidak Ada', 1),
('MUARA KUARO', 38, 36, 4, 3, 38, 4, 'Tidak Ada', 'Tidak Ada', 'Ada', 2),
('PRAYON', 17, 16, 2, 2, 17, 2, 'Tidak Ada', 'Ada', 'Ada', 1),
('LONG SAYO', 14, 14, 3, 3, 0, 0, 'Tidak Ada', 'Ada', 'Ada', 1),
('MUARA PAYANG', 21, 21, 1, 1, 21, 1, 'Tidak Ada', 'Ada', 'Ada', 1),
('LUSAN', 37, 35, 5, 5, 37, 5, 'Tidak Ada', 'Tidak Ada', 'Tidak Ada', 1),
('SWAN SLUTUNG', 0, 0, 0, 0, 0, 0, 'Tidak Ada', 'Tidak Ada', 'Ada', 1),
('SEKUAN MAKMUR', 30, 22, 5, 5, 30, 3, 'Tidak Ada', 'Tidak Ada', 'Ada', 3),
('SELERONG', 44, 36, 21, 19, 44, 21, 'Tidak Ada', 'Ada', 'Ada', 2),
('MUARA TELAKE', 187, 147, 20, 18, 183, 20, 'Tidak Ada', 'Ada', 'Tidak Ada', 4),
('SEBAKUNG', 41, 31, 14, 13, 38, 14, 'Ada', 'Ada', 'Ada', 4),
('BENTE/TUALAN', 16, 0, 8, 8, 16, 8, 'Tidak Ada', 'Ada', 'Tidak Ada', 4),
('MENDIK', 221, 199, 40, 37, 179, 40, 'Ada', 'Ada', 'Ada', 9),
('MUNGGU', 36, 26, 9, 9, 29, 3, 'Ada', 'Ada', 'Ada', 3),
('MUARA PIAS', 25, 25, 4, 4, 25, 4, 'Ada', 'Ada', 'Tidak Ada', 1),
('MUARA TOYU', 46, 46, 4, 3, 46, 4, 'Tidak Ada', 'Ada', 'Ada', 1),
('PERKUWIN', 18, 18, 3, 0, 12, 3, 'Ada', 'Ada', 'Ada', 1),
('PINANG JATUS', 34, 34, 4, 3, 34, 0, 'Tidak Ada', 'Tidak Ada', 'Ada', 1),
('MUARA LAMBAKAN', 27, 26, 4, 4, 26, 4, 'Tidak Ada', 'Tidak Ada', 'Ada', 1),
('KEPALA TELAKE', 11, 11, 5, 0, 11, 5, 'Tidak Ada', 'Tidak Ada', 'Ada', 1),
('MENDIK MAKMUR', 31, 28, 4, 4, 31, 4, 'Ada', 'Ada', 'Ada', 3),
('MENDIK KARYA', 73, 67, 7, 7, 73, 7, 'Tidak Ada', 'Ada', 'Ada', 1),
('MENDIK BHAKTI', 18, 18, 6, 6, 18, 6, 'Tidak Ada', 'Ada', 'Tidak Ada', 2),
('SEBAKUNG TAKA', 70, 66, 6, 6, 70, 6, 'Ada', 'Ada', 'Ada', 2),
('MARUAT', 73, 63, 7, 7, 53, 6, 'Tidak Ada', 'Tidak Ada', 'Tidak Ada', 2),
('SEBAKUNG MAKMUR', 16, 6, 2, 0, 16, 2, 'Tidak Ada', 'Ada', 'Tidak Ada', 1),
('PETIKU', 15, 15, 0, 0, 15, 0, 'Tidak Ada', 'Ada', 'Tidak Ada', 5),
('MUARA ADANG II', 3, 3, 0, 0, 3, 0, 'Tidak Ada', 'Ada', 'Tidak Ada', 1),
('MAKMUR JAYA', 71, 71, 13, 12, 0, 13, 'Tidak Ada', 'Tidak Ada', 'Tidak Ada', 5),
('GUNUNG PUTAR', 35, 35, 2, 0, 35, 0, 'Tidak Ada', 'Tidak Ada', 'Ada', 3),
('PUTANG', 22, 22, 9, 9, 22, 8, 'Tidak Ada', 'Tidak Ada', 'Tidak Ada', 2),
('KERANG', 91, 91, 24, 24, 91, 24, 'Ada', 'Tidak Ada', 'Ada', 2),
('LOMU', 54, 51, 2, 2, 54, 2, 'Tidak Ada', 'Ada', 'Ada', 1),
('SEGENDANG', 0, 0, 0, 0, 0, 0, 'Ada', 'Ada', 'Ada', 1),
('MENGKUDU', 112, 105, 23, 21, 112, 23, 'Ada', 'Ada', 'Ada', 2),
('RIWANG', 52, 52, 14, 14, 52, 14, 'Ada', 'Ada', 'Ada', 2),
('LANGGAI', 16, 9, 4, 4, 15, 4, 'Tidak Ada', 'Ada', 'Ada', 3),
('PETANGIS', 17, 17, 21, 2, 15, 0, 'Ada', 'Ada', 'Ada', 1),
('TEMPAKAN', 67, 57, 27, 26, 67, 27, 'Ada', 'Ada', 'Ada', 4),
('KERANG DAYO', 21, 14, 26, 26, 16, 0, 'Tidak Ada', 'Ada', 'Ada', 2),
('SAING PRUPUK', 68, 64, 2, 0, 26, 2, 'Tidak Ada', 'Ada', 'Ada', 2),
('BAI JAYA', 6, 5, 12, 9, 5, 0, 'Tidak Ada', 'Tidak Ada', 'Tidak Ada', 1),
('PENGGUREN JAYA', 60, 50, 4, 1, 60, 1, 'Ada', 'Ada', 'Ada', 1),
('TEBRU PASER DAMAI', 105, 105, 45, 45, 105, 36, 'Tidak Ada', 'Ada', 'Ada', 2),
('TANJUNG PINANG', 32, 21, 4, 4, 32, 1, 'Ada', 'Ada', 'Ada', 1),
('RANTAU ATAS', 56, 56, 4, 4, 27, 4, 'Tidak Ada', 'Ada', 'Tidak Ada', 2),
('LIBUR DINDING', 53, 52, 9, 0, 30, 3, 'Ada', 'Ada', 'Tidak Ada', 1),
('LUAN/DILIBINTI', 27, 26, 5, 5, 27, 5, 'Tidak Ada', 'Tidak Ada', 'Tidak Ada', 1),
('SUWETO', 21, 21, 9, 9, 0, 9, 'Ada', 'Ada', 'Ada', 1),
('MUSER', 0, 0, 0, 0, 0, 0, 'Tidak Ada', 'Tidak Ada', 'Tidak Ada', 1),
('BIU', 84, 0, 14, 14, 0, 14, 'Ada', 'Ada', 'Ada', 1),
('RANTAU BINTUNGAN', 12, 6, 3, 2, 12, 3, 'Tidak Ada', 'Tidak Ada', 'Tidak Ada', 1),
('MUARA ANDEH', 2, 2, 0, 0, 0, 0, 'Tidak Ada', 'Ada', 'Ada', 1);

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(50) DEFAULT NULL,
  `password` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `password`) VALUES
(1, 'admin', '12345'),
(2, 'Gairil Farhan', '050505');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
