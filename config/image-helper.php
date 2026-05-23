<?php
/**
 * Image Helper Functions
 * Menangani default image untuk seluruh aplikasi
 */

// Default images mapping
define('DEFAULT_IMAGES', [
    'site_logo'        => 'assets/img/defaults/default-logo.png',
    'banner_image'     => 'assets/img/defaults/default-banner.jpg',
    'reseller_banner'  => 'assets/img/defaults/default-reseller-bg.jpg',
    'tenant_banner'    => 'assets/img/defaults/default-tenant-bg.jpg',
    'about_video'      => 'assets/img/defaults/default-video-thumb.jpg',
    'struktur_image'   => 'assets/img/defaults/default-struktur.jpg',
    'gallery_1'        => 'assets/img/defaults/default-gallery.jpg',
    'gallery_2'        => 'assets/img/defaults/default-gallery.jpg',
    'gallery_3'        => 'assets/img/defaults/default-gallery.jpg',
    'gallery_4'        => 'assets/img/defaults/default-gallery.jpg',
    'gallery_5'        => 'assets/img/defaults/default-gallery.jpg',
    'gallery_6'        => 'assets/img/defaults/default-gallery.jpg',
    'gallery_7'        => 'assets/img/defaults/default-gallery.jpg',
    'gallery_8'        => 'assets/img/defaults/default-gallery.jpg',
    'gallery_9'        => 'assets/img/defaults/default-gallery.jpg',
    'gallery_10'       => 'assets/img/defaults/default-gallery.jpg',
    'gallery_11'       => 'assets/img/defaults/default-gallery.jpg',
    'gallery_12'       => 'assets/img/defaults/default-gallery.jpg',
]);

/**
 * Ambil setting dengan default fallback
 * 
 * @param mysqli $conn Database connection
 * @param string $name Nama setting
 * @param string $default Default value jika tidak ada
 * @return string Path gambar atau default
 */
function getSetting($conn, $name, $default = '') {
    $name = mysqli_real_escape_string($conn, $name);
    $q = mysqli_query($conn, "SELECT nilai FROM settings WHERE nama_setting='$name' LIMIT 1");
    
    if (!$q) return $default;
    
    $data = mysqli_fetch_assoc($q);
    $value = $data['nilai'] ?? '';
    
    // Jika kosong atau null, return default
    if (empty(trim($value))) {
        return $default;
    }
    
    return $value;
}

/**
 * Ambil gambar dengan auto-fallback ke default
 * 
 * @param mysqli $conn Database connection
 * @param string $settingName Nama setting
 * @return string Path gambar yang valid
 */
function getImage($conn, $settingName) {
    // Ambil dari database
    $value = getSetting($conn, $settingName, '');
    
    // Jika kosong, gunakan default dari mapping
    if (empty($value)) {
        return DEFAULT_IMAGES[$settingName] ?? 'assets/img/defaults/default-placeholder.jpg';
    }
    
    // Cek apakah file ada di server
    $filePath = $value;
    if (!file_exists($filePath)) {
        return DEFAULT_IMAGES[$settingName] ?? 'assets/img/defaults/default-placeholder.jpg';
    }
    
    return $value;
}

/**
 * Ambil gambar untuk admin (dengan preview default)
 * 
 * @param mysqli $conn Database connection
 * @param string $settingName Nama setting
 * @return string Path gambar untuk preview
 */
function getImageForAdmin($conn, $settingName) {
    $value = getSetting($conn, $settingName, '');
    
    // Jika kosong, return default
    if (empty($value)) {
        $default = DEFAULT_IMAGES[$settingName] ?? 'assets/img/defaults/default-placeholder.jpg';
        return $default;
    }
    
    // Cek apakah file ada
    if (!file_exists('../../' . $value)) {
        return DEFAULT_IMAGES[$settingName] ?? 'assets/img/defaults/default-placeholder.jpg';
    }
    
    return $value;
}

/**
 * Ambil semua gambar gallery dengan default
 * 
 * @param mysqli $conn Database connection
 * @return array Array of image paths
 */
function getGalleryImages($conn) {
    $q = mysqli_query($conn, "
        SELECT nilai 
        FROM settings 
        WHERE nama_setting LIKE 'gallery_%'
        ORDER BY nama_setting ASC
    ");
    
    $images = [];
    
    while ($g = mysqli_fetch_assoc($q)) {
        if (!empty($g['nilai']) && file_exists($g['nilai'])) {
            $images[] = $g['nilai'];
        }
    }
    
    // Jika tidak ada gambar sama sekali, gunakan default
    if (empty($images)) {
        $images = [
            'assets/img/defaults/default-gallery.jpg',
            'assets/img/defaults/default-gallery.jpg',
            'assets/img/defaults/default-gallery.jpg',
            'assets/img/defaults/default-gallery.jpg',
        ];
    }
    
    return $images;
}

/**
 * Check if image is default
 * 
 * @param string $imagePath Path gambar
 * @return bool True jika default image
 */
function isDefaultImage($imagePath) {
    return strpos($imagePath, 'defaults/') !== false;
}
