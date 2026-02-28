<?php
// application/helpers/school_api_helper.php

if (!function_exists('fetch_schools_from_api')) {
    /**
     * Mengambil data sekolah dari API.
     *
     * @return array
     */
    function fetch_schools_from_api() {
        $url = "https://api-sekolah-indonesia.vercel.app/sekolah"; // Ganti dengan endpoint yang benar
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
        $output = curl_exec($ch);
        
        if (curl_errno($ch)) {
            // Handle error
            return [];
        }
        
        curl_close($ch);
        
        $data = json_decode($output, true);
        
        // Periksa struktur respons API
        if (isset($data['dataSekolah'])) {
            return $data['dataSekolah']; // Ambil data sekolah dari key 'dataSekolah'
        } else {
            return []; // Jika struktur tidak sesuai
        }
    }
}
?>