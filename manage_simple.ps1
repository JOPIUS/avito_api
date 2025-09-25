# Avito API Parser - PowerShell Interface
Write-Host "Avito API Parser - PowerShell Interface" -ForegroundColor Green
Write-Host "=======================================" -ForegroundColor Green
Write-Host ""

# Test dependencies
function Test-Dependencies {
    Write-Host "Checking dependencies..." -ForegroundColor Yellow
    
    try {
        $phpVersion = php -v 2>$null
        if ($phpVersion) {
            Write-Host "PHP is installed" -ForegroundColor Green
        }
    } catch {
        Write-Host "PHP not found" -ForegroundColor Red
        return $false
    }
    
    try {
        $composerVersion = composer --version 2>$null
        if ($composerVersion) {
            Write-Host "Composer is installed" -ForegroundColor Green
        }
    } catch {
        Write-Host "Composer not found" -ForegroundColor Red
        return $false
    }
    
    if (Test-Path "vendor") {
        Write-Host "Dependencies are installed" -ForegroundColor Green
    } else {
        Write-Host "Installing dependencies..." -ForegroundColor Yellow
        composer install
    }
    
    return $true
}

# Test API
function Test-API {
    Write-Host "Testing API authorization..." -ForegroundColor Yellow
    php examples/correct_auth_example.php
    Write-Host ""
}

# Demo search
function Show-SearchDemo {
    Write-Host "Resume search demonstration..." -ForegroundColor Yellow
    
    Write-Host "Searching for programmers in Moscow:" -ForegroundColor Cyan
    php cli/main.php search --query "programmer" --location 637640 --limit 3 --format json
    Write-Host ""
    
    Write-Host "Searching for doctors in St. Petersburg:" -ForegroundColor Cyan  
    php cli/main.php search --query "doctor" --location 637680 --limit 3 --format json
    Write-Host ""
}

# Main menu
function Show-Menu {
    Write-Host "Choose action:" -ForegroundColor Cyan
    Write-Host "1. Check dependencies" -ForegroundColor White
    Write-Host "2. Test API authorization" -ForegroundColor White
    Write-Host "3. Search demonstration" -ForegroundColor White
    Write-Host "4. Show CLI help" -ForegroundColor White
    Write-Host "0. Exit" -ForegroundColor White
    Write-Host ""
}

# Main loop
do {
    Show-Menu
    $choice = Read-Host "Your choice"
    
    switch ($choice) {
        "1" { Test-Dependencies }
        "2" { Test-API }
        "3" { Show-SearchDemo }
        "4" { php cli/main.php --help }
        "0" { 
            Write-Host "Goodbye!" -ForegroundColor Green
            break 
        }
        default { Write-Host "Invalid choice" -ForegroundColor Red }
    }
    
    if ($choice -ne "0") {
        Write-Host ""
        Write-Host "Press Enter to continue..." -ForegroundColor Gray
        Read-Host
        Clear-Host
        Write-Host "Avito API Parser - PowerShell Interface" -ForegroundColor Green
        Write-Host "=======================================" -ForegroundColor Green
        Write-Host ""
    }
} while ($choice -ne "0")