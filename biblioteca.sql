-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Servidor: 127.0.0.1
-- Tiempo de generación: 05-12-2025 a las 02:28:59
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
-- Base de datos: `biblioteca`
--

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `autor`
--

CREATE TABLE `autor` (
  `ID_Autor` char(4) NOT NULL,
  `Nombre_Autor` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `editorial`
--

CREATE TABLE `editorial` (
  `ID_Editorial` char(4) NOT NULL,
  `Nombre_Editorial` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `ejemplar`
--

CREATE TABLE `ejemplar` (
  `ID_Ejemplar` char(6) NOT NULL,
  `Estado_Ejemplar` enum('Prestado','Danado','Disponible') NOT NULL,
  `FK_ISBN` char(13) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `libro`
--

CREATE TABLE `libro` (
  `ISBN` char(13) NOT NULL,
  `Titulo` varchar(100) NOT NULL,
  `Anio_Publicacion` year(4) NOT NULL,
  `Ubicacion_General` varchar(50) NOT NULL,
  `FK_ID_Editorial` char(4) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `libro_autor`
--

CREATE TABLE `libro_autor` (
  `FK_ISBN` char(13) NOT NULL,
  `FK_ID_Autor` char(4) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `multa`
--

CREATE TABLE `multa` (
  `ID_Multa` char(4) NOT NULL,
  `Monto` decimal(5,2) DEFAULT NULL,
  `Fecha_Emision` date DEFAULT NULL,
  `Estado` tinyint(4) DEFAULT NULL,
  `FK_ID_Prestamo` char(6) NOT NULL,
  `FK_ID_Socio` char(6) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `prestamo`
--

CREATE TABLE `prestamo` (
  `ID_Prestamo` char(6) NOT NULL,
  `Fecha_Prestamo` date NOT NULL,
  `Fecha_Prevista_Prestamo` date NOT NULL,
  `Fecha_Real_Prestamo` date DEFAULT NULL,
  `FK_ID_Ejemplar` char(6) NOT NULL,
  `FK_ID_Socio` char(6) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `socio`
--

CREATE TABLE `socio` (
  `ID_Socio` char(6) NOT NULL,
  `Nombre` varchar(50) NOT NULL,
  `Apellido` varchar(50) NOT NULL,
  `Email` varchar(100) NOT NULL,
  `Estatus` enum('Activo','Inactivo') NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Índices para tablas volcadas
--

--
-- Indices de la tabla `autor`
--
ALTER TABLE `autor`
  ADD PRIMARY KEY (`ID_Autor`);

--
-- Indices de la tabla `editorial`
--
ALTER TABLE `editorial`
  ADD PRIMARY KEY (`ID_Editorial`);

--
-- Indices de la tabla `ejemplar`
--
ALTER TABLE `ejemplar`
  ADD PRIMARY KEY (`ID_Ejemplar`,`FK_ISBN`),
  ADD KEY `fk_Ejemplar_Libro1_idx` (`FK_ISBN`);

--
-- Indices de la tabla `libro`
--
ALTER TABLE `libro`
  ADD PRIMARY KEY (`ISBN`,`FK_ID_Editorial`),
  ADD KEY `fk_Libro_Editorial1_idx` (`FK_ID_Editorial`);

--
-- Indices de la tabla `libro_autor`
--
ALTER TABLE `libro_autor`
  ADD PRIMARY KEY (`FK_ISBN`,`FK_ID_Autor`),
  ADD KEY `fk_Libro_has_Autor_Autor1_idx` (`FK_ID_Autor`),
  ADD KEY `fk_Libro_has_Autor_Libro_idx` (`FK_ISBN`);

--
-- Indices de la tabla `multa`
--
ALTER TABLE `multa`
  ADD PRIMARY KEY (`ID_Multa`,`FK_ID_Socio`,`FK_ID_Prestamo`),
  ADD KEY `fk_Multa_Prestamo1_idx` (`FK_ID_Prestamo`),
  ADD KEY `fk_Multa_Socio1_idx` (`FK_ID_Socio`);

--
-- Indices de la tabla `prestamo`
--
ALTER TABLE `prestamo`
  ADD PRIMARY KEY (`ID_Prestamo`,`FK_ID_Ejemplar`,`FK_ID_Socio`),
  ADD KEY `fk_Prestamo_Ejemplar1_idx` (`FK_ID_Ejemplar`),
  ADD KEY `fk_Prestamo_Socio1_idx` (`FK_ID_Socio`);

--
-- Indices de la tabla `socio`
--
ALTER TABLE `socio`
  ADD PRIMARY KEY (`ID_Socio`);

--
-- Restricciones para tablas volcadas
--

--
-- Filtros para la tabla `ejemplar`
--
ALTER TABLE `ejemplar`
  ADD CONSTRAINT `fk_Ejemplar_Libro1` FOREIGN KEY (`FK_ISBN`) REFERENCES `libro` (`ISBN`);

--
-- Filtros para la tabla `libro`
--
ALTER TABLE `libro`
  ADD CONSTRAINT `fk_Libro_Editorial1` FOREIGN KEY (`FK_ID_Editorial`) REFERENCES `editorial` (`ID_Editorial`);

--
-- Filtros para la tabla `libro_autor`
--
ALTER TABLE `libro_autor`
  ADD CONSTRAINT `fk_Libro_has_Autor_Autor1` FOREIGN KEY (`FK_ID_Autor`) REFERENCES `autor` (`ID_Autor`),
  ADD CONSTRAINT `fk_Libro_has_Autor_Libro` FOREIGN KEY (`FK_ISBN`) REFERENCES `libro` (`ISBN`);

--
-- Filtros para la tabla `multa`
--
ALTER TABLE `multa`
  ADD CONSTRAINT `fk_Multa_Prestamo1` FOREIGN KEY (`FK_ID_Prestamo`) REFERENCES `prestamo` (`ID_Prestamo`),
  ADD CONSTRAINT `fk_Multa_Socio1` FOREIGN KEY (`FK_ID_Socio`) REFERENCES `socio` (`ID_Socio`);

--
-- Filtros para la tabla `prestamo`
--
ALTER TABLE `prestamo`
  ADD CONSTRAINT `fk_Prestamo_Ejemplar1` FOREIGN KEY (`FK_ID_Ejemplar`) REFERENCES `ejemplar` (`ID_Ejemplar`),
  ADD CONSTRAINT `fk_Prestamo_Socio1` FOREIGN KEY (`FK_ID_Socio`) REFERENCES `socio` (`ID_Socio`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
