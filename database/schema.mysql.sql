CREATE TABLE IF NOT EXISTS users (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    first_name    VARCHAR(100) NOT NULL,
    last_name     VARCHAR(100) NOT NULL,
    email         VARCHAR(190) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    is_admin      TINYINT NOT NULL DEFAULT 0,
    created_at    DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS resources (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    title       VARCHAR(150) NOT NULL,
    description TEXT NOT NULL,
    category    VARCHAR(20) NOT NULL,
    url         VARCHAR(500) NOT NULL,
    phone       VARCHAR(30) NULL,
    email       VARCHAR(190) NULL,
    address     VARCHAR(200) NULL,
    image       VARCHAR(100) NULL,
    updated_at  DATETIME NOT NULL,
    INDEX idx_resources_category (category)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS messages (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    first_name VARCHAR(100) NOT NULL,
    last_name  VARCHAR(100) NOT NULL,
    phone      VARCHAR(30) NULL,
    email      VARCHAR(190) NOT NULL,
    body       TEXT NOT NULL,
    created_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS attempts (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    bucket       CHAR(64) NOT NULL,
    attempted_at INT UNSIGNED NOT NULL,
    INDEX idx_attempts_bucket (bucket, attempted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
