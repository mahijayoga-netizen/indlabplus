/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `alat` (
  `id_alat` int(11) NOT NULL AUTO_INCREMENT,
  `stok_tersedia` int(11) NOT NULL DEFAULT 0,
  `kondisi` varchar(50) NOT NULL,
  `nama_alat` varchar(100) NOT NULL,
  `foto` varchar(255) DEFAULT NULL,
  `status_alat` varchar(30) NOT NULL,
  `jumlah_total` int(11) NOT NULL DEFAULT 0,
  `id_lab` int(11) NOT NULL,
  PRIMARY KEY (`id_alat`),
  KEY `id_lab` (`id_lab`),
  CONSTRAINT `alat_ibfk_1` FOREIGN KEY (`id_lab`) REFERENCES `laboratorium` (`id_lab`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `booking` (
  `id_booking` int(11) NOT NULL AUTO_INCREMENT,
  `tanggal_pengajuan` datetime NOT NULL,
  `tanggal_mulai` datetime NOT NULL,
  `tanggal_selesai` datetime NOT NULL,
  `status_booking` varchar(30) NOT NULL,
  `keperluan` text NOT NULL,
  `id_pengguna_pemohon` int(11) NOT NULL,
  `id_pengguna_penanggung_jawab` int(11) NOT NULL,
  `kontak_whatsapp` varchar(30) DEFAULT NULL,
  `konfirmasi_kontak` tinyint(1) NOT NULL DEFAULT 0,
  `catatan_aslab` text DEFAULT NULL,
  PRIMARY KEY (`id_booking`),
  KEY `id_pengguna_pemohon` (`id_pengguna_pemohon`),
  KEY `id_pengguna_penanggung_jawab` (`id_pengguna_penanggung_jawab`),
  CONSTRAINT `booking_ibfk_1` FOREIGN KEY (`id_pengguna_pemohon`) REFERENCES `pengguna` (`id_pengguna`),
  CONSTRAINT `booking_ibfk_2` FOREIGN KEY (`id_pengguna_penanggung_jawab`) REFERENCES `pengguna` (`id_pengguna`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `booking_jadwal` (
  `id_jadwal` int(11) NOT NULL AUTO_INCREMENT,
  `id_booking` int(11) NOT NULL,
  `tanggal_mulai` datetime NOT NULL,
  `tanggal_selesai` datetime NOT NULL,
  PRIMARY KEY (`id_jadwal`),
  KEY `idx_booking_jadwal_booking` (`id_booking`),
  KEY `idx_booking_jadwal_waktu` (`tanggal_mulai`,`tanggal_selesai`),
  CONSTRAINT `fk_booking_jadwal_booking` FOREIGN KEY (`id_booking`) REFERENCES `booking` (`id_booking`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `kerusakan_kehilangan` (
  `id_kasus` int(11) NOT NULL AUTO_INCREMENT,
  `jenis` varchar(50) NOT NULL,
  `tindak_lanjut` text DEFAULT NULL,
  `tanggal_catat` datetime NOT NULL,
  `deskripsi` text DEFAULT NULL,
  `status_penanganan` varchar(30) NOT NULL,
  `id_pengguna_pencatat` int(11) NOT NULL,
  `id_pengguna_pendamping` int(11) NOT NULL,
  `id_peminjaman` int(11) NOT NULL,
  `id_alat` int(11) NOT NULL,
  PRIMARY KEY (`id_kasus`),
  KEY `id_pengguna_pencatat` (`id_pengguna_pencatat`),
  KEY `id_pengguna_pendamping` (`id_pengguna_pendamping`),
  KEY `id_peminjaman` (`id_peminjaman`),
  KEY `id_alat` (`id_alat`),
  CONSTRAINT `kerusakan_kehilangan_ibfk_1` FOREIGN KEY (`id_pengguna_pencatat`) REFERENCES `pengguna` (`id_pengguna`),
  CONSTRAINT `kerusakan_kehilangan_ibfk_2` FOREIGN KEY (`id_pengguna_pendamping`) REFERENCES `pengguna` (`id_pengguna`),
  CONSTRAINT `kerusakan_kehilangan_ibfk_3` FOREIGN KEY (`id_peminjaman`) REFERENCES `peminjaman` (`id_peminjaman`),
  CONSTRAINT `kerusakan_kehilangan_ibfk_4` FOREIGN KEY (`id_alat`) REFERENCES `alat` (`id_alat`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `laboratorium` (
  `id_lab` int(11) NOT NULL AUTO_INCREMENT,
  `nama_lab` varchar(100) NOT NULL,
  `fungsi_lab` text DEFAULT NULL,
  PRIMARY KEY (`id_lab`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `pemesanan_alat` (
  `jumlah` int(11) NOT NULL,
  `id_booking` int(11) NOT NULL,
  `id_alat` int(11) NOT NULL,
  PRIMARY KEY (`id_booking`,`id_alat`),
  KEY `id_alat` (`id_alat`),
  CONSTRAINT `pemesanan_alat_ibfk_1` FOREIGN KEY (`id_booking`) REFERENCES `booking` (`id_booking`),
  CONSTRAINT `pemesanan_alat_ibfk_2` FOREIGN KEY (`id_alat`) REFERENCES `alat` (`id_alat`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `pemesanan_ruangan` (
  `id_booking` int(11) NOT NULL,
  `id_ruangan` int(11) NOT NULL,
  PRIMARY KEY (`id_booking`,`id_ruangan`),
  KEY `id_ruangan` (`id_ruangan`),
  CONSTRAINT `pemesanan_ruangan_ibfk_1` FOREIGN KEY (`id_booking`) REFERENCES `booking` (`id_booking`),
  CONSTRAINT `pemesanan_ruangan_ibfk_2` FOREIGN KEY (`id_ruangan`) REFERENCES `ruangan` (`id_ruangan`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `peminjaman` (
  `id_peminjaman` int(11) NOT NULL AUTO_INCREMENT,
  `kondisi_saat_kembali` text DEFAULT NULL,
  `waktu_ambil_aktual` datetime DEFAULT NULL,
  `waktu_kembali_aktual` datetime DEFAULT NULL,
  `status_peminjaman` varchar(30) NOT NULL,
  `keterangan_pengembalian` text DEFAULT NULL,
  `id_pengguna` int(11) NOT NULL,
  `id_booking` int(11) NOT NULL,
  PRIMARY KEY (`id_peminjaman`),
  KEY `id_pengguna` (`id_pengguna`),
  KEY `id_booking` (`id_booking`),
  CONSTRAINT `peminjaman_ibfk_1` FOREIGN KEY (`id_pengguna`) REFERENCES `pengguna` (`id_pengguna`),
  CONSTRAINT `peminjaman_ibfk_2` FOREIGN KEY (`id_booking`) REFERENCES `booking` (`id_booking`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `pengguna` (
  `id_pengguna` int(11) NOT NULL AUTO_INCREMENT,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) DEFAULT NULL,
  `role` varchar(20) NOT NULL,
  `id_lab` int(11) DEFAULT NULL,
  `nama` varchar(100) NOT NULL,
  `nim_pengguna` varchar(30) DEFAULT NULL,
  PRIMARY KEY (`id_pengguna`),
  UNIQUE KEY `email` (`email`),
  KEY `id_lab` (`id_lab`),
  CONSTRAINT `pengguna_ibfk_1` FOREIGN KEY (`id_lab`) REFERENCES `laboratorium` (`id_lab`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `persetujuan` (
  `id_persetujuan` int(11) NOT NULL AUTO_INCREMENT,
  `keputusan` varchar(30) NOT NULL,
  `alasan_penolakan` text DEFAULT NULL,
  `tanggal_keputusan` datetime NOT NULL,
  `id_pengguna` int(11) NOT NULL,
  `id_booking` int(11) NOT NULL,
  PRIMARY KEY (`id_persetujuan`),
  KEY `id_pengguna` (`id_pengguna`),
  KEY `id_booking` (`id_booking`),
  CONSTRAINT `persetujuan_ibfk_1` FOREIGN KEY (`id_pengguna`) REFERENCES `pengguna` (`id_pengguna`),
  CONSTRAINT `persetujuan_ibfk_2` FOREIGN KEY (`id_booking`) REFERENCES `booking` (`id_booking`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `ruangan` (
  `id_ruangan` int(11) NOT NULL AUTO_INCREMENT,
  `status_ruangan` varchar(30) NOT NULL,
  `kapasitas` int(11) NOT NULL,
  `nama_ruangan` varchar(100) NOT NULL,
  `foto` varchar(255) DEFAULT NULL,
  `id_lab` int(11) NOT NULL,
  PRIMARY KEY (`id_ruangan`),
  KEY `id_lab` (`id_lab`),
  CONSTRAINT `ruangan_ibfk_1` FOREIGN KEY (`id_lab`) REFERENCES `laboratorium` (`id_lab`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;
