<?php
/**
 * WebP Converter Class
 * 
 * Handles automatic conversion of images to WebP format
 * 
 * @package WP_CDN_Integration
 * @since 2.0.0
 */

if (!defined('ABSPATH')) {
    exit;
}

class CDN_Integration_WebP_Converter {
    
    /**
     * License manager instance
     * 
     * @var CDN_Integration_License_Manager
     */
    private $license_manager;
    
    /**
     * Logger instance
     * 
     * @var CDN_Integration_Logger
     */
    private $logger;
    
    /**
     * Constructor
     * 
     * @since 2.0.0
     */
    public function __construct() {
        $this->license_manager = new CDN_Integration_License_Manager();
        $this->logger = new CDN_Integration_Logger();
        
        // Hook into WordPress upload process
        add_action('wp_handle_upload', array($this, 'convert_uploaded_image_to_webp'), 10, 2);
        add_action('wp_generate_attachment_metadata', array($this, 'convert_attachment_to_webp'), 10, 2);
    }
    
    /**
     * Check if WebP conversion is enabled
     * 
     * @since 2.0.0
     * @return bool
     */
    public function is_webp_conversion_enabled() {
        // Only available for Pro users
        if (!$this->license_manager->is_license_valid()) {
            return false;
        }
        
        $options = get_option('wp_cdn_integration_settings', array());
        return isset($options['webp_conversion']) && $options['webp_conversion'] === '1';
    }
    
    /**
     * Get WebP conversion settings
     * 
     * @since 2.0.0
     * @return array
     */
    public function get_webp_settings() {
        $options = get_option('wp_cdn_integration_settings', array());
        
        return array(
            'enabled' => $this->is_webp_conversion_enabled(),
            'quality' => isset($options['webp_quality']) ? intval($options['webp_quality']) : 85,
            'convert_formats' => isset($options['webp_convert_formats']) ? $options['webp_convert_formats'] : array('jpg', 'jpeg', 'png')
        );
    }
    
    /**
     * Check if image format should be converted
     * 
     * @since 2.0.0
     * @param string $file_path Path to the image file
     * @return bool
     */
    public function should_convert_image($file_path) {
        if (!$this->is_webp_conversion_enabled()) {
            return false;
        }
        
        $settings = $this->get_webp_settings();
        $extension = strtolower(pathinfo($file_path, PATHINFO_EXTENSION));
        
        return in_array($extension, $settings['convert_formats']);
    }
    
    /**
     * Convert image to WebP format
     * 
     * @since 2.0.0
     * @param string $source_path Path to source image
     * @param string $destination_path Path for WebP output (optional)
     * @return array Result with success status and file path
     */
    public function convert_to_webp($source_path, $destination_path = null) {
        if (!$this->is_webp_conversion_enabled()) {
            return array(
                'success' => false,
                'message' => __('WebP conversion is not enabled', 'wp-cdn-integration')
            );
        }
        
        if (!file_exists($source_path)) {
            return array(
                'success' => false,
                'message' => __('Source image file not found', 'wp-cdn-integration')
            );
        }
        
        // Check if WebP is supported
        if (!function_exists('imagewebp')) {
            return array(
                'success' => false,
                'message' => __('WebP support is not available on this server', 'wp-cdn-integration')
            );
        }
        
        $settings = $this->get_webp_settings();
        $extension = strtolower(pathinfo($source_path, PATHINFO_EXTENSION));
        
        // Generate destination path if not provided
        if (!$destination_path) {
            $destination_path = str_replace('.' . $extension, '.webp', $source_path);
        }
        
        try {
            // Load image based on format
            $image = $this->load_image($source_path, $extension);
            if (!$image) {
                return array(
                    'success' => false,
                    'message' => __('Failed to load source image', 'wp-cdn-integration')
                );
            }
            
            // Convert to WebP
            $quality = $settings['quality'];
            $result = imagewebp($image, $destination_path, $quality);
            
            // Clean up memory
            imagedestroy($image);
            
            if ($result) {
                // Log successful conversion
                $this->logger->log('WebP conversion successful: ' . basename($source_path) . ' -> ' . basename($destination_path));
                
                return array(
                    'success' => true,
                    'webp_path' => $destination_path,
                    'original_size' => filesize($source_path),
                    'webp_size' => filesize($destination_path),
                    'compression_ratio' => round((1 - filesize($destination_path) / filesize($source_path)) * 100, 2)
                );
            } else {
                return array(
                    'success' => false,
                    'message' => __('Failed to save WebP image', 'wp-cdn-integration')
                );
            }
            
        } catch (Exception $e) {
            $this->logger->log('WebP conversion error: ' . $e->getMessage());
            return array(
                'success' => false,
                'message' => __('WebP conversion failed: ' . $e->getMessage(), 'wp-cdn-integration')
            );
        }
    }
    
    /**
     * Load image resource based on format
     * 
     * @since 2.0.0
     * @param string $file_path Path to image file
     * @param string $extension File extension
     * @return resource|false
     */
    private function load_image($file_path, $extension) {
        switch ($extension) {
            case 'jpg':
            case 'jpeg':
                return imagecreatefromjpeg($file_path);
            case 'png':
                return imagecreatefrompng($file_path);
            case 'gif':
                return imagecreatefromgif($file_path);
            case 'bmp':
                return imagecreatefrombmp($file_path);
            default:
                return false;
        }
    }
    
    /**
     * Convert uploaded image to WebP
     * 
     * @since 2.0.0
     * @param array $upload Array of upload data
     * @param string $context Upload context
     * @return array Modified upload data
     */
    public function convert_uploaded_image_to_webp($upload, $context) {
        if (!$this->should_convert_image($upload['file'])) {
            return $upload;
        }
        
        $result = $this->convert_to_webp($upload['file']);
        
        if ($result['success']) {
            // Update upload data to use WebP file
            $upload['file'] = $result['webp_path'];
            $upload['url'] = str_replace($upload['file'], $result['webp_path'], $upload['url']);
            $upload['type'] = 'image/webp';
            
            // Store conversion info for later use
            $upload['webp_conversion'] = $result;
            
            $this->logger->log('Uploaded image converted to WebP: ' . basename($result['webp_path']) . ' (Compression: ' . $result['compression_ratio'] . '%)');
        }
        
        return $upload;
    }
    
    /**
     * Convert attachment to WebP during metadata generation
     * 
     * @since 2.0.0
     * @param array $metadata Attachment metadata
     * @param int $attachment_id Attachment ID
     * @return array Modified metadata
     */
    public function convert_attachment_to_webp($metadata, $attachment_id) {
        if (!$this->is_webp_conversion_enabled()) {
            return $metadata;
        }
        
        $file_path = get_attached_file($attachment_id);
        if (!$file_path || !$this->should_convert_image($file_path)) {
            return $metadata;
        }
        
        $result = $this->convert_to_webp($file_path);
        
        if ($result['success']) {
            // Update metadata to include WebP information
            $metadata['webp'] = array(
                'file' => basename($result['webp_path']),
                'width' => $metadata['width'] ?? 0,
                'height' => $metadata['height'] ?? 0,
                'mime-type' => 'image/webp',
                'compression_ratio' => $result['compression_ratio'],
                'original_size' => $result['original_size'],
                'webp_size' => $result['webp_size']
            );
            
            // Store WebP path in attachment meta
            update_post_meta($attachment_id, '_webp_file_path', $result['webp_path']);
            update_post_meta($attachment_id, '_webp_conversion_data', $result);
        }
        
        return $metadata;
    }
    
    /**
     * Get WebP URL for an attachment
     * 
     * @since 2.0.0
     * @param int $attachment_id Attachment ID
     * @return string|false WebP URL or false if not available
     */
    public function get_webp_url($attachment_id) {
        $webp_path = get_post_meta($attachment_id, '_webp_file_path', true);
        
        if ($webp_path && file_exists($webp_path)) {
            $upload_dir = wp_upload_dir();
            return str_replace($upload_dir['basedir'], $upload_dir['baseurl'], $webp_path);
        }
        
        return false;
    }
    
    /**
     * Generate WebP versions for existing images with advanced batch processing
     * 
     * @since 2.0.0
     * @param int $limit Number of images to process (0 = all)
     * @param int $batch_size Number of images to process per batch
     * @param callable $progress_callback Optional progress callback
     * @return array Processing results with detailed statistics
     */
    public function convert_existing_images($limit = 0, $batch_size = 10, $progress_callback = null) {
        if (!$this->is_webp_conversion_enabled()) {
            return array(
                'success' => false,
                'message' => __('WebP conversion is not enabled', 'wp-cdn-integration')
            );
        }
        
        $start_time = microtime(true);
        
        $args = array(
            'post_type' => 'attachment',
            'post_mime_type' => 'image',
            'post_status' => 'inherit',
            'posts_per_page' => $limit > 0 ? $limit : -1,
            'meta_query' => array(
                array(
                    'key' => '_webp_file_path',
                    'compare' => 'NOT EXISTS'
                )
            )
        );
        
        $attachments = get_posts($args);
        $results = array(
            'total_images' => count($attachments),
            'processed' => 0,
            'converted' => 0,
            'failed' => 0,
            'skipped' => 0,
            'total_savings' => 0,
            'total_original_size' => 0,
            'total_webp_size' => 0,
            'start_time' => $start_time,
            'end_time' => null,
            'total_time' => 0,
            'average_compression' => 0,
            'details' => array()
        );
        
        $this->logger->log("Starting WebP conversion for " . count($attachments) . " images in batches of {$batch_size}", 'info');
        
        // Process images in batches
        $batches = array_chunk($attachments, $batch_size);
        
        foreach ($batches as $batch_index => $batch) {
            $batch_start_time = microtime(true);
            $this->logger->log("Processing WebP batch " . ($batch_index + 1) . " of " . count($batches), 'info');
            
            foreach ($batch as $attachment) {
                $file_path = get_attached_file($attachment->ID);
                
                if (!$file_path || !$this->should_convert_image($file_path)) {
                    $results['skipped']++;
                    $results['details'][] = array(
                        'attachment_id' => $attachment->ID,
                        'file' => basename($file_path),
                        'status' => 'skipped',
                        'reason' => 'Not suitable for conversion'
                    );
                    continue;
                }
                
                $results['processed']++;
                
                // Get original file size
                $original_size = file_exists($file_path) ? filesize($file_path) : 0;
                $results['total_original_size'] += $original_size;
                
                $result = $this->convert_to_webp($file_path);
                
                if ($result['success']) {
                    $results['converted']++;
                    $results['total_savings'] += ($result['original_size'] - $result['webp_size']);
                    $results['total_webp_size'] += $result['webp_size'];
                    
                    // Update attachment metadata
                    update_post_meta($attachment->ID, '_webp_file_path', $result['webp_path']);
                    update_post_meta($attachment->ID, '_webp_conversion_data', $result);
                    
                    $results['details'][] = array(
                        'attachment_id' => $attachment->ID,
                        'file' => basename($file_path),
                        'status' => 'success',
                        'original_size' => $result['original_size'],
                        'webp_size' => $result['webp_size'],
                        'compression_ratio' => $result['compression_ratio']
                    );
                    
                    $this->logger->log("WebP conversion successful: " . basename($file_path) . " (saved " . $result['compression_ratio'] . "%)", 'info');
                } else {
                    $results['failed']++;
                    $results['details'][] = array(
                        'attachment_id' => $attachment->ID,
                        'file' => basename($file_path),
                        'status' => 'failed',
                        'reason' => $result['message']
                    );
                    
                    $this->logger->log("WebP conversion failed: " . basename($file_path) . " - " . $result['message'], 'error');
                }
                
                // Call progress callback if provided
                if ($progress_callback && is_callable($progress_callback)) {
                    $progress_data = array(
                        'batch_index' => $batch_index + 1,
                        'total_batches' => count($batches),
                        'processed_images' => $results['processed'],
                        'total_images' => $results['total_images'],
                        'converted' => $results['converted'],
                        'failed' => $results['failed'],
                        'skipped' => $results['skipped'],
                        'total_savings' => $results['total_savings'],
                        'elapsed_time' => microtime(true) - $start_time
                    );
                    $progress_callback($results, $progress_data);
                }
            }
            
            // Small delay between batches to prevent server overload
            if ($batch_index < count($batches) - 1) {
                usleep(500000); // 0.5 second
            }
        }
        
        // Calculate final statistics
        $results['end_time'] = microtime(true);
        $results['total_time'] = $results['end_time'] - $results['start_time'];
        $results['average_compression'] = $results['total_original_size'] > 0 ? 
            round((1 - $results['total_webp_size'] / $results['total_original_size']) * 100, 2) : 0;
        
        $this->logger->log("WebP conversion completed in " . round($results['total_time'], 2) . "s. " . 
                          $results['converted'] . " converted, " . $results['failed'] . " failed, " . 
                          $results['skipped'] . " skipped. Total savings: " . 
                          $this->format_bytes($results['total_savings']) . " (" . $results['average_compression'] . "%)", 'info');
        
        return $results;
    }
    
    /**
     * Convert images to WebP with advanced optimization settings
     * 
     * @since 2.0.0
     * @param string $source_path Path to source image
     * @param string $destination_path Path for WebP output (optional)
     * @param array $options Conversion options
     * @return array Result with success status and file path
     */
    public function convert_to_webp_advanced($source_path, $destination_path = null, $options = array()) {
        if (!$this->is_webp_conversion_enabled()) {
            return array(
                'success' => false,
                'message' => __('WebP conversion is not enabled', 'wp-cdn-integration')
            );
        }
        
        if (!file_exists($source_path)) {
            return array(
                'success' => false,
                'message' => __('Source image file not found', 'wp-cdn-integration')
            );
        }
        
        // Check if WebP is supported
        if (!function_exists('imagewebp')) {
            return array(
                'success' => false,
                'message' => __('WebP support is not available on this server', 'wp-cdn-integration')
            );
        }
        
        $settings = $this->get_webp_settings();
        $extension = strtolower(pathinfo($source_path, PATHINFO_EXTENSION));
        
        // Generate destination path if not provided
        if (!$destination_path) {
            $destination_path = str_replace('.' . $extension, '.webp', $source_path);
        }
        
        // Default options
        $default_options = array(
            'quality' => $settings['quality'],
            'lossless' => false,
            'preserve_metadata' => true,
            'resize' => false,
            'max_width' => 0,
            'max_height' => 0,
            'strip_metadata' => false
        );
        
        $options = array_merge($default_options, $options);
        
        try {
            // Load image based on format
            $image = $this->load_image($source_path, $extension);
            if (!$image) {
                return array(
                    'success' => false,
                    'message' => __('Failed to load source image', 'wp-cdn-integration')
                );
            }
            
            // Get original dimensions
            $original_width = imagesx($image);
            $original_height = imagesy($image);
            
            // Resize if needed
            if ($options['resize'] && ($options['max_width'] > 0 || $options['max_height'] > 0)) {
                $new_dimensions = $this->calculate_resize_dimensions(
                    $original_width, 
                    $original_height, 
                    $options['max_width'], 
                    $options['max_height']
                );
                
                if ($new_dimensions['width'] !== $original_width || $new_dimensions['height'] !== $original_height) {
                    $resized_image = imagecreatetruecolor($new_dimensions['width'], $new_dimensions['height']);
                    
                    // Preserve transparency
                    if ($extension === 'png' || $extension === 'gif') {
                        imagealphablending($resized_image, false);
                        imagesavealpha($resized_image, true);
                        $transparent = imagecolorallocatealpha($resized_image, 255, 255, 255, 127);
                        imagefilledrectangle($resized_image, 0, 0, $new_dimensions['width'], $new_dimensions['height'], $transparent);
                    }
                    
                    imagecopyresampled(
                        $resized_image, $image, 
                        0, 0, 0, 0, 
                        $new_dimensions['width'], $new_dimensions['height'], 
                        $original_width, $original_height
                    );
                    
                    imagedestroy($image);
                    $image = $resized_image;
                }
            }
            
            // Convert to WebP with advanced options
            $quality = $options['lossless'] ? 100 : $options['quality'];
            $result = imagewebp($image, $destination_path, $quality);
            
            // Clean up memory
            imagedestroy($image);
            
            if ($result) {
                // Get file sizes
                $original_size = filesize($source_path);
                $webp_size = filesize($destination_path);
                $compression_ratio = round((1 - $webp_size / $original_size) * 100, 2);
                
                // Preserve metadata if requested
                if ($options['preserve_metadata'] && !$options['strip_metadata']) {
                    $this->preserve_image_metadata($source_path, $destination_path);
                }
                
                $this->logger->log('Advanced WebP conversion successful: ' . basename($source_path) . ' -> ' . basename($destination_path) . ' (Compression: ' . $compression_ratio . '%)', 'info');
                
                return array(
                    'success' => true,
                    'webp_path' => $destination_path,
                    'original_size' => $original_size,
                    'webp_size' => $webp_size,
                    'compression_ratio' => $compression_ratio,
                    'original_dimensions' => array('width' => $original_width, 'height' => $original_height),
                    'webp_dimensions' => array('width' => imagesx($image), 'height' => imagesy($image)),
                    'options_used' => $options
                );
            } else {
                return array(
                    'success' => false,
                    'message' => __('Failed to save WebP image', 'wp-cdn-integration')
                );
            }
            
        } catch (Exception $e) {
            $this->logger->log('Advanced WebP conversion error: ' . $e->getMessage(), 'error');
            return array(
                'success' => false,
                'message' => __('WebP conversion failed: ' . $e->getMessage(), 'wp-cdn-integration')
            );
        }
    }
    
    /**
     * Calculate resize dimensions while maintaining aspect ratio
     * 
     * @since 2.0.0
     * @param int $original_width Original image width
     * @param int $original_height Original image height
     * @param int $max_width Maximum width
     * @param int $max_height Maximum height
     * @return array New dimensions
     */
    private function calculate_resize_dimensions($original_width, $original_height, $max_width, $max_height) {
        $ratio = $original_width / $original_height;
        
        $new_width = $original_width;
        $new_height = $original_height;
        
        if ($max_width > 0 && $max_height > 0) {
            // Both dimensions specified - fit within bounds
            if ($original_width > $max_width || $original_height > $max_height) {
                $width_ratio = $max_width / $original_width;
                $height_ratio = $max_height / $original_height;
                $scale = min($width_ratio, $height_ratio);
                
                $new_width = round($original_width * $scale);
                $new_height = round($original_height * $scale);
            }
        } elseif ($max_width > 0 && $original_width > $max_width) {
            // Only width specified
            $new_width = $max_width;
            $new_height = round($max_width / $ratio);
        } elseif ($max_height > 0 && $original_height > $max_height) {
            // Only height specified
            $new_height = $max_height;
            $new_width = round($max_height * $ratio);
        }
        
        return array(
            'width' => $new_width,
            'height' => $new_height
        );
    }
    
    /**
     * Preserve image metadata from original to WebP
     * 
     * @since 2.0.0
     * @param string $source_path Original image path
     * @param string $webp_path WebP image path
     * @return bool Success status
     */
    private function preserve_image_metadata($source_path, $webp_path) {
        // This is a placeholder for metadata preservation
        // In a real implementation, you would use libraries like exif_read_data()
        // and write metadata to the WebP file
        return true;
    }
    
    /**
     * Format bytes into human readable format
     * 
     * @since 2.0.0
     * @param int $bytes Number of bytes
     * @param int $precision Decimal precision
     * @return string Formatted string
     */
    private function format_bytes($bytes, $precision = 2) {
        $units = array('B', 'KB', 'MB', 'GB', 'TB');
        
        for ($i = 0; $bytes > 1024 && $i < count($units) - 1; $i++) {
            $bytes /= 1024;
        }
        
        return round($bytes, $precision) . ' ' . $units[$i];
    }
    
    /**
     * Check if browser supports WebP
     * 
     * @since 2.0.0
     * @return bool
     */
    public function browser_supports_webp() {
        if (!isset($_SERVER['HTTP_ACCEPT'])) {
            return false;
        }
        
        return strpos($_SERVER['HTTP_ACCEPT'], 'image/webp') !== false;
    }
    
    /**
     * Get WebP statistics
     * 
     * @since 2.0.0
     * @return array
     */
    public function get_webp_stats() {
        global $wpdb;
        
        $webp_count = $wpdb->get_var("
            SELECT COUNT(*) 
            FROM {$wpdb->postmeta} 
            WHERE meta_key = '_webp_file_path'
        ");
        
        $total_savings = $wpdb->get_var("
            SELECT SUM(CAST(meta_value AS UNSIGNED)) 
            FROM {$wpdb->postmeta} 
            WHERE meta_key = '_webp_conversion_data'
        ");
        
        return array(
            'webp_images' => intval($webp_count),
            'total_savings' => intval($total_savings),
            'enabled' => $this->is_webp_conversion_enabled()
        );
    }
}
