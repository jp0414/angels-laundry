-- The branch's prices. Item ids 1-16 follow this order; ids 1-11 keep their places because config/shop.php
-- keys each service's inclusions by item id.
-- Ids 1-8 are the posted rates on the shop's rate board. The rest come from the shop's staff (2026-12-09):
-- - a comforter costs what its service costs, so there are two: Comforter (Regular) and Comforter (Premium);
-- - Fold is a self-service add-on at 30.00, since full service already includes folding;
-- - Ariel 15.00, Downy 10.00, Bleach 10.00 and Add Dry (10 mins) 20.00 are add-ons;
-- - a full-service customer who brings their own detergent or fabcon pays 15.00 or 10.00 less a load:
--   Own detergent and Own fabcon are extras with negative prices, counted up to the order's loads.
-- Since 2026-12-10, the five add-ons, Add Spin, Ariel, Downy, Add Dry and Bleach, are for both
-- kinds of sale. Add Spin and Add Dry are extras, so they don't count as loads. Fold stays self-service.
-- A database built before then runs database/update-2026-12-10-add-ons.sql once.
INSERT INTO PriceList (item_name, item_kind, applies_to, current_price, is_active) VALUES
('Regular Full Service', 'service', 'full-service', 200.00, 1),
('Premium Full Service', 'service', 'full-service', 220.00, 1),
('Comforter (Regular)', 'service', 'full-service', 200.00, 1),
('Regular Wash', 'service', 'self-service', 60.00, 1),
('Premium Wash', 'service', 'self-service', 70.00, 1),
('Add Spin', 'extra', 'both', 20.00, 1),
('Regular Dry', 'service', 'self-service', 85.00, 1),
('Heavy Dry', 'service', 'self-service', 95.00, 1),
('Fold', 'extra', 'self-service', 30.00, 1),
('Ariel (detergent)', 'extra', 'both', 15.00, 1),
('Downy (fabric conditioner)', 'extra', 'both', 10.00, 1),
('Comforter (Premium)', 'service', 'full-service', 220.00, 1),
('Add Dry', 'extra', 'both', 20.00, 1),
('Bleach', 'extra', 'both', 10.00, 1),
('Own detergent', 'extra', 'full-service', -15.00, 1),
('Own fabcon', 'extra', 'full-service', -10.00, 1);
