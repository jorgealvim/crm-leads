param(
    [Parameter(Mandatory = $false)]
    [string]$ApiKey = $env:GOOGLE_MAPS_API_KEY,

    [Parameter(Mandatory = $false)]
    [string]$Language = "pt-BR",

    [Parameter(Mandatory = $false)]
    [switch]$EnrichDetails,

    [Parameter(Mandatory = $false)]
    [int]$MaxNeighborhoods = 20,

    [Parameter(Mandatory = $false)]
    [int]$MaxKeywords = 20,

    [Parameter(Mandatory = $false)]
    [int]$MaxTypes = 71,

    [Parameter(Mandatory = $false)]
    [string]$OutputPrefix = "empresas_juiz_de_fora_ampliado"
)

$ErrorActionPreference = "Stop"

if ([string]::IsNullOrWhiteSpace($ApiKey)) {
    throw "Informe a API key com -ApiKey ou variavel de ambiente GOOGLE_MAPS_API_KEY."
}

if ($MaxNeighborhoods -le 0 -or $MaxKeywords -le 0 -or $MaxTypes -le 0) {
    throw "MaxNeighborhoods, MaxKeywords e MaxTypes devem ser maiores que 0."
}

$neighborhoods = @(
    "Centro",
    "Sao Mateus",
    "Cascatinha",
    "Santa Helena",
    "Bom Pastor",
    "Benfica",
    "Igrejinha",
    "Granbery",
    "Alto dos Passos",
    "Mariano Procopio",
    "Mundo Novo",
    "Teixeiras",
    "Nova Era",
    "Sao Pedro",
    "Bandeirantes",
    "Vitorino Braga",
    "Industrial",
    "Dom Bosco",
    "Santa Luzia",
    "Fabrica"
)

$keywords = @(
    "empresa",
    "comercio",
    "loja",
    "industria",
    "fabrica",
    "escritorio",
    "clinica",
    "hospital",
    "restaurante",
    "padaria",
    "mercado",
    "supermercado",
    "farmacia",
    "oficina",
    "mecanica",
    "academia",
    "escola",
    "construtora",
    "contabilidade",
    "advocacia"
)

$includedTypes = @(
    "accounting",
    "atm",
    "bakery",
    "bank",
    "bar",
    "beauty_salon",
    "bicycle_store",
    "book_store",
    "bowling_alley",
    "bus_station",
    "cafe",
    "campground",
    "car_dealer",
    "car_rental",
    "car_repair",
    "car_wash",
    "casino",
    "clothing_store",
    "convenience_store",
    "courier_service",
    "dentist",
    "department_store",
    "doctor",
    "drugstore",
    "electrician",
    "electronics_store",
    "florist",
    "furniture_store",
    "gas_station",
    "gym",
    "hair_care",
    "hardware_store",
    "home_goods_store",
    "hospital",
    "insurance_agency",
    "jewelry_store",
    "laundry",
    "lawyer",
    "library",
    "liquor_store",
    "lodging",
    "meal_delivery",
    "meal_takeaway",
    "movie_rental",
    "movie_theater",
    "moving_company",
    "museum",
    "night_club",
    "painter",
    "park",
    "parking",
    "pet_store",
    "pharmacy",
    "physiotherapist",
    "plumber",
    "real_estate_agency",
    "restaurant",
    "roofing_contractor",
    "rv_park",
    "school",
    "shopping_mall",
    "spa",
    "stadium",
    "storage",
    "store",
    "supermarket",
    "taxi_stand",
    "tourist_attraction",
    "travel_agency",
    "university",
    "veterinary_care"
)

$jfBounds = @{
    low = @{
        latitude = -21.96
        longitude = -43.65
    }
    high = @{
        latitude = -21.48
        longitude = -43.03
    }
}

function Get-ApiErrorMessage {
    param(
        [Parameter(Mandatory = $true)]
        [System.Management.Automation.ErrorRecord]$ErrorRecord
    )

    $message = $ErrorRecord.Exception.Message
    if ($ErrorRecord.ErrorDetails -and $ErrorRecord.ErrorDetails.Message) {
        $details = $ErrorRecord.ErrorDetails.Message
        try {
            $parsed = $details | ConvertFrom-Json
            if ($parsed.error.message) {
                $message = $parsed.error.message
            }
        }
        catch {
            $message = $details
        }
    }

    return $message
}

function Invoke-PlacesTextSearch {
    param(
        [Parameter(Mandatory = $true)]
        [hashtable]$Body
    )

    $uri = "https://places.googleapis.com/v1/places:searchText"
    $headers = @{
        "Content-Type" = "application/json"
        "X-Goog-Api-Key" = $ApiKey
        "X-Goog-FieldMask" = "places.id,places.displayName,places.formattedAddress,places.location,places.businessStatus,places.types,places.primaryType,places.primaryTypeDisplayName,places.googleMapsUri,nextPageToken"
    }

    $payload = $Body | ConvertTo-Json -Depth 10 -Compress

    for ($attempt = 1; $attempt -le 3; $attempt++) {
        try {
            return Invoke-RestMethod -Method Post -Uri $uri -Headers $headers -Body $payload -TimeoutSec 30
        }
        catch {
            if ($attempt -eq 3) {
                throw (Get-ApiErrorMessage -ErrorRecord $_)
            }
            Start-Sleep -Seconds 2
        }
    }
}

function Get-PlaceDetails {
    param(
        [Parameter(Mandatory = $true)]
        [string]$PlaceId
    )

    $uri = "https://places.googleapis.com/v1/places/${PlaceId}?languageCode=$Language&regionCode=BR"
    $headers = @{
        "Content-Type" = "application/json"
        "X-Goog-Api-Key" = $ApiKey
        "X-Goog-FieldMask" = "id,displayName,formattedAddress,location,businessStatus,types,primaryType,primaryTypeDisplayName,googleMapsUri,nationalPhoneNumber,internationalPhoneNumber,websiteUri,rating,userRatingCount"
    }

    for ($attempt = 1; $attempt -le 3; $attempt++) {
        try {
            return Invoke-RestMethod -Method Get -Uri $uri -Headers $headers -TimeoutSec 30
        }
        catch {
            if ($attempt -eq 3) {
                throw (Get-ApiErrorMessage -ErrorRecord $_)
            }
            Start-Sleep -Seconds 2
        }
    }
}

function Invoke-QueryPages {
    param(
        [Parameter(Mandatory = $true)]
        [string]$TextQuery,

        [Parameter(Mandatory = $false)]
        [string]$IncludedType,

        [Parameter(Mandatory = $false)]
        [int]$MaxPages = 3
    )

    $pageToken = $null
    $page = 0

    do {
        $body = @{
            textQuery = $TextQuery
            languageCode = $Language
            regionCode = "BR"
            pageSize = 20
            locationRestriction = @{
                rectangle = $jfBounds
            }
        }

        if (-not [string]::IsNullOrWhiteSpace($IncludedType)) {
            $body.includedType = $IncludedType
            $body.strictTypeFiltering = $true
        }

        if (-not [string]::IsNullOrWhiteSpace($pageToken)) {
            $body.pageToken = $pageToken
        }

        $response = Invoke-PlacesTextSearch -Body $body
        if ($response.places) {
            foreach ($place in $response.places) {
                $place
            }
        }

        $pageToken = $response.nextPageToken
        $page++

        if (-not [string]::IsNullOrWhiteSpace($pageToken)) {
            Start-Sleep -Seconds 2
        }
    }
    while ((-not [string]::IsNullOrWhiteSpace($pageToken)) -and ($page -lt $MaxPages))
}

function Convert-ToRecord {
    param(
        [Parameter(Mandatory = $true)]
        [object]$Place
    )

    $name = $null
    if ($Place.displayName) {
        $name = $Place.displayName.text
    }

    $ptypeName = $null
    if ($Place.primaryTypeDisplayName) {
        $ptypeName = $Place.primaryTypeDisplayName.text
    }

    $lat = $null
    $lng = $null
    if ($Place.location) {
        $lat = $Place.location.latitude
        $lng = $Place.location.longitude
    }

    [pscustomobject]@{
        place_id = $Place.id
        nome = $name
        endereco = $Place.formattedAddress
        telefone = $Place.nationalPhoneNumber
        telefone_internacional = $Place.internationalPhoneNumber
        website = $Place.websiteUri
        rating = $Place.rating
        total_avaliacoes = $Place.userRatingCount
        status_negocio = $Place.businessStatus
        tipo_principal = $Place.primaryType
        tipo_principal_descricao = $ptypeName
        tipos = ($Place.types -join ", ")
        google_maps_url = $Place.googleMapsUri
        latitude = $lat
        longitude = $lng
    }
}

function Convert-CsvToXlsx {
    param(
        [Parameter(Mandatory = $true)]
        [string]$CsvPath,

        [Parameter(Mandatory = $true)]
        [string]$XlsxPath
    )

    $excel = $null
    $workbook = $null

    try {
        $excel = New-Object -ComObject Excel.Application
        $excel.Visible = $false
        $excel.DisplayAlerts = $false

        $workbook = $excel.Workbooks.Open($CsvPath)
        $workbook.SaveAs($XlsxPath, 51)
        $workbook.Close($false)
        $excel.Quit()
        return $true
    }
    catch {
        if ($workbook) {
            try { $workbook.Close($false) } catch {}
        }
        if ($excel) {
            try { $excel.Quit() } catch {}
        }
        return $false
    }
}

Write-Host "Iniciando coleta ampliada de empresas de Juiz de Fora..."

$activeNeighborhoods = $neighborhoods | Select-Object -First ([Math]::Min($MaxNeighborhoods, $neighborhoods.Count))
$activeKeywords = $keywords | Select-Object -First ([Math]::Min($MaxKeywords, $keywords.Count))
$activeTypes = $includedTypes | Select-Object -First ([Math]::Min($MaxTypes, $includedTypes.Count))

Write-Host "Bairros usados: $($activeNeighborhoods.Count) | Palavras-chave usadas: $($activeKeywords.Count) | Tipos usados: $($activeTypes.Count)"

$placesById = @{}
$queryCount = 0

# Bloco 1: consultas por bairro + palavra-chave
$totalKeywordQueries = $activeNeighborhoods.Count * $activeKeywords.Count
for ($i = 0; $i -lt $activeNeighborhoods.Count; $i++) {
    for ($j = 0; $j -lt $activeKeywords.Count; $j++) {
        $queryCount++
        $q = "$($activeKeywords[$j]) em $($activeNeighborhoods[$i]), Juiz de Fora MG"
        Write-Host "[KW $queryCount/$totalKeywordQueries] $q"

        try {
            Invoke-QueryPages -TextQuery $q -MaxPages 3 | ForEach-Object {
                if ($_.id) {
                    $placesById[$_.id] = $_
                }
            }
        }
        catch {
            Write-Warning "Falha em consulta '$q': $($_.Exception.Message)"
        }

        Start-Sleep -Milliseconds 200
    }
}

# Bloco 2: consultas por tipo na cidade
for ($k = 0; $k -lt $activeTypes.Count; $k++) {
    $t = $activeTypes[$k]
    Write-Host "[TYPE $($k + 1)/$($activeTypes.Count)] tipo '$t'"

    try {
        Invoke-QueryPages -TextQuery "empresas em Juiz de Fora MG" -IncludedType $t -MaxPages 3 | ForEach-Object {
            if ($_.id) {
                $placesById[$_.id] = $_
            }
        }
    }
    catch {
        Write-Warning "Falha no tipo '$t': $($_.Exception.Message)"
    }

    Start-Sleep -Milliseconds 200
}

Write-Host "Empresas unicas encontradas apos deduplicacao: $($placesById.Count)"

$records = New-Object System.Collections.Generic.List[object]
$placeIds = @($placesById.Keys)

if ($EnrichDetails.IsPresent) {
    Write-Host "Enriquecendo com Place Details (telefone/site/nota)..."
}

for ($m = 0; $m -lt $placeIds.Count; $m++) {
    $place = $placesById[$placeIds[$m]]

    if ($EnrichDetails.IsPresent) {
        try {
            $place = Get-PlaceDetails -PlaceId $placeIds[$m]
            Start-Sleep -Milliseconds 80
        }
        catch {
            Write-Warning "Falha ao detalhar $($placeIds[$m]): $($_.Exception.Message)"
        }
    }

    $records.Add((Convert-ToRecord -Place $place))

    if ((($m + 1) % 250 -eq 0) -or ($m -eq $placeIds.Count - 1)) {
        Write-Host "Processados $($m + 1)/$($placeIds.Count)"
    }
}

$timestamp = Get-Date -Format "yyyyMMdd_HHmmss"
$csvPath = Join-Path (Get-Location) ("$OutputPrefix`_$timestamp.csv")
$jsonPath = Join-Path (Get-Location) ("$OutputPrefix`_$timestamp.json")
$xlsxPath = Join-Path (Get-Location) ("$OutputPrefix`_$timestamp.xlsx")

if ($records.Count -eq 0) {
    Write-Host "Nenhum registro retornado."
    exit 0
}

$records | Export-Csv -Path $csvPath -NoTypeInformation -Encoding UTF8
$records | ConvertTo-Json -Depth 8 | Out-File -FilePath $jsonPath -Encoding UTF8

$xlsxOk = Convert-CsvToXlsx -CsvPath $csvPath -XlsxPath $xlsxPath

Write-Host "CSV salvo em: $(Split-Path $csvPath -Leaf)"
Write-Host "JSON salvo em: $(Split-Path $jsonPath -Leaf)"
if ($xlsxOk) {
    Write-Host "XLSX salvo em: $(Split-Path $xlsxPath -Leaf)"
}
else {
    Write-Warning "Nao foi possivel gerar XLSX automaticamente (Excel nao disponivel)."
}
