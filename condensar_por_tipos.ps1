param(
    [Parameter(Mandatory = $false)]
    [string]$InputCsv,

    [Parameter(Mandatory = $false)]
    [string]$OutputDir = "por_tipo"
)

$ErrorActionPreference = "Stop"

if ([string]::IsNullOrWhiteSpace($InputCsv)) {
    $latest = Get-ChildItem -Path . -Filter "empresas_juiz_de_fora_ampliado_*.csv" |
        Sort-Object LastWriteTime -Descending |
        Select-Object -First 1

    if (-not $latest) {
        throw "Nenhum CSV ampliado encontrado na pasta."
    }

    $InputCsv = $latest.FullName
}

if (-not (Test-Path $InputCsv)) {
    throw "Arquivo de entrada nao encontrado: $InputCsv"
}

$rows = Import-Csv $InputCsv
if (-not $rows -or $rows.Count -eq 0) {
    throw "CSV de entrada sem registros."
}

if (-not (Test-Path $OutputDir)) {
    New-Item -ItemType Directory -Path $OutputDir | Out-Null
}

function Get-UniqueKey {
    param([object]$row)

    $placeIdValue = [string]$row.place_id
    if (-not [string]::IsNullOrWhiteSpace($placeIdValue)) {
        return "pid::" + $placeIdValue.Trim().ToLower()
    }

    $nome = ([string]$row.nome).Trim().ToLower()
    $endereco = ([string]$row.endereco).Trim().ToLower()
    return "fb::" + $nome + "|" + $endereco
}

function Get-SafeName {
    param([string]$value)

    $v = $value.Trim().ToLower()
    $v = $v -replace "[^a-z0-9_\-]", "_"
    $v = $v -replace "_+", "_"
    $v = $v.Trim("_")

    if ([string]::IsNullOrWhiteSpace($v)) {
        return "sem_tipo"
    }

    return $v
}

$seen = @{}
$deduped = New-Object System.Collections.Generic.List[object]

foreach ($r in $rows) {
    $k = Get-UniqueKey -row $r
    if (-not $seen.ContainsKey($k)) {
        $seen[$k] = $true
        $deduped.Add($r)
    }
}

$dedupPath = Join-Path (Get-Location) "empresas_deduplicadas.csv"
$deduped | Export-Csv -Path $dedupPath -NoTypeInformation -Encoding UTF8

$typeMap = @{}

foreach ($r in $deduped) {
    $tiposRaw = [string]$r.tipos
    $parts = $tiposRaw -split ","

    foreach ($p in $parts) {
        $tipo = $p.Trim().ToLower()
        if ([string]::IsNullOrWhiteSpace($tipo)) {
            continue
        }

        if (-not $typeMap.ContainsKey($tipo)) {
            $typeMap[$tipo] = New-Object System.Collections.Generic.List[object]
        }

        $typeMap[$tipo].Add($r)
    }
}

$summary = New-Object System.Collections.Generic.List[object]

foreach ($tipo in ($typeMap.Keys | Sort-Object)) {
    $safe = Get-SafeName -value $tipo
    $fileName = "tipo_" + $safe + ".csv"
    $filePath = Join-Path $OutputDir $fileName

    $typeRows = $typeMap[$tipo] | Sort-Object nome, endereco
    $typeRows | Export-Csv -Path $filePath -NoTypeInformation -Encoding UTF8

    $summary.Add([pscustomobject]@{
        tipo = $tipo
        empresas = $typeRows.Count
        arquivo = $fileName
    })
}

$summaryPath = Join-Path $OutputDir "_indice_tipos.csv"
$summary | Sort-Object -Property @{Expression='empresas';Descending=$true}, @{Expression='tipo';Descending=$false} | Export-Csv -Path $summaryPath -NoTypeInformation -Encoding UTF8

Write-Host ("ENTRADA=" + (Split-Path $InputCsv -Leaf))
Write-Host ("TOTAL_ORIGINAL=" + $rows.Count)
Write-Host ("TOTAL_DEDUP=" + $deduped.Count)
Write-Host ("TIPOS_GERADOS=" + $summary.Count)
Write-Host ("DEDUP_CSV=" + (Split-Path $dedupPath -Leaf))
Write-Host ("INDICE_TIPOS=" + $summaryPath)
