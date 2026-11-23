################################################################################
# patch_monorepo.ps1
# Cập nhật đường dẫn require/include trong tất cả file PHP đã di chuyển
################################################################################
$base = "d:\Exam\htdocs\web_ql_nongsan"

function PatchFile([string]$path, [hashtable]$subs) {
    if (-not (Test-Path $path)) { Write-Warning "NOT FOUND: $path"; return }
    $c = [System.IO.File]::ReadAllText($path, [System.Text.Encoding]::UTF8)
    foreach ($old in $subs.Keys) {
        $c = $c.Replace($old, $subs[$old])
    }
    [System.IO.File]::WriteAllText($path, $c, [System.Text.Encoding]::UTF8)
    Write-Host "PATCHED: $path"
}

function PrependBootstrap([string]$path, [string]$bootstrapLine) {
    if (-not (Test-Path $path)) { Write-Warning "NOT FOUND: $path"; return }
    $c = [System.IO.File]::ReadAllText($path, [System.Text.Encoding]::UTF8)
    if ($c -notmatch "bootstrap\.php") {
        $c = $c -replace "(<\?php)", "`$1`n$bootstrapLine"
        [System.IO.File]::WriteAllText($path, $c, [System.Text.Encoding]::UTF8)
        Write-Host "BOOTSTRAP ADDED: $path"
    } else {
        Write-Host "BOOTSTRAP ALREADY EXISTS: $path"
    }
}

# ============================================================
# 1. frontend/layouts/header.php
# ============================================================
PatchFile "$base\frontend\layouts\header.php" @{
    "require_once 'Database.php';" = "require_once DB_PATH;"
}
PrependBootstrap "$base\frontend\layouts\header.php" "require_once __DIR__ . '/../../libs/common-lib/bootstrap.php';"

# ============================================================
# 2. frontend/pages/index.php
# ============================================================
PatchFile "$base\frontend\pages\index.php" @{
    "require_once 'Database.php';" = "require_once DB_PATH;"
    "include 'header.php';"        = "include LAYOUTS_PATH . '/header.php';"
    "include 'footer.php';"        = "include LAYOUTS_PATH . '/footer.php';"
    "include('header.php');"       = "include LAYOUTS_PATH . '/header.php';"
    "include('footer.php');"       = "include LAYOUTS_PATH . '/footer.php';"
}
PrependBootstrap "$base\frontend\pages\index.php" "require_once __DIR__ . '/../../libs/common-lib/bootstrap.php';"

# ============================================================
# 3. frontend/pages/gioi_thieu.php & lien_he.php
# ============================================================
foreach ($f in @("gioi_thieu.php","lien_he.php")) {
    PatchFile "$base\frontend\pages\$f" @{
        "require_once 'Database.php';" = "require_once DB_PATH;"
        "include 'header.php';"        = "include LAYOUTS_PATH . '/header.php';"
        "include 'footer.php';"        = "include LAYOUTS_PATH . '/footer.php';"
        "include('header.php');"       = "include LAYOUTS_PATH . '/header.php';"
        "include('footer.php');"       = "include LAYOUTS_PATH . '/footer.php';"
    }
    PrependBootstrap "$base\frontend\pages\$f" "require_once __DIR__ . '/../../libs/common-lib/bootstrap.php';"
}

# ============================================================
# 4. services/auth-service/
# ============================================================
$authSvc = "$base\services\auth-service"
$authBS  = "require_once __DIR__ . '/../../libs/common-lib/bootstrap.php';"

PatchFile "$authSvc\login.php" @{
    "require_once 'Database.php';"   = "require_once DB_PATH;"
    "require_once 'google_config.php';" = "require_once GOOGLE_CONFIG_PATH;"
    "include 'header.php';"          = "include LAYOUTS_PATH . '/header.php';"
    "include 'footer.php';"          = "include LAYOUTS_PATH . '/footer.php';"
    "include('header.php');"         = "include LAYOUTS_PATH . '/header.php';"
    "include('footer.php');"         = "include LAYOUTS_PATH . '/footer.php';"
}
PrependBootstrap "$authSvc\login.php" $authBS

PatchFile "$authSvc\dang_ky.php" @{
    "require_once 'Database.php';"   = "require_once DB_PATH;"
    "include 'header.php';"          = "include LAYOUTS_PATH . '/header.php';"
    "include 'footer.php';"          = "include LAYOUTS_PATH . '/footer.php';"
    "include('header.php');"         = "include LAYOUTS_PATH . '/header.php';"
    "include('footer.php');"         = "include LAYOUTS_PATH . '/footer.php';"
    "`$upload_dir = 'uploads/users/';"  = "`$upload_dir = UPLOADS_PATH . '/users/';"
    "`$upload_dir = `"uploads/users/`";" = "`$upload_dir = UPLOADS_PATH . '/users/';"
}
PrependBootstrap "$authSvc\dang_ky.php" $authBS

PatchFile "$authSvc\quen_mat_khau.php" @{
    "require_once 'Database.php';"     = "require_once DB_PATH;"
    "require 'PHPMailer/Exception.php';" = "require PHPMAILER_PATH . '/Exception.php';"
    "require 'PHPMailer/PHPMailer.php';" = "require PHPMAILER_PATH . '/PHPMailer.php';"
    "require 'PHPMailer/SMTP.php';"     = "require PHPMAILER_PATH . '/SMTP.php';"
    "include 'header.php';"            = "include LAYOUTS_PATH . '/header.php';"
    "include 'footer.php';"            = "include LAYOUTS_PATH . '/footer.php';"
    "include('header.php');"           = "include LAYOUTS_PATH . '/header.php';"
    "include('footer.php');"           = "include LAYOUTS_PATH . '/footer.php';"
}
PrependBootstrap "$authSvc\quen_mat_khau.php" $authBS

PatchFile "$authSvc\dat_lai_mat_khau.php" @{
    "require_once 'Database.php';"  = "require_once DB_PATH;"
    "include 'header.php';"         = "include LAYOUTS_PATH . '/header.php';"
    "include 'footer.php';"         = "include LAYOUTS_PATH . '/footer.php';"
    "include('header.php');"        = "include LAYOUTS_PATH . '/header.php';"
    "include('footer.php');"        = "include LAYOUTS_PATH . '/footer.php';"
}
PrependBootstrap "$authSvc\dat_lai_mat_khau.php" $authBS

PatchFile "$authSvc\google_callback.php" @{
    "require_once 'Database.php';"      = "require_once DB_PATH;"
    "require_once 'google_config.php';" = "require_once GOOGLE_CONFIG_PATH;"
    "include 'header.php';"             = "include LAYOUTS_PATH . '/header.php';"
    "include 'footer.php';"             = "include LAYOUTS_PATH . '/footer.php';"
    "include('header.php');"            = "include LAYOUTS_PATH . '/header.php';"
    "include('footer.php');"            = "include LAYOUTS_PATH . '/footer.php';"
}
PrependBootstrap "$authSvc\google_callback.php" $authBS

PatchFile "$authSvc\admin_login.php" @{
    "require_once 'Database.php';"  = "require_once DB_PATH;"
    "include 'header.php';"         = "include LAYOUTS_PATH . '/header.php';"
    "include 'footer.php';"         = "include LAYOUTS_PATH . '/footer.php';"
    "include('header.php');"        = "include LAYOUTS_PATH . '/header.php';"
    "include('footer.php');"        = "include LAYOUTS_PATH . '/footer.php';"
}
PrependBootstrap "$authSvc\admin_login.php" $authBS

# ============================================================
# 5. services/user-service/
# ============================================================
$userSvc = "$base\services\user-service"
$userBS  = "require_once __DIR__ . '/../../libs/common-lib/bootstrap.php';"

PatchFile "$userSvc\cap_nhat_ho_so.php" @{
    "require_once 'Database.php';"           = "require_once DB_PATH;"
    "include 'header.php';"                  = "include LAYOUTS_PATH . '/header.php';"
    "include 'footer.php';"                  = "include LAYOUTS_PATH . '/footer.php';"
    "include('header.php');"                 = "include LAYOUTS_PATH . '/header.php';"
    "include('footer.php');"                 = "include LAYOUTS_PATH . '/footer.php';"
    "`$upload_dir = 'uploads/users/';"       = "`$upload_dir = UPLOADS_PATH . '/users/';"
    "`$upload_dir = `"uploads/users/`";"     = "`$upload_dir = UPLOADS_PATH . '/users/';"
}
PrependBootstrap "$userSvc\cap_nhat_ho_so.php" $userBS

PatchFile "$userSvc\create_user.php" @{
    "require_once 'Database.php';"  = "require_once DB_PATH;"
    "include 'header.php';"         = "include LAYOUTS_PATH . '/header.php';"
    "include 'footer.php';"         = "include LAYOUTS_PATH . '/footer.php';"
    "include('header.php');"        = "include LAYOUTS_PATH . '/header.php';"
    "include('footer.php');"        = "include LAYOUTS_PATH . '/footer.php';"
}
PrependBootstrap "$userSvc\create_user.php" $userBS

PatchFile "$userSvc\admin_users.php" @{
    "require_once 'Database.php';"  = "require_once DB_PATH;"
    "include 'header.php';"         = "include LAYOUTS_PATH . '/header.php';"
    "include 'footer.php';"         = "include LAYOUTS_PATH . '/footer.php';"
    "include('header.php');"        = "include LAYOUTS_PATH . '/header.php';"
    "include('footer.php');"        = "include LAYOUTS_PATH . '/footer.php';"
}
PrependBootstrap "$userSvc\admin_users.php" $userBS

# ============================================================
# 6. services/product-service/
# ============================================================
$prodSvc = "$base\services\product-service"
$prodBS  = "require_once __DIR__ . '/../../libs/common-lib/bootstrap.php';"

foreach ($f in @("chi_tiet.php","quan_ly_san_pham.php","them_nongsan.php","admin_all_products.php","admin_approve.php","admin_categories.php","admin_flashsale.php")) {
    PatchFile "$prodSvc\$f" @{
        "require_once 'Database.php';"            = "require_once DB_PATH;"
        "include 'header.php';"                   = "include LAYOUTS_PATH . '/header.php';"
        "include 'footer.php';"                   = "include LAYOUTS_PATH . '/footer.php';"
        "include('header.php');"                  = "include LAYOUTS_PATH . '/header.php';"
        "include('footer.php');"                  = "include LAYOUTS_PATH . '/footer.php';"
        "`$upload_dir = 'uploads/';"              = "`$upload_dir = UPLOADS_PATH . '/';"
        "`$upload_dir = `"uploads/`";"            = "`$upload_dir = UPLOADS_PATH . '/';"
        "`$upload_dir = 'uploads/bien_lai/';"     = "`$upload_dir = UPLOADS_PATH . '/bien_lai/';"
    }
    PrependBootstrap "$prodSvc\$f" $prodBS
}

# ============================================================
# 7. services/order-service/
# ============================================================
$orderSvc = "$base\services\order-service"
$orderBS  = "require_once __DIR__ . '/../../libs/common-lib/bootstrap.php';"

foreach ($f in @("gio_hang.php","dat_hang.php","lich_su_mua_hang.php","quan_ly_don_hang.php","admin_all_orders.php")) {
    PatchFile "$orderSvc\$f" @{
        "require_once 'Database.php';"  = "require_once DB_PATH;"
        "include 'header.php';"         = "include LAYOUTS_PATH . '/header.php';"
        "include 'footer.php';"         = "include LAYOUTS_PATH . '/footer.php';"
        "include('header.php');"        = "include LAYOUTS_PATH . '/header.php';"
        "include('footer.php');"        = "include LAYOUTS_PATH . '/footer.php';"
    }
    PrependBootstrap "$orderSvc\$f" $orderBS
}

# ============================================================
# 8. services/payment-service/
# ============================================================
$paymentSvc = "$base\services\payment-service"
$paymentBS  = "require_once __DIR__ . '/../../libs/common-lib/bootstrap.php';"

foreach ($f in @("vnpay_create_payment.php","vnpay_return.php","vi_chu_vuon.php","admin_doi_soat.php","admin_rut_tien.php")) {
    PatchFile "$paymentSvc\$f" @{
        "require_once 'Database.php';"            = "require_once DB_PATH;"
        "include 'header.php';"                   = "include LAYOUTS_PATH . '/header.php';"
        "include 'footer.php';"                   = "include LAYOUTS_PATH . '/footer.php';"
        "include('header.php');"                  = "include LAYOUTS_PATH . '/header.php';"
        "include('footer.php');"                  = "include LAYOUTS_PATH . '/footer.php';"
        "`$upload_dir = 'uploads/bien_lai/';"     = "`$upload_dir = UPLOADS_PATH . '/bien_lai/';"
        "`$upload_dir = `"uploads/bien_lai/`";"   = "`$upload_dir = UPLOADS_PATH . '/bien_lai/';"
    }
    PrependBootstrap "$paymentSvc\$f" $paymentBS
}

# ============================================================
# 9. services/pricing-service/
# ============================================================
$pricingSvc = "$base\services\pricing-service"
$pricingBS  = "require_once __DIR__ . '/../../libs/common-lib/bootstrap.php';"

foreach ($f in @("api_voucher.php","admin_vouchers.php")) {
    PatchFile "$pricingSvc\$f" @{
        "require_once 'Database.php';"  = "require_once DB_PATH;"
        "include 'header.php';"         = "include LAYOUTS_PATH . '/header.php';"
        "include 'footer.php';"         = "include LAYOUTS_PATH . '/footer.php';"
        "include('header.php');"        = "include LAYOUTS_PATH . '/header.php';"
        "include('footer.php');"        = "include LAYOUTS_PATH . '/footer.php';"
    }
    PrependBootstrap "$pricingSvc\$f" $pricingBS
}

# ============================================================
# 10. services/review-service/
# ============================================================
PatchFile "$base\services\review-service\danh_gia.php" @{
    "require_once 'Database.php';"  = "require_once DB_PATH;"
    "include 'header.php';"         = "include LAYOUTS_PATH . '/header.php';"
    "include 'footer.php';"         = "include LAYOUTS_PATH . '/footer.php';"
    "include('header.php');"        = "include LAYOUTS_PATH . '/header.php';"
    "include('footer.php');"        = "include LAYOUTS_PATH . '/footer.php';"
}
PrependBootstrap "$base\services\review-service\danh_gia.php" "require_once __DIR__ . '/../../libs/common-lib/bootstrap.php';"

# ============================================================
# 11. services/admin-service/
# ============================================================
$adminSvc = "$base\services\admin-service"
$adminBS  = "require_once __DIR__ . '/../../libs/common-lib/bootstrap.php';"

foreach ($f in @("admin_dashboard.php","admin_overview.php","admin_settings.php","admin_ho_tro.php","admin_thong_bao.php","admin_tin_hot.php")) {
    PatchFile "$adminSvc\$f" @{
        "require_once 'Database.php';"  = "require_once DB_PATH;"
        "include 'header.php';"         = "include LAYOUTS_PATH . '/header.php';"
        "include 'footer.php';"         = "include LAYOUTS_PATH . '/footer.php';"
        "include('header.php');"        = "include LAYOUTS_PATH . '/header.php';"
        "include('footer.php');"        = "include LAYOUTS_PATH . '/footer.php';"
    }
    PrependBootstrap "$adminSvc\$f" $adminBS
}

# ============================================================
# 12. admin_dashboard.php: Đặc biệt - có include động "admin_{$page}.php"
# Cần trỏ sang đúng service paths
# ============================================================
$dashFile = "$adminSvc\admin_dashboard.php"
$c = [System.IO.File]::ReadAllText($dashFile, [System.Text.Encoding]::UTF8)

# Thay include "admin_{$page}.php" bằng logic tìm trong đúng service
$oldInclude = 'include "admin_{$page}.php";'
$newInclude = @'
// Tìm file admin_{$page}.php trong tất cả services
$page_file = null;
$search_dirs = [
    SERVICES_PATH . '/product-service',
    SERVICES_PATH . '/order-service',
    SERVICES_PATH . '/payment-service',
    SERVICES_PATH . '/pricing-service',
    SERVICES_PATH . '/user-service',
    SERVICES_PATH . '/admin-service',
];
foreach ($search_dirs as $dir) {
    $candidate = $dir . "/admin_{$page}.php";
    if (file_exists($candidate)) { $page_file = $candidate; break; }
}
if ($page_file) { include $page_file; } else { echo "<p>Trang không tìm thấy: admin_{$page}.php</p>"; }
'@

$c = $c.Replace($oldInclude, $newInclude)
[System.IO.File]::WriteAllText($dashFile, $c, [System.Text.Encoding]::UTF8)
Write-Host "PATCHED admin_dashboard dynamic include"

# ============================================================
# 13. scripts/
# ============================================================
$scriptsBS = "require_once __DIR__ . '/../libs/common-lib/bootstrap.php';"
foreach ($f in @("tao_data_test.php","tao_tai_khoan_mau.php","test_login.php")) {
    PatchFile "$base\scripts\$f" @{
        "require_once 'Database.php';"  = "require_once DB_PATH;"
        "include 'header.php';"         = "include LAYOUTS_PATH . '/header.php';"
        "include 'footer.php';"         = "include LAYOUTS_PATH . '/footer.php';"
        "include('header.php');"        = "include LAYOUTS_PATH . '/header.php';"
        "include('footer.php');"        = "include LAYOUTS_PATH . '/footer.php';"
    }
    PrependBootstrap "$base\scripts\$f" $scriptsBS
}

Write-Host ""
Write-Host "============================================"
Write-Host "ALL PATCHES COMPLETE"
Write-Host "============================================"
