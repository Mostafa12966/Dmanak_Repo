-- =====================================================================
-- DMANAK (ضمانك) — Database schema v1.1
-- Laravel / MySQL 8. Standalone DDL: creates the full database from zero.
-- Kept in sync with database/migrations/2026_12_20_*.php
-- =====================================================================

SET NAMES utf8mb4;

-- ---------------------------------------------------------------------
-- 1. users — global platform account (one row per person)
-- ---------------------------------------------------------------------
CREATE TABLE users (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(150) NOT NULL,
    username VARCHAR(50) NOT NULL,
    email VARCHAR(255) NOT NULL,
    email_verified_at TIMESTAMP NULL DEFAULT NULL,
    phone VARCHAR(30) NULL,
    password VARCHAR(255) NOT NULL,
    is_super_admin TINYINT(1) NOT NULL DEFAULT 0,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    remember_token VARCHAR(100) NULL,
    created_at TIMESTAMP NULL DEFAULT NULL,
    updated_at TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY users_username_unique (username),
    UNIQUE KEY users_email_unique (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- 2. shops
-- ---------------------------------------------------------------------
CREATE TABLE shops (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(150) NOT NULL,
    phone VARCHAR(30) NOT NULL,
    email VARCHAR(255) NULL,
    address VARCHAR(500) NOT NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'pending',   -- pending | approved | rejected | suspended
    rejection_reason TEXT NULL,
    reviewed_by BIGINT UNSIGNED NULL,
    reviewed_at TIMESTAMP NULL DEFAULT NULL,
    created_at TIMESTAMP NULL DEFAULT NULL,
    updated_at TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (id),
    KEY shops_status_index (status),
    CONSTRAINT shops_reviewed_by_foreign FOREIGN KEY (reviewed_by)
        REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- 3. shop_memberships — a user's role inside one shop
-- ---------------------------------------------------------------------
CREATE TABLE shop_memberships (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    shop_id BIGINT UNSIGNED NOT NULL,
    user_id BIGINT UNSIGNED NOT NULL,
    role VARCHAR(20) NOT NULL,                       -- shop_admin | technician
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    invited_by BIGINT UNSIGNED NULL,
    joined_at TIMESTAMP NULL DEFAULT NULL,
    created_at TIMESTAMP NULL DEFAULT NULL,
    updated_at TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY shop_memberships_shop_id_user_id_unique (shop_id, user_id),
    KEY shop_memberships_shop_id_role_is_active_index (shop_id, role, is_active),
    CONSTRAINT shop_memberships_shop_id_foreign FOREIGN KEY (shop_id)
        REFERENCES shops (id) ON DELETE CASCADE,
    CONSTRAINT shop_memberships_user_id_foreign FOREIGN KEY (user_id)
        REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT shop_memberships_invited_by_foreign FOREIGN KEY (invited_by)
        REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- 4. devices
-- ---------------------------------------------------------------------
CREATE TABLE devices (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    shop_id BIGINT UNSIGNED NOT NULL,
    device_type VARCHAR(80) NOT NULL,
    brand VARCHAR(100) NOT NULL,
    model VARCHAR(120) NOT NULL,
    serial_number VARCHAR(150) NULL,
    created_at TIMESTAMP NULL DEFAULT NULL,
    updated_at TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (id),
    KEY devices_shop_id_foreign (shop_id),
    CONSTRAINT devices_shop_id_foreign FOREIGN KEY (shop_id)
        REFERENCES shops (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- 5. repair_orders
-- ---------------------------------------------------------------------
CREATE TABLE repair_orders (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    shop_id BIGINT UNSIGNED NOT NULL,
    device_id BIGINT UNSIGNED NOT NULL,
    customer_id BIGINT UNSIGNED NULL,
    created_by_membership_id BIGINT UNSIGNED NOT NULL,
    technician_membership_id BIGINT UNSIGNED NULL,
    tracking_code VARCHAR(40) NOT NULL,
    submitter_name VARCHAR(150) NOT NULL,
    submitter_phone VARCHAR(30) NOT NULL,
    submitter_email VARCHAR(255) NULL,
    problem TEXT NOT NULL,
    current_status VARCHAR(30) NOT NULL DEFAULT 'received',
    received_at TIMESTAMP NOT NULL,
    delivered_at TIMESTAMP NULL DEFAULT NULL,
    created_at TIMESTAMP NULL DEFAULT NULL,
    updated_at TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY repair_orders_tracking_code_unique (tracking_code),
    KEY repair_orders_shop_id_current_status_index (shop_id, current_status),
    KEY repair_orders_customer_id_index (customer_id),
    KEY repair_orders_device_id_foreign (device_id),
    KEY repair_orders_created_by_membership_id_foreign (created_by_membership_id),
    KEY repair_orders_technician_membership_id_foreign (technician_membership_id),
    CONSTRAINT repair_orders_shop_id_foreign FOREIGN KEY (shop_id)
        REFERENCES shops (id) ON DELETE RESTRICT,
    CONSTRAINT repair_orders_device_id_foreign FOREIGN KEY (device_id)
        REFERENCES devices (id) ON DELETE RESTRICT,
    CONSTRAINT repair_orders_customer_id_foreign FOREIGN KEY (customer_id)
        REFERENCES users (id) ON DELETE SET NULL,
    CONSTRAINT repair_orders_created_by_membership_id_foreign FOREIGN KEY (created_by_membership_id)
        REFERENCES shop_memberships (id) ON DELETE RESTRICT,
    CONSTRAINT repair_orders_technician_membership_id_foreign FOREIGN KEY (technician_membership_id)
        REFERENCES shop_memberships (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- 6. status_history — append-only audit of every status change
-- ---------------------------------------------------------------------
CREATE TABLE status_history (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    repair_order_id BIGINT UNSIGNED NOT NULL,
    changed_by_membership_id BIGINT UNSIGNED NOT NULL,
    status VARCHAR(30) NOT NULL,
    notes TEXT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY status_history_repair_order_id_foreign (repair_order_id),
    KEY status_history_changed_by_membership_id_foreign (changed_by_membership_id),
    CONSTRAINT status_history_repair_order_id_foreign FOREIGN KEY (repair_order_id)
        REFERENCES repair_orders (id) ON DELETE CASCADE,
    CONSTRAINT status_history_changed_by_membership_id_foreign FOREIGN KEY (changed_by_membership_id)
        REFERENCES shop_memberships (id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- 7. warranties — one per repair order
-- ---------------------------------------------------------------------
CREATE TABLE warranties (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    repair_order_id BIGINT UNSIGNED NOT NULL,
    issued_by_membership_id BIGINT UNSIGNED NOT NULL,
    duration_days INT UNSIGNED NOT NULL,
    start_date DATE NOT NULL,
    end_date DATE NOT NULL,
    terms TEXT NULL,
    created_at TIMESTAMP NULL DEFAULT NULL,
    updated_at TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY warranties_repair_order_id_unique (repair_order_id),
    KEY warranties_issued_by_membership_id_foreign (issued_by_membership_id),
    CONSTRAINT warranties_repair_order_id_foreign FOREIGN KEY (repair_order_id)
        REFERENCES repair_orders (id) ON DELETE CASCADE,
    CONSTRAINT warranties_issued_by_membership_id_foreign FOREIGN KEY (issued_by_membership_id)
        REFERENCES shop_memberships (id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- 8. reviews — one per repair order, rating 1..5
-- ---------------------------------------------------------------------
CREATE TABLE reviews (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    repair_order_id BIGINT UNSIGNED NOT NULL,
    customer_id BIGINT UNSIGNED NOT NULL,
    rating TINYINT UNSIGNED NOT NULL,
    comment TEXT NULL,
    created_at TIMESTAMP NULL DEFAULT NULL,
    updated_at TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY reviews_repair_order_id_unique (repair_order_id),
    KEY reviews_customer_id_foreign (customer_id),
    CONSTRAINT reviews_repair_order_id_foreign FOREIGN KEY (repair_order_id)
        REFERENCES repair_orders (id) ON DELETE CASCADE,
    CONSTRAINT reviews_customer_id_foreign FOREIGN KEY (customer_id)
        REFERENCES users (id) ON DELETE RESTRICT,
    CONSTRAINT reviews_rating_check CHECK (rating BETWEEN 1 AND 5)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- 9. notifications — in-app notifications for a platform account
-- ---------------------------------------------------------------------
CREATE TABLE notifications (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id BIGINT UNSIGNED NOT NULL,
    repair_order_id BIGINT UNSIGNED NULL,
    title VARCHAR(150) NOT NULL,
    message TEXT NOT NULL,
    read_at TIMESTAMP NULL DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY notifications_user_id_foreign (user_id),
    KEY notifications_repair_order_id_foreign (repair_order_id),
    CONSTRAINT notifications_user_id_foreign FOREIGN KEY (user_id)
        REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT notifications_repair_order_id_foreign FOREIGN KEY (repair_order_id)
        REFERENCES repair_orders (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =====================================================================
-- Application-level rules (section 5 of the v1.1 spec) — enforce in code:
--   1. Each shop has exactly one active shop_admin membership; enforce in a
--      transaction when a membership is created or promoted.
--   2. created_by_membership_id and technician_membership_id must belong to
--      the same shop as the repair order, and the technician must be active.
--   3. device_id must belong to the same shop_id as the repair order.
--   4. Never trust a membership id sent by the frontend: resolve and
--      authorize it on the backend.
--   5. A status change updates repair_orders.current_status and inserts a
--      status_history row in one transaction.
--   6. A review is allowed only for that customer's delivered order, once.
--   7. Guest tracking uses tracking_code; customer_id stays NULL until the
--      shop verifies and links an existing account.
--   8. Suspending a shop blocks staff writes but keeps guest tracking read-only.
-- =====================================================================
