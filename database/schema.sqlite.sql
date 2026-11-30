-- SafeTask: схема базы данных для SQLite 3 (запуск без отдельной СУБД).
-- Структура идентична schema.mysql.sql; ENUM заменены ограничениями CHECK.

PRAGMA foreign_keys = OFF;
DROP TABLE IF EXISTS login_attempts;
DROP TABLE IF EXISTS password_resets;
DROP TABLE IF EXISTS reviews;
DROP TABLE IF EXISTS transactions;
DROP TABLE IF EXISTS deal_messages;
DROP TABLE IF EXISTS deals;
DROP TABLE IF EXISTS proposals;
DROP TABLE IF EXISTS tasks;
DROP TABLE IF EXISTS categories;
DROP TABLE IF EXISTS users;
PRAGMA foreign_keys = ON;

CREATE TABLE users (
    id            INTEGER PRIMARY KEY AUTOINCREMENT,
    name          TEXT NOT NULL,
    email         TEXT NOT NULL UNIQUE COLLATE NOCASE,
    password_hash TEXT NOT NULL,
    role          TEXT NOT NULL DEFAULT 'customer' CHECK (role IN ('customer','freelancer','admin')),
    balance       INTEGER NOT NULL DEFAULT 0 CHECK (balance >= 0),
    about         TEXT NULL,
    skills        TEXT NULL,
    is_blocked    INTEGER NOT NULL DEFAULT 0,
    created_at    TEXT NOT NULL,
    last_login_at TEXT NULL
);

CREATE TABLE categories (
    id          INTEGER PRIMARY KEY AUTOINCREMENT,
    name        TEXT NOT NULL UNIQUE,
    description TEXT NULL,
    created_at  TEXT NOT NULL
);

CREATE TABLE tasks (
    id          INTEGER PRIMARY KEY AUTOINCREMENT,
    customer_id INTEGER NOT NULL REFERENCES users(id) ON DELETE RESTRICT,
    category_id INTEGER NOT NULL REFERENCES categories(id) ON DELETE RESTRICT,
    title       TEXT NOT NULL,
    description TEXT NOT NULL,
    task_type   TEXT NOT NULL DEFAULT 'micro' CHECK (task_type IN ('micro','project')),
    budget      INTEGER NOT NULL,
    deadline    TEXT NOT NULL,
    is_urgent   INTEGER NOT NULL DEFAULT 0,
    skills      TEXT NULL,
    status      TEXT NOT NULL DEFAULT 'open' CHECK (status IN ('open','in_progress','completed','cancelled')),
    created_at  TEXT NOT NULL,
    updated_at  TEXT NOT NULL
);
CREATE INDEX idx_tasks_status_created ON tasks(status, created_at);
CREATE INDEX idx_tasks_category ON tasks(category_id);

CREATE TABLE proposals (
    id            INTEGER PRIMARY KEY AUTOINCREMENT,
    task_id       INTEGER NOT NULL REFERENCES tasks(id) ON DELETE CASCADE,
    freelancer_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    price         INTEGER NOT NULL,
    days          INTEGER NOT NULL,
    message       TEXT NOT NULL,
    status        TEXT NOT NULL DEFAULT 'pending' CHECK (status IN ('pending','accepted','rejected','withdrawn')),
    created_at    TEXT NOT NULL,
    UNIQUE (task_id, freelancer_id)
);

CREATE TABLE deals (
    id             INTEGER PRIMARY KEY AUTOINCREMENT,
    task_id        INTEGER NOT NULL REFERENCES tasks(id) ON DELETE RESTRICT,
    proposal_id    INTEGER NOT NULL UNIQUE REFERENCES proposals(id) ON DELETE RESTRICT,
    customer_id    INTEGER NOT NULL REFERENCES users(id) ON DELETE RESTRICT,
    freelancer_id  INTEGER NOT NULL REFERENCES users(id) ON DELETE RESTRICT,
    amount         INTEGER NOT NULL,
    fee            INTEGER NOT NULL DEFAULT 0,
    status         TEXT NOT NULL DEFAULT 'in_progress' CHECK (status IN ('in_progress','submitted','disputed','completed','refunded')),
    result_text    TEXT NULL,
    dispute_reason TEXT NULL,
    admin_comment  TEXT NULL,
    created_at     TEXT NOT NULL,
    updated_at     TEXT NOT NULL,
    closed_at      TEXT NULL
);
CREATE INDEX idx_deals_status ON deals(status);

CREATE TABLE deal_messages (
    id         INTEGER PRIMARY KEY AUTOINCREMENT,
    deal_id    INTEGER NOT NULL REFERENCES deals(id) ON DELETE CASCADE,
    user_id    INTEGER NULL REFERENCES users(id) ON DELETE SET NULL,
    body       TEXT NOT NULL,
    is_system  INTEGER NOT NULL DEFAULT 0,
    created_at TEXT NOT NULL
);
CREATE INDEX idx_messages_deal ON deal_messages(deal_id);

CREATE TABLE transactions (
    id            INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id       INTEGER NOT NULL REFERENCES users(id) ON DELETE RESTRICT,
    deal_id       INTEGER NULL REFERENCES deals(id) ON DELETE SET NULL,
    type          TEXT NOT NULL CHECK (type IN ('deposit','withdrawal','escrow_hold','escrow_release','refund')),
    amount        INTEGER NOT NULL,
    balance_after INTEGER NOT NULL,
    description   TEXT NOT NULL,
    created_at    TEXT NOT NULL
);
CREATE INDEX idx_tx_user ON transactions(user_id, created_at);

CREATE TABLE reviews (
    id         INTEGER PRIMARY KEY AUTOINCREMENT,
    deal_id    INTEGER NOT NULL UNIQUE REFERENCES deals(id) ON DELETE CASCADE,
    author_id  INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    target_id  INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    rating     INTEGER NOT NULL CHECK (rating BETWEEN 1 AND 5),
    comment    TEXT NOT NULL,
    created_at TEXT NOT NULL
);
CREATE INDEX idx_reviews_target ON reviews(target_id);

CREATE TABLE password_resets (
    id         INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id    INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    token_hash TEXT NOT NULL UNIQUE,
    expires_at TEXT NOT NULL,
    used_at    TEXT NULL,
    created_at TEXT NOT NULL
);

CREATE TABLE login_attempts (
    id           INTEGER PRIMARY KEY AUTOINCREMENT,
    email        TEXT NOT NULL,
    ip           TEXT NOT NULL,
    attempted_at TEXT NOT NULL
);
CREATE INDEX idx_attempts_email_ip ON login_attempts(email, ip, attempted_at);
