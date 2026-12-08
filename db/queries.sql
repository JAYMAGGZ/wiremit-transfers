-- =========================================================
-- Wiremit transfers service: reporting queries
-- =========================================================

-- ---------------------------------------------------------
-- (a) PENDING transfers older than 1 hour,
--     with customer and recipient names
-- ---------------------------------------------------------
SELECT
    t.id,
    c.full_name  AS customer_name,
    r.full_name  AS recipient_name,
    t.amount,
    t.fee,
    t.total,
    t.created_at,
    NOW() - t.created_at AS pending_for
FROM transfers t
JOIN customers  c ON c.id = t.customer_id
JOIN recipients r ON r.id = t.recipient_id
WHERE t.status = 'PENDING'
  AND t.created_at < NOW() - INTERVAL '1 hour'
ORDER BY t.created_at ASC;

-- ---------------------------------------------------------
-- (b) Total amount and total fees per customer for this month,
--     highest total amount first.
--     Assumption: FAILED and CANCELLED transfers are excluded
--     because no money moved.
-- ---------------------------------------------------------
SELECT
    c.id,
    c.full_name,
    COUNT(t.id)    AS transfer_count,
    SUM(t.amount)  AS total_amount,
    SUM(t.fee)     AS total_fees
FROM transfers t
JOIN customers c ON c.id = t.customer_id
WHERE t.created_at >= date_trunc('month', NOW())
  AND t.status IN ('PENDING', 'PAID')
GROUP BY c.id, c.full_name
ORDER BY total_amount DESC;

-- ---------------------------------------------------------
-- (c) Customers who have never sent a transfer
-- ---------------------------------------------------------
SELECT
    c.id,
    c.full_name,
    c.email,
    c.created_at
FROM customers c
WHERE NOT EXISTS (
    SELECT 1
    FROM transfers t
    WHERE t.customer_id = c.id
)
ORDER BY c.id;
