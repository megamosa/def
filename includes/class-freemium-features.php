<?php
/**
 * Freemium Features Class
 * 
 * Handles feature restrictions and upgrade prompts for free vs pro versions
 * 
 * @package WP_CDN_Integration
 * @since 2.0.0
 */

if (!defined('ABSPATH')) {
    exit;
}

class CDN_Integration_Freemium_Features {
    
    /**
     * License manager instance
     * 
     * @var CDN_Integration_License_Manager
     */
    private $license_manager;
    
    /**
     * Constructor
     * 
     * @since 2.0.0
     */
    public function __construct() {
        $this->license_manager = new CDN_Integration_License_Manager();
    }
    
    /**
     * Check if user can add more files of a specific type
     * 
     * @since 2.0.0
     * @param string $file_type File type (css, js, image)
     * @return array Result with can_add and message
     */
    public function can_add_file($file_type) {
        $feature = $file_type . '_files';
        
        if ($this->license_manager->is_feature_available($feature)) {
            return array(
                'can_add' => true,
                'message' => ''
            );
        }
        
        $current_usage = $this->license_manager->get_current_usage($feature);
        $limit = $this->license_manager->get_usage_limit($feature);
        
        return array(
            'can_add' => false,
            'message' => sprintf(
                __('You have reached the limit of %d %s files in the free version. Upgrade to Pro for unlimited files.', 'wp-cdn-integration'),
                $limit,
                strtoupper($file_type)
            ),
            'upgrade_url' => $this->license_manager->get_upgrade_url()
        );
    }
    
    /**
     * Check if custom URLs feature is available
     * 
     * @since 2.0.0
     * @return array Result with available and message
     */
    public function is_custom_urls_available() {
        if ($this->license_manager->is_feature_available('custom_urls')) {
            return array(
                'available' => true,
                'message' => ''
            );
        }
        
        return array(
            'available' => false,
            'message' => __('Custom URLs feature is available in Pro version only. Upgrade to unlock this feature.', 'wp-cdn-integration'),
            'upgrade_url' => $this->license_manager->get_upgrade_url()
        );
    }
    
    /**
     * Block custom URLs access for free users
     * 
     * @since 2.0.0
     * @return bool|WP_Error True if allowed, WP_Error if blocked
     */
    public function block_custom_urls_access() {
        if (!$this->license_manager->is_license_valid()) {
            return new WP_Error(
                'custom_urls_pro_only',
                __('Custom URLs feature is available in Pro version only. Please upgrade to access this feature.', 'wp-cdn-integration'),
                array(
                    'upgrade_url' => $this->license_manager->get_upgrade_url(),
                    'feature' => 'custom_urls'
                )
            );
        }
        
        return true;
    }
    
    /**
     * Check if batch processing is available
     * 
     * @since 2.0.0
     * @return array Result with available and message
     */
    public function is_batch_processing_available() {
        if ($this->license_manager->is_feature_available('batch_processing')) {
            return array(
                'available' => true,
                'message' => ''
            );
        }
        
        return array(
            'available' => false,
            'message' => __('Batch processing is available in Pro version only. Upgrade to unlock this feature.', 'wp-cdn-integration'),
            'upgrade_url' => $this->license_manager->get_upgrade_url()
        );
    }
    
    /**
     * Check if advanced analytics/statistics is available
     * 
     * @since 2.0.0
     * @return array Result with available and message
     */
    public function is_advanced_analytics_available() {
        if ($this->license_manager->is_feature_available('advanced_analytics')) {
            return array(
                'available' => true,
                'message' => ''
            );
        }
        
        return array(
            'available' => false,
            'message' => __('Advanced analytics and detailed statistics are available in Pro version only. Upgrade to unlock comprehensive performance insights.', 'wp-cdn-integration'),
            'upgrade_url' => $this->license_manager->get_upgrade_url()
        );
    }
    
    /**
     * Block statistics access for free users
     * 
     * @since 2.0.0
     * @return bool|WP_Error True if allowed, WP_Error if blocked
     */
    public function block_statistics_access() {
        if (!$this->license_manager->is_license_valid()) {
            return new WP_Error(
                'statistics_pro_only',
                __('Advanced statistics and analytics are available in Pro version only. Please upgrade to access detailed performance insights.', 'wp-cdn-integration'),
                array(
                    'upgrade_url' => $this->license_manager->get_upgrade_url(),
                    'feature' => 'advanced_analytics'
                )
            );
        }
        
        return true;
    }
    
    /**
     * Get usage statistics for display
     * 
     * @since 2.0.0
     * @return array Usage stats
     */
    public function get_usage_stats() {
        $stats = array();
        
        $file_types = array('css', 'js', 'image');
        
        foreach ($file_types as $type) {
            $feature = $type . '_files';
            $current = $this->license_manager->get_current_usage($feature);
            $limit = $this->license_manager->get_usage_limit($feature);
            
            $stats[$type] = array(
                'current' => $current,
                'limit' => $limit,
                'unlimited' => $limit === -1,
                'percentage' => ($limit === -1 || $limit === 0) ? 0 : ($current / $limit) * 100,
                'can_add_more' => $this->license_manager->is_feature_available($feature)
            );
        }
        
        // Custom URLs
        $custom_urls_current = $this->license_manager->get_current_usage('custom_urls');
        $custom_urls_limit = $this->license_manager->get_usage_limit('custom_urls');
        
        $stats['custom_urls'] = array(
            'current' => $custom_urls_current,
            'limit' => $custom_urls_limit,
            'unlimited' => $custom_urls_limit === -1,
            'percentage' => ($custom_urls_limit === -1 || $custom_urls_limit === 0) ? 0 : ($custom_urls_current / $custom_urls_limit) * 100,
            'can_add_more' => $this->license_manager->is_feature_available('custom_urls')
        );
        
        return $stats;
    }
    
    /**
     * Get upgrade prompt HTML
     * 
     * @since 2.0.0
     * @param string $feature Feature that requires upgrade
     * @param string $context Context for the prompt
     * @return string HTML for upgrade prompt
     */
    public function get_upgrade_prompt($feature, $context = '') {
        $upgrade_url = $this->license_manager->get_upgrade_url();
        $license_info = $this->license_manager->get_license_info();
        
        $prompts = array(
            'css_files' => array(
                'title' => __('Upgrade to Pro for Unlimited CSS Files', 'wp-cdn-integration'),
                'description' => __('The free version allows up to 5 CSS files. Upgrade to Pro for unlimited CSS file uploads and advanced optimization features.', 'wp-cdn-integration')
            ),
            'js_files' => array(
                'title' => __('Upgrade to Pro for Unlimited JavaScript Files', 'wp-cdn-integration'),
                'description' => __('The free version allows up to 5 JavaScript files. Upgrade to Pro for unlimited JS file uploads and advanced minification.', 'wp-cdn-integration')
            ),
            'image_files' => array(
                'title' => __('Upgrade to Pro for Unlimited Image Files', 'wp-cdn-integration'),
                'description' => __('The free version allows up to 5 image files. Upgrade to Pro for unlimited image uploads and automatic optimization.', 'wp-cdn-integration')
            ),
            'custom_urls' => array(
                'title' => __('Custom URLs - Pro Feature', 'wp-cdn-integration'),
                'description' => __('Custom URL management is a Pro feature. Upgrade to create custom CDN URLs and advanced routing rules.', 'wp-cdn-integration')
            ),
            'batch_processing' => array(
                'title' => __('Batch Processing - Pro Feature', 'wp-cdn-integration'),
                'description' => __('Batch file processing and bulk operations are Pro features. Upgrade to process multiple files simultaneously.', 'wp-cdn-integration')
            ),
            'advanced_analytics' => array(
                'title' => __('Advanced Analytics - Pro Feature', 'wp-cdn-integration'),
                'description' => __('Detailed performance statistics and analytics are Pro features. Upgrade to unlock comprehensive insights and reporting.', 'wp-cdn-integration')
            )
        );
        
        $prompt = $prompts[$feature] ?? array(
            'title' => __('Pro Feature', 'wp-cdn-integration'),
            'description' => __('This feature is available in the Pro version only.', 'wp-cdn-integration')
        );
        
        ob_start();
        ?>
        <div class="wp-cdn-upgrade-prompt">
            <div class="upgrade-prompt-header">
                <span class="dashicons dashicons-star-filled"></span>
                <h3><?php echo esc_html($prompt['title']); ?></h3>
            </div>
            <div class="upgrade-prompt-content">
                <p><?php echo esc_html($prompt['description']); ?></p>
                <div class="upgrade-prompt-actions">
                    <a href="<?php echo esc_url($upgrade_url); ?>" class="button button-primary" target="_blank">
                        <span class="dashicons dashicons-external"></span>
                        <?php _e('Upgrade to Pro', 'wp-cdn-integration'); ?>
                    </a>
                    <button type="button" class="button button-secondary dismiss-prompt">
                        <?php _e('Maybe Later', 'wp-cdn-integration'); ?>
                    </button>
                </div>
            </div>
            <div class="upgrade-prompt-features">
                <h4><?php _e('Pro Features Include:', 'wp-cdn-integration'); ?></h4>
                <ul>
                    <li><span class="dashicons dashicons-yes"></span> <?php _e('Unlimited file uploads', 'wp-cdn-integration'); ?></li>
                    <li><span class="dashicons dashicons-yes"></span> <?php _e('Custom URL management', 'wp-cdn-integration'); ?></li>
                    <li><span class="dashicons dashicons-yes"></span> <?php _e('Batch processing', 'wp-cdn-integration'); ?></li>
                    <li><span class="dashicons dashicons-yes"></span> <?php _e('Advanced analytics', 'wp-cdn-integration'); ?></li>
                    <li><span class="dashicons dashicons-yes"></span> <?php _e('Priority support', 'wp-cdn-integration'); ?></li>
                </ul>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }
    
    /**
     * Get professional upgrade prompt for Custom URLs tab
     * 
     * @since 2.0.0
     * @return string HTML for Custom URLs upgrade prompt
     */
    public function get_custom_urls_upgrade_prompt() {
        $upgrade_url = $this->license_manager->get_upgrade_url();
        
        ob_start();
        ?>
        <div class="wp-cdn-freemium-overlay">
            <div class="freemium-content">
                <div class="freemium-header">
                    <div class="freemium-icon">
                        <span class="dashicons dashicons-admin-links"></span>
                    </div>
                    <div class="freemium-title">
                        <h2><?php _e('Custom URLs Management', 'wp-cdn-integration'); ?></h2>
                        <p><?php _e('Professional CDN URL management and routing', 'wp-cdn-integration'); ?></p>
                    </div>
                </div>
                
                <div class="freemium-features">
                    <div class="feature-grid">
                        <div class="feature-item">
                            <div class="feature-icon">
                                <span class="dashicons dashicons-admin-links"></span>
                            </div>
                            <div class="feature-content">
                                <h4><?php _e('Custom URL Routing', 'wp-cdn-integration'); ?></h4>
                                <p><?php _e('Create custom CDN URLs for any file or resource on your website', 'wp-cdn-integration'); ?></p>
                            </div>
                        </div>
                        
                        <div class="feature-item">
                            <div class="feature-icon">
                                <span class="dashicons dashicons-admin-tools"></span>
                            </div>
                            <div class="feature-content">
                                <h4><?php _e('URL Validation', 'wp-cdn-integration'); ?></h4>
                                <p><?php _e('Automatically validate URLs and check file accessibility', 'wp-cdn-integration'); ?></p>
                            </div>
                        </div>
                        
                        <div class="feature-item">
                            <div class="feature-icon">
                                <span class="dashicons dashicons-upload"></span>
                            </div>
                            <div class="feature-content">
                                <h4><?php _e('Batch Upload', 'wp-cdn-integration'); ?></h4>
                                <p><?php _e('Upload multiple files to GitHub repository simultaneously', 'wp-cdn-integration'); ?></p>
                            </div>
                        </div>
                        
                        <div class="feature-item">
                            <div class="feature-icon">
                                <span class="dashicons dashicons-search"></span>
                            </div>
                            <div class="feature-content">
                                <h4><?php _e('URL Analyzer Integration', 'wp-cdn-integration'); ?></h4>
                                <p><?php _e('Import URLs directly from the URL Analyzer results', 'wp-cdn-integration'); ?></p>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="freemium-cta">
                    <div class="cta-content">
                        <h3><?php _e('Unlock Custom URL Management', 'wp-cdn-integration'); ?></h3>
                        <p><?php _e('Upgrade to Pro and get unlimited custom URL management with advanced routing and validation features.', 'wp-cdn-integration'); ?></p>
                        <a href="<?php echo esc_url($upgrade_url); ?>" class="button button-primary button-large" target="_blank">
                            <span class="dashicons dashicons-star-filled"></span>
                            <?php _e('Upgrade to Pro', 'wp-cdn-integration'); ?>
                        </a>
                    </div>
                </div>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }
    
    /**
     * Get professional upgrade prompt for Statistics tab
     * 
     * @since 2.0.0
     * @return string HTML for Statistics upgrade prompt
     */
    public function get_statistics_upgrade_prompt() {
        $upgrade_url = $this->license_manager->get_upgrade_url();
        
        ob_start();
        ?>
        <div class="wp-cdn-freemium-overlay">
            <div class="freemium-content">
                <div class="freemium-header">
                    <div class="freemium-icon">
                        <span class="dashicons dashicons-chart-bar"></span>
                    </div>
                    <div class="freemium-title">
                        <h2><?php _e('Advanced Performance Analytics', 'wp-cdn-integration'); ?></h2>
                        <p><?php _e('Comprehensive insights and detailed performance statistics', 'wp-cdn-integration'); ?></p>
                    </div>
                </div>
                
                <div class="freemium-features">
                    <div class="feature-grid">
                        <div class="feature-item">
                            <div class="feature-icon">
                                <span class="dashicons dashicons-performance"></span>
                            </div>
                            <div class="feature-content">
                                <h4><?php _e('Performance Metrics', 'wp-cdn-integration'); ?></h4>
                                <p><?php _e('Detailed before/after performance comparisons with load time improvements', 'wp-cdn-integration'); ?></p>
                            </div>
                        </div>
                        
                        <div class="feature-item">
                            <div class="feature-icon">
                                <span class="dashicons dashicons-chart-line"></span>
                            </div>
                            <div class="feature-content">
                                <h4><?php _e('Interactive Charts', 'wp-cdn-integration'); ?></h4>
                                <p><?php _e('Visual charts and graphs showing performance trends and file distribution', 'wp-cdn-integration'); ?></p>
                            </div>
                        </div>
                        
                        <div class="feature-item">
                            <div class="feature-icon">
                                <span class="dashicons dashicons-download"></span>
                            </div>
                            <div class="feature-content">
                                <h4><?php _e('Bandwidth Analytics', 'wp-cdn-integration'); ?></h4>
                                <p><?php _e('Track bandwidth savings and server load reduction metrics', 'wp-cdn-integration'); ?></p>
                            </div>
                        </div>
                        
                        <div class="feature-item">
                            <div class="feature-icon">
                                <span class="dashicons dashicons-admin-site"></span>
                            </div>
                            <div class="feature-content">
                                <h4><?php _e('File Statistics', 'wp-cdn-integration'); ?></h4>
                                <p><?php _e('Detailed file-by-file statistics with size, type, and performance data', 'wp-cdn-integration'); ?></p>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="freemium-cta">
                    <div class="cta-content">
                        <h3><?php _e('Unlock Advanced Analytics', 'wp-cdn-integration'); ?></h3>
                        <p><?php _e('Upgrade to Pro and get comprehensive performance analytics with detailed insights and reporting.', 'wp-cdn-integration'); ?></p>
                        <a href="<?php echo esc_url($upgrade_url); ?>" class="button button-primary button-large" target="_blank">
                            <span class="dashicons dashicons-star-filled"></span>
                            <?php _e('Upgrade to Pro', 'wp-cdn-integration'); ?>
                        </a>
                    </div>
                </div>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }
    
    /**
     * Get license status widget HTML
     * 
     * @since 2.0.0
     * @return string HTML for license status widget
     */
    public function get_license_status_widget() {
        $license_info = $this->license_manager->get_license_info();
        $usage_stats = $this->get_usage_stats();
        
        ob_start();
        ?>
        <div class="wp-cdn-license-widget">
            <div class="license-status-header">
                <span class="license-status-icon dashicons dashicons-<?php echo $license_info['is_valid'] ? 'yes-alt' : 'warning'; ?>"></span>
                <div class="license-status-info">
                    <h4><?php echo esc_html($license_info['status_label']); ?></h4>
                    <?php if ($license_info['is_valid'] && !empty($license_info['customer_email'])): ?>
                        <p class="license-email"><?php echo esc_html($license_info['customer_email']); ?></p>
                    <?php endif; ?>
                </div>
            </div>
            
            <?php if (!$license_info['is_valid']): ?>
                <div class="license-usage-stats">
                    <h5><?php _e('Usage Limits', 'wp-cdn-integration'); ?></h5>
                    <?php foreach (array('css', 'js', 'image') as $type): ?>
                        <?php $stat = $usage_stats[$type]; ?>
                        <div class="usage-stat">
                            <div class="usage-label">
                                <span><?php echo strtoupper($type); ?> <?php _e('Files', 'wp-cdn-integration'); ?></span>
                                <span class="usage-count"><?php echo $stat['current']; ?>/<?php echo $stat['unlimited'] ? '∞' : $stat['limit']; ?></span>
                            </div>
                            <div class="usage-bar">
                                <div class="usage-fill" style="width: <?php echo min(100, $stat['percentage']); ?>%"></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                
                <div class="license-upgrade-cta">
                    <a href="<?php echo esc_url($this->license_manager->get_upgrade_url()); ?>" class="button button-primary" target="_blank">
                        <span class="dashicons dashicons-star-filled"></span>
                        <?php _e('Upgrade to Pro', 'wp-cdn-integration'); ?>
                    </a>
                </div>
            <?php else: ?>
                <div class="license-pro-features">
                    <p class="pro-status"><?php _e('All Pro features are unlocked!', 'wp-cdn-integration'); ?></p>
                    <?php if ($this->license_manager->needs_renewal()): ?>
                        <div class="renewal-notice">
                            <p><?php _e('Your license expires soon. Renew to continue enjoying Pro features.', 'wp-cdn-integration'); ?></p>
                            <a href="<?php echo esc_url($this->license_manager->get_renewal_url()); ?>" class="button button-secondary" target="_blank">
                                <?php _e('Renew License', 'wp-cdn-integration'); ?>
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
        <?php
        return ob_get_clean();
    }
    
    /**
     * Add upgrade prompts to admin notices
     * 
     * @since 2.0.0
     */
    public function add_upgrade_notices() {
        if ($this->license_manager->is_license_valid()) {
            return; // Don't show notices for Pro users
        }
        
        $screen = get_current_screen();
        if (!$screen || strpos($screen->id, 'wp-cdn-integration') === false) {
            return;
        }
        
        $usage_stats = $this->get_usage_stats();
        $show_notice = false;
        
        // Check if any limits are close to being reached
        foreach (array('css', 'js', 'image') as $type) {
            $stat = $usage_stats[$type];
            if ($stat['percentage'] >= 80) {
                $show_notice = true;
                break;
            }
        }
        
        if ($show_notice) {
            add_action('admin_notices', array($this, 'display_usage_warning_notice'));
        }
    }
    
    /**
     * Display usage warning notice
     * 
     * @since 2.0.0
     */
    public function display_usage_warning_notice() {
        $usage_stats = $this->get_usage_stats();
        $upgrade_url = $this->license_manager->get_upgrade_url();
        
        ?>
        <div class="notice notice-warning is-dismissible wp-cdn-usage-notice">
            <div class="notice-content">
                <h4><?php _e('Approaching Free Version Limits', 'wp-cdn-integration'); ?></h4>
                <p><?php _e('You\'re close to reaching the free version limits. Consider upgrading to Pro for unlimited file uploads.', 'wp-cdn-integration'); ?></p>
                <div class="usage-summary">
                    <?php foreach (array('css', 'js', 'image') as $type): ?>
                        <?php $stat = $usage_stats[$type]; ?>
                        <span class="usage-item">
                            <?php echo strtoupper($type); ?>: <?php echo $stat['current']; ?>/<?php echo $stat['unlimited'] ? '∞' : $stat['limit']; ?>
                        </span>
                    <?php endforeach; ?>
                </div>
                <div class="notice-actions">
                    <a href="<?php echo esc_url($upgrade_url); ?>" class="button button-primary" target="_blank">
                        <?php _e('Upgrade to Pro', 'wp-cdn-integration'); ?>
                    </a>
                    <button type="button" class="button button-secondary dismiss-notice">
                        <?php _e('Dismiss', 'wp-cdn-integration'); ?>
                    </button>
                </div>
            </div>
        </div>
        <?php
    }
    
    /**
     * Filter file upload based on license limits
     * 
     * @since 2.0.0
     * @param string $file_type File type being uploaded
     * @return bool|WP_Error True if allowed, WP_Error if not
     */
    public function filter_file_upload($file_type) {
        $result = $this->can_add_file($file_type);
        
        if (!$result['can_add']) {
            return new WP_Error(
                'license_limit_reached',
                $result['message'],
                array('upgrade_url' => $result['upgrade_url'])
            );
        }
        
        return true;
    }
    
    /**
     * Get feature comparison table HTML
     * 
     * @since 2.0.0
     * @return string HTML for feature comparison
     */
    public function get_feature_comparison_table() {
        ob_start();
        ?>
        <div class="wp-cdn-feature-comparison">
            <table class="wp-list-table widefat fixed striped">
                <thead>
                    <tr>
                        <th><?php _e('Feature', 'wp-cdn-integration'); ?></th>
                        <th class="free-column"><?php _e('Free', 'wp-cdn-integration'); ?></th>
                        <th class="pro-column"><?php _e('Pro', 'wp-cdn-integration'); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td><?php _e('CSS Files', 'wp-cdn-integration'); ?></td>
                        <td class="free-column">5 files</td>
                        <td class="pro-column"><?php _e('Unlimited', 'wp-cdn-integration'); ?></td>
                    </tr>
                    <tr>
                        <td><?php _e('JavaScript Files', 'wp-cdn-integration'); ?></td>
                        <td class="free-column">5 files</td>
                        <td class="pro-column"><?php _e('Unlimited', 'wp-cdn-integration'); ?></td>
                    </tr>
                    <tr>
                        <td><?php _e('Image Files', 'wp-cdn-integration'); ?></td>
                        <td class="free-column">5 files</td>
                        <td class="pro-column"><?php _e('Unlimited', 'wp-cdn-integration'); ?></td>
                    </tr>
                    <tr>
                        <td><?php _e('Custom URLs', 'wp-cdn-integration'); ?></td>
                        <td class="free-column"><span class="dashicons dashicons-no"></span></td>
                        <td class="pro-column"><span class="dashicons dashicons-yes"></span></td>
                    </tr>
                    <tr>
                        <td><?php _e('Batch Processing', 'wp-cdn-integration'); ?></td>
                        <td class="free-column"><span class="dashicons dashicons-no"></span></td>
                        <td class="pro-column"><span class="dashicons dashicons-yes"></span></td>
                    </tr>
                    <tr>
                        <td><?php _e('Advanced Analytics', 'wp-cdn-integration'); ?></td>
                        <td class="free-column"><span class="dashicons dashicons-no"></span></td>
                        <td class="pro-column"><span class="dashicons dashicons-yes"></span></td>
                    </tr>
                    <tr>
                        <td><?php _e('Priority Support', 'wp-cdn-integration'); ?></td>
                        <td class="free-column"><span class="dashicons dashicons-no"></span></td>
                        <td class="pro-column"><span class="dashicons dashicons-yes"></span></td>
                    </tr>
                </tbody>
            </table>
            <div class="comparison-actions">
                <a href="<?php echo esc_url($this->license_manager->get_upgrade_url()); ?>" class="button button-primary button-large" target="_blank">
                    <?php _e('Upgrade to Pro', 'wp-cdn-integration'); ?>
                </a>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }
    
    /**
     * Check if WebP conversion feature is available
     * 
     * @since 2.0.0
     * @return array Result with available and message
     */
    public function is_webp_conversion_available() {
        if ($this->license_manager->is_feature_available('webp_conversion')) {
            return array(
                'available' => true,
                'message' => ''
            );
        }
        
        return array(
            'available' => false,
            'message' => __('Automatic WebP conversion is available in Pro version only. Upgrade to reduce image file sizes by up to 50% and improve page loading times.', 'wp-cdn-integration'),
            'upgrade_url' => $this->license_manager->get_upgrade_url()
        );
    }
    
    /**
     * Get WebP conversion upgrade prompt
     * 
     * @since 2.0.0
     * @return string HTML upgrade prompt
     */
    public function get_webp_conversion_upgrade_prompt() {
        $upgrade_url = $this->license_manager->get_upgrade_url();
        
        return '
        <div class="wp-cdn-freemium-overlay">
            <div class="freemium-content">
                <div class="freemium-header">
                    <div class="freemium-icon">
                        <span class="dashicons dashicons-format-image"></span>
                    </div>
                    <div class="freemium-title">
                        <h2>' . __('Auto WebP Conversion', 'wp-cdn-integration') . '</h2>
                        <p>' . __('Automatically convert uploaded images to WebP format for better performance', 'wp-cdn-integration') . '</p>
                    </div>
                </div>
                
                <div class="freemium-features">
                    <div class="feature-grid">
                        <div class="feature-item">
                            <div class="feature-icon">
                                <span class="dashicons dashicons-performance"></span>
                            </div>
                            <h4>' . __('Up to 50% Smaller', 'wp-cdn-integration') . '</h4>
                            <p>' . __('Reduce image file sizes by up to 50% compared to PNG format', 'wp-cdn-integration') . '</p>
                        </div>
                        
                        <div class="feature-item">
                            <div class="feature-icon">
                                <span class="dashicons dashicons-admin-tools"></span>
                            </div>
                            <h4>' . __('Automatic Conversion', 'wp-cdn-integration') . '</h4>
                            <p>' . __('Convert images automatically during upload process', 'wp-cdn-integration') . '</p>
                        </div>
                        
                        <div class="feature-item">
                            <div class="feature-icon">
                                <span class="dashicons dashicons-shield"></span>
                            </div>
                            <h4>' . __('Smart Fallback', 'wp-cdn-integration') . '</h4>
                            <p>' . __('Automatic fallback to original format for unsupported browsers', 'wp-cdn-integration') . '</p>
                        </div>
                        
                        <div class="feature-item">
                            <div class="feature-icon">
                                <span class="dashicons dashicons-admin-settings"></span>
                            </div>
                            <h4>' . __('Quality Control', 'wp-cdn-integration') . '</h4>
                            <p>' . __('Adjustable compression quality and format selection', 'wp-cdn-integration') . '</p>
                        </div>
                    </div>
                </div>
                
                <div class="freemium-cta">
                    <div class="cta-content">
                        <h3>' . __('Unlock Auto WebP Conversion', 'wp-cdn-integration') . '</h3>
                        <p>' . __('Get up to 50% smaller image files and faster page loading times with automatic WebP conversion.', 'wp-cdn-integration') . '</p>
                        <a href="' . esc_url($upgrade_url) . '" target="_blank" class="button button-primary button-hero">
                            <span class="dashicons dashicons-star-filled"></span>
                            ' . __('Upgrade to Pro - $49', 'wp-cdn-integration') . '
                        </a>
                    </div>
                </div>
            </div>
        </div>';
    }
}
