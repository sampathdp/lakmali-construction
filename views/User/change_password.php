<?php
require_once '../../config/config.php';
require_once '../../classes/Includes.php';

// Check if user is logged in
if (!isLoggedIn()) {
    header('Location: ' . BASE_URL . 'views/auth/login.php');
    exit;
}

$pageTitle = 'Change Password';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?> | <?php echo APP_NAME; ?></title>
    <?php include '../../includes/main-css.php'; ?>
    <style>
        :root {
            --primary-color: #4361ee;
            --text-main: #2b3674;
            --text-muted: #a3aed0;
            --card-shadow: 0 10px 30px rgba(0, 0, 0, 0.03);
            --transition: all 0.25s ease;
        }

        body {
            background-color: #f4f7fe;
            color: var(--text-main);
            font-family: 'Outfit', sans-serif;
        }

        .content {
            margin-top: 60px;
            padding: 1.5rem;
        }

        .header-card {
            background: #fff;
            border-radius: 20px;
            box-shadow: var(--card-shadow);
            margin-bottom: 2rem;
            padding: 1.8rem 2.5rem;
            border-left: 5px solid var(--primary-color);
            position: relative;
            overflow: hidden;
        }

        .page-title {
            font-size: 1.5rem;
            font-weight: 800;
            margin-bottom: 0.2rem;
            color: var(--text-main);
        }

        .page-subtitle {
            color: var(--text-muted);
            font-size: 0.9rem;
            font-weight: 500;
        }

        .settings-card {
            background: #fff;
            border-radius: 20px;
            box-shadow: var(--card-shadow);
            max-width: 600px;
            margin: 0 auto;
            padding: 2.5rem;
        }

        .form-label {
            font-size: 0.85rem;
            font-weight: 700;
            color: var(--text-main);
            margin-bottom: 0.5rem;
        }

        .form-control {
            border-radius: 12px;
            border: 1px solid #e0e5f2;
            padding: 0.75rem 1rem;
            font-weight: 500;
            font-size: 1rem;
            color: var(--text-main);
            background-color: #fff;
            transition: var(--transition);
        }

        .form-control:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 4px rgba(67, 97, 238, 0.1);
        }

        .input-group-text {
            background-color: #f4f7fe;
            border: 1px solid #e0e5f2;
            border-right: none;
            border-radius: 12px 0 0 12px;
            color: var(--text-muted);
            padding: 0 1.2rem;
        }

        .input-group .form-control {
            border-left: none;
            border-radius: 0 12px 12px 0;
        }

        .btn-save {
            background: var(--primary-color);
            color: #fff;
            border: none;
            border-radius: 12px;
            padding: 0.8rem 2rem;
            font-weight: 700;
            font-size: 1rem;
            width: 100%;
            margin-top: 1rem;
            transition: var(--transition);
        }

        .btn-save:hover {
            background: #3a56d4;
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(67, 97, 238, 0.2);
        }

        .password-toggle {
            cursor: pointer;
            color: var(--text-muted);
            transition: var(--transition);
        }

        .password-toggle:hover {
            color: var(--primary-color);
        }
    </style>
</head>
<body class="animate-fade-in">
    <div class="wrapper">
        <?php include '../../includes/sidebar.php'; ?>
        <div class="main-panel">
            <?php include '../../includes/header.php'; ?>
            <div class="content">
                <div class="container-fluid">
                    <!-- Header Card -->
                    <div class="header-card animate__animated animate__fadeIn">
                        <h1 class="page-title">Security Settings</h1>
                        <p class="page-subtitle mb-0">Update your account password to stay secure</p>
                    </div>

                    <div class="settings-card animate__animated animate__fadeInUp">
                        <div class="text-center mb-5">
                            <div class="icon-shape bg-light-primary rounded-circle p-4 d-inline-block mb-3" style="background: rgba(67, 97, 238, 0.05);">
                                <i class="fas fa-shield-alt fa-3x text-primary"></i>
                            </div>
                            <h4 class="fw-bold">Change Password</h4>
                            <p class="text-muted small">Enter your current password and choose a new one</p>
                        </div>

                        <form id="changePasswordForm">
                            <div class="mb-4">
                                <label class="form-label">Current Password</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="fas fa-lock"></i></span>
                                    <input type="password" class="form-control" name="current_password" required placeholder="••••••••">
                                </div>
                            </div>

                            <div class="mb-4">
                                <label class="form-label">New Password</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="fas fa-key"></i></span>
                                    <input type="password" class="form-control" name="new_password" required placeholder="New password">
                                    <span class="input-group-text"><i class="fas fa-eye password-toggle"></i></span>
                                </div>
                                <div class="form-text small">Minimum 6 characters required</div>
                            </div>

                            <div class="mb-5">
                                <label class="form-label">Confirm New Password</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="fas fa-check-circle"></i></span>
                                    <input type="password" class="form-control" name="confirm_password" required placeholder="Confirm new password">
                                </div>
                            </div>

                            <button type="submit" class="btn btn-save" id="submitBtn">
                                <i class="fas fa-sync-alt me-2"></i> Update Password
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php include '../../includes/main-js.php'; ?>
    <script src="<?php echo ajax_asset('js/change_password.js'); ?>"></script>
</body>
</html>
