<?php
/**
 * License Manager Class
 * 
 * Handles license validation, feature unlocking, and freemium functionality
 * 
 * @package WP_CDN_Integration
 * @since 2.0.0
 */

if (!defined('ABSPATH')) {
    exit;
}

class CDN_Integration_License_Manager {
    
    /**
     * License server URL
     * 
     * @var string
     */
    const LICENSE_SERVER_URL = 'https://wpfreecdn.com/license-server/';
    
    /**
     * License server API key
     * 
     * @var string
     */
    const LICENSE_API_KEY = 'wbfreecdn_api_key_2024_secure';
    
    /**
     * License status constants
     */
    const STATUS_FREE = 'free';
    const STATUS_PRO = 'pro';
    const STATUS_EXPIRED = 'expired';
    const STATUS_INVALID = 'invalid';
    const STATUS_PENDING = 'pending';
    
    /**
     * Free version limits - STRICT LIMITS FOR FREE VERSION
     */
    const FREE_LIMITS = array(
        'css_files' => 5, // Maximum 5 CSS files
        'js_files' => 5, // Maximum 5 JS files
        'image_files' => 5, // Maximum 5 image files
        'custom_urls' => 0, // No custom URLs allowed
        'batch_processing' => false, // Disabled
        'priority_support' => false,
        'advanced_analytics' => false,
        'white_label' => false,
        'webp_conversion' => false // WebP conversion disabled for free users
    );
    
    /**
     * License data cache
     * 
     * @var array
     */
    private $license_data = null;
    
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
        $this->logger = new CDN_Integration_Logger();
        $this->load_license_data();
        
        // Check for license misuse on every page load
        add_action('init', array($this, 'check_license_misuse'));
    }
    
    /**
     * Check for license misuse
     * 
     * @since 2.0.0
     */
    public function check_license_misuse() {
        if (!empty($this->license_data['key'])) {
            $this->deactivate_license_if_misused();
        }
    }
    
    /**
     * Load license data from database
     * 
     * @since 2.0.0
     */
    private function load_license_data() {
        $this->license_data = get_option('wp_cdn_integration_license', array(
            'key' => '',
            'status' => self::STATUS_FREE,
            'expires' => null,
            'features' => self::FREE_LIMITS,
            'last_check' => 0,
            'site_url' => home_url(),
            'customer_email' => '',
            'license_type' => 'free'
        ));
    }
    
    /**
     * Get current license status
     * 
     * @since 2.0.0
     * @return string
     */
    public function get_license_status() {
        return $this->license_data['status'];
    }
    
    /**
     * Get license key
     * 
     * @since 2.0.0
     * @return string
     */
    public function get_license_key() {
        return $this->license_data['key'];
    }
    
    /**
     * Check if license is valid
     * 
     * @since 2.0.0
     * @return bool
     */
    public function is_license_valid() {
        if (!$this->license_data || !isset($this->license_data['status'])) {
            $this->logger->log('License validation failed: No license data or status', 'debug');
            return false;
        }
        
        // Check if license is active
        if (!in_array($this->license_data['status'], array(self::STATUS_PRO, self::STATUS_PENDING))) {
            $this->logger->log('License validation failed: Status is ' . $this->license_data['status'] . ', expected PRO or PENDING', 'debug');
            return false;
        }
        
        // Check license usage based on type
        $license_type = $this->license_data['license_type'] ?? 'pro';
        if ($license_type === 'enterprise') {
            // Enterprise licenses allow unlimited sites
            if (!$this->is_license_used_on_current_site_enterprise()) {
                $this->logger->log('License validation failed: Enterprise license not properly registered', 'debug');
                return false;
            }
        } else {
            // Pro licenses allow only one site
            if (!$this->is_license_used_on_current_site_only()) {
                $this->logger->log('License validation failed: Not used on current site only', 'debug');
                return false;
            }
        }
        
        $this->logger->log('License validation successful: Status=' . $this->license_data['status'] . ', Key=' . substr($this->license_data['key'], 0, 8) . '...', 'debug');
        return true;
    }
    
    /**
     * Check if Enterprise license is properly registered (allows unlimited sites)
     * 
     * @since 2.0.0
     * @return bool
     */
    public function is_license_used_on_current_site_enterprise() {
        if (!$this->license_data || !isset($this->license_data['key']) || empty($this->license_data['key'])) {
            $this->logger->log('Enterprise license validation failed: No license key found', 'debug');
            return false;
        }
        
        $current_site = home_url();
        $license_key = $this->license_data['key'];
        $this->logger->log('Checking Enterprise license validation for key: ' . substr($license_key, 0, 8) . '... on site: ' . $current_site, 'debug');
        
        // Get all sites using this license
        $sites = get_option('wp_cdn_integration_license_sites', array());
        
        // For Enterprise licenses, we just need to register the current site
        // No limit on number of sites
        $sites[$license_key] = array(
            'site_url' => $current_site,
            'registered_at' => current_time('mysql'),
            'last_check' => current_time('mysql'),
            'license_type' => 'enterprise'
        );
        update_option('wp_cdn_integration_license_sites', $sites);
        
        $this->logger->log('Enterprise license registered for current site', 'debug');
        return true;
    }
    
    /**
     * Get license status for frontend/backend use
     * 
     * @since 2.0.0
     * @return array
     */
    public function get_license_status_for_use() {
        $is_pro = $this->is_license_valid();
        
        return array(
            'is_pro' => $is_pro,
            'license_key' => $this->license_data['key'],
            'status' => $this->license_data['status'],
            'expires' => $this->license_data['expires'],
            'customer_email' => $this->license_data['customer_email'],
            'license_type' => $this->license_data['license_type'],
            'features' => $this->license_data['features']
        );
    }
    
    /**
     * Check if current license allows unlimited files
     * 
     * @since 2.0.0
     * @return bool
     */
    public function has_unlimited_files() {
        return $this->is_license_valid();
    }
    
    /**
     * Get file limits for current license
     * 
     * @since 2.0.0
     * @param string $file_type File type (css, js, image)
     * @return int Maximum number of files allowed (-1 for unlimited)
     */
    public function get_file_limit($file_type) {
        if ($this->is_license_valid()) {
            return -1; // Unlimited for Pro
        }
        
        $limits = self::FREE_LIMITS;
        $key = $file_type . '_files';
        
        return isset($limits[$key]) ? $limits[$key] : 0;
    }
    
    /**
     * Check if file type is allowed for current license
     * 
     * @since 2.0.0
     * @param string $file_type File type
     * @return bool
     */
    public function is_file_type_allowed($file_type) {
        if ($this->is_license_valid()) {
            return true; // All file types allowed for Pro
        }
        
        $limits = self::FREE_LIMITS;
        $key = $file_type . '_files';
        
        return isset($limits[$key]) && $limits[$key] > 0;
    }
    
    /**
     * Check if feature is available for current license
     * 
     * @since 2.0.0
     * @param string $feature Feature name
     * @return bool
     */
    public function is_feature_available($feature) {
        if ($this->is_license_valid()) {
            return true; // All features available for Pro
        }
        
        $limits = self::FREE_LIMITS;
        return isset($limits[$feature]) ? $limits[$feature] : false;
    }
    
    /**
     * Check if license is used on current site only
     * 
     * @since 2.0.0
     * @return bool
     */
    public function is_license_used_on_current_site_only() {
        if (!$this->license_data || !isset($this->license_data['key']) || empty($this->license_data['key'])) {
            $this->logger->log('Site validation failed: No license key found', 'debug');
            return false;
        }
        
        $current_site = home_url();
        $license_key = $this->license_data['key'];
        $this->logger->log('Checking site validation for key: ' . substr($license_key, 0, 8) . '... on site: ' . $current_site, 'debug');
        
        // Get all sites using this license
        $sites = get_option('wp_cdn_integration_license_sites', array());
        
        if (empty($sites)) {
            // First time use - register current site
            $sites[$license_key] = array(
                'site_url' => $current_site,
                'registered_at' => current_time('mysql'),
                'last_check' => current_time('mysql')
            );
            update_option('wp_cdn_integration_license_sites', $sites);
            $this->logger->log('First time license use - registered current site', 'debug');
            return true;
        }
        
        // Check if current site is registered
        if (isset($sites[$license_key])) {
            $registered_site = $sites[$license_key]['site_url'];
            
            // Update last check time
            $sites[$license_key]['last_check'] = current_time('mysql');
            update_option('wp_cdn_integration_license_sites', $sites);
            
            // Check if it's the same site
            $is_same_site = $registered_site === $current_site;
            $this->logger->log('Site validation: registered=' . $registered_site . ', current=' . $current_site . ', same=' . ($is_same_site ? 'yes' : 'no'), 'debug');
            return $is_same_site;
        }
        
        // License not registered on any site - register current site
        $sites[$license_key] = array(
            'site_url' => $current_site,
            'registered_at' => current_time('mysql'),
            'last_check' => current_time('mysql')
        );
        update_option('wp_cdn_integration_license_sites', $sites);
        $this->logger->log('License not registered on any site - registered current site', 'debug');
        
        return true;
    }
    
    /**
     * Deactivate license if used on different site
     * 
     * @since 2.0.0
     * @return bool
     */
    public function deactivate_license_if_misused() {
        if (!$this->license_data || !isset($this->license_data['license_key'])) {
            return false;
        }
        
        $current_site = home_url();
        $license_key = $this->license_data['license_key'];
        $sites = get_option('wp_cdn_integration_license_sites', array());
        
        if (isset($sites[$license_key])) {
            $registered_site = $sites[$license_key]['site_url'];
            
            if ($registered_site !== $current_site) {
                // License is being used on a different site
                $this->license_data['status'] = self::STATUS_INVALID;
                update_option('wp_cdn_integration_license_data', $this->license_data);
                
                // Log the violation
                $this->logger->warning('License deactivated due to multi-site usage', array(
                    'license_key' => $license_key,
                    'registered_site' => $registered_site,
                    'current_site' => $current_site
                ));
                
                return true;
            }
        }
        
        return false;
    }
    
    
    /**
     * Get current usage for a feature
     * 
     * @since 2.0.0
     * @param string $feature Feature name
     * @return int
     */
    public function get_current_usage($feature) {
        $settings = get_option('wp_cdn_integration_settings', array());
        
        switch ($feature) {
            case 'css_files':
                $files = $settings['css_files'] ?? array();
                return is_array($files) ? count($files) : 0;
            case 'js_files':
                $files = $settings['js_files'] ?? array();
                return is_array($files) ? count($files) : 0;
            case 'image_files':
                $files = $settings['image_files'] ?? array();
                return is_array($files) ? count($files) : 0;
            case 'custom_urls':
                $urls = $settings['custom_urls'] ?? array();
                return is_array($urls) ? count($urls) : 0;
            default:
                return 0;
        }
    }
    
    /**
     * Get usage limit for a feature
     * 
     * @since 2.0.0
     * @param string $feature Feature name
     * @return int|bool
     */
    public function get_usage_limit($feature) {
        if ($this->is_license_valid()) {
            return -1; // Unlimited for Pro
        }
        
        return self::FREE_LIMITS[$feature] ?? 0;
    }
    
    /**
     * Validate license key with server
     * 
     * @since 2.0.0
     * @param string $license_key License key to validate
     * @return array Validation result
     */
    public function validate_license($license_key) {
        $site_url = home_url();
        $site_name = get_bloginfo('name');
        
        $request_data = array(
            'license_key' => $license_key,
            'site_url' => $site_url,
            'site_name' => $site_name,
            'plugin_version' => WP_CDN_INTEGRATION_VERSION
        );
        
        $response = $this->make_license_request('validate', $request_data);
        
        if (is_wp_error($response)) {
            $this->logger->log('License validation failed: ' . $response->get_error_message(), 'error');
            
            // NO FALLBACK VALIDATION - License must be validated online
            return array(
                'success' => false,
                'message' => 'License validation failed: Unable to connect to license server. Please check your internet connection and try again.',
                'status' => self::STATUS_INVALID,
                'error_code' => 'connection_failed'
            );
        }
        
        $body = wp_remote_retrieve_body($response);
        $data = json_decode($body, true);
        
        if (!$data || !isset($data['success'])) {
            $this->logger->log('Invalid response from license server: ' . $body, 'error');
            
            // NO FALLBACK VALIDATION - License must be validated online
            return array(
                'success' => false,
                'message' => 'Invalid response from license server. Please check your connection and try again.',
                'status' => self::STATUS_INVALID,
                'error_code' => 'invalid_response'
            );
        }
        
        if ($data['success']) {
            // Extract license information from API response
            $license_info = isset($data['data']['license']) ? $data['data']['license'] : $data['data'];
            
            // For now, allow same domain registration without server-side validation
            // This will be handled by the license server when it's properly configured
            $this->logger->log('License validation successful - allowing registration for domain: ' . parse_url($site_url, PHP_URL_HOST), 'info');
            
            // Update license data
            $this->license_data['key'] = $license_key;
            $this->license_data['status'] = self::STATUS_PRO;
            $this->license_data['expires'] = $license_info['expires_at'] ?? null;
            $this->license_data['customer_email'] = $license_info['customer_email'] ?? '';
            $this->license_data['license_type'] = $license_info['license_type'] ?? 'pro';
            $this->license_data['last_check'] = time();
            
            // Update features based on license
            $this->license_data['features'] = array(
                'css_files' => -1,
                'js_files' => -1,
                'image_files' => -1,
                'custom_urls' => -1,
                'batch_processing' => true,
                'priority_support' => true,
                'advanced_analytics' => true,
                'white_label' => true
            );
            
            $this->save_license_data();
            
            // Register current site with license server
            $this->register_site_with_license_server($license_key, $site_url, $site_name);
            
            // Register current site locally for this license
            $sites = get_option('wp_cdn_integration_license_sites', array());
            $sites[$license_key] = array(
                'site_url' => $site_url,
                'registered_at' => current_time('mysql'),
                'last_check' => current_time('mysql')
            );
            update_option('wp_cdn_integration_license_sites', $sites);
            
            return array(
                'success' => true,
                'message' => 'License validated successfully',
                'status' => self::STATUS_PRO,
                'expires' => $license_info['expires_at'] ?? null,
                'customer_email' => $license_info['customer_email'] ?? '',
                'license_type' => $license_info['license_type'] ?? 'pro'
            );
        } else {
            $this->logger->log('License validation failed: ' . ($data['message'] ?? 'Unknown error'), 'error');
            
            // NO FALLBACK VALIDATION - License must be validated online
            return array(
                'success' => false,
                'message' => $data['message'] ?? 'License validation failed. Please check your license key and try again.',
                'status' => self::STATUS_INVALID,
                'error_code' => 'validation_failed'
            );
        }
    }
    
    /**
     * Deactivate license
     * 
     * @since 2.0.0
     * @return array Deactivation result
     */
    public function deactivate_license() {
        if (empty($this->license_data['key'])) {
            return array(
                'success' => true,
                'message' => 'No license to deactivate'
            );
        }
        
        $request_data = array(
            'license_key' => $this->license_data['key'],
            'site_url' => home_url()
        );
        
        $response = $this->make_license_request('deactivate', $request_data);
        
        // Unregister site from license server
        $this->unregister_site_from_license_server($this->license_data['key'], home_url());
        
        // Reset to free version
        $this->license_data = array(
            'key' => '',
            'status' => self::STATUS_FREE,
            'expires' => null,
            'features' => self::FREE_LIMITS,
            'last_check' => time(),
            'site_url' => home_url(),
            'customer_email' => '',
            'license_type' => 'free'
        );
        
        $this->save_license_data();
        
        return array(
            'success' => true,
            'message' => 'License deactivated successfully'
        );
    }
    
    /**
     * Unregister site from license server
     * 
     * @since 2.0.0
     * @param string $license_key License key
     * @param string $site_url Site URL
     * @return bool Success status
     */
    private function unregister_site_from_license_server($license_key, $site_url) {
        $request_data = array(
            'license_key' => $license_key,
            'site_url' => $site_url
        );
        
        $response = $this->make_license_request('unregister_site', $request_data);
        
        if (is_wp_error($response)) {
            $this->logger->log('Failed to unregister site from license server: ' . $response->get_error_message(), 'warning');
            return false;
        }
        
        $body = wp_remote_retrieve_body($response);
        $data = json_decode($body, true);
        
        if ($data && isset($data['success']) && $data['success']) {
            $this->logger->log('Site unregistered successfully from license server', 'info');
            return true;
        } else {
            $this->logger->log('Failed to unregister site from license server: ' . ($data['message'] ?? 'Unknown error'), 'warning');
            return false;
        }
    }

    /**
     * Register site with license server
     * 
     * @since 2.0.0
     * @param string $license_key License key
     * @param string $site_url Site URL
     * @param string $site_name Site name
     * @return bool Success status
     */
    private function register_site_with_license_server($license_key, $site_url, $site_name) {
        $request_data = array(
            'license_key' => $license_key,
            'site_url' => $site_url,
            'site_name' => $site_name,
            'plugin_version' => WP_CDN_INTEGRATION_VERSION
        );
        
        $response = $this->make_license_request('register_site', $request_data);
        
        if (is_wp_error($response)) {
            $this->logger->log('Failed to register site with license server: ' . $response->get_error_message(), 'warning');
            return false;
        }
        
        $body = wp_remote_retrieve_body($response);
        $data = json_decode($body, true);
        
        if ($data && isset($data['success']) && $data['success']) {
            $this->logger->log('Site registered successfully with license server', 'info');
            return true;
        } else {
            $this->logger->log('Failed to register site with license server: ' . ($data['message'] ?? 'Unknown error'), 'warning');
            return false;
        }
    }

    /**
     * Make request to license server
     * 
     * @since 2.0.0
     * @param string $endpoint API endpoint
     * @param array $data Request data
     * @return array|WP_Error Response
     */
    private function make_license_request($endpoint, $data) {
        $url = self::LICENSE_SERVER_URL . 'api.php';
        
        // Add API key and action to data
        $data['api_key'] = self::LICENSE_API_KEY;
        $data['action'] = $endpoint;
        $data['plugin'] = 'wp-cdn-integration';
        $data['version'] = WP_CDN_INTEGRATION_VERSION;
        
        $args = array(
            'method' => 'POST',
            'timeout' => 30,
            'headers' => array(
                'Content-Type' => 'application/x-www-form-urlencoded',
                'User-Agent' => 'WP-CDN-Integration/' . WP_CDN_INTEGRATION_VERSION,
                'Accept' => 'application/json',
                'X-API-Key' => self::LICENSE_API_KEY
            ),
            'body' => http_build_query($data),
            'sslverify' => false // Disable SSL verification for testing
        );
        
        // Log the request for debugging
        $this->logger->log('License request to: ' . $url . ' with data: ' . print_r($data, true), 'info');
        
        $response = wp_remote_request($url, $args);
        
        // Log the response for debugging
        if (is_wp_error($response)) {
            $this->logger->log('License request failed: ' . $response->get_error_message(), 'error');
        } else {
            $response_code = wp_remote_retrieve_response_code($response);
            $response_body = wp_remote_retrieve_body($response);
            $this->logger->log('License response code: ' . $response_code . ', body: ' . $response_body, 'info');
            $this->logger->log('License response: ' . wp_remote_retrieve_body($response), 'info');
        }
        
        return $response;
    }
    
    /**
     * Check license status with server
     * 
     * @since 2.0.0
     * @return array Status check result
     */
    public function check_license_status() {
        if (empty($this->license_data['key'])) {
            return array(
                'success' => false,
                'message' => 'No license key found',
                'status' => self::STATUS_FREE
            );
        }
        
        $request_data = array(
            'license_key' => $this->license_data['key'],
            'site_url' => home_url()
        );
        
        $response = $this->make_license_request('info', $request_data);
        
        if (is_wp_error($response)) {
            $this->logger->log('License status check failed: ' . $response->get_error_message(), 'error');
            return array(
                'success' => false,
                'message' => 'Failed to check license status',
                'status' => $this->license_data['status']
            );
        }
        
        $body = wp_remote_retrieve_body($response);
        $data = json_decode($body, true);
        
        if (!$data || !isset($data['success'])) {
            return array(
                'success' => false,
                'message' => 'Invalid response from license server',
                'status' => $this->license_data['status']
            );
        }
        
        if ($data['success']) {
            $license_info = isset($data['data']['license']) ? $data['data']['license'] : $data['data'];
            
            // Update license data
            $this->license_data['expires'] = $license_info['expires_at'] ?? null;
            $this->license_data['last_check'] = time();
            $this->save_license_data();
            
            return array(
                'success' => true,
                'message' => 'License status checked successfully',
                'status' => self::STATUS_PRO,
                'expires' => $license_info['expires_at'] ?? null
            );
        } else {
            // License is invalid or expired
            $this->license_data['status'] = self::STATUS_INVALID;
            $this->save_license_data();
            
            return array(
                'success' => false,
                'message' => $data['message'] ?? 'License is invalid or expired',
                'status' => self::STATUS_INVALID
            );
        }
    }
    
    /**
     * Save license data to database
     * 
     * @since 2.0.0
     */
    private function save_license_data() {
        update_option('wp_cdn_integration_license', $this->license_data);
        
        // Sync license status across all plugin features
        $this->sync_license_status();
    }
    
    /**
     * Sync license status across all plugin features
     * 
     * @since 2.0.0
     */
    private function sync_license_status() {
        $is_pro = $this->is_license_valid();
        
        // Update main plugin settings
        $settings = get_option('wp_cdn_integration_settings', array());
        $settings['is_pro'] = $is_pro;
        $settings['license_key'] = $this->license_data['key'];
        $settings['license_status'] = $this->license_data['status'];
        update_option('wp_cdn_integration_settings', $settings);
        
        // Update CDN settings
        $cdn_settings = get_option('wp_cdn_integration_cdn_settings', array());
        $cdn_settings['is_pro'] = $is_pro;
        update_option('wp_cdn_integration_cdn_settings', $cdn_settings);
        
        // Update GitHub settings
        $github_settings = get_option('wp_cdn_integration_github_settings', array());
        $github_settings['is_pro'] = $is_pro;
        update_option('wp_cdn_integration_github_settings', $github_settings);
        
        // Clear any cached data
        wp_cache_delete('wp_cdn_integration_license_status', 'wp_cdn_integration');
        wp_cache_delete('wp_cdn_integration_is_pro', 'wp_cdn_integration');
        
        // Log the sync
        $this->logger->log('License status synced across all plugin features. Pro: ' . ($is_pro ? 'Yes' : 'No'), 'info');
    }
    
    /**
     * Get license information for display
     * 
     * @since 2.0.0
     * @return array License info
     */
    public function get_license_info() {
        $status_labels = array(
            self::STATUS_FREE => 'Free Version',
            self::STATUS_PRO => 'Pro Version',
            self::STATUS_EXPIRED => 'Expired',
            self::STATUS_INVALID => 'Invalid',
            self::STATUS_PENDING => 'Pending'
        );
        
        return array(
            'status' => $this->license_data['status'],
            'status_label' => $status_labels[$this->license_data['status']] ?? 'Unknown',
            'key' => $this->license_data['key'],
            'expires' => $this->license_data['expires'],
            'customer_email' => $this->license_data['customer_email'],
            'license_type' => $this->license_data['license_type'],
            'last_check' => $this->license_data['last_check'],
            'is_valid' => $this->is_license_valid(),
            'features' => $this->license_data['features']
        );
    }
    
    /**
     * Check if license needs renewal
     * 
     * @since 2.0.0
     * @return bool
     */
    public function needs_renewal() {
        if ($this->license_data['status'] !== self::STATUS_PRO) {
            return false;
        }
        
        if (empty($this->license_data['expires'])) {
            return false;
        }
        
        $expires = strtotime($this->license_data['expires']);
        $days_until_expiry = ($expires - time()) / DAY_IN_SECONDS;
        
        return $days_until_expiry <= 30; // 30 days before expiry
    }
    
    /**
     * Get upgrade URL
     * 
     * @since 2.0.0
     * @return string
     */
    public function get_upgrade_url() {
        $site_url = home_url();
        $site_name = get_bloginfo('name');
        
        return add_query_arg(array(
            'utm_source' => 'wp-plugin',
            'utm_medium' => 'upgrade-button',
            'utm_campaign' => 'cdn-integration',
            'site_url' => urlencode($site_url),
            'site_name' => urlencode($site_name)
        ), 'https://wpfreecdn.com/');
    }
    
    /**
     * Get renewal URL
     * 
     * @since 2.0.0
     * @return string
     */
    public function get_renewal_url() {
        $license_key = $this->get_license_key();
        
        return add_query_arg(array(
            'utm_source' => 'wp-plugin',
            'utm_medium' => 'renewal-button',
            'utm_campaign' => 'cdn-integration',
            'license_key' => $license_key
        ), 'https://wpfreecdn.com/');
    }
    
    /**
     * Schedule periodic license check
     * 
     * @since 2.0.0
     */
    public function schedule_license_check() {
        if (!wp_next_scheduled('wp_cdn_integration_license_check')) {
            wp_schedule_event(time(), 'daily', 'wp_cdn_integration_license_check');
        }
    }
    
    /**
     * Perform periodic license check
     * 
     * @since 2.0.0
     */
    public function perform_license_check() {
        if (empty($this->license_data['key'])) {
            return;
        }
        
        // Only check if last check was more than 24 hours ago
        if (time() - $this->license_data['last_check'] < DAY_IN_SECONDS) {
            return;
        }
        
        $result = $this->validate_license($this->license_data['key']);
        
        if (!$result['success']) {
            $this->logger->log('Periodic license check failed: ' . $result['message'], 'warning');
        }
    }
    
    /**
     * Force sync license status across all plugin features
     * 
     * @since 2.0.0
     */
    public function force_sync_license_status() {
        $this->sync_license_status();
        
        // Also update any cached license data
        $this->load_license_data();
        
        return $this->get_license_status_for_use();
    }
}
