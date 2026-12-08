-- =========================================================
-- Wiremit transfers service: database schema (PostgreSQL)
-- =========================================================

-- Drop in reverse dependency order so this script can be re-run safely
DROP TABLE IF EXISTS transfers;
DROP TABLE IF EXISTS recipients;
DROP TABLE IF EXISTS customers;

-- ---------------------------------------------------------
-- Customers: people who send money
-- ---------------------------------------------------------
CREATE TABLE customers (
    id          BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    full_name   VARCHAR(100) NOT NULL,
    email       VARCHAR(255) NOT NULL UNIQUE,
    created_at  TIMESTAMPTZ  NOT NULL DEFAULT NOW(),
    updated_at  TIMESTAMPTZ  NOT NULL DEFAULT NOW()
);

-- ---------------------------------------------------------
-- Recipients: saved people a customer sends money to
-- ---------------------------------------------------------
CREATE TABLE recipients (
    id           BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    customer_id  BIGINT       NOT NULL REFERENCES customers(id) ON DELETE CASCADE,
    full_name    VARCHAR(100) NOT NULL,
    phone        VARCHAR(20)  NOT NULL,
    created_at   TIMESTAMPTZ  NOT NULL DEFAULT NOW(),
    updated_at   TIMESTAMPTZ  NOT NULL DEFAULT NOW(),

    -- Lets transfers reference (recipient, owner) as a pair. See below.
    CONSTRAINT recipients_id_customer_unique UNIQUE (id, customer_id)
);

-- ---------------------------------------------------------
-- Transfers: money sent from a customer to their recipient
-- ---------------------------------------------------------
CREATE TABLE transfers (
    id            BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    customer_id   BIGINT        NOT NULL REFERENCES customers(id),
    recipient_id  BIGINT        NOT NULL,
    amount        NUMERIC(10,2) NOT NULL,
    fee           NUMERIC(10,2) NOT NULL,
    total         NUMERIC(10,2) NOT NULL,
    status        VARCHAR(10)   NOT NULL DEFAULT 'PENDING',
    created_at    TIMESTAMPTZ   NOT NULL DEFAULT NOW(),
    updated_at    TIMESTAMPTZ   NOT NULL DEFAULT NOW(),

    -- The recipient must belong to the same customer making the transfer
    CONSTRAINT transfers_recipient_belongs_to_customer
        FOREIGN KEY (recipient_id, customer_id)
        REFERENCES recipients (id, customer_id),

    -- Business rules, enforced by the database as the last line of defence
    CONSTRAINT transfers_amount_range     CHECK (amount BETWEEN 10 AND 1000),
    CONSTRAINT transfers_fee_minimum      CHECK (fee >= 2),
    CONSTRAINT transfers_total_matches    CHECK (total = amount + fee),
    CONSTRAINT transfers_status_valid     CHECK (status IN ('PENDING', 'PAID', 'FAILED', 'CANCELLED'))
);

-- ---------------------------------------------------------
-- Indexes for the queries the API and reports actually run
-- ---------------------------------------------------------
-- GET /customers/{id}/transfers: filter by customer, newest first
CREATE INDEX idx_transfers_customer_created ON transfers (customer_id, created_at DESC);

-- Query (a): PENDING transfers older than 1 hour
CREATE INDEX idx_transfers_status_created ON transfers (status, created_at);

-- Foreign key lookups on recipients
CREATE INDEX idx_recipients_customer ON recipients (customer_id);