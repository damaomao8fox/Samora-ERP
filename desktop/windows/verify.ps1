param([Parameter(Mandatory=$true)][string]$OutputDirectory)
# Qualify a clean-commit build only. Runs the installer in isolated --self-test mode, never a normal install.
$ErrorActionPreference='Stop'
$root=(Resolve-Path (Join-Path $PSScriptRoot '..\..')).Path
$out=(Resolve-Path -LiteralPath $OutputDirectory).Path
$version=(Get-Content -LiteralPath (Join-Path $root 'VERSION') -Raw).Trim()
if($version -cnotmatch '^(0|[1-9][0-9]*)[.](0|[1-9][0-9]*)[.](0|[1-9][0-9]*)$'){throw 'Invalid VERSION.'}
$head=(git -C $root rev-parse HEAD)
if($LASTEXITCODE -ne 0){throw 'Could not verify source commit.'}
$dirty=git -C $root status --porcelain
if($LASTEXITCODE -ne 0 -or $dirty){throw 'A clean checkout of the build commit is required.'}
$manifestPath=Join-Path $out 'source-manifest.json'
$m=Get-Content -LiteralPath $manifestPath -Raw | ConvertFrom-Json
if($m.source_commit -cne $head -or $m.source_mode -cne 'clean-commit' -or $m.version -cne $version){throw 'Build manifest does not match this release checkout.'}
$name="Samora-ERP-$version-Windows-x86_64-Setup.exe"
$exe=Get-Item -LiteralPath (Join-Path $out $name)
foreach($item in @($exe,(Get-Item -LiteralPath (Join-Path $out 'Samora.exe')),(Get-Item -LiteralPath (Join-Path $out 'Uninstall.exe')))){
    if($item.VersionInfo.ProductVersion -cne $version -or $item.VersionInfo.FileVersion -cne "$version.0"){throw "PE version mismatch: $($item.Name)"}
    $stream=[IO.File]::OpenRead($item.FullName)
    try {
        $reader=[IO.BinaryReader]::new($stream)
        $stream.Position=60; $offset=$reader.ReadInt32()
        $stream.Position=$offset
        if($reader.ReadUInt32() -ne 0x4550 -or $reader.ReadUInt16() -ne 0x8664){throw "Not AMD64 PE: $($item.Name)"}
    } finally { $stream.Dispose() }
}
$hash=(Get-FileHash -Algorithm SHA256 -LiteralPath $exe.FullName).Hash.ToLowerInvariant()
$expected=(Get-Content -LiteralPath (Join-Path $out 'SHA256SUMS.txt') -Raw).Trim()
if($expected -ine "$hash  $name"){throw 'Setup digest differs from original build.'}
$qa=Join-Path $out ('qt-'+[guid]::NewGuid().ToString('N').Substring(0,8))
$process=Start-Process -FilePath $exe.FullName -ArgumentList @('--self-test',('"{0}"' -f $qa)) -WindowStyle Hidden -Wait -PassThru
if($process.ExitCode -ne 0){throw "Isolated self-test failed: $($process.ExitCode). See $qa/result.txt."}
$report=Get-Content -LiteralPath (Join-Path $qa 'result.txt') -Raw
if($report -notmatch 'PASS: x64 setup' -or $report -match 'FAIL:'){throw 'Missing setup self-test evidence.'}
$record=[ordered]@{
    version=$version; source_commit=$head; architecture='x86_64'; asset=$name;
    bytes=[int64]$exe.Length; sha256=$hash; verification='passed';
    source_manifest_sha256=(Get-FileHash -LiteralPath $manifestPath -Algorithm SHA256).Hash.ToLowerInvariant()
}
$utf8=[Text.UTF8Encoding]::new($false)
[IO.File]::WriteAllText((Join-Path $out 'windows-build.json'),(($record | ConvertTo-Json)+[Environment]::NewLine),$utf8)
Write-Output $report
