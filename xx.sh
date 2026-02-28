# Buat direktori untuk menyimpan hasil ekstrak
mkdir -p extracted_scripts

# Ambil semua file PHP dari folder models, controllers, dan core
for dir in "application/models" "application/controllers" "application/core"; do
  # Cari file PHP di direktori
  find "$dir" -type f -name "*.php" | while read -r file; do
    # Buat nama file output berdasarkan path file asli
    output_file="extracted_scripts/$(echo "$file" | sed 's/\//_/g').txt"
    
    # Tulis path file asli ke file output
    echo "File: $file" > "$output_file"
    
    # Tambahkan isi file PHP ke file output
    cat "$file" >> "$output_file"
    
    # Beri jarak antara path dan isi file
    echo -e "\n\n" >> "$output_file"
  done
done

# Beri pesan sukses
echo "Semua script PHP telah diekstrak dan disimpan di folder 'extracted_scripts'."
