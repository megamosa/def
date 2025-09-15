<?php
/**
 * The class that provides helper methods for the plugin.
 *
 * @since 1.0.0
 */
class CDN_Integration_Helper {

    /**
     * The logger instance.
     *
     * @since 1.0.0
     * @access protected
     * @var CDN_Integration_Logger $logger
     */
    protected $logger;

    /**
     * Settings array.
     *
     * @since 1.0.0
     * @access protected
     * @var array $settings
     */
    protected $settings;

    /**
     * URL cache for better performance.
     *
     * @since 1.0.0
     * @access protected
     * @var array $url_cache
     */
    protected $url_cache = array();

    /**
     * Initialize the helper.
     *
     * @since 1.0.0
     * @param CDN_Integration_Logger $logger The logger instance.
     */
    public function __construct($logger) {
        $this->logger = $logger;
        $this->settings = get_option('wp_cdn_integration_settings', array());
    }
    
    /**
     * Reload settings from database
     *
     * @since 2.0.0
     */
    public function load_settings() {
        $this->settings = get_option('wp_cdn_integration_settings', array());
    }

    /**
     * Check if the plugin is enabled.
     *
     * @since 1.0.0
     * @return bool True if enabled, false otherwise.
     */
    public function is_enabled() {
        return (isset($this->settings['enabled']) && $this->settings['enabled'] === '1');
    }

    /**
     * Check if debug mode is enabled.
     *
     * @since 1.0.0
     * @return bool True if debug mode is enabled, false otherwise.
     */
    public function is_debug_enabled() {
        return (isset($this->settings['debug_mode']) && $this->settings['debug_mode'] === '1');
    }

    /**
     * Get GitHub username.
     *
     * @since 1.0.0
     * @return string GitHub username.
     */
    public function get_github_username() {
        // First try new GitHub settings
        $github_settings = get_option('wp_cdn_integration_github_settings', array());
        if (!empty($github_settings['username'])) {
            return trim($github_settings['username']);
        }
        
        // Fallback to old settings
        return isset($this->settings['github_username']) ? trim($this->settings['github_username']) : '';
    }

    /**
     * Get GitHub repository name.
     *
     * @since 1.0.0
     * @return string GitHub repository name.
     */
    public function get_github_repository() {
        // First try new GitHub settings
        $github_settings = get_option('wp_cdn_integration_github_settings', array());
        if (!empty($github_settings['repository'])) {
            return trim($github_settings['repository']);
        }
        
        // Fallback to old settings
        return isset($this->settings['github_repository']) ? trim($this->settings['github_repository']) : '';
    }

    /**
     * Get GitHub branch name.
     *
     * @since 1.0.0
     * @return string GitHub branch name.
     */
    public function get_github_branch() {
        // First try new GitHub settings
        $github_settings = get_option('wp_cdn_integration_github_settings', array());
        if (!empty($github_settings['branch'])) {
            return trim($github_settings['branch']);
        }
        
        // Fallback to old settings
        $branch = isset($this->settings['github_branch']) ? trim($this->settings['github_branch']) : '';
        return $branch ?: 'main';
    }

    /**
     * Get GitHub token.
     *
     * @since 1.0.0
     * @return string GitHub token.
     */
    public function get_github_token() {
        // First try new GitHub settings
        $github_settings = get_option('wp_cdn_integration_github_settings', array());
        if (!empty($github_settings['token'])) {
            return trim($github_settings['token']);
        }
        
        // Fallback to old settings
        return isset($this->settings['github_token']) ? trim($this->settings['github_token']) : '';
    }

    /**
     * Get file types to be served via CDN.
     *
     * @since 1.0.0
     * @return array File types.
     */
    public function get_file_types() {
        $types = isset($this->settings['file_types']) ? $this->settings['file_types'] : 'css,js';
        if (is_string($types)) {
            return explode(',', $types);
        }
        return $types;
    }

    /**
     * Get excluded paths.
     *
     * @since 1.0.0
     * @return array Excluded paths.
     */
    public function get_excluded_paths() {
        $paths = isset($this->settings['excluded_paths']) ? $this->settings['excluded_paths'] : '';
        if (empty($paths)) {
            return array();
        }
        return array_map('trim', explode("\n", $paths));
    }

    /**
     * Get CDN base URL.
     *
     * @since 1.0.0
     * @return string CDN base URL.
     */
    public function get_cdn_base_url() {
        $username = $this->get_github_username();
        $repository = $this->get_github_repository();
        $branch = $this->get_github_branch();
        
        if (empty($username) || empty($repository) || empty($branch)) {
            return '';
        }
        
        return sprintf(
            'https://cdn.jsdelivr.net/gh/%s/%s@%s/',
            $username,
            $repository,
            $branch
        );
    }

/**
 * Get custom URLs to serve via CDN.
 *
 * @since 1.0.0
 * @return array Custom URLs.
 */
public function get_custom_urls() {
    $url_string = isset($this->settings['custom_urls']) ? $this->settings['custom_urls'] : '';
    if (empty($url_string)) {
        return array();
    }
    
    // Split by newlines and preserve exact order
    $urls = preg_split('/\r\n|\r|\n/', $url_string);
    if (!is_array($urls)) {
        return array();
    }
    
    // Clean up the array while preserving order
    $result = array();
    foreach ($urls as $url) {
        $url = trim($url);
        if (!empty($url)) {
            $result[] = $url;
        }
    }
    
    return $result;
}
    /**
     * Get WordPress uploads directory info.
     *
     * @since 1.0.0
     * @return array Uploads directory info.
     */
    public function get_uploads_info() {
        $upload_dir = wp_upload_dir();
        return array(
            'basedir' => $upload_dir['basedir'],
            'baseurl' => $upload_dir['baseurl'],
            'url' => $upload_dir['url'],
            'path' => $upload_dir['path']
        );
    }

    /**
     * Get WordPress content directory.
     *
     * @since 1.0.0
     * @return string Content directory path.
     */
    public function get_content_dir() {
        return WP_CONTENT_DIR;
    }

    /**
     * Get WordPress content URL.
     *
     * @since 1.0.0
     * @return string Content directory URL.
     */
    public function get_content_url() {
        return content_url();
    }

    /**
     * Check if a path is excluded from CDN.
     *
     * @since 1.0.0
     * @param string $path The path to check.
     * @return bool True if excluded, false otherwise.
     */
    public function is_excluded_path($path) {
        $excluded_paths = $this->get_excluded_paths();
        if (empty($excluded_paths)) {
            return false;
        }
        
        foreach ($excluded_paths as $excluded_path) {
            if (empty($excluded_path)) {
                continue;
            }
            
            // Check for wildcard at the end
            if (substr($excluded_path, -1) === '*') {
                $base_path = substr($excluded_path, 0, -1);
                if (strpos($path, $base_path) === 0) {
                    return true;
                }
            } elseif ($path === $excluded_path) {
                return true;
            }
        }
        
        return false;
    }

    /**
     * Check if file extension should be served via CDN.
     *
     * @since 1.0.0
     * @param string $file The file path.
     * @return bool True if should be served via CDN, false otherwise.
     */
    public function is_valid_file_type($file) {
        $file_types = $this->get_file_types();
        $ext = pathinfo($file, PATHINFO_EXTENSION);
        
        return in_array(strtolower($ext), $file_types);
    }

    /**
     * Log messages if debug mode is enabled.
     *
     * @since 1.0.0
     * @param string $message The message to log.
     * @param string $level   Optional. The log level. Default is 'info'. Accepts 'info', 'debug', 'warning', 'error'.
     */
    public function log($message, $level = 'info') {
        if ($this->is_debug_enabled() || $level === 'error') {
            $this->logger->log($message, $level);
        }
    }

    /**
     * Get local file path for a URL.
     *
     * @since 1.0.0
     * @param string $url The URL.
     * @return string Local file path.
     */
    public function get_local_path_for_url($url) {
        // Normalize URL by removing domain if present
        $normalized_url = $url;
        if (strpos($url, 'http') === 0) {
            $parsed_url = parse_url($url);
            if (isset($parsed_url['path'])) {
                $normalized_url = $parsed_url['path'];
            }
        }
        
        // Get site URL parts
        $site_url = trailingslashit(site_url());
        $parsed_site_url = parse_url($site_url);
        $site_path = isset($parsed_site_url['path']) ? $parsed_site_url['path'] : '/';
        
        // Remove site path prefix if present
        if ($site_path !== '/' && strpos($normalized_url, $site_path) === 0) {
            $normalized_url = substr($normalized_url, strlen($site_path) - 1);
        }
        
        // Get uploads info
        $uploads = $this->get_uploads_info();
        $upload_dir_baseurl = trailingslashit($uploads['baseurl']);
        $upload_dir_basedir = trailingslashit($uploads['basedir']);
        
        // Check for uploads URL
        $upload_url_pattern = parse_url($upload_dir_baseurl, PHP_URL_PATH);
        if (!empty($upload_url_pattern) && strpos($normalized_url, $upload_url_pattern) === 0) {
            $rel_path = substr($normalized_url, strlen($upload_url_pattern));
            return $upload_dir_basedir . $rel_path;
        }
        
        // Check for wp-content
        $content_url = parse_url(content_url('/'), PHP_URL_PATH);
        if (strpos($normalized_url, $content_url) === 0) {
            $rel_path = substr($normalized_url, strlen($content_url));
            return WP_CONTENT_DIR . '/' . $rel_path;
        }
        
        // Check for wp-includes
        $includes_url = parse_url(includes_url('/'), PHP_URL_PATH);
        if (strpos($normalized_url, $includes_url) === 0) {
            $rel_path = substr($normalized_url, strlen($includes_url));
            return ABSPATH . WPINC . '/' . $rel_path;
        }
        
        // Check for theme files
        $theme_url = parse_url(get_template_directory_uri() . '/', PHP_URL_PATH);
        if (strpos($normalized_url, $theme_url) === 0) {
            $rel_path = substr($normalized_url, strlen($theme_url));
            return get_template_directory() . '/' . $rel_path;
        }
        
        // Child theme check
        if (get_stylesheet_directory() !== get_template_directory()) {
            $child_theme_url = parse_url(get_stylesheet_directory_uri() . '/', PHP_URL_PATH);
            if (strpos($normalized_url, $child_theme_url) === 0) {
                $rel_path = substr($normalized_url, strlen($child_theme_url));
                return get_stylesheet_directory() . '/' . $rel_path;
            }
        }
        
        // Check plugins directory
        $plugins_url = parse_url(plugins_url('/'), PHP_URL_PATH);
        if (strpos($normalized_url, $plugins_url) === 0) {
            $rel_path = substr($normalized_url, strlen($plugins_url));
            return WP_PLUGIN_DIR . '/' . $rel_path;
        }
        
        // If we get here, try smart file search
        $filename = basename($normalized_url);
        $relative_path = ltrim($normalized_url, '/');
        
        // Use smart file search
        $found_path = $this->smart_file_search($filename, $relative_path);
        
        if ($found_path) {
            error_log("Smart search found file at: {$found_path}");
            return $found_path;
        }
        
        // Last resort - return the original path
        error_log("File not found anywhere: {$normalized_url}");
        return ABSPATH . ltrim($normalized_url, '/');
    }

    /**
     * Smart file search - find file in WordPress directories
     *
     * @since 2.0.0
     * @param string $filename The filename to search for.
     * @param string $relative_path The relative path.
     * @return string|false The full path if found, false otherwise.
     */
    private function smart_file_search($filename, $relative_path) {
        // For images, try to find the original version first
        $file_extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        if (in_array($file_extension, array('png', 'jpg', 'jpeg', 'gif', 'svg', 'webp'))) {
            $original_path = $this->find_original_image($filename, $relative_path);
            if ($original_path) {
                return $original_path;
            }
        }
        
        // First try the exact relative path in common locations
        $exact_paths = array(
            // wp-content paths
            WP_CONTENT_DIR . '/' . $relative_path,
            WP_CONTENT_DIR . '/themes/' . $relative_path,
            WP_CONTENT_DIR . '/plugins/' . $relative_path,
            WP_CONTENT_DIR . '/uploads/' . $relative_path,
            
            // wp-includes paths
            ABSPATH . WPINC . '/' . $relative_path,
            ABSPATH . WPINC . '/blocks/' . $relative_path,
            ABSPATH . WPINC . '/css/' . $relative_path,
            ABSPATH . WPINC . '/js/' . $relative_path,
            
            // wp-admin paths
            ABSPATH . 'wp-admin/' . $relative_path,
            ABSPATH . 'wp-admin/css/' . $relative_path,
            ABSPATH . 'wp-admin/js/' . $relative_path,
            
            // Theme paths
            get_template_directory() . '/' . $relative_path,
            get_stylesheet_directory() . '/' . $relative_path,
            
            // Plugin paths
            WP_PLUGIN_DIR . '/' . $relative_path,
            
            // Root path
            ABSPATH . $relative_path
        );
        
        foreach ($exact_paths as $path) {
            if (file_exists($path)) {
                return $path;
            }
        }
        
        // If not found, try to find by filename in specific subdirectories
        $file_extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        
        // Determine search directories based on file type
        $search_directories = array();
        
        if (in_array($file_extension, array('css', 'scss', 'sass'))) {
            // CSS files - search in CSS directories first
            $search_directories = array(
                ABSPATH . WPINC . '/css',
                ABSPATH . WPINC . '/blocks',
                ABSPATH . 'wp-admin/css',
                WP_CONTENT_DIR . '/themes',
                WP_CONTENT_DIR . '/plugins',
                get_template_directory(),
                get_stylesheet_directory(),
                WP_PLUGIN_DIR
            );
        } elseif (in_array($file_extension, array('js', 'mjs'))) {
            // JavaScript files - search in JS directories first
            $search_directories = array(
                ABSPATH . WPINC . '/js',
                ABSPATH . WPINC . '/blocks',
                ABSPATH . 'wp-admin/js',
                WP_CONTENT_DIR . '/themes',
                WP_CONTENT_DIR . '/plugins',
                get_template_directory(),
                get_stylesheet_directory(),
                WP_PLUGIN_DIR
            );
        } elseif (in_array($file_extension, array('png', 'jpg', 'jpeg', 'gif', 'svg', 'webp'))) {
            // Image files - search in image directories first
            $search_directories = array(
                ABSPATH . WPINC . '/images',
                ABSPATH . 'wp-admin/images',
                WP_CONTENT_DIR . '/uploads',
                WP_CONTENT_DIR . '/themes',
                WP_CONTENT_DIR . '/plugins',
                get_template_directory(),
                get_stylesheet_directory(),
                WP_PLUGIN_DIR
            );
        } else {
            // Other files - search in all directories
            $search_directories = array(
                ABSPATH . WPINC . '/blocks',
                ABSPATH . WPINC . '/css',
                ABSPATH . WPINC . '/js',
                ABSPATH . WPINC . '/images',
                ABSPATH . 'wp-admin/css',
                ABSPATH . 'wp-admin/js',
                ABSPATH . 'wp-admin/images',
                WP_CONTENT_DIR . '/themes',
                WP_CONTENT_DIR . '/plugins',
                WP_CONTENT_DIR . '/uploads',
                get_template_directory(),
                get_stylesheet_directory(),
                WP_PLUGIN_DIR
            );
        }
        
        foreach ($search_directories as $dir) {
            if (is_dir($dir)) {
                $found = $this->recursive_file_search($dir, $filename);
                if ($found) {
                    return $found;
                }
            }
        }
        
        return false;
    }
    
    /**
     * Find the original image file (without size suffixes)
     *
     * @since 2.0.0
     * @param string $filename The filename to search for.
     * @param string $relative_path The relative path.
     * @return string|false The full path if found, false otherwise.
     */
    private function find_original_image($filename, $relative_path) {
        // Extract base name and extension
        $file_info = pathinfo($filename);
        $base_name = $file_info['filename'];
        $extension = $file_info['extension'];
        
        // Check if filename contains size suffix (e.g., -1024x683, -300x200, -150x150)
        if (preg_match('/^(.+)-(\d+x\d+)$/', $base_name, $matches)) {
            $original_base_name = $matches[1];
            $original_filename = $original_base_name . '.' . $extension;
            
            // Also try common WordPress image sizes
            $common_sizes = array(
                $original_filename, // Original
                $original_base_name . '-150x150.' . $extension, // Thumbnail
                $original_base_name . '-300x200.' . $extension, // Medium
                $original_base_name . '-768x512.' . $extension, // Medium Large
                $original_base_name . '-1024x683.' . $extension, // Large
                $original_base_name . '-1536x1024.' . $extension, // 2x Large
                $original_base_name . '-2048x1365.' . $extension, // 2x Large
                $original_base_name . '-scaled.' . $extension, // Scaled
            );
            
            // Search for all possible image sizes in common locations
            $base_directories = array(
                WP_CONTENT_DIR . '/' . dirname($relative_path),
                WP_CONTENT_DIR . '/themes/' . dirname($relative_path),
                WP_CONTENT_DIR . '/plugins/' . dirname($relative_path),
                WP_CONTENT_DIR . '/uploads/' . dirname($relative_path),
                get_template_directory() . '/' . dirname($relative_path),
                get_stylesheet_directory() . '/' . dirname($relative_path),
                WP_PLUGIN_DIR . '/' . dirname($relative_path),
                ABSPATH . dirname($relative_path)
            );
            
            // Try to find any of the common sizes, prioritizing original
            foreach ($common_sizes as $size_filename) {
                foreach ($base_directories as $base_dir) {
                    $path = $base_dir . '/' . $size_filename;
                    if (file_exists($path)) {
                        error_log("Found image size: {$path}");
                        return $path;
                    }
                }
            }
            
            // If not found in exact paths, try recursive search for all sizes
            $search_directories = array(
                WP_CONTENT_DIR . '/themes',
                WP_CONTENT_DIR . '/plugins',
                WP_CONTENT_DIR . '/uploads',
                get_template_directory(),
                get_stylesheet_directory(),
                WP_PLUGIN_DIR
            );
            
            foreach ($search_directories as $dir) {
                if (is_dir($dir)) {
                    // Try to find any of the common sizes
                    foreach ($common_sizes as $size_filename) {
                        $found = $this->recursive_file_search($dir, $size_filename);
                        if ($found) {
                            error_log("Found image via recursive search: {$found}");
                            return $found;
                        }
                    }
                }
            }
        }
        
        return false;
    }

    /**
     * Recursively search for a file in a directory
     *
     * @since 2.0.0
     * @param string $dir The directory to search in.
     * @param string $filename The filename to search for.
     * @return string|false The full path if found, false otherwise.
     */
    private function recursive_file_search($dir, $filename) {
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($dir, RecursiveDirectoryIterator::SKIP_DOTS),
            RecursiveIteratorIterator::SELF_FIRST
        );
        
        foreach ($iterator as $file) {
            if ($file->isFile() && $file->getFilename() === $filename) {
                return $file->getPathname();
            }
        }
        
        return false;
    }

    /**
     * Get the remote path for a URL.
     *
     * @since 1.0.0
     * @param string $url The URL.
     * @return string Remote path.
     */
    public function get_remote_path_for_url($url) {
        // Normalize URL
        $normalized_url = $url;
        if (strpos($url, 'http') === 0) {
            $parsed_url = parse_url($url);
            if (isset($parsed_url['path'])) {
                $normalized_url = $parsed_url['path'];
            }
        }
        
        // Ensure normalized URL has a leading slash
        if (substr($normalized_url, 0, 1) !== '/') {
            $normalized_url = '/' . $normalized_url;
        }
        
        $site_url = trailingslashit(site_url());
        $parsed_site_url = parse_url($site_url);
        $site_path = isset($parsed_site_url['path']) ? $parsed_site_url['path'] : '/';
        
        // Remove site path prefix if present
        if ($site_path !== '/' && strpos($normalized_url, $site_path) === 0) {
            $normalized_url = substr($normalized_url, strlen($site_path) - 1);
        }
        
        // Don't remove leading slash for wp-includes and wp-content paths
        if (strpos($normalized_url, '/wp-includes/') === 0 || strpos($normalized_url, '/wp-content/') === 0) {
            return ltrim($normalized_url, '/');
        }
        
        return ltrim($normalized_url, '/');
    }
}