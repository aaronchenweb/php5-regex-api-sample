CREATE DATABASE IF NOT EXISTS php5_regex_api_sample;
USE php5_regex_api_sample;

CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(255) UNIQUE NOT NULL,
    job VARCHAR(100) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

INSERT INTO users (name, email, job) VALUES
    ('John Doe', 'john@example.com', 'Software Engineer'),
    ('Jane Smith', 'jane@example.com', 'Product Manager');
