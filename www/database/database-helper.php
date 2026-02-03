<?php




require "database-interface.php";
// Not sure if I have to reference here, but this class is follows standard database instantiation principles as outlined in lab05
// This class is the dataase helper to create queries and query the DB
// names are self-explanatory
class DatabaseHelper {
    private $db;

    public function __construct() {
        $configuration = require "database-defaults.php";
        $this->db = new DatabaseInterface($configuration);
    }

    // Another function to destruct just in case we forget
    public function __destruct() {
        $this->db->disconnect(); // calls the function below
    }


    //disconnects db
    public function disconnect_database() {
        $this->db->disconnect();
    }

    public function pull_all_labs() {
        $query = <<<QUERY
            SELECT *
            FROM locations
        QUERY;
        return $this->db->run($query, [])->fetchAll();
    }

    public function pull_all_chemicals() {
        $query = <<<QUERY
            SELECT 
                c.id as id,
                c.chemical_name,
                c.cas_number,
                c.barcode,
                c.quantity,
                c.quantity_unit,
                c.bottle_size,
                c.bottle_size_unit,
                c.sds_link,
                c.date_added,
                c.last_modified,
                l.id as location_id,
                l.lab_space,
                l.room,
                l.shelf,
                l.cabinet
            FROM chemicals c
            JOIN locations l on l.id = c.location_id
            ORDER BY c.date_added DESC
        QUERY;
        return $this->db->run($query, [])->fetchAll();
    }


    public function pull_chemicals_by_name_all_labs($chemicalName) {
        $query = <<<QUERY
            SELECT c.id, c.chemical_name, c.cas_number, c.barcode, 
                   c.quantity, c.bottle_size, l.room, l.cabinet
            FROM chemicals c
            JOIN locations l on l.id = c.location_id
            WHERE c.chemical_name LIKE :chemical_name
            ORDER BY c.date_added DESC
        QUERY;
        return $this->db->run($query, [':chemical_name' => '%' . $chemicalName . '%'])->fetchAll();
    }


    public function pull_chemicals_by_name_and_lab($chemicalName, $labId) {
        $query = <<<QUERY
            SELECT *
            FROM chemicals c
            JOIN locations l ON l.id = c.location_id
            WHERE c.chemical_name LIKE :chemical_name AND l.id = :labId
            ORDER BY c.date_added DESC
        QUERY;
        return $this->db->run($query, [':chemical_name' => '%' . $chemicalName . '%', ':labId' => $labId])->fetchAll();
    }

    public function pull_chemicals_by_barcode_all_labs($barCode) {
        $query = <<<QUERY
            SELECT *
            FROM chemicals c
            JOIN locations l ON l.id = c.location_id
            WHERE c.barcode LIKE :barcode 
            ORDER BY c.date_added DESC
        QUERY;
        return $this->db->run($query, [':barcode' => '%' . $barCode . '%'])->fetchAll();
    }

    public function pull_chemicals_by_barcode_and_lab_id($barCode, $labId) {
        $query = <<<QUERY
            SELECT *
            FROM chemicals c
            JOIN locations l ON l.id = c.location_id
            WHERE c.barcode LIKE :barcode AND l.id = :labId
            ORDER BY c.date_added DESC
        QUERY;
        return $this->db->run($query, [':barcode' => '%' . $barCode . '%', ':labId' => $labId])->fetchAll();
    }

    public function pull_chemicals_by_cas_and_lab($casNumber, $labId) {
        $query = <<<QUERY
            SELECT *
            FROM chemicals c
            JOIN locations l on l.id = c.location_id
            WHERE c.cas_number LIKE :casNumber AND l.id = :labId
            ORDER BY c.date_added DESC
        QUERY;
        return $this->db->run($query, [':casNumber' => "%$casNumber%", ':labId' => $labId])->fetchAll();
    }

    public function pull_chemicals_by_cas_and_all_labs($casNumber) {
        $query = <<<QUERY
            SELECT *
            FROM chemicals c
            JOIN locations l on l.id = c.location_id
            WHERE c.cas_number LIKE :casNumber
            ORDER BY c.date_added DESC
        QUERY;
        return $this->db->run($query, [':casNumber' => "%$casNumber%"])->fetchAll();
    }


    public function pull_chemical_data_by_id($chemicalId) {
        $query = <<<QUERY
            SELECT *
            FROM chemicals c
            JOIN locations l ON l.id = c.location_id
            WHERE c.id = :chemicalId
            ORDER BY c.date_added DESC
        QUERY;
        return $this->db->run($query, [':chemicalId' =>  $chemicalId])->fetch();
    }


    public function pull_chemicals_by_lab($lab) {
        $query = <<<QUERY
            SELECT *
            FROM chemicals c
            JOIN locations l ON l.id = c.location_id
            WHERE l.room = :lab
            ORDER BY c.date_added DESC
        QUERY;
        return $this->db->run($query, [':lab' => $lab])->fetchAll(PDO::FETCH_ASSOC);
    }

    // LAB QUERIES

    public function pull_lab_by_id($lab_id) {
        $query = <<<QUERY
            SELECT *
            FROM locations
            WHERE id = :lab_id
        QUERY;
        return $this->db->run($query, [':lab_id' => $lab_id])->fetch();
    }

    // USER QUERIES


    public function create_username_password($username, $hashedPassword, $adminLevel) { // function to insert more admins into db, not required ik
        $query = <<<QUERY
            INSERT INTO users (username, password, adminLevel)
            VALUES (:username, :password, :adminLevel)
        QUERY;
        return $this->db->run($query, [':username' => $username, ':password' => $hashedPassword, ':adminLevel' => $adminLevel]);
    }

    public function get_all_users() {
        $query = <<<QUERY
            SELECT id, username, adminLevel
            FROM users
        QUERY;
        return $this->db->run($query)->fetchAll();
    }


    public function pull_user_data($username) {
        $query = <<<QUERY
            SELECT *
            FROM users
            WHERE username = :username
        QUERY;

        return $this->db->run($query, [':username' => $username])->fetch();
    }


    public function pull_user_data_id($id) {
        $query = <<<QUERY
            SELECT *
            FROM users
            WHERE id = :id
        QUERY;

        return $this->db->run($query, [':id' => $id])->fetch();
    }


    public function delete_user($id) {
        $query = <<<QUERY
            DELETE FROM users
            WHERE id = :id
        QUERY;

        // Return true/false based on if rows were affected, not fetch()
        return $this->db->run($query, [':id' => $id])->rowCount() > 0;
    }

    public function update_user_data($id, $username, $password, $adminLevel) {
        $query = <<<QUERY
            UPDATE users
            SET username = :username, password = :password, adminLevel = :adminLevel
            WHERE id = :id
        QUERY;

        $params = [
            ':id' => $id,
            ':username' => $username,
            ':password' => $password,
            ':adminLevel' => $adminLevel
        ];

        return $this->db->run($query, $params);
    }




    // FUNCTIONS RELATED TO ADDING AND REMOVING ITEMS FROM THE DATABASE


    public function add_location($locationData) {
        // First check if location already exists
        $check_query = <<<QUERY
            SELECT id FROM locations 
            WHERE lab_space = :lab_space 
            AND room = :room 
            AND shelf = :shelf 
            AND cabinet = :cabinet
        QUERY;

        $result = $this->db->run($check_query, [
            ':lab_space' => $locationData['lab_space'],
            ':room' => $locationData['room'],
            ':shelf' => $locationData['shelf'],
            ':cabinet' => $locationData['cabinet']
        ])->fetch();

        if ($result) {
            return $result['id'];
        }

        // If location doesn't exist, create it
        $insert_query = <<<QUERY
            INSERT INTO locations (lab_space, room, shelf, cabinet)
            VALUES (:lab_space, :room, :shelf, :cabinet)
        QUERY;

        $this->db->run($insert_query, [
            ':lab_space' => $locationData['lab_space'],
            ':room' => $locationData['room'],
            ':shelf' => $locationData['shelf'],
            ':cabinet' => $locationData['cabinet']
        ]);

        return $this->get_last_insert_id();
    }

    public function add_chemical($chemicalData) {
        $query = <<<QUERY
            INSERT INTO chemicals (
                chemical_name, cas_number, barcode, 
                quantity, quantity_unit,
                bottle_size, bottle_size_unit,
                location_id, sds_link
            )
            VALUES (
                :chemical_name, :cas_number, :barcode, 
                :quantity, :quantity_unit,
                :bottle_size, :bottle_size_unit,
                :location_id, :sds_link
            )
        QUERY;

        $this->db->run($query, [
            ':chemical_name' => $chemicalData['chemical_name'],
            ':cas_number' => $chemicalData['cas_number'],
            ':barcode' => $chemicalData['barcode'],
            ':quantity' => $chemicalData['quantity'],
            ':quantity_unit' => $chemicalData['quantity_unit'],
            ':bottle_size' => $chemicalData['bottle_size'],
            ':bottle_size_unit' => $chemicalData['bottle_size_unit'],
            ':location_id' => $chemicalData['location_id'],
            ':sds_link' => $chemicalData['sds_link']
        ]);

        return $this->get_last_insert_id();
    }

    public function update_chemical($chemicalData, $locationData, $chemicalId) {
        $query = <<<QUERY
            UPDATE chemicals c
            JOIN locations l ON c.location_id = l.id
            SET 
                c.chemical_name = :chemical_name,
                c.cas_number = :cas_number,
                c.barcode = :barcode,
                c.quantity = :quantity,
                c.quantity_unit = :quantity_unit,
                c.bottle_size = :bottle_size,
                c.bottle_size_unit = :bottle_size_unit,
                c.sds_link = :sds_link,
                l.lab_space = :lab_space,
                l.room = :room,
                l.shelf = :shelf,
                l.cabinet = :cabinet
            WHERE c.id = :chemical_id
        QUERY;

        $this->db->run($query, [
            ':chemical_name' => $chemicalData['chemical_name'],
            ':cas_number' => $chemicalData['cas_number'],
            ':barcode' => $chemicalData['barcode'],
            ':quantity' => $chemicalData['quantity'],
            ':quantity_unit' => $chemicalData['quantity_unit'],
            ':bottle_size' => $chemicalData['bottle_size'],
            ':bottle_size_unit' => $chemicalData['bottle_size_unit'],
            ':sds_link' => $chemicalData['sds_link'],
            ':lab_space' => $locationData['lab_space'],
            ':room' => $locationData['room'],
            ':shelf' => $locationData['shelf'],
            ':cabinet' => $locationData['cabinet'],
            ':chemical_id' => $chemicalId
        ]);
    }

    /**
     * Updates chemical details without changing its location
     * @param array $chemicalData Array of chemical data fields
     * @param int $chemicalId Chemical ID to update
     * @param string $username Username performing the action
     * @return bool True on success, false on failure
     */
    public function update_chemical_details($chemicalData, $chemicalId, $username) {
        try {
            $this->db->dbconnection->beginTransaction();

            // Get user ID for trigger logging
            $user_query = <<<QUERY
            SELECT id FROM users WHERE username = :username
            QUERY;

            $user_result = $this->db->run($user_query, [':username' => $username])->fetch();

            if (!$user_result) {
                throw new Exception("User not found");
            }

            // Use the existing set_current_user_trigger method instead of direct SQL
            $this->set_current_user_trigger($user_result['id']);

            // Update chemical record - triggers will handle logging
            $updateSql = <<<QUERY
            UPDATE chemicals SET
                chemical_name = :chemical_name,
                cas_number = :cas_number,
                barcode = :barcode,
                quantity = :quantity,
                quantity_unit = :quantity_unit,
                bottle_size = :bottle_size,
                bottle_size_unit = :bottle_size_unit,
                sds_link = :sds_link,
                last_modified = NOW()
            WHERE id = :chemical_id
            QUERY;

            $this->db->run($updateSql, [
                ':chemical_name' => $chemicalData['chemical_name'],
                ':cas_number' => $chemicalData['cas_number'],
                ':barcode' => $chemicalData['barcode'],
                ':quantity' => $chemicalData['quantity'],
                ':quantity_unit' => $chemicalData['quantity_unit'],
                ':bottle_size' => $chemicalData['bottle_size'],
                ':bottle_size_unit' => $chemicalData['bottle_size_unit'],
                ':sds_link' => $chemicalData['sds_link'],
                ':chemical_id' => $chemicalId
            ]);

            $this->db->dbconnection->commit();
            return true;
        } catch (Exception $e) {
            $this->db->dbconnection->rollBack();
            error_log("Error updating chemical details: " . $e->getMessage());
            return false;
        }
    }

    public function log_chemical_modification($chemicalData, $locationData, $chemicalId, $user) {
        try {
            $this->db->dbconnection->beginTransaction();

            // First get the user ID
            $user_query = <<<QUERY
                SELECT id 
                FROM users 
                WHERE username = :username
            QUERY;

            $user_result = $this->db->run($user_query, [':username' => $user])->fetch(PDO::FETCH_ASSOC);

            if (!$user_result) {
                throw new Exception("User not found");
            }

            // Set the global variable for the trigger
            $set_user = <<<QUERY
                SET @current_user_id = :user_id
            QUERY;

            $this->db->run($set_user, [':user_id' => $user_result['id']]);

            // Now perform the update which will trigger the audit logging
            $this->update_chemical($chemicalData, $locationData, $chemicalId);

            $this->db->dbconnection->commit();
            return true;
        } catch (Exception $e) {
            $this->db->dbconnection->rollback();
            throw new Exception("Failed to log chemical modification: " . $e->getMessage());
        }
    }

    public function log_new_chemical($chemicalData, $locationData, $chemicalId, $user) {
        // First get the user ID
        $user_query = <<<QUERY
        SELECT id FROM users WHERE username = :username
        QUERY;
        $user_result = $this->db->run($user_query, [':username' => $user])->fetch(PDO::FETCH_ASSOC);


        $this->set_current_user_trigger($user_result['id']);

        // The insert will now automatically trigger the audit logging
        $query = <<<QUERY
        INSERT INTO logs (chemical_id, cas_number, chemical_name, barcode, quantity, location_id, action, user_id)
        VALUES (
            :chemical_id,
            :cas_number,
            :chemical_name,
            :barcode,
            :quantity,
            :location_id,
            'added',
            :user_id
        )
        QUERY;

        $this->db->run($query, [
            ':chemical_id' => $chemicalId,
            ':cas_number' => $chemicalData['cas_number'],
            ':chemical_name' => $chemicalData['chemical_name'],
            ':barcode' => $chemicalData['barcode'],
            ':quantity' => $chemicalData['quantity'],
            ':location_id' => $chemicalData['location_id'],
            ':user_id' => $user_result['id']
        ]);
    }

    // public function log_new_chemical($chemicalData, $locationData, $chemicalId, $user) {
    //     $query = <<<QUERY
    //         INSERT INTO logs (chemical_id, cas_number, chemical_name, barcode, quantity, location_id, action, user_id)
    //         VALUES (
    //             :chemical_id,
    //             :cas_number,
    //             :chemical_name,
    //             :barcode,
    //             :quantity,
    //             :location_id,
    //             'added',
    //             (SELECT id FROM users WHERE username = :username)
    //         )
    //     QUERY;

    //     $this->db->run($query, [
    //         ':chemical_id' => $chemicalId,
    //         ':cas_number' => $chemicalData['cas_number'],
    //         ':chemical_name' => $chemicalData['chemical_name'],
    //         ':barcode' => $chemicalData['barcode'],
    //         ':quantity' => $chemicalData['quantity'],
    //         ':location_id' => $chemicalData['location_id'],
    //         ':username' => $user
    //     ]);
    // }


    public function get_last_insert_id() {
        $query = <<<QUERY
            SELECT LAST_INSERT_ID()
        QUERY;
        return $this->db->run($query)->fetchColumn();
    }

    public function get_last_insert_id_reliable() {
        return $this->db->get_last_insert_id();
    }



    /**
     * Start Reconciliation: Copies data from `chemicals` to `reconciliation`.
     */

    public function start_reconciliation($lab_space, $user) {
        try {
            // Begin transaction
            $this->db->dbconnection->beginTransaction();

            // Clear any existing reconciliation for this lab space first
            $clear_query = <<<SQL
                DELETE FROM reconciliation 
                WHERE lab = :lab_space
            SQL;

            $this->db->run($clear_query, [':lab_space' => $lab_space]);

            // Copy chemicals to reconciliation table with explicit column mapping
            $insert_query = <<<SQL
                INSERT INTO reconciliation (
                    cas_number,
                    chemical_name,
                    barcode,
                    quantity,
                    bottle_size,
                    lab,
                    cabinet,
                    reconciled_by,
                    reconciliation_date
                )
                SELECT 
                    c.cas_number,
                    c.chemical_name,
                    c.barcode,
                    c.quantity,
                    c.bottle_size,
                    l.lab_space,
                    l.cabinet,
                    :user,
                    NOW()
                FROM chemicals c
                JOIN locations l ON c.location_id = l.id
                WHERE l.lab_space = :lab_space
            SQL;

            $result = $this->db->run($insert_query, [
                ':lab_space' => $lab_space,
                ':user' => $user
            ]);

            // Log the start of reconciliation
            $this->log_action(
                'start_reconciliation',
                "Started reconciliation for lab space: $lab_space",
                $user
            );

            $this->db->dbconnection->commit();

            // Return true only if rows were actually inserted
            return $result->rowCount() > 0;
        } catch (Exception $e) {
            $this->db->dbconnection->rollBack();
            error_log("Error starting reconciliation: " . $e->getMessage());
            throw $e;
        }
    }

    /**
     * End Reconciliation: Clears the `reconciliation` table for the selected lab.
     */
    public function end_reconciliation($lab) {
        if ($lab === "All") {
            $query = <<<QUERY
            DELETE FROM reconciliation
        QUERY;
            $parameters = [];
        } else {
            $query = <<<QUERY
            DELETE FROM reconciliation
            WHERE lab = :lab
        QUERY;
            $parameters = [':lab' => $lab];
        }

        error_log("Ending reconciliation for lab: $lab"); // Debugging
        error_log("Executing query: $query"); // Debugging
        error_log("With parameters: " . print_r($parameters, true)); // Debugging

        try {
            $result = $this->db->run($query, $parameters);
            $rows_affected = $result->rowCount();
            if ($rows_affected === 0) {
                error_log("No rows deleted for lab: $lab");
                return false; // Indicate failure
            }
            return true; // Indicate success
        } catch (PDOException $e) {
            error_log("Error during end_reconciliation: " . $e->getMessage());
            throw $e; // Rethrow the exception
        }
    }

    /**
     * Remove Item: Deletes an item from `reconciliation` and updates `chemicals`.
     */
    public function remove_item($barcode) {
        error_log("Removing item with barcode: $barcode"); // Debugging

        // Check if the item exists in `chemicals`
        $check_query = <<<QUERY
        SELECT quantity
        FROM chemicals
        WHERE barcode = :barcode
    QUERY;
        $item = $this->db->run($check_query, [':barcode' => $barcode])->fetch(PDO::FETCH_ASSOC);

        if (!$item || $item['quantity'] <= 0) {
            error_log("Item with barcode $barcode does not exist or has no quantity.");
            return false; // Indicate failure
        }

        // Remove from `reconciliation`
        $remove_query = <<<QUERY
        DELETE FROM reconciliation
        WHERE barcode = :barcode
    QUERY;
        $this->db->run($remove_query, [':barcode' => $barcode]);

        // Update `chemicals`
        $update_query = <<<QUERY
        UPDATE chemicals
        SET quantity = quantity - 1
        WHERE barcode = :barcode AND quantity > 0
    QUERY;
        $result = $this->db->run($update_query, [':barcode' => $barcode]);

        $rows_affected = $result->rowCount();
        if ($rows_affected === 0) {
            error_log("Failed to update quantity for barcode: $barcode");
            return false; // Indicate failure
        }

        return true; // Indicate success
    }

    /**
     * Mark Missing: Moves a specified quantity to the `missing` table and updates `chemicals`.
     */
    public function mark_missing($barcode, $quantity_missing, $user) {
        error_log("Marking missing for barcode: $barcode with quantity: $quantity_missing"); // Debugging

        // Check if the item exists in `chemicals`
        $check_query = <<<QUERY
        SELECT quantity
        FROM chemicals
        WHERE barcode = :barcode
    QUERY;
        $item = $this->db->run($check_query, [':barcode' => $barcode])->fetch(PDO::FETCH_ASSOC);

        if (!$item || $item['quantity'] < $quantity_missing) {
            error_log("Insufficient quantity for barcode $barcode or item does not exist.");
            return false; // Indicate failure
        }

        // Insert into `missing`
        $insert_query = <<<QUERY
        INSERT INTO missing (cas, name, barcode, quantity_missing, reported_by, reported_date)
        SELECT c.cas_number, c.chemical_name, c.barcode, :quantity_missing, :user, NOW()
        FROM chemicals c
        WHERE c.barcode = :barcode
    QUERY;
        $this->db->run($insert_query, [
            ':quantity_missing' => $quantity_missing,
            ':user' => $user,
            ':barcode' => $barcode
        ]);

        // Update `chemicals`
        $update_query = <<<QUERY
        UPDATE chemicals
        SET quantity = quantity - :quantity_missing
        WHERE barcode = :barcode
    QUERY;
        $result = $this->db->run($update_query, [
            ':quantity_missing' => $quantity_missing,
            ':barcode' => $barcode
        ]);

        $rows_affected = $result->rowCount();
        if ($rows_affected === 0) {
            error_log("Failed to update quantity for barcode: $barcode");
            return false; // Indicate failure
        }

        return true; // Indicate success
    }

    /**
     * Log Action: Inserts a log entry into the `logs` table.
     */
    public function log_action($action, $details, $username) {
        // Retrieve the user's ID from the users table
        $user_query = <<<QUERY
        SELECT id FROM users WHERE username = :username
    QUERY;
        $user_result = $this->db->run($user_query, [':username' => $username])->fetch(PDO::FETCH_ASSOC);

        if (!$user_result) {
            throw new Exception("User not found in the database.");
        }

        $user_id = $user_result['id'];

        // Insert the log entry
        $query = <<<QUERY
        INSERT INTO logs (action, details, user_id, log_date)
        VALUES (:action, :details, :user_id, NOW())
    QUERY;
        return $this->db->run($query, [
            ':action' => $action,
            ':details' => $details,
            ':user_id' => $user_id
        ]);
    }

    /**
     * Count Items in Reconciliation: Returns the number of items left in reconciliation for a specific lab.
     */
    public function count_reconciliation_items($lab) {
        $query = <<<QUERY
        SELECT COUNT(*) AS count
        FROM reconciliation
        WHERE lab = :lab
    QUERY;
        $result = $this->db->run($query, [':lab' => $lab])->fetch(PDO::FETCH_ASSOC);
        return $result['count'];
    }

    public function pull_logs($limit) {
        $query = <<<QUERY
            SELECT 
                l.log_date,
                l.action,
                l.chemical_name,
                l.cas_number,
                l.barcode,
                l.quantity,
                COALESCE(l.bottle_size, 0) as bottle_size,
                l.details,
                u.username,
                l.bottle_size_unit,
                l.quantity_unit,
                loc.room
            FROM logs l
            LEFT JOIN users u ON l.user_id = u.id
            LEFT JOIN locations loc ON l.location_id = loc.id
            ORDER BY l.log_date DESC
            LIMIT ?
        QUERY;

        // Using PDO parameter binding for LIMIT
        $statement = $this->db->dbconnection->prepare($query);
        $statement->bindValue(1, $limit, PDO::PARAM_INT);
        $statement->execute();
        return $statement->fetchAll();
    }

    public function set_current_user_trigger($user_id) {
        return $this->db->run("SET @current_user_id = :user_id", [':user_id' => $user_id]);
    }

    public function move_chemical($chemical_id, $new_location_id, $username) {
        try {
            $this->db->dbconnection->beginTransaction();
            $this->set_current_user_trigger($username);
            // Get user ID first
            $user_query = "SELECT id FROM users WHERE username = :username";
            $user_result = $this->db->run($user_query, [':username' => $username])->fetch();

            if (!$user_result) {
                throw new Exception("User not found");
            }

            // Set the user ID for triggers
            $this->set_current_user_trigger($user_result['id']);

            // Update chemical location
            $query = "UPDATE chemicals SET location_id = :new_location_id WHERE id = :chemical_id";
            $this->db->run($query, [
                ':new_location_id' => $new_location_id,
                ':chemical_id' => $chemical_id
            ]);

            $this->db->dbconnection->commit();
            return true;
        } catch (Exception $e) {
            $this->db->dbconnection->rollBack();
            error_log("Error moving chemical: " . $e->getMessage());
            return false;
        }
    }

    public function get_distinct_lab_spaces() {
        $query = <<<QUERY
            SELECT DISTINCT lab_space
            FROM locations
            ORDER BY lab_space
        QUERY;
        return $this->db->run($query)->fetchAll(PDO::FETCH_COLUMN);
    }

    public function get_rooms_by_lab_space($lab_space) {
        $query = "SELECT DISTINCT room FROM locations WHERE lab_space = :lab_space ORDER BY room";
        return $this->db->run($query, [':lab_space' => $lab_space])->fetchAll(PDO::FETCH_COLUMN);
    }

    public function get_location_suggestions($field, $value, $lab_space, $room) {
        $query = <<<QUERY
            SELECT DISTINCT $field
            FROM locations
            WHERE lab_space = :lab_space 
            AND room = :room
            AND $field LIKE :value
            ORDER BY $field
            LIMIT 15
        QUERY;

        return $this->db->run($query, [
            ':lab_space' => $lab_space,
            ':room' => $room,
            ':value' => $value . '%'
        ])->fetchAll(PDO::FETCH_COLUMN);
    }

    public function get_location_suggestions_edit_add($field, $value, $lab_space = null, $room = null) {
        // Validate field parameter
        $allowed_fields = ['lab_space', 'room', 'shelf', 'cabinet'];
        if (!in_array($field, $allowed_fields)) {
            return [];
        }

        // Start building the query
        $query = "SELECT DISTINCT $field FROM locations WHERE 1=1";
        $params = [];

        // Add conditional filters based on the field being searched
        switch ($field) {
            case 'cabinet':
                if (!empty($room)) {
                    $query .= " AND room = :room";
                    $params[':room'] = $room;
                }
                break;
            case 'shelf':
                if (!empty($room)) {
                    $query .= " AND room = :room";
                    $params[':room'] = $room;
                }
                if (!empty($lab_space)) {
                    $query .= " AND cabinet = :cabinet";
                    $params[':cabinet'] = $lab_space; // Using lab_space parameter for cabinet
                }
                break;
        }

        // Add LIKE condition for the searched field
        if (!empty($value)) {
            $query .= " AND $field LIKE :value";
            $params[':value'] = $value . '%';
        }

        // Add ordering and limit
        $query .= " ORDER BY $field LIMIT 15";

        return $this->db->run($query, $params)->fetchAll(PDO::FETCH_COLUMN);
    }

    public function get_available_locations($exclude_id) {
        $query = <<<QUERY
            SELECT id, lab_space, room, cabinet 
            FROM locations 
            WHERE id != :exclude_id
            ORDER BY lab_space, room, cabinet
        QUERY;

        return $this->db->run($query, [':exclude_id' => $exclude_id])->fetchAll(PDO::FETCH_ASSOC);
    }

    public function get_distinct_rooms() {
        $query = "SELECT DISTINCT room FROM locations ORDER BY room";
        return $this->db->run($query)->fetchAll(PDO::FETCH_COLUMN);
    }

    public function get_cabinets_for_room($room) {
        $query = "SELECT DISTINCT cabinet FROM locations WHERE room = :room ORDER BY cabinet";
        return $this->db->run($query, [':room' => $room])->fetchAll(PDO::FETCH_COLUMN);
    }

    public function get_shelves_for_cabinet($room, $cabinet) {
        $query = "SELECT DISTINCT shelf FROM locations WHERE room = :room AND cabinet = :cabinet ORDER BY shelf";
        return $this->db->run($query, [
            ':room' => $room,
            ':cabinet' => $cabinet
        ])->fetchAll(PDO::FETCH_COLUMN);
    }

    /*
        SQL DUMP AREA, JUST IN CASE IF THEY WANT TO MOVE INVENTORY SYSTEMS
    */


    /**
     * Get database server information
     * @return array Database server information
     */
    public function get_database_info() {
        return [
            'version' => $this->db->dbconnection->getAttribute(PDO::ATTR_SERVER_VERSION),
            'driver' => $this->db->dbconnection->getAttribute(PDO::ATTR_DRIVER_NAME),
            'client_version' => $this->db->dbconnection->getAttribute(PDO::ATTR_CLIENT_VERSION)
        ];
    }

    /**
     * Get database schema
     * @return array Array of table definitions and data
     */
    public function get_database_schema($tables) {
        $schema = [];
        foreach ($tables as $table) {
            // Get table creation SQL
            $stmt = $this->db->dbconnection->prepare("SHOW CREATE TABLE $table");
            $stmt->execute();
            $schema[$table]['create'] = $stmt->fetch(PDO::FETCH_ASSOC)['Create Table'];

            // Get table data
            $stmt = $this->db->dbconnection->prepare("SELECT * FROM $table");
            $stmt->execute();
            $schema[$table]['data'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
        }
        return $schema;
    }


    /**
     * Execute a raw query safely
     * @param string $query The SQL query to execute
     * @return PDOStatement The result of the query
     */
    public function execute_query($query) {
        return $this->db->dbconnection->query($query);
    }

    public function search_chemicals($term) {
        $query = <<<QUERY
            SELECT 
                c.id,
                c.chemical_name,
                c.cas_number,
                c.barcode,
                c.quantity,
                c.bottle_size,
                l.room,
                l.cabinet
            FROM chemicals c
            JOIN locations l ON c.location_id = l.id
            WHERE c.chemical_name LIKE :term 
               OR c.cas_number LIKE :term 
               OR c.barcode LIKE :term
            ORDER BY c.chemical_name
            LIMIT 20
        QUERY;

        return $this->db->run($query, [':term' => "%$term%"])->fetchAll(PDO::FETCH_ASSOC);
    }

    public function get_all_locations_with_counts() {
        $query = <<<QUERY
            SELECT l.*, COUNT(c.id) as chemical_count
            FROM locations l
            LEFT JOIN chemicals c ON l.id = c.location_id
            GROUP BY l.id
            ORDER BY l.lab_space, l.room, l.cabinet
        QUERY;
        return $this->db->run($query)->fetchAll();
    }

    public function update_or_merge_location($location_id, $locationData, $user) {
        try {
            // Check if another location exists with the same details
            $check_query = <<<QUERY
                SELECT id FROM locations 
                WHERE lab_space = :lab_space 
                AND room = :room 
                AND shelf = :shelf 
                AND cabinet = :cabinet
                AND id != :location_id
            QUERY;

            $existing = $this->db->run($check_query, [
                ':lab_space' => $locationData['lab_space'],
                ':room' => $locationData['room'],
                ':shelf' => $locationData['shelf'],
                ':cabinet' => $locationData['cabinet'],
                ':location_id' => $location_id
            ])->fetch();

            if ($existing) {
                // Log the merge operation
                $this->log_action(
                    'merge_location',
                    "Location ID {$location_id} merged into location ID {$existing['id']}. New details: " .
                        "Lab Space: {$locationData['lab_space']}, Room: {$locationData['room']}, " .
                        "Shelf: {$locationData['shelf']}, Cabinet: {$locationData['cabinet']}",
                    $user
                );

                // Merge locations by moving all chemicals
                $merge_query = "UPDATE chemicals SET location_id = :new_id WHERE location_id = :old_id";
                $this->db->run($merge_query, [
                    ':new_id' => $existing['id'],
                    ':old_id' => $location_id
                ]);

                // Delete the old location
                $delete_query = "DELETE FROM locations WHERE id = :id";
                $this->db->run($delete_query, [':id' => $location_id]);

                return [
                    'success' => true,
                    'message' => 'Locations merged successfully.'
                ];
            }

            // Get original location data for logging
            $original = $this->pull_lab_by_id($location_id);

            // Update the location
            $update_query = <<<QUERY
                UPDATE locations 
                SET lab_space = :lab_space,
                    room = :room,
                    shelf = :shelf,
                    cabinet = :cabinet
                WHERE id = :id
            QUERY;

            $this->db->run($update_query, [
                ':lab_space' => $locationData['lab_space'],
                ':room' => $locationData['room'],
                ':shelf' => $locationData['shelf'],
                ':cabinet' => $locationData['cabinet'],
                ':id' => $location_id
            ]);

            // Log the modification
            $this->log_action(
                'modify_location',
                "Location ID {$location_id} modified from " .
                    "(Lab: {$original['lab_space']}, Room: {$original['room']}, Shelf: {$original['shelf']}, Cabinet: {$original['cabinet']}) to " .
                    "(Lab: {$locationData['lab_space']}, Room: {$locationData['room']}, Shelf: {$locationData['shelf']}, Cabinet: {$locationData['cabinet']})",
                $user
            );

            return [
                'success' => true,
                'message' => 'Location updated successfully.'
            ];
        } catch (Exception $e) {
            error_log("Error in update_or_merge_location: " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Error updating location: ' . $e->getMessage()
            ];
        }
    }

    public function handle_location_deletion($location_id, $delete_action, $user, $new_location_id = null) {
        try {
            // Get location details for logging before deletion
            $location = $this->pull_lab_by_id($location_id);

            if ($delete_action === 'move' && $new_location_id) {
                // Log the move operation
                $this->log_action(
                    'move_chemicals',
                    "Chemicals moved from location ID {$location_id} " .
                        "(Lab: {$location['lab_space']}, Room: {$location['room']}) to location ID {$new_location_id}",
                    $user
                );

                // Move chemicals to new location
                $move_query = "UPDATE chemicals SET location_id = :new_id WHERE location_id = :old_id";
                $this->db->run($move_query, [
                    ':new_id' => $new_location_id,
                    ':old_id' => $location_id
                ]);
            } elseif ($delete_action === 'delete') {
                // Log deletion of chemicals
                $this->log_action(
                    'delete_location_chemicals',
                    "All chemicals deleted from location ID {$location_id} " .
                        "(Lab: {$location['lab_space']}, Room: {$location['room']}, Shelf: {$location['shelf']}, Cabinet: {$location['cabinet']})",
                    $user
                );

                // Delete chemicals
                $delete_chemicals = "DELETE FROM chemicals WHERE location_id = :location_id";
                $this->db->run($delete_chemicals, [':location_id' => $location_id]);
            }

            // Delete the location
            $delete_location = "DELETE FROM locations WHERE id = :location_id";
            $this->db->run($delete_location, [':location_id' => $location_id]);

            // Log the location deletion
            $this->log_action(
                'delete_location',
                "Location ID {$location_id} deleted " .
                    "(Lab: {$location['lab_space']}, Room: {$location['room']}, Shelf: {$location['shelf']}, Cabinet: {$location['cabinet']})",
                $user
            );

            return [
                'success' => true,
                'message' => 'Location and associated chemicals handled successfully.'
            ];
        } catch (Exception $e) {
            error_log("Error in handle_location_deletion: " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Error handling location deletion: ' . $e->getMessage()
            ];
        }
    }

    public function search_chemicals_with_filters($chemicalName, $casNumber, $barCode, $locationFilters) {
        $params = [];
        $conditions = [];

        // Add non-empty chemical search conditions
        if (!empty($chemicalName)) {
            $conditions[] = "c.chemical_name LIKE :chemical_name";
            $params[':chemical_name'] = '%' . $chemicalName . '%';
        }

        if (!empty($casNumber)) {
            $conditions[] = "c.cas_number LIKE :cas_number";
            $params[':cas_number'] = '%' . $casNumber . '%';
        }

        if (!empty($barCode)) {
            $conditions[] = "c.barcode LIKE :barcode";
            $params[':barcode'] = '%' . $barCode . '%';
        }

        // Only add location filters if they contain non-empty values
        foreach ($locationFilters as $field => $value) {
            if (!empty(trim($value))) {
                $conditions[] = "l.$field LIKE :$field";
                $params[":$field"] = '%' . trim($value) . '%';
            }
        }

        // If no conditions were set, we'll return all chemicals (no WHERE clause)
        $whereClause = !empty($conditions) ? "WHERE " . implode(" AND ", $conditions) : "";

        $query = <<<QUERY
            SELECT 
                c.id,
                c.chemical_name,
                c.cas_number,
                c.barcode,
                c.quantity,
                c.bottle_size,
                l.room,
                l.cabinet,
                l.shelf
            FROM chemicals c
            JOIN locations l ON c.location_id = l.id
            $whereClause
            ORDER BY c.date_added DESC
        QUERY;

        return $this->db->run($query, $params)->fetchAll();
    }

    /**
     * Get active reconciliation information
     * @return array|false Returns reconciliation info or false if no active reconciliation
     */
    public function get_active_reconciliation() {
        $query = <<<QUERY
            SELECT 
                reconciled_by,
                MIN(reconciliation_date) as start_date,
                lab
            FROM reconciliation 
            GROUP BY reconciled_by, lab
            ORDER BY start_date DESC
            LIMIT 1
        QUERY;

        return $this->db->run($query)->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * Get items currently in reconciliation for a specific lab
     * @param string $lab The lab to get items for, or "All" for all labs
     * @return array Array of items in reconciliation
     */
    public function get_reconciliation_items($lab_space) {
        if ($lab_space === "All") {
            $query = <<<QUERY
                SELECT *
                FROM reconciliation
                ORDER BY chemical_name
            QUERY;
            return $this->db->run($query)->fetchAll(PDO::FETCH_ASSOC);
        }

        $query = <<<QUERY
            SELECT *
            FROM reconciliation
            WHERE lab = :lab_space
            ORDER BY chemical_name
        QUERY;
        return $this->db->run($query, [':lab_space' => $lab_space])->fetchAll(PDO::FETCH_ASSOC);
    }

    public function get_chemicals_for_reconciliation($lab_space) {
        try {
            $query = <<<QUERY
                SELECT 
                    r.id as reconciliation_id,
                    r.chemical_name,
                    r.barcode,
                    r.bottle_size,
                    r.bottle_size_unit,
                    r.quantity,
                    r.quantity_unit,
                    r.cabinet,
                    r.lab,
                    r.cas_number,
                    l.shelf    -- Include shelf from locations table
                FROM reconciliation r
                LEFT JOIN locations l ON r.location_id = l.id  -- Join with locations to get shelf info
                WHERE r.lab = :lab_space
                ORDER BY r.cabinet ASC, l.shelf ASC, r.chemical_name  -- Order by cabinet, shelf, then chemical name
            QUERY;

            $stmt = $this->db->run($query, [':lab_space' => $lab_space]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            error_log("Error in get_chemicals_for_reconciliation: " . $e->getMessage());
            throw $e;
        }
    }

    public function process_barcode_scan($barcode, $lab_space) {
        $query = <<<QUERY
            SELECT c.*, l.lab_space
            FROM chemicals c
            JOIN locations l ON c.location_id = l.id
            WHERE c.barcode = :barcode AND l.lab_space = :lab_space
        QUERY;
        return $this->db->run($query, [
            ':barcode' => $barcode,
            ':lab_space' => $lab_space
        ])->fetch();
    }

    public function finish_reconciliation($items, $action, $user, $session_id) {
        $this->db->dbconnection->beginTransaction();
        try {
            if (!$session_id) {
                throw new Exception("Session ID is required");
            }

            foreach ($items as $item) {
                if ($action === 'mark_missing') {
                    $this->mark_item_missing($item['barcode'], $item['quantity'], $user, $session_id);
                } else {
                    $this->delete_item($item['barcode'], $user, $session_id); // Pass session_id here
                }
            }
            $this->db->dbconnection->commit();
            return true;
        } catch (Exception $e) {
            $this->db->dbconnection->rollBack();
            error_log("Error in finish_reconciliation: " . $e->getMessage());
            throw $e; // Re-throw to handle in the controller
        }
    }

    public function delete_item($barcode, $user, $session_id) {
        try {
            $this->db->dbconnection->beginTransaction();

            // Get chemical details first
            $query = <<<QUERY
                SELECT 
                    id, chemical_name, cas_number, 
                    quantity, quantity_unit,
                    bottle_size, bottle_size_unit
                FROM chemicals 
                WHERE barcode = :barcode
            QUERY;

            $chemical = $this->db->run($query, [':barcode' => $barcode])->fetch(PDO::FETCH_ASSOC);

            if (!$chemical) {
                throw new Exception("Chemical not found");
            }

            // Get user ID first
            $user_query = "SELECT id FROM users WHERE username = :username";
            $user_result = $this->db->run($user_query, [':username' => $user])->fetch();
            $user_id = $user_result ? $user_result['id'] : null;

            // Insert into logs table with chemical_id
            $log_query = <<<QUERY
                INSERT INTO logs (
                    chemical_id, chemical_name, barcode, cas_number, 
                    quantity, quantity_unit,
                    bottle_size, bottle_size_unit,
                    action, user_id, session_id
                ) VALUES (
                    :chemical_id, :chemical_name, :barcode, :cas_number,
                    :quantity, :quantity_unit,
                    :bottle_size, :bottle_size_unit,
                    'delete_item', :user_id, :session_id
                )
            QUERY;

            $this->db->run($log_query, [
                ':chemical_id' => $chemical['id'],  // Add the chemical_id here
                ':chemical_name' => $chemical['chemical_name'],
                ':barcode' => $barcode,
                ':cas_number' => $chemical['cas_number'],
                ':quantity' => $chemical['quantity'],
                ':quantity_unit' => $chemical['quantity_unit'],
                ':bottle_size' => $chemical['bottle_size'],
                ':bottle_size_unit' => $chemical['bottle_size_unit'],
                ':user_id' => $user_id,
                ':session_id' => $session_id
            ]);

            // Delete the chemical AFTER logging
            $delete_query = "DELETE FROM chemicals WHERE barcode = :barcode";
            $this->db->run($delete_query, [':barcode' => $barcode]);

            // Remove from reconciliation if it exists
            if ($session_id) {
                $remove_recon_query = "DELETE FROM reconciliation WHERE barcode = :barcode AND session_id = :session_id";
                $this->db->run($remove_recon_query, [
                    ':barcode' => $barcode,
                    ':session_id' => $session_id
                ]);
            }

            $this->db->dbconnection->commit();
            return true;
        } catch (Exception $e) {
            $this->db->dbconnection->rollBack();
            error_log("Error in delete_item: " . $e->getMessage());
            throw $e;
        }
    }



    public function remove_reconciliation_item($barcode, $lab) {
        error_log("Removing item with barcode: $barcode from lab: $lab");

        try {
            // Check if the item exists in current reconciliation
            $check_query = <<<QUERY
            SELECT *
            FROM reconciliation
            WHERE barcode = :barcode AND lab = :lab
            QUERY;

            $item = $this->db->run($check_query, [
                ':barcode' => $barcode,
                ':lab' => $lab
            ])->fetch(PDO::FETCH_ASSOC);

            if (!$item) {
                error_log("Item with barcode $barcode not found in reconciliation for lab $lab");
                return false;
            }

            // Remove from reconciliation table only
            $remove_query = <<<QUERY
            DELETE FROM reconciliation
            WHERE barcode = :barcode AND lab = :lab
            QUERY;

            $result = $this->db->run($remove_query, [
                ':barcode' => $barcode,
                ':lab' => $lab
            ]);

            return $result->rowCount() > 0;
        } catch (Exception $e) {
            error_log("Error in remove_reconciliation_item: " . $e->getMessage());
            return false;
        }
    }

    public function get_reconciliation_item($barcode, $lab) {
        $query = <<<QUERY
            SELECT id as reconciliation_id 
            FROM reconciliation 
            WHERE barcode = :barcode 
            AND lab = :lab
        QUERY;

        return $this->db->run($query, [
            ':barcode' => $barcode,
            ':lab' => $lab
        ])->fetch();
    }


    public function start_reconciliation_session($lab, $user) {
        try {
            $this->db->dbconnection->beginTransaction();

            // Check for existing sessions first
            $check_query = <<<QUERY
                SELECT id, lab FROM reconciliation_sessions 
                WHERE status = 'active'
            QUERY;

            $existing = $this->db->run($check_query)->fetch();
            if ($existing) {
                throw new Exception('Another reconciliation session is already in progress');
            }

            // Create new session
            $session_query = <<<QUERY
                INSERT INTO reconciliation_sessions 
                (lab, started_by, start_time, status)
                VALUES (:lab, :user, NOW(), 'active')
            QUERY;

            $this->db->run($session_query, [
                ':lab' => $lab,
                ':user' => $user
            ]);

            $session_id = $this->get_last_insert_id();

            // Updated query to include location_id and handle duplicate barcodes
            // by distinguishing them based on their location
            $copy_query = <<<QUERY
                INSERT INTO reconciliation (
                    cas_number,
                    chemical_name, 
                    barcode,
                    quantity,
                    quantity_unit,
                    bottle_size,
                    bottle_size_unit,
                    lab,
                    cabinet,
                    reconciled_by,
                    reconciliation_date,
                    session_id,
                    location_id
                )
                SELECT 
                    c.cas_number,
                    c.chemical_name,
                    c.barcode,
                    c.quantity,
                    COALESCE(c.quantity_unit, 'g') as quantity_unit,
                    c.bottle_size,
                    COALESCE(c.bottle_size_unit, 'ml') as bottle_size_unit,
                    l.lab_space,
                    l.cabinet,
                    :user,
                    NOW(),
                    :session_id,
                    c.location_id
                FROM chemicals c
                JOIN locations l ON c.location_id = l.id
                WHERE l.lab_space = :lab
            QUERY;

            $this->db->run($copy_query, [
                ':lab' => $lab,
                ':user' => $user,
                ':session_id' => $session_id
            ]);

            $this->db->dbconnection->commit();
            return $session_id;
        } catch (Exception $e) {
            $this->db->dbconnection->rollBack();
            error_log("Error starting reconciliation session: " . $e->getMessage());
            throw $e;
        }
    }

    public function get_active_reconciliation_sessions() {
        $query = <<<QUERY
            SELECT 
                rs.id,
                rs.lab,
                rs.started_by,
                rs.start_time,
                COUNT(r.id) as remaining_items
            FROM reconciliation_sessions rs
            LEFT JOIN reconciliation r ON r.session_id = rs.id
            WHERE rs.status = 'active'
            GROUP BY rs.id
        QUERY;
        return $this->db->run($query)->fetchAll();
    }

    public function check_session_ownership($session_id, $user) {
        // Get session details first
        $session_query = <<<QUERY
        SELECT started_by, start_time, status
        FROM reconciliation_sessions 
        WHERE id = :session_id
        QUERY;

        $session = $this->db->run($session_query, [':session_id' => $session_id])->fetch();

        if (!$session) {
            return [
                'success' => false,
                'message' => 'Session not found',
                'isAdmin' => false
            ];
        }

        // Check if user is an admin (level 3)
        $admin_query = "SELECT adminLevel FROM users WHERE username = :user";
        $admin_result = $this->db->run($admin_query, [':user' => $user])->fetch();
        $isAdmin = ($admin_result && $admin_result['adminLevel'] == 3);

        $canFinish = ($session['started_by'] === $user) || $isAdmin;

        return [
            'success' => $canFinish,
            'isAdmin' => $isAdmin,
            'startedBy' => $session['started_by'],
            'startTime' => $session['start_time'],
            'message' => $canFinish ?
                'Authorized' :
                'Only the person who started this reconciliation can finish it'
        ];
    }

    public function cancel_reconciliation_session($session_id, $user) {
        try {
            $this->db->dbconnection->beginTransaction();

            // Get session info first
            $session_query = "SELECT lab, status FROM reconciliation_sessions WHERE id = :session_id";
            $session = $this->db->run($session_query, [':session_id' => $session_id])->fetch();

            if (!$session) {
                throw new Exception('Session not found');
            }

            if ($session['status'] !== 'active') {
                throw new Exception('Can only cancel active sessions');
            }

            // Check permissions
            $admin_query = "SELECT adminLevel FROM users WHERE username = :user";
            $admin_result = $this->db->run($admin_query, [':user' => $user])->fetch();
            $isAdmin = ($admin_result && $admin_result['adminLevel'] === 3);

            if (!$isAdmin) {
                // Check if user started the session
                $ownership_query = "SELECT started_by FROM reconciliation_sessions WHERE id = :session_id";
                $ownership = $this->db->run($ownership_query, [':session_id' => $session_id])->fetch();

                if (!$ownership || $ownership['started_by'] !== $user) {
                    throw new Exception('Only administrators or the session owner can cancel reconciliation');
                }
            }

            // Update session status
            $update_query = <<<QUERY
                UPDATE reconciliation_sessions 
                SET status = 'cancelled', 
                    completed_time = NOW(),
                    completed_by = :user
                WHERE id = :session_id
                AND status = 'active'
            QUERY;

            $this->db->run($update_query, [
                ':session_id' => $session_id,
                ':user' => $user
            ]);

            // Clear reconciliation entries
            $clear_query = "DELETE FROM reconciliation WHERE session_id = :session_id";
            $this->db->run($clear_query, [':session_id' => $session_id]);

            // Log the cancellation
            $this->log_action(
                'cancel_reconciliation',
                "Reconciliation session $session_id cancelled by $user",
                $user
            );

            $this->db->dbconnection->commit();
            return true;
        } catch (Exception $e) {
            $this->db->dbconnection->rollBack();
            error_log("Error cancelling reconciliation: " . $e->getMessage());
            throw $e;
        }
    }

    public function complete_reconciliation_session($session_id, $user) {
        try {
            $this->db->dbconnection->beginTransaction();

            // Update session status first
            $update_query = <<<QUERY
                UPDATE reconciliation_sessions 
                SET status = 'completed', 
                    completed_time = NOW(),
                    completed_by = :user
                WHERE id = :session_id
                AND status = 'active'
            QUERY;

            $result = $this->db->run($update_query, [
                ':session_id' => $session_id,
                ':user' => $user
            ]);

            if ($result->rowCount() === 0) {
                throw new Exception('Session is no longer active');
            }

            // Then clear reconciliation entries
            $clear_query = "DELETE FROM reconciliation WHERE session_id = :session_id";
            $this->db->run($clear_query, [':session_id' => $session_id]);

            $this->log_action(
                'complete_reconciliation',
                "Reconciliation session $session_id completed successfully by $user",
                $user
            );

            $this->db->dbconnection->commit();
            return true;
        } catch (Exception $e) {
            $this->db->dbconnection->rollBack();
            throw $e;
        }
    }

    public function get_reconciliation_history() {
        $query = <<<QUERY
            SELECT 
                rs.*,
                COUNT(DISTINCT m.id) as missing_items_count,
                GROUP_CONCAT(
                    DISTINCT CONCAT(m.chemical_name, ' (', m.quantity_missing, ')')
                    ORDER BY m.chemical_name 
                    SEPARATOR ', '
                ) as missing_items
            FROM reconciliation_sessions rs
            LEFT JOIN missing m ON DATE(m.reported_date) = DATE(rs.completed_time) 
                AND m.reported_by = rs.completed_by
                AND m.session_id = rs.id  -- Add this condition to link missing items to specific sessions
            GROUP BY rs.id
            ORDER BY rs.start_time DESC
        QUERY;

        return $this->db->run($query)->fetchAll();
    }

    public function generate_reconciliation_report($session_id) {
        $query = <<<QUERY
            SELECT 
                m.chemical_name,
                m.barcode,
                m.quantity_missing,
                m.reported_date,
                rs.lab,
                rs.started_by,
                rs.start_time,
                rs.completed_by,
                rs.completed_time
            FROM reconciliation_sessions rs
            LEFT JOIN missing m ON DATE(m.reported_date) = DATE(rs.completed_time) 
                AND m.reported_by = rs.completed_by
            WHERE rs.id = :session_id
        QUERY;

        return $this->db->run($query, [':session_id' => $session_id])->fetchAll();
    }

    // public function get_reconciliation_report_data($session_id) {
    //     $query = <<<QUERY
    //         SELECT 
    //             rs.id as session_id,
    //             rs.lab,
    //             rs.started_by,
    //             rs.start_time,
    //             rs.completed_by,
    //             rs.completed_time,
    //             rs.status,
    //             CASE 
    //                 WHEN rs.status = 'completed' AND m.id IS NOT NULL THEN m.id
    //                 WHEN l.id IS NOT NULL THEN l.id
    //                 ELSE r.id 
    //             END as id,
    //             CASE 
    //                 WHEN rs.status = 'completed' AND m.id IS NOT NULL THEN m.chemical_name
    //                 WHEN l.id IS NOT NULL THEN l.chemical_name
    //                 ELSE r.chemical_name 
    //             END as chemical_name,
    //             CASE 
    //                 WHEN rs.status = 'completed' AND m.id IS NOT NULL THEN m.barcode
    //                 WHEN l.id IS NOT NULL THEN l.barcode
    //                 ELSE r.barcode 
    //             END as barcode,
    //             CASE 
    //                 WHEN m.id IS NOT NULL THEN 'Missing'
    //                 WHEN l.id IS NOT NULL THEN 'Deleted'
    //                 ELSE 'Active'
    //             END as status_type,
    //             COALESCE(m.quantity_missing, r.quantity) as quantity,
    //             COALESCE(m.quantity_unit, r.quantity_unit) as quantity_unit,
    //             COALESCE(m.bottle_size, r.bottle_size) as bottle_size,
    //             COALESCE(m.bottle_size_unit, r.bottle_size_unit) as bottle_size_unit,
    //             COALESCE(m.cas_number, l.cas_number, r.cas_number) as cas_number,
    //             CASE 
    //                 WHEN m.id IS NOT NULL THEN m.reported_date
    //                 WHEN l.id IS NOT NULL THEN l.log_date
    //                 ELSE r.reconciliation_date
    //             END as action_date
    //         FROM reconciliation_sessions rs
    //         LEFT JOIN missing m ON m.session_id = rs.id
    //         LEFT JOIN logs l ON l.session_id = rs.id 
    //             AND l.action = 'delete_item'
    //         LEFT JOIN reconciliation r ON r.session_id = rs.id
    //         WHERE rs.id = :session_id
    //     QUERY;

    //     return $this->db->run($query, [':session_id' => $session_id])->fetchAll(PDO::FETCH_ASSOC);
    // }

    public function get_reconciliation_sessions_with_missing() {
        $query = <<<QUERY
            SELECT 
                rs.*,
                COUNT(DISTINCT m.id) as missing_count
            FROM reconciliation_sessions rs
            LEFT JOIN missing m ON m.session_id = rs.id
            WHERE rs.status IN ('completed', 'cancelled')
            GROUP BY rs.id
            HAVING missing_count > 0
            ORDER BY rs.start_time DESC
        QUERY;

        return $this->db->run($query)->fetchAll();
    }

    public function get_missing_items_by_session($session_id) {
        $query = <<<QUERY
            SELECT 
                m.id,
                m.chemical_name,
                m.cas_number,
                m.barcode,
                m.quantity_missing,
                m.reported_date,
                m.deletion_record
            FROM missing m
            WHERE m.session_id = :session_id
            ORDER BY m.reported_date DESC
        QUERY;

        return $this->db->run($query, [':session_id' => $session_id])->fetchAll();
    }

    public function delete_missing_records($id) {
        if (!$id) {
            return false;
        }

        try {
            $query = "DELETE FROM missing WHERE id = :id";
            $result = $this->db->run($query, [':id' => intval($id)]);
            return $result->rowCount() > 0;
        } catch (Exception $e) {
            error_log("Error in delete_missing_records: " . $e->getMessage());
            return false;
        }
    }

    public function get_units_by_type($type) {
        $query = "SELECT * FROM measurement_units WHERE unit_type = :type ORDER BY unit_name";
        return $this->db->run($query, [':type' => $type])->fetchAll();
    }

    public function convert_units($value, $from_unit, $to_unit) {
        $query = <<<QUERY
            SELECT ((:value * u1.conversion_factor) / u2.conversion_factor) as converted_value
            FROM measurement_units u1, measurement_units u2
            WHERE u1.unit_name = :from_unit 
            AND u2.unit_name = :to_unit
            AND u1.unit_type = u2.unit_type
        QUERY;

        $result = $this->db->run($query, [
            ':value' => $value,
            ':from_unit' => $from_unit,
            ':to_unit' => $to_unit
        ])->fetch();

        return $result ? $result['converted_value'] : null;
    }



    public function mark_item_missing($barcode, $quantity, $user, $session_id) {
        try {
            $this->db->dbconnection->beginTransaction();

            if (!$session_id) {
                throw new Exception("Session ID is required");
            }

            // Get item details from reconciliation
            $item_query = <<<QUERY
                SELECT 
                    cas_number,
                    chemical_name,
                    barcode,
                    quantity,
                    quantity_unit,
                    bottle_size,
                    bottle_size_unit
                FROM reconciliation 
                WHERE barcode = :barcode AND session_id = :session_id
            QUERY;

            $item = $this->db->run($item_query, [
                ':barcode' => $barcode,
                ':session_id' => $session_id
            ])->fetch(PDO::FETCH_ASSOC);

            if (!$item) {
                throw new Exception("Item not found in reconciliation");
            }

            // Insert into missing table with units
            $insert_query = <<<QUERY
                INSERT INTO missing (
                    cas_number,
                    chemical_name,
                    barcode,
                    quantity_missing,
                    quantity_unit,
                    bottle_size,
                    bottle_size_unit,
                    reported_by,
                    reported_date,
                    session_id
                ) VALUES (
                    :cas_number,
                    :chemical_name,
                    :barcode,
                    :quantity_missing,
                    :quantity_unit,
                    :bottle_size,
                    :bottle_size_unit,
                    :user,
                    NOW(),
                    :session_id
                )
            QUERY;

            $this->db->run($insert_query, [
                ':cas_number' => $item['cas_number'],
                ':chemical_name' => $item['chemical_name'],
                ':barcode' => $barcode,
                ':quantity_missing' => $quantity,
                ':quantity_unit' => $item['quantity_unit'],
                ':bottle_size' => $item['bottle_size'],
                ':bottle_size_unit' => $item['bottle_size_unit'],
                ':user' => $user,
                ':session_id' => $session_id
            ]);

            // Delete from chemicals and update its status
            $delete_query = <<<QUERY
                DELETE FROM chemicals 
                WHERE barcode = :barcode
            QUERY;

            $this->db->run($delete_query, [':barcode' => $barcode]);

            // Remove from reconciliation table
            $remove_query = <<<QUERY
                DELETE FROM reconciliation 
                WHERE barcode = :barcode AND session_id = :session_id
            QUERY;

            $this->db->run($remove_query, [
                ':barcode' => $barcode,
                ':session_id' => $session_id
            ]);

            $this->db->dbconnection->commit();
            return true;
        } catch (Exception $e) {
            $this->db->dbconnection->rollBack();
            error_log("Error in mark_item_missing: " . $e->getMessage());
            throw $e;
        }
    }

    public function get_chemical_by_barcode($barcode) {
        $query = <<<QUERY
            SELECT 
                id,
                chemical_name,
                barcode,
                cas_number,
                quantity,
                quantity_unit,
                bottle_size,
                bottle_size_unit
            FROM chemicals 
            WHERE barcode = :barcode
            LIMIT 1
        QUERY;

        $params = [':barcode' => $barcode];
        $result = $this->db->run($query, $params);
        return $result->fetch(PDO::FETCH_ASSOC);
    }

    public function get_reconciliation_report_data($session_id) {
        $query = <<<QUERY
            SELECT 
                rs.id as session_id,
                rs.lab,
                rs.started_by,
                rs.start_time,
                rs.completed_by,
                rs.completed_time,
                rs.status,
                -- For active sessions, include current reconciliation items
                CASE 
                    WHEN rs.status = 'active' THEN r.id
                    ELSE COALESCE(m.id, l.id)
                END as id,
                CASE 
                    WHEN rs.status = 'active' THEN r.chemical_name
                    ELSE COALESCE(m.chemical_name, l.chemical_name)
                END as chemical_name,
                CASE 
                    WHEN rs.status = 'active' THEN r.barcode
                    ELSE COALESCE(m.barcode, l.barcode)
                END as barcode,
                CASE 
                    WHEN rs.status = 'active' THEN r.cas_number
                    ELSE COALESCE(m.cas_number, l.cas_number)
                END as cas_number,
                CASE 
                    WHEN rs.status = 'active' THEN r.quantity
                    WHEN m.id IS NOT NULL THEN m.quantity_missing
                    ELSE l.quantity
                END as quantity,
                CASE 
                    WHEN rs.status = 'active' THEN r.quantity_unit
                    ELSE COALESCE(m.quantity_unit, l.quantity_unit)
                END as quantity_unit,
                CASE 
                    WHEN rs.status = 'active' THEN r.bottle_size
                    ELSE COALESCE(m.bottle_size, l.bottle_size)
                END as bottle_size,
                CASE 
                    WHEN rs.status = 'active' THEN r.bottle_size_unit
                    ELSE COALESCE(m.bottle_size_unit, l.bottle_size_unit)
                END as bottle_size_unit,
                CASE 
                    WHEN rs.status = 'active' THEN 'Active'
                    WHEN m.id IS NOT NULL THEN 'Missing'
                    WHEN l.id IS NOT NULL THEN 'Deleted'
                END as item_status,
                CASE 
                    WHEN rs.status = 'active' THEN r.reconciliation_date
                    WHEN m.id IS NOT NULL THEN m.reported_date
                    WHEN l.id IS NOT NULL THEN l.log_date
                END as action_date
            FROM reconciliation_sessions rs
            LEFT JOIN reconciliation r ON r.session_id = rs.id
            LEFT JOIN missing m ON m.session_id = rs.id
            LEFT JOIN logs l ON l.session_id = rs.id AND l.action = 'delete_item'
            WHERE rs.id = :session_id
            -- Include all items for active sessions
            HAVING item_status IS NOT NULL
            ORDER BY action_date DESC
        QUERY;

        return $this->db->run($query, [':session_id' => $session_id])->fetchAll(PDO::FETCH_ASSOC);
    }

    public function create_new_location($locationData, $user) {
        try {
            $this->db->dbconnection->beginTransaction();

            // Check if location already exists
            $check_query = <<<QUERY
                SELECT id 
                FROM locations 
                WHERE lab_space = :lab_space 
                AND room = :room 
                AND shelf = :shelf 
                AND cabinet = :cabinet
            QUERY;

            $existing = $this->db->run($check_query, [
                ':lab_space' => $locationData['lab_space'],
                ':room' => $locationData['room'],
                ':shelf' => $locationData['shelf'],
                ':cabinet' => $locationData['cabinet']
            ])->fetch();

            if ($existing) {
                throw new Exception('Location already exists');
            }

            // Create new location
            $insert_query = <<<QUERY
                INSERT INTO locations (lab_space, room, shelf, cabinet)
                VALUES (:lab_space, :room, :shelf, :cabinet)
            QUERY;

            $this->db->run($insert_query, [
                ':lab_space' => $locationData['lab_space'],
                ':room' => $locationData['room'],
                ':shelf' => $locationData['shelf'],
                ':cabinet' => $locationData['cabinet']
            ]);

            $new_location_id = $this->get_last_insert_id();

            // Log the creation
            $this->log_action(
                'create_location',
                "New location created (ID: $new_location_id) - Lab: {$locationData['lab_space']}, " .
                    "Room: {$locationData['room']}, Shelf: {$locationData['shelf']}, Cabinet: {$locationData['cabinet']}",
                $user
            );

            $this->db->dbconnection->commit();
            return [
                'success' => true,
                'message' => 'Location created successfully',
                'id' => $new_location_id
            ];
        } catch (Exception $e) {
            $this->db->dbconnection->rollBack();
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }

    // Add this method to your DatabaseHelper class
    public function search_chemicals_with_location_filters($locationFilters) {
        $sql = "SELECT c.*, l.room, l.cabinet, l.shelf 
                FROM chemicals c 
                LEFT JOIN locations l ON c.location_id = l.id 
                WHERE 1=1";

        $params = [];

        if (!empty($locationFilters['room'])) {
            $sql .= " AND l.room LIKE ?";
            $params[] = "%{$locationFilters['room']}%";
        }

        if (!empty($locationFilters['cabinet'])) {
            $sql .= " AND l.cabinet LIKE ?";
            $params[] = "%{$locationFilters['cabinet']}%";
        }

        if (!empty($locationFilters['shelf'])) {
            $sql .= " AND l.shelf LIKE ?";
            $params[] = "%{$locationFilters['shelf']}%";
        }

        return $this->db->run($sql, $params)->fetchAll();
    }



    public function delete_chemical($chemicalId, $user) {
        try {
            $this->db->dbconnection->beginTransaction();

            // Get chemical details before deletion for search refresh
            $get_chemical = "SELECT * FROM chemicals WHERE id = :chemicalId";
            $chemical = $this->db->run($get_chemical, [':chemicalId' => $chemicalId])->fetch();

            if (!$chemical) {
                throw new Exception("Chemical not found");
            }

            // Get user ID and set it for trigger
            $user_query = "SELECT id FROM users WHERE username = :username";
            $user_result = $this->db->run($user_query, [':username' => $user])->fetch();
            if (!$user_result) {
                throw new Exception("User not found");
            }

            // Set the current user for trigger logging
            $this->db->run("SET @current_user_id = :user_id", [':user_id' => $user_result['id']]);

            // Delete the chemical (trigger will handle logging)
            $delete_query = "DELETE FROM chemicals WHERE id = :chemicalId";
            $result = $this->db->run($delete_query, [':chemicalId' => $chemicalId]);

            if ($result->rowCount() > 0) {
                $this->db->dbconnection->commit();
                return [
                    'success' => true,
                    'message' => 'Chemical deleted successfully',
                    'chemical' => $chemical
                ];
            }

            $this->db->dbconnection->rollBack();
            return ['success' => false, 'message' => 'No chemical found with that chemicalId'];
        } catch (Exception $e) {
            $this->db->dbconnection->rollBack();
            error_log("Error deleting chemical: " . $e->getMessage());
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    public function get_all_tables() {
        $query = "SHOW TABLES";
        $result = $this->db->run($query)->fetchAll(PDO::FETCH_COLUMN);
        return $result;
    }

    public function get_full_database_dump() {
        $dump = [];
        $tables = $this->get_all_tables();

        foreach ($tables as $table) {
            // Get create table statement
            $stmt = $this->db->dbconnection->prepare("SHOW CREATE TABLE `$table`");
            $stmt->execute();
            $create = $stmt->fetch(PDO::FETCH_ASSOC);
            $dump[$table]['create'] = $create['Create Table'];

            // Get table data
            $stmt = $this->db->dbconnection->prepare("SELECT * FROM `$table`");
            $stmt->execute();
            $dump[$table]['data'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
        }

        return $dump;
    }

    public function get_chemicals_for_export($selectedLab = null) {
        $query = "SELECT 
            c.id,
            c.cas_number,
            c.chemical_name,
            c.barcode,
            c.quantity,
            c.quantity_unit,
            c.bottle_size,
            c.bottle_size_unit,
            c.sds_link,
            c.date_added,
            c.last_modified,
            c.location_id,
            l.room,
            l.cabinet  -- Add cabinet to selection
        FROM chemicals c
        JOIN locations l ON c.location_id = l.id";

        if ($selectedLab !== null && $selectedLab !== "All") {
            $query .= " WHERE l.room = :lab";
            return $this->db->run($query, [':lab' => $selectedLab])->fetchAll();
        }

        return $this->db->run($query)->fetchAll();
    }

    public function get_export_table_data($tableName) {
        $query = "SELECT * FROM `$tableName`";
        return $this->db->run($query)->fetchAll();
    }

    /**
     * Recovers an item marked as missing and returns it to inventory
     * 
     * @param int $missing_id ID of the missing item record
     * @param string $user Username of person performing the recovery
     * @param int|null $locationId Optional ID of location to recover to (defaults to original location)
     * @return array|bool Information about the recovered item or false on failure
     */
    public function recover_missing_item($missing_id, $user, $locationId = null) {
        try {
            $this->db->dbconnection->beginTransaction();

            // Get missing item details
            $query = <<<QUERY
                SELECT 
                    id, chemical_name, cas_number, barcode, 
                    quantity_missing, quantity_unit, 
                    bottle_size, bottle_size_unit,
                    sds_link, location_id
                FROM missing
                WHERE id = :missing_id AND deletion_record = 0
            QUERY;

            $result = $this->db->run($query, [':missing_id' => $missing_id])->fetch(PDO::FETCH_ASSOC);

            if (!$result) {
                // No matching item or already marked as deleted/recovered
                $this->db->dbconnection->rollBack();
                return false;
            }

            // Use provided location ID if available, otherwise use original location
            $targetLocationId = $locationId ?? $result['location_id'];

            // Check if an item with this barcode already exists in inventory
            $check_query = <<<QUERY
                SELECT id FROM chemicals WHERE barcode = :barcode
            QUERY;

            $existing_item = $this->db->run($check_query, [':barcode' => $result['barcode']])->fetch(PDO::FETCH_ASSOC);

            if ($existing_item) {
                // Item already exists in inventory, update the quantity
                $update_query = <<<QUERY
                    UPDATE chemicals 
                    SET quantity = quantity + :quantity, 
                        last_modified = CURRENT_TIMESTAMP
                    WHERE id = :id
                QUERY;

                $this->db->run($update_query, [
                    ':quantity' => $result['quantity_missing'],
                    ':id' => $existing_item['id']
                ]);

                $chemical_id = $existing_item['id'];
            } else {
                // Item doesn't exist in inventory, create new record
                $insert_query = <<<QUERY
                    INSERT INTO chemicals (
                        chemical_name, cas_number, barcode,
                        quantity, quantity_unit, 
                        bottle_size, bottle_size_unit,
                        sds_link, location_id, date_added
                    ) VALUES (
                        :chemical_name, :cas_number, :barcode,
                        :quantity, :quantity_unit,
                        :bottle_size, :bottle_size_unit,
                        :sds_link, :location_id, CURRENT_TIMESTAMP
                    )
                QUERY;

                $this->db->run($insert_query, [
                    ':chemical_name' => $result['chemical_name'],
                    ':cas_number' => $result['cas_number'],
                    ':barcode' => $result['barcode'],
                    ':quantity' => $result['quantity_missing'],
                    ':quantity_unit' => $result['quantity_unit'],
                    ':bottle_size' => $result['bottle_size'],
                    ':bottle_size_unit' => $result['bottle_size_unit'],
                    ':sds_link' => $result['sds_link'],
                    ':location_id' => $targetLocationId
                ]);

                $chemical_id = $this->get_last_insert_id();
            }

            // Mark item as recovered in missing table
            $mark_recovered_query = <<<QUERY
                UPDATE missing 
                SET deletion_record = 1,
                    last_modified = CURRENT_TIMESTAMP
                WHERE id = :missing_id
            QUERY;

            $this->db->run($mark_recovered_query, [':missing_id' => $missing_id]);

            // Get user ID for logging
            $user_query = <<<QUERY
                SELECT id FROM users WHERE username = :username
            QUERY;

            $user_result = $this->db->run($user_query, [':username' => $user])->fetch(PDO::FETCH_ASSOC);

            if (!$user_result) {
                throw new Exception("User not found");
            }

            // Get location details for logging
            $location_query = <<<QUERY
                SELECT lab_space, room, shelf, cabinet FROM locations WHERE id = :location_id
            QUERY;

            $location_result = $this->db->run($location_query, [':location_id' => $targetLocationId])->fetch(PDO::FETCH_ASSOC);
            $location_details = $location_result ?
                "Lab: {$location_result['lab_space']}, Room: {$location_result['room']}, " .
                "Cabinet: {$location_result['cabinet']}, Shelf: {$location_result['shelf']}" :
                "Unknown location";

            // Insert log record with location information
            $log_query = <<<QUERY
                INSERT INTO logs (
                    chemical_id, cas_number, chemical_name, barcode, 
                    quantity, quantity_unit, 
                    bottle_size, bottle_size_unit,
                    location_id, action, details, user_id
                ) VALUES (
                    :chemical_id, :cas_number, :chemical_name, :barcode, 
                    :quantity, :quantity_unit,
                    :bottle_size, :bottle_size_unit,
                    :location_id, 'recovered', :details, :user_id
                )
            QUERY;

            $this->db->run($log_query, [
                ':chemical_id' => $chemical_id,
                ':cas_number' => $result['cas_number'],
                ':chemical_name' => $result['chemical_name'],
                ':barcode' => $result['barcode'],
                ':quantity' => $result['quantity_missing'],
                ':quantity_unit' => $result['quantity_unit'],
                ':bottle_size' => $result['bottle_size'],
                ':bottle_size_unit' => $result['bottle_size_unit'],
                ':location_id' => $targetLocationId,
                ':details' => "Item recovered from missing inventory to $location_details",
                ':user_id' => $user_result['id']
            ]);

            $this->db->dbconnection->commit();

            // Return information about the recovered item
            return [
                'id' => $missing_id,
                'chemical_id' => $chemical_id,
                'chemical_name' => $result['chemical_name'],
                'barcode' => $result['barcode'],
                'quantity' => $result['quantity_missing'],
                'recovered_by' => $user,
                'location' => $location_details
            ];
        } catch (Exception $e) {
            $this->db->dbconnection->rollBack();
            error_log("Error recovering missing item: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Get all locations for recovery dropdown
     * 
     * @return array Array of all locations with their details
     */
    public function get_all_locations_for_recovery() {
        $query = <<<QUERY
            SELECT 
                id, lab_space, room, cabinet, shelf
            FROM 
                locations
            ORDER BY 
                lab_space, room, cabinet, shelf
        QUERY;

        return $this->db->run($query)->fetchAll(PDO::FETCH_ASSOC);
    }
    /**

     * Updates a missing item's status to mark it as recovered (deletion_record = 1)
     * 
     * @param int $id The ID of the missing item to update
     * @param string $user Username of the person performing the update
     * @return bool True if update was successful, false otherwise
     */
    public function update_missing_item_status($id, $user) {
        try {
            $this->db->dbconnection->beginTransaction();

            // Get information about the item before marking it as recovered (for logging)
            $item_query = "SELECT chemical_name, barcode FROM missing WHERE id = :id";
            $item = $this->db->run($item_query, [':id' => $id])->fetch(PDO::FETCH_ASSOC);

            if (!$item) {
                throw new Exception('Missing item not found');
            }

            // Update the missing item status
            $update_query = "UPDATE missing SET deletion_record = 1, last_modified = CURRENT_TIMESTAMP WHERE id = :id";
            $result = $this->db->run($update_query, [':id' => $id]);

            if ($result->rowCount() === 0) {
                throw new Exception('No records were updated');
            }

            // Log the action
            $this->log_action(
                'update_missing_item',
                "Updated missing item (ID: $id, Name: {$item['chemical_name']}, Barcode: {$item['barcode']}) status to recovered by $user",
                $user
            );

            $this->db->dbconnection->commit();
            return true;
        } catch (Exception $e) {
            $this->db->dbconnection->rollBack();
            error_log("Error updating missing item status: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Moves chemicals from one location to another and deletes the source location
     * 
     * @param int $old_location_id The source location ID
     * @param int $new_location_id The destination location ID
     * @param string $user Username performing the action
     * @return array Operation result with success status and message
     */
    public function move_chemicals_and_delete_location($old_location_id, $new_location_id, $user) {
        try {
            // Validate parameters
            $old_location_id = intval($old_location_id);
            $new_location_id = intval($new_location_id);

            if ($old_location_id === $new_location_id) {
                return [
                    'success' => false,
                    'message' => 'Source and destination locations cannot be the same',
                    'error' => 'Invalid location IDs'
                ];
            }

            // Verify both locations exist
            $check_old = "SELECT id, lab_space, room, cabinet, shelf FROM locations WHERE id = :id";
            $old_loc = $this->db->run($check_old, [':id' => $old_location_id])->fetch(PDO::FETCH_ASSOC);

            $check_new = "SELECT id, lab_space, room, cabinet, shelf FROM locations WHERE id = :id";
            $new_loc = $this->db->run($check_new, [':id' => $new_location_id])->fetch(PDO::FETCH_ASSOC);

            if (!$old_loc) {
                return [
                    'success' => false,
                    'message' => 'Source location not found',
                    'error' => 'Invalid source location ID'
                ];
            }

            if (!$new_loc) {
                return [
                    'success' => false,
                    'message' => 'Destination location not found',
                    'error' => 'Invalid destination location ID'
                ];
            }

            // Begin transaction
            $this->db->dbconnection->beginTransaction();

            // First, get and save the list of chemicals to be moved
            $countQuery = "SELECT id, chemical_name, barcode FROM chemicals WHERE location_id = :location_id";
            $countParams = [':location_id' => $old_location_id];
            $chemicalsStmt = $this->db->run($countQuery, $countParams);
            $chemicals = $chemicalsStmt->fetchAll(PDO::FETCH_ASSOC);
            $chemicalCount = count($chemicals);

            error_log("Found $chemicalCount chemicals at location $old_location_id to move to $new_location_id");

            // If no chemicals, just delete the location
            if ($chemicalCount == 0) {
                $deleteQuery = "DELETE FROM locations WHERE id = :location_id";
                $this->db->run($deleteQuery, [':location_id' => $old_location_id]);

                $this->log_action(
                    'delete_location',
                    "Deleted empty location ID: {$old_location_id} ({$old_loc['lab_space']}, Room: {$old_loc['room']})",
                    $user
                );

                $this->db->dbconnection->commit();
                return [
                    'success' => true,
                    'message' => 'Empty location deleted successfully',
                    'movedCount' => 0
                ];
            }

            // Move chemicals to new location - explicitly using correct parameter names for clarity
            $moveQuery = "UPDATE chemicals SET location_id = :destination_id WHERE location_id = :source_id";
            $moveParams = [
                ':destination_id' => $new_location_id,
                ':source_id' => $old_location_id
            ];

            $moveStmt = $this->db->run($moveQuery, $moveParams);
            $movedCount = $moveStmt->rowCount();

            if ($movedCount !== $chemicalCount) {
                // Something went wrong, not all chemicals were moved
                $this->db->dbconnection->rollBack();
                error_log("Expected to move $chemicalCount chemicals, but only moved $movedCount");
                return [
                    'success' => false,
                    'message' => "Error: Only $movedCount of $chemicalCount chemicals were moved. Operation aborted.",
                    'error' => 'Chemical move operation incomplete'
                ];
            }

            // Verify chemicals were actually moved to the new location
            $verifyQuery = "SELECT COUNT(*) AS count FROM chemicals WHERE location_id = :location_id";
            $moveVerification = $this->db->run($verifyQuery, [':location_id' => $new_location_id])->fetch(PDO::FETCH_ASSOC);

            if ($moveVerification['count'] < $movedCount) {
                // Chemicals weren't properly moved
                $this->db->dbconnection->rollBack();
                error_log("Verification failed: Expected at least $movedCount chemicals at new location, found {$moveVerification['count']}");
                return [
                    'success' => false,
                    'message' => "Error: Chemicals not properly moved. Operation aborted to prevent data loss.",
                    'error' => 'Move verification failed'
                ];
            }

            // Log the move operation with detailed information
            foreach ($chemicals as $chemical) {
                $this->log_action(
                    'move_chemical',
                    "Moved chemical {$chemical['chemical_name']} (ID: {$chemical['id']}, Barcode: {$chemical['barcode']}) " .
                        "from location {$old_loc['lab_space']} Room {$old_loc['room']} to " .
                        "location {$new_loc['lab_space']} Room {$new_loc['room']}",
                    $user
                );
            }

            // Log the overall move operation
            $this->log_action(
                'move_chemicals',
                "Moved {$movedCount} chemicals from location ID {$old_location_id} " .
                    "({$old_loc['lab_space']}, Room: {$old_loc['room']}) to location ID {$new_location_id} " .
                    "({$new_loc['lab_space']}, Room: {$new_loc['room']})",
                $user
            );

            // Now delete the old location after confirming chemicals were moved
            $deleteQuery = "DELETE FROM locations WHERE id = :location_id";
            $this->db->run($deleteQuery, [':location_id' => $old_location_id]);

            // Commit transaction
            $this->db->dbconnection->commit();

            return [
                'success' => true,
                'message' => "{$movedCount} chemicals moved and location deleted successfully",
                'movedCount' => $movedCount,
                'from' => [
                    'id' => $old_location_id,
                    'lab_space' => $old_loc['lab_space'],
                    'room' => $old_loc['room']
                ],
                'to' => [
                    'id' => $new_location_id,
                    'lab_space' => $new_loc['lab_space'],
                    'room' => $new_loc['room']
                ]
            ];
        } catch (Exception $e) {
            // Rollback on error
            if ($this->db->dbconnection->inTransaction()) {
                $this->db->dbconnection->rollBack();
            }
            error_log("Error in move_chemicals_and_delete_location: " . $e->getMessage());
            return [
                'success' => false,
                'message' => "Failed to move chemicals: " . $e->getMessage(),
                'error' => $e->getMessage()
            ];
        }
    }

    /**
     * Search for chemicals that match a term for autocomplete
     * 
     * @param string $term The search term
     * @return array Array of matching chemicals with id, chemical_name, and cas_number
     */
    public function search_chemicals_autocomplete($term) {
        try {
            $term = "%" . $term . "%";
            $query = <<<QUERY
                SELECT DISTINCT id, chemical_name, cas_number 
                FROM chemicals 
                WHERE chemical_name LIKE :term 
                ORDER BY chemical_name 
            QUERY;

            $result = $this->db->run($query, [':term' => $term]);
            return $result->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            error_log("Error in search_chemicals_autocomplete: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Get all WHMIS hazards from the database
     * 
     * @return array Array of all WHMIS hazards
     */
    public function get_all_whmis_hazards() {
        $query = <<<QUERY
            SELECT id, hazard_code, hazard_name, hazard_description, hazard_symbol_path
            FROM whmis_hazards
            ORDER BY hazard_name
        QUERY;

        return $this->db->run($query)->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get WHMIS hazards associated with a chemical
     * 
     * @param int $chemical_id ID of the chemical
     * @return array Array of hazards associated with the chemical
     */
    public function get_chemical_whmis_hazards($chemical_id) {
        $query = <<<QUERY
            SELECT wh.id, wh.hazard_code, wh.hazard_name, wh.hazard_description, wh.hazard_symbol_path
            FROM whmis_hazards wh
            JOIN chemical_whmis cw ON wh.id = cw.whmis_hazard_id
            WHERE cw.chemical_id = :chemical_id
            ORDER BY wh.hazard_name
        QUERY;

        return $this->db->run($query, [':chemical_id' => $chemical_id])->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Update WHMIS hazards for a chemical
     * 
     * @param int $chemical_id ID of the chemical
     * @param array $hazard_ids Array of WHMIS hazard IDs to associate with the chemical
     * @return bool True on success, false on failure
     */
    public function update_chemical_whmis_hazards($chemical_id, $hazard_ids) {
        try {
            $this->db->dbconnection->beginTransaction();

            // First remove all existing hazards for this chemical
            $delete_query = <<<QUERY
                DELETE FROM chemical_whmis
                WHERE chemical_id = :chemical_id
            QUERY;

            $this->db->run($delete_query, [':chemical_id' => $chemical_id]);

            // Then add the new hazards
            if (!empty($hazard_ids)) {
                $insert_query = <<<QUERY
                    INSERT INTO chemical_whmis (chemical_id, whmis_hazard_id)
                    VALUES (:chemical_id, :hazard_id)
                QUERY;

                foreach ($hazard_ids as $hazard_id) {
                    $this->db->run($insert_query, [
                        ':chemical_id' => $chemical_id,
                        ':hazard_id' => $hazard_id
                    ]);
                }
            }

            $this->db->dbconnection->commit();
            return true;
        } catch (Exception $e) {
            $this->db->dbconnection->rollBack();
            error_log("Error updating chemical WHMIS hazards: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Add WHMIS hazards when creating a new chemical
     * 
     * @param int $chemical_id ID of the chemical
     * @param array $hazard_ids Array of WHMIS hazard IDs to associate with the chemical
     * @return bool True on success, false on failure
     */
    public function add_chemical_whmis_hazards($chemical_id, $hazard_ids) {
        try {
            if (empty($hazard_ids)) {
                return true; // No hazards to add
            }

            $this->db->dbconnection->beginTransaction();

            $insert_query = <<<QUERY
                INSERT INTO chemical_whmis (chemical_id, whmis_hazard_id)
                VALUES (:chemical_id, :hazard_id)
            QUERY;

            foreach ($hazard_ids as $hazard_id) {
                $this->db->run($insert_query, [
                    ':chemical_id' => $chemical_id,
                    ':hazard_id' => $hazard_id
                ]);
            }

            $this->db->dbconnection->commit();
            return true;
        } catch (Exception $e) {
            if ($this->db->dbconnection->inTransaction()) {
                $this->db->dbconnection->rollBack();
            }
            error_log("Error adding chemical WHMIS hazards: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Search chemicals with combined filters for name, CAS, barcode, and location
     * @param string $chemicalName Chemical name to search for
     * @param string $casNumber CAS number to search for
     * @param string $barcode Barcode to search for
     * @param array $locationFilters Location filters (room, cabinet, shelf)
     * @return array Array of matching chemicals
     */
    public function search_chemicals_with_combined_filters($chemicalName, $casNumber, $barcode, $locationFilters) {
        $params = [];
        $conditions = [];

        // Add non-empty chemical search conditions
        if (!empty($chemicalName)) {
            $conditions[] = "c.chemical_name LIKE :chemical_name";
            $params[':chemical_name'] = '%' . $chemicalName . '%';
        }

        if (!empty($casNumber)) {
            $conditions[] = "c.cas_number LIKE :cas_number";
            $params[':cas_number'] = '%' . $casNumber . '%';
        }

        if (!empty($barcode)) {
            $conditions[] = "c.barcode LIKE :barcode";
            $params[':barcode'] = '%' . $barcode . '%';
        }

        // Only add location filters if they contain non-empty values
        foreach ($locationFilters as $field => $value) {
            if (!empty(trim($value))) {
                $conditions[] = "l.$field LIKE :$field";
                $params[":$field"] = '%' . trim($value) . '%';
            }
        }

        // If no conditions were set, we'll return all chemicals (no WHERE clause)
        $whereClause = !empty($conditions) ? "WHERE " . implode(" AND ", $conditions) : "";

        $query = <<<QUERY
            SELECT 
                c.id,
                c.chemical_name,
                c.cas_number,
                c.barcode,
                c.quantity,
                c.quantity_unit,
                c.bottle_size,
                c.bottle_size_unit,
                l.room,
                l.cabinet,
                l.shelf
            FROM chemicals c
            JOIN locations l ON c.location_id = l.id
            $whereClause
            ORDER BY c.chemical_name ASC
        QUERY;

        return $this->db->run($query, $params)->fetchAll();
    }

    /**
     * Get all chemical hazards grouped by chemical ID
     * @return array Hazards organized by chemical ID
     */
    public function get_all_chemical_hazards_grouped() {
        try {
            $query = <<<SQL
                SELECT 
                    cw.chemical_id,
                    wh.id as hazard_id, 
                    wh.hazard_code, 
                    wh.hazard_name, 
                    wh.hazard_description, 
                    wh.hazard_symbol_path
                FROM chemical_whmis cw
                JOIN whmis_hazards wh ON cw.whmis_hazard_id = wh.id
                ORDER BY cw.chemical_id
            SQL;

            $hazards = $this->db->run($query)->fetchAll(PDO::FETCH_ASSOC);

            // Group hazards by chemical ID for easier client-side lookup
            $hazardsByChemical = [];
            foreach ($hazards as $hazard) {
                $chemicalId = $hazard['chemical_id'];
                if (!isset($hazardsByChemical[$chemicalId])) {
                    $hazardsByChemical[$chemicalId] = [];
                }
                $hazardsByChemical[$chemicalId][] = [
                    'id' => $hazard['hazard_id'],
                    'hazard_code' => $hazard['hazard_code'],
                    'hazard_name' => $hazard['hazard_name'],
                    'hazard_description' => $hazard['hazard_description'],
                    'hazard_symbol_path' => $hazard['hazard_symbol_path']
                ];
            }

            return $hazardsByChemical;
        } catch (Exception $e) {
            error_log("Error in get_all_chemical_hazards_grouped: " . $e->getMessage());
            return [];
        }
    }
}
