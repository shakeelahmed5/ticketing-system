@echo off
echo Setting up Smart Ticket Triage Application...
echo.

echo 1. Installing PHP dependencies...
C:\laragon\bin\composer\composer install
if %errorlevel% neq 0 (
    echo Error installing PHP dependencies
    pause
    exit /b 1
)

echo.
echo 2. Installing Node.js dependencies...
C:\laragon\bin\nodejs\node-v18.17.0-win-x64\npm install
if %errorlevel% neq 0 (
    echo Error installing Node.js dependencies
    pause
    exit /b 1
)

echo.
echo 3. Copying environment file...
if not exist .env (
    copy env.example .env
    echo Environment file created. Please update .env with your database credentials.
) else (
    echo Environment file already exists.
)

echo.
echo 4. Generating application key...
C:\laragon\bin\php\php-8.2.27-nts-Win32-vs16-x64\php.exe artisan key:generate

echo.
echo 5. Building frontend assets...
C:\laragon\bin\nodejs\node-v18.17.0-win-x64\npm run build

echo.
echo Setup complete!
echo.
echo Next steps:
echo 1. Update .env file with your database credentials
echo 2. Run: php artisan migrate
echo 3. Run: php artisan db:seed --class=TicketSeeder
echo 4. Start queue worker: php artisan queue:work
echo 5. Start server: php artisan serve --port=8000
echo.
pause
