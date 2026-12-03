# Yerel MariaDB'yi (tasinabilir, proje DISINDA) arka planda baslatir. Yalniz yerel gelistirme icindir.
#   powershell -ExecutionPolicy Bypass -File dev\mariadb-baslat.ps1
# MariaDB klasoru: MUHASEBE_MARIADB ortam degiskeni, yoksa proje kokunun iki ust klasorundeki "mariadb" (..\..\mariadb).
# Ayar dosyasi: <mariadb>\data\my.ini (port 3307, 127.0.0.1, utf8mb4_turkish_ci). Zaten calisiyorsa yeniden baslatmaz.
# Not: Windows PowerShell 5.1 BOM'suz UTF-8 dosyalari ANSI okudugu icin bu betikteki metinler bilerek ASCII'dir.
$ErrorActionPreference = 'Stop'

$dir = $env:MUHASEBE_MARIADB
if (-not $dir) { $dir = Join-Path $PSScriptRoot '..\..\mariadb' }
if (-not (Test-Path -LiteralPath $dir)) { Write-Error "MariaDB klasoru bulunamadi: $dir (MUHASEBE_MARIADB ile belirtin)"; exit 1 }
$dir = (Resolve-Path -LiteralPath $dir).Path
$exe = Join-Path $dir 'bin\mariadbd.exe'
$ini = Join-Path $dir 'data\my.ini'
if (-not (Test-Path -LiteralPath $exe)) { Write-Error "mariadbd.exe yok: $exe"; exit 1 }
if (-not (Test-Path -LiteralPath $ini)) { Write-Error "Ayar dosyasi yok: $ini"; exit 1 }

$port = 3307
$m = Select-String -LiteralPath $ini -Pattern '^\s*port\s*=\s*(\d+)' | Select-Object -First 1
if ($m) { $port = [int]$m.Matches[0].Groups[1].Value }

function Test-Port([int]$p) {
    $c = New-Object System.Net.Sockets.TcpClient
    try { $c.Connect('127.0.0.1', $p); return $true } catch { return $false } finally { $c.Close() }
}

$running = Get-Process -Name mariadbd -ErrorAction SilentlyContinue | Where-Object { $_.Path -eq $exe }
if ($running) {
    Write-Output "MariaDB zaten calisiyor (PID $($running.Id -join ', '), 127.0.0.1:$port)."
    exit 0
}
if (Test-Port $port) {
    Write-Error "Port $port baska bir surec tarafindan kullaniliyor; MariaDB baslatilmadi."
    exit 1
}

Start-Process -FilePath $exe -ArgumentList "--defaults-file=`"$ini`"" -WindowStyle Hidden | Out-Null
for ($i = 0; $i -lt 60; $i++) {
    if (Test-Port $port) { Write-Output "MariaDB baslatildi (127.0.0.1:$port)."; exit 0 }
    Start-Sleep -Milliseconds 500
}
Write-Error "MariaDB 30 saniyede yanit vermedi; hata kaydi: $(Join-Path $dir 'data')\*.err"
exit 1
