-- SideKick schema (reconstructed from the PHP code for the Docker setup).
-- The original database/schema.sql was never committed (*.sql was gitignored).
-- To use the real dump from the XAMPP machine, put it in database/init/ in place
-- of these files and run `docker compose down -v && docker compose up -d`.

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

CREATE TABLE IF NOT EXISTS users (
    user_id         INT AUTO_INCREMENT PRIMARY KEY,
    role            ENUM('admin','manager','freelancer','client') NOT NULL,
    is_verified     BOOLEAN NOT NULL DEFAULT FALSE,
    is_active       BOOLEAN NOT NULL DEFAULT TRUE,
    email           VARCHAR(255) NOT NULL UNIQUE,
    password_hash   VARCHAR(255) NOT NULL,
    date_registered DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    last_login      DATETIME NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS freelancers (
    freelancer_id   INT AUTO_INCREMENT PRIMARY KEY,
    user_id         INT NOT NULL UNIQUE,
    first_name      VARCHAR(100) NOT NULL,
    last_name       VARCHAR(100) NOT NULL,
    skills          VARCHAR(500) NULL,
    hourly_rate     DECIMAL(10,2) NULL,
    account_status  VARCHAR(20) NOT NULL DEFAULT 'active',
    date_registered DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS client (
    client_id     INT AUTO_INCREMENT PRIMARY KEY,
    user_id       INT NOT NULL UNIQUE,
    first_name    VARCHAR(100) NOT NULL,
    last_name     VARCHAR(100) NOT NULL,
    company_name  VARCHAR(255) NULL,
    email         VARCHAR(255) NULL,
    client_status VARCHAR(20) NOT NULL DEFAULT 'active',
    date_added    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS project_manager (
    manager_id     INT AUTO_INCREMENT PRIMARY KEY,
    user_id        INT NOT NULL UNIQUE,
    first_name     VARCHAR(100) NOT NULL,
    last_name      VARCHAR(100) NOT NULL,
    account_status VARCHAR(20) NOT NULL DEFAULT 'active',
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS project (
    project_id    INT AUTO_INCREMENT PRIMARY KEY,
    project_name  VARCHAR(255) NOT NULL,
    description   TEXT NULL,
    client_id     INT NULL,
    manager_id    INT NULL,
    freelancer_id INT NULL,
    status        ENUM('active','pending','on_hold','completed','cancelled') NOT NULL DEFAULT 'pending',
    priority      ENUM('low','medium','high') NOT NULL DEFAULT 'medium',
    budget        DECIMAL(12,2) NULL,
    start_date    DATE NULL,
    end_date      DATE NULL,
    date_created  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_project_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS task (
    task_id        INT AUTO_INCREMENT PRIMARY KEY,
    project_id     INT NOT NULL,
    client_id      INT NULL,
    freelancer_id  INT NULL,
    meeting_title  VARCHAR(255) NOT NULL,
    agenda         TEXT NULL,
    status         ENUM('pending','in_progress','completed','on_hold','cancelled') NOT NULL DEFAULT 'pending',
    priority       ENUM('low','medium','high') NOT NULL DEFAULT 'medium',
    scheduled_date DATETIME NULL,
    meeting_type   VARCHAR(50) NULL,
    platform       VARCHAR(50) NULL,
    meeting_link   VARCHAR(500) NULL,
    notes          TEXT NULL,
    created_by     INT NULL,
    created_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_task_status (status),
    INDEX idx_task_freelancer (freelancer_id),
    FOREIGN KEY (project_id) REFERENCES project(project_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS time_log (
    time_log_id   INT AUTO_INCREMENT PRIMARY KEY,
    task_id       INT NOT NULL,
    freelancer_id INT NOT NULL,
    start_time    DATETIME NOT NULL,
    end_time      DATETIME NULL,
    hours         DECIMAL(6,2) NULL,
    description   VARCHAR(500) NULL,
    FOREIGN KEY (task_id) REFERENCES task(task_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS invoice (
    invoice_id     INT AUTO_INCREMENT PRIMARY KEY,
    invoice_number VARCHAR(50) NOT NULL UNIQUE,
    project_id     INT NOT NULL,
    client_id      INT NOT NULL,
    amount         DECIMAL(12,2) NOT NULL,
    status         ENUM('pending','paid','overdue','refunded') NOT NULL DEFAULT 'pending',
    issue_date     DATE NOT NULL,
    due_date       DATE NULL,
    FOREIGN KEY (project_id) REFERENCES project(project_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS payment (
    payment_id   INT AUTO_INCREMENT PRIMARY KEY,
    invoice_id   INT NOT NULL,
    amount       DECIMAL(12,2) NOT NULL,
    method       VARCHAR(50) NULL,
    paid_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (invoice_id) REFERENCES invoice(invoice_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS notification (
    notification_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id         INT NOT NULL,
    message         VARCHAR(500) NOT NULL,
    is_read         BOOLEAN NOT NULL DEFAULT FALSE,
    created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS activity (
    activity_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id     INT NOT NULL,
    project_id  INT NULL,
    action      VARCHAR(50) NOT NULL,
    subject     VARCHAR(255) NOT NULL,
    created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS audit_log (
    audit_id   INT AUTO_INCREMENT PRIMARY KEY,
    task_id    INT NULL,
    user_id    INT NULL,
    action     VARCHAR(50) NOT NULL,
    old_value  TEXT NULL,
    new_value  TEXT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS note (
    note_id    INT AUTO_INCREMENT PRIMARY KEY,
    user_id    INT NOT NULL,
    project_id INT NULL,
    title      VARCHAR(200) NOT NULL,
    content    TEXT NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_note_user (user_id),
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;
