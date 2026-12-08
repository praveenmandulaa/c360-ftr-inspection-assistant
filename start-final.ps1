$ErrorActionPreference='Stop'
Set-Location $PSScriptRoot
function Secret { $b=New-Object byte[] 32; $rng=[Security.Cryptography.RandomNumberGenerator]::Create(); try{$rng.GetBytes($b)}finally{$rng.Dispose()}; [Convert]::ToBase64String($b) }
if (!(Test-Path .env.final)) {
 @("APP_KEY=base64:$(Secret)","DB_PASSWORD=C360a!$(Secret)","JWT_SECRET=$(Secret)","AI_INTERNAL_KEY=$(Secret)","REPORT_BLOB_KEY=$(Secret)",'AI_PROVIDER=mock','ANTHROPIC_API_KEY=','CLAUDE_MODEL=') | Set-Content .env.final -Encoding ascii
}
docker compose --env-file .env.final -f compose.final.yml up -d --build
if($LASTEXITCODE -ne 0){throw 'Compose startup failed'}
docker compose --env-file .env.final -f compose.final.yml ps -a
