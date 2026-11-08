param(
    [Parameter(Mandatory = $true)][string]$Document,
    [Parameter(Mandatory = $true)][ValidateSet('update', 'pdf')][string]$Mode
)

$ErrorActionPreference = 'Stop'
$full = (Resolve-Path $Document).Path
$pdf = [IO.Path]::ChangeExtension($full, '.pdf')

$update = {
    param([string]$full)
    $word = New-Object -ComObject Word.Application
    $word.DisplayAlerts = 0
    $word.Options.PrintBackground = $false
    $opened = $word.Documents.Open($full, $false, $false, $false)
    foreach ($toc in $opened.TablesOfContents) { $toc.Update() | Out-Null }
    foreach ($tof in $opened.TablesOfFigures) { $tof.Update() | Out-Null }
    $opened.Fields.Update() | Out-Null
    foreach ($toc in $opened.TablesOfContents) { $toc.Update() | Out-Null }
    foreach ($tof in $opened.TablesOfFigures) { $tof.Update() | Out-Null }
    $opened.Save()
    $opened.Close($false)
    $word.Options.PrintBackground = $true
    $word.Quit()
    'updated'
}

$export = {
    param([string]$full, [string]$pdf)
    $word = New-Object -ComObject Word.Application
    $word.DisplayAlerts = 0
    $word.Options.PrintBackground = $false
    $opened = $word.Documents.Open($full, $false, $false, $false)
    $opened.ExportAsFixedFormat($pdf, 17)
    $opened.Close($false)
    $word.Options.PrintBackground = $true
    $word.Quit()
    'exported'
}

if ($Mode -eq 'update') {
    $job = Start-Job -ScriptBlock $update -ArgumentList $full
}
else {
    $job = Start-Job -ScriptBlock $export -ArgumentList $full, $pdf
}
Wait-Job $job | Out-Null
Receive-Job $job
if ($job.State -ne 'Completed') { exit 1 }
