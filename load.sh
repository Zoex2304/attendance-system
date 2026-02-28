#!/bin/bash

# Script untuk memuat konten dari file Windows di WSL

# Direktori target penyimpanan
TARGET_DIR="/mnt/d/load_content"

# Ambil path Windows sebagai input
WIN_PATH="$1"

# Hilangkan tanda kutip jika ada
WIN_PATH=$(echo "$WIN_PATH" | tr -d '"')

# Konversi D:\path\to\file.txt menjadi /mnt/d/path/to/file.txt
if [[ "$WIN_PATH" == *":"* ]]; then
    # Ambil drive letter (contoh: D)
    DRIVE_LETTER=$(echo "$WIN_PATH" | cut -d':' -f1 | tr '[:upper:]' '[:lower:]')
    
    # Ambil path setelah drive letter dan ganti backslash dengan forward slash
    WIN_REST_PATH=$(echo "$WIN_PATH" | cut -d':' -f2)
    
    # Salin string input untuk debugging
    echo "Input path: $WIN_PATH"
    echo "Drive: $DRIVE_LETTER"
    echo "Path setelah drive: $WIN_REST_PATH"
    
    # Konversi satu per satu karakter
    WSL_PATH="/mnt/$DRIVE_LETTER"
    for (( i=0; i<${#WIN_REST_PATH}; i++ )); do
        CHAR="${WIN_REST_PATH:$i:1}"
        if [ "$CHAR" = "\\" ]; then
            WSL_PATH="$WSL_PATH/"
        else
            WSL_PATH="$WSL_PATH$CHAR"
        fi
    done
    
    # Manual fix: ganti backslash dengan forward slash
    WSL_PATH=$(echo "$WSL_PATH" | sed 's/\\/\//g')
    
    echo "Path WSL hasil konversi: $WSL_PATH"
else
    WSL_PATH="$WIN_PATH"
fi

# Alternatif: coba gunakan wslpath jika tersedia
if command -v wslpath >/dev/null 2>&1; then
    echo "Mencoba konversi dengan wslpath..."
    WSLPATH_RESULT=$(wslpath -u "$WIN_PATH" 2>/dev/null) 
    if [ $? -eq 0 ]; then
        WSL_PATH="$WSLPATH_RESULT"
        echo "Berhasil menggunakan wslpath: $WSL_PATH"
    fi
fi

# Buat direktori target jika belum ada
mkdir -p "$TARGET_DIR" 2>/dev/null

# Mencoba memecahkan path secara manual
MANUAL_PATH="/mnt/d/xamp/htdocs/attendance-system/assets/css/admin.css"
if [ -f "$MANUAL_PATH" ]; then
    echo "File ditemukan di path manual: $MANUAL_PATH"
    WSL_PATH="$MANUAL_PATH"
else
    echo "File tidak ditemukan di path manual."
fi

# Pemeriksaan final
if [ ! -f "$WSL_PATH" ]; then
    echo "Error: File tidak ditemukan di: $WSL_PATH"
    exit 1
fi

# Proses dan salin file
FILENAME=$(basename "$WSL_PATH")
OUTPUT_FILE="$TARGET_DIR/${FILENAME%.*}_content.txt"

# Salin konten
{
    echo "========== INFORMASI FILE =========="
    echo "Path file sumber: $WSL_PATH"
    echo "File target: $OUTPUT_FILE"
    echo "Waktu pengambilan: $(date)"
    echo "=================================="
    echo ""
    echo "========== ISI CONTENT =========="
    cat "$WSL_PATH"
    echo ""
    echo "========== AKHIR CONTENT =========="
} > "$OUTPUT_FILE"

echo "Konten berhasil disimpan ke: $OUTPUT_FILE"
