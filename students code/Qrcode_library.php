<?php
defined('BASEPATH') OR exit('No direct script access allowed');

use Endroid\QrCode\QrCode;
use Endroid\QrCode\Writer\PngWriter;
use Endroid\QrCode\Encoding\Encoding;
use Endroid\QrCode\ErrorCorrectionLevel\ErrorCorrectionLevelHigh;
use Endroid\QrCode\Color\Color;
use Endroid\QrCode\RoundBlockSizeMode\RoundBlockSizeModeMargin;

/**
 * QR Code Library
 * Handles QR code generation for attendance
 */
class Qrcode_library {
    
    // CodeIgniter instance
    protected $CI;
    
    // QR Code settings
    protected $size = 300;
    protected $margin = 10;
    protected $foreground_color = [0, 0, 0];
    protected $background_color = [255, 255, 255];
    
    /**
     * Constructor
     */
    public function __construct() {
        // Get CI instance
        $this->CI =& get_instance();
    }
    
    /**
     * Generate QR code
     * 
     * @param string $data Data to encode in QR code
     * @param array $options Options for QR code generation
     * @return string Base64 encoded image data
     */
    public function generate($data, $options = []) {
        // Set options
        $size = $options['size'] ?? $this->size;
        $margin = $options['margin'] ?? $this->margin;
        $foreground = $options['foreground'] ?? $this->foreground_color;
        $background = $options['background'] ?? $this->background_color;
        
        // Create QR code instance
        $qrCode = QrCode::create($data)
            ->setEncoding(new Encoding('UTF-8'))
            ->setErrorCorrectionLevel(new ErrorCorrectionLevelHigh())
            ->setSize($size)
            ->setMargin($margin)
            ->setRoundBlockSizeMode(new RoundBlockSizeModeMargin())
            ->setForegroundColor(new Color($foreground[0], $foreground[1], $foreground[2]))
            ->setBackgroundColor(new Color($background[0], $background[1], $background[2]));
        
        // Create writer
        $writer = new PngWriter();
        
        // Write QR code
        $result = $writer->write($qrCode);
        
        // Return base64 encoded image
        return $result->getDataUri();
    }
    
    /**
     * Generate QR code and save to file
     * 
     * @param string $data Data to encode in QR code
     * @param string $path Path to save QR code
     * @param array $options Options for QR code generation
     * @return bool Success or failure
     */
    public function generate_file($data, $path, $options = []) {
        // Set options
        $size = $options['size'] ?? $this->size;
        $margin = $options['margin'] ?? $this->margin;
        $foreground = $options['foreground'] ?? $this->foreground_color;
        $background = $options['background'] ?? $this->background_color;
        
        // Create QR code instance
        $qrCode = QrCode::create($data)
            ->setEncoding(new Encoding('UTF-8'))
            ->setErrorCorrectionLevel(new ErrorCorrectionLevelHigh())
            ->setSize($size)
            ->setMargin($margin)
            ->setRoundBlockSizeMode(new RoundBlockSizeModeMargin())
            ->setForegroundColor(new Color($foreground[0], $foreground[1], $foreground[2]))
            ->setBackgroundColor(new Color($background[0], $background[1], $background[2]));
        
        // Create writer
        $writer = new PngWriter();
        
        // Write QR code
        $result = $writer->write($qrCode);
        
        // Save to file
        return file_put_contents($path, $result->getString()) !== false;
    }
    
    /**
     * Generate random code for attendance
     * 
     * @param int $length Length of the code
     * @return string Random code
     */
    public function generate_random_code($length = 6) {
        // Use only digits for easier input
        $characters = '0123456789';
        $code = '';
        
        for ($i = 0; $i < $length; $i++) {
            $code .= $characters[rand(0, strlen($characters) - 1)];
        }
        
        return $code;
    }
    
    /**
     * Generate attendance QR code
     * 
     * @param int $session_id Attendance session ID
     * @param string $random_code Random code for verification
     * @param array $options Options for QR code generation
     * @return string Base64 encoded image data
     */
    public function generate_attendance_qr($session_id, $random_code, $options = []) {
        // Generate data for QR code
        $data = json_encode([
            'session_id' => $session_id,
            'code' => $random_code,
            'timestamp' => time()
        ]);
        
        // Generate QR code
        return $this->generate($data, $options);
    }
}