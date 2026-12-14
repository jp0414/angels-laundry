-- 2026-12-10: the five add-ons (Add Spin, Ariel, Downy, Add Dry and Bleach) are for both kinds of sale.
-- Add Spin and Add Dry become extras, so they don't count as loads. Fold stays self-service.
-- Run it once on a database built before 2026-12-10. It changes only these five PriceList rows, so orders
-- keep their lines and prices, and a second run changes nothing.
UPDATE PriceList SET item_kind = 'extra', applies_to = 'both' WHERE item_id IN (6, 13);
UPDATE PriceList SET applies_to = 'both' WHERE item_id IN (10, 11, 14);
