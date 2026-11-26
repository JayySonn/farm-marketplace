$base = 'd:\Exam\htdocs\web_ql_nongsan'

function Fix-PhpFile([string]$path, [bool]$removeClosingTag = $true) {
    if (-not (Test-Path $path)) { Write-Warning "NOT FOUND: $path"; return }

    # --- 1. Xoa BOM (EF BB BF) neu co ---
    $bytes = [System.IO.File]::ReadAllBytes($path)
    if ($bytes.Length -ge 3 -and $bytes[0] -eq 0xEF -and $bytes[1] -eq 0xBB -and $bytes[2] -eq 0xBF) {
        $bytes = $bytes[3..($bytes.Length - 1)]
        [System.IO.File]::WriteAllBytes($path, $bytes)
        Write-Host "  BOM removed"
    }

    # --- 2. Doc lai noi dung ---
    $utf8NoBom = [System.Text.UTF8Encoding]::new($false)
    $content = [System.IO.File]::ReadAllText($path, $utf8NoBom)

    # --- 3. Xoa khoang trang / newline truoc <?php ---
    $content = [System.Text.RegularExpressions.Regex]::Replace($content, '^\s*(<\?php)', '$1')

    # --- 4. Xoa the dong ?> o cuoi file ---
    if ($removeClosingTag) {
        $content = [System.Text.RegularExpressions.Regex]::Replace($content, '\?>\s*$', '')
    }

    # --- 5. Dam bao cuoi file la newline ---
    $content = $content.TrimEnd() + "`n"

    # --- 6. Ghi lai UTF-8 khong BOM ---
    [System.IO.File]::WriteAllText($path, $content, $utf8NoBom)
    Write-Host "  OK: $path"
}

Write-Host "--- Fixing bootstrap.php ---"
Fix-PhpFile "$base\libs\common-lib\bootstrap.php"

Write-Host "--- Fixing Database.php ---"
Fix-PhpFile "$base\libs\common-lib\Database.php"

Write-Host "--- Fixing google_config.php ---"
Fix-PhpFile "$base\libs\common-lib\google_config.php"

Write-Host "--- Fixing header.php ---"
Fix-PhpFile "$base\frontend\layouts\header.php"

Write-Host "--- Fixing index.php (front controller) ---"
Fix-PhpFile "$base\services\api-gateway\public\index.php"

Write-Host "ALL DONE"
