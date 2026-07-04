<?php
// Routed through Includes.php (not just config.php/Database.php/User.php) so this
// state-changing endpoint gets the same global CSRF enforcement as every other
// Ajax/php endpoint — a direct require of individual files here previously bypassed it.
require_once __DIR__ . '/../../classes/Includes.php';

header('Content-Type: application/json');

$userId = $_SESSION['id'] ?? null;
if (!$userId) {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized access.']);
    exit;
}

$action = $_POST['action'] ?? '';

if ($action === 'change_password') {
    $currentPassword = $_POST['current_password'] ?? '';
    $newPassword = $_POST['new_password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    if (empty($currentPassword) || empty($newPassword) || empty($confirmPassword)) {
        echo json_encode(['status' => 'error', 'message' => 'All fields are required.']);
        exit;
    }

    if ($newPassword !== $confirmPassword) {
        echo json_encode(['status' => 'error', 'message' => 'New passwords do not match.']);
        exit;
    }

    // Min length check — uses centralised PASSWORD_MIN_LENGTH from config.php
    if (strlen($newPassword) < PASSWORD_MIN_LENGTH) {
        echo json_encode(['status' => 'error', 'message' => 'Password must be at least ' . PASSWORD_MIN_LENGTH . ' characters long.']);
        exit;
    }

    $user = new User($userId);
    
    // Verify old password
    if (!$user->checkOldPassword($userId, $currentPassword)) {
        echo json_encode(['status' => 'error', 'message' => 'Incorrect current password.']);
        exit;
    }

    // Change password
    if ($user->changePassword($userId, $newPassword)) {
        echo json_encode(['status' => 'success', 'message' => 'Password updated successfully.']);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Failed to update password. Please try again.']);
    }
} else {
    echo json_encode(['status' => 'error', 'message' => 'Invalid action.']);
}
