# Stop the RWKV scheduler started by scripts\start-rwkv.ps1.
#   powershell -ExecutionPolicy Bypass -File scripts\stop-rwkv.ps1
$root = Split-Path -Parent $PSScriptRoot
$pidFile = Join-Path $root 'storage\rwkv\sidecar.pid'

if (-not (Test-Path $pidFile)) {
    Write-Host 'No sidecar.pid found; nothing to stop.'
    exit 0
}

# uv starts python as a child process, so stop the whole tree.
taskkill /PID (Get-Content $pidFile) /T /F | Out-Null
Remove-Item $pidFile
Write-Host 'RWKV scheduler stopped.'
