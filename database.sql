CREATE DATABASE IF NOT EXISTS data_api_tugas
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE data_api_tugas;

CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    username VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL,
    address TEXT NOT NULL
);
