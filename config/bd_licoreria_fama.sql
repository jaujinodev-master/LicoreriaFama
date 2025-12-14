-- =============================================
-- BASE DE DATOS: LICORERÍA FAMA
-- Sistema Básico de Gestión Comercial
-- Versión: 2.0 (Humanizada + Categorías)
-- =============================================

DROP DATABASE IF EXISTS bd_licoreria_fama;
CREATE DATABASE bd_licoreria_fama CHARACTER SET utf8mb4 COLLATE utf8mb4_spanish_ci;
USE bd_licoreria_fama;

-- TABLA USUARIOS
CREATE TABLE usuarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    usuario VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(100) NOT NULL,
    rol ENUM('admin', 'vendedor') DEFAULT 'vendedor',
    foto VARCHAR(100) DEFAULT 'default.png',
    estado TINYINT DEFAULT 1
);

-- TABLA CATEGORÍAS
CREATE TABLE categorias (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(50) NOT NULL
);

-- TABLA PRODUCTOS
-- ON DELETE SET NULL: Si se elimina una categoría, el producto queda sin categoría
CREATE TABLE productos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    categoria_id INT NULL,
    precio DECIMAL(10,2) NOT NULL,
    stock INT DEFAULT 0,
    FOREIGN KEY (categoria_id) REFERENCES categorias(id) ON DELETE SET NULL
);

-- TABLA VENTAS
-- ON DELETE SET NULL: Si se elimina un usuario, las ventas permanecen pero sin usuario asignado
CREATE TABLE ventas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT NULL,
    fecha DATETIME DEFAULT CURRENT_TIMESTAMP,
    total DECIMAL(10,2),
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE SET NULL
);

-- TABLA DETALLE VENTAS
-- ON DELETE SET NULL: Si se elimina un producto, el detalle conserva precio y cantidad
CREATE TABLE detalle_ventas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    venta_id INT,
    producto_id INT NULL,
    cantidad INT,
    precio_unitario DECIMAL(10,2),
    subtotal DECIMAL(10,2),
    FOREIGN KEY (venta_id) REFERENCES ventas(id),
    FOREIGN KEY (producto_id) REFERENCES productos(id) ON DELETE SET NULL
);

-- =============================================
-- DATOS INICIALES
-- =============================================

-- Usuario administrador (usuario: admin, contraseña: 123)
-- Usuario vendedor (usuario: vendedor, contraseña: 123)
INSERT INTO usuarios (nombre, usuario, password, rol, foto) VALUES
('Administrador', 'admin', '123', 'admin', 'default.png'),
('Vendedor Demo', 'vendedor', '123', 'vendedor', 'default.png');

-- Categorías iniciales
INSERT INTO categorias (nombre) VALUES
('VINOS'),
('CERVEZAS'),
('LICORES'),
('PISCOS'),
('BEBIDAS');

-- Productos de ejemplo
INSERT INTO productos (nombre, categoria_id, precio, stock) VALUES
('VINO TINTO RESERVA', 1, 45.00, 20),
('VINO BLANCO DULCE', 1, 38.00, 15),
('CERVEZA PILSEN PACK X6', 2, 28.00, 50),
('CERVEZA CUSQUEÑA PACK X6', 2, 32.00, 40),
('WHISKY JOHNNY WALKER', 3, 120.00, 10),
('RON CARTAVIO 5 AÑOS', 3, 55.00, 25),
('PISCO QUEBRANTA', 4, 48.00, 30),
('PISCO ACHOLADO ITALIA', 4, 52.00, 20),
('GASEOSA COCA COLA 2L', 5, 8.00, 100),
('AGUA SAN MATEO 1L', 5, 3.00, 80);

-- =============================================
-- INSTRUCCIONES DE INSTALACIÓN
-- =============================================
-- 1. Abre phpMyAdmin: http://localhost/phpmyadmin
-- 2. Haz clic en "Importar"
-- 3. Selecciona este archivo
-- 4. Haz clic en "Continuar"
-- 5. Listo! Ya puedes usar el sistema en: http://localhost/FAMA
-- =============================================
