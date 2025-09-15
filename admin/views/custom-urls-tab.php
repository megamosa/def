<?php
/**
 * Custom URLs Tab
 * 
 * @package WP_CDN_Integration
 * @since 2.0.0
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Get current settings
$options = get_option('wp_cdn_integration_settings', array());
$custom_urls = isset($options['custom_urls']) ? $options['custom_urls'] : '';
$custom_urls_array = !empty($custom_urls) ? explode("\n", $custom_urls) : array();
$custom_url_count = count(array_filter($custom_urls_array));

$github_configured = (!empty($options['github_username']) && 
                     !empty($options['github_repository']) && 
                     !empty($options['github_token']));

// Get license information
$license_manager = new CDN_Integration_License_Manager();
$freemium_features = new CDN_Integration_Freemium_Features();
$license_info = $license_manager->get_license_info();
$is_pro = $license_manager->is_license_valid();
$custom_urls_allowed = $license_manager->is_feature_available('custom_urls');
?>

<div class="cdn-tab-panel" id="custom-tab">
    <?php if ($is_pro): ?>
    <div class="dashboard-card">
        <div class="card-header">
            <h2>
                <span class="dashicons dashicons-admin-links"></span>
                <?php esc_html_e('Custom URLs', 'wp-cdn-integration'); ?>
            </h2>
        </div>
        <div class="card-content">
            <p><?php esc_html_e('Manage custom URLs that should be served via the Free Unlimited CDN.', 'wp-cdn-integration'); ?></p>
            
            
            <!-- URL Statistics -->
            <div class="url-statistics">
                <div class="cdn-three-columns">
                    <div class="cdn-column">
                        <h3><?php esc_html_e('Total URLs', 'wp-cdn-integration'); ?></h3>
                        <div class="stat-number"><?php echo esc_html($custom_url_count); ?></div>
                        <p><?php esc_html_e('Custom URLs configured', 'wp-cdn-integration'); ?></p>
                    </div>
                    
                    <div class="cdn-column">
                        <h3><?php esc_html_e('CDN Ready', 'wp-cdn-integration'); ?></h3>
                        <div class="stat-number">0</div>
                        <p><?php esc_html_e('URLs ready for CDN', 'wp-cdn-integration'); ?></p>
                    </div>
                    
                    <div class="cdn-column">
                        <h3><?php esc_html_e('Needs Upload', 'wp-cdn-integration'); ?></h3>
                        <div class="stat-number">0</div>
                        <p><?php esc_html_e('URLs needing upload', 'wp-cdn-integration'); ?></p>
                    </div>
                </div>
            </div>
            
            <!-- Custom URLs Form -->
            <form method="post" action="options.php" class="cdn-settings-form" id="custom-urls-form">
                <?php settings_fields('wp_cdn_integration_settings'); ?>
                <input type="hidden" name="wp_cdn_integration_custom_nonce" value="<?php echo wp_create_nonce('wp_cdn_integration_custom'); ?>" />
                
                <table class="form-table">
                    <tr>
                        <th scope="row">
                            <label for="custom_urls"><?php esc_html_e('Custom URLs to Serve via CDN', 'wp-cdn-integration'); ?></label>
                        </th>
                        <td>
                            <textarea id="custom_urls" 
                                      name="wp_cdn_integration_settings[custom_urls]" 
                                      rows="10" 
                                      class="large-text code" 
                                      placeholder="<?php esc_attr_e('Enter URLs, one per line...', 'wp-cdn-integration'); ?>"><?php echo esc_textarea($custom_urls); ?></textarea>
                            <p class="description">
                                <?php esc_html_e('Enter URLs (one per line) to be served via the CDN. Example: /wp-content/themes/your-theme/style.css', 'wp-cdn-integration'); ?>
                            </p>
                            <p class="description notice-info" style="padding: 10px; background-color: #f0f6fc; border-left: 4px solid #72aee6; margin-top: 10px;">
                                <?php esc_html_e('Note: Only files listed here will be served through the CDN. All other files will remain served from your server.', 'wp-cdn-integration'); ?>
                            </p>
                        </td>
                    </tr>
                </table>
                
                <!-- Hidden fields to preserve other settings -->
                <input type="hidden" name="wp_cdn_integration_settings[enabled]" value="<?php echo esc_attr($options['enabled'] ?? '0'); ?>">
                <input type="hidden" name="wp_cdn_integration_settings[debug_mode]" value="<?php echo esc_attr($options['debug_mode'] ?? '0'); ?>">
                <input type="hidden" name="wp_cdn_integration_settings[github_username]" value="<?php echo esc_attr($options['github_username'] ?? ''); ?>">
                <input type="hidden" name="wp_cdn_integration_settings[github_repository]" value="<?php echo esc_attr($options['github_repository'] ?? ''); ?>">
                <input type="hidden" name="wp_cdn_integration_settings[github_branch]" value="<?php echo esc_attr($options['github_branch'] ?? 'main'); ?>">
                <input type="hidden" name="wp_cdn_integration_settings[github_token]" value="<?php echo esc_attr($options['github_token'] ?? ''); ?>">
                <input type="hidden" name="wp_cdn_integration_settings[file_types]" value="<?php echo esc_attr($options['file_types'] ?? 'css,js'); ?>">
                <input type="hidden" name="wp_cdn_integration_settings[excluded_paths]" value="<?php echo esc_textarea($options['excluded_paths'] ?? ''); ?>">
                
                <?php submit_button(__('Save Custom URLs', 'wp-cdn-integration'), 'primary', 'save_custom_urls', false); ?>
            </form>
        </div>
    </div>
    
    <?php if ($github_configured): ?>
    <!-- URL Validation and Upload -->
    <div class="dashboard-card">
        <div class="card-header">
            <h2>
                <span class="dashicons dashicons-admin-tools"></span>
                <?php esc_html_e('URL Management', 'wp-cdn-integration'); ?>
            </h2>
        </div>
        <div class="card-content">
            <div class="cdn-three-columns">
                <div class="cdn-column">
                    <h3><?php esc_html_e('Validate URLs', 'wp-cdn-integration'); ?></h3>
                    <p><?php esc_html_e('Check if custom URLs exist and are accessible.', 'wp-cdn-integration'); ?></p>
                    <button type="button" class="cdn-button cdn-button-primary" id="validate-custom-urls">
                        <span class="dashicons dashicons-admin-tools"></span>
                        <?php esc_html_e('Validate URLs', 'wp-cdn-integration'); ?>
                    </button>
                </div>
                
                <div class="cdn-column">
                    <h3><?php esc_html_e('Upload to GitHub', 'wp-cdn-integration'); ?></h3>
                    <p><?php esc_html_e('Upload custom URLs to GitHub repository.', 'wp-cdn-integration'); ?></p>
                    <button type="button" class="cdn-button cdn-button-success" id="upload-custom-urls">
                        <span class="dashicons dashicons-upload"></span>
                        <?php esc_html_e('Upload to GitHub', 'wp-cdn-integration'); ?>
                    </button>
                </div>
                
                <div class="cdn-column">
                    <h3><?php esc_html_e('Import from Analyzer', 'wp-cdn-integration'); ?></h3>
                    <p><?php esc_html_e('Import URLs from the URL Analyzer results.', 'wp-cdn-integration'); ?></p>
                    <button type="button" class="cdn-button cdn-button-secondary cdn-tab-link" data-tab="analyzer">
                        <span class="dashicons dashicons-search"></span>
                        <?php esc_html_e('Go to Analyzer', 'wp-cdn-integration'); ?>
                    </button>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Validation Progress -->
    <div id="validation-progress" class="validation-progress" style="display: none;">
        <div class="progress-header">
            <h3><?php esc_html_e('Validating URLs', 'wp-cdn-integration'); ?></h3>
            <div class="progress-percentage">0%</div>
        </div>
        <div class="progress-bar-container">
            <div class="progress-bar" style="width: 0%;"></div>
        </div>
        <div class="progress-status"><?php esc_html_e('Starting validation...', 'wp-cdn-integration'); ?></div>
    </div>
    
    <!-- Validation Results -->
    <div id="validation-results" class="validation-results" style="display: none;">
        <div class="results-header">
            <h3><?php esc_html_e('Validation Results', 'wp-cdn-integration'); ?></h3>
        </div>
        <div id="validation-summary" class="validation-summary"></div>
        <div id="validation-details" class="validation-details"></div>
    </div>
    
    <!-- Upload Progress -->
    <div id="upload-progress" class="upload-progress" style="display: none;">
        <div class="progress-header">
            <h3><?php esc_html_e('Uploading to GitHub', 'wp-cdn-integration'); ?></h3>
            <div class="progress-percentage">0%</div>
        </div>
        <div class="progress-bar-container">
            <div class="progress-bar" style="width: 0%;"></div>
        </div>
        <div class="progress-status"><?php esc_html_e('Preparing upload...', 'wp-cdn-integration'); ?></div>
        <div id="upload-details" class="upload-details"></div>
    </div>
    
    <!-- Upload Results -->
    <div id="upload-results" class="upload-results" style="display: none;">
        <div class="results-header">
            <h3><?php esc_html_e('Upload Results', 'wp-cdn-integration'); ?></h3>
        </div>
        <div id="upload-summary" class="upload-summary"></div>
        <div id="upload-details-results" class="upload-details-results"></div>
    </div>
    
    <?php else: ?>
    <div class="dashboard-card">
        <div class="card-header">
            <h2>
                <span class="dashicons dashicons-warning"></span>
                <?php esc_html_e('GitHub Required', 'wp-cdn-integration'); ?>
            </h2>
        </div>
        <div class="card-content">
            <div class="cdn-status-card error">
                <div class="cdn-status-header">
                    <div class="cdn-status-icon">
                        <span class="dashicons dashicons-warning"></span>
                    </div>
                    <div>
                        <h3><?php esc_html_e('GitHub Not Configured', 'wp-cdn-integration'); ?></h3>
                        <p><?php esc_html_e('Please configure GitHub settings to use advanced URL management features.', 'wp-cdn-integration'); ?></p>
                    </div>
                </div>
            </div>
            
            <div class="quick-actions">
                <button type="button" class="cdn-button cdn-button-primary cdn-tab-link" data-tab="github">
                    <span class="dashicons dashicons-admin-settings"></span>
                    <?php esc_html_e('Configure GitHub', 'wp-cdn-integration'); ?>
                </button>
            </div>
        </div>
    </div>
    <?php endif; ?>
    
    <!-- URL Examples -->
    <div class="dashboard-card">
        <div class="card-header">
            <h2>
                <span class="dashicons dashicons-lightbulb"></span>
                <?php esc_html_e('URL Examples', 'wp-cdn-integration'); ?>
            </h2>
        </div>
        <div class="card-content">
            <div class="cdn-three-columns">
                <div class="cdn-column">
                    <h4><?php esc_html_e('Theme Files', 'wp-cdn-integration'); ?></h4>
                    <ul>
                        <li><code>/wp-content/themes/your-theme/style.css</code></li>
                        <li><code>/wp-content/themes/your-theme/js/script.js</code></li>
                        <li><code>/wp-content/themes/your-theme/images/logo.png</code></li>
                    </ul>
                </div>
                
                <div class="cdn-column">
                    <h4><?php esc_html_e('Plugin Files', 'wp-cdn-integration'); ?></h4>
                    <ul>
                        <li><code>/wp-content/plugins/plugin-name/assets/style.css</code></li>
                        <li><code>/wp-content/plugins/plugin-name/js/script.js</code></li>
                        <li><code>/wp-content/plugins/plugin-name/images/icon.png</code></li>
                    </ul>
                </div>
                
                <div class="cdn-column">
                    <h4><?php esc_html_e('Upload Files', 'wp-cdn-integration'); ?></h4>
                    <ul>
                        <li><code>/wp-content/uploads/2024/01/image.jpg</code></li>
                        <li><code>/wp-content/uploads/fonts/custom-font.woff2</code></li>
                        <li><code>/wp-content/uploads/documents/file.pdf</code></li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
    <?php else: ?>
        <?php echo $freemium_features->get_custom_urls_upgrade_prompt(); ?>
    <?php endif; ?>
</div>
