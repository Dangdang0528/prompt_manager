@echo off
cd /d "e:\WWWROOT\Trae_project\prompt_manager\extension"
echo Building extension...
node node_modules/vite/bin/vite.js build
echo Build completed!
pause