# Script untuk copy file dengan menyimpan path asli
# Akan berjalan dalam loop sampai Ctrl+Q ditekan

# Target directory untuk menyimpan file hasil copy
$targetDir = "D:"
if (-not (Test-Path $targetDir)) {
    New-Item -ItemType Directory -Path $targetDir -Force
}

Write-Host "Script copy file dimulai. Tekan Ctrl+Q untuk keluar." -ForegroundColor Green
Write-Host "File hasil copy akan disimpan di: $targetDir" -ForegroundColor Cyan

# Set untuk menangkap Ctrl+Q
$Host.UI.RawUI.FlushInputBuffer()
$running = $true

while ($running) {
    Write-Host "`n" -NoNewline
    $sourcePath = Read-Host "Masukkan file yang ingin di copy (atau tekan Ctrl+Q untuk keluar)"
    
    # Cek apakah Ctrl+Q ditekan
    if ([console]::KeyAvailable) {
        $key = [console]::ReadKey($true)
        if ($key.Key -eq "Q" -and $key.Modifiers -eq "Control") {
            $running = $false
            Write-Host "Keluar dari program..." -ForegroundColor Yellow
            break
        }
    }
    
    # Proses file jika path tidak kosong
    if (-not [string]::IsNullOrWhiteSpace($sourcePath)) {
        # Cek apakah file ada
        if (Test-Path $sourcePath -PathType Leaf) {
            try {
                # Ambil nama file dari path
                $fileName = [System.IO.Path]::GetFileNameWithoutExtension($sourcePath)
                # Buat nama file tujuan dengan ekstensi .txt
                $targetPath = Join-Path -Path $targetDir -ChildPath "$fileName.txt"
                
                # Salin konten file
                Get-Content $sourcePath | Set-Content $targetPath
                
                # Tambahkan path asli ke dalam file
                "Source file path: $sourcePath" | Add-Content $targetPath
                
                Write-Host "File berhasil di copy, file berada di: $targetPath" -ForegroundColor Green
            }
            catch {
                Write-Host "Error: $_" -ForegroundColor Red
            }
        }
        else {
            Write-Host "File tidak ditemukan: $sourcePath" -ForegroundColor Red
        }
    }
}

Write-Host "Program selesai." -ForegroundColor Green
