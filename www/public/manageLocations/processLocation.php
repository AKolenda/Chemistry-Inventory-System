<?php
require_once "../../database/admin-helper.php";
require_once "../../database/database-helper.php";

check_super_admin_privileges();
$user = htmlspecialchars($_SESSION['username']);
$helper = new DatabaseHelper();

try {
    $action = $_POST['action'] ?? '';

    switch ($action) {
        case 'new':
            // Validate required fields
            $requiredFields = ['lab_space', 'room', 'cabinet', 'shelf'];
            foreach ($requiredFields as $field) {
                if (empty($_POST[$field])) {
                    throw new Exception("Missing required field: $field");
                }
            }

            $locationData = [
                'lab_space' => trim($_POST['lab_space']),
                'room' => trim($_POST['room']),
                'cabinet' => trim($_POST['cabinet']),
                'shelf' => trim($_POST['shelf'])
            ];

            $result = $helper->create_new_location($locationData, $user);
            if (!$result['success']) {
                throw new Exception($result['message']);
            }

            $_SESSION['message'] = "Location created successfully";
            $_SESSION['message_type'] = "success";
            break;

        case 'edit':
            if (empty($_POST['location_id'])) {
                throw new Exception('No location ID provided');
            }

            $locationData = [
                'lab_space' => trim($_POST['lab_space']),
                'room' => trim($_POST['room']),
                'cabinet' => trim($_POST['cabinet']),
                'shelf' => trim($_POST['shelf'])
            ];

            $result = $helper->update_or_merge_location(
                $_POST['location_id'],
                $locationData,
                $user
            );

            if (!$result['success']) {
                throw new Exception($result['message']);
            }

            $_SESSION['message'] = $result['message'];
            $_SESSION['message_type'] = "success";
            break;

        case 'delete':
            if (empty($_POST['location_id'])) {
                throw new Exception('No location ID provided');
            }

            $location_id = $_POST['location_id'];
            $delete_action = $_POST['delete_action'] ?? 'delete';
            $new_location_id = $_POST['new_location_id'] ?? null;
            $move_confirmed = isset($_POST['move_action_field']) && $_POST['move_action_field'] === 'true';

            // Force move action if we have a new location ID and move_action_field is set
            if (!empty($new_location_id) && $move_confirmed) {
                $delete_action = 'move';
            }

            // If move action is selected and we have a destination
            if ($delete_action === 'move' && !empty($new_location_id)) {
                // Use the dedicated database helper method
                $result = $helper->move_chemicals_and_delete_location(
                    $location_id,
                    $new_location_id,
                    $user
                );

                if ($result['success']) {
                    $_SESSION['message'] = "Location deleted successfully and {$result['movedCount']} chemicals moved to the new location";
                    $_SESSION['message_type'] = "success";
                    header('Location: ./manageLocations.php');
                    exit();
                } else {
                    throw new Exception($result['message']);
                }
            } else {
                // Use the standard helper method for simple deletion
                $result = $helper->handle_location_deletion(
                    $location_id,
                    $delete_action,
                    $user,
                    $new_location_id
                );

                if (!$result['success']) {
                    throw new Exception($result['message']);
                }

                $_SESSION['message'] = "Location deleted successfully" .
                    ($delete_action === 'move' ? " and chemicals moved" : "");
                $_SESSION['message_type'] = "success";
            }
            break;

        default:
            throw new Exception('Invalid action specified');
    }

    header('Location: ./manageLocations.php');
    exit();
} catch (Exception $e) {
    $_SESSION['message'] = $e->getMessage();
    $_SESSION['message_type'] = "error";
    header('Location: ./manageLocations.php');
    exit();
}
