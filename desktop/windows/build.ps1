param(
    [Parameter(Mandatory=$true)][string]$RuntimePayload,
    [Parameter(Mandatory=$true)][string]$BaseRef,
    [Parameter(Mandatory=$true)][string]$OutputDirectory,
    [switch]$WorkingTree
)
$ErrorActionPreference='Stop'
$root=(Resolve-Path (Join-Path $PSScriptRoot '..\..')).Path
$runtime=(Resolve-Path -LiteralPath $RuntimePayload).Path
$output=[IO.Path]::GetFullPath($OutputDirectory)
if(Test-Path -LiteralPath $output){throw 'Choose a fresh build output directory.'}
New-Item -ItemType Directory -Path $output | Out-Null
$csc=Join-Path $env:WINDIR 'Microsoft.NET\Framework64\v4.0.30319\csc.exe'
if(!(Test-Path -LiteralPath $csc)){throw '64-bit .NET Framework C# compiler not found'}
$ico=Join-Path $root 'public\favicon.ico'
$launcher=Join-Path $PSScriptRoot 'SamoraLauncher.cs'
$installer=Join-Path $PSScriptRoot 'Installer.cs'
& $csc /nologo /target:winexe /platform:x64 /optimize+ /reference:System.Windows.Forms.dll /reference:System.Drawing.dll "/win32icon:$ico" "/out:$output\Samora.exe" $launcher
if($LASTEXITCODE){throw 'Launcher compile failed'}
& $csc /nologo /target:winexe /platform:x64 /optimize+ /main:Remove /reference:System.Windows.Forms.dll /reference:System.IO.Compression.dll /reference:System.IO.Compression.FileSystem.dll /reference:Microsoft.CSharp.dll "/win32icon:$ico" "/out:$output\Uninstall.exe" $installer
if($LASTEXITCODE){throw 'Uninstaller compile failed'}
$worktreeFlag=@(); if($WorkingTree){$worktreeFlag+='--working-tree'}
& python (Join-Path $PSScriptRoot 'pack.py') --runtime-payload $runtime --base-ref $BaseRef --output $output @worktreeFlag
if($LASTEXITCODE){throw 'Payload assembly failed'}
$exe=Join-Path $output 'Samora-ERP-0.1.1-dev-Windows-x86_64-Setup.exe'
& $csc /nologo /target:winexe /platform:x64 /optimize+ /main:Setup /reference:System.Windows.Forms.dll /reference:System.IO.Compression.dll /reference:System.IO.Compression.FileSystem.dll /reference:Microsoft.CSharp.dll "/win32icon:$ico" "/resource:$output\payload.zip,payload" "/out:$exe" $installer
if($LASTEXITCODE){throw 'Installer compile failed'}
$bytes=[IO.File]::ReadAllBytes($exe)
if([BitConverter]::ToUInt16($bytes,[BitConverter]::ToInt32($bytes,60)+4) -ne 0x8664){throw 'Not x86_64'}
$hash=(Get-FileHash -LiteralPath $exe -Algorithm SHA256).Hash
[IO.File]::WriteAllText((Join-Path $output 'SHA256SUMS.txt'),($hash+'  '+[IO.Path]::GetFileName($exe)+[Environment]::NewLine),[Text.UTF8Encoding]::new($false))
Write-Output "$exe SHA256=$hash"
