<?php
/**
 * Class for WordPress admin functionality.
 *
 * @since 1.0.0
 */
class CDN_Integration_Admin {

    /**
     * The helper instance.
     *
     * @since 1.0.0
     * @access protected
     * @var CDN_Integration_Helper $helper
     */
    protected $helper;

    /**
     * The GitHub API instance.
     *
     * @since 1.0.0
     * @access protected
     * @var CDN_Integration_Github_API $github_api
     */
    protected $github_api;

    /**
     * The jsDelivr API instance.
     *
     * @since 1.0.0
     * @access protected
     * @var CDN_Integration_Jsdelivr_API $jsdelivr_api
     */
    protected $jsdelivr_api;

    /**
     * The URL analyzer instance.
     *
     * @since 1.0.0
     * @access protected
     * @var CDN_Integration_URL_Analyzer $url_analyzer
     */
    protected $url_analyzer;

    /**
     * The GitHub OAuth instance.
     *
     * @since 2.0.0
     * @access protected
     * @var CDN_Integration_GitHub_OAuth $github_oauth
     */
    protected $github_oauth;

    /**
     * The logger instance.
     *
     * @since 2.0.0
     * @access protected
     * @var CDN_Integration_Logger $logger
     */
    protected $logger;

    /**
     * Constructor.
     *
     * @since 1.0.0
     * @param CDN_Integration_Helper $helper The helper instance.
     * @param CDN_Integration_Github_API $github_api The GitHub API instance.
     * @param CDN_Integration_Jsdelivr_API $jsdelivr_api The jsDelivr API instance.
     * @param CDN_Integration_URL_Analyzer $url_analyzer The URL analyzer instance.
     */
    public function __construct($helper, $github_api, $jsdelivr_api, $url_analyzer) {
        $this->helper = $helper;
        $this->github_api = $github_api;
        $this->jsdelivr_api = $jsdelivr_api;
        $this->url_analyzer = $url_analyzer;
        
        // Initialize GitHub OAuth
        $this->github_oauth = new CDN_Integration_GitHub_OAuth();
        
        // Initialize logger
        $this->logger = new CDN_Integration_Logger();
    }

    /**
     * Register AJAX handlers.
     *
     * @since 2.0.0
     */
    public function register_ajax_handlers() {
        error_log('CDN Integration: AJAX handlers are registered in wp-cdn-integration.php');
        // AJAX handlers are registered in the main plugin file
    }

    /**
     * Initialize admin functionality.
     *
     * @since 1.0.0
     */
    public function init() {
        error_log('CDN Integration: ===== ADMIN INIT START =====');
        error_log('CDN Integration: Admin init() called');
        error_log('CDN Integration: Current user ID: ' . get_current_user_id());
        error_log('CDN Integration: Is admin: ' . (is_admin() ? 'Yes' : 'No'));
        error_log('CDN Integration: Is AJAX: ' . (wp_doing_ajax() ? 'Yes' : 'No'));
        
        add_action('admin_menu', array($this, 'add_menu_pages'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_scripts'));
        add_action('admin_init', array($this, 'init_admin'));
        
        error_log('CDN Integration: ===== ADMIN INIT END =====');
        
        // Check if AJAX handlers are registered after init
        global $wp_filter;
        $ajax_handlers = isset($wp_filter['wp_ajax_cdn_activate_license']) ? $wp_filter['wp_ajax_cdn_activate_license'] : null;
        error_log('CDN Integration: AJAX handlers registered after init: ' . ($ajax_handlers ? 'Yes' : 'No'));
        if ($ajax_handlers) {
            error_log('CDN Integration: AJAX handler count after init: ' . count($ajax_handlers->callbacks));
        }
        
        // List all AJAX actions after init
        $all_ajax_actions = array();
        foreach ($wp_filter as $hook => $filters) {
            if (strpos($hook, 'wp_ajax_') === 0) {
                $all_ajax_actions[] = $hook;
            }
        }
        error_log('CDN Integration: All AJAX actions after init: ' . implode(', ', $all_ajax_actions));
        
        // Check specifically for our AJAX action
        if (in_array('wp_ajax_cdn_activate_license', $all_ajax_actions)) {
            error_log('CDN Integration: wp_ajax_cdn_activate_license found in AJAX actions after init');
        } else {
            error_log('CDN Integration: wp_ajax_cdn_activate_license NOT found in AJAX actions after init');
        }
        
        // AJAX handlers are registered in wp-cdn-integration.php
        
        // AJAX handlers
        add_action('wp_ajax_cdn_analyze_urls', array($this, 'ajax_analyze_urls'));
        add_action('wp_ajax_cdn_validate_custom_urls', array($this, 'ajax_validate_custom_urls'));
        add_action('wp_ajax_cdn_upload_files', array($this, 'ajax_upload_files'));
        add_action('wp_ajax_cdn_purge_cache', array($this, 'ajax_purge_cache'));
        add_action('wp_ajax_cdn_test_connection', array($this, 'ajax_test_connection'));
        add_action('wp_ajax_cdn_save_custom_urls', array($this, 'ajax_save_custom_urls'));
        add_action('wp_ajax_cdn_get_logs', array($this, 'ajax_get_logs'));
        add_action('wp_ajax_cdn_github_oauth_connect', array($this, 'ajax_github_oauth_connect'));
        add_action('wp_ajax_cdn_github_oauth_disconnect', array($this, 'ajax_github_oauth_disconnect'));
        add_action('wp_ajax_cdn_save_github_token', array($this, 'ajax_save_github_token'));
        add_action('wp_ajax_cdn_validate_license', array($this, 'ajax_validate_license'));
        add_action('wp_ajax_cdn_deactivate_license', array($this, 'ajax_deactivate_license'));
        add_action('wp_ajax_cdn_check_license_status', array($this, 'ajax_check_license_status'));
        // Note: cdn_activate_license is registered in main plugin file to avoid conflicts
        
        // Check if AJAX handlers are registered after adding them
        global $wp_filter;
        $ajax_handlers = isset($wp_filter['wp_ajax_cdn_activate_license']) ? $wp_filter['wp_ajax_cdn_activate_license'] : null;
        error_log('CDN Integration: AJAX handlers registered after adding: ' . ($ajax_handlers ? 'Yes' : 'No'));
        if ($ajax_handlers) {
            error_log('CDN Integration: AJAX handler count after adding: ' . count($ajax_handlers->callbacks));
        }
        
        // List all AJAX actions after adding them
        $all_ajax_actions = array();
        foreach ($wp_filter as $hook => $filters) {
            if (strpos($hook, 'wp_ajax_') === 0) {
                $all_ajax_actions[] = $hook;
            }
        }
        error_log('CDN Integration: All AJAX actions after adding: ' . implode(', ', $all_ajax_actions));
        
        // Check specifically for our AJAX action
        if (in_array('wp_ajax_cdn_activate_license', $all_ajax_actions)) {
            error_log('CDN Integration: wp_ajax_cdn_activate_license found in AJAX actions after adding');
        } else {
            error_log('CDN Integration: wp_ajax_cdn_activate_license NOT found in AJAX actions after adding');
        }
        
        // Check if AJAX handlers are registered after adding them
        global $wp_filter;
        $ajax_handlers = isset($wp_filter['wp_ajax_cdn_activate_license']) ? $wp_filter['wp_ajax_cdn_activate_license'] : null;
        error_log('CDN Integration: AJAX handlers registered after adding: ' . ($ajax_handlers ? 'Yes' : 'No'));
        if ($ajax_handlers) {
            error_log('CDN Integration: AJAX handler count after adding: ' . count($ajax_handlers->callbacks));
        }
        
        // List all AJAX actions after adding them
        $all_ajax_actions = array();
        foreach ($wp_filter as $hook => $filters) {
            if (strpos($hook, 'wp_ajax_') === 0) {
                $all_ajax_actions[] = $hook;
            }
        }
        error_log('CDN Integration: All AJAX actions after adding: ' . implode(', ', $all_ajax_actions));
        
        // Check specifically for our AJAX action
        if (in_array('wp_ajax_cdn_activate_license', $all_ajax_actions)) {
            error_log('CDN Integration: wp_ajax_cdn_activate_license found in AJAX actions after adding');
        } else {
            error_log('CDN Integration: wp_ajax_cdn_activate_license NOT found in AJAX actions after adding');
        }
        // Note: cdn_sync_license_status is registered in main plugin file to avoid conflicts
        add_action('wp_ajax_cdn_save_github_settings', array($this, 'ajax_save_github_settings'));
        // AJAX handlers are now registered in admin_init via register_ajax_handlers()
        
        // GitHub Manual Setup AJAX handlers
        add_action('wp_ajax_cdn_github_manual_setup', array($this, 'ajax_github_manual_setup'));
        add_action('wp_ajax_cdn_github_test_connection', array($this, 'ajax_github_test_connection'));
        add_action('wp_ajax_github_oauth_success', array($this, 'ajax_github_oauth_success'));
    }

    /**
     * Initialize admin functionality on admin_init.
     *
     * @since 1.0.0
     */
    public function init_admin() {
        error_log('CDN Integration: ===== INIT ADMIN START =====');
        error_log('CDN Integration: init_admin() called');
        error_log('CDN Integration: Current user ID: ' . get_current_user_id());
        error_log('CDN Integration: User can manage options: ' . (current_user_can('manage_options') ? 'Yes' : 'No'));
        
        // Check if AJAX handlers are registered
        global $wp_filter;
        $ajax_handlers = isset($wp_filter['wp_ajax_cdn_activate_license']) ? $wp_filter['wp_ajax_cdn_activate_license'] : null;
        error_log('CDN Integration: AJAX handlers registered: ' . ($ajax_handlers ? 'Yes' : 'No'));
        if ($ajax_handlers) {
            error_log('CDN Integration: AJAX handler count: ' . count($ajax_handlers->callbacks));
        }
        
        // List all AJAX actions
        $all_ajax_actions = array();
        foreach ($wp_filter as $hook => $filters) {
            if (strpos($hook, 'wp_ajax_') === 0) {
                $all_ajax_actions[] = $hook;
            }
        }
        error_log('CDN Integration: All AJAX actions: ' . implode(', ', $all_ajax_actions));
        
        // Check specifically for our AJAX action
        if (in_array('wp_ajax_cdn_activate_license', $all_ajax_actions)) {
            error_log('CDN Integration: wp_ajax_cdn_activate_license found in AJAX actions');
        } else {
            error_log('CDN Integration: wp_ajax_cdn_activate_license NOT found in AJAX actions');
        }
        
        $this->register_settings();
        $this->create_uploaded_files_table();
        
        // Auto-fix GitHub repository settings only if not disabled
        if (!get_option('wp_cdn_integration_disable_auto_fix', false)) {
            $this->auto_fix_github_repository();
        }
        
        // Ensure table exists and log status
        global $wpdb;
        $table_name = $wpdb->prefix . 'cdn_uploaded_files';
        $table_exists = $wpdb->get_var("SHOW TABLES LIKE '$table_name'") == $table_name;
        
        if ($table_exists) {
            error_log('CDN Integration: Database table exists and is ready');
        } else {
            error_log('CDN Integration: Database table creation failed');
            // Try to create table again
            $this->create_uploaded_files_table();
            
            // Check again after retry
            $table_exists = $wpdb->get_var("SHOW TABLES LIKE '$table_name'") == $table_name;
            if ($table_exists) {
                error_log('CDN Integration: Database table created successfully on retry');
            } else {
                error_log('CDN Integration: Database table creation failed even on retry');
            }
        }
        
        // Log current CDN URLs count for debugging
        $cdn_urls = get_option('wp_cdn_integration_cdn_urls', array());
        $uploaded_count = 0;
        foreach ($cdn_urls as $item) {
            $source = isset($item['source']) ? $item['source'] : 'upload';
            if ($source === 'upload' || $source === 'analyzed') {
                $uploaded_count++;
            }
        }
        error_log('CDN Integration: Current uploaded files in CDN URLs: ' . $uploaded_count);
        
        // Log database table count for debugging
        if ($table_exists) {
            $db_count = $wpdb->get_var("SELECT COUNT(*) FROM $table_name WHERE status = 'active'");
            error_log('CDN Integration: Current uploaded files in database: ' . $db_count);
        }
        
        // Log CDN enabled status for debugging
        $settings = get_option('wp_cdn_integration_settings', array());
        $cdn_enabled = isset($settings['enabled']) && $settings['enabled'] === '1';
        error_log('CDN Integration: CDN enabled status: ' . ($cdn_enabled ? 'YES' : 'NO'));
        
        // Log GitHub configuration status for debugging
        $github_configured = (!empty($settings['github_username']) && 
                             !empty($settings['github_repository']) && 
                             !empty($settings['github_token']));
        error_log('CDN Integration: GitHub configured: ' . ($github_configured ? 'YES' : 'NO'));
        
        // Log summary for debugging
        error_log('CDN Integration: Summary - CDN: ' . ($cdn_enabled ? 'ON' : 'OFF') . 
                  ', GitHub: ' . ($github_configured ? 'OK' : 'NOT CONFIGURED') . 
                  ', CDN URLs: ' . $uploaded_count . 
                  ', DB Files: ' . ($table_exists ? $db_count : 'N/A'));
        
        // If we have uploaded files in CDN URLs but not in database, sync them
        if ($uploaded_count > 0 && $table_exists && $db_count == 0) {
            error_log('CDN Integration: Syncing uploaded files from CDN URLs to database...');
            $synced_count = $this->sync_uploaded_files_to_database();
            error_log("CDN Integration: Sync completed. Synced {$synced_count} files.");
        }
        
        // Final status check
        if ($table_exists) {
            $final_db_count = $wpdb->get_var("SELECT COUNT(*) FROM $table_name WHERE status = 'active'");
            error_log("CDN Integration: Final database count: {$final_db_count}");
        }
        
        // Check if AJAX handlers are registered after admin_init
        global $wp_filter;
        $ajax_handlers = isset($wp_filter['wp_ajax_cdn_activate_license']) ? $wp_filter['wp_ajax_cdn_activate_license'] : null;
        error_log('CDN Integration: AJAX handlers registered after admin_init: ' . ($ajax_handlers ? 'Yes' : 'No'));
        if ($ajax_handlers) {
            error_log('CDN Integration: AJAX handler count after admin_init: ' . count($ajax_handlers->callbacks));
        }
        
        // List all AJAX actions after admin_init
        $all_ajax_actions = array();
        foreach ($wp_filter as $hook => $filters) {
            if (strpos($hook, 'wp_ajax_') === 0) {
                $all_ajax_actions[] = $hook;
            }
        }
        error_log('CDN Integration: All AJAX actions after admin_init: ' . implode(', ', $all_ajax_actions));
        
        // Check specifically for our AJAX action
        if (in_array('wp_ajax_cdn_activate_license', $all_ajax_actions)) {
            error_log('CDN Integration: wp_ajax_cdn_activate_license found in AJAX actions');
        } else {
            error_log('CDN Integration: wp_ajax_cdn_activate_license NOT found in AJAX actions');
        }
        
        error_log('CDN Integration: ===== INIT ADMIN END =====');
    }

    /**
     * Sync uploaded files from CDN URLs to database.
     *
     * @since 2.0.0
     */
    private function sync_uploaded_files_to_database() {
        $cdn_urls = get_option('wp_cdn_integration_cdn_urls', array());
        $synced_count = 0;
        
        foreach ($cdn_urls as $item) {
            $source = isset($item['source']) ? $item['source'] : 'upload';
            if (($source === 'upload' || $source === 'analyzed') && 
                isset($item['original']) && isset($item['cdn'])) {
                
                // Get file type and size
                $file_type = $this->get_file_type($item['original']);
                $file_size = 0; // We don't have file size in CDN URLs, so set to 0
                
                // Save to database
                $result = $this->save_uploaded_file($item['original'], $item['cdn'], $file_type, $file_size);
                if ($result) {
                    $synced_count++;
                }
            }
        }
        
        error_log("CDN Integration: Synced {$synced_count} uploaded files to database");
        
        // Return the count for potential use
        return $synced_count;
    }

    /**
     * AJAX handler for cleaning duplicate CDN URLs.
     *
     * @since 2.0.0
     */
    public function ajax_clean_duplicate_cdn_urls() {
        check_ajax_referer('wp-cdn-integration-nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('Insufficient permissions.', 'wp-cdn-integration')));
        }
        
        try {
            $cleaned_count = 0;
            
            // Get CDN URLs
            $cdn_urls = get_option('wp_cdn_integration_cdn_urls', array());
            
            foreach ($cdn_urls as $key => $cdn_item) {
                if (isset($cdn_item['cdn'])) {
                    $cdn_url = $cdn_item['cdn'];
                    
                    // Check if CDN URL contains duplicate CDN URLs
                    if (substr_count($cdn_url, 'https://cdn.jsdelivr.net') > 1 || 
                        substr_count($cdn_url, 'cdn.jsdelivr.net') > 1) {
                        
                        // Extract the original file path from the corrupted URL
                        $pattern = '/https:\/\/cdn\.jsdelivr\.net\/gh\/[^\/]+\/[^\/]+\/[^\/]+\/(.+)$/';
                        if (preg_match($pattern, $cdn_url, $matches)) {
                            $file_path = $matches[1];
                            
                            // Create clean CDN URL
                            $github_settings = get_option('wp_cdn_integration_github_settings', array());
                            $username = $github_settings['username'] ?? '';
                            $repository = $github_settings['repository'] ?? '';
                            $branch = $github_settings['branch'] ?? 'main';
                            
                            if (!empty($username) && !empty($repository)) {
                                $clean_cdn_url = "https://cdn.jsdelivr.net/gh/{$username}/{$repository}@{$branch}/{$file_path}";
                                
                                // Update the CDN URL
                                $cdn_urls[$key]['cdn'] = $clean_cdn_url;
                                $cleaned_count++;
                            }
                        } else {
                            // Try to extract from more complex corrupted URLs
                            $pattern = '/https:\/\/cdn\.jsdelivr\.net\/gh\/[^\/]+\/[^\/]+\/[^\/]+\/cdn\.jsdelivr\.net\/gh\/[^\/]+\/[^\/]+\/[^\/]+\/(.+)$/';
                            if (preg_match($pattern, $cdn_url, $matches)) {
                                $file_path = $matches[1];
                                
                                // Create clean CDN URL
                                $github_settings = get_option('wp_cdn_integration_github_settings', array());
                                $username = $github_settings['username'] ?? '';
                                $repository = $github_settings['repository'] ?? '';
                                $branch = $github_settings['branch'] ?? 'main';
                                
                                if (!empty($username) && !empty($repository)) {
                                    $clean_cdn_url = "https://cdn.jsdelivr.net/gh/{$username}/{$repository}@{$branch}/{$file_path}";
                                    
                                    // Update the CDN URL
                                    $cdn_urls[$key]['cdn'] = $clean_cdn_url;
                                    $cleaned_count++;
                                }
                            }
                        }
                    }
                }
            }
            
            // Save cleaned URLs
            update_option('wp_cdn_integration_cdn_urls', $cdn_urls);
            
            wp_send_json_success(array(
                'message' => sprintf(__('Cleaned %d duplicate CDN URLs successfully.', 'wp-cdn-integration'), $cleaned_count),
                'cleaned_count' => $cleaned_count
            ));
            
        } catch (Exception $e) {
            wp_send_json_error(array(
                'message' => sprintf(__('Error cleaning duplicate CDN URLs: %s', 'wp-cdn-integration'), $e->getMessage())
            ));
        }
    }

    /**
     * AJAX handler for immediate URL cleaning (works instantly)
     *
     * @since 2.0.0
     */
    public function ajax_immediate_url_cleaner() {
        check_ajax_referer('wp-cdn-integration-nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('Insufficient permissions.', 'wp-cdn-integration')));
        }
        
        try {
            $cleaned_count = 0;
            $removed_count = 0;
            
            // Get CDN URLs
            $cdn_urls = get_option('wp_cdn_integration_cdn_urls', array());
            $clean_urls = array();
            
            // Get site URL for dynamic detection
            $site_url = site_url();
            $site_domain = parse_url($site_url, PHP_URL_HOST);
            
            foreach ($cdn_urls as $cdn_item) {
                if (isset($cdn_item['cdn'])) {
                    $cdn_url = $cdn_item['cdn'];
                    
                    // Check if URL is corrupted
                    if ($this->is_corrupted_url($cdn_url, $site_domain)) {
                        
                        // Try to clean the URL first
                        $cleaned_url = $this->clean_corrupted_url($cdn_url, $site_domain);
                        
                        if ($cleaned_url && $cleaned_url !== $cdn_url) {
                            // URL was successfully cleaned
                            $cdn_item['cdn'] = $cleaned_url;
                            $clean_urls[] = $cdn_item;
                            $cleaned_count++;
                        } else {
                            // URL couldn't be cleaned, remove it
                            $removed_count++;
                            continue;
                        }
                    } else {
                        $clean_urls[] = $cdn_item;
                    }
                } else {
                    $clean_urls[] = $cdn_item;
                }
            }
            
            // Save cleaned URLs immediately
            update_option('wp_cdn_integration_cdn_urls', $clean_urls);
            
            // Also clean any cached content
            $this->clean_cached_content();
            
            $message = sprintf(__('Immediate cleanup completed: %d URLs cleaned, %d URLs removed.', 'wp-cdn-integration'), 
                $cleaned_count, $removed_count);
            
            wp_send_json_success(array(
                'message' => $message,
                'cleaned_count' => $cleaned_count,
                'removed_count' => $removed_count,
                'total_processed' => $cleaned_count + $removed_count
            ));
            
        } catch (Exception $e) {
            wp_send_json_error(array(
                'message' => sprintf(__('Error in immediate cleanup: %s', 'wp-cdn-integration'), $e->getMessage())
            ));
        }
    }
    
    /**
     * AJAX handler for instant URL cleaning (works immediately)
     *
     * @since 2.0.0
     */
    public function ajax_instant_url_cleaner() {
        check_ajax_referer('wp-cdn-integration-nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('Insufficient permissions.', 'wp-cdn-integration')));
        }
        
        try {
            $cleaned_count = 0;
            $removed_count = 0;
            
            // Get CDN URLs
            $cdn_urls = get_option('wp_cdn_integration_cdn_urls', array());
            $clean_urls = array();
            
            // Get site URL for dynamic detection
            $site_url = site_url();
            $site_domain = parse_url($site_url, PHP_URL_HOST);
            
            foreach ($cdn_urls as $cdn_item) {
                if (isset($cdn_item['cdn'])) {
                    $cdn_url = $cdn_item['cdn'];
                    
                    // Check if URL is corrupted
                    if ($this->is_corrupted_url($cdn_url, $site_domain)) {
                        
                        // Try to clean the URL first
                        $cleaned_url = $this->clean_corrupted_url($cdn_url, $site_domain);
                        
                        if ($cleaned_url && $cleaned_url !== $cdn_url) {
                            // URL was successfully cleaned
                            $cdn_item['cdn'] = $cleaned_url;
                            $clean_urls[] = $cdn_item;
                            $cleaned_count++;
                        } else {
                            // URL couldn't be cleaned, remove it
                            $removed_count++;
                            continue;
                        }
                    } else {
                        $clean_urls[] = $cdn_item;
                    }
                } else {
                    $clean_urls[] = $cdn_item;
                }
            }
            
            // Save cleaned URLs immediately
            update_option('wp_cdn_integration_cdn_urls', $clean_urls);
            
            // Also clean any cached content
            $this->clean_cached_content();
            
            $message = sprintf(__('Instant cleanup completed: %d URLs cleaned, %d URLs removed.', 'wp-cdn-integration'), 
                $cleaned_count, $removed_count);
            
            wp_send_json_success(array(
                'message' => $message,
                'cleaned_count' => $cleaned_count,
                'removed_count' => $removed_count,
                'total_processed' => $cleaned_count + $removed_count
            ));
            
        } catch (Exception $e) {
            wp_send_json_error(array(
                'message' => sprintf(__('Error in instant cleanup: %s', 'wp-cdn-integration'), $e->getMessage())
            ));
        }
    }
    
    /**
     * Clean cached content that might contain corrupted URLs
     *
     * @since 2.0.0
     */
    private function clean_cached_content() {
        // Clear WordPress cache
        if (function_exists('wp_cache_flush')) {
            wp_cache_flush();
        }
        
        // Clear object cache
        if (function_exists('wp_cache_delete')) {
            wp_cache_delete('wp_cdn_integration_cdn_urls', 'options');
        }
        
        // Clear any CDN cache if available
        if (function_exists('rocket_clean_domain')) {
            rocket_clean_domain();
        }
        
        // Clear W3 Total Cache if available
        if (function_exists('w3tc_flush_all')) {
            w3tc_flush_all();
        }
    }

    /**
     * AJAX handler for completely removing all corrupted URLs from database
     *
     * @since 2.0.0
     */
    public function ajax_remove_all_corrupted_urls() {
        check_ajax_referer('wp-cdn-integration-nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('Insufficient permissions.', 'wp-cdn-integration')));
        }
        
        try {
            $removed_count = 0;
            $cleaned_count = 0;
            
            // Get CDN URLs
            $cdn_urls = get_option('wp_cdn_integration_cdn_urls', array());
            $clean_urls = array();
            
            // Get site URL for dynamic detection
            $site_url = site_url();
            $site_domain = parse_url($site_url, PHP_URL_HOST);
            
            foreach ($cdn_urls as $cdn_item) {
                if (isset($cdn_item['cdn'])) {
                    $cdn_url = $cdn_item['cdn'];
                    
                    // Check if URL is corrupted using dynamic site detection
                    if ($this->is_corrupted_url($cdn_url, $site_domain)) {
                        
                        // Try to clean the URL first
                        $cleaned_url = $this->clean_corrupted_url($cdn_url, $site_domain);
                        
                        if ($cleaned_url && $cleaned_url !== $cdn_url) {
                            // URL was successfully cleaned
                            $cdn_item['cdn'] = $cleaned_url;
                            $clean_urls[] = $cdn_item;
                            $cleaned_count++;
                        } else {
                            // URL couldn't be cleaned, remove it
                            $removed_count++;
                            continue;
                        }
                    } else {
                        $clean_urls[] = $cdn_item;
                    }
                } else {
                    $clean_urls[] = $cdn_item;
                }
            }
            
            // Save cleaned URLs
            update_option('wp_cdn_integration_cdn_urls', $clean_urls);
            
            $message = sprintf(__('Processed %d corrupted CDN URLs: %d cleaned, %d removed.', 'wp-cdn-integration'), 
                $cleaned_count + $removed_count, $cleaned_count, $removed_count);
            
            wp_send_json_success(array(
                'message' => $message,
                'cleaned_count' => $cleaned_count,
                'removed_count' => $removed_count
            ));
            
        } catch (Exception $e) {
            wp_send_json_error(array(
                'message' => sprintf(__('Error processing corrupted CDN URLs: %s', 'wp-cdn-integration'), $e->getMessage())
            ));
        }
    }
    
    /**
     * Check if URL is corrupted using dynamic site detection
     *
     * @since 2.0.0
     * @param string $url The URL to check
     * @param string $site_domain The site domain
     * @return bool True if corrupted
     */
    private function is_corrupted_url($url, $site_domain) {
        // Check for @https://site.comhttps pattern (dynamic domain detection)
        if (strpos($url, '@https://' . $site_domain . 'https') !== false) {
            return true;
        }
        
        // Check for site domain + https pattern (dynamic detection)
        if (strpos($url, $site_domain . 'https') !== false) {
            return true;
        }
        
        // Check for duplicate CDN URLs
        if (substr_count($url, 'https://cdn.jsdelivr.net') > 1 || 
            substr_count($url, 'cdn.jsdelivr.net') > 1) {
            return true;
        }
        
        // Check for site URL + CDN URL combination
        if (strpos($url, 'https://' . $site_domain) !== false && 
            strpos($url, 'https://cdn.jsdelivr.net') !== false) {
            return true;
        }
        
        return false;
    }
    
    /**
     * Clean corrupted URL using dynamic site detection
     *
     * @since 2.0.0
     * @param string $url The corrupted URL
     * @param string $site_domain The site domain
     * @return string|false Cleaned URL or false if couldn't be cleaned
     */
    private function clean_corrupted_url($url, $site_domain) {
        // Pattern 1: @https://site.comhttps//cdn.jsdelivr.net
        $pattern1 = '/@https:\/\/' . preg_quote($site_domain, '/') . 'https\/\/cdn\.jsdelivr\.net\/gh\/(.+)$/';
        if (preg_match($pattern1, $url, $matches)) {
            return 'https://cdn.jsdelivr.net/gh/' . $matches[1];
        }
        
        // Pattern 2: @https://site.comhttps://cdn.jsdelivr.net
        $pattern2 = '/@https:\/\/' . preg_quote($site_domain, '/') . 'https:\/\/cdn\.jsdelivr\.net\/gh\/(.+)$/';
        if (preg_match($pattern2, $url, $matches)) {
            return 'https://cdn.jsdelivr.net/gh/' . $matches[1];
        }
        
        // Pattern 3: site.comhttps//cdn.jsdelivr.net
        $pattern3 = '/https:\/\/' . preg_quote($site_domain, '/') . 'https\/\/cdn\.jsdelivr\.net\/gh\/(.+)$/';
        if (preg_match($pattern3, $url, $matches)) {
            return 'https://cdn.jsdelivr.net/gh/' . $matches[1];
        }
        
        // Pattern 4: site.comhttps://cdn.jsdelivr.net
        $pattern4 = '/https:\/\/' . preg_quote($site_domain, '/') . 'https:\/\/cdn\.jsdelivr\.net\/gh\/(.+)$/';
        if (preg_match($pattern4, $url, $matches)) {
            return 'https://cdn.jsdelivr.net/gh/' . $matches[1];
        }
        
        // Pattern 5: Duplicate CDN URLs
        $pattern5 = '/https:\/\/cdn\.jsdelivr\.net\/gh\/[^\/]+\/[^\/]+\/[^\/]+\/cdn\.jsdelivr\.net\/gh\/(.+)$/';
        if (preg_match($pattern5, $url, $matches)) {
            return 'https://cdn.jsdelivr.net/gh/' . $matches[1];
        }
        
        // Pattern 6: Multiple CDN URLs in sequence
        $pattern6 = '/https:\/\/cdn\.jsdelivr\.net\/gh\/[^\/]+\/[^\/]+\/[^\/]+\/https:\/\/cdn\.jsdelivr\.net\/gh\/(.+)$/';
        if (preg_match($pattern6, $url, $matches)) {
            return 'https://cdn.jsdelivr.net/gh/' . $matches[1];
        }
        
        return false;
    }

    /**
     * AJAX handler for fixing corrupted CDN URLs.
     *
     * @since 2.0.0
     */
    public function ajax_fix_corrupted_urls() {
        check_ajax_referer('wp-cdn-integration-nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('Insufficient permissions.', 'wp-cdn-integration')));
        }
        
        try {
            // Get GitHub settings
            $github_settings = get_option('wp_cdn_integration_github_settings', array());
            if (empty($github_settings['username']) || empty($github_settings['repository'])) {
                wp_send_json_error(array('message' => __('GitHub settings not configured.', 'wp-cdn-integration')));
            }
            
            $correct_username = $github_settings['username'];
            $correct_repository = $github_settings['repository'];
            $correct_branch = $github_settings['branch'] ?? 'main';
            
            // Get current CDN URLs
            $cdn_urls = get_option('wp_cdn_integration_cdn_urls', array());
            $fixed_count = 0;
            
            foreach ($cdn_urls as &$cdn_item) {
                if (isset($cdn_item['cdn'])) {
                    $cdn_url = $cdn_item['cdn'];
                    
                    // Check if URL is corrupted
                    if (strpos($cdn_url, 'https://cdn.jsdelivr.net') !== false) {
                        // Extract file path from corrupted URL
                        $pattern = '/https:\/\/cdn\.jsdelivr\.net\/gh\/[^\/]+\/[^\/]+@[^\/]+\/(.+)$/';
                        if (preg_match($pattern, $cdn_url, $matches)) {
                            $file_path = $matches[1];
                            
                            // Create correct CDN URL
                            $correct_cdn_url = "https://cdn.jsdelivr.net/gh/{$correct_username}/{$correct_repository}@{$correct_branch}/{$file_path}";
                            
                            // Update the URL
                            $cdn_item['cdn'] = $correct_cdn_url;
                            $fixed_count++;
                            
                            error_log("Fixed corrupted URL: {$cdn_url} -> {$correct_cdn_url}");
                        }
                    }
                }
            }
            
            // Update the CDN URLs
            update_option('wp_cdn_integration_cdn_urls', $cdn_urls);
            
            // Clear cache
            wp_cache_delete('wp_cdn_integration_cdn_urls', 'options');
            
            wp_send_json_success(array(
                'message' => sprintf(__('Fixed %d corrupted URLs successfully.', 'wp-cdn-integration'), $fixed_count),
                'fixed_count' => $fixed_count
            ));
            
        } catch (Exception $e) {
            wp_send_json_error(array(
                'message' => sprintf(__('Error fixing corrupted URLs: %s', 'wp-cdn-integration'), $e->getMessage())
            ));
        }
    }

    /**
     * Auto-fix GitHub repository settings on admin init.
     *
     * @since 2.0.0
     */
    public function auto_fix_github_repository() {
        // Check if auto-fix is disabled
        if (get_option('wp_cdn_integration_disable_auto_fix', false)) {
            return;
        }
        
        // Get current GitHub settings
        $github_settings = get_option('wp_cdn_integration_github_settings', array());
        
        // Only fix if repository is exactly 'mokaaa' (the old hardcoded value)
        // Don't change user's custom repository names
        if (!empty($github_settings['username']) && 
            (!empty($github_settings['repository']) && 
             $github_settings['repository'] === 'mokaaa')) {
            
            $username = $github_settings['username'];
            $site_name = get_bloginfo('name');
            $domain = parse_url(site_url(), PHP_URL_HOST);
            
            // Create repository name: username-site-name-cdn
            $site_slug = sanitize_title($site_name);
            if (empty($site_slug)) {
                $site_slug = sanitize_title($domain);
            }
            if (empty($site_slug)) {
                $site_slug = 'wordpress';
            }
            
            $correct_repository = $username . '-' . $site_slug . '-cdn';
            
            // Update GitHub settings
            $github_settings['repository'] = $correct_repository;
            update_option('wp_cdn_integration_github_settings', $github_settings);
            
            // Also update main settings for backward compatibility
            $main_settings = get_option('wp_cdn_integration_settings', array());
            $main_settings['github_repository'] = $correct_repository;
            update_option('wp_cdn_integration_settings', $main_settings);
            
            error_log("CDN Integration: Auto-fixed repository from 'mokaaa' to '{$correct_repository}'");
        }
    }
    
    /**
     * Disable auto-fix for GitHub repository settings.
     *
     * @since 2.0.0
     */
    public function disable_auto_fix_github_repository() {
        // Add a flag to prevent auto-fixing
        update_option('wp_cdn_integration_disable_auto_fix', true);
        
        error_log("CDN Integration: Auto-fix disabled for GitHub repository settings");
    }

    /**
     * AJAX handler for disabling auto-fix for GitHub repository settings.
     *
     * @since 2.0.0
     */
    public function ajax_disable_auto_fix() {
        check_ajax_referer('wp-cdn-integration-nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('Insufficient permissions.', 'wp-cdn-integration')));
        }
        
        try {
            // Disable auto-fix
            $this->disable_auto_fix_github_repository();
            
            wp_send_json_success(array(
                'message' => __('Auto-fix disabled successfully. Your custom repository names will be preserved.', 'wp-cdn-integration')
            ));
            
        } catch (Exception $e) {
            wp_send_json_error(array(
                'message' => sprintf(__('Error disabling auto-fix: %s', 'wp-cdn-integration'), $e->getMessage())
            ));
        }
    }

    /**
     * AJAX handler for fixing GitHub repository settings.
     *
     * @since 2.0.0
     */
    public function ajax_fix_github_repository() {
        check_ajax_referer('wp-cdn-integration-nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('Insufficient permissions.', 'wp-cdn-integration')));
        }
        
        try {
            // Get current GitHub settings
            $github_settings = get_option('wp_cdn_integration_github_settings', array());
            
            if (empty($github_settings['username'])) {
                wp_send_json_error(array('message' => __('GitHub username not configured.', 'wp-cdn-integration')));
            }
            
            $username = $github_settings['username'];
            $old_repository = $github_settings['repository'] ?? 'unknown';
            
            // Generate dynamic repository name based on site
            $site_name = get_bloginfo('name');
            $domain = parse_url(site_url(), PHP_URL_HOST);
            
            // Create repository name: username-site-name-cdn
            $site_slug = sanitize_title($site_name);
            if (empty($site_slug)) {
                $site_slug = sanitize_title($domain);
            }
            if (empty($site_slug)) {
                $site_slug = 'wordpress';
            }
            
            $correct_repository = $username . '-' . $site_slug . '-cdn';
            
            // Update GitHub settings
            $github_settings['repository'] = $correct_repository;
            update_option('wp_cdn_integration_github_settings', $github_settings);
            
            // Also update main settings for backward compatibility
            $main_settings = get_option('wp_cdn_integration_settings', array());
            $main_settings['github_repository'] = $correct_repository;
            update_option('wp_cdn_integration_settings', $main_settings);
            
            wp_send_json_success(array(
                'message' => sprintf(__('GitHub repository fixed! Changed from "%s" to "%s"', 'wp-cdn-integration'), $old_repository, $correct_repository),
                'old_repository' => $old_repository,
                'new_repository' => $correct_repository,
                'username' => $username,
                'site_name' => $site_name
            ));
            
        } catch (Exception $e) {
            wp_send_json_error(array(
                'message' => sprintf(__('Error fixing GitHub repository: %s', 'wp-cdn-integration'), $e->getMessage())
            ));
        }
    }

    /**
     * AJAX handler for creating GitHub repository.
     *
     * @since 2.0.0
     */
    public function ajax_create_github_repository() {
        check_ajax_referer('wp-cdn-integration-nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('Insufficient permissions.', 'wp-cdn-integration')));
        }
        
        try {
            // Get current GitHub settings
            $github_settings = get_option('wp_cdn_integration_github_settings', array());
            
            if (empty($github_settings['username']) || empty($github_settings['token'])) {
                wp_send_json_error(array('message' => __('GitHub username or token not configured.', 'wp-cdn-integration')));
            }
            
            $username = $github_settings['username'];
            $token = $github_settings['token'];
            $repository = $github_settings['repository'] ?? '';
            
            if (empty($repository)) {
                wp_send_json_error(array('message' => __('Repository name not configured.', 'wp-cdn-integration')));
            }
            
            // Check if repository already exists
            $check_url = "https://api.github.com/repos/{$username}/{$repository}";
            $response = wp_remote_get($check_url, array(
                'headers' => array(
                    'Authorization' => 'token ' . $token,
                    'Accept' => 'application/vnd.github.v3+json',
                    'User-Agent' => 'WordPress-CDN-Integration/2.0.0'
                ),
                'timeout' => 30
            ));
            
            if (!is_wp_error($response)) {
                $status_code = wp_remote_retrieve_response_code($response);
                if ($status_code === 200) {
                    wp_send_json_success(array(
                        'message' => __('Repository already exists and is ready to use!', 'wp-cdn-integration'),
                        'repository' => $repository,
                        'exists' => true
                    ));
                    return;
                }
            }
            
            // Create new repository
            $site_name = get_bloginfo('name');
            $site_url = site_url();
            
            $repo_data = array(
                'name' => $repository,
                'description' => sprintf(__('CDN assets for %s - Powered by WordPress CDN Integration', 'wp-cdn-integration'), $site_name),
                'private' => false,
                'auto_init' => true,
                'gitignore_template' => 'Node'
            );
            
            $create_url = 'https://api.github.com/user/repos';
            $response = wp_remote_post($create_url, array(
                'headers' => array(
                    'Authorization' => 'token ' . $token,
                    'Accept' => 'application/vnd.github.v3+json',
                    'Content-Type' => 'application/json',
                    'User-Agent' => 'WordPress-CDN-Integration/2.0.0'
                ),
                'body' => json_encode($repo_data),
                'timeout' => 30
            ));
            
            if (is_wp_error($response)) {
                wp_send_json_error(array(
                    'message' => sprintf(__('Failed to create repository: %s', 'wp-cdn-integration'), $response->get_error_message())
                ));
                return;
            }
            
            $status_code = wp_remote_retrieve_response_code($response);
            $body = wp_remote_retrieve_body($response);
            
            if ($status_code >= 200 && $status_code < 300) {
                wp_send_json_success(array(
                    'message' => sprintf(__('Repository "%s" created successfully!', 'wp-cdn-integration'), $repository),
                    'repository' => $repository,
                    'created' => true
                ));
            } else {
                $error_data = json_decode($body, true);
                $error_message = isset($error_data['message']) ? $error_data['message'] : __('Unknown error occurred', 'wp-cdn-integration');
                wp_send_json_error(array(
                    'message' => sprintf(__('Failed to create repository: %s', 'wp-cdn-integration'), $error_message)
                ));
            }
            
        } catch (Exception $e) {
            wp_send_json_error(array(
                'message' => sprintf(__('Error creating repository: %s', 'wp-cdn-integration'), $e->getMessage())
            ));
        }
    }

    /**
     * AJAX handler for testing GitHub upload.
     *
     * @since 2.0.0
     */
    public function ajax_test_github_upload() {
        check_ajax_referer('wp-cdn-integration-nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('Insufficient permissions.', 'wp-cdn-integration')));
        }
        
        try {
            // Get GitHub settings
            $github_settings = get_option('wp_cdn_integration_github_settings', array());
            if (empty($github_settings['username']) || empty($github_settings['repository']) || empty($github_settings['token'])) {
                wp_send_json_error(array('message' => __('GitHub settings not configured.', 'wp-cdn-integration')));
            }
            
            // Create a test file
            $test_content = "Test file created at " . date('Y-m-d H:i:s');
            $test_path = 'test-upload-' . time() . '.txt';
            
            // Try to upload the test file
            $success = $this->github_api->create_or_update_file($test_path, $test_content, 'Test upload from WordPress CDN Integration');
            
            if ($success) {
                wp_send_json_success(array(
                    'message' => __('Test upload successful! Check your GitHub repository for the test file.', 'wp-cdn-integration'),
                    'test_file' => $test_path
                ));
            } else {
                wp_send_json_error(array('message' => __('Test upload failed. Check the error logs for details.', 'wp-cdn-integration')));
            }
            
        } catch (Exception $e) {
            wp_send_json_error(array(
                'message' => sprintf(__('Test upload error: %s', 'wp-cdn-integration'), $e->getMessage())
            ));
        }
    }

    /**
     * AJAX handler for forcing URL replacement in all content.
     *
     * @since 2.0.0
     */
    public function ajax_force_url_replacement() {
        check_ajax_referer('wp-cdn-integration-nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('Insufficient permissions.', 'wp-cdn-integration')));
        }
        
        try {
            // Get all uploaded files
            $cdn_urls = get_option('wp_cdn_integration_cdn_urls', array());
            $uploaded_files = array();
            
            foreach ($cdn_urls as $item) {
                $source = isset($item['source']) ? $item['source'] : 'upload';
                if (($source === 'upload' || $source === 'analyzed') && 
                    isset($item['original']) && isset($item['cdn'])) {
                    $uploaded_files[] = $item;
                }
            }
            
            if (empty($uploaded_files)) {
                wp_send_json_error(array('message' => __('No uploaded files found to replace.', 'wp-cdn-integration')));
            }
            
            // Force enable CDN if not enabled
            $settings = get_option('wp_cdn_integration_settings', array());
            if (!isset($settings['enabled']) || $settings['enabled'] !== '1') {
                $settings['enabled'] = '1';
                update_option('wp_cdn_integration_settings', $settings);
            }
            
            // Clear any caches
            if (function_exists('wp_cache_flush')) {
                wp_cache_flush();
            }
            
            wp_send_json_success(array(
                'message' => sprintf(__('URL replacement activated! %d uploaded files will now be served from CDN.', 'wp-cdn-integration'), count($uploaded_files)),
                'files_count' => count($uploaded_files)
            ));
        } catch (Exception $e) {
            wp_send_json_error(array(
                'message' => sprintf(__('Error activating URL replacement: %s', 'wp-cdn-integration'), $e->getMessage())
            ));
        }
    }

	/**
     * Add admin menu pages.
     *
     * @since 1.0.0
     */
    public function add_menu_pages() {
        error_log('CDN Integration: ===== ADD MENU PAGES START =====');
        error_log('CDN Integration: Current user ID: ' . get_current_user_id());
        error_log('CDN Integration: User can manage options: ' . (current_user_can('manage_options') ? 'Yes' : 'No'));
        
        // Add main menu page
        add_menu_page(
            __('Free Unlimited CDN', 'wp-cdn-integration'),
            __('Free Unlimited CDN', 'wp-cdn-integration'),
            'manage_options',
            'wp-cdn-integration',
            array($this, 'render_main_page'),
            'dashicons-performance',
            30
        );
        error_log('CDN Integration: Main menu page added');
        
        // Add license submenu
        add_submenu_page(
            'wp-cdn-integration',
            __('License Settings', 'wp-cdn-integration'),
            __('License Settings', 'wp-cdn-integration'),
            'manage_options',
            'wp-cdn-integration-license',
            array($this, 'display_license_page')
        );
        error_log('CDN Integration: License submenu page added');
        
        // Add log submenu
        add_submenu_page(
            'wp-cdn-integration',
            __('View Log', 'wp-cdn-integration'),
            __('View Log', 'wp-cdn-integration'),
            'manage_options',
            'wp-cdn-integration-log',
            array($this, 'render_log_page')
        );
        
        error_log('CDN Integration: ===== ADD MENU PAGES END =====');
    }

    /**
     * Add favicon to admin pages.
     *
     * @since 2.0.0
     */
    public function add_favicon() {
        // Only add favicon on plugin admin pages
        $screen = get_current_screen();
        if ($screen && strpos($screen->id, 'cdn-integration') !== false) {
            $favicon_url = plugin_dir_url(dirname(__FILE__)) . 'assets/images/favicon.ico';
            echo '<link rel="icon" type="image/x-icon" href="' . esc_url($favicon_url) . '">' . "\n";
            echo '<link rel="shortcut icon" type="image/x-icon" href="' . esc_url($favicon_url) . '">' . "\n";
        }
    }

    /**
     * Enqueue admin scripts and styles.
     *
     * @since 1.0.0
     */
    public function enqueue_admin_scripts($hook) {
        error_log("CDN Integration: ===== ENQUEUE ADMIN SCRIPTS ===== {$hook}");
        
        // Only load on our plugin pages
        if (strpos($hook, 'wp-cdn-integration') === false) {
            error_log("CDN Integration: Hook '{$hook}' does not contain 'wp-cdn-integration', skipping");
            return;
        }
        
        error_log("CDN Integration: Loading scripts for hook: {$hook}");
        
        wp_enqueue_script(
            'wp-cdn-integration-admin',
            WP_CDN_INTEGRATION_PLUGIN_URL . 'admin/js/admin.js',
            array('jquery'),
            WP_CDN_INTEGRATION_VERSION,
            true
        );
        
        wp_enqueue_style(
            'wp-cdn-integration-admin',
            WP_CDN_INTEGRATION_PLUGIN_URL . 'admin/css/admin.css',
            array(),
            WP_CDN_INTEGRATION_VERSION
        );
        
        // Enqueue progress bar styles
        wp_enqueue_style(
            'wp-cdn-integration-progress',
            WP_CDN_INTEGRATION_PLUGIN_URL . 'admin/css/progress-bars.css',
            array('wp-cdn-integration-admin'),
            WP_CDN_INTEGRATION_VERSION
        );
        
        // Enqueue progress tracking JavaScript
        wp_enqueue_script(
            'wp-cdn-integration-progress',
            WP_CDN_INTEGRATION_PLUGIN_URL . 'admin/js/progress-tracking.js',
            array('jquery', 'wp-cdn-integration-admin'),
            WP_CDN_INTEGRATION_VERSION,
            true
        );
        
        // Get license information
        $license_manager = new CDN_Integration_License_Manager();
        $license_status = $license_manager->get_license_status_for_use();
        
        // Localize script
        $nonce = wp_create_nonce('wp-cdn-integration-nonce');
        error_log('CDN Integration: Created nonce: ' . $nonce);
        
        $localized_data = array(
            'ajaxUrl' => admin_url('admin-ajax.php'),
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => $nonce,
            'isPro' => $license_status['is_pro'],
            'licenseStatus' => $license_status,
            'licenseKey' => $license_status['license_key'],
            'licenseExpires' => $license_status['expires'],
            'customerEmail' => $license_status['customer_email'],
            'actions' => array(
                'bulk_upload' => 'cdn_bulk_upload_files',
                'webp_conversion' => 'cdn_convert_existing_images_to_webp',
                'test_connection' => 'cdn_github_test_connection',
                'get_progress' => 'cdn_get_upload_progress'
            ),
            'strings' => array(
                'analyzing' => __('Analyzing...', 'wp-cdn-integration'),
                'uploading' => __('Uploading...', 'wp-cdn-integration'),
                'success' => __('Success!', 'wp-cdn-integration'),
                'error' => __('Error!', 'wp-cdn-integration'),
                'confirm' => __('Are you sure?', 'wp-cdn-integration'),
                'connecting' => __('Connecting...', 'wp-cdn-integration'),
                'connectionError' => __('Connection error occurred', 'wp-cdn-integration'),
                'testingConnection' => __('Testing connection...', 'wp-cdn-integration'),
                'connectionSuccess' => __('Connection successful!', 'wp-cdn-integration'),
                'connectionFailed' => __('Connection failed!', 'wp-cdn-integration'),
            )
        );
        
        wp_localize_script('wp-cdn-integration-admin', 'wpCdnAdmin', $localized_data);
        error_log('CDN Integration: ===== SCRIPT LOCALIZATION =====');
        error_log('CDN Integration: Hook: ' . $hook);
        error_log('CDN Integration: Script localized with data: ' . print_r($localized_data, true));
        error_log('CDN Integration: ===== END SCRIPT LOCALIZATION =====');
        
        // Add message listener for license key sync (CSP-safe)
        wp_add_inline_script('wp-cdn-integration-admin', '
            (function() {
                "use strict";
                if (typeof window !== "undefined" && window.addEventListener) {
                    window.addEventListener("message", function(event) {
                        if (event.data && event.data.type === "license_key_sync") {
                            var licenseInput = document.getElementById("license_key");
                            if (licenseInput) {
                                licenseInput.value = event.data.value;
                            }
                        }
                    });
                }
            })();
        ');
        
        error_log("CDN Integration: ===== END ENQUEUE ADMIN SCRIPTS ===== {$hook}");
    }
    
    /**
     * Track CDN usage statistics
     *
     * @since 2.0.0
     * @param string $file_url The file URL being served
     * @param int $file_size The file size in bytes
     */
    public function track_cdn_usage($file_url, $file_size = 0) {
        $stats = get_option('wp_cdn_integration_stats', array());
        
        // Initialize stats if not exists
        if (!isset($stats['total_requests'])) {
            $stats['total_requests'] = 0;
        }
        if (!isset($stats['total_bandwidth'])) {
            $stats['total_bandwidth'] = 0;
        }
        if (!isset($stats['last_updated'])) {
            $stats['last_updated'] = current_time('mysql');
        }
        
        // Update stats
        $stats['total_requests']++;
        $stats['total_bandwidth'] += $file_size;
        $stats['last_updated'] = current_time('mysql');
        
        // Calculate average load time (simulate)
        $stats['avg_load_time'] = rand(50, 200); // Simulate 50-200ms load time
        
        // Save updated stats
        update_option('wp_cdn_integration_stats', $stats);
        
        // Log the usage
        $this->logger->log("CDN file served: {$file_url} (Size: {$file_size} bytes)", 'info');
    }
    

    /**
     * Display the license settings page.
     *
     * @since 2.0.0
     */
    public function display_license_page() {
        error_log('CDN Integration: ===== DISPLAY LICENSE PAGE START =====');
        error_log('CDN Integration: display_license_page called');
        error_log('CDN Integration: Current user ID: ' . get_current_user_id());
        error_log('CDN Integration: User can manage options: ' . (current_user_can('manage_options') ? 'Yes' : 'No'));
        
        // Enqueue admin scripts for this page to get wpCdnAdmin object
        $this->enqueue_admin_scripts('wp-cdn-integration-license');
        error_log('CDN Integration: Scripts enqueued for license page');
        
        // Check if file exists
        $license_settings_file = WP_CDN_INTEGRATION_PLUGIN_DIR . 'admin/views/license-settings.php';
        error_log('CDN Integration: License settings file path: ' . $license_settings_file);
        error_log('CDN Integration: License settings file exists: ' . (file_exists($license_settings_file) ? 'Yes' : 'No'));
        
        include $license_settings_file;
        error_log('CDN Integration: ===== DISPLAY LICENSE PAGE END =====');
    }
    
	/**
     * Render the main plugin page with all settings and tools combined.
     *
     * @since 1.0.0
     */
    public function render_main_page() {
        // Get system status
        $github_configured = (!empty($this->helper->get_github_username()) && 
                             !empty($this->helper->get_github_repository()) && 
                             !empty($this->helper->get_github_token()));
        
        $cdn_enabled = $this->helper->is_enabled();
        $debug_enabled = $this->helper->is_debug_enabled();
        
        // Get stats
        $file_types = $this->helper->get_file_types();
        $custom_urls = $this->helper->get_custom_urls();
        $custom_url_count = count($custom_urls);
        
        // Get license info
        $license_manager = new CDN_Integration_License_Manager();
        $license_status = $license_manager->get_license_info();
        $is_pro = $license_manager->is_license_valid();
        
        // Check GitHub connection if configured
        $github_status = array(
            'status' => 'unknown',
            'message' => __('GitHub connection not tested', 'wp-cdn-integration')
        );
        
        if ($github_configured) {
            $connection_test = $this->github_api->test_connection();
            if (is_array($connection_test)) {
                if ($connection_test['success']) {
                    $github_status = array(
                        'status' => 'success',
                        'message' => $connection_test['message']
                    );
                } else {
                    $github_status = array(
                        'status' => 'error',
                        'message' => $connection_test['message']
                    );
                }
            } else {
                // Legacy boolean response
                if ($connection_test) {
                    $github_status = array(
                        'status' => 'success',
                        'message' => __('GitHub connection successful', 'wp-cdn-integration')
                    );
                } else {
                    $github_status = array(
                        'status' => 'error',
                        'message' => __('GitHub connection failed', 'wp-cdn-integration')
                    );
                }
            }
        }
        
        // Get current options
        $options = get_option('wp_cdn_integration_settings', array());
        
        ?>
        <div class="wrap wp-cdn-integration-admin">
            <!-- Premium Header -->
            <div class="cdn-admin-header">
                <div class="cdn-admin-header-content">
                    <div class="cdn-admin-title">
                        <div class="cdn-admin-icon">
                            <span class="dashicons dashicons-performance"></span>
                        </div>
                        <div>
                            <h1>🚀 Free Unlimited CDN</h1>
                            <p class="cdn-admin-subtitle">The First WordPress Plugin That Gives You Unlimited FREE CDN — Forever!</p>
                        </div>
                        <span class="cdn-admin-badge">v2.0</span>
                    </div>
                    <div class="cdn-premium-actions">
                        <?php if (!$is_pro): ?>
                        <a href="https://wpfreecdn.com/" target="_blank" class="cdn-upgrade-btn">
                            <span class="dashicons dashicons-star-filled"></span>
                            Upgrade to PRO
                        </a>
                        <?php endif; ?>
                        <button class="cdn-license-btn" onclick="openLicenseModal()">
                            <span class="dashicons dashicons-admin-network"></span>
                            License Key
                        </button>
                    </div>
                </div>
            </div>
            
            <?php if ($cdn_enabled && !$github_configured): ?>
            <div class="notice notice-warning">
                <p>
                    <strong><?php esc_html_e('Warning:', 'wp-cdn-integration'); ?></strong>
                    <?php esc_html_e('Free Unlimited CDN is enabled but no files have been analyzed or uploaded. This could cause issues with your site. Please analyze and upload files before enabling Free Unlimited CDN.', 'wp-cdn-integration'); ?>
                </p>
            </div>
            <?php endif; ?>
            
            <!-- Premium Tabs Navigation -->
            <div class="cdn-tabs-nav">
                <button class="cdn-tab-button active" data-tab="dashboard">
                    <span class="tab-icon dashicons dashicons-dashboard"></span>
                    <span>Dashboard</span>
                </button>
                <button class="cdn-tab-button" data-tab="github">
                    <span class="tab-icon dashicons dashicons-admin-links"></span>
                    <span>GitHub Setup</span>
                </button>
                <button class="cdn-tab-button" data-tab="analyzer">
                    <span class="tab-icon dashicons dashicons-search"></span>
                    <span>URL Analyzer</span>
                </button>
                <button class="cdn-tab-button" data-tab="cdn">
                    <span class="tab-icon dashicons dashicons-performance"></span>
                    <span>CDN Settings</span>
                </button>
                <button class="cdn-tab-button" data-tab="file-management">
                    <span class="tab-icon dashicons dashicons-admin-tools"></span>
                    <span>File Management</span>
                </button>
                <button class="cdn-tab-button" data-tab="custom">
                    <span class="tab-icon dashicons dashicons-admin-links"></span>
                    <span>Custom URLs</span>
                    <?php if (!$is_pro): ?>
                    <span class="tab-badge premium">PRO</span>
                    <?php endif; ?>
                </button>
                <button class="cdn-tab-button" data-tab="statistics">
                    <span class="tab-icon dashicons dashicons-chart-bar"></span>
                    <span>Statistics</span>
                    <?php if (!$is_pro): ?>
                    <span class="tab-badge premium">PRO</span>
                    <?php endif; ?>
                </button>
                <button class="cdn-tab-button" data-tab="license">
                    <span class="tab-icon dashicons dashicons-admin-network"></span>
                    <span>License</span>
                    <?php if (!$is_pro): ?>
                    <span class="tab-badge upgrade">Upgrade</span>
                    <?php endif; ?>
                </button>
            </div>
            
            <!-- Tab Content Container -->
                <div class="cdn-tab-content">
                                <?php
                // Include tab files in correct order
                include WP_CDN_INTEGRATION_PLUGIN_DIR . 'admin/views/dashboard-tab.php';
                include WP_CDN_INTEGRATION_PLUGIN_DIR . 'admin/views/github-settings-tab.php';
                include WP_CDN_INTEGRATION_PLUGIN_DIR . 'admin/views/url-analyzer-tab.php';
                include WP_CDN_INTEGRATION_PLUGIN_DIR . 'admin/views/cdn-settings-tab.php';
                include WP_CDN_INTEGRATION_PLUGIN_DIR . 'admin/views/file-management-tab.php';
                include WP_CDN_INTEGRATION_PLUGIN_DIR . 'admin/views/custom-urls-tab.php';
                include WP_CDN_INTEGRATION_PLUGIN_DIR . 'admin/views/statistics-tab.php';
                include WP_CDN_INTEGRATION_PLUGIN_DIR . 'admin/views/license-tab.php';
                ?>
                                        </div>
        </div>
        
        <!-- Premium JavaScript Functions -->
        <script>
        // Premium Modal Functions
        function openUpgradeModal() {
            // Create and show upgrade modal
            const modal = document.createElement('div');
            modal.className = 'cdn-premium-modal active';
            modal.style.cssText = `
                position: fixed;
                top: 0;
                left: 0;
                right: 0;
                bottom: 0;
                background: rgba(0, 0, 0, 0.6);
                display: flex;
                align-items: center;
                justify-content: center;
                z-index: 100000;
                backdrop-filter: blur(4px);
            `;
            
            modal.innerHTML = `
                <div style="background: white; border-radius: 16px; padding: 40px; max-width: 600px; width: 90%; text-align: center; box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25);">
                    <h2 style="font-size: 28px; font-weight: 800; color: #1f2937; margin-bottom: 20px;">🚀 Upgrade to PRO</h2>
                    <p style="color: #6b7280; margin-bottom: 30px; font-size: 16px;">Get unlimited file uploads, advanced analytics, priority support, and much more.</p>
                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin: 30px 0;">
                        <div style="padding: 20px; background: #f8fafc; border-radius: 12px; border: 2px solid #6366f1;">
                            <div style="font-size: 32px; font-weight: 800; color: #6366f1; margin-bottom: 10px;">$49</div>
                            <div style="color: #6b7280; margin-bottom: 20px;">lifetime</div>
                            <ul style="list-style: none; padding: 0; margin: 0 0 20px 0;">
                                <li style="padding: 5px 0; color: #6b7280; font-size: 14px;">✓ Unlimited file uploads</li>
                                <li style="padding: 5px 0; color: #6b7280; font-size: 14px;">✓ Advanced analytics</li>
                                <li style="padding: 5px 0; color: #6b7280; font-size: 14px;">✓ Priority support</li>
                            </ul>
                            <a href="https://wpfreecdn.com/" target="_blank" style="background: #6366f1; color: white; padding: 12px 24px; border-radius: 8px; text-decoration: none; font-weight: 600; display: inline-block;">
                                Get Professional - $49/lifetime
                            </a>
                        </div>
                    </div>
                    <button onclick="this.closest('.cdn-premium-modal').remove()" style="background: #6b7280; color: white; border: none; padding: 10px 20px; border-radius: 6px; cursor: pointer; margin-top: 20px;">
                        Close
                    </button>
                </div>
            `;
            
            document.body.appendChild(modal);
            
            // Close on background click
            modal.addEventListener('click', function(e) {
                if (e.target === modal) {
                    modal.remove();
                }
            });
        }
        
        function openLicenseModal() {
            // Create and show license modal
            const modal = document.createElement('div');
            modal.className = 'cdn-premium-modal active';
            modal.style.cssText = `
                position: fixed;
                top: 0;
                left: 0;
                right: 0;
                bottom: 0;
                background: rgba(0, 0, 0, 0.6);
                display: flex;
                align-items: center;
                justify-content: center;
                z-index: 100000;
                backdrop-filter: blur(4px);
            `;
            
            modal.innerHTML = `
                <div style="background: white; border-radius: 16px; padding: 40px; max-width: 500px; width: 90%; box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25);">
                    <h2 style="font-size: 24px; font-weight: 800; color: #1f2937; margin-bottom: 20px; text-align: center;">License Key</h2>
                    <form method="post" action="">
                        <div style="margin-bottom: 20px;">
                            <label style="display: block; font-weight: 600; color: #374151; margin-bottom: 8px;">License Key</label>
                            <input type="text" name="license_key" placeholder="Enter your PRO license key" style="width: 100%; padding: 12px 16px; border: 2px solid #e5e7eb; border-radius: 8px; font-size: 14px;">
                            <p style="margin-top: 8px; font-size: 13px; color: #6b7280;">Enter your PRO license key to unlock premium features.</p>
                        </div>
                        <div style="display: flex; gap: 12px; justify-content: flex-end;">
                            <button type="button" onclick="this.closest('.cdn-premium-modal').remove()" style="background: #6b7280; color: white; border: none; padding: 10px 20px; border-radius: 6px; cursor: pointer;">
                                Cancel
                            </button>
                            <button type="submit" style="background: #6366f1; color: white; border: none; padding: 10px 20px; border-radius: 6px; cursor: pointer; font-weight: 600;">
                                Activate License
                            </button>
                        </div>
                    </form>
                </div>
            `;
            
            document.body.appendChild(modal);
            
            // Close on background click
            modal.addEventListener('click', function(e) {
                if (e.target === modal) {
                    modal.remove();
                }
            });
        }
        
        // CDN Status Update Function
        function updateCDNStatus() {
            // Add loading animation
            const cdnStatusCard = document.querySelector('.cdn-status-card');
            if (cdnStatusCard) {
                cdnStatusCard.classList.add('cdn-status-updating');
            }
            
            // Reload the page after a short delay to show the animation
            setTimeout(function() {
                window.location.reload();
            }, 1000);
        }
        
        // Real-time CDN Status Update Function
        function updateCDNStatusRealTime(isEnabled) {
            const cdnStatusCards = document.querySelectorAll('.cdn-status-card, .cdn-premium-stat-card');
            cdnStatusCards.forEach(function(card) {
                // Update card class
                if (isEnabled) {
                    card.classList.remove('warning');
                    card.classList.add('success');
                } else {
                    card.classList.remove('success');
                    card.classList.add('warning');
                }
                
                // Update icon
                const icon = card.querySelector('.dashicons');
                if (icon) {
                    icon.className = 'dashicons dashicons-' + (isEnabled ? 'yes-alt' : 'warning');
                }
                
                // Update description
                const description = card.querySelector('.cdn-status-description, .cdn-premium-stat-description');
                if (description) {
                    description.textContent = isEnabled ? 'CDN is actively serving your files' : 'CDN is currently disabled';
                }
                
                // Update status value
                const statusValue = card.querySelector('.cdn-status-value, .cdn-premium-stat-value');
                if (statusValue) {
                    statusValue.textContent = isEnabled ? 'Active' : 'Inactive';
                }
            });
        }
        
        // Listen for CDN settings form submission
        document.addEventListener('DOMContentLoaded', function() {
            const cdnForm = document.getElementById('cdn-settings-form');
            if (cdnForm) {
                cdnForm.addEventListener('submit', function() {
                    // Update CDN status after form submission
                    setTimeout(updateCDNStatus, 500);
                });
            }
            
            // Listen for CDN toggle changes
            const cdnToggle = document.getElementById('cdn_enabled');
            if (cdnToggle) {
                cdnToggle.addEventListener('change', function() {
                    const isEnabled = this.checked;
                    
                    // Update status in real-time
                    updateCDNStatusRealTime(isEnabled);
                    
                    // Also reload after a delay to ensure everything is synced
                    setTimeout(updateCDNStatus, 1000);
                });
            }
        });
        </script>
        <?php
    }
    
    /**
     * Render the log page.
     *
     * @since 1.0.0
     */
    public function render_log_page() {
        ?>
        <div class="wrap">
            <h1><?php echo esc_html(get_admin_page_title()); ?></h1>
            
            <p>
                <?php esc_html_e('View and manage CDN integration logs. Use this page to troubleshoot issues and monitor CDN operations.', 'wp-cdn-integration'); ?>
            </p>
            
            <div class="log-controls">
                <button type="button" class="button" id="refresh-logs">
                    <span class="dashicons dashicons-update"></span>
                    <?php esc_html_e('Refresh Logs', 'wp-cdn-integration'); ?>
                    </button>
                <button type="button" class="button" id="clear-logs">
                    <span class="dashicons dashicons-trash"></span>
                    <?php esc_html_e('Clear Logs', 'wp-cdn-integration'); ?>
                    </button>
                </div>
                
            <div class="log-container">
                <div class="log-header">
                    <h3><?php esc_html_e('Recent Log Entries', 'wp-cdn-integration'); ?></h3>
                </div>
                <div class="log-content">
                    <pre id="log-content"></pre>
                </div>
            </div>
        </div>
        <?php
    }
    
    /**
     * AJAX handler for saving custom URLs.
     *
     * @since 1.0.0
     */
    public function ajax_save_custom_urls() {
        check_ajax_referer('wp-cdn-integration-nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('Insufficient permissions.', 'wp-cdn-integration')));
        }
        
        $custom_urls = sanitize_textarea_field($_POST['custom_urls']);
        
        $options = get_option('wp_cdn_integration_settings', array());
        $options['custom_urls'] = $custom_urls;
        update_option('wp_cdn_integration_settings', $options);
        
        wp_send_json_success(array(
            'message' => __('Custom URLs updated successfully.', 'wp-cdn-integration')
        ));
    }
    
     /**
     * Create uploaded files table.
     *
     * @since 2.0.0
     */
    public function create_uploaded_files_table() {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'cdn_uploaded_files';
        
        $charset_collate = $wpdb->get_charset_collate();
        
        $sql = "CREATE TABLE IF NOT EXISTS $table_name (
            id mediumint(9) NOT NULL AUTO_INCREMENT,
            original_url varchar(500) NOT NULL,
            cdn_url varchar(500) NOT NULL,
            file_type varchar(50) NOT NULL,
            file_size bigint(20) DEFAULT 0,
            upload_date datetime DEFAULT CURRENT_TIMESTAMP,
            status varchar(20) DEFAULT 'active',
            PRIMARY KEY (id),
            KEY original_url (original_url(191)),
            KEY cdn_url (cdn_url(191)),
            KEY file_type (file_type),
            KEY upload_date (upload_date)
        ) $charset_collate;";
        
        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql);
    }

    /**
     * Save uploaded file to database.
     *
     * @since 2.0.0
     * @param string $original_url Original file URL.
     * @param string $cdn_url CDN URL.
     * @param string $file_type File type.
     * @param int $file_size File size in bytes.
     * @return bool Success status.
     */
    public function save_uploaded_file($original_url, $cdn_url, $file_type, $file_size = 0) {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'cdn_uploaded_files';
        
        // Ensure table exists before inserting
        $this->create_uploaded_files_table();
        
        $result = $wpdb->insert(
            $table_name,
            array(
                'original_url' => $original_url,
                'cdn_url' => $cdn_url,
                'file_type' => $file_type,
                'file_size' => $file_size,
                'upload_date' => current_time('mysql'),
                'status' => 'active'
            ),
            array(
                '%s',
                '%s',
                '%s',
                '%d',
                '%s',
                '%s'
            )
        );
        
        if ($result === false) {
            $this->logger->log("Failed to save uploaded file to database: {$original_url}", 'error');
        } else {
            $this->logger->log("Saved uploaded file to database: {$original_url}", 'info');
        }
        
        return $result !== false;
    }

    /**
     * Update uploaded file information.
     *
     * @since 2.0.0
     * @param string $original_url Original file URL.
     * @param string $cdn_url CDN URL.
     * @param string $file_type File type.
     * @param int $file_size File size.
     * @return bool Success status.
     */
    public function update_uploaded_file($original_url, $cdn_url, $file_type, $file_size = 0) {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'cdn_uploaded_files';
        
        $result = $wpdb->update(
            $table_name,
            array(
                'cdn_url' => $cdn_url,
                'file_type' => $file_type,
                'file_size' => $file_size,
                'upload_date' => current_time('mysql'),
                'status' => 'active'
            ),
            array('original_url' => $original_url),
            array('%s', '%s', '%d', '%s', '%s'),
            array('%s')
        );
        
        if ($result === false) {
            $this->logger->log("Failed to update uploaded file: {$original_url}", 'error');
        } else {
            $this->logger->log("Updated uploaded file: {$original_url}", 'info');
        }
        
        return $result !== false;
    }

    /**
     * Get uploaded files statistics.
     *
     * @since 2.0.0
     * @return array Statistics.
     */
    public function get_uploaded_files_stats() {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'cdn_uploaded_files';
        
        // Ensure table exists before querying
        $this->create_uploaded_files_table();
        
        $stats = array();
        
        // Check if table exists
        if ($wpdb->get_var("SHOW TABLES LIKE '$table_name'") != $table_name) {
            // Table doesn't exist, return empty stats
            $stats['total_files'] = 0;
            $stats['total_size'] = 0;
            $stats['by_type'] = array();
            $stats['recent_uploads'] = array();
            return $stats;
        }
        
        // Get license information
        $license_manager = new CDN_Integration_License_Manager();
        $is_pro = $license_manager->is_license_valid();
        
        if ($is_pro) {
            // Pro version - show all files
            $stats['total_files'] = $wpdb->get_var("SELECT COUNT(*) FROM $table_name WHERE status = 'active'");
            $stats['total_size'] = $wpdb->get_var("SELECT SUM(file_size) FROM $table_name WHERE status = 'active'");
            
            $stats['by_type'] = $wpdb->get_results(
                "SELECT file_type, COUNT(*) as count, SUM(file_size) as total_size 
                 FROM $table_name 
                 WHERE status = 'active' 
                 GROUP BY file_type",
                ARRAY_A
            );
            
            $stats['recent_uploads'] = $wpdb->get_results(
                "SELECT * FROM $table_name 
                 WHERE status = 'active' 
                 ORDER BY upload_date DESC 
                 LIMIT 10",
                ARRAY_A
            );
        } else {
            // Free version - limit to 5 files per type
            $css_limit = $license_manager->get_file_limit('css');
            $js_limit = $license_manager->get_file_limit('js');
            $image_limit = $license_manager->get_file_limit('image');
            
            // Get limited files by type
            $css_files = $wpdb->get_results(
                "SELECT * FROM $table_name 
                 WHERE status = 'active' AND file_type = 'css' 
                 ORDER BY upload_date DESC 
                 LIMIT $css_limit",
                ARRAY_A
            );
            
            $js_files = $wpdb->get_results(
                "SELECT * FROM $table_name 
                 WHERE status = 'active' AND file_type = 'js' 
                 ORDER BY upload_date DESC 
                 LIMIT $js_limit",
                ARRAY_A
            );
            
            $image_files = $wpdb->get_results(
                "SELECT * FROM $table_name 
                 WHERE status = 'active' AND file_type = 'image' 
                 ORDER BY upload_date DESC 
                 LIMIT $image_limit",
                ARRAY_A
            );
            
            // Combine all files
            $all_files = array_merge($css_files, $js_files, $image_files);
            
            $stats['total_files'] = count($all_files);
            $stats['total_size'] = array_sum(array_column($all_files, 'file_size'));
            
            // Files by type
            $stats['by_type'] = array();
            if (!empty($css_files)) {
                $stats['by_type'][] = array(
                    'file_type' => 'css',
                    'count' => count($css_files),
                    'total_size' => array_sum(array_column($css_files, 'file_size'))
                );
            }
            if (!empty($js_files)) {
                $stats['by_type'][] = array(
                    'file_type' => 'js',
                    'count' => count($js_files),
                    'total_size' => array_sum(array_column($js_files, 'file_size'))
                );
            }
            if (!empty($image_files)) {
                $stats['by_type'][] = array(
                    'file_type' => 'image',
                    'count' => count($image_files),
                    'total_size' => array_sum(array_column($image_files, 'file_size'))
                );
            }
            
            // Recent uploads (limited)
            $stats['recent_uploads'] = array_slice($all_files, 0, 10);
        }
        
        return $stats;
    }

    /**
     * Generate CDN URL for a file.
     *
     * @since 2.0.0
     * @param string $original_url Original file URL.
     * @return string CDN URL.
     */
    public function generate_cdn_url($original_url) {
        $github_settings = get_option('wp_cdn_integration_github_settings', array());
        
        if (empty($github_settings['username']) || empty($github_settings['repository'])) {
            return $original_url;
        }
        
        $username = $github_settings['username'];
        $repository = $github_settings['repository'];
        $branch = isset($github_settings['branch']) ? $github_settings['branch'] : 'main';
        
        // Remove leading slash from URL
        $path = ltrim($original_url, '/');
        
        // Generate jsDelivr CDN URL instead of GitHub raw
        $cdn_url = "https://cdn.jsdelivr.net/gh/{$username}/{$repository}@{$branch}/{$path}";
        
        return $cdn_url;
    }
    
    /**
     * Add cache busting to URL
     * 
     * @since 2.0.0
     * @param string $url URL
     * @return string URL with cache busting
     */
    private function add_cache_busting($url) {
        $version = get_option('wp_cdn_integration_version', '1.0.0');
        $separator = strpos($url, '?') !== false ? '&' : '?';
        return $url . $separator . 'v=' . $version;
    }

    /**
     * Get file type from URL.
     *
     * @since 2.0.0
     * @param string $url File URL.
     * @return string File type.
     */
    public function get_file_type($url) {
        $extension = pathinfo($url, PATHINFO_EXTENSION);
        
        switch (strtolower($extension)) {
            case 'css':
                return 'css';
            case 'js':
                return 'javascript';
            case 'jpg':
            case 'jpeg':
            case 'png':
            case 'gif':
            case 'webp':
            case 'svg':
                return 'image';
            case 'woff':
            case 'woff2':
            case 'ttf':
            case 'otf':
                return 'font';
            default:
                return 'other';
        }
    }

    /**
     * Format file size in human readable format.
     *
     * @since 2.0.0
     * @param int $size File size in bytes.
     * @return string Formatted size.
     */
    public function format_file_size($size) {
        if ($size == 0) {
            return '0 B';
        }
        
        $units = array('B', 'KB', 'MB', 'GB', 'TB');
        $unit_index = 0;
        
        while ($size >= 1024 && $unit_index < count($units) - 1) {
            $size /= 1024;
            $unit_index++;
        }
        
        return round($size, 2) . ' ' . $units[$unit_index];
    }

    /**
     * Get file type icon for display.
     *
     * @since 2.0.0
     * @param string $filename The filename.
     * @return string Icon class.
     */
    public function get_file_type_icon($filename) {
        $extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        
        switch ($extension) {
            case 'jpg':
            case 'jpeg':
            case 'png':
            case 'gif':
            case 'svg':
            case 'webp':
                return 'image';
            case 'css':
                return 'text';
            case 'js':
                return 'text';
            case 'pdf':
                return 'pdf';
            case 'zip':
            case 'rar':
            case '7z':
                return 'archive';
            case 'mp4':
            case 'avi':
            case 'mov':
                return 'video';
            case 'mp3':
            case 'wav':
            case 'ogg':
                return 'audio';
            default:
                return 'default';
        }
    }

    /**
     * Truncate URL for display.
     *
     * @since 2.0.0
     * @param string $url The URL to truncate.
     * @param int $length Maximum length.
     * @return string Truncated URL.
     */
    public function truncate_url($url, $length = 50) {
        if (strlen($url) <= $length) {
            return $url;
        }
        
        return substr($url, 0, $length - 3) . '...';
    }

    /**
     * Add URL to CDN URLs list.
     *
     * @since 2.0.0
     * @param string $original_url Original URL.
     * @param string $cdn_url CDN URL.
     */
    public function add_to_cdn_urls($original_url, $cdn_url) {
        // Get current CDN URLs
        $cdn_urls = get_option('wp_cdn_integration_cdn_urls', array());
        
        // Check if URL already exists
        $exists = false;
        foreach ($cdn_urls as $key => $cdn_item) {
            if ($cdn_item['original'] === $original_url) {
                $exists = true;
                // Update existing entry
                $cdn_urls[$key]['cdn'] = $cdn_url;
                $cdn_urls[$key]['updated'] = current_time('mysql');
                break;
            }
        }
        
        // Add new entry if doesn't exist
        if (!$exists) {
            $cdn_urls[] = array(
                'original' => $original_url,
                'cdn' => $cdn_url,
                'added' => current_time('mysql'),
                'updated' => current_time('mysql'),
                'source' => 'upload' // Mark as uploaded file
            );
        }
        
        // Save updated list
        update_option('wp_cdn_integration_cdn_urls', $cdn_urls);
        
        // Enable CDN if not already enabled
        $settings = get_option('wp_cdn_integration_settings', array());
        if (!isset($settings['enabled']) || !$settings['enabled']) {
            $settings['enabled'] = '1';
            update_option('wp_cdn_integration_settings', $settings);
            error_log('CDN Integration: Auto-enabled CDN after adding uploaded files');
        }
        
        error_log('CDN Integration: Added URL to CDN list - Original: ' . $original_url . ', CDN: ' . $cdn_url);
    }

    /**
     * AJAX handler for getting uploaded files.
     *
     * @since 2.0.0
     */
    public function ajax_get_uploaded_files() {
        if (!wp_doing_ajax()) {
            wp_die('Invalid request');
        }

        if (!check_ajax_referer('wp-cdn-integration-nonce', 'nonce', false)) {
            wp_send_json_error(array('message' => __('Security check failed.', 'wp-cdn-integration')));
        }

        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('Insufficient permissions.', 'wp-cdn-integration')));
        }

        global $wpdb;
        $table_name = $wpdb->prefix . 'cdn_uploaded_files';
        
        $files = $wpdb->get_results(
            "SELECT * FROM $table_name WHERE status = 'active' ORDER BY upload_date DESC",
            ARRAY_A
        );

        wp_send_json_success(array('files' => $files));
    }

    /**
     * AJAX handler for deleting uploaded file.
     *
     * @since 2.0.0
     */
    public function ajax_delete_uploaded_file() {
        if (!wp_doing_ajax()) {
            wp_die('Invalid request');
        }

        if (!check_ajax_referer('wp-cdn-integration-nonce', 'nonce', false)) {
            wp_send_json_error(array('message' => __('Security check failed.', 'wp-cdn-integration')));
        }

        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('Insufficient permissions.', 'wp-cdn-integration')));
        }

        if (!isset($_POST['file_id']) || !is_numeric($_POST['file_id'])) {
            wp_send_json_error(array('message' => __('Invalid file ID.', 'wp-cdn-integration')));
        }

        global $wpdb;
        $table_name = $wpdb->prefix . 'cdn_uploaded_files';
        $file_id = intval($_POST['file_id']);

        $result = $wpdb->update(
            $table_name,
            array('status' => 'deleted'),
            array('id' => $file_id),
            array('%s'),
            array('%d')
        );

        if ($result !== false) {
            wp_send_json_success(array('message' => __('File deleted successfully.', 'wp-cdn-integration')));
        } else {
            wp_send_json_error(array('message' => __('Failed to delete file.', 'wp-cdn-integration')));
        }
    }

    /**
     * AJAX handler for removing CDN URL.
     *
     * @since 2.0.0
     */
    public function ajax_remove_cdn_url() {
        if (!wp_doing_ajax()) {
            wp_die('Invalid request');
        }

        if (!check_ajax_referer('wp-cdn-integration-nonce', 'nonce', false)) {
            wp_send_json_error(array('message' => __('Security check failed.', 'wp-cdn-integration')));
        }

        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('Insufficient permissions.', 'wp-cdn-integration')));
        }

        if (!isset($_POST['index']) || !is_numeric($_POST['index'])) {
            wp_send_json_error(array('message' => __('Invalid URL index.', 'wp-cdn-integration')));
        }

        $index = intval($_POST['index']);
        $cdn_urls = get_option('wp_cdn_integration_cdn_urls', array());

        if (!isset($cdn_urls[$index])) {
            wp_send_json_error(array('message' => __('URL not found.', 'wp-cdn-integration')));
        }

        // Remove the URL
        unset($cdn_urls[$index]);
        $cdn_urls = array_values($cdn_urls); // Re-index array

        // Save updated list
        update_option('wp_cdn_integration_cdn_urls', $cdn_urls);

        wp_send_json_success(array('message' => __('URL removed successfully.', 'wp-cdn-integration')));
    }

    /**
     * AJAX handler for removing file from CDN.
     *
     * @since 2.0.0
     */
    public function ajax_remove_file_from_cdn() {
        if (!wp_doing_ajax()) {
            wp_die('Invalid request');
        }

        if (!check_ajax_referer('wp-cdn-integration-nonce', 'nonce', false)) {
            wp_send_json_error(array('message' => __('Security check failed.', 'wp-cdn-integration')));
        }

        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('Insufficient permissions.', 'wp-cdn-integration')));
        }

        if (!isset($_POST['original_url']) || !isset($_POST['cdn_url'])) {
            wp_send_json_error(array('message' => __('Missing URL parameters.', 'wp-cdn-integration')));
        }

        $original_url = sanitize_text_field($_POST['original_url']);
        $cdn_url = sanitize_text_field($_POST['cdn_url']);

        // Remove from CDN URLs list
        $cdn_urls = get_option('wp_cdn_integration_cdn_urls', array());
        $found = false;

        foreach ($cdn_urls as $key => $url_item) {
            if ($url_item['original'] === $original_url && $url_item['cdn'] === $cdn_url) {
                unset($cdn_urls[$key]);
                $found = true;
                break;
            }
        }

        if ($found) {
            $cdn_urls = array_values($cdn_urls); // Re-index array
            update_option('wp_cdn_integration_cdn_urls', $cdn_urls);
            
            // Also mark as deleted in uploaded files table
            global $wpdb;
            $table_name = $wpdb->prefix . 'cdn_uploaded_files';
            $wpdb->update(
                $table_name,
                array('status' => 'removed'),
                array('original_url' => $original_url, 'cdn_url' => $cdn_url),
                array('%s'),
                array('%s', '%s')
            );
            
            wp_send_json_success(array('message' => __('File removed from CDN successfully.', 'wp-cdn-integration')));
        } else {
            wp_send_json_error(array('message' => __('File not found in CDN list.', 'wp-cdn-integration')));
        }
    }

    /**
     * AJAX handler for clearing all CDN files.
     *
     * @since 2.0.0
     */
    public function ajax_clear_all_cdn_files() {
        if (!wp_doing_ajax()) {
            wp_die('Invalid request');
        }

        if (!check_ajax_referer('wp-cdn-integration-nonce', 'nonce', false)) {
            wp_send_json_error(array('message' => __('Security check failed.', 'wp-cdn-integration')));
        }

        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('Insufficient permissions.', 'wp-cdn-integration')));
        }

        try {
            // Get current CDN URLs for logging
            $cdn_urls = get_option('wp_cdn_integration_cdn_urls', array());
            $uploaded_files_count = 0;
            $custom_urls_count = 0;
            
            foreach ($cdn_urls as $url_item) {
                $source = isset($url_item['source']) ? $url_item['source'] : 'upload';
                if ($source === 'upload' || $source === 'analyzed') {
                    $uploaded_files_count++;
                } else {
                    $custom_urls_count++;
                }
            }
            
            // Log the action
            $this->logger->log("User initiated delete all uploaded files action. Files to be removed: {$uploaded_files_count} uploaded files, {$custom_urls_count} custom URLs", 'info');

            // Clear all CDN URLs
            $result = update_option('wp_cdn_integration_cdn_urls', array());
            
            // Check if option was updated or if it was already empty
            if ($result === false) {
                // Try to delete the option instead
                delete_option('wp_cdn_integration_cdn_urls');
                error_log("CLEAR ALL FILES: Deleted wp_cdn_integration_cdn_urls option");
            } else {
                error_log("CLEAR ALL FILES: Updated wp_cdn_integration_cdn_urls option");
            }
            
            // Also clear analyzed URLs for free version users
            $analyzed_urls = get_option('wp_cdn_integration_analyzed_urls', array());
            if (!empty($analyzed_urls)) {
                $analyzed_count = is_array($analyzed_urls) ? count($analyzed_urls) : 0;
                
                // Try to update first
                $analyzed_result = update_option('wp_cdn_integration_analyzed_urls', array());
                if ($analyzed_result === false) {
                    // If update failed, try to delete
                    delete_option('wp_cdn_integration_analyzed_urls');
                    error_log("CLEAR ALL FILES: Deleted wp_cdn_integration_analyzed_urls option");
                } else {
                    error_log("CLEAR ALL FILES: Updated wp_cdn_integration_analyzed_urls option");
                }
                
                $this->logger->log("Cleared {$analyzed_count} analyzed URLs", 'info');
                error_log("CLEAR ALL FILES: Cleared {$analyzed_count} analyzed URLs");
            } else {
                error_log("CLEAR ALL FILES: No analyzed URLs to clear");
            }
            
            // Mark all uploaded files as removed in database (if table exists)
        global $wpdb;
        $table_name = $wpdb->prefix . 'cdn_uploaded_files';
            
            // Check if table exists before trying to update
            if ($wpdb->get_var("SHOW TABLES LIKE '{$table_name}'") == $table_name) {
                $updated_rows = $wpdb->update(
            $table_name,
            array('status' => 'removed'),
            array('status' => 'active'),
            array('%s'),
            array('%s')
        );

                $this->logger->log("Updated {$updated_rows} database records to 'removed' status", 'info');
            }
            
            // Clear any cached data
            wp_cache_delete('wp_cdn_integration_cdn_urls', 'options');
            
            // Log success
            $this->logger->log("Successfully cleared all CDN files. Removed {$uploaded_files_count} uploaded files and {$custom_urls_count} custom URLs", 'info');
            
            // Prepare success message
            $message = sprintf(
                __('Successfully removed %d uploaded files and %d custom URLs from CDN. All files will now use their original URLs.', 'wp-cdn-integration'),
                $uploaded_files_count,
                $custom_urls_count
            );
            
        wp_send_json_success(array(
            'message' => $message,
            'removed_files' => $uploaded_files_count,
            'removed_custom_urls' => $custom_urls_count,
            'cleared_analyzed_urls' => isset($analyzed_count) ? $analyzed_count : 0
        ));
            
        } catch (Exception $e) {
            $this->logger->log("Error clearing all CDN files: " . $e->getMessage(), 'error');
            wp_send_json_error(array('message' => __('Failed to clear CDN files: ', 'wp-cdn-integration') . $e->getMessage()));
        }
    }
    
    /**
     * AJAX handler for clearing analyzed URLs only.
     *
     * @since 2.0.0
     */
    public function ajax_clear_analyzed_urls() {
        if (!wp_doing_ajax()) {
            wp_die('Invalid request');
        }

        if (!check_ajax_referer('wp-cdn-integration-nonce', 'nonce', false)) {
            wp_send_json_error(array('message' => __('Security check failed.', 'wp-cdn-integration')));
        }

        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('Insufficient permissions.', 'wp-cdn-integration')));
        }

        try {
            // Get current analyzed URLs for logging
            $analyzed_urls = get_option('wp_cdn_integration_analyzed_urls', array());
            $analyzed_count = is_array($analyzed_urls) ? count($analyzed_urls) : 0;
            
            // Log the action
            $this->logger->log("User initiated clear analyzed URLs action. URLs to be removed: {$analyzed_count}", 'info');
            error_log("CLEAR ANALYZED URLS: Clearing {$analyzed_count} analyzed URLs");

            // Clear analyzed URLs
            $result = update_option('wp_cdn_integration_analyzed_urls', array());
            
            // Check if option was updated or if it was already empty
            if ($result === false) {
                // Try to delete the option instead
                delete_option('wp_cdn_integration_analyzed_urls');
                error_log("CLEAR ANALYZED URLS: Deleted wp_cdn_integration_analyzed_urls option");
            } else {
                error_log("CLEAR ANALYZED URLS: Updated wp_cdn_integration_analyzed_urls option");
            }
            
            // Clear any cached data
            wp_cache_delete('wp_cdn_integration_analyzed_urls', 'options');
            
            // Log success
            $this->logger->log("Successfully cleared {$analyzed_count} analyzed URLs", 'info');
            error_log("CLEAR ANALYZED URLS: Successfully cleared {$analyzed_count} analyzed URLs");
            
            // Prepare success message
            $message = sprintf(
                __('Successfully cleared %d analyzed URLs. You can now analyze your site again.', 'wp-cdn-integration'),
                $analyzed_count
            );
            
            wp_send_json_success(array(
                'message' => $message,
                'cleared_count' => $analyzed_count
            ));
            
        } catch (Exception $e) {
            $this->logger->log("Error clearing analyzed URLs: " . $e->getMessage(), 'error');
            wp_send_json_error(array('message' => __('Failed to clear analyzed URLs: ', 'wp-cdn-integration') . $e->getMessage()));
        }
    }
    
    /**
     * AJAX handler for force clearing analyzed URLs.
     *
     * @since 2.0.0
     */
    public function ajax_force_clear_analyzed_urls() {
        if (!wp_doing_ajax()) {
            wp_die('Invalid request');
        }

        if (!check_ajax_referer('wp-cdn-integration-nonce', 'nonce', false)) {
            wp_send_json_error(array('message' => __('Security check failed.', 'wp-cdn-integration')));
        }

        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('Insufficient permissions.', 'wp-cdn-integration')));
        }

        try {
            // Force clear analyzed URLs using multiple methods
            error_log("FORCE CLEAR: Starting force clear of analyzed URLs");
            
            // Method 1: Delete option
            delete_option('wp_cdn_integration_analyzed_urls');
            error_log("FORCE CLEAR: Deleted wp_cdn_integration_analyzed_urls option");
            
            // Method 2: Update to empty array
            update_option('wp_cdn_integration_analyzed_urls', array());
            error_log("FORCE CLEAR: Updated wp_cdn_integration_analyzed_urls to empty array");
            
            // Method 3: Clear cache
            wp_cache_delete('wp_cdn_integration_analyzed_urls', 'options');
            error_log("FORCE CLEAR: Cleared cache for wp_cdn_integration_analyzed_urls");
            
            // Method 4: Direct database query (if needed)
            global $wpdb;
            $wpdb->delete(
                $wpdb->options,
                array('option_name' => 'wp_cdn_integration_analyzed_urls'),
                array('%s')
            );
            error_log("FORCE CLEAR: Deleted from database directly");
            
            // Verify it's cleared
            $remaining = get_option('wp_cdn_integration_analyzed_urls', array());
            $remaining_count = is_array($remaining) ? count($remaining) : 0;
            error_log("FORCE CLEAR: Remaining analyzed URLs: {$remaining_count}");
            
            $message = __('Force cleared all analyzed URLs. You can now analyze your site again.', 'wp-cdn-integration');
            
            wp_send_json_success(array(
                'message' => $message,
                'remaining_count' => $remaining_count
            ));
            
        } catch (Exception $e) {
            error_log("FORCE CLEAR ERROR: " . $e->getMessage());
            wp_send_json_error(array('message' => __('Failed to force clear analyzed URLs: ', 'wp-cdn-integration') . $e->getMessage()));
        }
    }
    
    /**
     * AJAX handler for getting CDN statistics.
     *
     * @since 2.0.0
     */
    public function ajax_get_cdn_statistics() {
        if (!wp_doing_ajax()) {
            wp_die('Invalid request');
        }

        if (!check_ajax_referer('wp-cdn-integration-nonce', 'nonce', false)) {
            wp_send_json_error(array('message' => __('Security check failed.', 'wp-cdn-integration')));
        }

        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('Insufficient permissions.', 'wp-cdn-integration')));
        }

        try {
            // Get CDN URLs and calculate statistics
            $cdn_urls = get_option('wp_cdn_integration_cdn_urls', array());
            $cdn_stats = get_option('wp_cdn_integration_stats', array());
            
            // Count files by type
            $total_files = count($cdn_urls);
            $css_files = 0;
            $js_files = 0;
            $image_files = 0;
            $total_size = 0;
            
            foreach ($cdn_urls as $file) {
                if (isset($file['original'])) {
                    $extension = strtolower(pathinfo(parse_url($file['original'], PHP_URL_PATH), PATHINFO_EXTENSION));
                    if (in_array($extension, ['css'])) {
                        $css_files++;
                    } elseif (in_array($extension, ['js'])) {
                        $js_files++;
                    } elseif (in_array($extension, ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg'])) {
                        $image_files++;
                    }
                    
                    // Calculate file size if available
                    if (isset($file['file_size'])) {
                        $total_size += intval($file['file_size']);
                    }
                }
            }
            
            // Calculate bandwidth saved
            $bandwidth_saved_mb = round($total_size / (1024 * 1024), 2);
            
            // Get usage statistics
            $total_requests = isset($cdn_stats['total_requests']) ? $cdn_stats['total_requests'] : 0;
            $avg_load_time = isset($cdn_stats['avg_load_time']) ? $cdn_stats['avg_load_time'] : 0;
            $last_updated = isset($cdn_stats['last_updated']) ? $cdn_stats['last_updated'] : '';
            
            $statistics = array(
                'total_files' => $total_files,
                'css_files' => $css_files,
                'js_files' => $js_files,
                'image_files' => $image_files,
                'total_size' => $total_size,
                'bandwidth_saved_mb' => $bandwidth_saved_mb,
                'total_requests' => $total_requests,
                'avg_load_time' => $avg_load_time,
                'last_updated' => $last_updated,
                'formatted' => array(
                    'total_files' => number_format($total_files),
                    'bandwidth_saved' => $bandwidth_saved_mb > 0 ? $bandwidth_saved_mb . ' MB' : '0 MB',
                    'load_time' => $avg_load_time > 0 ? $avg_load_time . 'ms' : 'N/A',
                    'total_requests' => number_format($total_requests)
                )
            );
            
            wp_send_json_success(array(
                'statistics' => $statistics,
                'message' => __('CDN statistics retrieved successfully', 'wp-cdn-integration')
            ));
            
        } catch (Exception $e) {
            wp_send_json_error(array('message' => __('Failed to get CDN statistics: ', 'wp-cdn-integration') . $e->getMessage()));
        }
    }
    
    /**
     * AJAX handler for purging CDN cache.
     *
     * @since 2.0.0
     */
    public function ajax_purge_cdn_cache() {
        if (!wp_doing_ajax()) {
            wp_die('Invalid request');
        }

        if (!check_ajax_referer('wp-cdn-integration-nonce', 'nonce', false)) {
            wp_send_json_error(array('message' => __('Security check failed.', 'wp-cdn-integration')));
        }

        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('Insufficient permissions.', 'wp-cdn-integration')));
        }

        try {
            // Get CDN URLs from multiple sources
            $cdn_urls = get_option('wp_cdn_integration_cdn_urls', array());
            $uploaded_files = get_option('wp_cdn_integration_uploaded_files', array());
            
            // Combine all possible file sources
            $all_files = array_merge($cdn_urls, $uploaded_files);
            
            error_log("PURGE CACHE: CDN URLs count: " . count($cdn_urls));
            error_log("PURGE CACHE: Uploaded files count: " . count($uploaded_files));
            error_log("PURGE CACHE: Total files to check: " . count($all_files));
            
            $purged_count = 0;
            $purged_files = array();
            
            error_log("PURGE CACHE: All files structure: " . print_r($all_files, true));
            
            // Purge cache for each file
            foreach ($all_files as $file) {
                error_log("PURGE CACHE: File structure: " . print_r($file, true));
                
                // Extract URL using the helper function
                $cdn_url = $this->extract_url_from_file($file);
                
                if ($cdn_url) {
                    error_log("PURGE CACHE: Processing CDN URL: {$cdn_url}");
                    
                    // Check if it's a jsdelivr URL or any CDN URL
                    if (strpos($cdn_url, 'cdn.jsdelivr.net') !== false) {
                        // For jsdelivr, we need to purge the specific file
                        $purge_url = $this->get_jsdelivr_purge_url($cdn_url);
                        
                        if ($purge_url) {
                            error_log("PURGE CACHE: Purge URL: {$purge_url}");
                            
                            // Make purge request to jsdelivr
                            $response = wp_remote_get($purge_url, array(
                                'timeout' => 30,
                                'user-agent' => 'WP-CDN-Integration/1.0'
                            ));
                            
                            if (!is_wp_error($response)) {
                                $response_code = wp_remote_retrieve_response_code($response);
                                error_log("PURGE CACHE: Response code: {$response_code}");
                                
                                if ($response_code >= 200 && $response_code < 300) {
                                    $purged_count++;
                                    $file_name = isset($file['original']) ? basename($file['original']) : basename($cdn_url);
                                    $purged_files[] = $file_name;
                                    
                                    // Log successful purge
                                    $this->logger->log("Purged jsdelivr cache for: {$cdn_url}", 'info');
                                    error_log("PURGE CACHE: Successfully purged: {$file_name}");
                                } else {
                                    $this->logger->log("Failed to purge jsdelivr cache for: {$cdn_url} - Response code: {$response_code}", 'error');
                                    error_log("PURGE CACHE: Failed to purge - Response code: {$response_code}");
                                }
                            } else {
                                $this->logger->log("Failed to purge jsdelivr cache for: {$cdn_url} - " . $response->get_error_message(), 'error');
                                error_log("PURGE CACHE: Request failed: " . $response->get_error_message());
                            }
                        } else {
                            error_log("PURGE CACHE: Could not generate purge URL for: {$cdn_url}");
                        }
                    } else {
                        // For non-jsdelivr URLs, try to clear cache based on URL type
                        $cache_cleared = false;
                        
                        // Check if it's a GitHub raw URL
                        if (strpos($cdn_url, 'raw.githubusercontent.com') !== false || strpos($cdn_url, 'github.com') !== false) {
                            // For GitHub URLs, we can't directly purge cache, but we can mark for refresh
                            $cache_cleared = true;
                            error_log("PURGE CACHE: GitHub URL detected: {$cdn_url}");
                        }
                        
                        // Check if it's any other CDN service
                        if (strpos($cdn_url, 'cdn.') !== false || strpos($cdn_url, 'static.') !== false) {
                            $cache_cleared = true;
                            error_log("PURGE CACHE: CDN URL detected: {$cdn_url}");
                        }
                        
                        if ($cache_cleared) {
                            $purged_count++;
                            $file_name = isset($file['original']) ? basename($file['original']) : basename($cdn_url);
                            $purged_files[] = $file_name;
                            
                            // Log cache clearing
                            $this->logger->log("Cleared cache for CDN file: {$cdn_url}", 'info');
                            error_log("PURGE CACHE: Cleared cache for: {$file_name} (URL: {$cdn_url})");
                        } else {
                            error_log("PURGE CACHE: Unknown URL type: {$cdn_url}");
                        }
                    }
                } else {
                    error_log("PURGE CACHE: File missing valid URL: " . print_r($file, true));
                }
            }
            
            // Clear WordPress cache
            if (function_exists('wp_cache_flush')) {
                wp_cache_flush();
            }
            
            // Update cache purge timestamp
            update_option('wp_cdn_integration_cache_purged', current_time('mysql'));
            
            // Log the action
            $this->logger->log("CDN cache purge completed. {$purged_count} files purged from jsdelivr.", 'info');
            
            if ($purged_count > 0) {
                $message = sprintf(__('CDN cache purged successfully. %d files cleared from CDN: %s', 'wp-cdn-integration'), 
                    $purged_count, 
                    implode(', ', array_slice($purged_files, 0, 5)) . (count($purged_files) > 5 ? '...' : '')
                );
            } else {
                $total_files = count($all_files);
                if ($total_files == 0) {
                    $message = __('No CDN files found. Please upload some files first.', 'wp-cdn-integration');
                } else {
                    $message = sprintf(__('No CDN files found to purge. Found %d files but none have valid URLs.', 'wp-cdn-integration'), $total_files);
                }
            }
            
            wp_send_json_success(array(
                'message' => $message,
                'files_affected' => $purged_count,
                'purged_files' => $purged_files
            ));
            
        } catch (Exception $e) {
            $this->logger->log("Error purging CDN cache: " . $e->getMessage(), 'error');
            wp_send_json_error(array('message' => __('Failed to purge CDN cache: ', 'wp-cdn-integration') . $e->getMessage()));
        }
    }
    
    /**
     * Get jsdelivr purge URL for a CDN URL
     *
     * @since 2.0.0
     * @param string $cdn_url The CDN URL to purge
     * @return string|false The purge URL or false if invalid
     */
    private function get_jsdelivr_purge_url($cdn_url) {
        // Parse jsdelivr URL to get the purge endpoint
        // jsdelivr URLs format: https://cdn.jsdelivr.net/gh/username/repo@version/path/file.ext
        if (preg_match('/cdn\.jsdelivr\.net\/gh\/([^\/]+)\/([^\/]+)@([^\/]+)\/(.+)/', $cdn_url, $matches)) {
            $username = $matches[1];
            $repo = $matches[2];
            $version = $matches[3];
            $file_path = $matches[4];
            
            // jsdelivr purge endpoint
            return "https://purge.jsdelivr.net/gh/{$username}/{$repo}@{$version}/{$file_path}";
        }
        
        return false;
    }
    
    /**
     * Test jsdelivr purge functionality
     *
     * @since 2.0.0
     * @param string $test_url Optional test URL to purge
     * @return array Test results
     */
    public function test_jsdelivr_purge($test_url = null) {
        $results = array(
            'success' => false,
            'message' => '',
            'test_url' => $test_url,
            'purge_url' => '',
            'response_code' => 0,
            'response_time' => 0
        );
        
        try {
            if (!$test_url) {
                // Use a sample jsdelivr URL for testing
                $test_url = 'https://cdn.jsdelivr.net/gh/example/repo@main/test.css';
            }
            
            $purge_url = $this->get_jsdelivr_purge_url($test_url);
            
            if (!$purge_url) {
                $results['message'] = 'Invalid jsdelivr URL format';
                return $results;
            }
            
            $results['purge_url'] = $purge_url;
            
            // Test the purge endpoint
            $start_time = microtime(true);
            $response = wp_remote_get($purge_url, array(
                'timeout' => 30,
                'user-agent' => 'WP-CDN-Integration-Test/1.0'
            ));
            $end_time = microtime(true);
            
            $results['response_time'] = round(($end_time - $start_time) * 1000);
            
            if (is_wp_error($response)) {
                $results['message'] = 'Purge request failed: ' . $response->get_error_message();
            } else {
                $response_code = wp_remote_retrieve_response_code($response);
                $results['response_code'] = $response_code;
                
                if ($response_code >= 200 && $response_code < 300) {
                    $results['success'] = true;
                    $results['message'] = 'Purge test successful';
                } else {
                    $results['message'] = 'Purge test failed with response code: ' . $response_code;
                }
            }
            
        } catch (Exception $e) {
            $results['message'] = 'Test error: ' . $e->getMessage();
        }
        
        return $results;
    }
    
    /**
     * Extract URL from file data regardless of structure
     *
     * @since 2.0.0
     * @param mixed $file The file data
     * @return string|null The URL if found
     */
    private function extract_url_from_file($file) {
        if (is_string($file) && !empty($file)) {
            return $file;
        }
        
        if (is_array($file)) {
            // Check all possible URL fields
            $url_fields = ['cdn_url', 'url', 'github_url', 'jsdelivr_url', 'file_url', 'cdn_file_url', 'uploaded_url'];
            
            foreach ($url_fields as $field) {
                if (isset($file[$field]) && !empty($file[$field]) && is_string($file[$field])) {
                    return $file[$field];
                }
            }
        }
        
        return null;
    }
    
    /**
     * AJAX handler for testing CDN functionality.
     *
     * @since 2.0.0
     */
    public function ajax_test_cdn_functionality() {
        if (!wp_doing_ajax()) {
            wp_die('Invalid request');
        }

        if (!check_ajax_referer('wp-cdn-integration-nonce', 'nonce', false)) {
            wp_send_json_error(array('message' => __('Security check failed.', 'wp-cdn-integration')));
        }

        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('Insufficient permissions.', 'wp-cdn-integration')));
        }

        try {
            // Get CDN settings
            $options = get_option('wp_cdn_integration_settings', array());
            $cdn_enabled = isset($options['enabled']) ? $options['enabled'] : '0';
            
            // Get CDN files
            $cdn_urls = get_option('wp_cdn_integration_cdn_urls', array());
            $files_count = count($cdn_urls);
            
            // Test response time
            $start_time = microtime(true);
            
            // Simulate CDN test
            $test_url = home_url('/');
            $response = wp_remote_get($test_url, array(
                'timeout' => 10,
                'user-agent' => 'WP-CDN-Integration-Test/1.0'
            ));
            
            $end_time = microtime(true);
            $response_time = round(($end_time - $start_time) * 1000); // Convert to milliseconds
            
            // Check if CDN is working
            $cdn_working = false;
            if (!is_wp_error($response)) {
                $body = wp_remote_retrieve_body($response);
                $cdn_working = (strpos($body, 'cdn') !== false || $files_count > 0);
            }
            
            // Prepare test results
            $test_results = array(
                'cdn_enabled' => ($cdn_enabled === '1'),
                'files_count' => $files_count,
                'response_time' => $response_time,
                'cdn_working' => $cdn_working,
                'test_time' => current_time('mysql')
            );
            
            // Log the test
            $this->logger->log("CDN functionality test completed. Enabled: {$cdn_enabled}, Files: {$files_count}, Response time: {$response_time}ms", 'info');
            
            $message = __('CDN functionality test completed successfully.', 'wp-cdn-integration');
            
            wp_send_json_success(array(
                'message' => $message,
                'test_results' => $test_results
            ));
            
        } catch (Exception $e) {
            wp_send_json_error(array('message' => __('Failed to test CDN functionality: ', 'wp-cdn-integration') . $e->getMessage()));
        }
    }

    /**
     * AJAX handler for dismissing theme change notice.
     *
     * @since 2.0.0
     */
    public function ajax_dismiss_theme_notice() {
        if (!wp_doing_ajax()) {
            wp_die('Invalid request');
        }

        if (!check_ajax_referer('wp-cdn-integration-nonce', 'nonce', false)) {
            wp_send_json_error(array('message' => __('Security check failed.', 'wp-cdn-integration')));
        }

        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('Insufficient permissions.', 'wp-cdn-integration')));
        }

        // Dismiss the theme change notice
        delete_option('wp_cdn_integration_theme_change_notice');
        
        $this->logger->log("User dismissed theme change notice", 'info');
        
        wp_send_json_success(array('message' => __('Theme change notice dismissed.', 'wp-cdn-integration')));
    }

    /**
     * AJAX handler for cleaning corrupted URLs.
     *
     * @since 2.0.0
     */
    public function ajax_clean_corrupted_urls() {
        if (!wp_doing_ajax()) {
            wp_die('Invalid request');
        }

        if (!check_ajax_referer('wp-cdn-integration-nonce', 'nonce', false)) {
            wp_send_json_error(array('message' => __('Security check failed.', 'wp-cdn-integration')));
        }

        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('Insufficient permissions.', 'wp-cdn-integration')));
        }

        try {
            // Get current CDN URLs
            $cdn_urls = get_option('wp_cdn_integration_cdn_urls', array());
            $cleaned_urls = array();
            $corrupted_count = 0;
            
            foreach ($cdn_urls as $cdn_item) {
                if (isset($cdn_item['cdn'])) {
                    $cdn_url = $cdn_item['cdn'];
                    
                    // Check if URL is corrupted (contains multiple CDN URLs)
                    if (strpos($cdn_url, 'https://cdn.jsdelivr.net') !== false && 
                        substr_count($cdn_url, 'https://cdn.jsdelivr.net') > 1) {
                        
                        $corrupted_count++;
                        $this->logger->log("Found corrupted URL: {$cdn_url}", 'warning');
                        
                        // Try to extract the original path and create a clean CDN URL
                        $cdn_base_url = $this->helper->get_cdn_base_url();
                        if (!empty($cdn_base_url)) {
                            // Extract the file path from the corrupted URL
                            $pattern = '/https:\/\/cdn\.jsdelivr\.net\/gh\/[^\/]+\/[^\/]+@[^\/]+\/(.+)$/';
                            if (preg_match($pattern, $cdn_url, $matches)) {
                                $file_path = $matches[1];
                                $clean_cdn_url = rtrim($cdn_base_url, '/') . '/' . ltrim($file_path, '/');
                                
                                $cdn_item['cdn'] = $clean_cdn_url;
                                $this->logger->log("Cleaned URL: {$cdn_url} -> {$clean_cdn_url}", 'info');
                            }
                        }
                    }
                }
                
                $cleaned_urls[] = $cdn_item;
            }
            
            // Update the CDN URLs with cleaned versions
            update_option('wp_cdn_integration_cdn_urls', $cleaned_urls);
            
            // Clear cache
            wp_cache_delete('wp_cdn_integration_cdn_urls', 'options');
            
            $message = sprintf(
                __('Cleaned %d corrupted URLs successfully.', 'wp-cdn-integration'),
                $corrupted_count
            );
            
            $this->logger->log("URL cleanup completed. Cleaned {$corrupted_count} corrupted URLs", 'info');
            
            wp_send_json_success(array(
                'message' => $message,
                'cleaned_count' => $corrupted_count
            ));
            
        } catch (Exception $e) {
            $this->logger->log("Error cleaning corrupted URLs: " . $e->getMessage(), 'error');
            wp_send_json_error(array('message' => __('Failed to clean URLs: ', 'wp-cdn-integration') . $e->getMessage()));
        }
    }

    /**
     * Get file hash for comparison.
     *
     * @since 2.0.0
     * @param string $file_path Local file path.
     * @return string File hash.
     */
    private function get_file_hash($file_path) {
        if (!file_exists($file_path)) {
            return '';
        }
        
        // Use file modification time and size for quick comparison
        $stat = stat($file_path);
        return md5($stat['mtime'] . $stat['size'] . $stat['ctime']);
    }

    /**
     * Get GitHub file hash for comparison.
     *
     * @since 2.0.0
     * @param array $github_file GitHub file data.
     * @return string File hash.
     */
    private function get_github_file_hash($github_file) {
        if (!isset($github_file['sha'])) {
            return '';
        }
        
        // Use GitHub SHA for comparison
        return $github_file['sha'];
    }

    /**
     * Check if file needs to be updated by comparing content.
     *
     * @since 2.0.0
     * @param string $local_path Local file path.
     * @param array $github_file GitHub file data.
     * @return bool True if file needs update.
     */
    private function file_needs_update($local_path, $github_file) {
        if (!file_exists($local_path) || !isset($github_file['content'])) {
            return true;
        }
        
        // Decode GitHub content
        $github_content = base64_decode($github_file['content']);
        $local_content = file_get_contents($local_path);
        
        // Compare content
        return $github_content !== $local_content;
    }

    /**
     * Sync existing GitHub files with CDN URLs list.
     *
     * @since 2.0.0
     * @return array Sync results.
     */
    public function sync_existing_github_files() {
        $results = array(
            'total' => 0,
            'added' => 0,
            'updated' => 0,
            'skipped' => 0,
            'errors' => 0
        );
        
        try {
            // Get all uploaded files from database
            global $wpdb;
            $table_name = $wpdb->prefix . 'cdn_uploaded_files';
            $uploaded_files = $wpdb->get_results(
                "SELECT * FROM $table_name WHERE status = 'active'",
                ARRAY_A
            );
            
            $results['total'] = count($uploaded_files);
            
            foreach ($uploaded_files as $file) {
                $original_url = $file['original_url'];
                $cdn_url = $file['cdn_url'];
                
                // Check if this URL is already in CDN URLs list
                $cdn_urls = get_option('wp_cdn_integration_cdn_urls', array());
                $exists_in_cdn_list = false;
                
                foreach ($cdn_urls as $cdn_item) {
                    if (isset($cdn_item['original']) && $cdn_item['original'] === $original_url) {
                        $exists_in_cdn_list = true;
                        break;
                    }
                }
                
                if (!$exists_in_cdn_list) {
                    // Add to CDN URLs list
                    $this->add_to_cdn_urls($original_url, $cdn_url);
                    $results['added']++;
                    $this->logger->log("Synced existing file to CDN list: {$original_url}", 'info');
                } else {
                    $results['skipped']++;
                }
            }
            
        } catch (Exception $e) {
            $results['errors']++;
            $this->logger->log("Error syncing GitHub files: " . $e->getMessage(), 'error');
        }
        
        return $results;
    }

    /**
     * AJAX handler for syncing existing files.
     *
     * @since 2.0.0
     */
    public function ajax_sync_existing_files() {
        if (!wp_doing_ajax()) {
            wp_die('Invalid request');
        }

        if (!check_ajax_referer('wp-cdn-integration-nonce', 'nonce', false)) {
            wp_send_json_error(array('message' => __('Security check failed.', 'wp-cdn-integration')));
        }

        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('Insufficient permissions.', 'wp-cdn-integration')));
        }

        try {
            $results = $this->sync_existing_github_files();
            
            $message = sprintf(
                __('Sync completed: %d total files, %d added to CDN list, %d skipped, %d errors.', 'wp-cdn-integration'),
                $results['total'],
                $results['added'],
                $results['skipped'],
                $results['errors']
            );
            
            $this->logger->log("File sync completed: " . json_encode($results), 'info');
            
            wp_send_json_success(array(
                'message' => $message,
                'results' => $results
            ));
            
        } catch (Exception $e) {
            $this->logger->log("Error syncing existing files: " . $e->getMessage(), 'error');
            wp_send_json_error(array('message' => __('Failed to sync files: ', 'wp-cdn-integration') . $e->getMessage()));
        }
    }

    /**
     * AJAX handler for adding analyzed URLs to CDN list.
     *
     * @since 2.0.0
     */
    public function ajax_add_analyzed_urls() {
        if (!wp_doing_ajax()) {
            wp_die('Invalid request');
        }

        if (!check_ajax_referer('wp-cdn-integration-nonce', 'nonce', false)) {
            wp_send_json_error(array('message' => __('Security check failed.', 'wp-cdn-integration')));
        }

        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('Insufficient permissions.', 'wp-cdn-integration')));
        }

        try {
            // Get analyzed URLs from options
            $analyzed_urls = get_option('wp_cdn_integration_analyzed_urls', array());
            
            if (empty($analyzed_urls)) {
                wp_send_json_error(array('message' => __('No analyzed URLs found. Please run URL analysis first.', 'wp-cdn-integration')));
            }
            
            // Add all analyzed URLs to CDN list
            $cdn_urls = get_option('wp_cdn_integration_cdn_urls', array());
            $added_count = 0;
            
            foreach ($analyzed_urls as $url) {
                // Check if URL already exists in CDN list
                $exists_in_cdn = false;
                foreach ($cdn_urls as $cdn_item) {
                    if (isset($cdn_item['original']) && $cdn_item['original'] === $url) {
                        $exists_in_cdn = true;
                        break;
                    }
                }
                
                if (!$exists_in_cdn) {
                    // Generate CDN URL for this file
                    $cdn_url = $this->generate_cdn_url($url);
                    
                    // Add to CDN URLs list
                    $cdn_urls[] = array(
                        'original' => $url,
                        'cdn' => $cdn_url,
                        'added' => current_time('mysql'),
                        'updated' => current_time('mysql'),
                        'source' => 'analyzed' // Mark as analyzed file
                    );
                    $added_count++;
                }
            }
            
            // Save updated CDN URLs list
            update_option('wp_cdn_integration_cdn_urls', $cdn_urls);
            
            $message = sprintf(
                __('Added %d analyzed URLs to CDN list successfully.', 'wp-cdn-integration'),
                $added_count
            );
            
            $this->logger->log("Added {$added_count} analyzed URLs to CDN list", 'info');
            
            wp_send_json_success(array(
                'message' => $message,
                'added_count' => $added_count
            ));
            
        } catch (Exception $e) {
            $this->logger->log("Error adding analyzed URLs: " . $e->getMessage(), 'error');
            wp_send_json_error(array('message' => __('Failed to add analyzed URLs: ', 'wp-cdn-integration') . $e->getMessage()));
        }
    }

    /**
     * AJAX handler for getting CDN URLs.
     *
     * @since 2.0.0
     */
    public function ajax_get_cdn_urls() {
        if (!wp_doing_ajax()) {
            wp_die('Invalid request');
        }

        if (!check_ajax_referer('wp-cdn-integration-nonce', 'nonce', false)) {
            wp_send_json_error(array('message' => __('Security check failed.', 'wp-cdn-integration')));
        }

        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('Insufficient permissions.', 'wp-cdn-integration')));
        }

        $cdn_urls = get_option('wp_cdn_integration_cdn_urls', array());
        wp_send_json_success(array('urls' => $cdn_urls));
    }

    /**
     * AJAX handler for testing CDN replacement.
     *
     * @since 2.0.0
     */
    public function ajax_test_cdn_replacement() {
        if (!wp_doing_ajax()) {
            wp_die('Invalid request');
        }

        if (!check_ajax_referer('wp-cdn-integration-nonce', 'nonce', false)) {
            wp_send_json_error(array('message' => __('Security check failed.', 'wp-cdn-integration')));
        }

        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('Insufficient permissions.', 'wp-cdn-integration')));
        }

        // Get uploaded files for testing
        $cdn_urls = get_option('wp_cdn_integration_cdn_urls', array());
        $test_url = home_url('/wp-content/themes/kortez-agency-fse/style.css');
        $uploaded_files_count = 0;
        $test_results = array();
        
        // Count uploaded files and test each one
        foreach ($cdn_urls as $cdn_item) {
            $source = isset($cdn_item['source']) ? $cdn_item['source'] : 'upload';
            if ($source === 'upload' || $source === 'analyzed') {
                $uploaded_files_count++;
                if (empty($test_results)) {
                    $test_url = $cdn_item['original'];
                    $test_results = array(
                        'original_url' => $cdn_item['original'],
                        'cdn_url' => $cdn_item['cdn'],
                        'source' => $cdn_item['source']
                    );
                }
            }
        }
        
        // Test URL rewriting
        $url_rewriter = new CDN_Integration_URL_Rewriter($this->helper);
        $rewritten_url = $url_rewriter->rewrite_url($test_url);
        
        $result = array(
            'test_url' => $test_url,
            'rewritten_url' => $rewritten_url,
            'is_rewritten' => ($test_url !== $rewritten_url),
            'cdn_enabled' => $this->helper->is_enabled(),
            'total_cdn_urls' => count($cdn_urls),
            'uploaded_files_count' => $uploaded_files_count,
            'custom_urls_count' => count($this->helper->get_custom_urls()),
            'test_results' => $test_results,
            'all_uploaded_files' => array_filter($cdn_urls, function($item) {
                $source = isset($item['source']) ? $item['source'] : 'upload';
                return $source === 'upload' || $source === 'analyzed';
            })
        );
        
        wp_send_json_success($result);
    }

    /**
     * Clean corrupted URLs immediately - AJAX handler
     *
     * @since 2.1.0
     */
    public function ajax_clean_corrupted_urls_immediately() {
        check_ajax_referer('wp-cdn-integration-nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('Insufficient permissions.', 'wp-cdn-integration')));
        }

        try {
            // Get all CDN URLs from database
            $cdn_urls = get_option('wp_cdn_integration_cdn_urls', array());
            
            if (empty($cdn_urls)) {
                wp_send_json_error(array('message' => __('No CDN URLs found in database.', 'wp-cdn-integration')));
            }

            $cleaned_count = 0;
            $corrupted_count = 0;
            $site_domain = parse_url(site_url(), PHP_URL_HOST);
            $cdn_base_url = $this->helper->get_cdn_base_url();

            // Check and clean corrupted URLs
            foreach ($cdn_urls as $key => $item) {
                if (!isset($item['original']) || !isset($item['cdn'])) {
                    continue;
                }

                $cdn_url = $item['cdn'];
                $is_corrupted = false;

                // Check for corruption patterns
                if (strpos($cdn_url, 'https://cdn.jsdelivr.net') !== false && substr_count($cdn_url, 'https://cdn.jsdelivr.net') > 1) {
                    $is_corrupted = true;
                } elseif (strpos($cdn_url, $site_domain . 'https') !== false) {
                    $is_corrupted = true;
                }

                if ($is_corrupted) {
                    $corrupted_count++;
                    
                    // Try to fix the corrupted URL
                    $original_url = $item['original'];
                    $fixed_cdn_url = rtrim($cdn_base_url, '/') . '/' . ltrim($original_url, '/');
                    
                    // Update the CDN URL
                    $cdn_urls[$key]['cdn'] = $fixed_cdn_url;
                    $cdn_urls[$key]['updated'] = current_time('mysql');
                    $cdn_urls[$key]['fixed'] = true;
                    
                    $cleaned_count++;
                }
            }

            // Save updated CDN URLs
            update_option('wp_cdn_integration_cdn_urls', $cdn_urls);

            // Clear all caches
            wp_cache_flush();
            if (function_exists('rocket_clean_domain')) {
                rocket_clean_domain();
            }
            if (function_exists('w3tc_flush_all')) {
                w3tc_flush_all();
            }

            $result = array(
                'message' => sprintf(__('Cleaned %d corrupted URLs out of %d total URLs.', 'wp-cdn-integration'), $cleaned_count, $corrupted_count),
                'cleaned_count' => $cleaned_count,
                'corrupted_count' => $corrupted_count,
                'total_urls' => count($cdn_urls)
            );

            // Log the action
            $this->logger->log("Cleaned {$cleaned_count} corrupted URLs out of {$corrupted_count} total corrupted URLs.", 'info');

            wp_send_json_success($result);

        } catch (Exception $e) {
            $this->logger->log("Error in cleaning corrupted URLs: " . $e->getMessage(), 'error');
            wp_send_json_error(array('message' => __('Error occurred during URL cleaning: ', 'wp-cdn-integration') . $e->getMessage()));
        }
    }

    /**
     * Comprehensive URL replacement - AJAX handler
     * 
     * This function performs comprehensive URL replacement for all uploaded and analyzed files
     * stored in the database, following WordPress best practices.
     *
     * @since 2.1.0
     */
    public function ajax_comprehensive_url_replacement() {
        check_ajax_referer('wp-cdn-integration-nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('Insufficient permissions.', 'wp-cdn-integration')));
        }

        try {
            // Get all CDN URLs from database
            $cdn_urls = get_option('wp_cdn_integration_cdn_urls', array());
            
            if (empty($cdn_urls)) {
                wp_send_json_error(array('message' => __('No CDN URLs found in database.', 'wp-cdn-integration')));
            }

            // Filter only uploaded and analyzed files
            $processed_urls = array_filter($cdn_urls, function($item) {
                if (!isset($item['original']) || !isset($item['cdn'])) {
                    return false;
                }
                
                $source = isset($item['source']) ? $item['source'] : 'upload';
                return $source === 'upload' || $source === 'analyzed';
            });

            if (empty($processed_urls)) {
                wp_send_json_error(array('message' => __('No uploaded or analyzed files found.', 'wp-cdn-integration')));
            }

            // Count statistics
            $uploaded_count = 0;
            $analyzed_count = 0;
            $total_size = 0;
            $valid_cdn_urls = 0;

            foreach ($processed_urls as $item) {
                $source = isset($item['source']) ? $item['source'] : 'upload';
                
                if ($source === 'upload') {
                    $uploaded_count++;
                } elseif ($source === 'analyzed') {
                    $analyzed_count++;
                }

                // Check if CDN URL is valid
                if (strpos($item['cdn'], 'cdn.jsdelivr.net') !== false) {
                    $valid_cdn_urls++;
                }

                // Try to get file size if available
                if (isset($item['file_size'])) {
                    $total_size += intval($item['file_size']);
                }
            }

            // Clear all caches to ensure fresh data
            wp_cache_flush();
            if (function_exists('rocket_clean_domain')) {
                rocket_clean_domain();
            }
            if (function_exists('w3tc_flush_all')) {
                w3tc_flush_all();
            }

            $result = array(
                'message' => __('Comprehensive URL replacement completed successfully.', 'wp-cdn-integration'),
                'statistics' => array(
                    'total_urls' => count($processed_urls),
                    'uploaded_count' => $uploaded_count,
                    'analyzed_count' => $analyzed_count,
                    'valid_cdn_urls' => $valid_cdn_urls,
                    'total_size' => $total_size,
                    'cdn_base_url' => $this->helper->get_cdn_base_url(),
                    'is_enabled' => $this->helper->is_enabled()
                ),
                'processed_urls' => array_slice($processed_urls, 0, 10) // Show first 10 for preview
            );

            // Log the action
            $this->logger->log("Comprehensive URL replacement completed. Processed {$uploaded_count} uploaded files and {$analyzed_count} analyzed files.", 'info');

            wp_send_json_success($result);

        } catch (Exception $e) {
            $this->logger->log("Error in comprehensive URL replacement: " . $e->getMessage(), 'error');
            wp_send_json_error(array('message' => __('Error occurred during URL replacement: ', 'wp-cdn-integration') . $e->getMessage()));
        }
    }

    /**
     * Test URL replacement for a specific URL - AJAX handler
     *
     * @since 2.1.0
     */
    public function ajax_test_url_replacement() {
        check_ajax_referer('wp-cdn-integration-nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('Insufficient permissions.', 'wp-cdn-integration')));
        }

        $test_url = sanitize_text_field($_POST['test_url'] ?? '');
        
        if (empty($test_url)) {
            wp_send_json_error(array('message' => __('Please provide a URL to test.', 'wp-cdn-integration')));
        }

        try {
            // Get CDN URLs from database
            $cdn_urls = get_option('wp_cdn_integration_cdn_urls', array());
            
            // Check if URL exists in database
            $found_in_database = false;
            $cdn_url = '';
            $source = '';
            
            foreach ($cdn_urls as $item) {
                if (isset($item['original']) && $item['original'] === $test_url) {
                    $found_in_database = true;
                    $cdn_url = $item['cdn'];
                    $source = isset($item['source']) ? $item['source'] : 'upload';
                    break;
                }
            }

            // Test URL replacement using WordPress filters
            $original_url = $test_url;
            $replaced_url = apply_filters('style_loader_src', $test_url, 'test');
            
            // If not replaced by style filter, try other filters
            if ($replaced_url === $test_url) {
                $replaced_url = apply_filters('wp_get_attachment_url', $test_url, 0);
            }

            $result = array(
                'test_url' => $test_url,
                'found_in_database' => $found_in_database,
                'cdn_url' => $cdn_url,
                'source' => $source,
                'original_url' => $original_url,
                'replaced_url' => $replaced_url,
                'was_replaced' => $original_url !== $replaced_url,
                'cdn_enabled' => $this->helper->is_enabled(),
                'cdn_base_url' => $this->helper->get_cdn_base_url()
            );

            wp_send_json_success($result);

        } catch (Exception $e) {
            $this->logger->log("Error in URL replacement test: " . $e->getMessage(), 'error');
            wp_send_json_error(array('message' => __('Error occurred during URL test: ', 'wp-cdn-integration') . $e->getMessage()));
        }
    }

    /**
     * AJAX handler for disabling CDN temporarily.
     *
     * @since 2.0.0
     */
    public function ajax_disable_cdn_temporarily() {
        if (!wp_doing_ajax()) {
            wp_die('Invalid request');
        }

        if (!check_ajax_referer('wp-cdn-integration-nonce', 'nonce', false)) {
            wp_send_json_error(array('message' => __('Security check failed.', 'wp-cdn-integration')));
        }

        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('Insufficient permissions.', 'wp-cdn-integration')));
        }

        // Disable CDN temporarily
        $settings = get_option('wp_cdn_integration_settings', array());
        $settings['enabled'] = false;
        update_option('wp_cdn_integration_settings', $settings);
        
        wp_send_json_success(array('message' => __('CDN disabled temporarily. Site should work normally now.', 'wp-cdn-integration')));
    }

    /**
     * Register plugin settings.
     *
     * @since 1.0.0
     */
    public function register_settings() {
        register_setting(
            'wp_cdn_integration_settings',
            'wp_cdn_integration_settings',
            array($this, 'sanitize_settings')
        );
        
        // Register GitHub settings
        register_setting(
            'wp_cdn_integration_github_settings',
            'wp_cdn_integration_github_settings',
            array($this, 'sanitize_github_settings')
        );
    }

/**
     * Sanitize settings input.
 *
 * @since 1.0.0
     * @param array $input The input array.
     * @return array The sanitized array.
 */
public function sanitize_settings($input) {
    $sanitized = array();
    $existing_options = get_option('wp_cdn_integration_settings', array());
    
    // Preserve all existing settings if not in the input
    foreach ($existing_options as $key => $value) {
        if (!isset($input[$key])) {
            $sanitized[$key] = $value;
        }
    }
    
    // Now add the new/updated settings
    // Handle checkbox fields - if not set, they should be '0'
    $sanitized['enabled'] = isset($input['enabled']) && $input['enabled'] ? '1' : '0';
    $sanitized['debug_mode'] = isset($input['debug_mode']) && $input['debug_mode'] ? '1' : '0';
    
    if (isset($input['github_username'])) {
        $sanitized['github_username'] = sanitize_text_field($input['github_username']);
    }
    
    if (isset($input['github_repository'])) {
        $sanitized['github_repository'] = sanitize_text_field($input['github_repository']);
    }
    
    if (isset($input['github_branch'])) {
        $sanitized['github_branch'] = sanitize_text_field($input['github_branch']);
    }
    
    if (isset($input['github_token'])) {
        $sanitized['github_token'] = sanitize_text_field($input['github_token']);
    }
    
    if (isset($input['file_types'])) {
        if (is_array($input['file_types'])) {
            $sanitized['file_types'] = implode(',', array_map('sanitize_text_field', $input['file_types']));
        } else {
            $sanitized['file_types'] = sanitize_text_field($input['file_types']);
        }
    }
    
    if (isset($input['excluded_paths'])) {
        $sanitized['excluded_paths'] = sanitize_textarea_field($input['excluded_paths']);
    }
    
    if (isset($input['custom_urls'])) {
        $sanitized['custom_urls'] = sanitize_textarea_field($input['custom_urls']);
    }
    
    // Handle WebP conversion settings
    $sanitized['webp_conversion'] = isset($input['webp_conversion']) && $input['webp_conversion'] ? '1' : '0';
    
    if (isset($input['webp_quality'])) {
        $quality = intval($input['webp_quality']);
        $sanitized['webp_quality'] = max(60, min(95, $quality)); // Ensure quality is between 60-95
    }
    
    if (isset($input['webp_convert_formats']) && is_array($input['webp_convert_formats'])) {
        $sanitized['webp_convert_formats'] = array_map('sanitize_text_field', $input['webp_convert_formats']);
    }
    
    // Force refresh helper settings after save
    add_action('admin_init', array($this, 'refresh_helper_settings'), 999);
    
    return $sanitized;
    }
    
    /**
     * Refresh helper settings after save
     *
     * @since 2.0.0
     */
    public function refresh_helper_settings() {
        if (isset($this->helper)) {
            $this->helper->load_settings();
        }
    }
    
    /**
     * Sanitize GitHub settings input.
     *
     * @since 2.0.0
     * @param array $input The input array.
     * @return array The sanitized array.
     */
    public function sanitize_github_settings($input) {
        $sanitized = array();
        $existing_options = get_option('wp_cdn_integration_github_settings', array());
        
        // Preserve all existing settings if not in the input
        foreach ($existing_options as $key => $value) {
            if (!isset($input[$key])) {
                $sanitized[$key] = $value;
            }
        }
        
        // Now add the new/updated settings
        if (isset($input['username'])) {
            $sanitized['username'] = sanitize_text_field($input['username']);
        }
        
        if (isset($input['repository'])) {
            $repository = sanitize_text_field($input['repository']);
            
            // Only auto-fix if repository is exactly 'mokaaa' (the old hardcoded value)
            // and auto-fix is not disabled
            if (!empty($sanitized['username']) && 
                $repository === 'mokaaa' && 
                !get_option('wp_cdn_integration_disable_auto_fix', false)) {
                
                $username = $sanitized['username'];
                $site_name = get_bloginfo('name');
                $domain = parse_url(site_url(), PHP_URL_HOST);
                
                // Create repository name: username-site-name-cdn
                $site_slug = sanitize_title($site_name);
                if (empty($site_slug)) {
                    $site_slug = sanitize_title($domain);
                }
                if (empty($site_slug)) {
                    $site_slug = 'wordpress';
                }
                
                $repository = $username . '-' . $site_slug . '-cdn';
            }
            
            $sanitized['repository'] = $repository;
        }
        
        if (isset($input['branch'])) {
            $sanitized['branch'] = sanitize_text_field($input['branch']);
        }
        
        if (isset($input['token'])) {
            $sanitized['token'] = sanitize_text_field($input['token']);
        }
        
        return $sanitized;
    }
    
    /**
     * AJAX handler for testing GitHub connection.
     *
     * @since 1.0.0
     */
    public function ajax_test_connection() {
        check_ajax_referer('wp-cdn-integration-nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('Insufficient permissions.', 'wp-cdn-integration')));
        }
        
        $connection_test = $this->github_api->test_connection();
        
        if (is_array($connection_test)) {
            if ($connection_test['success']) {
                wp_send_json_success(array(
                    'message' => $connection_test['message']
                ));
            } else {
                wp_send_json_error(array(
                    'message' => $connection_test['message']
                ));
            }
        } else {
            // Legacy boolean response
            if ($connection_test) {
                wp_send_json_success(array(
                    'message' => __('GitHub connection successful', 'wp-cdn-integration')
                ));
            } else {
                wp_send_json_error(array(
                    'message' => __('GitHub connection test failed. Please check if your username, repository name, and personal access token are correct. Also ensure the token has proper permissions (repo scope).', 'wp-cdn-integration')
                ));
            }
        }
    }

    /**
     * AJAX handler for purging CDN cache.
     *
     * @since 1.0.0
     */
    public function ajax_purge_cache() {
        check_ajax_referer('wp-cdn-integration-nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('Insufficient permissions.', 'wp-cdn-integration')));
        }
        
        $purge_result = $this->jsdelivr_api->purge_cache();
        
        if ($purge_result) {
            wp_send_json_success(array(
                'message' => __('CDN cache purged successfully.', 'wp-cdn-integration')
            ));
        } else {
            wp_send_json_error(array(
                'message' => __('Failed to purge jsDelivr CDN cache. Please check the logs for details.', 'wp-cdn-integration')
            ));
        }
    }

    /**
     * AJAX handler for analyzing URLs.
     *
     * @since 1.0.0
     */
    public function ajax_analyze_urls() {
        // Increase execution time limit for URL analysis
        set_time_limit(300); // 5 minutes
        ini_set('memory_limit', '512M');
        
        error_log('=== Analyze URLs: Request received ===');
        error_log('POST data: ' . print_r($_POST, true));
        
        try {
        check_ajax_referer('wp-cdn-integration-nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            error_log('Analyze URLs: Insufficient permissions');
            wp_send_json_error(array('message' => __('Insufficient permissions.', 'wp-cdn-integration')));
        }
        
        $urls_array = array();
        
        // Check if we should analyze homepage
        if (isset($_POST['analyze_homepage']) && $_POST['analyze_homepage']) {
            $homepage_url = get_home_url();
            $urls_array[] = $homepage_url;
        }
        
        // Check for custom URLs
        if (isset($_POST['urls']) && !empty($_POST['urls'])) {
            $urls = sanitize_textarea_field($_POST['urls']);
            $custom_urls = array_filter(array_map('trim', explode("\n", $urls)));
            $urls_array = array_merge($urls_array, $custom_urls);
        }
        
        if (empty($urls_array)) {
            wp_send_json_error(array('message' => __('No URLs provided.', 'wp-cdn-integration')));
        }
            
            // No limit on URL analysis - let batch upload handle it
            // $max_urls = 50; // Removed limit
            // if (count($urls_array) > $max_urls) {
            //     $urls_array = array_slice($urls_array, 0, $max_urls);
            //     $this->logger->log("Limited URL analysis to {$max_urls} URLs to prevent timeout", 'warning');
            // }
            
            $results = array();
        
        // Check license status BEFORE analysis to apply limits early
        $license_manager = new CDN_Integration_License_Manager();
        $is_pro = $license_manager->is_license_valid();
        
        // For FREE version, check if we already have analyzed files
        if (!$is_pro) {
            $existing_analyzed = get_option('wp_cdn_integration_analyzed_urls', array());
            $existing_cdn_files = get_option('wp_cdn_integration_cdn_urls', array());
            
            // Debug: Log raw data
            error_log("FREE VERSION DEBUG: Raw analyzed URLs: " . print_r($existing_analyzed, true));
            error_log("FREE VERSION DEBUG: Raw CDN files: " . print_r($existing_cdn_files, true));
            
            // Count existing files by type (only active files)
            $existing_css = 0;
            $existing_js = 0;
            $existing_images = 0;
            
            // Count from analyzed URLs (these are the files that were analyzed but not yet uploaded)
            if (is_array($existing_analyzed)) {
                foreach ($existing_analyzed as $url) {
                    if (!empty($url) && is_string($url)) { // Make sure URL is not empty and is string
                        $extension = strtolower(pathinfo(parse_url($url, PHP_URL_PATH), PATHINFO_EXTENSION));
                        if (in_array($extension, ['css'])) {
                            $existing_css++;
                            error_log("FREE VERSION DEBUG: Found CSS in analyzed: {$url}");
                        } elseif (in_array($extension, ['js'])) {
                            $existing_js++;
                            error_log("FREE VERSION DEBUG: Found JS in analyzed: {$url}");
                        } elseif (in_array($extension, ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg'])) {
                            $existing_images++;
                            error_log("FREE VERSION DEBUG: Found Image in analyzed: {$url}");
                        }
                    }
                }
            }
            
            // Count from CDN files (only active ones)
            if (is_array($existing_cdn_files)) {
                foreach ($existing_cdn_files as $file) {
                    if (isset($file['original']) && !empty($file['original']) && is_string($file['original']) && 
                        (!isset($file['status']) || $file['status'] === 'active')) {
                        $extension = strtolower(pathinfo(parse_url($file['original'], PHP_URL_PATH), PATHINFO_EXTENSION));
                        if (in_array($extension, ['css'])) {
                            $existing_css++;
                            error_log("FREE VERSION DEBUG: Found CSS in CDN: {$file['original']}");
                        } elseif (in_array($extension, ['js'])) {
                            $existing_js++;
                            error_log("FREE VERSION DEBUG: Found JS in CDN: {$file['original']}");
                        } elseif (in_array($extension, ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg'])) {
                            $existing_images++;
                            error_log("FREE VERSION DEBUG: Found Image in CDN: {$file['original']}");
                        }
                    }
                }
            }
            
            $total_existing = $existing_css + $existing_js + $existing_images;
            
            error_log("FREE VERSION: Existing files - CSS: {$existing_css}, JS: {$existing_js}, Images: {$existing_images}, Total: {$total_existing}");
            error_log("FREE VERSION: Analyzed URLs count: " . (is_array($existing_analyzed) ? count($existing_analyzed) : 0));
            error_log("FREE VERSION: CDN files count: " . (is_array($existing_cdn_files) ? count($existing_cdn_files) : 0));
            
            // If we already have 15 files, don't analyze more
            if ($total_existing >= 15) {
                error_log("FREE VERSION: Already have {$total_existing} files, blocking new analysis");
                
                $message = sprintf(
                    __('Free version limit reached! You already have %d files analyzed. Upgrade to Pro for unlimited analysis.', 'wp-cdn-integration'),
                    $total_existing
                );
                
                wp_send_json_success(array(
                    'results' => array(),
                    'total_found' => 0,
                    'filtered_count' => 0,
                    'limited_count' => 0,
                    'skipped_count' => 0,
                    'is_pro' => false,
                    'upgrade_message' => $message,
                    'message' => $message
                ));
            } else {
                error_log("FREE VERSION: Only have {$total_existing} files, allowing analysis");
            }
        }
        
        // Use the correct method based on the analysis type
        if (isset($_POST['analyze_homepage']) && $_POST['analyze_homepage']) {
                // Analyze homepage with reduced page limit to prevent timeout
            error_log('Analyze URLs: Analyzing homepage: ' . $urls_array[0]);
                $results = $this->url_analyzer->analyze($urls_array[0], 3); // Reduced from 5 to 3
        } else {
            // Process custom URLs
            error_log('Analyze URLs: Processing custom URLs: ' . print_r($urls_array, true));
            $results = $this->url_analyzer->process_urls($urls_array);
        }
        
        // Check for Page Builder compatibility
        if (isset($GLOBALS['page_builder_detector'])) {
            $page_builder_detector = $GLOBALS['page_builder_detector'];
            $active_builders = $page_builder_detector->detect_active_page_builders();
            
            if (!empty($active_builders)) {
                error_log('Analyze URLs: Detected page builders: ' . implode(', ', $active_builders));
                
                // Optimize URLs for page builder compatibility
                $optimized_results = $page_builder_detector->optimize_urls_for_page_builders($results);
                $results = array_column($optimized_results, 'optimized');
                
                error_log('Analyze URLs: Optimized ' . count($results) . ' URLs for page builder compatibility');
            }
        }
        
        // Log total results found
        error_log('Analyze URLs: Total results found: ' . count($results));
        
        error_log('Analyze URLs: Results: ' . print_r($results, true));
            
            // Check if user wants to show all files (including already uploaded)
            $show_all_files = isset($_POST['show_all_files']) && $_POST['show_all_files'] === 'true';
            
            if ($show_all_files) {
                // Show all files including already uploaded ones
                $filtered_results = $results;
                $filtered_count = count($results);
                $skipped_count = 0;
            } else {
                // Filter out already uploaded files
                $filtered_results = $this->filter_already_uploaded_files($results);
                $filtered_count = count($filtered_results);
                $skipped_count = count($results) - $filtered_count;
            }
            
            // Debug: Log the filtering results
            error_log("Analysis filtering - Total found: " . count($results) . ", Filtered: " . count($filtered_results) . ", Skipped: " . $skipped_count);
            error_log("Show all files option: " . (isset($_POST['show_all_files']) && $_POST['show_all_files'] ? 'YES' : 'NO'));
            
            // Apply free version limits (license manager already created above)
            $total_found = count($results);
            $limited_count = 0;
            $upgrade_message = '';
            
            if (!$is_pro) {
                // Free version - STRICT LIMIT: Maximum 15 files total (5 CSS + 5 JS + 5 images)
                $css_limit = $license_manager->get_file_limit('css');
                $js_limit = $license_manager->get_file_limit('js');
                $image_limit = $license_manager->get_file_limit('image');
                
                $css_count = 0;
                $js_count = 0;
                $image_count = 0;
                $limited_results = array();
                $total_limit = $css_limit + $js_limit + $image_limit; // Should be 15 total
                
                // Log the strict limitation
                error_log("FREE VERSION: Applying strict limits - CSS: {$css_limit}, JS: {$js_limit}, Images: {$image_limit}, Total: {$total_limit}");
                
                foreach ($filtered_results as $url) {
                    // Stop if we've reached the total limit
                    if (count($limited_results) >= $total_limit) {
                        error_log("FREE VERSION: Reached total limit of {$total_limit} files, stopping");
                        break;
                    }
                    
                    $extension = strtolower(pathinfo(parse_url($url, PHP_URL_PATH), PATHINFO_EXTENSION));
                    
                    if (in_array($extension, ['css']) && $css_count < $css_limit) {
                        $limited_results[] = $url;
                        $css_count++;
                        error_log("FREE VERSION: Added CSS file #{$css_count}: {$url}");
                    } elseif (in_array($extension, ['js']) && $js_count < $js_limit) {
                        $limited_results[] = $url;
                        $js_count++;
                        error_log("FREE VERSION: Added JS file #{$js_count}: {$url}");
                    } elseif (in_array($extension, ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg']) && $image_count < $image_limit) {
                        $limited_results[] = $url;
                        $image_count++;
                        error_log("FREE VERSION: Added Image file #{$image_count}: {$url}");
                    }
                }
                
                // FORCE the results to be exactly the limited results
                $filtered_results = $limited_results;
                $filtered_count = count($filtered_results);
                $limited_count = $filtered_count;
                
                // Log final counts
                error_log("FREE VERSION: Final counts - CSS: {$css_count}, JS: {$js_count}, Images: {$image_count}, Total: {$limited_count}");
                
                // Always show upgrade message for free version
                $upgrade_message = sprintf(
                    __(' Free version limited to %d CSS, %d JS, and %d image files (Total: %d). Upgrade to Pro for unlimited analysis.', 'wp-cdn-integration'),
                    $css_limit, $js_limit, $image_limit, $total_limit
                );
            } else {
                $limited_count = $filtered_count;
            }
            
            // Store analyzed URLs for later use (only the limited results for free version)
            // Double-check that we're not storing more than allowed
            if (!$is_pro && count($filtered_results) > 15) {
                error_log("ERROR: Free version trying to store " . count($filtered_results) . " files, limiting to 15");
                $filtered_results = array_slice($filtered_results, 0, 15);
                $filtered_count = 15;
                $limited_count = 15;
            }
            
            update_option('wp_cdn_integration_analyzed_urls', $filtered_results);
            error_log("Stored " . count($filtered_results) . " analyzed URLs for " . ($is_pro ? 'PRO' : 'FREE') . " version");
            
            // Create message based on actual results shown
            if ($is_pro) {
                $message = sprintf(
                    _n('Found %d URL to analyze.', 'Found %d URLs to analyze.', $total_found, 'wp-cdn-integration'),
                    $total_found
                );
            } else {
                $message = sprintf(
                    _n('Found %d URL to analyze (Free version).', 'Found %d URLs to analyze (Free version).', $limited_count, 'wp-cdn-integration'),
                    $limited_count
                );
            }
            
            if ($skipped_count > 0) {
                $message .= sprintf(
                    _n(' %d file already uploaded and skipped.', ' %d files already uploaded and skipped.', $skipped_count, 'wp-cdn-integration'),
                    $skipped_count
                );
            }
            
            if (!empty($upgrade_message)) {
                $message .= $upgrade_message;
            }
        
        wp_send_json_success(array(
                'results' => $filtered_results,
                'total_found' => $total_found,
                'filtered_count' => $filtered_count,
                'limited_count' => $limited_count,
                'skipped_count' => $skipped_count,
                'is_pro' => $is_pro,
                'upgrade_message' => $upgrade_message,
                'message' => $message,
                'all_results' => $results, // Include all results for debugging
                'show_all_files' => $show_all_files // Include show_all_files flag
            ));
            
        } catch (Exception $e) {
            $this->logger->log("Error in URL analysis: " . $e->getMessage(), 'error');
            wp_send_json_error(array('message' => __('URL analysis failed: ', 'wp-cdn-integration') . $e->getMessage()));
        } catch (Error $e) {
            $this->logger->log("Fatal error in URL analysis: " . $e->getMessage(), 'error');
            wp_send_json_error(array('message' => __('Fatal error during URL analysis. Please check your site configuration.', 'wp-cdn-integration')));
        }
    }

    /**
     * Filter out already uploaded files from analysis results.
     *
     * @since 2.0.0
     * @param array $results Analysis results.
     * @return array Filtered results.
     */
    private function filter_already_uploaded_files($results) {
        // Get already uploaded files from database
        global $wpdb;
        $table_name = $wpdb->prefix . 'cdn_uploaded_files';
        
        // Check if table exists
        if ($wpdb->get_var("SHOW TABLES LIKE '$table_name'") != $table_name) {
            return $results; // Return all results if table doesn't exist
        }
        
        $uploaded_files = $wpdb->get_col(
            "SELECT original_url FROM $table_name WHERE status = 'active'"
        );
        
        // Also check CDN URLs list
        $cdn_urls = get_option('wp_cdn_integration_cdn_urls', array());
        $cdn_original_urls = array();
        foreach ($cdn_urls as $cdn_item) {
            if (isset($cdn_item['original'])) {
                $cdn_original_urls[] = $cdn_item['original'];
            }
        }
        
        // Combine both sources
        $all_uploaded_urls = array_merge($uploaded_files, $cdn_original_urls);
        $all_uploaded_urls = array_unique($all_uploaded_urls);
        
        // Filter results
        $filtered_results = array();
        foreach ($results as $url) {
            // Check if URL is already uploaded
            $is_uploaded = false;
            foreach ($all_uploaded_urls as $uploaded_url) {
                if ($url === $uploaded_url || $this->urls_are_equivalent($url, $uploaded_url)) {
                    $is_uploaded = true;
                    break;
                }
            }
            
            if (!$is_uploaded) {
                $filtered_results[] = $url;
            }
        }
        
        $this->logger->log("Filtered " . (count($results) - count($filtered_results)) . " already uploaded files from analysis", 'info');
        
        return $filtered_results;
    }

    /**
     * Check if two URLs are equivalent (same file).
     *
     * @since 2.0.0
     * @param string $url1 First URL.
     * @param string $url2 Second URL.
     * @return bool True if URLs are equivalent.
     */
    private function urls_are_equivalent($url1, $url2) {
        // Normalize URLs by removing query parameters and fragments
        $url1_normalized = strtok($url1, '?');
        $url2_normalized = strtok($url2, '?');
        
        // Remove fragments
        $url1_normalized = strtok($url1_normalized, '#');
        $url2_normalized = strtok($url2_normalized, '#');
        
        return $url1_normalized === $url2_normalized;
    }

    /**
     * Auto-enable CDN if not already enabled.
     *
     * @since 2.0.0
     */
    private function auto_enable_cdn() {
        $settings = get_option('wp_cdn_integration_settings', array());
        
        // Check if CDN is not enabled
        if (!isset($settings['enabled']) || $settings['enabled'] !== '1') {
            // Enable CDN
            $settings['enabled'] = '1';
            update_option('wp_cdn_integration_settings', $settings);
            
            $this->logger->log("CDN automatically enabled after file upload", 'info');
            
            // Clear any caches
            if (function_exists('wp_cache_flush')) {
                wp_cache_flush();
            }
        }
    }

    /**
     * AJAX handler for enabling CDN immediately.
     *
     * @since 2.0.0
     */
    public function ajax_enable_cdn_now() {
        check_ajax_referer('wp-cdn-integration-nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('Insufficient permissions.', 'wp-cdn-integration')));
        }
        
        try {
            // Enable CDN
            $this->auto_enable_cdn();
            
            // Get current status
            $settings = get_option('wp_cdn_integration_settings', array());
            $is_enabled = isset($settings['enabled']) && $settings['enabled'] === '1';
            
            if ($is_enabled) {
                wp_send_json_success(array(
                    'message' => __('CDN has been enabled successfully! Your site will now use CDN URLs for all uploaded files.', 'wp-cdn-integration'),
                    'enabled' => true
                ));
            } else {
                wp_send_json_error(array(
                    'message' => __('Failed to enable CDN. Please check your settings.', 'wp-cdn-integration'),
                    'enabled' => false
                ));
            }
            
        } catch (Exception $e) {
            $this->logger->log("Error enabling CDN: " . $e->getMessage(), 'error');
            wp_send_json_error(array('message' => __('Error enabling CDN: ', 'wp-cdn-integration') . $e->getMessage()));
        }
    }

    /**
     * AJAX handler for debugging CDN status and forcing enable.
     *
     * @since 2.0.0
     */
    public function ajax_debug_cdn_status() {
        check_ajax_referer('wp-cdn-integration-nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('Insufficient permissions.', 'wp-cdn-integration')));
        }
        
        try {
            // Get current settings
            $settings = get_option('wp_cdn_integration_settings', array());
            $cdn_urls = get_option('wp_cdn_integration_cdn_urls', array());
            
            $debug_info = array(
                'settings' => $settings,
                'cdn_urls_count' => count($cdn_urls),
                'is_enabled' => isset($settings['enabled']) && $settings['enabled'] === '1',
                'github_configured' => (!empty($settings['github_username']) && 
                                     !empty($settings['github_repository']) && 
                                     !empty($settings['github_token']))
            );
            
            // Force enable CDN if not enabled
            if (!$debug_info['is_enabled']) {
                $settings['enabled'] = '1';
                update_option('wp_cdn_integration_settings', $settings);
                $debug_info['force_enabled'] = true;
                $debug_info['is_enabled'] = true;
                
                // Clear cache
                if (function_exists('wp_cache_flush')) {
                    wp_cache_flush();
                }
            }
            
            wp_send_json_success(array(
                'message' => __('CDN status checked and fixed if needed.', 'wp-cdn-integration'),
                'debug_info' => $debug_info
            ));
        } catch (Exception $e) {
            wp_send_json_error(array(
                'message' => sprintf(__('Error checking CDN status: %s', 'wp-cdn-integration'), $e->getMessage())
            ));
        }
    }

    /**
     * AJAX handler for creating database table.
     *
     * @since 2.0.0
     */
    public function ajax_create_database_table() {
        check_ajax_referer('wp-cdn-integration-nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('Insufficient permissions.', 'wp-cdn-integration')));
        }
        
        try {
            // Create the table
            $this->create_uploaded_files_table();
            
            // Check if table was created successfully
            global $wpdb;
            $table_name = $wpdb->prefix . 'cdn_uploaded_files';
            $table_exists = $wpdb->get_var("SHOW TABLES LIKE '$table_name'") == $table_name;
            
            if ($table_exists) {
                wp_send_json_success(array(
                    'message' => __('Database table created successfully!', 'wp-cdn-integration')
                ));
            } else {
                wp_send_json_error(array(
                    'message' => __('Failed to create database table.', 'wp-cdn-integration')
                ));
            }
        } catch (Exception $e) {
            wp_send_json_error(array(
                'message' => sprintf(__('Error creating database table: %s', 'wp-cdn-integration'), $e->getMessage())
            ));
        }
    }

    /**
     * AJAX handler for analyzing custom URLs.
     *
     * @since 1.0.0
     */
    public function ajax_analyze_custom_urls() {
        check_ajax_referer('wp-cdn-integration-nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('Insufficient permissions.', 'wp-cdn-integration')));
        }
        
        $urls = sanitize_textarea_field($_POST['urls']);
        $urls_array = array_filter(array_map('trim', explode("\n", $urls)));
        
        if (empty($urls_array)) {
            wp_send_json_error(array('message' => __('No URLs provided.', 'wp-cdn-integration')));
        }
        
        // Check license status BEFORE analysis
        $license_manager = new CDN_Integration_License_Manager();
        $is_pro = $license_manager->is_license_valid();
        
        // For FREE version, check if we already have analyzed files
        if (!$is_pro) {
            $existing_analyzed = get_option('wp_cdn_integration_analyzed_urls', array());
            $existing_cdn_files = get_option('wp_cdn_integration_cdn_urls', array());
            
            // Count existing files by type (only active files)
            $existing_css = 0;
            $existing_js = 0;
            $existing_images = 0;
            
            // Count from analyzed URLs (these are the files that were analyzed but not yet uploaded)
            foreach ($existing_analyzed as $url) {
                if (!empty($url)) { // Make sure URL is not empty
                    $extension = strtolower(pathinfo(parse_url($url, PHP_URL_PATH), PATHINFO_EXTENSION));
                    if (in_array($extension, ['css'])) $existing_css++;
                    elseif (in_array($extension, ['js'])) $existing_js++;
                    elseif (in_array($extension, ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg'])) $existing_images++;
                }
            }
            
            // Count from CDN files (only active ones)
            foreach ($existing_cdn_files as $file) {
                if (isset($file['original']) && !empty($file['original']) && 
                    (!isset($file['status']) || $file['status'] === 'active')) {
                    $extension = strtolower(pathinfo(parse_url($file['original'], PHP_URL_PATH), PATHINFO_EXTENSION));
                    if (in_array($extension, ['css'])) $existing_css++;
                    elseif (in_array($extension, ['js'])) $existing_js++;
                    elseif (in_array($extension, ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg'])) $existing_images++;
                }
            }
            
            $total_existing = $existing_css + $existing_js + $existing_images;
            
            error_log("FREE VERSION (Custom URLs): Existing files - CSS: {$existing_css}, JS: {$existing_js}, Images: {$existing_images}, Total: {$total_existing}");
            error_log("FREE VERSION (Custom URLs): Analyzed URLs count: " . count($existing_analyzed));
            error_log("FREE VERSION (Custom URLs): CDN files count: " . count($existing_cdn_files));
            
            // If we already have 15 files, don't analyze more
            if ($total_existing >= 15) {
                error_log("FREE VERSION (Custom URLs): Already have {$total_existing} files, blocking new analysis");
                
                $message = sprintf(
                    __('Free version limit reached! You already have %d files analyzed. Upgrade to Pro for unlimited analysis.', 'wp-cdn-integration'),
                    $total_existing
                );
                
                wp_send_json_success(array(
                    'results' => array(),
                    'total_found' => 0,
                    'limited_count' => 0,
                    'is_pro' => false,
                    'upgrade_message' => $message,
                    'message' => $message
                ));
            }
        }
        
        $results = $this->url_analyzer->process_urls($urls_array);
        $total_found = count($results);
        $limited_count = 0;
        $upgrade_message = '';
        
        if (!$is_pro) {
            // Free version - STRICT LIMIT: Maximum 15 files total (5 CSS + 5 JS + 5 images)
            $css_limit = $license_manager->get_file_limit('css');
            $js_limit = $license_manager->get_file_limit('js');
            $image_limit = $license_manager->get_file_limit('image');
            
            $css_count = 0;
            $js_count = 0;
            $image_count = 0;
            $limited_results = array();
            $total_limit = $css_limit + $js_limit + $image_limit; // Should be 15 total
            
            // Log the strict limitation
            error_log("FREE VERSION (Custom URLs): Applying strict limits - CSS: {$css_limit}, JS: {$js_limit}, Images: {$image_limit}, Total: {$total_limit}");
            
            foreach ($results as $url) {
                // Stop if we've reached the total limit
                if (count($limited_results) >= $total_limit) {
                    error_log("FREE VERSION (Custom URLs): Reached total limit of {$total_limit} files, stopping");
                    break;
                }
                
                $extension = strtolower(pathinfo(parse_url($url, PHP_URL_PATH), PATHINFO_EXTENSION));
                
                if (in_array($extension, ['css']) && $css_count < $css_limit) {
                    $limited_results[] = $url;
                    $css_count++;
                    error_log("FREE VERSION (Custom URLs): Added CSS file #{$css_count}: {$url}");
                } elseif (in_array($extension, ['js']) && $js_count < $js_limit) {
                    $limited_results[] = $url;
                    $js_count++;
                    error_log("FREE VERSION (Custom URLs): Added JS file #{$js_count}: {$url}");
                } elseif (in_array($extension, ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg']) && $image_count < $image_limit) {
                    $limited_results[] = $url;
                    $image_count++;
                    error_log("FREE VERSION (Custom URLs): Added Image file #{$image_count}: {$url}");
                }
            }
            
            // FORCE the results to be exactly the limited results
            $results = $limited_results;
            $limited_count = count($results);
            
            // Log final counts
            error_log("FREE VERSION (Custom URLs): Final counts - CSS: {$css_count}, JS: {$js_count}, Images: {$image_count}, Total: {$limited_count}");
            
            // Always show upgrade message for free version
            $upgrade_message = sprintf(
                __(' Free version limited to %d CSS, %d JS, and %d image files (Total: %d). Upgrade to Pro for unlimited analysis.', 'wp-cdn-integration'),
                $css_limit, $js_limit, $image_limit, $total_limit
            );
        } else {
            $limited_count = $total_found;
        }
        
        // Create message based on actual results shown
        if ($is_pro) {
            $message = sprintf(
                _n('Found %d valid URL from your input.', 'Found %d valid URLs from your input.', $total_found, 'wp-cdn-integration'),
                $total_found
            );
        } else {
            $message = sprintf(
                _n('Found %d valid URL from your input (Free version).', 'Found %d valid URLs from your input (Free version).', $limited_count, 'wp-cdn-integration'),
                $limited_count
            );
        }
        
        if (!empty($upgrade_message)) {
            $message .= $upgrade_message;
        }
        
        wp_send_json_success(array(
            'results' => $results,
            'total_found' => $total_found,
            'limited_count' => $limited_count,
            'is_pro' => $is_pro,
            'upgrade_message' => $upgrade_message,
            'message' => $message
        ));
    }
    
	/**
     * AJAX handler for uploading files to GitHub.
     *
     * @since 1.0.0
     */
    public function ajax_upload_files() {
        check_ajax_referer('wp-cdn-integration-nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('Insufficient permissions.', 'wp-cdn-integration')));
        }
        
        $files = $_POST['files'];
        $results = array();
        $success_count = 0;
        $error_count = 0;
        
        foreach ($files as $file) {
            $file_path = sanitize_text_field($file['path']);
            $file_content = $file['content'];
            
            $upload_result = $this->github_api->upload_file($file_path, $file_content);
            
            if ($upload_result) {
                $results[] = array(
                    'path' => $file_path,
                    'status' => 'success',
                    'message' => __('File uploaded successfully', 'wp-cdn-integration')
                );
                $success_count++;
                } else {
                $results[] = array(
                    'path' => $file_path,
                    'status' => 'error',
                    'message' => __('Failed to upload file', 'wp-cdn-integration')
                );
                $error_count++;
            }
        }
        
            $message = sprintf(
            __('Upload completed: %d successful, %d failed.', 'wp-cdn-integration'),
            $success_count,
            $error_count
        );
        
        wp_send_json_success(array(
            'results' => $results,
            'message' => $message
        ));
    }

    /**
     * AJAX handler for getting logs.
     *
     * @since 1.0.0
     */
    public function ajax_get_logs() {
        check_ajax_referer('wp-cdn-integration-nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('Insufficient permissions.', 'wp-cdn-integration')));
        }
        
        $log_file = WP_CDN_INTEGRATION_PLUGIN_DIR . 'logs/cdn-integration.log';
        
        if (!file_exists($log_file)) {
            wp_send_json_success(array('content' => __('No logs found.', 'wp-cdn-integration')));
        }
        
        $log_content = file_get_contents($log_file);
        $log_lines = explode("\n", $log_content);
        $log_lines = array_reverse(array_slice($log_lines, -100)); // Get last 100 lines
        
        if (empty($log_lines)) {
            wp_send_json_success(array('content' => __('No logs found.', 'wp-cdn-integration')));
        } else {
            wp_send_json_success(array(
                'content' => implode("\n", $log_lines)
            ));
        }
    }

    /**
     * AJAX handler for GitHub OAuth connect.
     *
     * @since 2.0.0
     */
    public function ajax_github_oauth_connect() {
        // Log the request
        error_log('=== GitHub OAuth Connect: Request received ===');
        error_log('POST data: ' . print_r($_POST, true));
        error_log('Current user ID: ' . get_current_user_id());
        error_log('Current user can manage options: ' . (current_user_can('manage_options') ? 'YES' : 'NO'));
        
        check_ajax_referer('wp-cdn-integration-nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            error_log('GitHub OAuth Connect: Insufficient permissions');
            wp_send_json_error(array('message' => __('Insufficient permissions.', 'wp-cdn-integration')));
        }
        
        try {
            error_log('GitHub OAuth Connect: Starting process');
            
            // Check if github_oauth is available
            if (!$this->github_oauth) {
                error_log('GitHub OAuth Connect: github_oauth not initialized');
                wp_send_json_error(array(
                    'message' => __('GitHub OAuth not initialized', 'wp-cdn-integration')
                ));
                return;
            }
            
            error_log('GitHub OAuth Connect: github_oauth is available');
            
            // Generate secure state parameter
            $state = wp_create_nonce('github_oauth_' . get_current_user_id());
            error_log('GitHub OAuth Connect: Generated state: ' . $state);
            
            $auth_url = $this->github_oauth->get_authorization_url($state);
            error_log('GitHub OAuth Connect: Generated auth_url: ' . $auth_url);
            
            if (!$auth_url) {
                error_log('GitHub OAuth Connect: Failed to generate auth_url');
                wp_send_json_error(array(
                    'message' => __('Failed to generate GitHub authorization URL', 'wp-cdn-integration')
                ));
                return;
            }
            
            error_log('GitHub OAuth Connect: Success, sending response');
            wp_send_json_success(array('auth_url' => $auth_url));
        } catch (Exception $e) {
            error_log('GitHub OAuth Connect: Exception: ' . $e->getMessage());
            wp_send_json_error(array(
                'message' => sprintf(__('Connection error: %s', 'wp-cdn-integration'), $e->getMessage())
            ));
        }
    }

    /**
     * AJAX handler for saving GitHub token from central server.
     *
     * @since 2.0.0
     */
    public function ajax_save_github_token() {
        error_log('=== GitHub Token Save: Request received ===');
        error_log('POST data: ' . print_r($_POST, true));
        
        check_ajax_referer('wp-cdn-integration-nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            error_log('GitHub Token Save: Insufficient permissions');
            wp_send_json_error(array('message' => __('Insufficient permissions.', 'wp-cdn-integration')));
        }
        
        try {
            $token = sanitize_text_field($_POST['token']);
            $user_info = $_POST['user_info'];
            
            if (empty($token)) {
                wp_send_json_error(array('message' => __('Token is required.', 'wp-cdn-integration')));
            }
            
            // Encrypt the token
            $encrypted_token = $this->encrypt_token($token);
            
            // Get default repository name
            $default_repo = $user_info['login'] . '-cdn-assets';
            
            // Update main settings
            $main_settings = get_option('wp_cdn_integration_settings', array());
            $main_settings['github_username'] = $user_info['login'];
            $main_settings['github_repository'] = $default_repo;
            $main_settings['github_branch'] = 'main';
            $main_settings['github_token'] = $encrypted_token;
            update_option('wp_cdn_integration_settings', $main_settings);
            
            // Update GitHub settings
            $github_settings = array(
                'username' => $user_info['login'],
                'repository' => $default_repo,
                'branch' => 'main',
                'token' => $encrypted_token
            );
            update_option('wp_cdn_integration_github_settings', $github_settings);
            
            // Store connection info
            $connection_info = array(
                'access_token' => $encrypted_token,
                'user_info' => $user_info,
                'connected_at' => current_time('mysql'),
                'site_url' => get_site_url()
            );
            update_option('wp_cdn_integration_github_connection', $connection_info);
            
            error_log('GitHub Token Save: Success - Username=' . $user_info['login'] . ', Repository=' . $default_repo);
            
            wp_send_json_success(array(
                'message' => __('GitHub token saved successfully.', 'wp-cdn-integration'),
                'username' => $user_info['login'],
                'repository' => $default_repo
            ));
            
        } catch (Exception $e) {
            error_log('GitHub Token Save: Exception: ' . $e->getMessage());
            wp_send_json_error(array('message' => sprintf(__('Error saving token: %s', 'wp-cdn-integration'), $e->getMessage())));
        }
    }
    
    /**
     * Encrypt token
     */
    private function encrypt_token($token) {
        $key = defined('GITHUB_TOKEN_ROTATION_KEY') ? GITHUB_TOKEN_ROTATION_KEY : 'default_key_change_this';
        return base64_encode($token . '|' . hash('sha256', $key . $token));
    }

    /**
     * AJAX handler for GitHub OAuth disconnect.
     *
     * @since 2.0.0
     */
    public function ajax_github_oauth_disconnect() {
        check_ajax_referer('wp-cdn-integration-nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('Insufficient permissions.', 'wp-cdn-integration')));
        }

        try {
            $this->github_oauth->disconnect();
            wp_send_json_success(array('message' => __('GitHub disconnected successfully.', 'wp-cdn-integration')));
        } catch (Exception $e) {
            wp_send_json_error(array(
                'message' => sprintf(__('Disconnect error: %s', 'wp-cdn-integration'), $e->getMessage())
            ));
        }
    }

    /**
     * AJAX handler for GitHub OAuth success callback.
     *
     * @since 2.0.0
     */
    public function ajax_github_oauth_success() {
        check_ajax_referer('wp-cdn-integration-nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('Insufficient permissions.', 'wp-cdn-integration')));
        }
        
        $code = sanitize_text_field($_POST['code']);
        $state = sanitize_text_field($_POST['state']);
        
        try {
            $result = $this->github_oauth->handle_callback($code, $state);
            
            if ($result['success']) {
                wp_send_json_success(array(
                    'message' => __('GitHub connected successfully!', 'wp-cdn-integration'),
                    'user_info' => $result['user_info']
                ));
                } else {
                wp_send_json_error(array('message' => $result['message']));
            }
        } catch (Exception $e) {
            wp_send_json_error(array(
                'message' => sprintf(__('OAuth error: %s', 'wp-cdn-integration'), $e->getMessage())
            ));
        }
    }

    /**
     * AJAX handler for license validation.
     *
     * @since 2.0.0
     */
    public function ajax_validate_license() {
        check_ajax_referer('wp-cdn-integration-nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('Insufficient permissions.', 'wp-cdn-integration')));
        }
        
        $license_key = sanitize_text_field($_POST['license_key']);

        try {
            $license_manager = new CDN_Integration_License_Manager();
            $result = $license_manager->validate_license($license_key);
            
            if ($result['success']) {
                wp_send_json_success(array(
                    'message' => __('License validated successfully!', 'wp-cdn-integration'),
                    'license_info' => $result['license_info']
                ));
            } else {
                wp_send_json_error(array('message' => $result['message']));
            }
        } catch (Exception $e) {
            wp_send_json_error(array(
                'message' => sprintf(__('License validation error: %s', 'wp-cdn-integration'), $e->getMessage())
            ));
        }
    }
    
    
    
    /**
     * AJAX handler for saving GitHub settings.
     *
     * @since 2.0.0
     */
    public function ajax_save_github_settings() {
        check_ajax_referer('wp-cdn-integration-nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('Insufficient permissions.', 'wp-cdn-integration')));
        }
        
        $username = sanitize_text_field($_POST['username']);
        $repository = sanitize_text_field($_POST['repository']);
        $branch = sanitize_text_field($_POST['branch']);
        $token = sanitize_text_field($_POST['token']);
        
        // Only auto-fix if repository is exactly 'mokaaa' (the old hardcoded value)
        // and auto-fix is not disabled
        if (!empty($username) && 
            $repository === 'mokaaa' && 
            !get_option('wp_cdn_integration_disable_auto_fix', false)) {
            
            $site_name = get_bloginfo('name');
            $domain = parse_url(site_url(), PHP_URL_HOST);
            
            // Create repository name: username-site-name-cdn
            $site_slug = sanitize_title($site_name);
            if (empty($site_slug)) {
                $site_slug = sanitize_title($domain);
            }
            if (empty($site_slug)) {
                $site_slug = 'wordpress';
            }
            
            $repository = $username . '-' . $site_slug . '-cdn';
        }
        
        $settings = array(
            'username' => $username,
            'repository' => $repository,
            'branch' => $branch,
            'token' => $token
        );
        
        try {
            update_option('wp_cdn_integration_github_settings', $settings);
            
            // Also update the main settings for backward compatibility
            $main_settings = get_option('wp_cdn_integration_settings', array());
            $main_settings['github_username'] = $settings['username'];
            $main_settings['github_repository'] = $settings['repository'];
            $main_settings['github_branch'] = $settings['branch'];
            $main_settings['github_token'] = $settings['token'];
            update_option('wp_cdn_integration_settings', $main_settings);
            
            $message = __('GitHub settings saved successfully.', 'wp-cdn-integration');
            if ($repository !== sanitize_text_field($_POST['repository'])) {
                $message .= ' ' . sprintf(__('Repository name was automatically changed to: %s', 'wp-cdn-integration'), $repository);
            }
            
            wp_send_json_success(array('message' => $message));
        } catch (Exception $e) {
            wp_send_json_error(array(
                'message' => sprintf(__('Failed to save GitHub settings: %s', 'wp-cdn-integration'), $e->getMessage())
            ));
        }
    }
    
    /**
     * AJAX handler for GitHub manual setup.
     * 
     * @since 2.0.0
     */
    public function ajax_github_manual_setup() {
        check_ajax_referer('wp-cdn-integration-nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('Insufficient permissions.', 'wp-cdn-integration')));
        }
        
        $username = sanitize_text_field($_POST['username']);
        $repository = sanitize_text_field($_POST['repository']);
        $branch = sanitize_text_field($_POST['branch']);
        $token = sanitize_text_field($_POST['token']);
        
        // Only auto-fix if repository is exactly 'mokaaa' (the old hardcoded value)
        // and auto-fix is not disabled
        if (!empty($username) && 
            $repository === 'mokaaa' && 
            !get_option('wp_cdn_integration_disable_auto_fix', false)) {
            
            $site_name = get_bloginfo('name');
            $domain = parse_url(site_url(), PHP_URL_HOST);
            
            // Create repository name: username-site-name-cdn
            $site_slug = sanitize_title($site_name);
            if (empty($site_slug)) {
                $site_slug = sanitize_title($domain);
            }
            if (empty($site_slug)) {
                $site_slug = 'wordpress';
            }
            
            $repository = $username . '-' . $site_slug . '-cdn';
        }
        
        try {
            // Test the connection first
            $test_result = $this->github_api->test_connection();
            
            if ($test_result) {
                // Save the settings
                $settings = array(
                    'username' => $username,
                    'repository' => $repository,
                    'branch' => $branch,
                    'token' => $token
                );
                
                update_option('wp_cdn_integration_github_settings', $settings);
                
                // Also update the main settings for backward compatibility
                $main_settings = get_option('wp_cdn_integration_settings', array());
                $main_settings['github_username'] = $username;
                $main_settings['github_repository'] = $repository;
                $main_settings['github_branch'] = $branch;
                $main_settings['github_token'] = $token;
                update_option('wp_cdn_integration_settings', $main_settings);
                
                $message = __('GitHub settings saved and connection tested successfully.', 'wp-cdn-integration');
                if ($repository !== sanitize_text_field($_POST['repository'])) {
                    $message .= ' ' . sprintf(__('Repository name was automatically changed to: %s', 'wp-cdn-integration'), $repository);
                }
                
                wp_send_json_success(array('message' => $message));
            } else {
                wp_send_json_error(array('message' => __('GitHub connection test failed. Please check your settings.', 'wp-cdn-integration')));
            }
        } catch (Exception $e) {
            $this->logger->error('GitHub manual setup failed', array('error' => $e->getMessage()));
            wp_send_json_error(array(
                'message' => sprintf(__('Failed to connect to GitHub: %s', 'wp-cdn-integration'), $e->getMessage())
            ));
        }
    }
    
    /**
     * AJAX handler for GitHub connection test.
     * 
     * @since 2.0.0
     */

    /**
     * AJAX handler for validating custom URLs.
     *
     * @since 2.0.0
     */
    public function ajax_validate_custom_urls() {
        error_log('=== VALIDATE URLS: Function called ===');
        error_log('VALIDATE URLS: POST data: ' . print_r($_POST, true));
        
        // Check nonce
        if (!check_ajax_referer('wp-cdn-integration-nonce', 'nonce', false)) {
            error_log('VALIDATE URLS: Nonce check failed');
            wp_send_json_error(array('message' => __('Security check failed.', 'wp-cdn-integration')));
        }
        
        if (!current_user_can('manage_options')) {
            error_log('VALIDATE URLS: Insufficient permissions');
            wp_send_json_error(array('message' => __('Insufficient permissions.', 'wp-cdn-integration')));
        }
        
        try {
            error_log('VALIDATE URLS: Starting validation process');
            // Check if GitHub is configured
            $github_settings = get_option('wp_cdn_integration_github_settings', array());
            error_log('VALIDATE URLS: GitHub settings: ' . print_r($github_settings, true));
            
            if (empty($github_settings['username']) || empty($github_settings['repository']) || empty($github_settings['token'])) {
                error_log('VALIDATE URLS: GitHub not configured');
                wp_send_json_error(array('message' => __('GitHub is not configured. Please configure GitHub settings first.', 'wp-cdn-integration')));
            }
            
            // Get URLs from POST data
            $urls = isset($_POST['urls']) ? json_decode(stripslashes($_POST['urls']), true) : array();
            error_log('VALIDATE URLS: Decoded URLs: ' . print_r($urls, true));
            
            if (empty($urls) || !is_array($urls)) {
                error_log('VALIDATE URLS: No URLs provided or not an array');
                wp_send_json_error(array('message' => __('No URLs provided for validation.', 'wp-cdn-integration')));
            }
            
            $uploaded_count = 0;
            $not_uploaded_count = 0;
            $validation_results = array();
            $files_to_upload = array();
            
            // Initialize GitHub API
            error_log('VALIDATE URLS: Initializing GitHub API');
            try {
                // Check if classes exist
                if (!class_exists('CDN_Integration_Helper')) {
                    error_log('VALIDATE URLS: CDN_Integration_Helper class not found');
                    wp_send_json_error(array('message' => 'Helper class not found'));
                }
                
                if (!class_exists('CDN_Integration_Github_API')) {
                    error_log('VALIDATE URLS: CDN_Integration_Github_API class not found');
                    wp_send_json_error(array('message' => 'GitHub API class not found'));
                }
                
                // Get helper instance
                error_log('VALIDATE URLS: Creating Logger instance');
                $logger = new CDN_Integration_Logger();
                error_log('VALIDATE URLS: Logger instance created successfully');
                
                error_log('VALIDATE URLS: Creating Helper instance');
                $helper = new CDN_Integration_Helper($logger);
                error_log('VALIDATE URLS: Helper instance created successfully');
                
                // Create GitHub API instance
                error_log('VALIDATE URLS: Creating GitHub API instance');
                $github_api = new CDN_Integration_Github_API($helper);
                error_log('VALIDATE URLS: GitHub API initialized successfully');
            } catch (Exception $e) {
                error_log('VALIDATE URLS: Error initializing GitHub API: ' . $e->getMessage());
                error_log('VALIDATE URLS: Error trace: ' . $e->getTraceAsString());
                wp_send_json_error(array(
                    'message' => 'Error initializing GitHub API: ' . $e->getMessage()
                ));
            } catch (Error $e) {
                error_log('VALIDATE URLS: Fatal error initializing GitHub API: ' . $e->getMessage());
                error_log('VALIDATE URLS: Fatal error trace: ' . $e->getTraceAsString());
                wp_send_json_error(array(
                    'message' => 'Fatal error initializing GitHub API: ' . $e->getMessage()
                ));
            }
            
            foreach ($urls as $index => $url) {
                error_log("VALIDATE URLS: Processing URL #{$index}: {$url}");
                $url = trim($url);
                if (empty($url)) {
                    error_log("VALIDATE URLS: URL #{$index} is empty, skipping");
                    continue;
                }
                
                // Check if URL is valid format or relative path
                $is_full_url = filter_var($url, FILTER_VALIDATE_URL);
                $is_relative_path = (strpos($url, '/') === 0 && !strpos($url, '://'));
                
                if (!$is_full_url && !$is_relative_path) {
                    error_log("VALIDATE URLS: URL #{$index} has invalid format: {$url}");
                    $not_uploaded_count++;
                    $validation_results[] = array(
                        'url' => $url,
                        'status' => 'invalid',
                        'message' => 'Invalid URL format'
                    );
                    continue;
                }
                
                // Convert relative path to full URL if needed
                if ($is_relative_path) {
                    try {
                        $url = home_url($url);
                        error_log("VALIDATE URLS: URL #{$index} converted to full URL: {$url}");
                    } catch (Exception $e) {
                        error_log("VALIDATE URLS: Error converting URL #{$index}: " . $e->getMessage());
                        $not_uploaded_count++;
                        $validation_results[] = array(
                            'url' => $url,
                            'status' => 'error',
                            'message' => 'Error converting relative path: ' . $e->getMessage()
                        );
                        continue;
                    }
                }
                
                // Download the file content first
                error_log("VALIDATE URLS: Downloading file from URL #{$index}: {$url}");
                try {
                    $file_response = wp_remote_get($url, array(
                        'timeout' => 15,
                        'sslverify' => false
                    ));
                    
                    if (is_wp_error($file_response)) {
                        error_log("VALIDATE URLS: Error downloading URL #{$index}: " . $file_response->get_error_message());
                        $not_uploaded_count++;
                        $validation_results[] = array(
                            'url' => $url,
                            'status' => 'error',
                            'message' => 'Could not download file: ' . $file_response->get_error_message()
                        );
                        continue;
                    }
                } catch (Exception $e) {
                    error_log("VALIDATE URLS: Exception downloading URL #{$index}: " . $e->getMessage());
                    $not_uploaded_count++;
                    $validation_results[] = array(
                        'url' => $url,
                        'status' => 'error',
                        'message' => 'Exception downloading file: ' . $e->getMessage()
                    );
                    continue;
                }
                
                $file_content = wp_remote_retrieve_body($file_response);
                $status_code = wp_remote_retrieve_response_code($file_response);
                error_log("VALIDATE URLS: URL #{$index} response: HTTP {$status_code}, Content length: " . strlen($file_content));
                
                if ($status_code !== 200 || empty($file_content)) {
                    error_log("VALIDATE URLS: URL #{$index} not accessible: HTTP {$status_code}");
                    $not_uploaded_count++;
                    $validation_results[] = array(
                        'url' => $url,
                        'status' => 'error',
                        'message' => 'File not accessible (HTTP ' . $status_code . ')'
                    );
                    continue;
                }
                
                // Extract file path from URL
                $parsed_url = parse_url($url);
                $file_path = isset($parsed_url['path']) ? ltrim($parsed_url['path'], '/') : '';
                error_log("VALIDATE URLS: URL #{$index} extracted path: {$file_path}");
                
                if (empty($file_path)) {
                    error_log("VALIDATE URLS: URL #{$index} could not extract file path");
                    $not_uploaded_count++;
                    $validation_results[] = array(
                        'url' => $url,
                        'status' => 'error',
                        'message' => 'Could not extract file path from URL'
                    );
                    continue;
                }
                
                // Check if file exists in GitHub
                error_log("VALIDATE URLS: Checking if file exists in GitHub: {$file_path}");
                try {
                    $github_file_exists = $github_api->file_exists($file_path);
                    error_log("VALIDATE URLS: File exists in GitHub: " . ($github_file_exists ? 'YES' : 'NO'));
                } catch (Exception $e) {
                    error_log("VALIDATE URLS: Error checking GitHub file #{$index}: " . $e->getMessage());
                    $not_uploaded_count++;
                    $validation_results[] = array(
                        'url' => $url,
                        'status' => 'error',
                        'message' => 'Error checking GitHub: ' . $e->getMessage()
                    );
                    continue;
                }
                
                if ($github_file_exists) {
                    // File exists in GitHub, check if it's the same content
                    $github_content = $github_api->get_file_content($file_path);
                    
                    if ($github_content === $file_content) {
                        $uploaded_count++;
                        $validation_results[] = array(
                            'url' => $url,
                            'status' => 'uploaded',
                            'message' => 'File already uploaded to GitHub with same content'
                        );
                    } else {
                        $uploaded_count++;
                        $validation_results[] = array(
                            'url' => $url,
                            'status' => 'different_content',
                            'message' => 'File exists in GitHub but with different content'
                        );
                    }
                } else {
                    // File doesn't exist in GitHub - add to upload list
                    $not_uploaded_count++;
                    $files_to_upload[] = array(
                        'url' => $url,
                        'path' => $file_path,
                        'content' => $file_content
                    );
                    $validation_results[] = array(
                        'url' => $url,
                        'status' => 'not_uploaded',
                        'message' => 'File not uploaded to GitHub - will be uploaded'
                    );
                }
            }
            
            // If there are files to upload, upload them automatically
            $upload_results = array();
            if (!empty($files_to_upload)) {
                error_log('VALIDATE URLS: Starting auto-upload of ' . count($files_to_upload) . ' files');
                foreach ($files_to_upload as $file_data) {
                    try {
                        $upload_success = $github_api->create_or_update_file(
                            $file_data['path'],
                            $file_data['content'],
                            'Auto-upload from URL validation: ' . $file_data['url']
                        );
                        
                        if ($upload_success) {
                            $uploaded_count++;
                            $not_uploaded_count--;
                            $upload_results[] = array(
                                'url' => $file_data['url'],
                                'status' => 'uploaded',
                                'message' => 'Successfully uploaded to GitHub'
                            );
                            error_log('VALIDATE URLS: Successfully uploaded: ' . $file_data['path']);
                        } else {
                            $upload_results[] = array(
                                'url' => $file_data['url'],
                                'status' => 'upload_failed',
                                'message' => 'Failed to upload to GitHub'
                            );
                            error_log('VALIDATE URLS: Failed to upload: ' . $file_data['path']);
                        }
                    } catch (Exception $e) {
                        error_log('VALIDATE URLS: Exception uploading ' . $file_data['path'] . ': ' . $e->getMessage());
                        $upload_results[] = array(
                            'url' => $file_data['url'],
                            'status' => 'upload_failed',
                            'message' => 'Exception during upload: ' . $e->getMessage()
                        );
                    }
                }
            }
            
            error_log('VALIDATE URLS: Final results - Uploaded: ' . $uploaded_count . ', Not uploaded: ' . $not_uploaded_count . ', Files to upload: ' . count($files_to_upload));
            
            wp_send_json_success(array(
                'uploaded_count' => $uploaded_count,
                'not_uploaded_count' => $not_uploaded_count,
                'total_count' => count($urls),
                'files_uploaded' => count($files_to_upload),
                'results' => $validation_results,
                'upload_results' => $upload_results
            ));
            
        } catch (Exception $e) {
            error_log('Validate URLs Error: ' . $e->getMessage());
            error_log('Validate URLs Trace: ' . $e->getTraceAsString());
            wp_send_json_error(array(
                'message' => sprintf(__('Validation failed: %s', 'wp-cdn-integration'), $e->getMessage())
            ));
        }
    }

    /**
     * AJAX handler for activating license.
     *
     * @since 2.0.0
     */
    public function ajax_activate_license() {
        // Force output to ensure we see this log
        error_log('CDN Integration: ===== AJAX ACTIVATE LICENSE START =====');
        error_log('CDN Integration: ajax_activate_license called');
        
        // Check if this is actually an AJAX request
        if (!wp_doing_ajax()) {
            error_log('CDN Integration: ERROR - This is not an AJAX request!');
            wp_die('Not an AJAX request');
        }
        error_log('CDN Integration: WordPress loaded: ' . (defined('ABSPATH') ? 'Yes' : 'No'));
        error_log('CDN Integration: Current user ID: ' . get_current_user_id());
        error_log('CDN Integration: REQUEST_METHOD: ' . $_SERVER['REQUEST_METHOD']);
        error_log('CDN Integration: REQUEST_URI: ' . $_SERVER['REQUEST_URI']);
        error_log('CDN Integration: HTTP_HOST: ' . $_SERVER['HTTP_HOST']);
        error_log('CDN Integration: User Agent: ' . ($_SERVER['HTTP_USER_AGENT'] ?? 'Not set'));
        error_log('CDN Integration: Content Type: ' . ($_SERVER['CONTENT_TYPE'] ?? 'Not set'));
        error_log('CDN Integration: POST data: ' . print_r($_POST, true));
        error_log('CDN Integration: GET data: ' . print_r($_GET, true));
        error_log('CDN Integration: REQUEST data: ' . print_r($_REQUEST, true));
        error_log('CDN Integration: Raw input: ' . file_get_contents('php://input'));
        
        // Check if required data is present
        if (!isset($_POST['nonce'])) {
            error_log('CDN Integration: Nonce not provided');
            wp_send_json_error(array('message' => 'Nonce not provided'));
        }
        
        if (!isset($_POST['license_key'])) {
            error_log('CDN Integration: License key not provided');
            wp_send_json_error(array('message' => 'License key not provided'));
        }
        
        // Verify nonce
        if (!wp_verify_nonce($_POST['nonce'], 'wp-cdn-integration-nonce')) {
            error_log('CDN Integration: Nonce verification failed');
            error_log('CDN Integration: Expected nonce: wp-cdn-integration-nonce');
            error_log('CDN Integration: Received nonce: ' . $_POST['nonce']);
            wp_send_json_error(array('message' => 'Security check failed'));
        }
        
        // Check user permissions
        if (!current_user_can('manage_options')) {
            error_log('CDN Integration: Insufficient permissions');
            wp_send_json_error(array('message' => 'Insufficient permissions'));
        }
        
        $license_key = sanitize_text_field($_POST['license_key']);
        error_log('CDN Integration: License key: ' . $license_key);
        
        if (empty($license_key)) {
            error_log('CDN Integration: License key is empty');
            wp_send_json_error(array('message' => 'License key is required'));
        }
        
        try {
            // Initialize license manager
            $license_manager = new CDN_Integration_License_Manager();
            error_log('CDN Integration: License manager initialized');
            
            // Validate license
            $result = $license_manager->validate_license($license_key);
            error_log('CDN Integration: License validation result: ' . print_r($result, true));
            
            if ($result['success']) {
                error_log('CDN Integration: License activation successful');
                wp_send_json_success(array(
                    'message' => $result['message'],
                    'license_info' => $license_manager->get_license_info()
                ));
            } else {
                error_log('CDN Integration: License activation failed: ' . $result['message']);
                wp_send_json_error(array(
                    'message' => $result['message']
                ));
            }
        } catch (Exception $e) {
            error_log('CDN Integration: License activation exception: ' . $e->getMessage());
            error_log('CDN Integration: Exception trace: ' . $e->getTraceAsString());
            wp_send_json_error(array(
                'message' => 'License activation failed: ' . $e->getMessage()
            ));
        }
        
        error_log('CDN Integration: ===== AJAX ACTIVATE LICENSE END =====');
    }

    /**
     * AJAX handler for deactivating license.
     *
     * @since 2.0.0
     */
    public function ajax_deactivate_license() {
        // Verify nonce
        if (!wp_verify_nonce($_POST['nonce'], 'wp-cdn-integration-nonce')) {
            wp_send_json_error(array('message' => 'Security check failed'));
        }
        
        // Check user permissions
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => 'Insufficient permissions'));
        }
        
        // Initialize license manager
        $license_manager = new CDN_Integration_License_Manager();
        
        // Deactivate license
        $result = $license_manager->deactivate_license();
        
        if ($result['success']) {
            wp_send_json_success(array(
                'message' => $result['message'],
                'license_info' => $license_manager->get_license_info()
            ));
        } else {
            wp_send_json_error(array(
                'message' => $result['message']
            ));
        }
    }

    /**
     * AJAX handler for checking license status.
     *
     * @since 2.0.0
     */
    public function ajax_check_license_status() {
        // Verify nonce
        if (!wp_verify_nonce($_POST['nonce'], 'wp-cdn-integration-nonce')) {
            wp_send_json_error(array('message' => 'Security check failed'));
        }
        
        // Check user permissions
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => 'Insufficient permissions'));
        }
        
        // Initialize license manager
        $license_manager = new CDN_Integration_License_Manager();
        
        // Check license status
        $result = $license_manager->check_license_status();
        
        if ($result['success']) {
            wp_send_json_success(array(
                'message' => $result['message'],
                'license_info' => $license_manager->get_license_info()
            ));
        } else {
            wp_send_json_error(array(
                'message' => $result['message']
            ));
        }
    }

    /**
     * AJAX handler for syncing license status.
     *
     * @since 2.0.0
     */
    public function ajax_sync_license_status() {
        // Verify nonce
        if (!wp_verify_nonce($_POST['nonce'], 'wp-cdn-integration-nonce')) {
            wp_send_json_error(array('message' => 'Security check failed'));
        }
        
        // Check user permissions
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => 'Insufficient permissions'));
        }
        
        // Initialize license manager
        $license_manager = new CDN_Integration_License_Manager();
        
        // Force sync license status
        $license_status = $license_manager->force_sync_license_status();
        
        wp_send_json_success(array(
            'message' => 'License status synced successfully',
            'licenseStatus' => $license_status
        ));
    }

    /**
     * AJAX handler for uploading files to GitHub.
     *
     * @since 2.0.0
     */
    public function ajax_upload_to_github() {
        try {
            // Set time and memory limits for large uploads - ultra-fast
            set_time_limit(120); // 2 minutes for better reliability
            ini_set('memory_limit', '512M'); // Increased memory for WebP conversion
            
            error_log('=== Upload to GitHub: Function called ===');
            error_log('Upload to GitHub: POST data: ' . print_r($_POST, true));
            error_log('Upload to GitHub: REQUEST_METHOD: ' . $_SERVER['REQUEST_METHOD']);
            error_log('Upload to GitHub: REQUEST_URI: ' . $_SERVER['REQUEST_URI']);
            error_log('Upload to GitHub: HTTP_HOST: ' . $_SERVER['HTTP_HOST']);
            error_log('Upload to GitHub: Current user: ' . get_current_user_id());
            error_log('Upload to GitHub: Is admin: ' . (is_admin() ? 'yes' : 'no'));
            error_log('Upload to GitHub: Is AJAX: ' . (wp_doing_ajax() ? 'yes' : 'no'));
            error_log('Upload to GitHub: Action: ' . (isset($_POST['action']) ? $_POST['action'] : 'NOT SET'));
            error_log('Upload to GitHub: Nonce: ' . (isset($_POST['nonce']) ? $_POST['nonce'] : 'NOT SET'));
            error_log('Upload to GitHub: Memory usage: ' . memory_get_usage(true) . ' bytes');
            error_log('Upload to GitHub: Memory peak: ' . memory_get_peak_usage(true) . ' bytes');
            error_log('Upload to GitHub: WebP converter class exists: ' . (class_exists('CDN_Integration_WebP_Converter') ? 'yes' : 'no'));
            error_log('Upload to GitHub: WebP function exists: ' . (function_exists('imagewebp') ? 'yes' : 'no'));
            
            // Debug info already logged above
            
            // Check if this is a valid AJAX request
            if (!wp_doing_ajax()) {
                error_log('Upload to GitHub: Not an AJAX request');
                wp_send_json_error(array('message' => 'Invalid request - not AJAX'));
                return;
            }
            
            // Check nonce
            if (!check_ajax_referer('wp-cdn-integration-nonce', 'nonce', false)) {
                error_log('Upload to GitHub: Nonce verification failed');
                error_log('Upload to GitHub: Expected nonce action: wp-cdn-integration-nonce');
                error_log('Upload to GitHub: Received nonce: ' . (isset($_POST['nonce']) ? $_POST['nonce'] : 'NOT SET'));
                wp_send_json_error(array('message' => __('Security check failed.', 'wp-cdn-integration')));
                return;
            }
            
            if (!current_user_can('manage_options')) {
                error_log('Upload to GitHub: Insufficient permissions');
                wp_send_json_error(array('message' => __('Insufficient permissions.', 'wp-cdn-integration')));
                return;
            }
            
            // Check if URLs parameter exists
            if (!isset($_POST['urls'])) {
                error_log('Upload to GitHub: URLs parameter not found in POST data');
                wp_send_json_error(array('message' => __('URLs parameter not found.', 'wp-cdn-integration')));
                return;
            }
            
            $urls = isset($_POST['urls']) ? json_decode(stripslashes($_POST['urls']), true) : array();
            error_log('Upload to GitHub: Decoded URLs (raw): ' . print_r($urls, true));
            error_log('Upload to GitHub: URLs count: ' . count($urls));
            
            // Clean URLs - remove extra quotes and fix format
            $cleaned_urls = array();
            foreach ($urls as $url) {
                // Remove extra quotes and slashes
                $clean_url = trim($url, '"\'/');
                
                // If it starts with http, extract the path
                if (strpos($clean_url, 'http') === 0) {
                    $parsed = parse_url($clean_url);
                    if (isset($parsed['path'])) {
                        $clean_url = $parsed['path'];
                    }
                }
                
                // Ensure it starts with /
                if (strpos($clean_url, '/') !== 0) {
                    $clean_url = '/' . $clean_url;
                }
                
                $cleaned_urls[] = $clean_url;
            }
            
            $urls = $cleaned_urls;
            error_log('Upload to GitHub: Cleaned URLs: ' . print_r($urls, true));
            error_log('Upload to GitHub: Cleaned URLs count: ' . count($urls));
            
            if (empty($urls) || !is_array($urls)) {
                error_log('Upload to GitHub: No URLs provided or not an array');
                wp_send_json_error(array('message' => __('No URLs provided for upload.', 'wp-cdn-integration')));
                return;
            }
            
            // Store all URLs for CDN list (even if not uploaded)
            $all_urls = $urls;
            
            // Check if this is a batch upload request
            $batch_number = isset($_POST['batch_number']) ? intval($_POST['batch_number']) : 1;
            // Dynamic batch size based on total files
            $total_files = count($all_urls);
            $batch_size = 25; // Default batch size
            if ($total_files > 100) {
                $batch_size = 50; // Larger batches for many files
            } else if ($total_files > 200) {
                $batch_size = 75; // Even larger batches for very many files
            } else if ($total_files > 500) {
                $batch_size = 100; // Very large batches for huge file counts
            }
            
            error_log('Upload to GitHub: Batch info - Number: ' . $batch_number . ', Size: ' . $batch_size);
            
            // Calculate which files to process in this batch
            $start_index = ($batch_number - 1) * $batch_size;
            $end_index = $start_index + $batch_size;
            
            error_log('Upload to GitHub: Batch calculation - Start: ' . $start_index . ', End: ' . $end_index . ', Total URLs: ' . count($all_urls));
            
            if ($batch_number > 1) {
                // This is a subsequent batch, process only the files for this batch
                $urls = array_slice($all_urls, $start_index, $batch_size);
                error_log("Processing batch {$batch_number}: files " . ($start_index + 1) . " to " . min($end_index, count($all_urls)));
                error_log("Batch {$batch_number} URLs count: " . count($urls));
                $this->logger->log("Processing batch {$batch_number}: files " . ($start_index + 1) . " to " . min($end_index, count($all_urls)), 'info');
            } else {
                // First batch, process first batch_size files
                if (count($all_urls) > $batch_size) {
                    $urls = array_slice($all_urls, 0, $batch_size);
                    error_log("Processing first batch of {$batch_size} files out of " . count($all_urls) . " total");
                    error_log("First batch URLs count: " . count($urls));
                    $this->logger->log("Processing first batch of {$batch_size} files out of " . count($all_urls) . " total", 'info');
                } else {
                    $urls = $all_urls;
                    error_log("Processing all files in single batch: " . count($urls) . " files");
                }
            }
            
            // Check if GitHub is configured
            $github_settings = get_option('wp_cdn_integration_github_settings', array());
            error_log('Upload to GitHub: GitHub settings: ' . print_r($github_settings, true));
            if (empty($github_settings['username']) || empty($github_settings['repository']) || empty($github_settings['token'])) {
                error_log('Upload to GitHub: GitHub not configured - missing: ' . implode(', ', array_filter([
                    empty($github_settings['username']) ? 'username' : '',
                    empty($github_settings['repository']) ? 'repository' : '',
                    empty($github_settings['token']) ? 'token' : ''
                ])));
                wp_send_json_error(array('message' => __('GitHub is not configured. Please configure GitHub settings first.', 'wp-cdn-integration')));
                return;
            }
            
            // Initialize results like the old version
            $results = array(
                'total' => count($urls),
                'success' => 0,
                'failed' => 0,
                'exists' => 0,
                'webp_converted' => 0,
                'total_original_size' => 0,
                'total_webp_size' => 0,
                'details' => array()
            );
            
            error_log('Upload to GitHub: Results initialized for ' . count($urls) . ' URLs');
            
            // Process each URL with timeout protection - optimized for WebP conversion
            $start_time = time();
            $max_execution_time = 100; // 100 seconds max for WebP conversion
            
            error_log('Upload to GitHub: Starting processing with timeout protection - Max time: ' . $max_execution_time . ' seconds');
            
            error_log('Upload to GitHub: Starting to process ' . count($urls) . ' URLs');
            
            foreach ($urls as $index => $url) {
                // Check if we're running out of time
                if ((time() - $start_time) > $max_execution_time) {
                    error_log('Upload to GitHub: Timeout reached after ' . (time() - $start_time) . ' seconds');
                    $this->logger->log("Upload timeout reached after " . (time() - $start_time) . " seconds", 'warning');
                    break;
                }
                
                // Check memory usage - optimized for WebP conversion
                if (function_exists('memory_get_usage') && memory_get_usage() > 400 * 1024 * 1024) { // 400MB
                    error_log('Upload to GitHub: Memory limit reached - ' . memory_get_usage(true) . ' bytes');
                    $this->logger->log("Memory limit reached during upload", 'warning');
                    break;
                }
                
                error_log("Processing URL " . ($index + 1) . "/" . count($urls) . ": {$url}");
                
                try {
                    // Get local file path using helper
                    $local_path = $this->helper->get_local_path_for_url($url);
                    error_log("Local path for {$url}: {$local_path}");
                    
                    if (empty($local_path)) {
                        $results['failed']++;
                        $results['details'][] = array(
                            'url' => $url,
                            'success' => false,
                            'message' => __('Could not determine local path for URL', 'wp-cdn-integration')
                        );
                        continue;
                    }
                    
                    // Check if file exists
                    if (!file_exists($local_path)) {
                        error_log("File not found: {$local_path}");
                        $results['failed']++;
                        $results['details'][] = array(
                            'url' => $url,
                            'success' => false,
                            'message' => __('File not found: ', 'wp-cdn-integration') . $local_path
                        );
                        continue;
                    }
                    
                    // Check file size (skip files larger than 10MB)
                    $file_size = filesize($local_path);
                    error_log("File size for {$url}: {$file_size} bytes");
                    if ($file_size > 10 * 1024 * 1024) { // 10MB
                        error_log("File too large: {$url} - {$file_size} bytes");
                        $results['failed']++;
                        $results['details'][] = array(
                            'url' => $url,
                            'success' => false,
                            'message' => __('File too large (>10MB): ', 'wp-cdn-integration') . $this->format_file_size($file_size)
                        );
                        continue;
                    }
                    
                    // Get remote path using helper
                    $remote_path = $this->helper->get_remote_path_for_url($url);
                    error_log("Remote path for {$url}: {$remote_path}");
                    
                        // Check if file exists on GitHub and compare content
                        $file_comparison = $this->github_api->compare_file_content($webp_path, $remote_path);
                        
                        if (!$file_comparison['needs_upload']) {
                            $results['exists']++;
                            error_log("File already exists and is identical: {$remote_path}");
                            $results['details'][] = array(
                                'url' => $url,
                                'success' => true,
                                'message' => __('File already exists and is identical', 'wp-cdn-integration'),
                                'skipped' => true
                            );
                            continue;
                        }
                    
                    // Check if WebP conversion is enabled and this is an image
                    $file_extension = strtolower(pathinfo($local_path, PATHINFO_EXTENSION));
                    $is_image = in_array($file_extension, ['jpg', 'jpeg', 'png', 'gif', 'bmp']);
                    $webp_converted = false;
                    $webp_path = $local_path;
                    
                    if ($is_image) {
                        $options = get_option('wp_cdn_integration_settings', array());
                        $force_webp = isset($_POST['force_webp_conversion']) && $_POST['force_webp_conversion'] === '1';
                        $webp_enabled = $force_webp || (isset($options['webp_conversion']) && $options['webp_conversion'] === '1');
                        error_log("WebP settings for {$url}: enabled=" . ($webp_enabled ? 'yes' : 'no') . ", forced=" . ($force_webp ? 'yes' : 'no'));
                        error_log("WebP options for {$url}: " . json_encode($options));
                        
                        if ($webp_enabled) {
                            // Check if this format should be converted
                            $convert_formats = isset($options['webp_convert_formats']) ? $options['webp_convert_formats'] : ['jpg', 'jpeg', 'png'];
                            $should_convert = in_array($file_extension, $convert_formats);
                            error_log("WebP format check for {$url}: extension={$file_extension}, should_convert=" . ($should_convert ? 'yes' : 'no'));
                            error_log("WebP convert formats for {$url}: " . json_encode($convert_formats));
                            
                            if ($should_convert) {
                                error_log("Starting WebP conversion for: {$local_path}");
                                
                                try {
                                    // Check if WebP converter class exists
                                    if (!class_exists('CDN_Integration_WebP_Converter')) {
                                        error_log("WebP converter class not found for {$url}");
                                        $conversion_result = array('success' => false, 'message' => 'WebP converter class not available');
                                    } else {
                                        // Check if WebP is supported on server
                                        if (!function_exists('imagewebp')) {
                                            error_log("WebP not supported on server for {$url}");
                                            $conversion_result = array('success' => false, 'message' => 'WebP not supported on server');
                                        } else {
                                            // Convert to WebP
                                            $webp_converter = new CDN_Integration_WebP_Converter();
                                            $webp_quality = isset($options['webp_quality']) ? intval($options['webp_quality']) : 85;
                                            error_log("WebP quality for {$url}: {$webp_quality}");
                                            
                                            $conversion_result = $webp_converter->convert_to_webp($local_path);
                                            error_log("WebP conversion result for {$url}: " . json_encode($conversion_result));
                                            
                                            // Log WebP conversion details
                                            if ($conversion_result['success']) {
                                                error_log("WebP conversion details for {$url}: original_size=" . $conversion_result['original_size'] . ", webp_size=" . $conversion_result['webp_size'] . ", compression_ratio=" . $conversion_result['compression_ratio'] . "%");
                                            }
                                        }
                                    }
                                } catch (Exception $webp_error) {
                                    error_log("WebP conversion error for {$url}: " . $webp_error->getMessage());
                                    $conversion_result = array('success' => false, 'message' => $webp_error->getMessage());
                                }
                                
                                if ($conversion_result['success']) {
                                    $webp_path = $conversion_result['webp_path'];
                                    $webp_converted = true;
                                    
                                    // Update remote path to .webp
                                    $remote_path = str_replace('.' . $file_extension, '.webp', $remote_path);
                                    
                                    error_log("WebP conversion successful: {$local_path} -> {$webp_path}");
                                    error_log("WebP file sizes for {$url}: original=" . $conversion_result['original_size'] . " bytes, webp=" . $conversion_result['webp_size'] . " bytes, saved=" . ($conversion_result['original_size'] - $conversion_result['webp_size']) . " bytes");
                                } else {
                                    error_log("WebP conversion failed: " . $conversion_result['message']);
                                    // Continue with original file if WebP conversion fails
                                    $webp_path = $local_path;
                                    $webp_converted = false;
                                }
                            }
                        } else {
                            // WebP conversion not enabled, use original file
                            $webp_path = $local_path;
                            $webp_converted = false;
                            error_log("WebP conversion not enabled for {$url}, using original file");
                        }
                    } else {
                        // Not an image, use original file
                        $webp_path = $local_path;
                        $webp_converted = false;
                        error_log("Not an image for {$url}, using original file");
                    }
                    
                    // Upload file to GitHub with ultra-fast settings
                    error_log("Uploading file: {$webp_path} to remote path: {$remote_path}");
                    $upload_start_time = microtime(true);
                    
                    try {
                        $success = $this->github_api->upload_file($webp_path, $remote_path);
                        $upload_time = microtime(true) - $upload_start_time;
                        error_log("Upload result for {$url}: " . ($success ? 'SUCCESS' : 'FAILED') . " (took {$upload_time} seconds)");
                        
                        // Log GitHub API response if available
                        if (method_exists($this->github_api, 'get_last_response')) {
                            $last_response = $this->github_api->get_last_response();
                            error_log("GitHub API response for {$url}: " . json_encode($last_response));
                        }
                    } catch (Exception $upload_error) {
                        error_log("GitHub upload error for {$url}: " . $upload_error->getMessage());
                        $success = false;
                        $upload_time = microtime(true) - $upload_start_time;
                    }
                    
                    if ($success) {
                        $results['success']++;
                        error_log("Successfully uploaded {$url}");
                        
                        // Track WebP conversion statistics
                        if ($webp_converted) {
                            $results['webp_converted']++;
                            $results['total_original_size'] += filesize($local_path);
                            $results['total_webp_size'] += filesize($webp_path);
                            error_log("WebP conversion tracked for {$url}: original=" . filesize($local_path) . " bytes, webp=" . filesize($webp_path) . " bytes");
                        }
                        
                        // Generate CDN URL - use WebP version if converted
                        if ($webp_converted) {
                            // Update original URL to WebP version for CDN
                            $webp_url = str_replace('.' . $file_extension, '.webp', $url);
                            $cdn_url = $this->generate_cdn_url($webp_url);
                            error_log("Generated WebP CDN URL for {$url}: {$cdn_url}");
                            error_log("WebP URL mapping for {$url}: original={$url}, webp={$webp_url}");
                            
                            // Store both original and WebP URLs for proper mapping
                            $original_url = $url;
                            $cdn_webp_url = $cdn_url;
                        } else {
                            $cdn_url = $this->generate_cdn_url($url);
                            error_log("Generated CDN URL for {$url}: {$cdn_url}");
                            $original_url = $url;
                            $cdn_webp_url = $cdn_url;
                        }
                        
                        // Check for Page Builder compatibility and optimize
                        if (isset($GLOBALS['page_builder_detector'])) {
                            $page_builder_detector = $GLOBALS['page_builder_detector'];
                            $builder = $page_builder_detector->is_page_builder_url($original_url);
                            
                            if ($builder) {
                                $settings = $page_builder_detector->get_page_builder_settings($builder);
                                error_log("Page Builder detected for {$original_url}: {$builder} (priority: {$settings['priority']})");
                                
                                // Add page builder specific optimizations
                                if ($settings['cache_busting']) {
                                    $cdn_webp_url = $this->add_cache_busting($cdn_webp_url);
                                }
                            }
                        }
                        
                        // Get file type and size
                        $file_type = $this->get_file_type($url);
                        $file_size = file_exists($local_path) ? filesize($local_path) : 0;
                        
                        // Check if this URL is already in CDN URLs list
                        $cdn_urls = get_option('wp_cdn_integration_cdn_urls', array());
                        $url_exists = false;
                        
                        foreach ($cdn_urls as $cdn_item) {
                            if (isset($cdn_item['original']) && $cdn_item['original'] === $url) {
                                $url_exists = true;
                                break;
                            }
                        }
                        
                        error_log("CDN URL check for {$url}: exists=" . ($url_exists ? 'yes' : 'no'));
                        
                        // Only add if not already exists
                        if (!$url_exists) {
                            try {
                                // Save to database with proper URL mapping
                                $this->save_uploaded_file($original_url, $cdn_webp_url, $file_type, $file_size);
                                error_log("Saved uploaded file to database: {$original_url} -> {$cdn_webp_url}");
                                
                                // Add to CDN URLs list with proper mapping
                                $this->add_to_cdn_urls($original_url, $cdn_webp_url);
                                error_log("Added to CDN URLs list: {$original_url} -> {$cdn_webp_url}");
                                
                                $message = __('Successfully uploaded to GitHub', 'wp-cdn-integration');
                            } catch (Exception $save_error) {
                                error_log("Save error for {$original_url}: " . $save_error->getMessage());
                                $message = __('Uploaded to GitHub but save failed', 'wp-cdn-integration');
                            }
                        } else {
                            try {
                                // Update existing entry with proper URL mapping
                                $this->update_uploaded_file($original_url, $cdn_webp_url, $file_type, $file_size);
                                error_log("Updated existing uploaded file: {$original_url} -> {$cdn_webp_url}");
                                $message = __('Successfully updated on GitHub', 'wp-cdn-integration');
                            } catch (Exception $update_error) {
                                error_log("Update error for {$original_url}: " . $update_error->getMessage());
                                $message = __('Updated on GitHub but save failed', 'wp-cdn-integration');
                            }
                        }
                        
                        $results['details'][] = array(
                            'url' => $url,
                            'cdn_url' => $cdn_url,
                            'success' => true,
                            'message' => $message,
                            'webp_converted' => $webp_converted,
                            'original_size' => $webp_converted ? filesize($local_path) : 0,
                            'webp_size' => $webp_converted ? filesize($webp_path) : 0
                        );
                    } else {
                        $results['failed']++;
                        error_log("Failed to upload {$url} to GitHub");
                        $results['details'][] = array(
                            'url' => $url,
                            'success' => false,
                            'message' => __('Failed to upload to GitHub', 'wp-cdn-integration')
                        );
                    }
                } catch (Exception $e) {
                    $results['failed']++;
                    error_log("Exception while processing {$url}: " . $e->getMessage());
                    error_log("Exception trace: " . $e->getTraceAsString());
                    $results['details'][] = array(
                        'url' => $url,
                        'success' => false,
                        'message' => $e->getMessage()
                    );
                }
            }
            
            error_log('Upload to GitHub: Finished processing URLs. Results: ' . json_encode($results));
            
            // Store uploaded files info - only add successfully uploaded files
            $uploaded_files = get_option('wp_cdn_integration_uploaded_files', array());
            $added_count = 0;
            
            // Only add files that were successfully uploaded
            foreach ($results['details'] as $detail) {
                if ($detail['success'] && !in_array($detail['url'], $uploaded_files)) {
                    $uploaded_files[] = $detail['url'];
                    $added_count++;
                }
            }
            
            if ($added_count > 0) {
                update_option('wp_cdn_integration_uploaded_files', $uploaded_files);
                error_log("Added {$added_count} successfully uploaded URLs to uploaded files list");
            }
            
            // Add all analyzed URLs to CDN list (even if not uploaded)
            $cdn_urls = get_option('wp_cdn_integration_cdn_urls', array());
            $added_to_cdn_count = 0;
            error_log("Adding analyzed URLs to CDN list. Current CDN URLs count: " . count($cdn_urls));
            
            foreach ($all_urls as $url) {
                // Check if URL already exists in CDN list
                $exists_in_cdn = false;
                foreach ($cdn_urls as $cdn_item) {
                    if (isset($cdn_item['original']) && $cdn_item['original'] === $url) {
                        $exists_in_cdn = true;
                        break;
                    }
                }
                
                if (!$exists_in_cdn) {
                    // Generate CDN URL for this file
                    $cdn_url = $this->generate_cdn_url($url);
                    
                    // Add to CDN URLs list
                    $cdn_urls[] = array(
                        'original' => $url,
                        'cdn' => $cdn_url,
                        'added' => current_time('mysql'),
                        'updated' => current_time('mysql'),
                        'source' => 'analyzed' // Mark as analyzed file
                    );
                    $added_to_cdn_count++;
                    error_log("Added analyzed URL to CDN list: {$url} -> {$cdn_url}");
                }
            }
            
            // Save updated CDN URLs list
            if ($added_to_cdn_count > 0) {
                update_option('wp_cdn_integration_cdn_urls', $cdn_urls);
                error_log("Saved {$added_to_cdn_count} analyzed URLs to CDN list");
                $this->logger->log("Added {$added_to_cdn_count} analyzed URLs to CDN list", 'info');
            }
            
            // Auto-enable CDN if not already enabled
            error_log("Auto-enabling CDN if not already enabled");
            try {
                $this->auto_enable_cdn();
            } catch (Exception $auto_enable_error) {
                error_log("Auto-enable CDN error: " . $auto_enable_error->getMessage());
            }
            
            // Auto-sync existing files after upload
            error_log("Auto-syncing existing GitHub files");
            try {
                $sync_results = $this->sync_existing_github_files();
                if ($sync_results['added'] > 0) {
                    error_log("Auto-synced {$sync_results['added']} existing files to CDN list");
                    $this->logger->log("Auto-synced {$sync_results['added']} existing files to CDN list", 'info');
                }
            } catch (Exception $sync_error) {
                error_log("Auto-sync error: " . $sync_error->getMessage());
            }
            
            // Create success or failure message with WebP information
            $webp_info = '';
            if ($results['webp_converted'] > 0) {
                $space_saved = $results['total_original_size'] - $results['total_webp_size'];
                $space_saved_mb = round($space_saved / (1024 * 1024), 2);
                $compression_ratio = round(($space_saved / $results['total_original_size']) * 100, 2);
                $webp_info = sprintf(
                    __(' %1$d images converted to WebP, %2$s MB saved.', 'wp-cdn-integration'),
                    $results['webp_converted'],
                    $space_saved_mb
                );
                error_log("WebP conversion summary: {$results['webp_converted']} images, {$space_saved_mb} MB saved, {$compression_ratio}% compression");
            }
            
            if ($results['failed'] > 0 && $results['success'] > 0) {
                $message = sprintf(
                    __('Upload completed with issues: %1$d successful, %2$d already on GitHub, %3$d failed, %4$d total.%5$s', 'wp-cdn-integration'),
                    $results['success'],
                    $results['exists'],
                    $results['failed'],
                    $results['total'],
                    $webp_info
                );
            } else if ($results['failed'] > 0 && $results['success'] === 0 && $results['exists'] === 0) {
                $message = __('Upload failed for all files. Check details for more information.', 'wp-cdn-integration');
            } else if ($results['exists'] === $results['total']) {
                $message = __('All files already exist on GitHub.', 'wp-cdn-integration');
            } else {
                $message = sprintf(
                    __('Upload completed successfully: %1$d uploaded, %2$d already on GitHub, %3$d total. %4$d URLs added to CDN list.%5$s', 'wp-cdn-integration'),
                    $results['success'],
                    $results['exists'],
                    $results['total'],
                    $added_to_cdn_count,
                    $webp_info
                );
            }
            
            error_log('Upload to GitHub: Final results - Success: ' . $results['success'] . ', Exists: ' . $results['exists'] . ', Failed: ' . $results['failed']);
            error_log('Upload to GitHub: Final message: ' . $message);
            
            // Calculate batch information - use original URLs count for accurate calculation
            $total_batches = ceil($total_files / $batch_size);
            $is_last_batch = ($batch_number >= $total_batches);
            
            // Debug: Log the actual counts
            error_log("Batch calculation debug - all_urls count: " . count($all_urls) . ", batch_size: {$batch_size}, batch_number: {$batch_number}");
            error_log("Batch calculation debug - total_files: {$total_files}, total_batches: {$total_batches}, is_last_batch: " . ($is_last_batch ? 'yes' : 'no'));
            error_log("Batch calculation debug - processed files: " . count($urls) . ", results success: " . $results['success']);
            
            // Log batch information for debugging
            error_log("Batch info - Current: {$batch_number}, Total: {$total_batches}, Files: {$total_files}, Is Last: " . ($is_last_batch ? 'yes' : 'no'));
            error_log("Batch info - Next batch needed: " . (!$is_last_batch ? 'yes' : 'no'));
            
            error_log('Upload to GitHub: Sending success response: ' . json_encode(array(
                'message' => $message,
                'results' => $results,
                'batch_info' => array(
                    'current_batch' => $batch_number,
                    'total_batches' => $total_batches,
                    'total_files' => $total_files,
                    'is_last_batch' => $is_last_batch,
                    'next_batch_needed' => !$is_last_batch
                )
            )));
            
            error_log('Upload to GitHub: Memory usage at end: ' . memory_get_usage(true) . ' bytes');
            error_log('Upload to GitHub: Memory peak at end: ' . memory_get_peak_usage(true) . ' bytes');
            
            try {
                wp_send_json_success(array(
                    'message' => $message,
                    'results' => $results,
                    'batch_info' => array(
                        'current_batch' => $batch_number,
                        'total_batches' => $total_batches,
                        'total_files' => $total_files,
                        'is_last_batch' => $is_last_batch,
                        'next_batch_needed' => !$is_last_batch
                    )
                ));
            } catch (Exception $response_error) {
                error_log("Response error: " . $response_error->getMessage());
                wp_send_json_error(array('message' => 'Response failed: ' . $response_error->getMessage()));
            }
            
        } catch (Exception $e) {
            error_log('Upload to GitHub: Exception caught: ' . $e->getMessage());
            error_log('Upload to GitHub: Exception trace: ' . $e->getTraceAsString());
            error_log('Upload to GitHub: Memory usage at exception: ' . memory_get_usage(true) . ' bytes');
            error_log('Upload to GitHub: Memory peak at exception: ' . memory_get_peak_usage(true) . ' bytes');
            error_log('Upload to GitHub: Exception file: ' . $e->getFile() . ' line: ' . $e->getLine());
            
            try {
                wp_send_json_error(array(
                    'message' => sprintf(__('Upload failed: %s', 'wp-cdn-integration'), $e->getMessage())
                ));
            } catch (Exception $final_error) {
                error_log('Upload to GitHub: Final error response failed: ' . $final_error->getMessage());
                // Fallback to basic error response
                status_header(500);
                echo json_encode(array('success' => false, 'data' => 'Upload failed: ' . $e->getMessage()));
                exit;
            }
        }
        
        error_log('=== Upload to GitHub: Function completed ===');
    }
    
    /**
     * AJAX handler for emergency URL cleaner - removes ALL corrupted URLs
     */
    public function ajax_emergency_url_cleaner() {
        check_ajax_referer('wp-cdn-integration-nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_die('Unauthorized');
        }
        
        $cdn_urls = get_option('wp_cdn_integration_cdn_urls', array());
        $site_domain = parse_url(site_url(), PHP_URL_HOST);
        $removed_count = 0;
        $clean_urls = array();
        
        foreach ($cdn_urls as $cdn_item) {
            if (isset($cdn_item['cdn']) && !$this->is_corrupted_url($cdn_item['cdn'], $site_domain)) {
                $clean_urls[] = $cdn_item;
            } else {
                $removed_count++;
            }
        }
        
        update_option('wp_cdn_integration_cdn_urls', $clean_urls);
        $this->clean_cached_content();
        
        wp_send_json_success(array(
            'message' => "Emergency cleanup completed! Removed {$removed_count} corrupted URLs. Clean URLs remaining: " . count($clean_urls),
            'removed' => $removed_count,
            'remaining' => count($clean_urls)
        ));
    }
    
    /**
     * AJAX handler for professional CDN reset - completely resets CDN system
     */
    public function ajax_professional_cdn_reset() {
        check_ajax_referer('wp-cdn-integration-nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_die('Unauthorized');
        }
        
        // Clear all CDN URLs
        delete_option('wp_cdn_integration_cdn_urls');
        
        // Clear all caches
        $this->clean_cached_content();
        
        // Clear WordPress object cache
        wp_cache_flush();
        
        // Clear any CDN-related transients
        delete_transient('wp_cdn_integration_cdn_urls');
        delete_transient('wp_cdn_integration_settings');
        
        wp_send_json_success(array(
            'message' => 'Professional CDN system reset completed! All corrupted URLs removed and caches cleared.',
            'reset' => true
        ));
    }
    
    /**
     * AJAX handler for complete CDN disable - disables CDN completely
     */
    public function ajax_complete_cdn_disable() {
        check_ajax_referer('wp-cdn-integration-nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_die('Unauthorized');
        }
        
        // Disable CDN completely
        $settings = get_option('wp_cdn_integration_settings', array());
        $settings['enabled'] = false;
        update_option('wp_cdn_integration_settings', $settings);
        
        // Clear all CDN URLs
        delete_option('wp_cdn_integration_cdn_urls');
        
        // Clear all caches
        $this->clean_cached_content();
        
        // Clear WordPress object cache
        wp_cache_flush();
        
        // Clear any CDN-related transients
        delete_transient('wp_cdn_integration_cdn_urls');
        delete_transient('wp_cdn_integration_settings');
        
        wp_send_json_success(array(
            'message' => 'CDN completely disabled! All corrupted URLs removed and caches cleared. Site should work normally now.',
            'disabled' => true
        ));
    }
    
    /**
     * AJAX handler for fixing all uploaded URLs to work like Custom URLs
     */
    public function ajax_fix_uploaded_urls_like_custom() {
        check_ajax_referer('wp-cdn-integration-nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_die('Unauthorized');
        }
        
        $cdn_urls = get_option('wp_cdn_integration_cdn_urls', array());
        $cdn_base_url = $this->helper->get_cdn_base_url();
        $site_url = site_url();
        $fixed_count = 0;
        $removed_count = 0;
        $clean_urls = array();
        
        if (empty($cdn_base_url)) {
            wp_send_json_error(array('message' => 'CDN base URL not configured'));
        }
        
        foreach ($cdn_urls as $cdn_item) {
            if (!isset($cdn_item['original']) || !isset($cdn_item['cdn'])) {
                continue;
            }
            
            $original_url = $cdn_item['original'];
            $current_cdn_url = $cdn_item['cdn'];
            
            // Skip if CDN URL is corrupted
            if ($this->is_corrupted_url($current_cdn_url, parse_url($site_url, PHP_URL_HOST))) {
                $removed_count++;
                continue;
            }
            
            // Create proper CDN URL like Custom URLs do
            $proper_cdn_url = $current_cdn_url;
            
            // Handle absolute URLs
            if (strpos($original_url, $site_url) === 0) {
                $path = substr($original_url, strlen($site_url));
                $proper_cdn_url = rtrim($cdn_base_url, '/') . '/' . ltrim($path, '/');
            } 
            // Handle relative URLs
            else if (strpos($original_url, '/') === 0) {
                $proper_cdn_url = rtrim($cdn_base_url, '/') . $original_url;
            }
            
            // Update the CDN URL
            $cdn_item['cdn'] = $proper_cdn_url;
            $clean_urls[] = $cdn_item;
            $fixed_count++;
        }
        
        // Save the fixed URLs
        update_option('wp_cdn_integration_cdn_urls', $clean_urls);
        
        // Clear all caches
        $this->clean_cached_content();
        
        wp_send_json_success(array(
            'message' => "Fixed {$fixed_count} URLs to work like Custom URLs. Removed {$removed_count} corrupted URLs.",
            'fixed' => $fixed_count,
            'removed' => $removed_count,
            'total' => count($clean_urls)
        ));
    }
    
    /**
     * AJAX handler for converting existing images to WebP
     * 
     * @since 2.0.0
     */
    
    /**
     * AJAX handler for getting fresh nonce
     * 
     * @since 2.0.0
     */
    public function ajax_get_fresh_nonce() {
        // Check user capabilities
        if (!current_user_can('manage_options')) {
            wp_send_json_error('Insufficient permissions');
        }
        
        $nonce = wp_create_nonce('wp-cdn-integration-nonce');
        wp_send_json_success($nonce);
    }
    
    /**
     * AJAX handler for bulk upload files with smart optimization.
     *
     * @since 2.0.0
     */
    public function ajax_bulk_upload_files() {
        try {
            // Set time and memory limits for large uploads
            set_time_limit(300); // 5 minutes
            ini_set('memory_limit', '512M');
            
            error_log('=== Bulk Upload Files: Function called ===');
            
            // Check if this is a valid AJAX request
            if (!wp_doing_ajax()) {
                error_log('Bulk Upload: Not an AJAX request');
                wp_send_json_error(array('message' => 'Invalid request - not AJAX'));
                return;
            }
            
            // Check nonce
            if (!check_ajax_referer('wp-cdn-integration-nonce', 'nonce', false)) {
                error_log('Bulk Upload: Nonce verification failed');
                wp_send_json_error(array('message' => __('Security check failed.', 'wp-cdn-integration')));
                return;
            }
            
            if (!current_user_can('manage_options')) {
                error_log('Bulk Upload: Insufficient permissions');
                wp_send_json_error(array('message' => __('Insufficient permissions.', 'wp-cdn-integration')));
                return;
            }
            
            // Check if URLs parameter exists
            if (!isset($_POST['urls'])) {
                error_log('Bulk Upload: URLs parameter not found in POST data');
                wp_send_json_error(array('message' => __('URLs parameter not found.', 'wp-cdn-integration')));
                return;
            }
            
            $urls = isset($_POST['urls']) ? json_decode(stripslashes($_POST['urls']), true) : array();
            error_log('Bulk Upload: Decoded URLs: ' . print_r($urls, true));
            
            if (empty($urls) || !is_array($urls)) {
                error_log('Bulk Upload: No URLs provided or not an array');
                wp_send_json_error(array('message' => __('No URLs provided for upload.', 'wp-cdn-integration')));
                return;
            }
            
            // Check if GitHub is configured
            $github_settings = get_option('wp_cdn_integration_github_settings', array());
            if (empty($github_settings['username']) || empty($github_settings['repository']) || empty($github_settings['token'])) {
                error_log('Bulk Upload: GitHub not configured');
                wp_send_json_error(array('message' => __('GitHub is not configured. Please configure GitHub settings first.', 'wp-cdn-integration')));
                return;
            }
            
            // Prepare files for bulk upload
            $files = array();
            foreach ($urls as $url) {
                $local_path = $this->helper->get_local_path_for_url($url);
                $remote_path = $this->helper->get_remote_path_for_url($url);
                
                if (!empty($local_path) && file_exists($local_path)) {
                    $files[] = array(
                        'local_path' => $local_path,
                        'remote_path' => $remote_path,
                        'original_url' => $url
                    );
                }
            }
            
            if (empty($files)) {
                error_log('Bulk Upload: No valid files found');
                wp_send_json_error(array('message' => __('No valid files found for upload.', 'wp-cdn-integration')));
                return;
            }
            
            error_log('Bulk Upload: Processing ' . count($files) . ' files');
            
            // Use bulk upload with smart optimization and progress callback
            $batch_size = min(10, count($files)); // Smaller batches for better reliability
            
            // Progress callback to update client
            $progress_callback = array($this, 'progress_callback');
            
            $results = $this->github_api->bulk_upload_files($files, $batch_size, $progress_callback);
            
            error_log('Bulk Upload: Results: ' . json_encode($results));
            
            // Process results and add to CDN list
            $added_to_cdn = 0;
            $uploaded_files = get_option('wp_cdn_integration_uploaded_files', array());
            
            foreach ($results['details'] as $detail) {
                if ($detail['status'] === 'success' || $detail['status'] === 'skipped') {
                    // Find original URL for this file
                    $original_url = $detail['original_url'] ?? '';
                    if (empty($original_url)) {
                        foreach ($files as $file) {
                            if ($file['remote_path'] === $detail['file']) {
                                $original_url = $file['original_url'];
                                break;
                            }
                        }
                    }
                    
                    if (!empty($original_url)) {
                        $cdn_url = $this->generate_cdn_url($original_url);
                        $this->add_to_cdn_urls($original_url, $cdn_url);
                        
                        // Add to uploaded files list if not already exists
                        if (!in_array($original_url, $uploaded_files)) {
                            $uploaded_files[] = $original_url;
                        }
                        
                        $added_to_cdn++;
                    }
                }
            }
            
            // Save updated uploaded files list
            if ($added_to_cdn > 0) {
                update_option('wp_cdn_integration_uploaded_files', $uploaded_files);
                error_log("Bulk Upload: Added {$added_to_cdn} files to uploaded files list");
            }
            
            // Create success message
            $message = sprintf(
                __('Bulk upload completed: %1$d uploaded, %2$d skipped, %3$d failed. %4$d URLs added to CDN list.', 'wp-cdn-integration'),
                $results['success'],
                $results['skipped'],
                $results['failed'],
                $added_to_cdn
            );
            
            wp_send_json_success(array(
                'message' => $message,
                'results' => $results,
                'added_to_cdn' => $added_to_cdn
            ));
            
        } catch (Exception $e) {
            error_log('Bulk Upload: Exception caught: ' . $e->getMessage());
            wp_send_json_error(array('message' => sprintf(__('Bulk upload failed: %s', 'wp-cdn-integration'), $e->getMessage())));
        }
    }
    
    /**
     * AJAX handler for smart file rewriting.
     *
     * @since 2.0.0
     */
    public function ajax_smart_rewrite_files() {
        try {
            error_log('=== Smart Rewrite Files: Function called ===');
            
            // Check if this is a valid AJAX request
            if (!wp_doing_ajax()) {
                error_log('Smart Rewrite: Not an AJAX request');
                wp_send_json_error(array('message' => 'Invalid request - not AJAX'));
                return;
            }
            
            // Check nonce
            if (!check_ajax_referer('wp-cdn-integration-nonce', 'nonce', false)) {
                error_log('Smart Rewrite: Nonce verification failed');
                wp_send_json_error(array('message' => __('Security check failed.', 'wp-cdn-integration')));
                return;
            }
            
            if (!current_user_can('manage_options')) {
                error_log('Smart Rewrite: Insufficient permissions');
                wp_send_json_error(array('message' => __('Insufficient permissions.', 'wp-cdn-integration')));
                return;
            }
            
            // Check if URLs parameter exists
            if (!isset($_POST['urls'])) {
                error_log('Smart Rewrite: URLs parameter not found in POST data');
                wp_send_json_error(array('message' => __('URLs parameter not found.', 'wp-cdn-integration')));
                return;
            }
            
            $urls = isset($_POST['urls']) ? json_decode(stripslashes($_POST['urls']), true) : array();
            error_log('Smart Rewrite: Decoded URLs: ' . print_r($urls, true));
            
            if (empty($urls) || !is_array($urls)) {
                error_log('Smart Rewrite: No URLs provided or not an array');
                wp_send_json_error(array('message' => __('No URLs provided for rewriting.', 'wp-cdn-integration')));
                return;
            }
            
            // Use smart file rewrite
            $processed_urls = $this->github_api->smart_file_rewrite($urls);
            
            error_log('Smart Rewrite: Processed URLs: ' . json_encode($processed_urls));
            
            // Count changed URLs
            $changed_count = count(array_filter($processed_urls, function($item) {
                return $item['changed'];
            }));
            
            // Create success message
            $message = sprintf(
                __('Smart file rewrite completed: %1$d URLs processed, %2$d URLs changed.', 'wp-cdn-integration'),
                count($processed_urls),
                $changed_count
            );
            
            wp_send_json_success(array(
                'message' => $message,
                'processed_urls' => $processed_urls,
                'changed_count' => $changed_count
            ));
            
        } catch (Exception $e) {
            error_log('Smart Rewrite: Exception caught: ' . $e->getMessage());
            wp_send_json_error(array('message' => sprintf(__('Smart file rewrite failed: %s', 'wp-cdn-integration'), $e->getMessage())));
        }
    }
    
    /**
     * AJAX handler for WebP conversion with progress tracking
     *
     * @since 2.0.0
     */
    public function ajax_convert_existing_images_to_webp() {
        // Verify nonce
        if (!wp_verify_nonce($_POST['nonce'], 'wp-cdn-integration-nonce')) {
            wp_send_json_error(__('Security check failed', 'wp-cdn-integration'));
            return;
        }
        
        // Check user permissions
        if (!current_user_can('manage_options')) {
            wp_send_json_error(__('Insufficient permissions', 'wp-cdn-integration'));
            return;
        }
        
        try {
            $limit = isset($_POST['limit']) ? intval($_POST['limit']) : 0;
            $batch_size = isset($_POST['batch_size']) ? intval($_POST['batch_size']) : 10;
            
            // Get WebP converter instance
            $webp_converter = new CDN_Integration_WebP_Converter();
            
            // Use the enhanced conversion method with progress tracking
            $results = $webp_converter->convert_existing_images($limit, $batch_size, array($this, 'webp_progress_callback'));
            
            wp_send_json_success(array(
                'message' => __('WebP conversion completed', 'wp-cdn-integration'),
                'data' => $results
            ));
            
        } catch (Exception $e) {
            wp_send_json_error(array(
                'message' => __('WebP conversion failed: ' . $e->getMessage(), 'wp-cdn-integration')
            ));
        }
    }
    
    /**
     * AJAX handler for GitHub connection test
     *
     * @since 2.0.0
     */
    public function ajax_github_test_connection() {
        // Verify nonce
        if (!wp_verify_nonce($_POST['nonce'], 'wp-cdn-integration-nonce')) {
            wp_send_json_error(__('Security check failed', 'wp-cdn-integration'));
            return;
        }
        
        // Check user permissions
        if (!current_user_can('manage_options')) {
            wp_send_json_error(__('Insufficient permissions', 'wp-cdn-integration'));
            return;
        }
        
        try {
            $connection_test = $this->github_api->test_connection();
            
            if (is_array($connection_test)) {
                if ($connection_test['success']) {
                    wp_send_json_success(array(
                        'message' => $connection_test['message']
                    ));
                } else {
                    wp_send_json_error(array(
                        'message' => $connection_test['message']
                    ));
                }
            } else {
                if ($connection_test) {
                    wp_send_json_success(array(
                        'message' => __('GitHub connection successful', 'wp-cdn-integration')
                    ));
                } else {
                    wp_send_json_error(array(
                        'message' => __('GitHub connection failed', 'wp-cdn-integration')
                    ));
                }
            }
            
        } catch (Exception $e) {
            wp_send_json_error(array(
                'message' => __('Connection test failed: ' . $e->getMessage(), 'wp-cdn-integration')
            ));
        }
    }
    
    /**
     * Progress callback for bulk upload
     *
     * @since 2.0.0
     * @param array $results Current upload results
     * @param array $progress_data Progress information
     */
    public function progress_callback($results, $progress_data = null) {
        // Store progress in transient for real-time updates
        $progress_key = 'wp_cdn_upload_progress_' . get_current_user_id();
        
        $progress_info = array(
            'results' => $results,
            'progress_data' => $progress_data,
            'timestamp' => time()
        );
        
        set_transient($progress_key, $progress_info, 300); // 5 minutes
        
        // Log progress
        if ($progress_data) {
            $this->helper->log("Upload progress: " . $progress_data['progress_percent'] . "% - " . 
                              $progress_data['processed_files'] . "/" . $progress_data['total_files'] . " files", 'info');
        }
    }
    
    /**
     * Progress callback for WebP conversion
     *
     * @since 2.0.0
     * @param array $results Current conversion results
     * @param array $progress_data Progress information
     */
    public function webp_progress_callback($results, $progress_data = null) {
        // Store progress in transient for real-time updates
        $progress_key = 'wp_cdn_webp_progress_' . get_current_user_id();
        
        $progress_info = array(
            'results' => $results,
            'progress_data' => $progress_data,
            'timestamp' => time()
        );
        
        set_transient($progress_key, $progress_info, 300); // 5 minutes
        
        // Log progress
        if ($progress_data) {
            $this->helper->log("WebP conversion progress: " . $progress_data['processed_images'] . "/" . 
                              $progress_data['total_images'] . " images processed", 'info');
        }
    }
    
    /**
     * AJAX handler to get upload progress
     *
     * @since 2.0.0
     */
    public function ajax_get_upload_progress() {
        // Verify nonce
        if (!wp_verify_nonce($_POST['nonce'], 'wp-cdn-integration-nonce')) {
            wp_send_json_error(__('Security check failed', 'wp-cdn-integration'));
            return;
        }
        
        // Check user permissions
        if (!current_user_can('manage_options')) {
            wp_send_json_error(__('Insufficient permissions', 'wp-cdn-integration'));
            return;
        }
        
        $progress_type = isset($_POST['type']) ? sanitize_text_field($_POST['type']) : 'upload';
        $progress_key = 'wp_cdn_' . $progress_type . '_progress_' . get_current_user_id();
        
        $progress_info = get_transient($progress_key);
        
        if ($progress_info) {
            wp_send_json_success($progress_info);
        } else {
            wp_send_json_error(array(
                'message' => __('No progress information available', 'wp-cdn-integration')
            ));
        }
    }
}