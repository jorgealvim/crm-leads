param(
    [string]$Token = "",
    [int]$MaxPaginas = 0,  # 0 = todas as paginas
    [switch]$ApenasAtivos
)

Set-ExecutionPolicy -Scope Process -ExecutionPolicy Bypass -Force

# ============================================================
# INSTRUCOES:
# 1. Registre-se GRATIS em: https://brasil.io/auth/login/
# 2. Obtenha seu token em: https://brasil.io/auth/tokens-api/
# 3. Execute:
#    .\importar_cnpj_juizdefora.ps1 -Token "seu_token_aqui"
# ============================================================

if ([string]::IsNullOrWhiteSpace($Token)) {
    Write-Host ""
    Write-Host "=========================================================" -ForegroundColor Yellow
    Write-Host "  TOKEN NECESSARIO" -ForegroundColor Yellow
    Write-Host "=========================================================" -ForegroundColor Yellow
    Write-Host ""
    Write-Host "Para usar a API do Brasil.io (gratuita):" -ForegroundColor Cyan
    Write-Host "  1. Acesse: https://brasil.io/auth/login/" -ForegroundColor White
    Write-Host "  2. Crie uma conta gratuita" -ForegroundColor White
    Write-Host "  3. Va em: https://brasil.io/auth/tokens-api/" -ForegroundColor White
    Write-Host "  4. Copie seu token e execute:" -ForegroundColor White
    Write-Host ""
    Write-Host "  .\importar_cnpj_juizdefora.ps1 -Token ""SEU_TOKEN_AQUI""" -ForegroundColor Green
    Write-Host ""
    exit
}

$Headers = @{
    "Authorization" = "Token $Token"
    "User-Agent"    = "Mozilla/5.0"
}

$BaseUrl = "https://brasil.io/api/dataset/cnpj/empresas/data/"
$Municipio = "JUIZ DE FORA"
$Estado = "MG"

$Timestamp = Get-Date -Format "yyyyMMdd_HHmmss"
$OutFile = "e:\contatos empresas\cnpj_juiz_de_fora_$Timestamp.csv"

Write-Host ""
Write-Host "=========================================================" -ForegroundColor Cyan
Write-Host "  IMPORTACAO CNPJ - JUIZ DE FORA" -ForegroundColor Cyan
Write-Host "=========================================================" -ForegroundColor Cyan
Write-Host "  Fonte: Receita Federal via Brasil.io" -ForegroundColor White
Write-Host "  Municipio: $Municipio - $Estado" -ForegroundColor White
Write-Host "  Arquivo de saida: $OutFile" -ForegroundColor White
Write-Host "=========================================================" -ForegroundColor Cyan
Write-Host ""

$Todas = @()
$Pagina = 1
$Total = 0
$Url = "$BaseUrl`?municipio=$([Uri]::EscapeDataString($Municipio))&estado=$Estado&page_size=1000"

if ($ApenasAtivos) {
    $Url += "&situacao=ATIVA"
}

do {
    Write-Host "Buscando pagina $Pagina..." -NoNewline

    try {
        $Resp = Invoke-RestMethod -Uri $Url -Headers $Headers -Method GET -TimeoutSec 60
    } catch {
        $StatusCode = $_.Exception.Response.StatusCode.value__
        if ($StatusCode -eq 401) {
            Write-Host ""
            Write-Host "ERRO 401: Token invalido ou expirado." -ForegroundColor Red
            Write-Host "Verifique seu token em: https://brasil.io/auth/tokens-api/" -ForegroundColor Yellow
            exit
        } elseif ($StatusCode -eq 429) {
            Write-Host " Rate limit. Aguardando 10s..." -ForegroundColor Yellow
            Start-Sleep -Seconds 10
            continue
        } else {
            Write-Host " Erro: $($_.Exception.Message)" -ForegroundColor Red
            break
        }
    }

    $Count = $Resp.results.Count
    $Total = $Resp.count
    Write-Host " $Count empresas (total: $Total)" -ForegroundColor Green

    foreach ($emp in $Resp.results) {
        $Todas += [PSCustomObject]@{
            cnpj_basico         = $emp.cnpj
            razao_social        = $emp.razao_social
            nome_fantasia       = $emp.nome_fantasia
            situacao            = $emp.situacao_cadastral
            data_abertura       = $emp.data_inicio_atividade
            cnae_principal      = $emp.cnae_fiscal
            cnae_descricao      = $emp.cnae_fiscal_descricao
            natureza_juridica   = $emp.natureza_juridica_descricao
            porte               = $emp.porte
            capital_social      = $emp.capital_social
            logradouro          = $emp.logradouro
            numero              = $emp.numero
            complemento         = $emp.complemento
            bairro              = $emp.bairro
            municipio           = $emp.municipio
            uf                  = $emp.uf
            cep                 = $emp.cep
            telefone1           = $emp.ddd_telefone_1
            telefone2           = $emp.ddd_telefone_2
            email               = $emp.email
            endereco_completo   = "$($emp.logradouro), $($emp.numero) $($emp.complemento) - $($emp.bairro) - $($emp.municipio)/$($emp.uf) - CEP $($emp.cep)"
        }
    }

    if ($MaxPaginas -gt 0 -and $Pagina -ge $MaxPaginas) {
        Write-Host "Limite de $MaxPaginas paginas atingido." -ForegroundColor Yellow
        break
    }

    $Url = $Resp.next
    $Pagina++

    # Pequena pausa para nao sobrecarregar a API
    if ($Url) { Start-Sleep -Milliseconds 500 }

} while ($Url)

Write-Host ""
Write-Host "=========================================================" -ForegroundColor Cyan
Write-Host "  RESULTADO" -ForegroundColor Cyan
Write-Host "=========================================================" -ForegroundColor Cyan
Write-Host "  Total coletado: $($Todas.Count) empresas" -ForegroundColor Green

if ($Todas.Count -gt 0) {
    $Todas | Export-Csv -Path $OutFile -NoTypeInformation -Encoding UTF8
    Write-Host "  Arquivo salvo: $OutFile" -ForegroundColor Green

    $ComTel = ($Todas | Where-Object { $_.telefone1 -ne "" -and $_.telefone1 -ne $null }).Count
    $ComEmail = ($Todas | Where-Object { $_.email -ne "" -and $_.email -ne $null }).Count
    $Ativas = ($Todas | Where-Object { $_.situacao -like "*ATIVA*" }).Count

    Write-Host "  Com telefone:  $ComTel" -ForegroundColor Cyan
    Write-Host "  Com email:     $ComEmail" -ForegroundColor Cyan
    Write-Host "  Situacao ATIVA: $Ativas" -ForegroundColor Cyan
    Write-Host "=========================================================" -ForegroundColor Cyan

    # Preview
    Write-Host ""
    Write-Host "Primeiras 5 empresas:" -ForegroundColor Yellow
    $Todas | Select-Object -First 5 | Format-Table razao_social, situacao, telefone1, email -AutoSize
} else {
    Write-Host "  Nenhuma empresa encontrada." -ForegroundColor Red
}
