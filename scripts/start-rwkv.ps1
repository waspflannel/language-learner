# Start the RWKV scheduler sidecar hidden in the background, next to `php artisan serve`.
#   powershell -ExecutionPolicy Bypass -File scripts\start-rwkv.ps1
# Logs go to storage\rwkv\sidecar.log; scripts\stop-rwkv.ps1 stops it.
$ErrorActionPreference = 'Stop'
$root = Split-Path -Parent $PSScriptRoot
$stateDir = Join-Path $root 'storage\rwkv'
$healthUrl = 'http://127.0.0.1:8765/health'

function Test-Sidecar {
    try {
        Invoke-RestMethod -Uri $healthUrl -TimeoutSec 2 | Out-Null
        return $true
    } catch {
        return $false
    }
}

if (Test-Sidecar) {
    Write-Host 'RWKV scheduler is already running.'
    exit 0
}

if (-not (Test-Path (Join-Path $stateDir 'model\weights.f32.bin'))) {
    Write-Host 'No model yet. Run: uv run --project rwkv-sidecar python rwkv-sidecar/fetch_weights.py'
    exit 1
}

$process = Start-Process -FilePath 'uv' `
    -ArgumentList 'run', '--project', 'rwkv-sidecar', 'python', 'rwkv-sidecar/server.py' `
    -WorkingDirectory $root -WindowStyle Hidden -PassThru `
    -RedirectStandardOutput (Join-Path $stateDir 'sidecar.log') `
    -RedirectStandardError (Join-Path $stateDir 'sidecar.err.log')
Set-Content -Path (Join-Path $stateDir 'sidecar.pid') -Value $process.Id

# Loading the model takes a moment; wait up to 15 s for the health check rather than reporting too early.
for ($attempt = 0; $attempt -lt 15; $attempt++) {
    Start-Sleep -Seconds 1
    if (Test-Sidecar) {
        Write-Host "RWKV scheduler is running (pid $($process.Id))."
        exit 0
    }
}

Write-Host 'RWKV scheduler did not answer. See storage\rwkv\sidecar.err.log'
exit 1
