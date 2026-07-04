<?php
require_once __DIR__ . '/../../classes/Includes.php';
requirePagePermission('View');

$companyId = $_SESSION['company_id'] ?? 1;
$profile = new CompanyProfile();
$profile->loadByCompanyId($companyId);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <title><?php echo APP_NAME; ?> - Company Profile</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0, shrink-to-fit=no" />
    <link rel="icon" href="<?php echo BASE_URL; ?>assets/img/favicon.ico" type="image/x-icon" />
    <?php include '../../includes/main-css.php'; ?>
    <style>
        .theme-option.active {
            border-color: #000 !important;
            box-shadow: 0 0 10px rgba(0,0,0,0.2);
            transform: scale(1.1);
        }
        .theme-option:hover {
            transform: scale(1.05);
        }
        .img-thumbnail {
            background-color: #f8f9fa;
            padding: 10px;
        }
    </style>
</head>
<body>
    <div class="wrapper">
        <?php include '../../includes/sidebar.php'; ?>

        <div class="main-panel">
            <?php include '../../includes/header.php'; ?>

            <div class="container">
                <div class="page-inner">
                    <div class="page-header d-flex justify-content-between align-items-center mb-4">
                        <div>
                            <h3 class="page-title fw-bold">Company Profile</h3>
                            <nav aria-label="breadcrumb">
                                <ol class="breadcrumb mb-0">
                                    <li class="breadcrumb-item"><a href="<?php echo BASE_URL; ?>views/Dashboard/">Dashboard</a></li>
                                    <li class="breadcrumb-item active" aria-current="page">Company Profile</li>
                                </ol>
                            </nav>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-4">
                            <!-- Branding Card -->
                            <div class="card mb-4 shadow-sm border-0">
                                <div class="card-header bg-transparent border-bottom py-3">
                                    <h5 class="card-title mb-0 fw-bold"><i class="fas fa-palette me-2 text-primary"></i>Branding</h5>
                                </div>
                                <div class="card-body text-center p-4">
                                    <!-- Logo Section -->
                                    <div class="mb-4">
                                        <label class="form-label d-block fw-bold mb-3">Company Logo</label>
                                        <div class="position-relative d-inline-block mb-3">
                                            <?php 
                                            $logoSrc = $profile->image_name ? BASE_URL . 'uploads/company/' . $profile->image_name : BASE_URL . 'assets/img/Logo.png';
                                            ?>
                                            <img id="logoPreview" src="<?php echo $logoSrc; ?>" 
                                                 alt="Logo Preview" class="img-thumbnail shadow-sm" style="max-height: 120px; min-width: 120px; max-width: 100%; object-fit: contain;">
                                            <div class="mt-2">
                                                <label for="logoUpload" class="btn btn-sm btn-outline-primary">
                                                    <i class="fas fa-upload me-1"></i>Change Logo
                                                </label>
                                                <input type="file" id="logoUpload" class="d-none" accept="image/*">
                                            </div>
                                        </div>
                                        <small class="text-muted d-block">Recommended size: 300x100px. Max size: 2MB.</small>
                                    </div>

                                    <hr class="my-4 opacity-25">

                                    <!-- Favicon Section -->
                                    <div class="mb-2">
                                        <label class="form-label d-block fw-bold mb-3">Favicon</label>
                                        <div class="position-relative d-inline-block mb-3">
                                            <?php 
                                            $favSrc = $profile->favicon ? BASE_URL . 'uploads/company/' . $profile->favicon : BASE_URL . 'assets/img/favicon.ico';
                                            ?>
                                            <img id="faviconPreview" src="<?php echo $favSrc; ?>" 
                                                 alt="Favicon Preview" class="img-thumbnail shadow-sm" style="height: 48px; width: 48px; object-fit: contain;">
                                            <div class="mt-2">
                                                <label for="faviconUpload" class="btn btn-sm btn-outline-secondary">
                                                    <i class="fas fa-upload me-1"></i>Change Favicon
                                                </label>
                                                <input type="file" id="faviconUpload" class="d-none" accept="image/x-icon,image/png">
                                            </div>
                                        </div>
                                        <small class="text-muted d-block">Recommended size: 32x32px .ico or .png</small>
                                    </div>
                                </div>
                            </div>

                            <!-- Theme Selection Card -->
                            <div class="card shadow-sm border-0">
                                <div class="card-header bg-transparent border-bottom py-3">
                                    <h5 class="card-title mb-0 fw-bold"><i class="fas fa-paint-roller me-2 text-primary"></i>System Theme</h5>
                                </div>
                                <div class="card-body p-4">
                                    <div class="row g-2">
                                        <?php
                                        $themes = [
                                            'default' => '#1a1a2e',
                                            'purple' => '#667eea',
                                            'blue' => '#2193b0',
                                            'green' => '#11998e',
                                            'red' => '#cb2d3e',
                                            'orange' => '#f46b45',
                                            'dark' => '#232526',
                                            'teal' => '#0f2027'
                                        ];
                                        foreach ($themes as $t => $color):
                                            $isActive = ($profile->theme == $t || (!$profile->theme && $t == 'default'));
                                        ?>
                                        <div class="col-3 text-center">
                                            <div class="theme-option <?php echo $isActive ? 'active' : ''; ?>" 
                                                 data-theme="<?php echo $t; ?>" 
                                                 style="background: <?php echo $color; ?>; width: 40px; height: 40px; border-radius: 8px; cursor: pointer; border: 2px solid transparent; margin: 0 auto;">
                                            </div>
                                            <small class="text-capitalize d-block mt-1"><?php echo $t; ?></small>
                                        </div>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-8">
                            <!-- Profile Details Form -->
                            <div class="card shadow-sm border-0">
                                <div class="card-header bg-transparent border-bottom py-3">
                                    <h5 class="card-title mb-0 fw-bold"><i class="fas fa-info-circle me-2 text-primary"></i>Company Information</h5>
                                </div>
                                <div class="card-body p-4">
                                    <form id="companyProfileForm">
                                        <input type="hidden" name="id" value="<?php echo $profile->id; ?>">
                                        <input type="hidden" name="action" value="update">
                                        <input type="hidden" name="theme" id="selectedTheme" value="<?php echo $profile->theme ?: 'default'; ?>">

                                        <div class="row g-3">
                                            <div class="col-md-12">
                                                <label class="form-label fw-bold">Company Name <span class="text-danger">*</span></label>
                                                <input type="text" class="form-control" name="name" required value="<?php echo htmlspecialchars($profile->name ?? ''); ?>" placeholder="Enter company name">
                                            </div>

                                            <div class="col-md-12">
                                                <label class="form-label fw-bold">Address</label>
                                                <textarea class="form-control" name="address" rows="3" placeholder="Enter company address"><?php echo htmlspecialchars($profile->address ?? ''); ?></textarea>
                                            </div>

                                            <div class="col-md-6">
                                                <label class="form-label fw-bold">Email Address</label>
                                                <input type="email" class="form-control" name="email" value="<?php echo htmlspecialchars($profile->email ?? ''); ?>" placeholder="company@example.com">
                                            </div>

                                            <div class="col-md-6">
                                                <label class="form-label fw-bold">Company Code</label>
                                                <input type="text" class="form-control" name="company_code" value="<?php echo htmlspecialchars($profile->company_code ?? ''); ?>" placeholder="e.g. COMP001">
                                            </div>

                                            <div class="col-md-6">
                                                <label class="form-label fw-bold">Primary Mobile</label>
                                                <input type="text" class="form-control" name="mobile_number_1" value="<?php echo htmlspecialchars($profile->mobile_number_1 ?? ''); ?>" placeholder="07XXXXXXXX">
                                            </div>

                                            <div class="col-md-6">
                                                <label class="form-label fw-bold">Secondary Mobile</label>
                                                <input type="text" class="form-control" name="mobile_number_2" value="<?php echo htmlspecialchars($profile->mobile_number_2 ?? ''); ?>" placeholder="07XXXXXXXX">
                                            </div>

                                            <div class="col-12"><hr class="my-3 opacity-25"></div>

                                            <div class="col-md-12">
                                                <div class="form-check form-switch mb-3">
                                                    <input class="form-check-input" type="checkbox" id="isVat" name="is_vat" value="1" <?php echo $profile->is_vat ? 'checked' : ''; ?>>
                                                    <label class="form-check-label fw-bold" for="isVat">VAT Registered</label>
                                                </div>
                                            </div>

                                            <div class="col-md-6">
                                                <label class="form-label fw-bold">Tax Number (VAT/SVAT)</label>
                                                <input type="text" class="form-control" name="tax_number" id="taxNumber" value="<?php echo htmlspecialchars($profile->tax_number ?? ''); ?>" placeholder="Enter tax number">
                                            </div>

                                            <div class="col-md-6">
                                                <label class="form-label fw-bold">Tax Percentage (%)</label>
                                                <input type="number" class="form-control" name="tax_percentage" id="taxPercentage" value="<?php echo htmlspecialchars($profile->tax_percentage ?? 0); ?>" placeholder="e.g. 15">
                                            </div>

                                            <div class="col-md-12">
                                                <label class="form-label fw-bold">Cashbook Opening Balance</label>
                                                <div class="input-group">
                                                    <span class="input-group-text">Rs.</span>
                                                    <input type="number" step="0.01" class="form-control" name="cashbook_opening_balance" value="<?php echo htmlspecialchars($profile->cashbook_opening_balance ?? 0); ?>">
                                                </div>
                                            </div>

                                            <div class="col-12 mt-4">
                                                <button type="submit" class="btn btn-primary px-4 py-2 fw-bold shadow-sm">
                                                    <i class="fas fa-save me-2"></i>Save Company Profile
                                                </button>
                                            </div>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php include '../../includes/main-js.php'; ?>
    <script src="<?php echo ajax_asset('js/company-profile.js'); ?>"></script>
    <script>
    $(document).ready(function() {
        $('.theme-option').on('click', function() {
            $('.theme-option').removeClass('active');
            $(this).addClass('active');
            $('#selectedTheme').val($(this).data('theme'));
        });
    });
    </script>
</body>
</html>
