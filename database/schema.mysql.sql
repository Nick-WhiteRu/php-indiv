-- SafeTask: схема базы данных для MySQL 5.7+/MariaDB 10.3+
-- Денежные суммы хранятся в копейках (BIGINT), чтобы исключить ошибки округления float.

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS login_attempts, password_resets, reviews, transactions, deal_messages, deals, proposals, tasks, categories, users;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE users (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name          VARCHAR(100) NOT NULL,
    email         VARCHAR(120) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role          ENUM('customer','freelancer','admin') NOT NULL DEFAULT 'customer',
    balance       BIGINT NOT NULL DEFAULT 0,
    about         TEXT NULL,
    skills        VARCHAR(255) NULL,
    is_blocked    TINYINT(1) NOT NULL DEFAULT 0,
    created_at    DATETIME NOT NULL,
    last_login_at DATETIME NULL,
    CONSTRAINT chk_users_balance CHECK (balance >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE categories (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(80) NOT NULL UNIQUE,
    description VARCHAR(255) NULL,
    created_at  DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE tasks (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    customer_id INT UNSIGNED NOT NULL,
    category_id INT UNSIGNED NOT NULL,
    title       VARCHAR(120) NOT NULL,
    description TEXT NOT NULL,
    task_type   ENUM('micro','project') NOT NULL DEFAULT 'micro',
    budget      BIGINT NOT NULL,
    deadline    DATE NOT NULL,
    is_urgent   TINYINT(1) NOT NULL DEFAULT 0,
    skills      VARCHAR(255) NULL,
    status      ENUM('open','in_progress','completed','cancelled') NOT NULL DEFAULT 'open',
    created_at  DATETIME NOT NULL,
    updated_at  DATETIME NOT NULL,
    INDEX idx_tasks_status_created (status, created_at),
    INDEX idx_tasks_category (category_id),
    CONSTRAINT fk_tasks_customer FOREIGN KEY (customer_id) REFERENCES users(id) ON DELETE RESTRICT,
    CONSTRAINT fk_tasks_category FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE proposals (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    task_id       INT UNSIGNED NOT NULL,
    freelancer_id INT UNSIGNED NOT NULL,
    price         BIGINT NOT NULL,
    days          INT UNSIGNED NOT NULL,
    message       TEXT NOT NULL,
    status        ENUM('pending','accepted','rejected','withdrawn') NOT NULL DEFAULT 'pending',
    created_at    DATETIME NOT NULL,
    UNIQUE KEY uq_proposal_task_freelancer (task_id, freelancer_id),
    CONSTRAINT fk_proposals_task FOREIGN KEY (task_id) REFERENCES tasks(id) ON DELETE CASCADE,
    CONSTRAINT fk_proposals_freelancer FOREIGN KEY (freelancer_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE deals (
    id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    task_id        INT UNSIGNED NOT NULL,
    proposal_id    INT UNSIGNED NOT NULL UNIQUE,
    customer_id    INT UNSIGNED NOT NULL,
    freelancer_id  INT UNSIGNED NOT NULL,
    amount         BIGINT NOT NULL,
    fee            BIGINT NOT NULL DEFAULT 0,
    status         ENUM('in_progress','submitted','disputed','completed','refunded') NOT NULL DEFAULT 'in_progress',
    result_text    TEXT NULL,
    dispute_reason TEXT NULL,
    admin_comment  TEXT NULL,
    created_at     DATETIME NOT NULL,
    updated_at     DATETIME NOT NULL,
    closed_at      DATETIME NULL,
    INDEX idx_deals_status (status),
    CONSTRAINT fk_deals_task FOREIGN KEY (task_id) REFERENCES tasks(id) ON DELETE RESTRICT,
    CONSTRAINT fk_deals_proposal FOREIGN KEY (proposal_id) REFERENCES proposals(id) ON DELETE RESTRICT,
    CONSTRAINT fk_deals_customer FOREIGN KEY (customer_id) REFERENCES users(id) ON DELETE RESTRICT,
    CONSTRAINT fk_deals_freelancer FOREIGN KEY (freelancer_id) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE deal_messages (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    deal_id    INT UNSIGNED NOT NULL,
    user_id    INT UNSIGNED NULL,
    body       TEXT NOT NULL,
    is_system  TINYINT(1) NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL,
    INDEX idx_messages_deal (deal_id),
    CONSTRAINT fk_messages_deal FOREIGN KEY (deal_id) REFERENCES deals(id) ON DELETE CASCADE,
    CONSTRAINT fk_messages_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE transactions (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id       INT UNSIGNED NOT NULL,
    deal_id       INT UNSIGNED NULL,
    type          ENUM('deposit','withdrawal','escrow_hold','escrow_release','refund') NOT NULL,
    amount        BIGINT NOT NULL,
    balance_after BIGINT NOT NULL,
    description   VARCHAR(255) NOT NULL,
    created_at    DATETIME NOT NULL,
    INDEX idx_tx_user (user_id, created_at),
    CONSTRAINT fk_tx_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT,
    CONSTRAINT fk_tx_deal FOREIGN KEY (deal_id) REFERENCES deals(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE reviews (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    deal_id    INT UNSIGNED NOT NULL UNIQUE,
    author_id  INT UNSIGNED NOT NULL,
    target_id  INT UNSIGNED NOT NULL,
    rating     TINYINT UNSIGNED NOT NULL,
    comment    TEXT NOT NULL,
    created_at DATETIME NOT NULL,
    INDEX idx_reviews_target (target_id),
    CONSTRAINT chk_reviews_rating CHECK (rating BETWEEN 1 AND 5),
    CONSTRAINT fk_reviews_deal FOREIGN KEY (deal_id) REFERENCES deals(id) ON DELETE CASCADE,
    CONSTRAINT fk_reviews_author FOREIGN KEY (author_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_reviews_target FOREIGN KEY (target_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE password_resets (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id    INT UNSIGNED NOT NULL,
    token_hash CHAR(64) NOT NULL UNIQUE,
    expires_at DATETIME NOT NULL,
    used_at    DATETIME NULL,
    created_at DATETIME NOT NULL,
    CONSTRAINT fk_resets_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE login_attempts (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    email        VARCHAR(120) NOT NULL,
    ip           VARCHAR(45) NOT NULL,
    attempted_at DATETIME NOT NULL,
    INDEX idx_attempts_email_ip (email, ip, attempted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
