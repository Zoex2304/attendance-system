NIM = "2790"

# Import library yang dibutuhkan
import pandas as pd
import numpy as np
import matplotlib.pyplot as plt
from collections import Counter

# Baca dataset
filePath = '/content/drive/MyDrive/statistics/Data Statistika Nilai 40 siswa.csv'
data_2790 = pd.read_csv(filePath)

# Tampilkan dataset
print("Dataset Nilai Siswa:")
print(data_2790)

# Mean
mean_2790 = data_2790.mean()
print("\n- Mean")
print("Mean of the dataset:")
print(mean_2790)

# Visualisasi Mean
plt.hist(data_2790)
plt.xlabel('Nilai')
plt.ylabel('Frekuensi')
plt.title('Histogram of Data')
plt.show()

# Median
median_2790 = data_2790.median()
print("\n- Median")
print("Median of the dataset:")
print(median_2790)

# Visualisasi Median
plt.hist(data_2790)
plt.xlabel('Nilai')
plt.ylabel('Frekuensi')
plt.title('Histogram of Data')
plt.show()

# Modus
nilai_list = data_2790.iloc[:, 0].tolist()
counter = Counter(nilai_list)
modus_value = counter.most_common(1)[0][0]

# Mendapatkan nama kolom pertama secara dinamis
nama_kolom = data_2790.columns[0]

print("\n- Modus")
print("Mode of the dataset:")
print("[ ]    Mode")
print(f"{nama_kolom}    {int(modus_value)}")

# Visualisasi Modus
plt.hist(data_2790)
plt.xlabel('Nilai')
plt.ylabel('Frekuensi')
plt.title('Histogram of Data')
plt.show()