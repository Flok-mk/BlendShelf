@echo off
setlocal
pushd "%~dp0" || exit /b 1
set "BLENDSHELF_PHP=%~dp0runtime\php\php.exe"
set "BLENDSHELF_PHP_EXT=%~dp0runtime\php\ext"
set "BLENDSHELF_PHP_INI=%~dp0bin\php-windows.ini"

if not exist "%BLENDSHELF_PHP%" (
    echo PHP was not found. Extract the full BlendShelf Windows archive.
    set "BLENDSHELF_EXIT=1"
    goto failed
)

if not exist "storage\sessions\." mkdir "storage\sessions"
if not exist "storage\sessions\." (
    echo Could not create the session directory in storage.
    set "BLENDSHELF_EXIT=1"
    goto failed
)
set "BLENDSHELF_SESSIONS=%CD%\storage\sessions"

"%BLENDSHELF_PHP%" -c "%BLENDSHELF_PHP_INI%" -d "extension_dir=%BLENDSHELF_PHP_EXT%" -d "openssl.cafile=%CD%\runtime\php\cacert.pem" -d "session.save_path=%BLENDSHELF_SESSIONS%" bin\console.php init
set "BLENDSHELF_EXIT=%ERRORLEVEL%"
if not "%BLENDSHELF_EXIT%"=="0" goto failed

start "" /b "%BLENDSHELF_PHP%" -c "%BLENDSHELF_PHP_INI%" -d "extension_dir=%BLENDSHELF_PHP_EXT%" -d "openssl.cafile=%CD%\runtime\php\cacert.pem" bin\console.php versions >nul
echo Open http://127.0.0.1:8080/ in your browser. Press Ctrl+C to stop the server.
"%BLENDSHELF_PHP%" -c "%BLENDSHELF_PHP_INI%" -d "extension_dir=%BLENDSHELF_PHP_EXT%" -d "openssl.cafile=%CD%\runtime\php\cacert.pem" -d "session.save_path=%BLENDSHELF_SESSIONS%" -S 127.0.0.1:8080 -t public public/router.php
set "BLENDSHELF_EXIT=%ERRORLEVEL%"
if not "%BLENDSHELF_EXIT%"=="0" goto failed
popd
exit /b 0

:failed
pause
popd
exit /b %BLENDSHELF_EXIT%
