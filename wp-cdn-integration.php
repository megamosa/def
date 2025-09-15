<?php
/**
 * Plugin Name: WordPress Free Unlimited CDN
 * Plugin URI: https://wpfreecdn.com
 * Description: Professional WordPress CDN integration plugin that serves static assets through jsDelivr CDN using GitHub as storage. Features automatic file analysis, batch uploads, progress tracking, and comprehensive error handling.
 * Version: 2.0.0
 * Author: MagoArab
 * Author URI: https://wpfreecdn.com
 * Text Domain: wp-cdn-integration
 * Domain Path: /languages
 * Requires at least: 5.0
 * Tested up to: 6.4
 * Requires PHP: 7.4
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Network: false
 * 
 * @package WP_CDN_Integration
 * @version 2.0.0
 * @author MagoArab
 * @link https://wpfreecdn.com
 * 

 */

// If this file is called directly, abort.
if (!defined('WPINC')) {
    die;
}

/**
 * Plugin constants and configuration.
 * 
 * @since 2.0.0
 */
define('WP_CDN_INTEGRATION_VERSION', '2.0.0');
define('WP_CDN_INTEGRATION_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('WP_CDN_INTEGRATION_PLUGIN_URL', plugin_dir_url(__FILE__));
define('WP_CDN_INTEGRATION_PLUGIN_BASENAME', plugin_basename(__FILE__));
define('WP_CDN_INTEGRATION_LOG_FILE', WP_CONTENT_DIR . '/wp-cdn-integration-log.log');

/**
 * Plugin configuration constants.
 * 
 * @since 2.0.0
 */
define('WP_CDN_INTEGRATION_MAX_UPLOAD_BATCH_SIZE', 5);
define('WP_CDN_INTEGRATION_MAX_ANALYZE_PAGES', 20);
define('WP_CDN_INTEGRATION_API_TIMEOUT', 30);
define('WP_CDN_INTEGRATION_SUPPORTED_FILE_TYPES', 'css,js,png,jpg,jpeg,gif,svg,webp,ico,woff,woff2,ttf,eot,otf');

// Include required files
require_once WP_CDN_INTEGRATION_PLUGIN_DIR . 'includes/class-cdn-integration-loader.php';
require_once WP_CDN_INTEGRATION_PLUGIN_DIR . 'includes/class-cdn-integration-logger.php';
require_once WP_CDN_INTEGRATION_PLUGIN_DIR . 'includes/class-cdn-integration-helper.php';
require_once WP_CDN_INTEGRATION_PLUGIN_DIR . 'includes/class-cdn-integration-config.php';
require_once WP_CDN_INTEGRATION_PLUGIN_DIR . 'includes/class-cdn-integration-github-oauth.php';
require_once WP_CDN_INTEGRATION_PLUGIN_DIR . 'includes/class-cdn-integration-github-api.php';
require_once WP_CDN_INTEGRATION_PLUGIN_DIR . 'includes/class-cdn-integration-jsdelivr-api.php';
require_once WP_CDN_INTEGRATION_PLUGIN_DIR . 'includes/class-cdn-integration-url-analyzer.php';
require_once WP_CDN_INTEGRATION_PLUGIN_DIR . 'includes/class-cdn-integration-url-rewriter-simple.php';
require_once WP_CDN_INTEGRATION_PLUGIN_DIR . 'includes/class-cdn-integration-theme-monitor.php';
require_once WP_CDN_INTEGRATION_PLUGIN_DIR . 'includes/class-license-manager.php';
require_once WP_CDN_INTEGRATION_PLUGIN_DIR . 'includes/class-freemium-features.php';
require_once WP_CDN_INTEGRATION_PLUGIN_DIR . 'includes/class-webp-converter.php';
require_once WP_CDN_INTEGRATION_PLUGIN_DIR . 'includes/class-page-builder-detector.php';
require_once WP_CDN_INTEGRATION_PLUGIN_DIR . 'admin/class-cdn-integration-admin.php';

/**
 * Initialize and run the WordPress CDN Integration plugin.
 * 
 * This function sets up all the necessary components for the plugin to function,
 * including loading classes, initializing hooks, and setting up admin functionality.
 *
 * @since 1.0.0
 * @since 2.0.0 Enhanced with better error handling and professional architecture
 * 
 * @return void
 */
function run_wp_cdn_integration() {
    // Initialize the loader
    $plugin_loader = new CDN_Integration_Loader();
    
    // Initialize the logger
    $plugin_logger = new CDN_Integration_Logger();
    
    // Initialize the helper
    $plugin_helper = new CDN_Integration_Helper($plugin_logger);
    
    // Initialize GitHub API
    $github_api = new CDN_Integration_Github_API($plugin_helper);
    
    // Initialize jsDelivr API
    $jsdelivr_api = new CDN_Integration_Jsdelivr_API($plugin_helper);
    
    // Initialize URL analyzer
    $url_analyzer = new CDN_Integration_URL_Analyzer($plugin_helper);
    
    // Initialize simple URL rewriter (back to original working version)
    $url_rewriter = new CDN_Integration_URL_Rewriter_Simple($plugin_helper);
    $GLOBALS['url_rewriter'] = $url_rewriter;
    
    // Initialize theme monitor
    $theme_monitor = new CDN_Integration_Theme_Monitor($plugin_helper, $plugin_logger);
    
    // Make helper globally available
    $GLOBALS['cdn_helper'] = $plugin_helper;
    
    // Initialize WebP converter
    $webp_converter = new CDN_Integration_WebP_Converter();
    $GLOBALS['webp_converter'] = $webp_converter;
    
    // Initialize Page Builder Detector
    $page_builder_detector = new CDN_Integration_Page_Builder_Detector();
    $GLOBALS['page_builder_detector'] = $page_builder_detector;
    
    // Initialize admin functions - always create admin instance for OAuth callbacks
    $plugin_admin = new CDN_Integration_Admin(
        $plugin_helper,
        $github_api,
        $jsdelivr_api,
        $url_analyzer
    );
    
    // Initialize admin functions if in admin
    if (is_admin()) {
        // Hook the admin init
        $plugin_loader->add_action('admin_init', $plugin_admin, 'init_admin');
        $plugin_loader->add_action('admin_menu', $plugin_admin, 'add_menu_pages');
        $plugin_loader->add_action('admin_enqueue_scripts', $plugin_admin, 'enqueue_admin_scripts');
        $plugin_loader->add_action('admin_head', $plugin_admin, 'add_favicon');
        
        // Ajax hooks - only include existing methods
        $plugin_loader->add_action('wp_ajax_cdn_test_connection', $plugin_admin, 'ajax_test_connection');
        $plugin_loader->add_action('wp_ajax_cdn_analyze_urls', $plugin_admin, 'ajax_analyze_urls');
        $plugin_loader->add_action('wp_ajax_cdn_analyze_custom_urls', $plugin_admin, 'ajax_analyze_custom_urls');
        $plugin_loader->add_action('wp_ajax_cdn_validate_custom_urls', $plugin_admin, 'ajax_validate_custom_urls');
        $plugin_loader->add_action('wp_ajax_cdn_upload_files', $plugin_admin, 'ajax_upload_files');
        $plugin_loader->add_action('wp_ajax_cdn_upload_to_github', $plugin_admin, 'ajax_upload_to_github');
        $plugin_loader->add_action('wp_ajax_nopriv_cdn_upload_to_github', $plugin_admin, 'ajax_upload_to_github');
        $plugin_loader->add_action('wp_ajax_cdn_get_uploaded_files', $plugin_admin, 'ajax_get_uploaded_files');
        $plugin_loader->add_action('wp_ajax_cdn_delete_uploaded_file', $plugin_admin, 'ajax_delete_uploaded_file');
        $plugin_loader->add_action('wp_ajax_cdn_remove_url', $plugin_admin, 'ajax_remove_cdn_url');
        $plugin_loader->add_action('wp_ajax_cdn_remove_file', $plugin_admin, 'ajax_remove_file_from_cdn');
        $plugin_loader->add_action('wp_ajax_cdn_clear_all_files', $plugin_admin, 'ajax_clear_all_cdn_files');
        $plugin_loader->add_action('wp_ajax_cdn_clear_analyzed_urls', $plugin_admin, 'ajax_clear_analyzed_urls');
        $plugin_loader->add_action('wp_ajax_cdn_force_clear_analyzed_urls', $plugin_admin, 'ajax_force_clear_analyzed_urls');
        $plugin_loader->add_action('wp_ajax_cdn_get_statistics', $plugin_admin, 'ajax_get_cdn_statistics');
        $plugin_loader->add_action('wp_ajax_cdn_purge_cache', $plugin_admin, 'ajax_purge_cdn_cache');
        $plugin_loader->add_action('wp_ajax_cdn_test_functionality', $plugin_admin, 'ajax_test_cdn_functionality');
        $plugin_loader->add_action('wp_ajax_cdn_get_cdn_urls', $plugin_admin, 'ajax_get_cdn_urls');
        $plugin_loader->add_action('wp_ajax_cdn_test_replacement', $plugin_admin, 'ajax_test_cdn_replacement');
        $plugin_loader->add_action('wp_ajax_cdn_disable_temporarily', $plugin_admin, 'ajax_disable_cdn_temporarily');
        $plugin_loader->add_action('wp_ajax_cdn_save_custom_urls', $plugin_admin, 'ajax_save_custom_urls');
        $plugin_loader->add_action('wp_ajax_cdn_get_logs', $plugin_admin, 'ajax_get_logs');
        $plugin_loader->add_action('wp_ajax_cdn_github_oauth_connect', $plugin_admin, 'ajax_github_oauth_connect');
        $plugin_loader->add_action('wp_ajax_cdn_github_oauth_disconnect', $plugin_admin, 'ajax_github_oauth_disconnect');
        $plugin_loader->add_action('wp_ajax_cdn_validate_license', $plugin_admin, 'ajax_validate_license');
        $plugin_loader->add_action('wp_ajax_cdn_deactivate_license', $plugin_admin, 'ajax_deactivate_license');
        $plugin_loader->add_action('wp_ajax_cdn_check_license_status', $plugin_admin, 'ajax_check_license_status');
        $plugin_loader->add_action('wp_ajax_cdn_activate_license', $plugin_admin, 'ajax_activate_license');
        $plugin_loader->add_action('wp_ajax_cdn_sync_license_status', $plugin_admin, 'ajax_sync_license_status');
        $plugin_loader->add_action('wp_ajax_cdn_save_github_settings', $plugin_admin, 'ajax_save_github_settings');
        $plugin_loader->add_action('wp_ajax_cdn_github_manual_setup', $plugin_admin, 'ajax_github_manual_setup');
        $plugin_loader->add_action('wp_ajax_cdn_github_test_connection', $plugin_admin, 'ajax_github_test_connection');
        $plugin_loader->add_action('wp_ajax_github_oauth_success', $plugin_admin, 'ajax_github_oauth_success');
        $plugin_loader->add_action('wp_ajax_cdn_dismiss_theme_notice', $plugin_admin, 'ajax_dismiss_theme_notice');
        $plugin_loader->add_action('wp_ajax_cdn_clean_corrupted_urls', $plugin_admin, 'ajax_clean_corrupted_urls');
        $plugin_loader->add_action('wp_ajax_cdn_sync_existing_files', $plugin_admin, 'ajax_sync_existing_files');
        $plugin_loader->add_action('wp_ajax_cdn_add_analyzed_urls', $plugin_admin, 'ajax_add_analyzed_urls');
        $plugin_loader->add_action('wp_ajax_cdn_enable_now', $plugin_admin, 'ajax_enable_cdn_now');
        $plugin_loader->add_action('wp_ajax_cdn_debug_status', $plugin_admin, 'ajax_debug_cdn_status');
        $plugin_loader->add_action('wp_ajax_cdn_create_database_table', $plugin_admin, 'ajax_create_database_table');
        $plugin_loader->add_action('wp_ajax_cdn_force_url_replacement', $plugin_admin, 'ajax_force_url_replacement');
        $plugin_loader->add_action('wp_ajax_cdn_fix_corrupted_urls', $plugin_admin, 'ajax_fix_corrupted_urls');
        $plugin_loader->add_action('wp_ajax_cdn_test_github_upload', $plugin_admin, 'ajax_test_github_upload');
        $plugin_loader->add_action('wp_ajax_cdn_fix_github_repository', $plugin_admin, 'ajax_fix_github_repository');
        $plugin_loader->add_action('wp_ajax_cdn_create_github_repository', $plugin_admin, 'ajax_create_github_repository');
        $plugin_loader->add_action('wp_ajax_cdn_disable_auto_fix', $plugin_admin, 'ajax_disable_auto_fix');
        $plugin_loader->add_action('wp_ajax_cdn_clean_duplicate_cdn_urls', $plugin_admin, 'ajax_clean_duplicate_cdn_urls');
        $plugin_loader->add_action('wp_ajax_cdn_remove_all_corrupted_urls', $plugin_admin, 'ajax_remove_all_corrupted_urls');
        $plugin_loader->add_action('wp_ajax_cdn_immediate_url_cleaner', $plugin_admin, 'ajax_immediate_url_cleaner');
        $plugin_loader->add_action('wp_ajax_cdn_instant_url_cleaner', $plugin_admin, 'ajax_instant_url_cleaner');
        $plugin_loader->add_action('wp_ajax_cdn_emergency_url_cleaner', $plugin_admin, 'ajax_emergency_url_cleaner');
        $plugin_loader->add_action('wp_ajax_cdn_professional_cdn_reset', $plugin_admin, 'ajax_professional_cdn_reset');
        $plugin_loader->add_action('wp_ajax_cdn_complete_cdn_disable', $plugin_admin, 'ajax_complete_cdn_disable');
        $plugin_loader->add_action('wp_ajax_cdn_fix_uploaded_urls_like_custom', $plugin_admin, 'ajax_fix_uploaded_urls_like_custom');
        $plugin_loader->add_action('wp_ajax_cdn_comprehensive_url_replacement', $plugin_admin, 'ajax_comprehensive_url_replacement');
        $plugin_loader->add_action('wp_ajax_cdn_test_url_replacement', $plugin_admin, 'ajax_test_url_replacement');
        $plugin_loader->add_action('wp_ajax_cdn_clean_corrupted_urls_immediately', $plugin_admin, 'ajax_clean_corrupted_urls_immediately');
        $plugin_loader->add_action('wp_ajax_cdn_convert_existing_images_to_webp', $plugin_admin, 'ajax_convert_existing_images_to_webp');
        $plugin_loader->add_action('wp_ajax_cdn_get_fresh_nonce', $plugin_admin, 'ajax_get_fresh_nonce');
        $plugin_loader->add_action('wp_ajax_cdn_bulk_upload_files', $plugin_admin, 'ajax_bulk_upload_files');
        $plugin_loader->add_action('wp_ajax_cdn_smart_rewrite_files', $plugin_admin, 'ajax_smart_rewrite_files');
        $plugin_loader->add_action('wp_ajax_cdn_convert_existing_images_to_webp', $plugin_admin, 'ajax_convert_existing_images_to_webp');
        $plugin_loader->add_action('wp_ajax_cdn_github_test_connection', $plugin_admin, 'ajax_github_test_connection');
        $plugin_loader->add_action('wp_ajax_cdn_get_upload_progress', $plugin_admin, 'ajax_get_upload_progress');

        
        
        // Settings API hooks are now handled in init_admin method
    }
    
    // Clean CDN system is now handled by CDN_Integration_Clean class
    // No need for manual hooks - the clean system handles everything properly
    // GitHub OAuth callback - must be accessible without login
add_action('wp_ajax_cdn_github_callback', array($plugin_admin, 'ajax_github_callback'));
add_action('wp_ajax_nopriv_cdn_github_callback', array($plugin_admin, 'ajax_github_callback'));
    // Run all the hooks
    $plugin_loader->run();
}

// Fire up the plugin
run_wp_cdn_integration();

// Activation hook
register_activation_hook(__FILE__, 'wp_cdn_integration_activate');
function wp_cdn_integration_activate() {
    // Add default options if not exist
    if (!get_option('wp_cdn_integration_settings')) {
        add_option('wp_cdn_integration_settings', array(
            'enabled' => '0',            // Disabled by default to prevent issues
            'debug_mode' => '0',
            'github_username' => '',
            'github_repository' => '',
            'github_branch' => 'main',
            'github_token' => '',
            'file_types' => 'js,css,png,jpg,jpeg,gif,svg,woff,woff2,ttf,eot',  // More file types by default
            'excluded_paths' => '/wp-admin/*, /wp-login.php', // Exclude admin by default
            'custom_urls' => ''
        ));
    }
}
// Add to wp-cdn-integration.php - around line 120
function wp_cdn_restore_github_settings() {
    $github_settings = get_option('wp_cdn_integration_github_settings', array());
    $cdn_settings = get_option('wp_cdn_integration_settings', array());
    
    if (!empty($github_settings) && (empty($cdn_settings['github_username']) || empty($cdn_settings['github_repository']))) {
        $cdn_settings['github_username'] = $github_settings['username'];
        $cdn_settings['github_repository'] = $github_settings['repository'];
        $cdn_settings['github_branch'] = $github_settings['branch'];
        $cdn_settings['github_token'] = $github_settings['token'];
        update_option('wp_cdn_integration_settings', $cdn_settings);
    }
}
add_action('admin_init', 'wp_cdn_restore_github_settings');
// Deactivation hook
register_deactivation_hook(__FILE__, 'wp_cdn_integration_deactivate');
function wp_cdn_integration_deactivate() {
    // Clean up if needed
}

/**
 * Helper function to check if we're in an admin page.
 * More comprehensive than the built-in is_admin() which 
 * returns true for AJAX requests.
 *
 * @since 1.0.0
 * @return boolean True if in an admin page, false otherwise.
 */
function wp_cdn_is_admin_page() {
    // Check if it's the admin area
    if (!is_admin()) {
        return false;
    }
    
    // Check if this is an AJAX request from the frontend
    if (defined('DOING_AJAX') && DOING_AJAX) {
        $referer = wp_get_referer();
        if ($referer) {
            $referer_path = parse_url($referer, PHP_URL_PATH);
            if (strpos($referer_path, '/wp-admin/') === false) {
                return false;
            }
        }
    }
    
    return true;
}
// Add a diagnostic check to display CDN status
function wp_cdn_diagnostic() {
    if (!is_admin() && isset($_GET['cdn_debug']) && current_user_can('manage_options')) {
        $helper = new CDN_Integration_Helper(new CDN_Integration_Logger());
        $enabled = $helper->is_enabled() ? 'Yes' : 'No';
        $cdn_base = $helper->get_cdn_base_url();
        $custom_urls = $helper->get_custom_urls();
        
        echo '<div style="background:#fff; padding:15px; margin:15px; border:1px solid #ddd;">';
        echo '<h3>Free Unlimited CDN Diagnostic</h3>';
        echo '<p>CDN Enabled: ' . $enabled . '</p>';
        echo '<p>CDN Base URL: ' . $cdn_base . '</p>';
        echo '<p>Custom URLs Count: ' . count($custom_urls) . '</p>';
        echo '<ul>';
        foreach ($custom_urls as $url) {
            echo '<li>' . $url . '</li>';
        }
        echo '</ul>';
        echo '</div>';
    }
}
add_action('wp_footer', 'wp_cdn_diagnostic');
// إضافة رؤوس CORS لملفات الخطوط
function wp_cdn_add_cors_headers() {
    // تحقق مما إذا كان CDN مفعل
    $helper = new CDN_Integration_Helper(new CDN_Integration_Logger());
    if (!$helper->is_enabled()) {
        return;
    }
    
    // تحقق من نوع الملف المطلوب
    $file_path = isset($_SERVER['REQUEST_URI']) ? $_SERVER['REQUEST_URI'] : '';
    $file_ext = pathinfo($file_path, PATHINFO_EXTENSION);
    
    // قائمة امتدادات ملفات الخطوط
    $font_extensions = array('ttf', 'ttc', 'otf', 'eot', 'woff', 'woff2');
    
    // إضافة رؤوس CORS إذا كان الملف خطًا
    if (in_array(strtolower($file_ext), $font_extensions)) {
        header('Access-Control-Allow-Origin: *');
        header('Access-Control-Allow-Methods: GET, OPTIONS');
        header('Access-Control-Allow-Headers: Origin, X-Requested-With, Content-Type, Accept');
    }
}

// تشغيل الدالة قبل إرسال أي محتوى
add_action('init', 'wp_cdn_add_cors_headers', 1);
// وظيفة لمعالجة روابط ملفات الخطوط بشكل خاص
function wp_cdn_handle_font_urls($url, $original_url) {
    if (empty($url)) {
        return $url;
    }
    
    // تحقق من امتداد الملف
    $ext = strtolower(pathinfo($url, PATHINFO_EXTENSION));
    $font_extensions = array('ttf', 'ttc', 'otf', 'eot', 'woff', 'woff2');
    
    // إذا كان خطًا، أضف قيمة عشوائية للقضاء على مشكلة التخزين المؤقت
    if (in_array($ext, $font_extensions)) {
        $url = add_query_arg('cdnver', mt_rand(1000, 9999), $url);
    }
    
    return $url;
}

// إضافة مرشح لمعالجة روابط ملفات الخطوط
add_filter('wp_cdn_integration_rewritten_url', 'wp_cdn_handle_font_urls', 10, 2);

// All URL replacement is now handled by CDN_Integration_Clean class
// No need for duplicate functions

// Content URL replacement is now handled by CDN_Integration_Clean class

// HTML attribute replacement is now handled by CDN_Integration_Clean class

// All filters are now handled by CDN_Integration_Clean class
// No need for manual filter registration

// All attachment and image URL replacement is now handled by CDN_Integration_Clean class