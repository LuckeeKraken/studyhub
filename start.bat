@echo off
REM Start with Docker (recommended)
docker compose up -d --build
if errorlevel 1 (
  echo Docker failed. Trying PHP built-in server instead...
  where php >nul 2>nul && (php -S localhost:8080 -t public) || echo PHP not found. Install Docker Desktop or PHP 8.1+.
  goto :eof
)
echo.
echo Study Hub is running at http://localhost:8080
start http://localhost:8080
