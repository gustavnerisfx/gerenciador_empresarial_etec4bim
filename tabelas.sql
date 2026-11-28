-- TECH AERO - Instalação LIMPA para um banco NOVO.
-- Este script não apaga dados, não remove tabelas e não inclui senhas fictícias.
-- Se seu banco já possui dados, NÃO substitua a base: consulte LEIA-ME_CORRECOES.txt.
SET NAMES utf8mb4;
CREATE DATABASE IF NOT EXISTS `databanco` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `databanco`;

CREATE TABLE IF NOT EXISTS `gerentes` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `foto` VARCHAR(100) NULL,
  `nome` VARCHAR(255) NOT NULL,
  `cpf` VARCHAR(15) NOT NULL,
  `datanasc` DATETIME NOT NULL,
  `depto` VARCHAR(100) NOT NULL,
  `cep` VARCHAR(9) NOT NULL,
  `cidade` VARCHAR(100) NOT NULL,
  `estado` VARCHAR(2) NOT NULL,
  `bairro` VARCHAR(100) NOT NULL,
  `endereco` VARCHAR(255) NOT NULL,
  `telefone` VARCHAR(13) NOT NULL DEFAULT '',
  `celular` VARCHAR(13) NOT NULL,
  `created` DATETIME NOT NULL,
  `modified` DATETIME NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `usuarios` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `nome` VARCHAR(50) NOT NULL,
  `user` VARCHAR(50) NOT NULL,
  `password` VARCHAR(255) NOT NULL,
  `foto` VARCHAR(50) NULL,
  `perfil` ENUM('comum', 'admin') NOT NULL DEFAULT 'comum',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_usuarios_login` (`user`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `customers` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(255) NOT NULL,
  `cpf_cnpj` VARCHAR(15) NOT NULL,
  `birthdate` DATETIME NOT NULL,
  `address` VARCHAR(255) NOT NULL,
  `hood` VARCHAR(100) NOT NULL,
  `zip_code` VARCHAR(8) NOT NULL,
  `city` VARCHAR(100) NOT NULL,
  `state` VARCHAR(2) NOT NULL,
  `phone` VARCHAR(13) NOT NULL,
  `mobile` VARCHAR(13) NOT NULL,
  `ie` VARCHAR(15) NOT NULL,
  `created` DATETIME NOT NULL,
  `modified` DATETIME NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

ALTER TABLE `customers`
ADD COLUMN `foto` VARCHAR(100) NULL AFTER `id`;

-- Para cadastrar o primeiro administrador, use um INSERT com hash seguro
-- produzido via password_hash() e um valor de perfil = 'admin'.
-- Não armazene senhas em texto puro no banco.
