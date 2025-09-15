<?php
/**
 * WordPress CDN Integration Configuration
 *
 * @package WP_CDN_Integration
 * @since 2.0.0
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

/**
 * CDN Integration Configuration Class
 *
 * @since 2.0.0
 */
class CDN_Integration_Config {
    
    /**
     * GitHub OAuth App Configuration
     * 
     * Universal OAuth App for all WordPress sites
     * 
     * @since 2.0.0
     */
    
    /**
     * GitHub OAuth App Client ID
     * 
     * This will be provided by the central server
     * No sensitive data should be stored in the plugin
     * 
     * @var string
     */
    const GITHUB_CLIENT_ID = '';
    
    /**
     * Get GitHub OAuth App Client ID
     * 
     * @since 2.0.0
     * @return string
     */
    public static function get_github_client_id() {
        // For now, return empty to force central server handling
        // The central server will provide the client_id in the OAuth URL
        return '';
    }
    
    /**
     * Central OAuth Callback Service URL
     * 
     * @var string
     */
    const CALLBACK_SERVICE_URL = 'https://wpfreecdn.com/github-callback.php';
    
    /**
     * GitHub OAuth Scopes
     * 
     * @var array
     */
    const GITHUB_SCOPES = array('repo', 'user');
    
    /**
     * GitHub API Base URL
     * 
     * @var string
     */
    const GITHUB_API_URL = 'https://api.github.com';
    
    /**
     * GitHub OAuth Base URL
     * 
     * @var string
     */
    const GITHUB_OAUTH_URL = 'https://github.com/login/oauth';
    
    /**
     * jsDelivr CDN Base URL
     * 
     * @var string
     */
    const JSDELIVR_CDN_URL = 'https://cdn.jsdelivr.net/gh';
    
    /**
     * Plugin Configuration Constants
     * 
     * @since 2.0.0
     */
    
    /**
     * Maximum upload batch size
     * 
     * @var int
     */
    const MAX_UPLOAD_BATCH_SIZE = 5;
    
    /**
     * Maximum file size for upload (in bytes)
     * 
     * @var int
     */
    const MAX_FILE_SIZE = 50 * 1024 * 1024; // 50MB
    
    /**
     * Allowed file extensions for CDN
     * 
     * @var array
     */
    const ALLOWED_FILE_EXTENSIONS = array(
        'css', 'js', 'png', 'jpg', 'jpeg', 'gif', 'svg', 'webp',
        'woff', 'woff2', 'ttf', 'eot', 'ico', 'pdf', 'zip'
    );
    
    /**
     * Default repository settings
     * 
     * @var array
     */
    const DEFAULT_REPO_SETTINGS = array(
        'private' => false,
        'auto_init' => true,
        'gitignore_template' => 'Node',
        'description' => 'WordPress CDN Integration Repository'
    );
    
    /**
     * Get GitHub OAuth authorization URL
     * 
     * @since 2.0.0
     * @param string $site_url Current site URL for callback
     * @param string $state The state parameter for security
     * @return string The OAuth authorization URL
     */
    public static function get_github_oauth_url($site_url, $state) {
        error_log('=== CDN_Integration_Config::get_github_oauth_url called ===');
        error_log('Site URL: ' . $site_url);
        error_log('State: ' . $state);
        
        // Encode site information in state parameter
        $state_data = array(
            'site_url' => $site_url,
            'return_url' => $site_url . '/wp-admin/admin.php?page=wp-cdn-integration',
            'timestamp' => time()
        );
        $encoded_state = base64_encode(json_encode($state_data));
        error_log('CDN_Integration_Config::encoded_state: ' . $encoded_state);
        
        // Use central callback URL
        $callback_url = self::CALLBACK_SERVICE_URL;
        error_log('CDN_Integration_Config::callback_url: ' . $callback_url);
        
        // Build OAuth URL directly (client_id will be handled by central server)
        $params = array(
            'client_id' => 'Ov23liW8RZH3uGmEmXSV', // This is safe to use - it's public
            'redirect_uri' => urlencode($callback_url),
            'scope' => implode(',', self::GITHUB_SCOPES),
            'state' => $encoded_state,
            'allow_signup' => 'true'
        );
        
        $url = self::GITHUB_OAUTH_URL . '/authorize?' . http_build_query($params);
        error_log('CDN_Integration_Config::generated URL: ' . $url);
        error_log('CDN_Integration_Config::params: ' . print_r($params, true));
        error_log('=== CDN_Integration_Config::get_github_oauth_url completed ===');
        
        return $url;
    }
    
    /**
     * Get GitHub token exchange URL
     * 
     * @since 2.0.0
     * @return string The token exchange URL
     */
    public static function get_github_token_url() {
        return self::GITHUB_OAUTH_URL . '/access_token';
    }
    
    /**
     * Get GitHub API headers
     * 
     * @since 2.0.0
     * @param string $token The access token
     * @return array The headers array
     */
    public static function get_github_api_headers($token = '') {
        $headers = array(
            'Accept' => 'application/vnd.github.v3+json',
            'User-Agent' => 'WordPress-CDN-Integration/' . WP_CDN_INTEGRATION_VERSION
        );
        
        if (!empty($token)) {
            $headers['Authorization'] = 'token ' . $token;
        }
        
        return $headers;
    }
    
    /**
     * Check if GitHub OAuth is properly configured
     * 
     * @since 2.0.0
     * @return bool True if configured, false otherwise
     */
    public static function is_github_oauth_configured() {
        return true; // Always true for universal OAuth App
    }
    
    /**
     * Get configuration status message
     * 
     * @since 2.0.0
     * @return string The status message
     */
    public static function get_config_status_message() {
        return __('GitHub integration is ready! Click "Auto Connect with GitHub" to get started.', 'wp-cdn-integration');
    }
    
    /**
     * Get CDN URL for a file
     * 
     * @since 2.0.0
     * @param string $username GitHub username
     * @param string $repository Repository name
     * @param string $branch Branch name
     * @param string $file_path File path in repository
     * @return string The CDN URL
     */
    public static function get_cdn_url($username, $repository, $branch, $file_path) {
        $file_path = ltrim($file_path, '/');
        return self::JSDELIVR_CDN_URL . '/' . $username . '/' . $repository . '@' . $branch . '/' . $file_path;
    }
    
    /**
     * Validate file extension
     * 
     * @since 2.0.0
     * @param string $filename The filename
     * @return bool True if valid, false otherwise
     */
    public static function is_valid_file_extension($filename) {
        $extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        return in_array($extension, self::ALLOWED_FILE_EXTENSIONS);
    }
    
    /**
     * Get file size in human readable format
     * 
     * @since 2.0.0
     * @param int $bytes File size in bytes
     * @return string Human readable file size
     */
    public static function format_file_size($bytes) {
        $units = array('B', 'KB', 'MB', 'GB', 'TB');
        
        for ($i = 0; $bytes > 1024 && $i < count($units) - 1; $i++) {
            $bytes /= 1024;
        }
        
        return round($bytes, 2) . ' ' . $units[$i];
    }
}