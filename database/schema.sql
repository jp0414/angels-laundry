-- Angel's Laundry - Langkaan 1: the ten tables from the SRS data model (ERD).
-- Load it with  php scripts/setup-db.php  (or the phpMyAdmin Import tab, into an empty database named angel_laundry).
-- Times are DATETIME holding Manila time, because TIMESTAMP can silently reset to "now" on update.

CREATE TABLE StaffAccounts (
    staff_id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(60) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role VARCHAR(8) NOT NULL CHECK (role IN ('owner', 'staff')),
    is_active BOOLEAN NOT NULL DEFAULT 1,
    failed_attempts INT NOT NULL DEFAULT 0,
    locked_until DATETIME NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE Customers (
    customer_id INT AUTO_INCREMENT PRIMARY KEY,
    account_no CHAR(8) NOT NULL UNIQUE,
    customer_name VARCHAR(120) NOT NULL,
    contact_no CHAR(11) NOT NULL UNIQUE,
    failed_attempts INT NOT NULL DEFAULT 0,
    locked_until DATETIME NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Deleting a customer deletes their saved sign-ins.
CREATE TABLE CustomerSessions (
    token_hash CHAR(64) PRIMARY KEY,
    customer_id INT NOT NULL,
    last_used_at DATETIME NOT NULL,
    FOREIGN KEY (customer_id) REFERENCES Customers (customer_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- A NULL price means the owner has not set it yet.
CREATE TABLE PriceList (
    item_id INT AUTO_INCREMENT PRIMARY KEY,
    item_name VARCHAR(80) NOT NULL UNIQUE,
    item_kind VARCHAR(10) NOT NULL CHECK (item_kind IN ('service', 'extra')),
    applies_to VARCHAR(12) NOT NULL CHECK (applies_to IN ('full-service', 'self-service', 'both')),
    current_price DECIMAL(10,2) NULL,
    is_active BOOLEAN NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- One row per sale, full-service or self-service.
CREATE TABLE Sales (
    sale_id INT AUTO_INCREMENT PRIMARY KEY,
    received_at DATETIME NOT NULL,
    entered_at DATETIME NOT NULL,
    entered_late BOOLEAN NOT NULL DEFAULT 0,
    paper_order_or VARCHAR(40) NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Only full-service sales get an order. Deleting a customer keeps the order but clears the link.
CREATE TABLE FullServiceOrders (
    sale_id INT PRIMARY KEY,
    customer_id INT NULL,
    order_code VARCHAR(16) NOT NULL,
    promised_ready_at DATETIME NULL,
    INDEX (order_code),
    FOREIGN KEY (sale_id) REFERENCES Sales (sale_id),
    FOREIGN KEY (customer_id) REFERENCES Customers (customer_id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Every save, edit, cancel, correction or void of a sale adds a revision.
CREATE TABLE SaleRevisions (
    revision_id INT AUTO_INCREMENT PRIMARY KEY,
    sale_id INT NOT NULL,
    staff_id INT NOT NULL,
    revision_no INT NOT NULL,
    action VARCHAR(12) NOT NULL CHECK (action IN ('create', 'edit', 'cancel', 'correct', 'void')),
    effective_at DATETIME NOT NULL,
    reason TEXT NULL,
    FOREIGN KEY (sale_id) REFERENCES Sales (sale_id),
    FOREIGN KEY (staff_id) REFERENCES StaffAccounts (staff_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- The lines of one revision, with the price actually charged.
CREATE TABLE SaleItems (
    revision_id INT NOT NULL,
    item_id INT NOT NULL,
    quantity INT NOT NULL CHECK (quantity > 0),
    unit_price_charged DECIMAL(10,2) NOT NULL,
    PRIMARY KEY (revision_id, item_id),
    FOREIGN KEY (revision_id) REFERENCES SaleRevisions (revision_id),
    FOREIGN KEY (item_id) REFERENCES PriceList (item_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Money in and out. A payment needs an OR number, a refund does not.
CREATE TABLE Payments (
    payment_id INT AUTO_INCREMENT PRIMARY KEY,
    revision_id INT NOT NULL,
    staff_id INT NOT NULL,
    payment_kind VARCHAR(12) NOT NULL CHECK (payment_kind IN ('payment', 'refund')),
    or_number VARCHAR(40) NULL,
    cash_amount DECIMAL(10,2) NOT NULL,
    gcash_amount DECIMAL(10,2) NOT NULL,
    gcash_reference VARCHAR(60) NULL,
    paid_at DATETIME NOT NULL,
    entered_at DATETIME NOT NULL,
    entered_late BOOLEAN NOT NULL DEFAULT 0,
    CHECK (cash_amount >= 0 AND gcash_amount >= 0),
    FOREIGN KEY (revision_id) REFERENCES SaleRevisions (revision_id),
    FOREIGN KEY (staff_id) REFERENCES StaffAccounts (staff_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- The latest row by changed_at is the order's current status.
CREATE TABLE OrderStatusHistory (
    status_id INT AUTO_INCREMENT PRIMARY KEY,
    sale_id INT NOT NULL,
    staff_id INT NOT NULL,
    status VARCHAR(20) NOT NULL CHECK (status IN ('In Progress', 'Ready for Pickup', 'Unclaimed', 'Claimed')),
    changed_at DATETIME NOT NULL,
    entered_at DATETIME NOT NULL,
    FOREIGN KEY (sale_id) REFERENCES FullServiceOrders (sale_id),
    FOREIGN KEY (staff_id) REFERENCES StaffAccounts (staff_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
