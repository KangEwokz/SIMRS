@echo off
rem Build agent PC user (ACJNexusAgent.exe) memakai compiler C# bawaan Windows (.NET Framework 4, tanpa Visual Studio).
rem Hasil: agent\dist\ACJNexusAgent.exe - diunduh dari menu Jaringan - Pengaturan Agent di SIMRS.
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
rem Compile: aplikasi Windows tanpa jendela konsol, dioptimasi, dengan library Forms, Drawing, dan JSON (System.Web.Extensions)
"%CSC%" /nologo /target:winexe /optimize+ /out:dist\ACJNexusAgent.exe /reference:System.Windows.Forms.dll /reference:System.Drawing.dll /reference:System.Web.Extensions.dll Program.cs
rem Gagal compile
if errorlevel 1 (
    echo [ERROR] Build gagal.
    exit /b 1
)
rem Berhasil
echo [SUKSES] dist\ACJNexusAgent.exe
endlocal
