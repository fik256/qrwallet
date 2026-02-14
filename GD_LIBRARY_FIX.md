# QR Code Error Fix - Enable GD Library

## Problem
Error: `Fatal error: Call to undefined function ImageCreate()`

## Solution - Enable GD Extension

### Step 1: Edit php.ini
1. Open: `C:\xampp\php\php.ini`
2. Find: `;extension=gd`
3. Change to: `extension=gd` (remove semicolon)
4. Save file

### Step 2: Restart Apache
1. Open XAMPP Control Panel
2. Stop Apache
3. Start Apache

### Step 3: Create qrcodes folder
Run in PowerShell:
```powershell
cd C:\xampp\htdocs\qrwallet
New-Item -ItemType Directory -Path "qrcodes" -Force
```

Done! QR codes will now generate successfully.
