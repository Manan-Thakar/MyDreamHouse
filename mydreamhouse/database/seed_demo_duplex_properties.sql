-- MyDreamHouse demo property data: 6 societies with 10 duplex homes each.
-- Uses the existing property, individual_property, and constructs tables.
-- Links all six societies to the existing builder with the lowest b_id.
-- Safe to import more than once: existing seed societies and home numbers are skipped.
-- This file has not been executed. Review it before importing into phpMyAdmin.

USE mydreamhouse;
START TRANSACTION;

INSERT INTO property (p_name, p_type, address, area_sqft)
SELECT seed.p_name, 'Duplex', seed.address, seed.area_sqft
FROM (
    SELECT 'Bluebell Duplex Society' AS p_name, 'Gotri Road, Vadodara, Gujarat' AS address, 18500.00 AS area_sqft
    UNION ALL SELECT 'Riverstone Duplex Society', 'Prahlad Nagar, Ahmedabad, Gujarat', 22000.00
    UNION ALL SELECT 'Pearl Courtyard Duplex Society', 'Vesu, Surat, Gujarat', 17500.00
    UNION ALL SELECT 'Skyview Duplex Society', 'Vallabh Vidyanagar, Anand, Gujarat', 16800.00
    UNION ALL SELECT 'Maple Crest Duplex Society', 'Kalawad Road, Rajkot, Gujarat', 22800.00
    UNION ALL SELECT 'Lakeview Duplex Society', 'Raysan, Gandhinagar, Gujarat', 19200.00
) AS seed
LEFT JOIN property existing ON existing.p_name = seed.p_name AND existing.address = seed.address
WHERE existing.p_id IS NULL;

-- Bluebell Duplex Society: ten matching 3-bedroom duplex homes.
INSERT INTO individual_property
    (house_number, price, bedroom, hall, bathrooms, kitchens, status, area_sqft, furnished, p_id)
SELECT CONCAT('D-', LPAD(h.n, 2, '0')), 8500000.00, 3, 1, 3, 1,
       CASE WHEN h.n = 9 THEN 'Sold' WHEN h.n = 10 THEN 'Rented' ELSE 'Available' END,
       1850.00, 'Unfurnished', p.p_id
FROM property p
CROSS JOIN (SELECT 1 AS n UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4 UNION ALL SELECT 5
            UNION ALL SELECT 6 UNION ALL SELECT 7 UNION ALL SELECT 8 UNION ALL SELECT 9 UNION ALL SELECT 10) h
WHERE p.p_name = 'Bluebell Duplex Society' AND p.address = 'Gotri Road, Vadodara, Gujarat' AND p.p_type = 'Duplex'
  AND NOT EXISTS (SELECT 1 FROM individual_property i WHERE i.p_id = p.p_id AND i.house_number = CONCAT('D-', LPAD(h.n, 2, '0')));

-- Riverstone Duplex Society: ten matching 4-bedroom duplex homes.
INSERT INTO individual_property
    (house_number, price, bedroom, hall, bathrooms, kitchens, status, area_sqft, furnished, p_id)
SELECT CONCAT('D-', LPAD(h.n, 2, '0')), 11200000.00, 4, 1, 4, 1,
       CASE WHEN h.n = 9 THEN 'Sold' WHEN h.n = 10 THEN 'Rented' ELSE 'Available' END,
       2200.00, 'Unfurnished', p.p_id
FROM property p
CROSS JOIN (SELECT 1 AS n UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4 UNION ALL SELECT 5
            UNION ALL SELECT 6 UNION ALL SELECT 7 UNION ALL SELECT 8 UNION ALL SELECT 9 UNION ALL SELECT 10) h
WHERE p.p_name = 'Riverstone Duplex Society' AND p.address = 'Prahlad Nagar, Ahmedabad, Gujarat' AND p.p_type = 'Duplex'
  AND NOT EXISTS (SELECT 1 FROM individual_property i WHERE i.p_id = p.p_id AND i.house_number = CONCAT('D-', LPAD(h.n, 2, '0')));

-- Pearl Courtyard Duplex Society: ten matching 3-bedroom duplex homes.
INSERT INTO individual_property
    (house_number, price, bedroom, hall, bathrooms, kitchens, status, area_sqft, furnished, p_id)
SELECT CONCAT('D-', LPAD(h.n, 2, '0')), 7800000.00, 3, 1, 3, 1,
       CASE WHEN h.n = 9 THEN 'Sold' WHEN h.n = 10 THEN 'Rented' ELSE 'Available' END,
       1750.00, 'Unfurnished', p.p_id
FROM property p
CROSS JOIN (SELECT 1 AS n UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4 UNION ALL SELECT 5
            UNION ALL SELECT 6 UNION ALL SELECT 7 UNION ALL SELECT 8 UNION ALL SELECT 9 UNION ALL SELECT 10) h
WHERE p.p_name = 'Pearl Courtyard Duplex Society' AND p.address = 'Vesu, Surat, Gujarat' AND p.p_type = 'Duplex'
  AND NOT EXISTS (SELECT 1 FROM individual_property i WHERE i.p_id = p.p_id AND i.house_number = CONCAT('D-', LPAD(h.n, 2, '0')));

-- Skyview Duplex Society: ten matching 3-bedroom duplex homes.
INSERT INTO individual_property
    (house_number, price, bedroom, hall, bathrooms, kitchens, status, area_sqft, furnished, p_id)
SELECT CONCAT('D-', LPAD(h.n, 2, '0')), 7200000.00, 3, 1, 3, 1,
       CASE WHEN h.n = 9 THEN 'Sold' WHEN h.n = 10 THEN 'Rented' ELSE 'Available' END,
       1680.00, 'Unfurnished', p.p_id
FROM property p
CROSS JOIN (SELECT 1 AS n UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4 UNION ALL SELECT 5
            UNION ALL SELECT 6 UNION ALL SELECT 7 UNION ALL SELECT 8 UNION ALL SELECT 9 UNION ALL SELECT 10) h
WHERE p.p_name = 'Skyview Duplex Society' AND p.address = 'Vallabh Vidyanagar, Anand, Gujarat' AND p.p_type = 'Duplex'
  AND NOT EXISTS (SELECT 1 FROM individual_property i WHERE i.p_id = p.p_id AND i.house_number = CONCAT('D-', LPAD(h.n, 2, '0')));

-- Maple Crest Duplex Society: ten matching 4-bedroom duplex homes.
INSERT INTO individual_property
    (house_number, price, bedroom, hall, bathrooms, kitchens, status, area_sqft, furnished, p_id)
SELECT CONCAT('D-', LPAD(h.n, 2, '0')), 12500000.00, 4, 1, 4, 1,
       CASE WHEN h.n = 9 THEN 'Sold' WHEN h.n = 10 THEN 'Rented' ELSE 'Available' END,
       2280.00, 'Unfurnished', p.p_id
FROM property p
CROSS JOIN (SELECT 1 AS n UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4 UNION ALL SELECT 5
            UNION ALL SELECT 6 UNION ALL SELECT 7 UNION ALL SELECT 8 UNION ALL SELECT 9 UNION ALL SELECT 10) h
WHERE p.p_name = 'Maple Crest Duplex Society' AND p.address = 'Kalawad Road, Rajkot, Gujarat' AND p.p_type = 'Duplex'
  AND NOT EXISTS (SELECT 1 FROM individual_property i WHERE i.p_id = p.p_id AND i.house_number = CONCAT('D-', LPAD(h.n, 2, '0')));

-- Lakeview Duplex Society: ten matching 3-bedroom duplex homes.
INSERT INTO individual_property
    (house_number, price, bedroom, hall, bathrooms, kitchens, status, area_sqft, furnished, p_id)
SELECT CONCAT('D-', LPAD(h.n, 2, '0')), 9400000.00, 3, 1, 3, 1,
       CASE WHEN h.n = 9 THEN 'Sold' WHEN h.n = 10 THEN 'Rented' ELSE 'Available' END,
       1920.00, 'Unfurnished', p.p_id
FROM property p
CROSS JOIN (SELECT 1 AS n UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4 UNION ALL SELECT 5
            UNION ALL SELECT 6 UNION ALL SELECT 7 UNION ALL SELECT 8 UNION ALL SELECT 9 UNION ALL SELECT 10) h
WHERE p.p_name = 'Lakeview Duplex Society' AND p.address = 'Raysan, Gandhinagar, Gujarat' AND p.p_type = 'Duplex'
  AND NOT EXISTS (SELECT 1 FROM individual_property i WHERE i.p_id = p.p_id AND i.house_number = CONCAT('D-', LPAD(h.n, 2, '0')));

-- Give the seeded societies to the first existing builder without creating a builder record.
INSERT INTO constructs (b_id, p_id)
SELECT b.b_id, p.p_id
FROM builder b
CROSS JOIN property p
WHERE b.b_id = (SELECT MIN(b_id) FROM builder)
  AND p.p_type = 'Duplex'
  AND p.p_name IN (
      'Bluebell Duplex Society', 'Riverstone Duplex Society', 'Pearl Courtyard Duplex Society',
      'Skyview Duplex Society', 'Maple Crest Duplex Society', 'Lakeview Duplex Society'
  )
  AND NOT EXISTS (SELECT 1 FROM constructs c WHERE c.b_id = b.b_id AND c.p_id = p.p_id);

COMMIT;

-- Expected result on a fresh database: 6 property rows and 60 individual_property rows.
-- No builder or agency account and no photo record is created by this seed file.
-- If a builder exists, six constructs rows link that builder to the seeded societies.
