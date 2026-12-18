# Read-only SEO audit of a live site. Usage: seo_audit.ps1 -Url https://example.in
# Keep this file ASCII: Windows PowerShell 5.1 misreads UTF-8 without BOM.
param(
    [Parameter(Mandatory = $true)][string]$Url,
    [int]$MaxPages = 30
)

[Net.ServicePointManager]::SecurityProtocol = [Net.SecurityProtocolType]::Tls12
$base = $Url.TrimEnd('/')
$script:fails = 0
$script:warns = 0

function Write-Result($level, $text) {
    if ($level -eq 'FAIL') { $script:fails++ }
    if ($level -eq 'WARN') { $script:warns++ }
    "{0,-4}  {1}" -f $level, $text
}

function Get-Page($address) {
    try {
        $r = Invoke-WebRequest -Uri $address -UseBasicParsing -TimeoutSec 30
        $body = $r.Content
        if ($body -is [byte[]]) { $body = [Text.Encoding]::UTF8.GetString($body) }
        return @{ Status = [int]$r.StatusCode; Body = [string]$body }
    } catch {
        $code = 0
        if ($_.Exception.Response) { $code = [int]$_.Exception.Response.StatusCode }
        return @{ Status = $code; Body = '' }
    }
}

function Get-First($html, $pattern) {
    $m = [regex]::Match($html, $pattern, 'IgnoreCase, Singleline')
    if ($m.Success) { return [Net.WebUtility]::HtmlDecode($m.Groups[1].Value).Trim() }
    return ''
}

function Test-Page($address) {
    $p = Get-Page $address
    ""
    "--- $address"
    if ($p.Status -ne 200) { Write-Result 'FAIL' "HTTP status $($p.Status)"; return }
    $html = $p.Body

    $title = Get-First $html '<title[^>]*>(.*?)</title>'
    if (-not $title) { Write-Result 'FAIL' 'No title' }
    elseif ($title -match '^(Home|Untitled)\b') { Write-Result 'WARN' "Title has no keywords: $title" }
    elseif ($title.Length -gt 65) { Write-Result 'WARN' "Title is long ($($title.Length)): $title" }
    else { Write-Result 'OK' "Title: $title" }
    if ($title) { $script:titles += $title }

    $desc = Get-First $html '<meta\s+name="description"\s+content="([^"]*)"'
    if (-not $desc) { Write-Result 'FAIL' 'No meta description' }
    elseif ($desc.Length -lt 50 -or $desc.Length -gt 160) { Write-Result 'WARN' "Description length $($desc.Length), aim for 50-160" }
    else { Write-Result 'OK' 'Meta description' }

    if ($html -notmatch 'rel="canonical"') { Write-Result 'WARN' 'No canonical link' }
    if ($html -notmatch 'property="og:title"') { Write-Result 'WARN' 'No Open Graph tags (link previews)' }
    if ($html -notmatch 'name="viewport"') { Write-Result 'FAIL' 'No viewport tag (mobile)' }
    if ($html -match '<meta[^>]+noindex') { Write-Result 'FAIL' 'Page is marked noindex' }

    $h1 = [regex]::Matches($html, '<h1[\s>]', 'IgnoreCase').Count
    if ($h1 -ne 1) { Write-Result 'WARN' "Found $h1 h1 headings, expected 1" }

    foreach ($bad in '\[Insert[^\]]*\]', 'lorem ipsum', '(Fatal error|Parse error|Warning)</b>:') {
        $m = [regex]::Match($html, $bad, 'IgnoreCase')
        if ($m.Success) { Write-Result 'FAIL' "Placeholder or PHP error on page: $($m.Value)" }
    }

    foreach ($m in [regex]::Matches($html, 'href="tel:([^"]+)"')) { $script:phones[$m.Groups[1].Value] = $true }
    foreach ($m in [regex]::Matches($html, 'href="mailto:([^"?]+)')) { $script:emails[$m.Groups[1].Value] = $true }
}

$script:titles = @()
$script:phones = @{}
$script:emails = @{}

"SEO audit: $base"
if ($base -notmatch '^https://') { Write-Result 'FAIL' 'Site URL is not https' }

$home_ = Get-Page "$base/"
if ($home_.Status -eq 0) {
    Write-Result 'FAIL' 'Site does not load (check DNS, hosting, certificate)'
    exit 1
}

$robots = Get-Page "$base/robots.txt"
if ($robots.Status -ne 200) { Write-Result 'FAIL' 'robots.txt missing' }
else {
    if ($robots.Body -notmatch '(?im)^Sitemap:') { Write-Result 'WARN' 'robots.txt has no Sitemap line' }
    if ($robots.Body -match '(?im)^Disallow:\s*/\s*$') { Write-Result 'FAIL' 'robots.txt blocks the whole site' }
    else { Write-Result 'OK' 'robots.txt' }
}

$urls = @()
$sitemap = Get-Page "$base/sitemap.xml"
if ($sitemap.Status -ne 200) { Write-Result 'FAIL' 'sitemap.xml missing' }
else {
    $urls = @([regex]::Matches($sitemap.Body, '<loc>\s*(.*?)\s*</loc>') | ForEach-Object { $_.Groups[1].Value })
    if ($urls.Count -eq 0) { Write-Result 'FAIL' 'sitemap.xml has no URLs' }
    else { Write-Result 'OK' "sitemap.xml lists $($urls.Count) URLs" }
}

# Secret files must not be downloadable. Contents are never printed.
$leaks = @{ '.env' = '(?m)^\s*[A-Z_]{3,}\s*='; '.git/config' = '\[core\]' }
foreach ($file in $leaks.Keys) {
    $r = Get-Page "$base/$file"
    if ($r.Status -eq 200 -and $r.Body -cmatch $leaks[$file]) { Write-Result 'FAIL' "SECURITY: /$file is public" }
    else { Write-Result 'OK' "/$file is not public" }
}

$ga = [regex]::Match($home_.Body, 'G-[A-Z0-9]{8,12}')
if ($ga.Success) { Write-Result 'OK' "Analytics ID on home page: $($ga.Value)" }
else { Write-Result 'WARN' 'No Google Analytics ID on home page' }

if ($urls.Count -eq 0) { $urls = @("$base/") }
$urls | Select-Object -First $MaxPages | ForEach-Object { Test-Page $_ }
if ($urls.Count -gt $MaxPages) { ""; "Checked $MaxPages of $($urls.Count) URLs." }

""
"--- Whole site"
$dupes = @($script:titles | Group-Object | Where-Object { $_.Count -gt 1 })
foreach ($d in $dupes) { Write-Result 'WARN' "Same title on $($d.Count) pages: $($d.Name)" }
if ($script:phones.Count) { Write-Result 'INFO' "Phone numbers found (confirm they are real): $($script:phones.Keys -join ', ')" }
foreach ($mail in $script:emails.Keys) {
    $domain = ($mail -split '@')[-1]
    try { [void][Net.Dns]::GetHostAddresses($domain); Write-Result 'INFO' "Email on site: $mail" }
    catch { Write-Result 'WARN' "Email domain has no address record, confirm it receives mail: $mail" }
}

""
"Result: $($script:fails) FAIL, $($script:warns) WARN"
