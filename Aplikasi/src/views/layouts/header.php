<?php
/**
 * Header Layout Component
 * SarprasONE - School Infrastructure Management System
 */

if (!isLoggedIn()) {
    header('Location: /SarprasONE/Aplikasi/public/login.php');
    exit;
}

$currentUser = getCurrentUser();
$currentRole = getCurrentUserRole();
$photoUrl = !empty($currentUser['profile_photo'])
    ? '/SarprasONE/Aplikasi/public/uploads/profiles/' . $currentUser['profile_photo']
    : null;
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>
        <?php echo $pageTitle ?? APP_NAME; ?> -
        <?php echo APP_NAME; ?>
    </title>
    <link rel="stylesheet" href="/SarprasONE/Aplikasi/public/css/style.css">
    <link rel="stylesheet" href="/SarprasONE/Aplikasi/public/css/sidebar-orange.css">
</head>

<body>
    <nav class="navbar">
        <div class="container-fluid">
            <div class="d-flex justify-content-between align-items-center">
                <a href="<?php echo isAdmin() ? '/SarprasONE/Aplikasi/public/admin/dashboard.php' : (isOperator() ? '/SarprasONE/Aplikasi/public/operator/dashboard.php' : '/SarprasONE/Aplikasi/public/user/dashboard.php'); ?>"
                    class="navbar-brand">
                    🏫
                    <?php echo APP_NAME; ?>
                </a>

                <div class="d-flex align-items-center gap-4">
                    <div class="d-flex align-items-center gap-3">
                        <?php if ($photoUrl): ?>
                            <img src="<?php echo $photoUrl; ?>" alt="Profile"
                                style="width: 40px; height: 40px; border-radius: 50%; object-fit: cover; border: 2px solid var(--primary-500); box-shadow: 0 2px 8px rgba(99, 102, 241, 0.3);">
                        <?php else: ?>
                            <div
                                style="width: 40px; height: 40px; border-radius: 50%; background: linear-gradient(135deg, var(--primary-600), var(--primary-700)); display: flex; align-items: center; justify-content: center; color: white; font-weight: 700; font-size: 1.125rem; box-shadow: 0 2px 8px rgba(99, 102, 241, 0.3);">
                                <?php echo strtoupper(substr($currentUser['full_name'], 0, 1)); ?>
                            </div>
                        <?php endif; ?>

                        <div>
                            <div style="font-weight: 600; color: var(--gray-900); font-size: 0.9375rem;">
                                <?php echo htmlspecialchars($currentUser['full_name']); ?>
                            </div>
                            <span class="badge badge-primary" style="font-size: 0.75rem;">
                                <?php echo getRoleLabel($currentRole); ?>
                            </span>
                        </div>
                    </div>
                    <a href="/SarprasONE/Aplikasi/public/logout.php" class="btn btn-danger btn-sm">
                        🚪 Logout
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <div class="dashboard-container">