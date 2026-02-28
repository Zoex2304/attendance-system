#!/bin/bash

# Script untuk memuat konten dari file dan menyimpannya ke direktori target
# dengan informasi path

# Cek jumlah argumen
if [ $# -lt 1 ]; then
    echo "Penggunaan: $0 <file_sumber>"
    exit 1
fi

# Direktori target penyimpanan
TARGET_DIR="/mnt/d/load_content"

# File sumber
SOURCE_FILE="$1"

# Cek apakah file sumber ada
if [ ! -f "$SOURCE_FILE" ]; then
    echo "Error: File '$SOURCE_FILE' tidak ditemukan."
    exit 1
fi

# Buat direktori target jika belum ada
if [ ! -d "$TARGET_DIR" ]; then
    mkdir -p "$TARGET_DIR"
    if [ $? -ne 0 ]; then
        echo "Error: Gagal membuat direktori target '$TARGET_DIR'."
        exit 1
    fi
    echo "Direktori target '$TARGET_DIR' berhasil dibuat."
fi

# Buat nama file output (menggunakan basename dari file sumber)
FILENAME=$(basename "$SOURCE_FILE")
OUTPUT_FILE="$TARGET_DIR/${FILENAME%.*}_content.txt"

# Dapatkan absolute path dari file sumber
ABSOLUTE_PATH=$(realpath "$SOURCE_FILE")

# Simpan konten file dan informasi path ke file output
{
    echo "========== INFORMASI FILE =========="
    echo "Path file sumber: $ABSOLUTE_PATH"
    echo "File target: $OUTPUT_FILE"
    echo "Waktu pengambilan: $(date)"
    echo "=================================="
    echo ""
    echo "========== ISI CONTENT =========="
    cat "$SOURCE_FILE"
    echo ""
    echo "========== AKHIR CONTENT =========="
} > "$OUTPUT_FILE"

echo "Konten dari '$SOURCE_FILE' berhasil dimuat dan disimpan ke '$OUTPUT_FILE'"
echo "Path file sumber: $ABSOLUTE_PATH"

# Informasi tambahan
echo ""
echo "Ukuran file sumber: $(du -h "$SOURCE_FILE" | cut -f1)"
echo "Ukuran file target: $(du -h "$OUTPUT_FILE" | cut -f1)"
echo "Jumlah baris: $(wc -l "$SOURCE_FILE" | cut -d' ' -f1)"
