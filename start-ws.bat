@echo off
cd /d C:\xampp\htdocs\QUEUSYSTEM
echo Starting WebSocket server...
:loop
php websocket-server.php
echo.
echo [WebSocket server crashed or stopped. Restarting in 3 seconds...]
timeout /t 3 >nul
goto loop