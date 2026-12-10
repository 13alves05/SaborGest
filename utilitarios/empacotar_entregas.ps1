$ErrorActionPreference = 'Stop'

$Root = (Resolve-Path (Join-Path $PSScriptRoot '..')).Path
$TempRoot = Join-Path $env:TEMP ('SaborGest-entregas-' + [guid]::NewGuid().ToString('N'))
$WebStage = Join-Path $TempRoot 'web'
$AndroidStage = Join-Path $TempRoot 'android'
$WebZip = Join-Path $Root 'app_web.zip'
$AndroidZip = Join-Path $Root 'SaborGest-Android-1Entrega.zip'

New-Item -ItemType Directory -Path $WebStage, $AndroidStage -Force | Out-Null

try {
    $WebPaths = @(
        '403.php',
        '404.php',
        'index.php',
        'web.config',
        'configuracao.exemplo.php',
        'api',
        'comum',
        'painel'
    )

    foreach ($RelativePath in $WebPaths) {
        $Source = Join-Path $Root $RelativePath
        if (-not (Test-Path -LiteralPath $Source)) {
            throw "Ficheiro ou pasta Web em falta: $RelativePath"
        }
        Copy-Item -LiteralPath $Source -Destination (Join-Path $WebStage $RelativePath) -Recurse -Force
    }

    $AndroidSource = Join-Path $Root 'android'
    if (-not (Test-Path -LiteralPath $AndroidSource)) {
        throw 'Pasta android/ não encontrada.'
    }

    $ExcludedDirectories = @('.gradle', '.idea', '.kotlin', 'build')
    Get-ChildItem -LiteralPath $AndroidSource -File -Recurse -Force | ForEach-Object {
        $Relative = $_.FullName.Substring($AndroidSource.Length).TrimStart('\')
        $Segments = $Relative -split '\\'
        $Excluded = ($Segments | Where-Object { $ExcludedDirectories -contains $_ }).Count -gt 0
        $Excluded = $Excluded -or ($Relative -eq 'local.properties')
        $Excluded = $Excluded -or ($_.Extension -in @('.apk', '.aab', '.jks', '.keystore'))
        if (-not $Excluded) {
            $Destination = Join-Path $AndroidStage (Join-Path 'android' $Relative)
            $DestinationDirectory = Split-Path -Parent $Destination
            New-Item -ItemType Directory -Path $DestinationDirectory -Force | Out-Null
            Copy-Item -LiteralPath $_.FullName -Destination $Destination -Force
        }
    }

    if (Test-Path -LiteralPath $WebZip) { Remove-Item -LiteralPath $WebZip -Force }
    if (Test-Path -LiteralPath $AndroidZip) { Remove-Item -LiteralPath $AndroidZip -Force }

    Compress-Archive -Path (Join-Path $WebStage '*') -DestinationPath $WebZip -CompressionLevel Optimal
    Compress-Archive -Path (Join-Path $AndroidStage 'android') -DestinationPath $AndroidZip -CompressionLevel Optimal

    Write-Host 'Pacotes criados:'
    Get-Item $WebZip, $AndroidZip | Select-Object Name, Length
    Get-FileHash $WebZip, $AndroidZip -Algorithm SHA256 | Select-Object Path, Hash
}
finally {
    if (Test-Path -LiteralPath $TempRoot) { Remove-Item -LiteralPath $TempRoot -Recurse -Force }
}
