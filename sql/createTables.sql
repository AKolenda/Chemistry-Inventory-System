-- Set timezone to America/Edmonton
SET time_zone = 'America/Edmonton';

use docker;

-- Drop tables in correct order (child tables first)
DROP TABLE IF EXISTS chemical_whmis;

DROP TABLE IF EXISTS chemical_history;

DROP TABLE IF EXISTS missing;

DROP TABLE IF EXISTS logs;

DROP TABLE IF EXISTS reconciliation;

DROP TABLE IF EXISTS reconciliation_sessions;

DROP TABLE IF EXISTS chemicals;

DROP TABLE IF EXISTS whmis_hazards;

DROP TABLE IF EXISTS measurement_units;

DROP TABLE IF EXISTS locations;

DROP TABLE IF EXISTS users;

-- Create users table
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(255) NOT NULL,
    password VARCHAR(255) NOT NULL,
    adminLevel INT NOT NULL DEFAULT 0
);

CREATE TABLE locations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    lab_space VARCHAR(255) NOT NULL,
    room VARCHAR(255) NOT NULL,
    shelf VARCHAR(255),
    cabinet VARCHAR(255)
);

-- Create measurement units table
CREATE TABLE measurement_units (
    id INT AUTO_INCREMENT PRIMARY KEY,
    unit_name VARCHAR(10) NOT NULL,
    unit_type ENUM('mass', 'volume') NOT NULL,
    UNIQUE KEY (unit_name)
);

-- Insert standard units
INSERT INTO
    measurement_units (unit_name, unit_type)
VALUES
    -- Mass units
    ('mg', 'mass'),
    ('g', 'mass'),
    ('kg', 'mass'),
    ('lb', 'mass'),
    ('oz', 'mass'),
    -- Volume units
    ('ml', 'volume'),
    ('L', 'volume'),
    ('fl oz', 'volume');

-- Create WHMIS hazard categories table
CREATE TABLE whmis_hazards (
    id INT AUTO_INCREMENT PRIMARY KEY,
    hazard_code VARCHAR(20) NOT NULL,
    hazard_name VARCHAR(255) NOT NULL,
    hazard_description TEXT,
    hazard_symbol_path VARCHAR(255),
    UNIQUE KEY (hazard_code)
);

-- Insert standard WHMIS 2015 hazard categories
INSERT INTO
    whmis_hazards (
        hazard_code,
        hazard_name,
        hazard_description
    )
VALUES (
        'GHS01',
        'Explosive',
        'Explosive materials that may cause explosion under certain conditions'
    ),
    (
        'GHS02',
        'Flammable',
        'Flammable gases, aerosols, liquids, or solids'
    ),
    (
        'GHS03',
        'Oxidizer',
        'Materials that may cause or intensify fire or explosion'
    ),
    (
        'GHS04',
        'Compressed Gas',
        'Gases under pressure'
    ),
    (
        'GHS05',
        'Corrosive',
        'Causes severe skin burns and eye damage'
    ),
    (
        'GHS06',
        'Toxic',
        'Fatal or toxic if swallowed, inhaled, or in contact with skin'
    ),
    (
        'GHS07',
        'Harmful',
        'May cause respiratory irritation, drowsiness or dizziness, allergic skin reaction'
    ),
    (
        'GHS08',
        'Health Hazard',
        'May cause damage to organs, reproductive toxicity, or respiratory sensitization'
    ),
    (
        'GHS09',
        'Environmental Hazard',
        'Toxic to aquatic life with long lasting effects'
    );

CREATE TABLE chemicals (
    id INT AUTO_INCREMENT PRIMARY KEY,
    cas_number VARCHAR(255) NOT NULL,
    chemical_name VARCHAR(255) NOT NULL,
    barcode VARCHAR(255) NOT NULL,
    quantity DECIMAL(24, 8), -- Changed from DECIMAL(10,3)
    quantity_unit VARCHAR(10) NOT NULL DEFAULT 'g',
    bottle_size DECIMAL(24, 8), -- Changed from DECIMAL(10,3)
    bottle_size_unit VARCHAR(10) NOT NULL DEFAULT 'ml',
    sds_link VARCHAR(255),
    date_added TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    last_modified TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    location_id INT,
    FOREIGN KEY (location_id) REFERENCES locations (id),
    FOREIGN KEY (quantity_unit) REFERENCES measurement_units (unit_name),
    FOREIGN KEY (bottle_size_unit) REFERENCES measurement_units (unit_name)
);

-- Create junction table for chemicals and WHMIS hazards (many-to-many relationship)
CREATE TABLE chemical_whmis (
    id INT AUTO_INCREMENT PRIMARY KEY,
    chemical_id INT NOT NULL,
    whmis_hazard_id INT NOT NULL,
    FOREIGN KEY (chemical_id) REFERENCES chemicals (id) ON DELETE CASCADE,
    FOREIGN KEY (whmis_hazard_id) REFERENCES whmis_hazards (id) ON DELETE CASCADE,
    UNIQUE KEY (chemical_id, whmis_hazard_id)
);

CREATE TABLE reconciliation_sessions (
    id INT PRIMARY KEY AUTO_INCREMENT,
    lab VARCHAR(255) NOT NULL,
    started_by VARCHAR(255) NOT NULL,
    start_time DATETIME NOT NULL,
    status ENUM(
        'active',
        'completed',
        'cancelled'
    ) NOT NULL DEFAULT 'active',
    completed_time DATETIME NULL,
    completed_by VARCHAR(255) NULL
);

-- Remove the problematic index and create separate indexes
CREATE INDEX idx_reconciliation_lab_status ON reconciliation_sessions (lab, status);

CREATE INDEX idx_reconciliation_sessions_status ON reconciliation_sessions (status);

CREATE INDEX idx_reconciliation_sessions_date ON reconciliation_sessions (start_time);

-- Create trigger for reconciliation sessions
DELIMITER / /

CREATE TRIGGER before_reconciliation_session_insert
BEFORE INSERT ON reconciliation_sessions
FOR EACH ROW
BEGIN
    IF NEW.status = 'active' AND EXISTS (
        SELECT 1 FROM reconciliation_sessions 
        WHERE lab = NEW.lab 
        AND status = 'active'
    ) THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'An active reconciliation session already exists for this lab';
    END IF;
END//

DELIMITER;

CREATE TABLE reconciliation (
    id INT AUTO_INCREMENT PRIMARY KEY,
    cas_number VARCHAR(255),
    chemical_name VARCHAR(255) NOT NULL,
    barcode VARCHAR(255) NOT NULL,
    quantity DECIMAL(24, 8) NOT NULL, -- Changed from DECIMAL(10,5)
    quantity_unit VARCHAR(10) NOT NULL DEFAULT 'g',
    bottle_size DECIMAL(24, 8), -- Changed from DECIMAL(10,3)
    bottle_size_unit VARCHAR(10) NOT NULL DEFAULT 'ml',
    lab VARCHAR(255) NOT NULL,
    cabinet VARCHAR(255),
    reconciled_by VARCHAR(255) NOT NULL,
    reconciliation_date DATETIME NOT NULL,
    session_id INT,
    location_id INT, -- Added location_id column to handle duplicated barcodes in different shelves
    FOREIGN KEY (session_id) REFERENCES reconciliation_sessions (id) ON DELETE CASCADE,
    FOREIGN KEY (quantity_unit) REFERENCES measurement_units (unit_name),
    FOREIGN KEY (bottle_size_unit) REFERENCES measurement_units (unit_name),
    FOREIGN KEY (location_id) REFERENCES locations (id) ON DELETE SET NULL,
    UNIQUE KEY (
        barcode,
        session_id,
        location_id
    ) -- Updated unique constraint to include location_id
);

CREATE TABLE logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    chemical_id INT,
    cas_number VARCHAR(255),
    chemical_name VARCHAR(255),
    barcode VARCHAR(255),
    quantity DECIMAL(24, 8), -- Changed from DECIMAL(10,3)
    quantity_unit VARCHAR(10) NOT NULL DEFAULT 'g',
    bottle_size DECIMAL(24, 8), -- Changed from DECIMAL(10,3)
    bottle_size_unit VARCHAR(10) NOT NULL DEFAULT 'ml',
    location_id INT,
    action VARCHAR(255),
    details TEXT,
    log_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    user_id INT,
    session_id INT,
    FOREIGN KEY (chemical_id) REFERENCES chemicals (id) ON DELETE SET NULL,
    FOREIGN KEY (location_id) REFERENCES locations (id) ON DELETE SET NULL,
    FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE SET NULL,
    FOREIGN KEY (session_id) REFERENCES reconciliation_sessions (id) ON DELETE SET NULL,
    FOREIGN KEY (quantity_unit) REFERENCES measurement_units (unit_name),
    FOREIGN KEY (bottle_size_unit) REFERENCES measurement_units (unit_name)
);

CREATE INDEX idx_reconciliation_session ON reconciliation (session_id);

CREATE TABLE missing (
    id INT AUTO_INCREMENT PRIMARY KEY,
    cas_number VARCHAR(255) NOT NULL,
    chemical_name VARCHAR(255) NOT NULL,
    barcode VARCHAR(255) NOT NULL,
    quantity_missing DECIMAL(24, 8), -- Changed from DECIMAL(10,3)
    quantity_unit VARCHAR(10) NOT NULL DEFAULT 'g',
    bottle_size DECIMAL(24, 8), -- Changed from DECIMAL(10,3)
    bottle_size_unit VARCHAR(10) NOT NULL DEFAULT 'ml',
    sds_link VARCHAR(255),
    location_id INT,
    date_added TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    last_modified TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    reported_by VARCHAR(255) NOT NULL,
    reported_date DATETIME NOT NULL,
    session_id INT,
    deletion_record BOOLEAN DEFAULT FALSE,
    FOREIGN KEY (location_id) REFERENCES locations (id) ON DELETE SET NULL,
    FOREIGN KEY (session_id) REFERENCES reconciliation_sessions (id) ON DELETE SET NULL,
    FOREIGN KEY (quantity_unit) REFERENCES measurement_units (unit_name),
    FOREIGN KEY (bottle_size_unit) REFERENCES measurement_units (unit_name)
);

-- Insert initial test data
INSERT INTO
    locations (
        lab_space,
        room,
        shelf,
        cabinet
    )
VALUES (
        'Lab A',
        'Room 101',
        'Shelf 1',
        'Cabinet A'
    ),
    (
        'Lab B',
        'Room 202',
        'Shelf 2',
        'Cabinet B'
    ),
    (
        'Lab B',
        'Room 202',
        'Shelf 3',
        'Cabinet B'
    ), -- Added new shelf
    (
        'Lab B',
        'Room 202',
        'Shelf 4',
        'Cabinet B'
    ), -- Added new shelf
    (
        'Lab B',
        'Room 202',
        'Shelf 5',
        'Cabinet B'
    );
-- Added new shelf

-- Insert initial test users
INSERT INTO
    users (
        username,
        password,
        adminLevel
    )
VALUES (
        'EMPLOYEE',
        '$2y$12$i6SLTQPx.KfZ7Hv23hHFzOHsKTmUavvOSdcRAUrucftEm9Zk.5vVq',
        1
    ),
    (
        'MANAGER',
        '$2y$12$h6i/NgNwY0uVgBcTw26mmeYYM0ZqtNK1rEA.xTG4kHvF3xKd7LV6e',
        2
    ),
    (
        'Andrija',
        '$2y$12$5rlhVvxT0grbEWA4/5epLOauXjvFcFI4WQhwtlxOcczyChA8PZGA6',
        3
    );

-- Insert sample chemicals
INSERT INTO
    chemicals (
        cas_number,
        chemical_name,
        barcode,
        quantity,
        quantity_unit,
        bottle_size,
        bottle_size_unit,
        location_id,
        sds_link
    )
VALUES (
        '50-00-0',
        'Formaldehyde',
        '1234567890123',
        10,
        'g',
        100,
        'ml',
        1,
        'https://example.com/sds/formaldehyde.pdf'
    ),
    (
        '64-17-5',
        'Ethanol',
        '1234567890124',
        20,
        'ml',
        500,
        'ml',
        1,
        'https://example.com/sds/ethanol.pdf'
    ),
    (
        '67-64-1',
        'Acetone',
        '1234567890001',
        15.5,
        'ml',
        500,
        'ml',
        1,
        'https://example.com/sds/acetone.pdf'
    ),
    (
        '67-56-1',
        'Methanol',
        '1234567890002',
        20.0,
        'ml',
        1000,
        'ml',
        1,
        'https://example.com/sds/methanol.pdf'
    ),
    (
        '64-17-5',
        'Ethanol',
        '1234567890003',
        25.0,
        'ml',
        1000,
        'ml',
        2,
        'https://example.com/sds/ethanol.pdf'
    ),
    (
        '7647-01-0',
        'Hydrochloric Acid',
        '1234567890004',
        10.0,
        'ml',
        500,
        'ml',
        2,
        'https://example.com/sds/hcl.pdf'
    ),
    (
        '7664-93-9',
        'Sulfuric Acid',
        '1234567890005',
        5.0,
        'ml',
        500,
        'ml',
        1,
        'https://example.com/sds/sulfuric.pdf'
    ),
    (
        '1310-73-2',
        'Sodium Hydroxide',
        '1234567890006',
        12.0,
        'g',
        500,
        'ml',
        2,
        'https://example.com/sds/naoh.pdf'
    ),
    (
        '7722-84-1',
        'Hydrogen Peroxide',
        '1234567890007',
        8.0,
        'ml',
        250,
        'ml',
        1,
        'https://example.com/sds/h2o2.pdf'
    ),
    (
        '67-66-3',
        'Chloroform',
        '1234567890008',
        6.0,
        'ml',
        250,
        'ml',
        2,
        'https://example.com/sds/chloroform.pdf'
    ),
    (
        '71-43-2',
        'Benzene',
        '1234567890009',
        4.0,
        'ml',
        250,
        'ml',
        1,
        'https://example.com/sds/benzene.pdf'
    ),
    (
        '141-78-6',
        'Ethyl Acetate',
        '1234567890010',
        18.0,
        'ml',
        500,
        'ml',
        2,
        'https://example.com/sds/ethylacetate.pdf'
    ),
    (
        '67-63-0',
        'Isopropyl Alcohol',
        '1234567890011',
        22.0,
        'ml',
        1000,
        'ml',
        1,
        'https://example.com/sds/ipa.pdf'
    ),
    (
        '108-88-3',
        'Toluene',
        '1234567890012',
        7.5,
        'ml',
        500,
        'ml',
        2,
        'https://example.com/sds/toluene.pdf'
    ),
    (
        '1336-21-6',
        'Ammonium Hydroxide',
        '1234567890013',
        9.0,
        'ml',
        500,
        'ml',
        1,
        'https://example.com/sds/nh4oh.pdf'
    ),
    (
        '7758-98-7',
        'Copper(II) Sulfate',
        '1234567890014',
        3.0,
        'g',
        250,
        'ml',
        2,
        'https://example.com/sds/cuso4.pdf'
    ),
    (
        '7447-40-7',
        'Potassium Chloride',
        '1234567890015',
        14.0,
        'g',
        500,
        'ml',
        1,
        'https://example.com/sds/kcl.pdf'
    ),
    (
        '7647-14-5',
        'Sodium Chloride',
        '1234567890016',
        25.0,
        'g',
        1000,
        'ml',
        2,
        'https://example.com/sds/nacl.pdf'
    ),
    (
        '110-54-3',
        'Hexane',
        '1234567890017',
        11.0,
        'ml',
        500,
        'ml',
        1,
        'https://example.com/sds/hexane.pdf'
    ),
    (
        '7664-38-2',
        'Phosphoric Acid',
        '1234567890018',
        6.5,
        'ml',
        250,
        'ml',
        2,
        'https://example.com/sds/h3po4.pdf'
    ),
    (
        '7761-88-8',
        'Silver Nitrate',
        '1234567890019',
        2.0,
        'g',
        100,
        'ml',
        1,
        'https://example.com/sds/agno3.pdf'
    ),
    (
        '7786-30-3',
        'Magnesium Chloride',
        '1234567890020',
        16.0,
        'g',
        500,
        'ml',
        2,
        'https://example.com/sds/mgcl2.pdf'
    ),
    (
        '75-05-8',
        'Acetonitrile',
        '1234567890021',
        13.0,
        'ml',
        500,
        'ml',
        1,
        'https://example.com/sds/acetonitrile.pdf'
    ),
    (
        '7440-09-7',
        'Potassium',
        '1234567890022',
        1.5,
        'g',
        100,
        'ml',
        2,
        'https://example.com/sds/k.pdf'
    ),
    (
        '7439-95-4',
        'Magnesium',
        '1234567890023',
        2.5,
        'g',
        100,
        'ml',
        1,
        'https://example.com/sds/mg.pdf'
    ),
    (
        '7439-89-6',
        'Iron',
        '1234567890024',
        4.0,
        'g',
        250,
        'ml',
        2,
        'https://example.com/sds/fe.pdf'
    ),
    (
        '7440-50-8',
        'Copper',
        '1234567890025',
        3.5,
        'g',
        250,
        'ml',
        1,
        'https://example.com/sds/cu.pdf'
    ),
    (
        '7440-66-6',
        'Zinc',
        '1234567890026',
        5.0,
        'g',
        250,
        'ml',
        2,
        'https://example.com/sds/zn.pdf'
    ),
    (
        '7440-22-4',
        'Silver',
        '1234567890027',
        1.0,
        'g',
        50,
        'ml',
        1,
        'https://example.com/sds/ag.pdf'
    ),
    (
        '7440-57-5',
        'Gold',
        '1234567890028',
        0.5,
        'g',
        25,
        'ml',
        2,
        'https://example.com/sds/au.pdf'
    ),
    (
        '7439-97-6',
        'Mercury',
        '1234567890029',
        2.0,
        'ml',
        100,
        'ml',
        1,
        'https://example.com/sds/hg.pdf'
    ),
    (
        '7440-43-9',
        'Cadmium',
        '1234567890030',
        1.5,
        'g',
        100,
        'ml',
        2,
        'https://example.com/sds/cd.pdf'
    ),
    (
        '50-00-0',
        'Formaldehyde',
        '1234567890031',
        10.0,
        'g',
        500,
        'ml',
        1,
        'https://example.com/sds/formaldehyde.pdf'
    ),
    (
        '64-19-7',
        'Acetic Acid',
        '1234567890032',
        15.0,
        'ml',
        500,
        'ml',
        2,
        'https://example.com/sds/aceticacid.pdf'
    ),
    (
        '7553-56-2',
        'Iodine',
        '1234567890033',
        3.0,
        'g',
        100,
        'ml',
        1,
        'https://example.com/sds/i2.pdf'
    ),
    (
        '7782-50-5',
        'Chlorine',
        '1234567890034',
        4.0,
        'ml',
        250,
        'ml',
        2,
        'https://example.com/sds/cl2.pdf'
    ),
    (
        '7726-95-6',
        'Bromine',
        '1234567890035',
        2.0,
        'ml',
        100,
        'ml',
        1,
        'https://example.com/sds/br2.pdf'
    ),
    (
        '124-38-9',
        'Carbon Dioxide',
        '1234567890036',
        50.0,
        'g',
        2000,
        'ml',
        2,
        'https://example.com/sds/co2.pdf'
    ),
    (
        '7727-37-9',
        'Nitrogen',
        '1234567890037',
        50.0,
        'g',
        2000,
        'ml',
        1,
        'https://example.com/sds/n2.pdf'
    ),
    (
        '7782-44-7',
        'Oxygen',
        '1234567890038',
        50.0,
        'g',
        2000,
        'ml',
        2,
        'https://example.com/sds/o2.pdf'
    ),
    (
        '7440-37-1',
        'Argon',
        '1234567890039',
        50.0,
        'g',
        2000,
        'ml',
        1,
        'https://example.com/sds/ar.pdf'
    ),
    (
        '7440-59-7',
        'Helium',
        '1234567890040',
        50.0,
        'g',
        2000,
        'ml',
        2,
        'https://example.com/sds/he.pdf'
    ),
    (
        '7664-41-7',
        'Ammonia',
        '1234567890041',
        5.0,
        'ml',
        250,
        'ml',
        1,
        'https://example.com/sds/nh3.pdf'
    ),
    (
        '7783-06-4',
        'Hydrogen Sulfide',
        '1234567890042',
        3.0,
        'ml',
        250,
        'ml',
        2,
        'https://example.com/sds/h2s.pdf'
    ),
    (
        '74-82-8',
        'Methane',
        '1234567890043',
        30.0,
        'g',
        1000,
        'ml',
        1,
        'https://example.com/sds/ch4.pdf'
    ),
    (
        '74-84-0',
        'Ethane',
        '1234567890044',
        30.0,
        'g',
        1000,
        'ml',
        2,
        'https://example.com/sds/c2h6.pdf'
    ),
    (
        '74-98-6',
        'Propane',
        '1234567890045',
        30.0,
        'g',
        1000,
        'ml',
        1,
        'https://example.com/sds/c3h8.pdf'
    ),
    (
        '106-97-8',
        'Butane',
        '1234567890046',
        30.0,
        'g',
        1000,
        'ml',
        2,
        'https://example.com/sds/c4h10.pdf'
    ),
    (
        '71-36-3',
        'n-Butanol',
        '1234567890047',
        20.0,
        'ml',
        1000,
        'ml',
        1,
        'https://example.com/sds/butanol.pdf'
    ),
    (
        '67-68-5',
        'Dimethyl Sulfoxide',
        '1234567890048',
        15.0,
        'ml',
        500,
        'ml',
        2,
        'https://example.com/sds/dmso.pdf'
    ),
    (
        '108-95-2',
        'Phenol',
        '1234567890049',
        8.0,
        'ml',
        250,
        'ml',
        1,
        'https://example.com/sds/phenol.pdf'
    ),
    (
        '7439-92-1',
        'Lead',
        '1234567890050',
        2.0,
        'g',
        100,
        'ml',
        2,
        'https://example.com/sds/pb.pdf'
    ),
    -- Additional chemicals for the new shelves
    -- Shelf 3 chemicals
    (
        '7440-31-5',
        'Tin',
        '1234567890051',
        3.0,
        'g',
        100,
        'ml',
        3,
        'https://example.com/sds/sn.pdf'
    ),
    (
        '7439-93-2',
        'Lithium',
        '1234567890052',
        1.0,
        'g',
        50,
        'ml',
        3,
        'https://example.com/sds/li.pdf'
    ),
    -- Shelf 4 chemicals
    (
        '7440-38-2',
        'Arsenic',
        '1234567890053',
        0.5,
        'g',
        25,
        'ml',
        4,
        'https://example.com/sds/as.pdf'
    ),
    -- Shelf 5 chemicals
    (
        '7782-49-2',
        'Selenium',
        '1234567890054',
        1.5,
        'g',
        50,
        'ml',
        5,
        'https://example.com/sds/se.pdf'
    ),
    (
        '7440-36-0',
        'Antimony',
        '1234567890055',
        2.0,
        'g',
        75,
        'ml',
        5,
        'https://example.com/sds/sb.pdf'
    ),
    -- Add duplicated barcodes across shelves to test reconciliation (simulating same chemical in different locations)
    (
        '7440-32-6',
        'Titanium',
        '123',
        10.0,
        'g',
        250,
        'ml',
        2,
        'https://example.com/sds/ti.pdf'
    ),
    (
        '7440-32-6',
        'Titanium',
        '123',
        5.0,
        'g',
        100,
        'ml',
        3,
        'https://example.com/sds/ti.pdf'
    ),
    (
        '7440-32-6',
        'Titanium',
        '123',
        2.5,
        'g',
        50,
        'ml',
        4,
        'https://example.com/sds/ti.pdf'
    );

-- Insert sample logs
INSERT INTO
    logs (
        chemical_id,
        cas_number,
        chemical_name,
        barcode,
        quantity,
        location_id,
        action,
        user_id
    )
VALUES (
        (
            SELECT id
            FROM chemicals
            WHERE
                chemical_name = 'Formaldehyde'
            LIMIT 1
        ),
        '50-00-0',
        'Formaldehyde',
        '1234567890123',
        10,
        1,
        'added item',
        1
    ),
    (
        (
            SELECT id
            FROM chemicals
            WHERE
                chemical_name = 'Ethanol'
            LIMIT 1
        ),
        '64-17-5',
        'Ethanol',
        '1234567890124',
        20,
        1,
        'deleted item',
        2
    );