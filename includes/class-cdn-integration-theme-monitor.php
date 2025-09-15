<?php
/**
 * Theme monitoring and change detection for CDN integration.
 *
 * @package WP_CDN_Integration
 * @since 2.0.0
 */

// If this file is called directly, abort.
if (!defined('WPINC')) {
    die;
}

/**
 * Theme monitoring class for CDN integration.
 *
 * @since 2.0.0
 */
class CDN_Integration_Theme_Monitor {

    /**
     * The helper instance.
     *
     * @since 2.0.0
     * @access protected
     * @var CDN_Integration_Helper $helper
     */
    protected $helper;

    /**
     * The logger instance.
     *
     * @since 2.0.0
     * @access protected
     * @var CDN_Integration_Logger $logger
     */
    protected $logger;

    /**
     * Initialize the theme monitor.
     *
     * @since 2.0.0
     * @param CDN_Integration_Helper $helper The helper instance.
     * @param CDN_Integration_Logger $logger The logger instance.
     */
    public function __construct($helper, $logger) {
        $this->helper = $helper;
        $this->logger = $logger;
        
        // Hook into theme switch action
        add_action('switch_theme', array($this, 'on_theme_switch'), 10, 3);
        
        // Add admin notice for theme changes
        add_action('admin_notices', array($this, 'show_theme_change_notice'));
    }

    /**
     * Handle theme switch event.
     *
     * @since 2.0.0
     * @param string $new_name The new theme name.
     * @param WP_Theme $new_theme The new theme object.
     * @param WP_Theme $old_theme The old theme object.
     */
    public function on_theme_switch($new_name, $new_theme, $old_theme) {
        // Log the theme change
        $this->logger->log("Theme changed from '{$old_theme->get('Name')}' to '{$new_name}'", 'info');
        
        // Store theme change information
        $theme_change_data = array(
            'old_theme' => array(
                'name' => $old_theme->get('Name'),
                'version' => $old_theme->get('Version'),
                'template' => $old_theme->get_template(),
                'stylesheet' => $old_theme->get_stylesheet()
            ),
            'new_theme' => array(
                'name' => $new_theme->get('Name'),
                'version' => $new_theme->get('Version'),
                'template' => $new_theme->get_template(),
                'stylesheet' => $new_theme->get_stylesheet()
            ),
            'change_time' => current_time('mysql'),
            'user_id' => get_current_user_id()
        );
        
        update_option('wp_cdn_integration_last_theme_change', $theme_change_data);
        
        // Check if there are uploaded files that might conflict
        $cdn_urls = get_option('wp_cdn_integration_cdn_urls', array());
        $uploaded_files_count = 0;
        
        foreach ($cdn_urls as $url_item) {
            if (isset($url_item['source']) && $url_item['source'] === 'upload') {
                $uploaded_files_count++;
            }
        }
        
        if ($uploaded_files_count > 0) {
            // Set a flag to show theme change notice
            update_option('wp_cdn_integration_theme_change_notice', true);
            
            $this->logger->log("Theme change detected with {$uploaded_files_count} uploaded files. User should be notified to clean up CDN files.", 'warning');
        }
    }

    /**
     * Show theme change notice in admin.
     *
     * @since 2.0.0
     */
    public function show_theme_change_notice() {
        // Only show on CDN integration admin pages
        if (!isset($_GET['page']) || $_GET['page'] !== 'wp-cdn-integration') {
            return;
        }
        
        $show_notice = get_option('wp_cdn_integration_theme_change_notice', false);
        if (!$show_notice) {
            return;
        }
        
        $theme_change_data = get_option('wp_cdn_integration_last_theme_change', array());
        $cdn_urls = get_option('wp_cdn_integration_cdn_urls', array());
        $uploaded_files_count = 0;
        
        foreach ($cdn_urls as $url_item) {
            if (isset($url_item['source']) && $url_item['source'] === 'upload') {
                $uploaded_files_count++;
            }
        }
        
        if ($uploaded_files_count > 0) {
            $old_theme_name = isset($theme_change_data['old_theme']['name']) ? $theme_change_data['old_theme']['name'] : 'Previous Theme';
            $new_theme_name = isset($theme_change_data['new_theme']['name']) ? $theme_change_data['new_theme']['name'] : 'Current Theme';
            ?>
            <div class="notice notice-warning is-dismissible" id="cdn-theme-change-notice">
                <div style="display: flex; align-items: flex-start; gap: 15px;">
                    <div style="flex-shrink: 0;">
                        <span class="dashicons dashicons-warning" style="color: #f39c12; font-size: 24px; margin-top: 2px;"></span>
                    </div>
                    <div style="flex: 1;">
                        <h3 style="margin-top: 0; color: #856404;">
                            <?php esc_html_e('Theme Change Detected - CDN Cleanup Recommended', 'wp-cdn-integration'); ?>
                        </h3>
                        <p style="color: #856404; margin-bottom: 15px; line-height: 1.6;">
                            <?php 
                            printf(
                                esc_html__('You recently changed your theme from "%s" to "%s". You currently have %d files uploaded to the CDN that may conflict with your new theme.', 'wp-cdn-integration'),
                                esc_html($old_theme_name),
                                esc_html($new_theme_name),
                                $uploaded_files_count
                            );
                            ?>
                        </p>
                        <div style="background: #fff3cd; border: 1px solid #ffeaa7; border-radius: 4px; padding: 15px; margin-bottom: 15px;">
                            <h4 style="margin-top: 0; color: #856404;">
                                <?php esc_html_e('Recommended Actions:', 'wp-cdn-integration'); ?>
                            </h4>
                            <ol style="color: #856404; margin: 0; padding-left: 20px;">
                                <li><?php esc_html_e('Delete all uploaded files from the CDN to prevent conflicts', 'wp-cdn-integration'); ?></li>
                                <li><?php esc_html_e('Test your new theme to ensure it displays correctly', 'wp-cdn-integration'); ?></li>
                                <li><?php esc_html_e('Re-upload only the files needed for your new theme', 'wp-cdn-integration'); ?></li>
                            </ol>
                        </div>
                        <div style="display: flex; gap: 10px; flex-wrap: wrap;">
                            <button type="button" class="button button-primary" id="cdn-cleanup-files" 
                                    style="background: #dc3545; border-color: #dc3545;">
                                <span class="dashicons dashicons-trash" style="margin-right: 5px;"></span>
                                <?php esc_html_e('Clean Up CDN Files', 'wp-cdn-integration'); ?>
                            </button>
                            <button type="button" class="button button-secondary" id="cdn-dismiss-notice">
                                <?php esc_html_e('Dismiss Notice', 'wp-cdn-integration'); ?>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
            
            <script type="text/javascript">
            jQuery(document).ready(function($) {
                // Handle cleanup button
                $('#cdn-cleanup-files').on('click', function() {
                    if (confirm('<?php esc_js(__('Are you sure you want to delete all uploaded files from the CDN? This will restore them to their original URLs.', 'wp-cdn-integration')); ?>')) {
                        // Trigger the delete all function
                        if (typeof clearAllCdnFiles === 'function') {
                            clearAllCdnFiles();
                        } else {
                            // Fallback AJAX call
                            $.ajax({
                                url: ajaxurl,
                                type: 'POST',
                                data: {
                                    action: 'cdn_clear_all_files',
                                    nonce: '<?php echo wp_create_nonce('wp-cdn-integration-nonce'); ?>'
                                },
                                success: function(response) {
                                    if (response.success) {
                                        alert('<?php esc_js(__('All files removed from CDN successfully!', 'wp-cdn-integration')); ?>');
                                        location.reload();
                                    } else {
                                        alert('<?php esc_js(__('Error clearing files: ', 'wp-cdn-integration')); ?>' + response.data.message);
                                    }
                                },
                                error: function() {
                                    alert('<?php esc_js(__('Error clearing files', 'wp-cdn-integration')); ?>');
                                }
                            });
                        }
                    }
                });
                
                // Handle dismiss button
                $('#cdn-dismiss-notice').on('click', function() {
                    $('#cdn-theme-change-notice').fadeOut();
                    
                    // Dismiss the notice permanently
                    $.ajax({
                        url: ajaxurl,
                        type: 'POST',
                        data: {
                            action: 'cdn_dismiss_theme_notice',
                            nonce: '<?php echo wp_create_nonce('wp-cdn-integration-nonce'); ?>'
                        }
                    });
                });
            });
            </script>
            <?php
        }
    }

    /**
     * Get theme change information.
     *
     * @since 2.0.0
     * @return array|false Theme change data or false if no recent change.
     */
    public function get_last_theme_change() {
        return get_option('wp_cdn_integration_last_theme_change', false);
    }

    /**
     * Check if theme change notice should be shown.
     *
     * @since 2.0.0
     * @return bool True if notice should be shown.
     */
    public function should_show_theme_notice() {
        return get_option('wp_cdn_integration_theme_change_notice', false);
    }

    /**
     * Dismiss theme change notice.
     *
     * @since 2.0.0
     */
    public function dismiss_theme_notice() {
        delete_option('wp_cdn_integration_theme_change_notice');
    }
}
