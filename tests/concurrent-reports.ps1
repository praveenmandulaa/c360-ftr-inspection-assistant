param([string]$BaseUrl='http://127.0.0.1:8000/api')
$ErrorActionPreference='Stop'
$login=Invoke-RestMethod "$BaseUrl/auth/login" -Method Post -ContentType 'application/json' -Body '{"employee_id":"QC001","password":"demo123"}'
$key=[guid]::NewGuid().ToString()
$jobs=1..2 | ForEach-Object { Start-Job -ArgumentList $BaseUrl,$login.token,$key -ScriptBlock { param($url,$token,$key) $r=Invoke-WebRequest "$url/ftr/reports" -UseBasicParsing -Method Post -Headers @{Authorization="Bearer $token";Accept='application/json';'Idempotency-Key'=$key} -ContentType 'application/json' -Body '{"week":"2026-W49","project":"HTL2"}'; [pscustomobject]@{Status=[int]$r.StatusCode;Id=($r.Content|ConvertFrom-Json).jobId} } }
try { $results=@($jobs | Receive-Job -Wait -ErrorAction Stop); $results | Format-Table; if($results.Count -ne 2 -or $results[0].Id -ne $results[1].Id -or (($results.Status | Sort-Object) -join ',') -ne '200,202'){throw 'Concurrent idempotency failed'}; Write-Host 'PASS: same job ID, one 202 and one 200' } finally { $jobs | Remove-Job -Force }
