@echo off
rem Build SIMRS-LogDNS.exe (penampil + penjalan penerima log DNS MikroTik) memakai compiler C# bawaan Windows
rem (.NET Framework 4, tanpa Visual Studio). Hasil: tools\log-dns\dist\SIMRS-LogDNS.exe
setlocal
rem Pindah ke folder skrip ini
cd /d "%~dp0"
rem Lokasi compiler C# .NET Framework 4 (64-bit, ada di semua Windows 10/11)
set "CSC=%WINDIR%\Microsoft.NET\Framework64\v4.0.30319\csc.exe"
rem Compiler tidak ditemukan
if not exist "%CSC%" (
    echo [ERROR] csc.exe tidak ditemukan di %CSC%
    exit /b 1
)
rem Buat folder hasil
if not exist dist mkdir dist
rem Compile: aplikasi konsol (jendela terminal tampil), dioptimasi
"%CSC%" /nologo /target:exe /optimize+ /out:dist\SIMRS-LogDNS.exe Program.cs
rem Gagal compile
if errorlevel 1 (
    echo [ERROR] Build gagal.
    exit /b 1
)
rem Berhasil
echo [SUKSES] dist\SIMRS-LogDNS.exe
endlocal
