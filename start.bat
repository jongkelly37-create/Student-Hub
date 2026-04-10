@echo off
echo Starting Student Hub...
echo.

echo Starting PHP backend server...
start cmd /k "cd php-backend && php -S localhost:8000"

timeout /t 2 /nobreak > nul

echo Starting frontend server...
start cmd /k "npx http-server -p 5501"

echo.
echo Servers starting...
echo PHP Backend: http://localhost:8000
echo Frontend: http://localhost:5501
echo.
echo Press any key to exit...
pause > nul