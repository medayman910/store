param(
    [string]$Branch = "",
    [int]$CheckIntervalSeconds = 3,
    [int]$DebounceSeconds = 5
)

$ProjectDir = $PSScriptRoot
Set-Location $ProjectDir

# 1. Verify Git is installed (or fall back to GitHub Desktop's bundled git.exe)
$gitCmd = Get-Command git -ErrorAction SilentlyContinue
if ($gitCmd) {
    $GitExe = $gitCmd.Source
} else {
    $bundled = Get-ChildItem "$env:LOCALAPPDATA\GitHubDesktop" -Recurse -Filter "git.exe" -ErrorAction SilentlyContinue |
        Where-Object { $_.FullName -like "*\cmd\git.exe" } | Select-Object -First 1
    if ($bundled) {
        $GitExe = $bundled.FullName
        $env:PATH = "$(Split-Path $GitExe);$env:PATH"
    } else {
        Write-Host "[ERROR] Git is not installed or not in PATH." -ForegroundColor Red
        Write-Host "Install Git first: winget install --id Git.Git -e --source winget" -ForegroundColor Yellow
        exit 1
    }
}

# 2. Verify Git repository & origin remote
if (-not (Test-Path "$ProjectDir\.git")) {
    Write-Host "[ERROR] This folder is not initialized as a Git repository yet." -ForegroundColor Red
    Write-Host "Run these commands once:" -ForegroundColor Yellow
    Write-Host "  git init"
    Write-Host "  git branch -M main"
    Write-Host "  git remote add origin https://github.com/<YOUR_USERNAME>/adrin-store.git"
    exit 1
}

$remoteUrl = git remote get-url origin 2>$null
if (-not $remoteUrl) {
    Write-Host "[ERROR] No 'origin' remote found. Run: git remote add origin https://github.com/<YOUR_USERNAME>/adrin-store.git" -ForegroundColor Red
    exit 1
}

if ([string]::IsNullOrWhiteSpace($Branch)) {
    $Branch = (git rev-parse --abbrev-ref HEAD 2>$null).Trim()
    if ([string]::IsNullOrWhiteSpace($Branch) -or $Branch -eq "HEAD") {
        $Branch = "main"
    }
}

Write-Host "==========================================" -ForegroundColor Cyan
Write-Host " ADRIN GitHub Auto-Sync Watcher Active" -ForegroundColor Cyan
Write-Host " Repo   : $remoteUrl" -ForegroundColor Gray
Write-Host " Branch : $Branch" -ForegroundColor Gray
Write-Host " Press Ctrl+C to stop." -ForegroundColor DarkGray
Write-Host "==========================================" -ForegroundColor Cyan

$lastStatus = ""
$lastChangeTime = $null

while ($true) {
    $status = (git status --porcelain 2>$null | Out-String).Trim()

    if (-not [string]::IsNullOrWhiteSpace($status)) {
        if ($status -ne $lastStatus) {
            $lastStatus = $status
            $lastChangeTime = Get-Date
            Write-Host "[$(Get-Date -Format 'HH:mm:ss')] Changes detected. Waiting ${DebounceSeconds}s before syncing..." -ForegroundColor Yellow
        } elseif ($lastChangeTime -and ((Get-Date) - $lastChangeTime).TotalSeconds -ge $DebounceSeconds) {
            $timestamp = Get-Date -Format "yyyy-MM-dd HH:mm:ss"
            Write-Host "[$timestamp] Committing and pushing to origin/$Branch ..." -ForegroundColor Cyan

            git add -A
            git commit -m "Auto-sync ADRIN ($timestamp)" | Out-Null

            if ($LASTEXITCODE -eq 0) {
                git push -u origin $Branch
                if ($LASTEXITCODE -eq 0) {
                    Write-Host "[$(Get-Date -Format 'HH:mm:ss')] Synced cleanly to GitHub (origin/$Branch)." -ForegroundColor Green
                } else {
                    Write-Host "[$(Get-Date -Format 'HH:mm:ss')] Push failed. Check GitHub auth or network." -ForegroundColor Red
                }
            }

            $lastStatus = ""
            $lastChangeTime = $null
        }
    } else {
        $lastStatus = ""
        $lastChangeTime = $null
    }

    Start-Sleep -Seconds $CheckIntervalSeconds
}
