$base = "http://127.0.0.1:8000"

$pages = [ordered]@{
    "Login"        = "/login"
    "Dashboard"    = "/dashboard"
    "Proiecte"     = "/projects"
    "Sarcini"      = "/tasks"
    "Kanban"       = "/kanban"
    "Pontaj"       = "/time"
    "Dependente"   = "/dependencies"
    "Rapoarte"     = "/reports"
    "Deadlines"    = "/deadlines"
    "Activity Log" = "/activity"
}

$passed = 0
$failed = 0
$lines = @()

foreach ($page in $pages.GetEnumerator()) {
    $url = $base + $page.Value

    $status = & curl.exe --silent `
        --output NUL `
        --write-out "%{http_code}" `
        --max-time 8 `
        --noproxy "*" `
        $url

    $code = "$status".Trim()

    # Accesibil sau redirectionat spre Login.
    $ok = $code -in @("200", "301", "302", "303", "307", "308")

    if ($ok) {
        $passed++
        Write-Host "[OK] $($page.Key) - HTTP $code" -ForegroundColor Green
    }
    else {
        $failed++
        Write-Host "[EROARE] $($page.Key) - HTTP $code" -ForegroundColor Red
    }

    $lines += "$($page.Key) | HTTP $code"
}

Write-Host ""
Write-Host "Pagini verificate: $($pages.Count)"
Write-Host "Verificari reusite: $passed"
Write-Host "Verificari esuate: $failed"

$lines += "Verificari reusite: $passed"
$lines += "Verificari esuate: $failed"

$lines | Set-Content "var/final-checks/http-results.txt" -Encoding utf8
