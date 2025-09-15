<?php
/**
 * WordPress CDN Integration GitHub OAuth Handler
 *
 * @package WP_CDN_Integration
 * @since 2.0.0
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

/**
 * GitHub OAuth Integration Class
 *
 * @since 2.0.0
 */
class CDN_Integration_GitHub_OAuth {
    
    /**
     * GitHub OAuth App Client ID
     * 
     * @var string
     */
    private $client_id;
    
    /**
     * GitHub OAuth App Client Secret
     * 
     * @var string
     */
    private $client_secret;
    
    /**
     * Redirect URI
     * 
     * @var string
     */
    private $redirect_uri;
    
    /**
     * Constructor
     * 
     * @since 2.0.0
     */
    public function __construct() {
        $this->client_id = CDN_Integration_Config::get_github_client_id();
        $this->client_secret = ''; // Not needed for central OAuth
        $this->redirect_uri = CDN_Integration_Config::CALLBACK_SERVICE_URL;
    }
    
    /**
     * Check if OAuth is properly configured
     * 
     * @since 2.0.0
     * @return bool
     */
    public function is_configured() {
        return true; // Always true for universal OAuth App
    }
    
    /**
     * Get OAuth authorization URL
     * 
     * @since 2.0.0
     * @param string $state State parameter for security
     * @return string
     */
    public function get_authorization_url($state) {
        return CDN_Integration_Config::get_github_oauth_url(site_url(), $state);
    }
    
    /**
     * Start automatic GitHub connection process
     * 
     * @since 2.0.0
     * @return array Connection result with redirect URL or error
     */
    public function start_auto_connection() {
        // Generate secure state parameter with site info
        $state_data = array(
            'site_url' => site_url(),
            'nonce' => wp_create_nonce('github_oauth_' . get_current_user_id()),
            'timestamp' => time()
        );
        
        $state = base64_encode(json_encode($state_data));
        set_transient('wp_cdn_github_oauth_state', $state, 600); // 10 minutes
        
        // Get authorization URL
        $auth_url = $this->get_authorization_url($state);
        
        return array(
            'success' => true,
            'redirect_url' => $auth_url,
            'message' => __('Redirecting to GitHub for automatic setup...', 'wp-cdn-integration')
        );
    }
    
    /**
     * Complete automatic GitHub connection process
     * 
     * @since 2.0.0
     * @param string $code Authorization code from GitHub
     * @param string $state State parameter for verification
     * @return array Connection result
     */
    public function complete_auto_connection($code, $state) {
        // Verify state parameter
        $stored_state = get_transient('wp_cdn_github_oauth_state');
        if (!$stored_state || $stored_state !== $state) {
            return array(
                'success' => false,
                'message' => __('Security verification failed. Please try again.', 'wp-cdn-integration')
            );
        }
        
        // Clean up state
        delete_transient('wp_cdn_github_oauth_state');
        
        // Decode state to verify site
        $state_data = json_decode(base64_decode($state), true);
        if (!$state_data || $state_data['site_url'] !== site_url()) {
            return array(
                'success' => false,
                'message' => __('Invalid site verification. Please try again.', 'wp-cdn-integration')
            );
        }
        
        // Exchange code for access token
        $token_result = $this->exchange_code_for_token($code);
        if (!$token_result || !isset($token_result['access_token'])) {
            return array(
                'success' => false,
                'message' => __('Failed to get access token from GitHub.', 'wp-cdn-integration')
            );
        }
        
        // Get user information
        $user_info = $this->get_user_info($token_result['access_token']);
        if (!$user_info || !isset($user_info['login'])) {
            return array(
                'success' => false,
                'message' => __('Failed to get user information from GitHub.', 'wp-cdn-integration')
            );
        }
        
        // Auto-create repository if needed
        $repo_result = $this->auto_setup_repository($token_result['access_token'], $user_info['login']);
        if (!$repo_result['success']) {
            return $repo_result;
        }
        
        // Save settings automatically
        $settings = get_option('wp_cdn_integration_settings', array());
        $settings['github_username'] = $user_info['login'];
        $settings['github_repository'] = $repo_result['repository_name'];
        $settings['github_branch'] = 'main';
        $settings['github_token'] = $token_result['access_token'];
        update_option('wp_cdn_integration_settings', $settings);
        
        // Log successful connection
        error_log('GitHub OAuth Success: Connected user ' . $user_info['login'] . ' with repo ' . $repo_result['repository_name']);
        
        return array(
            'success' => true,
            'message' => sprintf(
                __('Successfully connected to GitHub! Repository "%s/%s" is ready to use.', 'wp-cdn-integration'),
                $user_info['login'],
                $repo_result['repository_name']
            ),
            'user' => $user_info,
            'repository' => $repo_result['repository_name']
        );
    }
    
    /**
     * Auto-setup GitHub repository for CDN
     * 
     * @since 2.0.0
     * @param string $access_token GitHub access token
     * @param string $username GitHub username
     * @return array Setup result
     */
    private function auto_setup_repository($access_token, $username) {
        // Generate repository name based on site
        $site_name = get_bloginfo('name');
        $repo_name = sanitize_title($site_name . '-cdn-assets');
        
        // Fallback if site name is empty or invalid
        if (empty($repo_name) || $repo_name === '-cdn-assets') {
            $domain = parse_url(site_url(), PHP_URL_HOST);
            $repo_name = sanitize_title($domain . '-cdn-assets');
        }
        
        // Final fallback
        if (empty($repo_name) || $repo_name === '-cdn-assets') {
            $repo_name = 'wordpress-cdn-assets';
        }
        
        // Check if repository already exists
        $existing_repo = $this->check_repository_exists($access_token, $username, $repo_name);
        if ($existing_repo) {
            return array(
                'success' => true,
                'repository_name' => $repo_name,
                'message' => __('Using existing repository.', 'wp-cdn-integration')
            );
        }
        
        // Create new repository
        $repo_data = array(
            'name' => $repo_name,
            'description' => sprintf(__('CDN assets for %s - Powered by WordPress CDN Integration', 'wp-cdn-integration'), get_bloginfo('name')),
            'private' => false,
            'auto_init' => true,
            'gitignore_template' => 'Node'
        );
        
        $response = wp_remote_post('https://api.github.com/user/repos', array(
            'headers' => array(
                'Authorization' => 'token ' . $access_token,
                'Accept' => 'application/vnd.github.v3+json',
                'Content-Type' => 'application/json',
                'User-Agent' => 'WordPress-CDN-Integration/' . WP_CDN_INTEGRATION_VERSION
            ),
            'body' => json_encode($repo_data),
            'timeout' => 30
        ));
        
        if (is_wp_error($response)) {
            return array(
                'success' => false,
                'message' => __('Failed to create GitHub repository.', 'wp-cdn-integration')
            );
        }
        
        $status_code = wp_remote_retrieve_response_code($response);
        if ($status_code >= 200 && $status_code < 300) {
            return array(
                'success' => true,
                'repository_name' => $repo_name,
                'message' => __('Repository created successfully.', 'wp-cdn-integration')
            );
        }
        
        // Log error for debugging
        $error_body = wp_remote_retrieve_body($response);
        error_log('GitHub repo creation failed: ' . $error_body);
        
        return array(
            'success' => false,
            'message' => __('Failed to create GitHub repository.', 'wp-cdn-integration')
        );
    }
    
    /**
     * Check if repository exists
     * 
     * @since 2.0.0
     * @param string $access_token GitHub access token
     * @param string $username GitHub username
     * @param string $repo_name Repository name
     * @return bool
     */
    private function check_repository_exists($access_token, $username, $repo_name) {
        $response = wp_remote_get("https://api.github.com/repos/{$username}/{$repo_name}", array(
            'headers' => array(
                'Authorization' => 'token ' . $access_token,
                'Accept' => 'application/vnd.github.v3+json',
                'User-Agent' => 'WordPress-CDN-Integration/' . WP_CDN_INTEGRATION_VERSION
            ),
            'timeout' => 30
        ));
        
        return !is_wp_error($response) && wp_remote_retrieve_response_code($response) === 200;
    }
    
    /**
     * Exchange authorization code for access token
     * 
     * @since 2.0.0
     * @param string $code Authorization code
     * @return array|false
     */
    public function exchange_code_for_token($code) {
        $response = wp_remote_post('https://github.com/login/oauth/access_token', array(
            'headers' => array(
                'Accept' => 'application/json',
                'Content-Type' => 'application/x-www-form-urlencoded',
                'User-Agent' => 'WordPress-CDN-Integration/' . WP_CDN_INTEGRATION_VERSION
            ),
            'body' => array(
                'client_id' => $this->client_id,
                'client_secret' => $this->client_secret,
                'code' => $code
            ),
            'timeout' => 30
        ));
        
        if (is_wp_error($response)) {
            error_log('GitHub OAuth Token Exchange Error: ' . $response->get_error_message());
            return false;
        }
        
        $status_code = wp_remote_retrieve_response_code($response);
        $body = wp_remote_retrieve_body($response);
        
        if ($status_code !== 200) {
            error_log('GitHub OAuth Token Exchange Error: Status ' . $status_code . ', Response: ' . $body);
            return false;
        }
        
        $data = json_decode($body, true);
        
        if (isset($data['error'])) {
            error_log('GitHub OAuth Token Exchange Error: ' . $data['error_description']);
            return false;
        }
        
        return $data;
    }
    
    /**
     * Get GitHub user information
     * 
     * @since 2.0.0
     * @param string $access_token Access token
     * @return array|false
     */
    public function get_user_info($access_token) {
        $response = wp_remote_get('https://api.github.com/user', array(
            'headers' => array(
                'Authorization' => 'token ' . $access_token,
                'Accept' => 'application/vnd.github.v3+json',
                'User-Agent' => 'WordPress-CDN-Integration/' . WP_CDN_INTEGRATION_VERSION
            ),
            'timeout' => 30
        ));
        
        if (is_wp_error($response)) {
            error_log('GitHub User Info Error: ' . $response->get_error_message());
            return false;
        }
        
        $status_code = wp_remote_retrieve_response_code($response);
        if ($status_code !== 200) {
            error_log('GitHub User Info Error: Status ' . $status_code);
            return false;
        }
        
        $body = wp_remote_retrieve_body($response);
        return json_decode($body, true);
    }
    
    /**
     * Get configuration status message
     * 
     * @since 2.0.0
     * @return string
     */
    public function get_status_message() {
        return __('GitHub integration is ready! Click "Auto Connect with GitHub" to get started.', 'wp-cdn-integration');
    }
}
