-- Run this to verify units are set up correctly
SELECT * FROM measurement_units;

-- If units are missing, add them:
INSERT INTO measurement_units (unit_name, unit_type) VALUES
('mg', 'mass'),
('g', 'mass'),
('kg', 'mass'),
('ml', 'volume'),
('L', 'volume');
