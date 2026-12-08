param([switch]$Cleanup)
$ErrorActionPreference='Stop'
Set-Location (Split-Path $PSScriptRoot -Parent)
$compose=@('compose','--env-file','.env.final','-f','compose.final.yml','-f','compose.benchmark.yml','-p','c360-benchmark')
function dc { & docker @compose @args; if($LASTEXITCODE -ne 0){throw "Docker command failed: $args"} }
if($Cleanup){dc down -v; return}
$existing=@(docker ps -aq --filter 'label=com.docker.compose.project=c360-benchmark')
if($LASTEXITCODE -ne 0){throw 'Docker unavailable'}
if($existing.Count -gt 0){throw 'Benchmark already exists. Use -Cleanup first.'}
$volumes=@(docker volume ls -q --filter 'label=com.docker.compose.project=c360-benchmark')
if($volumes.Count -gt 0){throw 'Benchmark volumes exist. Use -Cleanup first.'}
$running=@(docker ps -q --filter 'label=com.docker.compose.project=c360-final')
if($running.Count -gt 0){throw 'Stop c360-final first to conserve RAM (do not delete volumes).'}
dc up -d --build
dc exec -T api php tests/performance/seed.php
$base='http://localhost:8081/api'
$login=Invoke-RestMethod "$base/auth/login" -Method Post -ContentType 'application/json' -Body '{"employee_id":"QC001","password":"demo123"}'
$h=@{Authorization="Bearer $($login.token)";Accept='application/json'}
$list=Invoke-RestMethod "$base/ftr/inspections?week=2027-W02&per_page=1" -Headers $h
if($list.meta.total -ne 5000 -or $login.user.project_ids.Count -ne 40){throw 'Dataset size or scope mismatch'}
$h['Idempotency-Key']=[guid]::NewGuid().ToString()
$sw=[Diagnostics.Stopwatch]::StartNew()
$j=Invoke-RestMethod "$base/ftr/reports" -Method Post -Headers $h -ContentType 'application/json' -Body '{"week":"2027-W02","project":"all"}'
$id=$j.jobId
while($j.status -notin @('done','failed') -and $sw.Elapsed.TotalSeconds -lt 420){Start-Sleep -Seconds 2; $j=Invoke-RestMethod "$base/ftr/reports/$id" -Headers $h; Write-Host "$($j.status) $($j.progress)%"}
$sw.Stop()
if($j.status -ne 'done' -or $j.progress -ne 100){throw "Report did not complete: $($j.status)"}
$pdf=Join-Path ([IO.Path]::GetTempPath()) "c360-benchmark-$id.pdf"
Invoke-WebRequest -UseBasicParsing $j.downloadUrl -OutFile $pdf
$text=[Text.Encoding]::ASCII.GetString([IO.File]::ReadAllBytes($pdf))
$refs=@([regex]::Matches($text,'PERF-\d{5}') | ForEach-Object {$_.Value} | Sort-Object -Unique)
if(!$text.StartsWith('%PDF-') -or $text -notmatch 'Total inspections: 5000' -or $refs.Count -ne 5000){throw 'PDF content verification failed'}
$logs=@(dc logs --no-color worker 2>&1 | ForEach-Object {"$_"})
$line=$logs | Where-Object {$_ -match 'FTR_REPORT_METRICS' -and $_ -match [regex]::Escape($id)} | Select-Object -Last 1
if(!$line){throw 'Worker metrics missing'}
$m=($line -replace '^.*FTR_REPORT_METRICS ','') | ConvertFrom-Json
if($m.rows -ne 5000){throw 'Worker row count mismatch'}
[pscustomobject]@{Status='PASS';Rows=$m.rows;Projects=40;Attempts=$j.attempts;ElapsedSeconds=[math]::Round($sw.Elapsed.TotalSeconds,2);WorkerSeconds=$m.seconds;PhpPeakMiB=[math]::Round($m.phpPeakBytes/1MB,2);PdfBytes=$m.pdfBytes;PdfPath=$pdf} | Format-List
