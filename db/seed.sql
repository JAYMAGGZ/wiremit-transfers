-- =========================================================
-- Wiremit transfers service: sample data
-- Dates are relative to NOW() so the queries always return
-- meaningful results, whenever the data is loaded.
-- =========================================================

-- ---------------------------------------------------------
-- Customers (4). Nyasha has never sent a transfer → query (c)
-- ---------------------------------------------------------
INSERT INTO customers (full_name, email) VALUES
  ('Tendai Moyo',   'tendai.moyo@example.com'),   -- id 1
  ('Rudo Chikore',  'rudo.chikore@example.com'),  -- id 2
  ('Farai Ncube',   'farai.ncube@example.com'),   -- id 3
  ('Nyasha Dube',   'nyasha.dube@example.com');   -- id 4: no transfers

-- ---------------------------------------------------------
-- Recipients (5). Each belongs to exactly one customer
-- ---------------------------------------------------------
INSERT INTO recipients (customer_id, full_name, phone) VALUES
  (1, 'Chipo Moyo',     '+263771000001'),  -- id 1, Tendai's
  (1, 'Tinashe Moyo',   '+263771000002'),  -- id 2, Tendai's
  (2, 'Blessing Chikore','+263772000003'), -- id 3, Rudo's
  (3, 'Sipho Ncube',    '+263773000004'),  -- id 4, Farai's
  (4, 'Tafadzwa Dube',  '+263774000005');  -- id 5, Nyasha's (saved but never used)

-- ---------------------------------------------------------
-- Transfers (12). Fee = 3% of amount, minimum 2.00; total = amount + fee
-- ---------------------------------------------------------
INSERT INTO transfers (customer_id, recipient_id, amount, fee, total, status, created_at) VALUES
  -- Tendai
  (1, 1,  100.00,  3.00,  103.00, 'PAID',      NOW() - INTERVAL '3 days'),
  (1, 2,   50.00,  2.00,   52.00, 'PENDING',   NOW() - INTERVAL '2 hours'),     -- (a) yes
  (1, 1, 1000.00, 30.00, 1030.00, 'PENDING',   NOW() - INTERVAL '5 hours'),     -- (a) yes
  (1, 2,   10.00,  2.00,   12.00, 'PENDING',   NOW() - INTERVAL '10 minutes'),  -- (a) NO: too recent
  -- Rudo
  (2, 3,  250.00,  7.50,  257.50, 'PAID',      NOW() - INTERVAL '1 day'),
  (2, 3,   75.00,  2.25,   77.25, 'FAILED',    NOW() - INTERVAL '6 hours'),
  (2, 3,  300.00,  9.00,  309.00, 'CANCELLED', NOW() - INTERVAL '2 days'),
  (2, 3,  400.00, 12.00,  412.00, 'PAID',      NOW() - INTERVAL '45 days'),     -- last month: NOT in (b)
  -- Farai
  (3, 4,  500.00, 15.00,  515.00, 'PAID',      NOW() - INTERVAL '2 days'),
  (3, 4,   66.67,  2.00,   68.67, 'PENDING',   NOW() - INTERVAL '3 hours'),     -- (a) yes; the tricky fee case
  (3, 4,  120.00,  3.60,  123.60, 'PAID',      NOW() - INTERVAL '40 days'),     -- last month: NOT in (b)
  (3, 4,  200.00,  6.00,  206.00, 'PAID',      NOW() - INTERVAL '4 hours');