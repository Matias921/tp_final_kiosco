-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Servidor: localhost:3306
-- Tiempo de generación: 07-12-2026 a las 22:08:33
-- Versión del servidor: 10.4.32-MariaDB
-- Versión de PHP: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de datos: `db_tp_final_kiosco`
--

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `categoria`
--

CREATE TABLE `categoria` (
  `id_categoria` int(11) NOT NULL,
  `nombre` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_spanish2_ci;

--
-- Volcado de datos para la tabla `categoria`
--

INSERT INTO `categoria` (`id_categoria`, `nombre`) VALUES
(2, 'Bebidas'),
(15, 'Cafetería e Infusiones'),
(4, 'Cigarrillos'),
(21, 'Condimentos y Aderezos'),
(14, 'Congelados'),
(16, 'Cuidado Personal'),
(11, 'Chocolates'),
(13, 'Fiambres y Quesos'),
(9, 'Galletitas'),
(1, 'Golosinas'),
(10, 'Helados'),
(8, 'Lácteos'),
(12, 'Librería y Varios'),
(17, 'Limpieza'),
(19, 'Mascotas'),
(7, 'Panadería'),
(22, 'Pastas y Almacén Seco'),
(18, 'Pilas y Electrónica'),
(20, 'Regalería y Juguetería'),
(3, 'Snacks');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `detalle_venta`
--

CREATE TABLE `detalle_venta` (
  `id_detalle` int(11) NOT NULL,
  `id_venta` int(11) NOT NULL,
  `id_producto` int(11) NOT NULL,
  `cantidad` int(11) NOT NULL,
  `subtotal` decimal(10,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_spanish2_ci;

--
-- Volcado de datos para la tabla `detalle_venta`
--

INSERT INTO `detalle_venta` (`id_detalle`, `id_venta`, `id_producto`, `cantidad`, `subtotal`) VALUES
(1, 1, 1, 2, 1600.00),
(2, 2, 1, 1, 850.00),
(3, 3, 1, 3, 2550.00),
(4, 4, 1, 1, 850.00),
(5, 5, 1, 1, 850.00),
(6, 6, 1, 1, 850.00),
(7, 7, 1, 1, 850.00),
(8, 8, 1, 1, 850.00),
(9, 9, 1, 1, 850.00),
(10, 9, 12, 1, 1200.00),
(11, 9, 4, 2, 108.00),
(12, 9, 15, 4, 480.00),
(13, 9, 6, 4, 120.00),
(14, 10, 1, 1, 850.00),
(15, 11, 6, 1, 30.00),
(16, 12, 4, 1, 54.00),
(17, 13, 6, 1, 30.00),
(18, 14, 6, 8, 240.00),
(19, 14, 4, 3, 162.00),
(20, 15, 6, 2, 60.00),
(21, 15, 7, 3, 6000.00),
(22, 15, 4, 2, 108.00),
(23, 16, 1, 1, 850.00),
(24, 17, 1, 1, 850.00),
(25, 17, 6, 1, 30.00),
(26, 17, 14, 1, 20.00);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `producto`
--

CREATE TABLE `producto` (
  `id_producto` int(11) NOT NULL,
  `codigo_barra` varchar(50) NOT NULL,
  `nombre` varchar(150) NOT NULL,
  `precio` decimal(10,2) NOT NULL,
  `stock` int(11) NOT NULL DEFAULT 0,
  `stock_minimo` int(11) NOT NULL DEFAULT 5,
  `id_categoria` int(11) NOT NULL,
  `id_proveedor` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_spanish2_ci;

--
-- Volcado de datos para la tabla `producto`
--

INSERT INTO `producto` (`id_producto`, `codigo_barra`, `nombre`, `precio`, `stock`, `stock_minimo`, `id_categoria`, `id_proveedor`) VALUES
(1, '123345553', 'Alfajor Fantoche Triple', 850.00, 3, 5, 1, 1),
(4, '77900004', 'Barrita Cereal Mix', 54.00, 12, 5, 3, 1),
(6, '77900006', 'Anillos de Caramelo', 30.00, 13, 5, 1, 3),
(7, '1234', 'Alfajor Guaymallén', 2000.00, 22, 5, 1, 1),
(12, '47389', 'Coca Cola 1.5L', 1200.00, 10, 5, 2, 2),
(13, '34588', 'Chupa Chups', 440.00, 9, 5, 1, 1),
(14, '2341', 'Chupetín Bing Bong', 200.00, 3, 5, 1, 1),
(15, '1231231', 'Marlboro Box', 1200.00, 15, 5, 4, 7),
(16, '77900012', 'Galletitas Oreo 118g', 1500.00, 9, 5, 2, 3),
(17, '77910001', 'Alfajor Jorgito Chocolate', 950.00, 28, 5, 1, 3),
(18, '77910002', 'Alfajor Jorgito Blanco', 950.00, 22, 5, 1, 3),
(19, '77910003', 'Alfajor Capitan del Espacio', 1100.00, 18, 5, 1, 3),
(20, '77910004', 'Alfajor Aguila Mini Torta', 1500.00, 15, 5, 1, 1),
(21, '77910005', 'Alfajor Terrabusi Triple', 1300.00, 20, 5, 1, 8),
(22, '77910006', 'Alfajor Milka Mousse', 1400.00, 16, 5, 1, 8),
(23, '77910007', 'Alfajor Bon o Bon Triple', 1350.00, 24, 5, 1, 1),
(24, '77910008', 'Gomitas Mogul Ositos 50g', 700.00, 35, 5, 1, 1),
(25, '77910009', 'Gomitas Mogul Dientes 50g', 700.00, 30, 5, 1, 1),
(26, '77910010', 'Caramelos Sugus Confitados', 650.00, 40, 5, 1, 1),
(27, '77910011', 'Caramelos Butter Toffees x10', 800.00, 25, 5, 1, 1),
(28, '77910012', 'Chicles Beldent Menta', 600.00, 45, 5, 1, 8),
(29, '77910013', 'Chicles Beldent Infinit', 850.00, 32, 5, 1, 8),
(30, '77910014', 'Pastillas Halls Mentol', 750.00, 38, 5, 1, 8),
(31, '77910015', 'Pastillas Menthoplus Menta', 650.00, 42, 5, 1, 1),
(32, '77920001', 'Chocolate Cofler Block 38g', 1250.00, 25, 5, 11, 1),
(33, '77920002', 'Chocolate Cofler Block 170g', 4200.00, 8, 5, 11, 1),
(34, '77920003', 'Chocolate Milka Leger 45g', 1600.00, 18, 5, 11, 8),
(35, '77920004', 'Chocolate Milka Oreo 55g', 1850.00, 14, 5, 11, 8),
(36, '77920005', 'Chocolate Shot Mani 35g', 1300.00, 22, 5, 11, 8),
(37, '77920006', 'Chocolate Aguila Taza 100g', 2400.00, 10, 5, 11, 1),
(38, '77920007', 'Bon o Bon Clasico Unidad', 450.00, 60, 5, 11, 1),
(39, '77920008', 'Bon o Bon Blanco Unidad', 450.00, 48, 5, 11, 1),
(40, '77920009', 'Oblea KitKat 41.5g', 1700.00, 19, 5, 11, 12),
(41, '77920010', 'Tita Terrabusi Unidad', 650.00, 36, 5, 11, 8),
(42, '77930001', 'Coca Cola 500ml', 1300.00, 36, 5, 2, 2),
(43, '77930002', 'Coca Cola Sin Azucar 500ml', 1300.00, 28, 5, 2, 2),
(44, '77930003', 'Coca Cola 2.25L', 3200.00, 14, 5, 2, 2),
(45, '77930004', 'Sprite 500ml', 1300.00, 24, 5, 2, 2),
(46, '77930005', 'Sprite 1.5L', 2400.00, 12, 5, 2, 2),
(47, '77930006', 'Fanta Naranja 500ml', 1300.00, 20, 5, 2, 2),
(48, '77930007', 'Pepsi 500ml', 1200.00, 24, 5, 2, 9),
(49, '77930008', 'Pepsi 1.5L', 2200.00, 15, 5, 2, 9),
(50, '77930009', '7Up 500ml', 1200.00, 18, 5, 2, 9),
(51, '77930010', 'Agua Villavicencio 500ml', 900.00, 40, 5, 2, 12),
(52, '77930011', 'Agua Villavicencio 1.5L', 1500.00, 20, 5, 2, 12),
(53, '77930012', 'Aquarius Pomelo 500ml', 1250.00, 22, 5, 2, 2),
(54, '77930013', 'Aquarius Manzana 500ml', 1250.00, 22, 5, 2, 2),
(55, '77930014', 'Powerade Mountain Blast 500ml', 1600.00, 16, 5, 2, 2),
(56, '77930015', 'Speed Unlimited 250ml', 1700.00, 30, 5, 2, 12),
(57, '77930016', 'Monster Energy 473ml', 2600.00, 18, 5, 2, 2),
(58, '77930017', 'Cerveza Quilmes Lata 473ml', 1900.00, 24, 5, 2, 9),
(59, '77930018', 'Cerveza Brahma Lata 473ml', 1800.00, 24, 5, 2, 9),
(60, '77940001', 'Papas Lays Clasicas 45g', 1400.00, 22, 5, 3, 9),
(61, '77940002', 'Papas Lays Clasicas 134g', 3100.00, 10, 5, 3, 9),
(62, '77940003', 'Doritos Queso 45g', 1450.00, 20, 5, 3, 9),
(63, '77940004', 'Doritos Queso 128g', 3200.00, 9, 5, 3, 9),
(64, '77940005', 'Cheetos Queso 45g', 1400.00, 18, 5, 3, 9),
(65, '77940006', 'Palitos Salados Pehuamar 65g', 1100.00, 24, 5, 3, 9),
(66, '77940007', 'Mani Salado Pehuamar 75g', 1200.00, 20, 5, 3, 9),
(67, '77940008', 'Papas Pringles Original 104g', 4500.00, 4, 5, 3, 12),
(68, '77940009', 'Chizitos Krachitos 65g', 950.00, 25, 5, 3, 3),
(69, '77940010', 'Tutucas Dulces 80g', 800.00, 30, 5, 3, 3),
(70, '77940011', 'Nachos Tostitos 100g', 2600.00, 12, 5, 3, 9),
(71, '77940012', 'Papas Lays Asado 45g', 1400.00, 16, 5, 3, 9),
(72, '77950001', 'Galletitas Pepitos 119g', 1550.00, 20, 5, 9, 8),
(73, '77950002', 'Galletitas Chocolinas 170g', 1800.00, 18, 5, 9, 1),
(74, '77950003', 'Galletitas Sonrisas 118g', 1300.00, 22, 5, 9, 1),
(75, '77950004', 'Galletitas Rumba 112g', 1300.00, 20, 5, 9, 1),
(76, '77950005', 'Galletitas Mellizas 112g', 1300.00, 19, 5, 9, 1),
(77, '77950006', 'Galletitas Melba 120g', 1450.00, 15, 5, 9, 8),
(78, '77950007', 'Galletitas Toddy Chispas 120g', 1600.00, 14, 5, 9, 9),
(79, '77950008', 'Galletitas Criollitas 100g', 950.00, 26, 5, 9, 1),
(80, '77950009', 'Galletitas Rex Saladas 125g', 1200.00, 18, 5, 9, 1),
(81, '77950010', 'Galletitas Don Satur Dulces', 1150.00, 25, 5, 9, 3),
(82, '77950011', 'Galletitas Don Satur Saladas', 1150.00, 24, 5, 9, 3),
(83, '77950012', 'Galletitas 9 de Oro Agridulce', 1100.00, 22, 5, 9, 12),
(84, '77960001', 'Marlboro Red Box 20', 3900.00, 25, 5, 4, 7),
(85, '77960002', 'Marlboro Gold Box 20', 3900.00, 18, 5, 4, 7),
(86, '77960003', 'Marlboro Ice Blast 20', 4100.00, 15, 5, 4, 7),
(87, '77960004', 'Philip Morris Box 20', 3500.00, 22, 5, 4, 7),
(88, '77960005', 'Philip Morris Caps 20', 3600.00, 16, 5, 4, 7),
(89, '77960006', 'Lucky Strike Red Box 20', 3500.00, 20, 5, 4, 12),
(90, '77960007', 'Lucky Strike Convertible 20', 3650.00, 14, 5, 4, 12),
(91, '77960008', 'Camel Box 20', 3800.00, 3, 5, 4, 12),
(92, '77970001', 'Pan Lactal Bimbo Chico', 2500.00, 10, 5, 7, 11),
(93, '77970002', 'Pan de Hamburguesa Bimbo x4', 2100.00, 12, 5, 7, 11),
(94, '77970003', 'Pan de Pancho Bimbo x6', 2000.00, 14, 5, 7, 11),
(95, '77970004', 'Medialunas de Manteca x6', 2800.00, 6, 5, 7, 3),
(96, '77970005', 'Facturas Surtidas x6', 2900.00, 5, 5, 7, 3),
(97, '77970006', 'Budin Bimbo Marmolado 210g', 2700.00, 8, 5, 7, 11),
(98, '77970007', 'Magdalenas Vainilla x6', 2300.00, 11, 5, 7, 11),
(99, '77980001', 'Leche La Serenisima Entera 1L', 1650.00, 18, 5, 8, 10),
(100, '77980002', 'Leche La Serenisima Desc 1L', 1650.00, 14, 5, 8, 10),
(101, '77980003', 'Leche Chocolatada Cindor 200ml', 1200.00, 24, 5, 8, 10),
(102, '77980004', 'Yogur Bebible Frutilla 190g', 1100.00, 16, 5, 8, 10),
(103, '77980005', 'Yogur Bebible Vainilla 190g', 1100.00, 16, 5, 8, 10),
(104, '77980006', 'Postre Serenito Chocolate', 1350.00, 12, 5, 8, 10),
(105, '77980007', 'Manteca La Serenisima 100g', 1900.00, 9, 5, 8, 10),
(106, '77980008', 'Queso Cremoso Finlandia 190g', 2950.00, 4, 5, 8, 10),
(107, '77985001', 'Palito Bombon Helado', 1400.00, 20, 5, 10, 12),
(108, '77985002', 'Palito Agua Frutilla', 900.00, 25, 5, 10, 12),
(109, '77985003', 'Cono Helado Dulce de Leche', 1900.00, 15, 5, 10, 12),
(110, '77985004', 'Bombón Escoces Helado', 2200.00, 10, 5, 10, 12),
(111, '77985005', 'Pote Helado 1/4 Kg Surtido', 3800.00, 8, 5, 10, 12),
(112, '77990001', 'Encendedor Bic Grande', 1500.00, 30, 5, 12, 12),
(113, '77990002', 'Pilas Duracell AA x2', 2900.00, 16, 5, 12, 12),
(114, '77990003', 'Birome Bic Azul Trazo Fino', 750.00, 40, 5, 12, 12),
(115, '77990004', 'Panuelos Descartables Elite', 650.00, 35, 5, 12, 12),
(116, '77990005', 'Curitas Adhesivas x10', 1200.00, 18, 5, 12, 12),
(117, '77995001', 'Chocolate Jack Sorpresa', 1350.00, -1, 5, 11, 20),
(118, '77995002', 'Medallon Menta Felfort', 950.00, -1, 5, 11, 20),
(119, '77995003', 'Paraguitas Chocolate Felfort', 850.00, -1, 5, 11, 20),
(120, '77995004', 'Marroc Bocadito Felfort', 1100.00, -1, 5, 11, 20),
(121, '77995005', 'Turron Namur Georgalos', 650.00, -1, 5, 1, 19),
(122, '77995006', 'Mantecol Clasico 41g', 1450.00, -1, 5, 1, 19),
(123, '77995007', 'Nugaton Oblea 27g', 900.00, -1, 5, 1, 19),
(124, '77995008', 'Galletitas Opera 92g', 1250.00, -1, 5, 9, 15),
(125, '77995009', 'Galletitas Surtido Bagley 400g', 2900.00, -1, 5, 9, 15),
(126, '77995010', 'Galletitas Chocolatadas Amor', 1400.00, -1, 5, 9, 15),
(127, '77995011', 'Te Taragui x25 Saquitos', 1600.00, -1, 5, 15, 17),
(128, '77995012', 'Mate Cocido La Virginia x25', 1500.00, -1, 5, 15, 21),
(129, '77995013', 'Cafe Instantaneo Arlistan 50g', 2800.00, -1, 5, 15, 21),
(130, '77995014', 'Fideos Matarazzo Tallarin 500g', 1750.00, -1, 5, 22, 17),
(131, '77995015', 'Arroz Gallo Oro 500g', 1950.00, -1, 5, 22, 17),
(132, '77995016', 'Mayonesa Hellmanns 250g', 1800.00, -1, 5, 21, 16),
(133, '77995017', 'Ketchup Hellmanns 250g', 1900.00, -1, 5, 21, 16),
(134, '77995018', 'Desodorante Axe Apollo 150ml', 3400.00, -1, 5, 16, 16),
(135, '77995019', 'Jabon Rexona Unidad 90g', 1150.00, -1, 5, 16, 16),
(136, '77995020', 'Shampoo Sedal Sachet 10ml', 450.00, -1, 5, 16, 16),
(137, '77995021', 'Detergente Cif Limon 300ml', 2100.00, -1, 5, 17, 16),
(138, '77995022', 'Lavandina Ayudin 1L', 1650.00, -1, 5, 17, 21),
(139, '77995023', 'Cerveza Santa Fe Lata 473ml', 1850.00, -1, 5, 2, 18),
(140, '77995024', 'Cerveza Schneider Lata 473ml', 1750.00, -1, 5, 2, 18),
(141, '77995025', 'Jamon Cocido Feteado 150g', 2600.00, -1, 5, 13, 13),
(142, '77995026', 'Queso Tybo Feteado 150g', 2750.00, -1, 5, 13, 13),
(143, '77995027', 'Empanadas Congeladas x6', 4200.00, -1, 5, 14, 22),
(144, '77995028', 'Alimento Perro Pedigree 500g', 2300.00, -1, 5, 19, 22),
(145, '77995029', 'Cable USB Tipo C Reforzado', 3900.00, -1, 5, 18, 22),
(146, '77995030', 'Burbujeo Infantil 60ml', 1200.00, -1, 5, 20, 14);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `proveedor`
--

CREATE TABLE `proveedor` (
  `id_proveedor` int(11) NOT NULL,
  `nombre_proveedor` varchar(150) NOT NULL,
  `telefono` varchar(50) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_spanish2_ci;

--
-- Volcado de datos para la tabla `proveedor`
--

INSERT INTO `proveedor` (`id_proveedor`, `nombre_proveedor`, `telefono`) VALUES
(1, 'Distribuidora Arcor', '011-4567-8900'),
(2, 'Coca-Cola FEMSA', '0800-444-2622'),
(3, 'Distribuidora San Cayetano', '11-5555-1234'),
(7, 'Marlboro SA', '54-1234-4321'),
(8, 'Mondelez Argentina', '0800-333-6663'),
(9, 'PepsiCo / Quilmes', '0800-222-7377'),
(10, 'La Serenísima', '0800-888-5273'),
(11, 'Bimbo Argentina', '0800-444-2462'),
(12, 'Mayorista El Sol', '011-4821-9050'),
(13, 'Distribuidora La Plata', '0221-489-1122'),
(14, 'Massalin Particulares', '0800-888-6277'),
(15, 'Bagley Argentina', '0800-333-2245'),
(16, 'Unilever Argentina', '0800-888-8645'),
(17, 'Molinos Río de la Plata', '0800-555-6654'),
(18, 'Cervecería Santa Fe', '0800-444-7268'),
(19, 'Georgalos Hnos', '011-4756-3300'),
(20, 'Felfort SA', '011-4958-7000'),
(21, 'Mayorista Vital', '0800-666-8482'),
(22, 'Distribuidora Norte', '011-4321-8765');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `rol`
--

CREATE TABLE `rol` (
  `id_rol` int(11) NOT NULL,
  `nombre_rol` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_spanish2_ci;

--
-- Volcado de datos para la tabla `rol`
--

INSERT INTO `rol` (`id_rol`, `nombre_rol`) VALUES
(1, 'admin'),
(3, 'almacen'),
(2, 'cajero');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `usuario`
--

CREATE TABLE `usuario` (
  `id_usuario` int(11) NOT NULL,
  `nombre` varchar(100) NOT NULL,
  `usuario` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `rol` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_spanish2_ci;

--
-- Volcado de datos para la tabla `usuario`
--

INSERT INTO `usuario` (`id_usuario`, `nombre`, `usuario`, `password`, `rol`) VALUES
(1, 'Juan Cajero', 'cajero', '1234', 'cajero'),
(2, 'Carlos Almacen', 'almacen', '1234', 'almacen'),
(3, 'Dueño / Administrador', 'admin', 'admin123', 'admin');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `venta`
--

CREATE TABLE `venta` (
  `id_venta` int(11) NOT NULL,
  `fecha_hora` datetime NOT NULL,
  `total` decimal(10,2) NOT NULL DEFAULT 0.00
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_spanish2_ci;

--
-- Volcado de datos para la tabla `venta`
--

INSERT INTO `venta` (`id_venta`, `fecha_hora`, `total`) VALUES
(1, '2026-09-10 22:19:36', 1600.00),
(2, '2026-09-10 22:51:53', 850.00),
(3, '2026-09-10 22:59:00', 2550.00),
(4, '2026-09-10 23:10:52', 850.00),
(5, '2026-09-10 23:11:19', 850.00),
(6, '2026-09-10 23:11:50', 850.00),
(7, '2026-09-10 23:14:12', 850.00),
(8, '2026-09-10 23:14:49', 850.00),
(9, '2026-09-11 20:23:36', 2758.00),
(10, '2026-09-11 20:25:18', 850.00),
(11, '2026-09-11 20:25:21', 30.00),
(12, '2026-09-11 20:25:24', 54.00),
(13, '2026-09-11 20:25:28', 30.00),
(14, '2026-09-13 07:41:34', 402.00),
(15, '2026-09-20 02:13:44', 6168.00),
(16, '2026-09-20 02:14:31', 850.00),
(17, '2026-09-20 02:49:42', 900.00);

--
-- Índices para tablas volcadas
--

--
-- Indices de la tabla `categoria`
--
ALTER TABLE `categoria`
  ADD PRIMARY KEY (`id_categoria`),
  ADD UNIQUE KEY `uq_categoria_nombre` (`nombre`);

--
-- Indices de la tabla `detalle_venta`
--
ALTER TABLE `detalle_venta`
  ADD PRIMARY KEY (`id_detalle`),
  ADD KEY `idx_detalle_venta` (`id_venta`),
  ADD KEY `idx_detalle_producto` (`id_producto`);

--
-- Indices de la tabla `producto`
--
ALTER TABLE `producto`
  ADD PRIMARY KEY (`id_producto`),
  ADD UNIQUE KEY `uq_producto_codigo` (`codigo_barra`),
  ADD KEY `idx_producto_categoria` (`id_categoria`),
  ADD KEY `idx_producto_proveedor` (`id_proveedor`);

--
-- Indices de la tabla `proveedor`
--
ALTER TABLE `proveedor`
  ADD PRIMARY KEY (`id_proveedor`),
  ADD UNIQUE KEY `uq_proveedor_nombre` (`nombre_proveedor`);

--
-- Indices de la tabla `rol`
--
ALTER TABLE `rol`
  ADD PRIMARY KEY (`id_rol`),
  ADD UNIQUE KEY `uq_rol_nombre` (`nombre_rol`);

--
-- Indices de la tabla `usuario`
--
ALTER TABLE `usuario`
  ADD PRIMARY KEY (`id_usuario`),
  ADD UNIQUE KEY `uq_usuario_login` (`usuario`),
  ADD KEY `idx_usuario_rol` (`rol`);

--
-- Indices de la tabla `venta`
--
ALTER TABLE `venta`
  ADD PRIMARY KEY (`id_venta`);

--
-- AUTO_INCREMENT de las tablas volcadas
--

--
-- AUTO_INCREMENT de la tabla `categoria`
--
ALTER TABLE `categoria`
  MODIFY `id_categoria` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=23;

--
-- AUTO_INCREMENT de la tabla `detalle_venta`
--
ALTER TABLE `detalle_venta`
  MODIFY `id_detalle` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=27;

--
-- AUTO_INCREMENT de la tabla `producto`
--
ALTER TABLE `producto`
  MODIFY `id_producto` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=147;

--
-- AUTO_INCREMENT de la tabla `proveedor`
--
ALTER TABLE `proveedor`
  MODIFY `id_proveedor` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=23;

--
-- AUTO_INCREMENT de la tabla `rol`
--
ALTER TABLE `rol`
  MODIFY `id_rol` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT de la tabla `usuario`
--
ALTER TABLE `usuario`
  MODIFY `id_usuario` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT de la tabla `venta`
--
ALTER TABLE `venta`
  MODIFY `id_venta` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=18;

--
-- Restricciones para tablas volcadas
--

--
-- Filtros para la tabla `detalle_venta`
--
ALTER TABLE `detalle_venta`
  ADD CONSTRAINT `fk_detalle_producto` FOREIGN KEY (`id_producto`) REFERENCES `producto` (`id_producto`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_detalle_venta` FOREIGN KEY (`id_venta`) REFERENCES `venta` (`id_venta`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Filtros para la tabla `producto`
--
ALTER TABLE `producto`
  ADD CONSTRAINT `fk_producto_categoria` FOREIGN KEY (`id_categoria`) REFERENCES `categoria` (`id_categoria`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_producto_proveedor` FOREIGN KEY (`id_proveedor`) REFERENCES `proveedor` (`id_proveedor`) ON UPDATE CASCADE;

--
-- Filtros para la tabla `usuario`
--
ALTER TABLE `usuario`
  ADD CONSTRAINT `fk_usuario_rol` FOREIGN KEY (`rol`) REFERENCES `rol` (`nombre_rol`) ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
