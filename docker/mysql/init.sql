-- Create database if it doesn't exist
CREATE DATABASE IF NOT EXISTS attendance;

-- Create user if not exists
CREATE USER IF NOT EXISTS 'voyager'@'%' IDENTIFIED BY 'secret';

-- Grant all privileges on the attendance database
GRANT ALL PRIVILEGES ON attendance.* TO 'voyager'@'%';

-- Flush privileges
FLUSH PRIVILEGES;

-- Use the database
USE attendance;
