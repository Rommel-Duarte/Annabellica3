-- Estructura de la base de datos de Annabellica (sin datos).
-- Exportada de phpMyAdmin (MariaDB 10.4, XAMPP).
-- Uso: en phpMyAdmin, pestaña "Importar", o bien: mysql -u root < schema.sql

CREATE DATABASE IF NOT EXISTS `annabellica` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE `annabellica`;

-- Boletos: cada fila es un boleto. `id` es el número impreso y
-- `codigo_qr` el código único que va dentro del QR.
CREATE TABLE IF NOT EXISTS `boletos` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `codigo_qr` varchar(255) NOT NULL,
  `escaneado` tinyint(1) NOT NULL DEFAULT 0,
  `fecha_escaneo` datetime DEFAULT NULL,
  `vendedor_id` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `codigo_qr` (`codigo_qr`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Vendedores: personas que vendieron boletos (para las estadísticas).
CREATE TABLE IF NOT EXISTS `vendedores` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nombre` varchar(100) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
