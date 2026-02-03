DELIMITER //

DROP TRIGGER IF EXISTS log_chemical_deletion//
DROP TRIGGER IF EXISTS log_chemical_update//
DROP TRIGGER IF EXISTS log_location_deletion//
DROP TRIGGER IF EXISTS log_location_update//
DROP TRIGGER IF EXISTS after_chemical_insert//
DROP TRIGGER IF EXISTS after_chemical_update//
DROP TRIGGER IF EXISTS before_chemical_delete//

CREATE TRIGGER log_chemical_deletion
BEFORE DELETE ON chemicals
FOR EACH ROW
BEGIN
    INSERT INTO logs (chemical_id, cas_number, chemical_name, barcode, quantity, bottle_size, location_id, action, user_id)
    VALUES (OLD.id, OLD.cas_number, OLD.chemical_name, OLD.barcode, OLD.quantity, OLD.bottle_size, OLD.location_id, 'deleted', @current_user_id);
END//

CREATE TRIGGER log_chemical_update
AFTER UPDATE ON chemicals
FOR EACH ROW
BEGIN
    INSERT INTO logs (chemical_id, cas_number, chemical_name, barcode, quantity, bottle_size, location_id, action, user_id)
    VALUES (NEW.id, NEW.cas_number, NEW.chemical_name, NEW.barcode, NEW.quantity, NEW.bottle_size, NEW.location_id, 'modified', @current_user_id);
END//

CREATE TRIGGER log_location_deletion
BEFORE DELETE ON locations
FOR EACH ROW
BEGIN
    INSERT INTO logs (location_id, action, details, user_id)
    VALUES (OLD.id, 'location deleted', 
            CONCAT('Lab: ', OLD.lab_space, ', Room: ', OLD.room, ', Cabinet: ', OLD.cabinet), 
            @current_user_id);
END//

CREATE TRIGGER log_location_update
AFTER UPDATE ON locations
FOR EACH ROW
BEGIN
    INSERT INTO logs (location_id, action, details, user_id)
    VALUES (NEW.id, 'location modified',
            CONCAT('Changed from: Lab:', OLD.lab_space, ', Room:', OLD.room, ', Cabinet:', OLD.cabinet,
                   ' to: Lab:', NEW.lab_space, ', Room:', NEW.room, ', Cabinet:', NEW.cabinet),
            @current_user_id);
END//

CREATE TRIGGER after_chemical_insert
AFTER INSERT ON chemicals
FOR EACH ROW
BEGIN
    INSERT INTO logs (
        chemical_id,
        chemical_name,
        cas_number,
        barcode,
        quantity,
        quantity_unit,
        bottle_size,
        bottle_size_unit,
        location_id,
        action,
        user_id
    )
    VALUES (
        NEW.id,
        NEW.chemical_name,
        NEW.cas_number,
        NEW.barcode,
        NEW.quantity,
        NEW.quantity_unit,
        NEW.bottle_size,
        NEW.bottle_size_unit,
        NEW.location_id,
        'added',
        @current_user_id
    );
END//

CREATE TRIGGER after_chemical_update
AFTER UPDATE ON chemicals
FOR EACH ROW
BEGIN
    INSERT INTO logs (
        chemical_id,
        chemical_name,
        cas_number,
        barcode,
        quantity,
        quantity_unit,
        bottle_size,
        bottle_size_unit,
        location_id,
        action,
        user_id
    )
    VALUES (
        NEW.id,
        NEW.chemical_name,
        NEW.cas_number,
        NEW.barcode,
        NEW.quantity,
        NEW.quantity_unit,
        NEW.bottle_size,
        NEW.bottle_size_unit,
        NEW.location_id,
        'modified',
        @current_user_id
    );
END//

CREATE TRIGGER before_chemical_delete
BEFORE DELETE ON chemicals
FOR EACH ROW
BEGIN
    INSERT INTO logs (
        chemical_id,
        chemical_name,
        cas_number,
        barcode,
        quantity,
        quantity_unit,
        bottle_size,
        bottle_size_unit,
        location_id,
        action,
        user_id
    )
    VALUES (
        OLD.id,
        OLD.chemical_name,
        OLD.cas_number,
        OLD.barcode,
        OLD.quantity,
        OLD.quantity_unit,
        OLD.bottle_size,
        OLD.bottle_size_unit,
        OLD.location_id,
        'deleted',
        @current_user_id
    );
END//

DELIMITER ;


