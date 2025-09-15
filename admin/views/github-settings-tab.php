<?php
/**
 * GitHub Settings Tab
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
$github_settings = get_option('wp_cdn_integration_github_settings', array());

// Migrate settings if needed
if (empty($github_settings) && isset($options['github_username']) && !empty($options['github_username'])) {
    $github_settings = array(
        'username' => $options['github_username'],
        'repository' => $options['github_repository'],
        'branch' => $options['github_branch'],
        'token' => $options['github_token']
    );
    update_option('wp_cdn_integration_github_settings', $github_settings);
}

$github_configured = (!empty($github_settings['username']) && 
                     !empty($github_settings['repository']) && 
                     !empty($github_settings['token']));

// Get license information
$license_manager = new CDN_Integration_License_Manager();
$license_info = $license_manager->get_license_info();
$is_pro = $license_manager->is_license_valid();

// Check GitHub connection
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
?>

<div class="cdn-tab-panel" id="github-tab">
    <div class="dashboard-card">
        <div class="card-header">
            <h2>
                <span class="dashicons dashicons-admin-links"></span>
                <?php esc_html_e('GitHub Settings', 'wp-cdn-integration'); ?>
            </h2>
        </div>
        <div class="card-content">
            <p><?php esc_html_e('Configure your GitHub repository to enable Free Unlimited CDN functionality.', 'wp-cdn-integration'); ?></p>
            
            
            <?php if (!$github_configured): ?>
            <div class="cdn-status-card warning">
                <div class="cdn-status-header">
                    <div class="cdn-status-icon">
                        <span class="dashicons dashicons-warning"></span>
                    </div>
                    <div>
                        <h3><?php esc_html_e('GitHub Not Configured', 'wp-cdn-integration'); ?></h3>
                        <p><?php esc_html_e('Please configure your GitHub settings to enable Free Unlimited CDN.', 'wp-cdn-integration'); ?></p>
                    </div>
                </div>
            </div>
            <?php else: ?>
            <div class="cdn-status-card <?php echo esc_attr($github_status['status']); ?>">
                <div class="cdn-status-header">
                    <div class="cdn-status-icon">
                        <span class="dashicons dashicons-<?php echo $github_status['status'] === 'success' ? 'yes-alt' : 'warning'; ?>"></span>
                    </div>
                    <div>
                        <h3><?php esc_html_e('GitHub Status', 'wp-cdn-integration'); ?></h3>
                        <p><?php echo esc_html($github_status['message']); ?></p>
                    </div>
                </div>
            </div>
            <?php endif; ?>
            
            <!-- GitHub OAuth Section -->
            <div class="github-oauth-section">
                <h3><?php esc_html_e('Quick Setup (Recommended)', 'wp-cdn-integration'); ?></h3>
                <p><?php esc_html_e('Use GitHub OAuth for easy and secure setup.', 'wp-cdn-integration'); ?></p>
                
                <?php if (!$github_configured): ?>
                <button type="button" class="cdn-button cdn-button-primary" id="github-oauth-connect">
                    <span class="dashicons dashicons-admin-links"></span>
                    <?php esc_html_e('Connect with GitHub', 'wp-cdn-integration'); ?>
                </button>
                <?php else: ?>
                <button type="button" class="cdn-button cdn-button-secondary" id="github-oauth-disconnect">
                    <span class="dashicons dashicons-dismiss"></span>
                    <?php esc_html_e('Disconnect GitHub', 'wp-cdn-integration'); ?>
                </button>
                <?php endif; ?>
            </div>
            
            <div class="cdn-divider">
                <span class="divider-text"><?php esc_html_e('OR', 'wp-cdn-integration'); ?></span>
            </div>
            
            <!-- Manual Setup Form -->
            <div class="github-manual-section">
                <h3><?php esc_html_e('Manual Setup', 'wp-cdn-integration'); ?></h3>
                <p><?php esc_html_e('Enter your GitHub details manually.', 'wp-cdn-integration'); ?></p>
                
                <form method="post" action="options.php" class="cdn-settings-form" id="github-settings-form">
                    <?php settings_fields('wp_cdn_integration_github_settings'); ?>
                    <input type="hidden" name="wp_cdn_integration_github_nonce" value="<?php echo wp_create_nonce('wp_cdn_integration_github'); ?>" />
                    
                    <table class="form-table">
                        <tr>
                            <th scope="row">
                                <label for="github_username"><?php esc_html_e('GitHub Username', 'wp-cdn-integration'); ?></label>
                            </th>
                            <td>
                                <input type="text" 
                                       id="github_username" 
                                       name="wp_cdn_integration_github_settings[username]" 
                                       value="<?php echo esc_attr($github_settings['username'] ?? ''); ?>" 
                                       class="regular-text" 
                                       required />
                                <p class="description">
                                    <?php esc_html_e('Your GitHub username or organization name.', 'wp-cdn-integration'); ?>
                                </p>
                            </td>
                        </tr>
                        
                        <tr>
                            <th scope="row">
                                <label for="github_repository"><?php esc_html_e('Repository Name', 'wp-cdn-integration'); ?></label>
                            </th>
                            <td>
                                <input type="text" 
                                       id="github_repository" 
                                       name="wp_cdn_integration_github_settings[repository]" 
                                       value="<?php echo esc_attr($github_settings['repository'] ?? ''); ?>" 
                                       class="regular-text" 
                                       required />
                                <p class="description">
                                    <?php esc_html_e('The name of your GitHub repository.', 'wp-cdn-integration'); ?>
                                </p>
                            </td>
                        </tr>
                        
                        <tr>
                            <th scope="row">
                                <label for="github_branch"><?php esc_html_e('Branch', 'wp-cdn-integration'); ?></label>
                            </th>
                            <td>
                                <input type="text" 
                                       id="github_branch" 
                                       name="wp_cdn_integration_github_settings[branch]" 
                                       value="<?php echo esc_attr($github_settings['branch'] ?? 'main'); ?>" 
                                       class="regular-text" />
                                <p class="description">
                                    <?php esc_html_e('The branch to use (usually "main" or "master").', 'wp-cdn-integration'); ?>
                                </p>
                            </td>
                        </tr>
                        
                        <tr>
                            <th scope="row">
                                <label for="github_token"><?php esc_html_e('Personal Access Token', 'wp-cdn-integration'); ?></label>
                            </th>
                            <td>
                                <input type="password" 
                                       id="github_token" 
                                       name="wp_cdn_integration_github_settings[token]" 
                                       value="<?php echo esc_attr($github_settings['token'] ?? ''); ?>" 
                                       class="regular-text" 
                                       required />
                                <p class="description">
                                    <?php esc_html_e('Your GitHub Personal Access Token with repo permissions.', 'wp-cdn-integration'); ?>
                                    <a href="https://github.com/settings/tokens" target="_blank"><?php esc_html_e('Create one here', 'wp-cdn-integration'); ?></a>
                                </p>
                            </td>
                        </tr>
                    </table>
                    
                    <?php submit_button(__('Save GitHub Settings', 'wp-cdn-integration'), 'primary', 'save_github_settings', false); ?>
                </form>
            </div>
            
            <!-- Test Connection -->
            <?php if ($github_configured): ?>
            <div class="github-test-section">
                <h3><?php esc_html_e('Test Connection', 'wp-cdn-integration'); ?></h3>
                <p><?php esc_html_e('Test your GitHub connection to ensure everything is working correctly.', 'wp-cdn-integration'); ?></p>
                
                <button type="button" class="cdn-button cdn-button-success" id="test-github-connection">
                    <span class="dashicons dashicons-admin-tools"></span>
                    <?php esc_html_e('Test Connection', 'wp-cdn-integration'); ?>
                </button>
                
                <div id="connection-test-result" style="margin-top: 15px;"></div>
            </div>
            
            <!-- Advanced Upload Section -->
            <div class="github-upload-section">
                <h3><?php esc_html_e('Advanced File Upload', 'wp-cdn-integration'); ?></h3>
                <p><?php esc_html_e('Upload files to GitHub with advanced progress tracking and batch processing.', 'wp-cdn-integration'); ?></p>
                
                <div class="upload-controls">
                    <button type="button" class="cdn-button cdn-button-primary" id="bulk-upload-files">
                        <span class="dashicons dashicons-upload"></span>
                        <?php esc_html_e('Bulk Upload Files', 'wp-cdn-integration'); ?>
                    </button>
                    
                    <button type="button" class="cdn-button cdn-button-secondary" id="convert-to-webp">
                        <span class="dashicons dashicons-format-image"></span>
                        <?php esc_html_e('Convert Images to WebP', 'wp-cdn-integration'); ?>
                    </button>
                </div>
                
                <!-- Progress Tracking -->
                <div id="upload-progress-container" class="upload-progress-container" style="display: none;">
                    <div class="progress-header">
                        <h4><?php esc_html_e('Upload Progress', 'wp-cdn-integration'); ?></h4>
                        <div class="progress-stats">
                            <span id="progress-percentage">0%</span>
                            <span id="progress-files">0 / 0 files</span>
                        </div>
                    </div>
                    
                    <div class="progress-bar-container">
                        <div class="progress-bar" id="main-progress-bar">
                            <div class="progress-fill" id="progress-fill"></div>
                        </div>
                    </div>
                    
                    <div class="progress-details">
                        <div class="progress-info">
                            <div class="info-item">
                                <span class="label"><?php esc_html_e('Status:', 'wp-cdn-integration'); ?></span>
                                <span id="progress-status"><?php esc_html_e('Initializing...', 'wp-cdn-integration'); ?></span>
                            </div>
                            <div class="info-item">
                                <span class="label"><?php esc_html_e('Current File:', 'wp-cdn-integration'); ?></span>
                                <span id="current-file">-</span>
                            </div>
                            <div class="info-item">
                                <span class="label"><?php esc_html_e('Speed:', 'wp-cdn-integration'); ?></span>
                                <span id="upload-speed">-</span>
                            </div>
                            <div class="info-item">
                                <span class="label"><?php esc_html_e('ETA:', 'wp-cdn-integration'); ?></span>
                                <span id="upload-eta">-</span>
                            </div>
                        </div>
                        
                        <div class="progress-results">
                            <div class="result-item success">
                                <span class="dashicons dashicons-yes-alt"></span>
                                <span id="success-count">0</span> <?php esc_html_e('Successful', 'wp-cdn-integration'); ?>
                            </div>
                            <div class="result-item failed">
                                <span class="dashicons dashicons-dismiss"></span>
                                <span id="failed-count">0</span> <?php esc_html_e('Failed', 'wp-cdn-integration'); ?>
                            </div>
                            <div class="result-item skipped">
                                <span class="dashicons dashicons-minus"></span>
                                <span id="skipped-count">0</span> <?php esc_html_e('Skipped', 'wp-cdn-integration'); ?>
                            </div>
                        </div>
                    </div>
                    
                    <div class="progress-actions">
                        <button type="button" class="cdn-button cdn-button-secondary" id="cancel-upload" style="display: none;">
                            <span class="dashicons dashicons-no-alt"></span>
                            <?php esc_html_e('Cancel Upload', 'wp-cdn-integration'); ?>
                        </button>
                    </div>
                </div>
                
                <!-- Results Display -->
                <div id="upload-results" class="upload-results" style="display: none;">
                    <h4><?php esc_html_e('Upload Results', 'wp-cdn-integration'); ?></h4>
                    <div id="results-content"></div>
                </div>
            </div>
            <?php endif; ?>
            
            <?php if (!$is_pro): ?>
            <div class="cdn-status-card warning" style="margin-top: 30px;">
                <div class="cdn-status-header">
                    <div class="cdn-status-icon">
                        <span class="dashicons dashicons-info"></span>
                    </div>
                    <div>
                        <h3><?php esc_html_e('Free Version Limits', 'wp-cdn-integration'); ?></h3>
                        <p><?php printf(esc_html__('Free version allows maximum 5 CSS files, 5 JS files, and 5 image files. Upgrade to PRO for unlimited files and advanced features.', 'wp-cdn-integration')); ?></p>
                    </div>
                </div>
                <div class="cdn-status-action">
                    <a href="https://wpfreecdn.com/" target="_blank" class="cdn-button cdn-button-primary">
                        <span class="dashicons dashicons-star-filled"></span>
                        Upgrade to PRO
                    </a>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>
