# Yerel MariaDB'yi durdurur. Yalniz yerel gelistirme icindir.
#   powershell -ExecutionPolicy Bypass -File dev\mariadb-durdur.ps1
# MariaDB klasoru: MUHASEBE_MARIADB ortam degiskeni, yoksa ..\..\mariadb (bkz. mariadb-baslat.ps1).
# Duzgun kapatma: <mariadb>\yonetici.cnf varsa (proje DISINDA; [client] user=root, password=...) "mariadb-admin shutdown".
# Dosya yoksa ya da kapatma 30 sn'de bitmezse surec sonlandirilir (InnoDB bir sonraki acilista kendini kurtarir).
# Uygulama kullanicisina SHUTDOWN yetkisi verilmez; parola proje dosyalarina yazilmaz.
# Not: Windows PowerShell 5.1 BOM'suz UTF-8 dosyalari ANSI okudugu icin bu betikteki metinler bilerek ASCII'dir.
$ErrorActionPreference = 'Stop'

$dir = $env:MUHASEBE_MARIADB
if (-not $dir) { $dir = Join-Path $PSScriptRoot '..\..\mariadb' }
if (-not (Test-Path -LiteralPath $dir)) { Write-Error "MariaDB klasoru bulunamadi: $dir (MUHASEBE_MARIADB ile belirtin)"; exit 1 }
$dir = (Resolve-Path -LiteralPath $dir).Path
$exe = Join-Path $dir 'bin\mariadbd.exe'
$admin = Join-Path $dir 'bin\mariadb-admin.exe'
$cnf = Join-Path $dir 'yonetici.cnf'

$procs = @(Get-Process -Name mariadbd -ErrorAction SilentlyContinue | Where-Object { $_.Path -eq $exe })
if ($procs.Count -eq 0) { Write-Output 'MariaDB zaten calismiyor.'; exit 0 }

if (Test-Path -LiteralPath $cnf) {
    & $admin "--defaults-extra-file=$cnf" shutdown
    foreach ($p in $procs) { $null = $p.WaitForExit(30000) }
}
$left = @(Get-Process -Name mariadbd -ErrorAction SilentlyContinue | Where-Object { $_.Path -eq $exe })
if ($left.Count -gt 0) {
    if (-not (Test-Path -LiteralPath $cnf)) { Write-Output "Uyari: $cnf yok; surec sonlandiriliyor (duzgun kapatma icin bu dosyayi olusturun)." }
    $left | Stop-Process -Force
    foreach ($p in $left) { $null = $p.WaitForExit(10000) }
}
Write-Output 'MariaDB durduruldu.'
