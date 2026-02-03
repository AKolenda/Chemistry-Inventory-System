-- Add new triggers
DELIMITER //

-- Drop existing triggers first
DROP TRIGGER IF EXISTS after_location_insert//
DROP TRIGGER IF EXISTS after_location_update//
DROP TRIGGER IF EXISTS before_location_delete//
DROP TRIGGER IF EXISTS before_reconciliation_insert//
DROP TRIGGER IF EXISTS after_missing_insert//
DROP TRIGGER IF EXISTS after_reconciliation_start//
DROP TRIGGER IF EXISTS after_user_update//
DROP TRIGGER IF EXISTS before_user_delete//

-- Create trigger for logging new location insertions
CREATE TRIGGER after_location_insert
AFTER INSERT ON locations
FOR EACH ROW
BEGIN
    INSERT INTO logs (
        location_id,
        action,
        details,
        user_id
    )
    VALUES (
        NEW.id,
        'location_added',
        CONCAT('New location created - Lab: ', NEW.lab_space, 
               ', Room: ', NEW.room,
               ', Cabinet: ', NEW.cabinet,
               ', Shelf: ', NEW.shelf),
        @current_user_id
    );
END//

-- Create trigger for logging location updates
CREATE TRIGGER after_location_update
AFTER UPDATE ON locations
FOR EACH ROW
BEGIN
    INSERT INTO logs (
        location_id,
        action,
        details,
        user_id
    )
    VALUES (
        NEW.id,
        'location_modified',
        CONCAT('Location modified from (Lab: ', OLD.lab_space,
               ', Room: ', OLD.room,
               ', Cabinet: ', OLD.cabinet,
               ', Shelf: ', OLD.shelf,
               ') to (Lab: ', NEW.lab_space,
               ', Room: ', NEW.room,
               ', Cabinet: ', NEW.cabinet,
               ', Shelf: ', NEW.shelf, ')'),
        @current_user_id
    );
END//

-- Create trigger for logging location deletions
CREATE TRIGGER before_location_delete
BEFORE DELETE ON locations
FOR EACH ROW
BEGIN
    INSERT INTO logs (
        location_id,
        action,
        details,
        user_id
    )
    VALUES (
        OLD.id,
        'location_deleted',
        CONCAT('Location deleted - Lab: ', OLD.lab_space,
               ', Room: ', OLD.room,
               ', Cabinet: ', OLD.cabinet,
               ', Shelf: ', OLD.shelf),
        @current_user_id
    );
END//

CREATE TRIGGER before_reconciliation_insert
BEFORE INSERT ON reconciliation
FOR EACH ROW
BEGIN
    SET NEW.reconciliation_date = NOW();
END//

CREATE TRIGGER after_missing_insert
AFTER INSERT ON missing
FOR EACH ROW
BEGIN
    INSERT INTO logs (chemical_name, action, details, user_id, log_date)
    VALUES (
        NEW.chemical_name,
        'MARKED_MISSING',
        CONCAT(NEW.quantity_missing, ' units marked missing for barcode ', NEW.barcode),
        @current_user_id,
        NOW()
    );
END//

CREATE TRIGGER after_reconciliation_start
AFTER INSERT ON reconciliation
FOR EACH ROW
BEGIN
    INSERT INTO logs (action, details, user_id, log_date)
    VALUES (
        'RECONCILIATION_STARTED',
        CONCAT('Started reconciliation for lab ', NEW.lab),
        @current_user_id,
        NOW()
    );
END//

-- Create trigger for logging user account updates (including password changes)
CREATE TRIGGER after_user_update
AFTER UPDATE ON users
FOR EACH ROW
BEGIN
    -- Only log if the current user is different from the user being modified
    -- This means someone is modifying another user's account
    IF @current_user_id != NEW.id THEN
        INSERT INTO logs (
            action,
            details,
            user_id,
            log_date
        )
        VALUES (
            'USER_MODIFIED',
            CONCAT('User account for ', NEW.username, ' was modified by another user'),
            @current_user_id,
            NOW()
        );
    END IF;
    
    -- Specifically log if password was changed
    IF NEW.password != OLD.password THEN
        INSERT INTO logs (
            action,
            details,
            user_id,
            log_date
        )
        VALUES (
            'PASSWORD_CHANGED',
            CONCAT('Password changed for user ', NEW.username),
            @current_user_id,
            NOW()
        );
    END IF;
    
    -- Log if admin level was changed
    IF NEW.adminLevel != OLD.adminLevel THEN
        INSERT INTO logs (
            action,
            details,
            user_id,
            log_date
        )
        VALUES (
            'ADMIN_LEVEL_CHANGED',
            CONCAT('Admin level changed for user ', NEW.username, ' from ', OLD.adminLevel, ' to ', NEW.adminLevel),
            @current_user_id,
            NOW()
        );
    END IF;
END//

-- Create trigger for logging user account deletions
CREATE TRIGGER before_user_delete
BEFORE DELETE ON users
FOR EACH ROW
BEGIN
    -- Log when a user account is deleted
    INSERT INTO logs (
        action,
        details,
        user_id,
        log_date
    )
    VALUES (
        'USER_DELETED',
        CONCAT('User account for ', OLD.username, ' was deleted'),
        @current_user_id,
        NOW()
    );
END//

DELIMITER ;