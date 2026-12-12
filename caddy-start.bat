@echo off
setlocal
 title Meine Bibliothek - Caddy HTTPS
set "CADDY=%LOCALAPPDATA%\Microsoft\WinGet\Packages\CaddyServer.Caddy_Microsoft.Winget.Source_8wekyb3d8bbwe\caddy.exe"
if not exist "%CADDY%" (
    for /f "delims=" %%I in ('where caddy.exe 2^>nul') do if not exist "%CADDY%" set "CADDY=%%I"
)
if not exist "%CADDY%" (
    echo Caddy wurde nicht gefunden. Bitte Installation pruefen.
    pause
    exit /b 1
)
echo Meine Bibliothek: https://192.168.2.226:8443
echo Laravel muss auf 127.0.0.1:8000 laufen.
echo Zum Beenden Strg+C druecken.
"%CADDY%" reverse-proxy --from https://192.168.2.226:8443 --to 127.0.0.1:8000 --internal-certs
if errorlevel 1 (
    echo Caddy wurde mit einem Fehler beendet.
    pause
)
endlocal

