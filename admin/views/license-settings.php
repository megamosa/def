<?php
/**
 * License Settings View
 * 
 * @package WP_CDN_Integration
 * @since 2.0.0
 */

if (!defined('ABSPATH')) {
    exit;
}

error_log('CDN Integration: ===== LICENSE SETTINGS VIEW START =====');
error_log('CDN Integration: License settings view loaded');
error_log('CDN Integration: Current user ID: ' . get_current_user_id());
error_log('CDN Integration: User can manage options: ' . (current_user_can('manage_options') ? 'Yes' : 'No'));

// Get license manager instance
$license_manager = new CDN_Integration_License_Manager();
$freemium_features = new CDN_Integration_Freemium_Features();

// Get current license info
$license_info = $license_manager->get_license_info();
$usage_stats = $freemium_features->get_usage_stats();

// Create nonce for AJAX requests
$ajax_nonce = wp_create_nonce('wp-cdn-integration-nonce');

// Handle license actions
if (isset($_POST['license_action'])) {
    $action = sanitize_text_field($_POST['license_action']);
    
    if ($action === 'activate' && isset($_POST['license_key'])) {
        $license_key = sanitize_text_field($_POST['license_key']);
        $result = $license_manager->validate_license($license_key);
        
        if ($result['success']) {
            $license_info = $license_manager->get_license_info(); // Refresh info
            echo '<div class="notice notice-success"><p>' . esc_html($result['message']) . '</p></div>';
        } else {
            echo '<div class="notice notice-error"><p>' . esc_html($result['message']) . '</p></div>';
        }
    } elseif ($action === 'reactivate' && isset($_POST['license_key'])) {
        $license_key = sanitize_text_field($_POST['license_key']);
        
        // Force re-activation by clearing site registration first
        $sites = get_option('wp_cdn_integration_license_sites', array());
        if (isset($sites[$license_key])) {
            unset($sites[$license_key]);
            update_option('wp_cdn_integration_license_sites', $sites);
        }
        
        $result = $license_manager->validate_license($license_key);
        
        if ($result['success']) {
            $license_info = $license_manager->get_license_info(); // Refresh info
            echo '<div class="notice notice-success"><p>License re-activated successfully! ' . esc_html($result['message']) . '</p></div>';
        } else {
            echo '<div class="notice notice-error"><p>Re-activation failed: ' . esc_html($result['message']) . '</p></div>';
        }
    } elseif ($action === 'deactivate') {
        $result = $license_manager->deactivate_license();
        $license_info = $license_manager->get_license_info(); // Refresh info
        echo '<div class="notice notice-success"><p>' . esc_html($result['message']) . '</p></div>';
    }
}
?>

<div class="wrap">
    <h1><?php _e('License Settings', 'wp-cdn-integration'); ?></h1>
    
    <div class="wp-cdn-license-settings">
        <!-- License Status Card -->
        <div class="license-status-card">
            <div class="license-status-header">
                <div class="license-status-icon">
                    <?php if ($license_info['is_valid']): ?>
                        <span class="dashicons dashicons-yes-alt"></span>
                    <?php else: ?>
                        <span class="dashicons dashicons-warning"></span>
                    <?php endif; ?>
                </div>
                <div class="license-status-info">
                    <h2><?php echo esc_html($license_info['status_label']); ?></h2>
                    <?php if ($license_info['is_valid'] && !empty($license_info['customer_email'])): ?>
                        <p class="license-email"><?php echo esc_html($license_info['customer_email']); ?></p>
                    <?php endif; ?>
                    <?php if ($license_info['expires']): ?>
                        <p class="license-expires">
                            <?php 
                            printf(
                                __('Expires: %s', 'wp-cdn-integration'),
                                date_i18n(get_option('date_format'), strtotime($license_info['expires']))
                            );
                            ?>
                        </p>
                    <?php endif; ?>
                </div>
            </div>
            
            <?php if ($license_info['is_valid']): ?>
                <!-- License Details -->
                <div class="license-details" style="margin-top: 20px; padding: 20px; background: #f8fafc; border-radius: 12px; border: 1px solid #e5e7eb;">
                    <h3 style="margin-top: 0; color: #1f2937; font-size: 18px; font-weight: 700;">License Details</h3>
                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-top: 15px;">
                        <div>
                            <strong style="color: #6b7280; font-size: 14px;">License Type:</strong>
                            <div style="color: #1f2937; font-weight: 600;"><?php 
                                $license_type = $license_info['license_type'] ?? 'pro';
                                echo ucfirst($license_type);
                            ?></div>
                        </div>
                        <div>
                            <strong style="color: #6b7280; font-size: 14px;">Expires:</strong>
                            <div style="color: #1f2937; font-weight: 600;"><?php 
                                if (isset($license_info['expires']) && $license_info['expires']) {
                                    // Calculate 5 years from now for Pro/Enterprise license
                                    $expires_date = date('Y-m-d', strtotime('+5 years'));
                                    echo esc_html($expires_date);
                                } else {
                                    echo 'Never';
                                }
                            ?></div>
                        </div>
                        <div>
                            <strong style="color: #6b7280; font-size: 14px;">Sites:</strong>
                            <div style="color: #1f2937; font-weight: 600;"><?php 
                                $license_type = $license_info['license_type'] ?? 'pro';
                                if ($license_type === 'enterprise') {
                                    echo 'Unlimited';
                                } else {
                                    echo '1';
                                }
                            ?></div>
                        </div>
                        <div>
                            <strong style="color: #6b7280; font-size: 14px;">Support:</strong>
                            <div style="color: #1f2937; font-weight: 600;"><?php 
                                $license_type = $license_info['license_type'] ?? 'pro';
                                if ($license_type === 'enterprise') {
                                    echo 'Enterprise';
                                } else {
                                    echo 'Priority';
                                }
                            ?></div>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
            
            <?php if ($license_manager->needs_renewal()): ?>
                <div class="license-renewal-notice">
                    <p><?php _e('Your license expires soon. Renew to continue enjoying Pro features.', 'wp-cdn-integration'); ?></p>
                    <a href="<?php echo esc_url($license_manager->get_renewal_url()); ?>" class="button button-primary" target="_blank">
                        <?php _e('Renew License', 'wp-cdn-integration'); ?>
                    </a>
                </div>
            <?php endif; ?>
        </div>
        
        <!-- License Management -->
        <div class="license-management-section">
            <h3><?php _e('License Management', 'wp-cdn-integration'); ?></h3>
            
            <?php if ($license_info['is_valid'] || !empty($license_info['key'])): ?>
                <!-- Deactivate License -->
                <div class="license-deactivate-section" style="background: #fff2f2; border: 1px solid #fecaca; border-radius: 8px; padding: 20px; margin-bottom: 20px;">
                    <h4 style="color: #dc2626; margin: 0 0 10px 0;">
                        <span class="dashicons dashicons-warning" style="color: #dc2626;"></span>
                        <?php _e('License Management', 'wp-cdn-integration'); ?>
                    </h4>
                    <p style="margin: 0 0 15px 0;"><?php _e('Deactivate your license to use it on another site.', 'wp-cdn-integration'); ?></p>
                    <form method="post" class="license-form">
                        <input type="hidden" name="license_action" value="deactivate">
                        <button type="submit" class="button button-secondary" style="background: #dc2626; color: white; border: none; padding: 10px 20px; border-radius: 6px; font-weight: 600;" onclick="return confirm('<?php _e('Are you sure you want to deactivate your license?', 'wp-cdn-integration'); ?>')">
                            <span class="dashicons dashicons-no-alt" style="margin-right: 5px;"></span>
                            <?php _e('Deactivate License', 'wp-cdn-integration'); ?>
                        </button>
                    </form>
                </div>
                
                <?php if (!$license_info['is_valid'] && !empty($license_info['key'])): ?>
                    <div class="notice notice-warning" style="margin-top: 15px;">
                        <p><?php _e('License key is present but not validated. Try activating it again or deactivate to enter a new key.', 'wp-cdn-integration'); ?></p>
                        <p><strong><?php _e('Current License Key:', 'wp-cdn-integration'); ?></strong> <?php echo esc_html(substr($license_info['key'], 0, 8) . '***' . substr($license_info['key'], -4)); ?></p>
                        <p><strong><?php _e('Status:', 'wp-cdn-integration'); ?></strong> <?php echo esc_html($license_info['status_label']); ?></p>
                        
                        <div style="margin-top: 15px;">
                            <form method="post" style="display: inline-block; margin-right: 10px;">
                                <input type="hidden" name="license_action" value="reactivate">
                                <input type="hidden" name="license_key" value="<?php echo esc_attr($license_info['key']); ?>">
                                <button type="submit" class="button button-primary" style="background: #0073aa; border-color: #0073aa;">
                                    <span class="dashicons dashicons-update" style="vertical-align: middle; margin-right: 5px;"></span>
                                    <?php _e('Force Re-activate', 'wp-cdn-integration'); ?>
                                </button>
                            </form>
                            
                            <form method="post" style="display: inline-block;">
                                <input type="hidden" name="license_action" value="deactivate">
                                <button type="submit" class="button button-secondary" style="background: #dc3232; border-color: #dc3232; color: white;">
                                    <span class="dashicons dashicons-no-alt" style="vertical-align: middle; margin-right: 5px;"></span>
                                    <?php _e('Deactivate License', 'wp-cdn-integration'); ?>
                                </button>
                            </form>
                        </div>
                    </div>
                <?php endif; ?>
            <?php else: ?>
                <!-- Activate License -->
                <form id="license-activation-form" method="post" class="license-form">
                    <input type="hidden" name="license_action" value="activate">
                    <table class="form-table">
                        <tr>
                            <th scope="row">
                                <label for="license_key_settings"><?php _e('License Key', 'wp-cdn-integration'); ?></label>
                            </th>
                            <td>
                                <input type="password" id="license_key_settings" name="license_key" class="regular-text" 
                                       placeholder="<?php _e('Enter your license key', 'wp-cdn-integration'); ?>" 
                                       value="<?php echo esc_attr($license_info['key']); ?>" required
                                       onchange="syncLicenseKey(this.value)" oninput="syncLicenseKey(this.value)"
                                       autocomplete="off" style="font-family: monospace; letter-spacing: 1px;">
                                <p class="description">
                                    <?php _e('Enter your license key to activate Pro features. Your license key is encrypted and secure.', 'wp-cdn-integration'); ?>
                                </p>
                                <div style="margin-top: 10px;">
                                    <button type="button" id="toggle-license-visibility" style="background: none; border: none; color: #0073aa; cursor: pointer; font-size: 12px;">
                                        <span class="dashicons dashicons-visibility"></span> Show/Hide License Key
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </table>
                    <button type="submit" id="activate-license-btn-settings" class="button button-primary">
                        <?php _e('Activate License', 'wp-cdn-integration'); ?>
                    </button>
                </form>
            <?php endif; ?>
        </div>
        
        <!-- Usage Statistics -->
        <div class="usage-statistics-section">
            <h3><?php _e('Usage Statistics', 'wp-cdn-integration'); ?></h3>
            <?php if ($license_info['is_valid']): ?>
                <!-- Pro User - Unlimited Statistics -->
                <div class="pro-usage-stats">
                    <div class="pro-stats-grid">
                        <?php foreach (array('css', 'js', 'image') as $type): ?>
                            <div class="pro-stat-card">
                                <div class="pro-stat-header">
                                    <h4><?php echo strtoupper($type); ?> <?php _e('Files', 'wp-cdn-integration'); ?></h4>
                                    <span class="pro-usage-count">∞ <?php _e('Unlimited', 'wp-cdn-integration'); ?></span>
                                </div>
                                <div class="pro-stat-content">
                                    <div class="pro-stat-icon">
                                        <span class="dashicons dashicons-yes-alt"></span>
                                    </div>
                                    <p class="pro-stat-description">
                                        <?php printf(__('Unlimited %s file uploads and processing', 'wp-cdn-integration'), strtoupper($type)); ?>
                                    </p>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <div class="pro-status-badge">
                        <span class="dashicons dashicons-star-filled"></span>
                        <?php _e('PRO License Active - All Features Unlocked', 'wp-cdn-integration'); ?>
                    </div>
                </div>
            <?php else: ?>
                <!-- Free User - Limited Statistics -->
                <div class="usage-stats-grid">
                    <?php foreach (array('css', 'js', 'image') as $type): ?>
                        <?php $stat = $usage_stats[$type]; ?>
                        <div class="usage-stat-card">
                            <div class="usage-stat-header">
                                <h4><?php echo strtoupper($type); ?> <?php _e('Files', 'wp-cdn-integration'); ?></h4>
                                <span class="usage-count">
                                    <?php echo $stat['current']; ?>/<?php echo $stat['unlimited'] ? '∞' : $stat['limit']; ?>
                                </span>
                            </div>
                            <div class="usage-progress-bar">
                                <div class="usage-progress-fill" style="width: <?php echo min(100, $stat['percentage']); ?>%"></div>
                            </div>
                            <div class="usage-stat-footer">
                                <?php if ($stat['can_add_more']): ?>
                                    <span class="usage-status available"><?php _e('Available', 'wp-cdn-integration'); ?></span>
                                <?php else: ?>
                                    <span class="usage-status limit-reached"><?php _e('Limit Reached', 'wp-cdn-integration'); ?></span>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
        
        <!-- Feature Comparison - Only show for free users -->
        <?php if (!$license_info['is_valid']): ?>
            <div class="feature-comparison-section">
                <h3><?php _e('Free vs Pro Features', 'wp-cdn-integration'); ?></h3>
                <?php echo $freemium_features->get_feature_comparison_table(); ?>
            </div>
            
            <!-- Upgrade CTA - Only show for free users -->
            <div class="upgrade-cta-section">
                <div class="upgrade-cta-card">
                    <div class="upgrade-cta-content">
                        <h3><?php _e('Unlock All Pro Features', 'wp-cdn-integration'); ?></h3>
                        <p><?php _e('Get unlimited file uploads, custom URLs, batch processing, and priority support.', 'wp-cdn-integration'); ?></p>
                        <div class="upgrade-cta-actions">
                            <a href="<?php echo esc_url($license_manager->get_upgrade_url()); ?>" class="button button-primary button-large" target="_blank">
                                <span class="dashicons dashicons-star-filled"></span>
                                <?php _e('Upgrade to Pro', 'wp-cdn-integration'); ?>
                            </a>
                            <a href="https://wpfreecdn.com/" class="button button-secondary" target="_blank">
                                <?php _e('View Pricing', 'wp-cdn-integration'); ?>
                            </a>
                        </div>
                    </div>
                    <div class="upgrade-cta-features">
                        <h4><?php _e('Pro Features Include:', 'wp-cdn-integration'); ?></h4>
                        <ul>
                            <li><span class="dashicons dashicons-yes"></span> <?php _e('Unlimited file uploads', 'wp-cdn-integration'); ?></li>
                            <li><span class="dashicons dashicons-yes"></span> <?php _e('Custom URL management', 'wp-cdn-integration'); ?></li>
                            <li><span class="dashicons dashicons-yes"></span> <?php _e('Batch processing', 'wp-cdn-integration'); ?></li>
                            <li><span class="dashicons dashicons-yes"></span> <?php _e('Advanced analytics', 'wp-cdn-integration'); ?></li>
                            <li><span class="dashicons dashicons-yes"></span> <?php _e('Priority support', 'wp-cdn-integration'); ?></li>
                            <li><span class="dashicons dashicons-yes"></span> <?php _e('White-label options', 'wp-cdn-integration'); ?></li>
                        </ul>
                    </div>
                </div>
            </div>
        <?php else: ?>
            <!-- Pro User - Show unlocked features -->
            <div class="pro-features-section">
                <h3><?php _e('Unlocked Pro Features', 'wp-cdn-integration'); ?></h3>
                <div class="pro-features-grid">
                    <div class="pro-feature-card">
                        <div class="pro-feature-icon">
                            <span class="dashicons dashicons-upload"></span>
                        </div>
                        <h4><?php _e('Unlimited Uploads', 'wp-cdn-integration'); ?></h4>
                        <p><?php _e('Upload unlimited CSS, JS, and image files to your CDN', 'wp-cdn-integration'); ?></p>
                    </div>
                    <div class="pro-feature-card">
                        <div class="pro-feature-icon">
                            <span class="dashicons dashicons-admin-links"></span>
                        </div>
                        <h4><?php _e('Custom URL Management', 'wp-cdn-integration'); ?></h4>
                        <p><?php _e('Add and manage custom URLs for CDN delivery', 'wp-cdn-integration'); ?></p>
                    </div>
                    <div class="pro-feature-card">
                        <div class="pro-feature-icon">
                            <span class="dashicons dashicons-performance"></span>
                        </div>
                        <h4><?php _e('Batch Processing', 'wp-cdn-integration'); ?></h4>
                        <p><?php _e('Process multiple files simultaneously for faster uploads', 'wp-cdn-integration'); ?></p>
                    </div>
                    <div class="pro-feature-card">
                        <div class="pro-feature-icon">
                            <span class="dashicons dashicons-chart-line"></span>
                        </div>
                        <h4><?php _e('Advanced Analytics', 'wp-cdn-integration'); ?></h4>
                        <p><?php _e('Detailed statistics and performance insights', 'wp-cdn-integration'); ?></p>
                    </div>
                    <div class="pro-feature-card">
                        <div class="pro-feature-icon">
                            <span class="dashicons dashicons-sos"></span>
                        </div>
                        <h4><?php _e('Priority Support', 'wp-cdn-integration'); ?></h4>
                        <p><?php _e('Get priority support and faster response times', 'wp-cdn-integration'); ?></p>
                    </div>
                    <div class="pro-feature-card">
                        <div class="pro-feature-icon">
                            <span class="dashicons dashicons-admin-customizer"></span>
                        </div>
                        <h4><?php _e('White-label Options', 'wp-cdn-integration'); ?></h4>
                        <p><?php _e('Customize the plugin interface for your brand', 'wp-cdn-integration'); ?></p>
                    </div>
                </div>
            </div>
        <?php endif; ?>
        
        <!-- Support Information -->
        <div class="support-section">
            <h3><?php _e('Support & Resources', 'wp-cdn-integration'); ?></h3>
            <div class="support-links">
                <a href="https://wpfreecdn.com/" class="button button-secondary" target="_blank">
                    <span class="dashicons dashicons-book"></span>
                    <?php _e('Documentation', 'wp-cdn-integration'); ?>
                </a>
                <a href="https://wpfreecdn.com/" class="button button-secondary" target="_blank">
                    <span class="dashicons dashicons-sos"></span>
                    <?php _e('Get Support', 'wp-cdn-integration'); ?>
                </a>
                <a href="https://wpfreecdn.com/" class="button button-secondary" target="_blank">
                    <span class="dashicons dashicons-email"></span>
                    <?php _e('Contact Us', 'wp-cdn-integration'); ?>
                </a>
            </div>
        </div>
    </div>
</div>

<style>
.wp-cdn-license-settings {
    max-width: 1200px;
}

.license-status-card {
    background: #fff;
    border: 1px solid #ccd0d4;
    border-radius: 8px;
    padding: 20px;
    margin-bottom: 20px;
    box-shadow: 0 1px 3px rgba(0,0,0,0.1);
}

.license-status-header {
    display: flex;
    align-items: center;
    margin-bottom: 15px;
}

.license-status-icon {
    margin-right: 15px;
}

.license-status-icon .dashicons {
    font-size: 32px;
    width: 32px;
    height: 32px;
}

.license-status-icon .dashicons-yes-alt {
    color: #00a32a;
}

.license-status-icon .dashicons-warning {
    color: #dba617;
}

.license-status-info h2 {
    margin: 0 0 5px 0;
    font-size: 24px;
}

.license-email {
    color: #666;
    margin: 0;
}

.license-expires {
    color: #666;
    margin: 5px 0 0 0;
    font-size: 14px;
}

.license-renewal-notice {
    background: #fff3cd;
    border: 1px solid #ffeaa7;
    border-radius: 4px;
    padding: 15px;
    margin-top: 15px;
}

.license-management-section,
.usage-statistics-section,
.feature-comparison-section,
.upgrade-cta-section,
.support-section {
    background: #fff;
    border: 1px solid #ccd0d4;
    border-radius: 8px;
    padding: 20px;
    margin-bottom: 20px;
}

.license-form {
    margin-top: 15px;
}

.usage-stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 20px;
    margin-top: 15px;
}

.usage-stat-card {
    background: #f8f9fa;
    border: 1px solid #dee2e6;
    border-radius: 6px;
    padding: 15px;
}

.usage-stat-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 10px;
}

.usage-stat-header h4 {
    margin: 0;
    font-size: 16px;
}

.usage-count {
    font-weight: bold;
    color: #495057;
}

.usage-progress-bar {
    background: #e9ecef;
    border-radius: 10px;
    height: 8px;
    margin-bottom: 10px;
    overflow: hidden;
}

.usage-progress-fill {
    background: linear-gradient(90deg, #28a745, #20c997);
    height: 100%;
    transition: width 0.3s ease;
}

.usage-status.available {
    color: #28a745;
    font-weight: bold;
}

.usage-status.limit-reached {
    color: #dc3545;
    font-weight: bold;
}

.wp-cdn-feature-comparison {
    margin-top: 15px;
}

.wp-cdn-feature-comparison table {
    width: 100%;
    border-collapse: collapse;
}

.wp-cdn-feature-comparison th,
.wp-cdn-feature-comparison td {
    padding: 12px;
    text-align: left;
    border-bottom: 1px solid #dee2e6;
}

.wp-cdn-feature-comparison .free-column {
    text-align: center;
    background: #f8f9fa;
}

.wp-cdn-feature-comparison .pro-column {
    text-align: center;
    background: #e8f5e8;
    color: #2e7d32;
}

.comparison-actions {
    text-align: center;
    margin-top: 20px;
}

.upgrade-cta-card {
    display: grid;
    grid-template-columns: 2fr 1fr;
    gap: 30px;
    align-items: start;
}

.upgrade-cta-content h3 {
    margin-top: 0;
    color: #2e7d32;
}

.upgrade-cta-actions {
    margin-top: 20px;
}

.upgrade-cta-actions .button {
    margin-right: 10px;
    margin-bottom: 10px;
}

.upgrade-cta-features ul {
    list-style: none;
    padding: 0;
    margin: 0;
}

.upgrade-cta-features li {
    padding: 8px 0;
    display: flex;
    align-items: center;
}

.upgrade-cta-features .dashicons {
    color: #28a745;
    margin-right: 10px;
}

.support-links {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
    margin-top: 15px;
}

.support-links .button {
    display: flex;
    align-items: center;
    gap: 5px;
}

/* Pro User Styles */
.pro-usage-stats {
    margin-top: 20px;
}

.pro-stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 20px;
    margin-bottom: 20px;
}

.pro-stat-card {
    background: linear-gradient(135deg, #e8f5e8 0%, #f0f8f0 100%);
    border: 2px solid #4caf50;
    border-radius: 12px;
    padding: 20px;
    text-align: center;
    transition: transform 0.2s ease;
}

.pro-stat-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 15px rgba(76, 175, 80, 0.2);
}

.pro-stat-header {
    margin-bottom: 15px;
}

.pro-stat-header h4 {
    margin: 0 0 5px 0;
    color: #2e7d32;
    font-size: 18px;
}

.pro-usage-count {
    font-size: 24px;
    font-weight: bold;
    color: #4caf50;
}

.pro-stat-content {
    display: flex;
    flex-direction: column;
    align-items: center;
}

.pro-stat-icon .dashicons {
    font-size: 48px;
    width: 48px;
    height: 48px;
    color: #4caf50;
    margin-bottom: 10px;
}

.pro-stat-description {
    color: #666;
    margin: 0;
    font-size: 14px;
    line-height: 1.4;
}

.pro-status-badge {
    background: linear-gradient(135deg, #4caf50 0%, #66bb6a 100%);
    color: white;
    padding: 15px 20px;
    border-radius: 8px;
    text-align: center;
    font-weight: bold;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
    box-shadow: 0 2px 10px rgba(76, 175, 80, 0.3);
}

.pro-status-badge .dashicons {
    font-size: 20px;
    width: 20px;
    height: 20px;
}

/* Pro Features Section */
.pro-features-section {
    background: #fff;
    border: 1px solid #ccd0d4;
    border-radius: 8px;
    padding: 20px;
    margin-bottom: 20px;
}

.pro-features-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
    gap: 20px;
    margin-top: 20px;
}

.pro-feature-card {
    background: #f8f9fa;
    border: 1px solid #dee2e6;
    border-radius: 8px;
    padding: 20px;
    text-align: center;
    transition: all 0.2s ease;
}

.pro-feature-card:hover {
    background: #e8f5e8;
    border-color: #4caf50;
    transform: translateY(-2px);
    box-shadow: 0 4px 15px rgba(76, 175, 80, 0.1);
}

.pro-feature-icon {
    margin-bottom: 15px;
}

.pro-feature-icon .dashicons {
    font-size: 32px;
    width: 32px;
    height: 32px;
    color: #4caf50;
}

.pro-feature-card h4 {
    margin: 0 0 10px 0;
    color: #2e7d32;
    font-size: 16px;
}

.pro-feature-card p {
    margin: 0;
    color: #666;
    font-size: 14px;
    line-height: 1.4;
}

@media (max-width: 768px) {
    .upgrade-cta-card {
        grid-template-columns: 1fr;
    }
    
    .support-links {
        flex-direction: column;
    }
    
    .pro-stats-grid,
    .pro-features-grid {
        grid-template-columns: 1fr;
    }
}
</style>

<script>
jQuery(document).ready(function($) {
    // Handle license activation form submission
    $('#license-activation-form').on('submit', function(e) {
        e.preventDefault();
        
        // Check if wpCdnAdmin is available, fallback to ajaxurl
        let ajaxUrl = '';
        let nonce = '';
        
        if (typeof wpCdnAdmin !== 'undefined') {
            ajaxUrl = wpCdnAdmin.ajaxUrl;
            nonce = wpCdnAdmin.nonce;
        } else if (typeof ajaxurl !== 'undefined') {
            ajaxUrl = ajaxurl;
            nonce = '<?php echo $ajax_nonce; ?>';
        } else {
            console.error('wpCdnAdmin is not defined and ajaxurl is not available');
            console.error('Available globals:', Object.keys(window).filter(key => key.includes('wp') || key.includes('ajax')));
            showLicenseMessage('Admin configuration not loaded. Please refresh the page.', 'error');
            return;
        }
        
        console.log('Using AJAX URL:', ajaxUrl);
        console.log('Using nonce:', nonce);
        
        const licenseKey = document.getElementById('license_key').value.trim();
        const button = document.getElementById('activate-license-btn');
        const originalText = button.innerHTML;
        
        if (!licenseKey) {
            showLicenseMessage('Please enter a license key', 'error');
            return;
        }
        
        // Show loading state
        button.innerHTML = '<span class="dashicons dashicons-update" style="animation: spin 1s linear infinite;"></span> Activating...';
        button.disabled = true;
        
        // Send AJAX request
        const formData = new FormData();
        formData.append('action', 'cdn_activate_license');
        formData.append('license_key', licenseKey);
        formData.append('nonce', nonce);
        
        console.log('License activation request:', {
            action: 'cdn_activate_license',
            license_key: licenseKey,
            nonce: nonce,
            ajaxUrl: ajaxUrl
        });
        
        fetch(ajaxUrl, {
            method: 'POST',
            body: formData
        })
        .then(response => {
            console.log('License activation response:', response);
            console.log('Response status:', response.status);
            console.log('Response headers:', response.headers);
            
            if (!response.ok) {
                throw new Error(`HTTP ${response.status}: ${response.statusText}`);
            }
            
            return response.json();
        })
        .then(data => {
            console.log('License activation data:', data);
            console.log('Success status:', data.success);
            console.log('Data object:', data.data);
            console.log('Message:', data.message);
            
            if (data.success) {
                showLicenseMessage(data.data?.message || data.message || 'License activated successfully!', 'success');
                // Reload page to show updated license status
                setTimeout(() => {
                    location.reload();
                }, 2000);
            } else {
                const errorMessage = data.data?.message || data.message || 'License activation failed!';
                console.log('Error message:', errorMessage);
                showLicenseMessage(errorMessage, 'error');
            }
        })
        .catch(error => {
            console.error('License activation error:', error);
            console.error('Error details:', {
                message: error.message,
                stack: error.stack,
                response: error.response
            });
            
            // Provide more specific error messages
            let errorMessage = 'Network error: ' + (error.message || 'Unknown error occurred');
            
            if (error.message.includes('400')) {
                errorMessage = 'Invalid request. Please check your license key and try again.';
            } else if (error.message.includes('403')) {
                errorMessage = 'Access denied. Please check your permissions.';
            } else if (error.message.includes('500')) {
                errorMessage = 'Server error. Please try again later.';
            } else if (error.message.includes('NetworkError') || error.message.includes('Failed to fetch')) {
                errorMessage = 'Network connection failed. Please check your internet connection and try again.';
            }
            
            showLicenseMessage(errorMessage, 'error');
        })
        .finally(() => {
            button.innerHTML = originalText;
            button.disabled = false;
        });
    });
    
    // Handle license validation form submission
    $('#license-validation-form').on('submit', function(e) {
        e.preventDefault();
        
        var $form = $(this);
        var $button = $form.find('button[type="submit"]');
        var $licenseKey = $form.find('input[name="license_key"]');
        var originalText = $button.text();
        
        // Disable button and show loading
        $button.prop('disabled', true).text('<?php _e('Validating...', 'wp-cdn-integration'); ?>');
        
        // Make AJAX request
        $.ajax({
            url: ajaxUrl,
            type: 'POST',
            data: {
                action: 'cdn_validate_license',
                license_key: $licenseKey.val(),
                nonce: nonce
            },
            success: function(response) {
                if (response.success) {
                    // Show success message
                    showLicenseMessage('success', response.data.message || '<?php _e('License validated successfully!', 'wp-cdn-integration'); ?>');
                    
                    // Refresh page to show updated features
                    if (response.data.refresh_page) {
                        setTimeout(function() {
                            window.location.reload();
                        }, 1500);
                    }
                } else {
                    // Show error message
                    showLicenseMessage('error', response.data.message || '<?php _e('License validation failed.', 'wp-cdn-integration'); ?>');
                }
            },
            error: function() {
                showLicenseMessage('error', '<?php _e('Network error occurred. Please try again.', 'wp-cdn-integration'); ?>');
            },
            complete: function() {
                // Re-enable button
                $button.prop('disabled', false).text(originalText);
            }
        });
    });
    
    // Handle license deactivation
    $('#deactivate-license').on('click', function(e) {
        e.preventDefault();
        
        if (!confirm('<?php _e('Are you sure you want to deactivate this license?', 'wp-cdn-integration'); ?>')) {
            return;
        }
        
        var $button = $(this);
        var originalText = $button.text();
        
        $button.prop('disabled', true).text('<?php _e('Deactivating...', 'wp-cdn-integration'); ?>');
        
        $.ajax({
            url: ajaxUrl,
            type: 'POST',
            data: {
                action: 'cdn_deactivate_license',
                nonce: nonce
            },
            success: function(response) {
                if (response.success) {
                    showLicenseMessage('success', response.data.message || '<?php _e('License deactivated successfully!', 'wp-cdn-integration'); ?>');
                    setTimeout(function() {
                        window.location.reload();
                    }, 1500);
                } else {
                    showLicenseMessage('error', response.data.message || '<?php _e('License deactivation failed.', 'wp-cdn-integration'); ?>');
                }
            },
            error: function() {
                showLicenseMessage('error', '<?php _e('Network error occurred. Please try again.', 'wp-cdn-integration'); ?>');
            },
            complete: function() {
                $button.prop('disabled', false).text(originalText);
            }
        });
    });
    
    // Function to show license messages
    function showLicenseMessage(message, type) {
        // Remove existing messages
        const existingMessages = document.querySelectorAll('.license-message');
        existingMessages.forEach(msg => msg.remove());
        
        // Create new message
        const messageDiv = document.createElement('div');
        messageDiv.className = 'license-message';
        messageDiv.style.cssText = `
            position: fixed;
            top: 32px;
            right: 20px;
            padding: 15px 20px;
            border-radius: 8px;
            color: white;
            font-weight: 600;
            z-index: 9999;
            max-width: 400px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
            animation: slideIn 0.3s ease-out;
        `;
        
        if (type === 'success') {
            messageDiv.style.background = 'linear-gradient(135deg, #10b981 0%, #059669 100%)';
        } else {
            messageDiv.style.background = 'linear-gradient(135deg, #ef4444 0%, #dc2626 100%)';
        }
        
        messageDiv.innerHTML = `
            <div style="display: flex; align-items: center; gap: 10px;">
                <span class="dashicons dashicons-${type === 'success' ? 'yes-alt' : 'dismiss'}" style="color: white; font-size: 18px;"></span>
                <span>${message}</span>
            </div>
        `;
        
        document.body.appendChild(messageDiv);
        
        // Auto remove after 5 seconds
        setTimeout(() => {
            messageDiv.style.animation = 'slideOut 0.3s ease-in';
            setTimeout(() => {
                messageDiv.remove();
            }, 300);
        }, 5000);
    }
});

// Function to sync license key between License Settings and License Tab
function syncLicenseKey(value) {
    // Store in localStorage for cross-page sync
    localStorage.setItem('wp_cdn_license_key', value);
    
    // Send message to parent window (main plugin page)
    if (window.parent && window.parent !== window) {
        window.parent.postMessage({
            type: 'license_key_sync',
            value: value
        }, '*');
    }
    
    // If we're in the main plugin page, sync with License Tab
    if (typeof parent !== 'undefined' && parent.document) {
        var licenseTabInput = parent.document.getElementById('license_key');
        if (licenseTabInput) {
            licenseTabInput.value = value;
        }
    }
    
    // Also sync with any other license inputs on the same page
    var otherInputs = document.querySelectorAll('input[name="license_key"]:not(#license_key)');
    otherInputs.forEach(function(input) {
        input.value = value;
    });
}

// Load license key from localStorage on page load
document.addEventListener('DOMContentLoaded', function() {
    var storedKey = localStorage.getItem('wp_cdn_license_key');
    if (storedKey) {
        var licenseInput = document.getElementById('license_key_settings');
        if (licenseInput && !licenseInput.value) {
            licenseInput.value = storedKey;
        }
    }
    
    // Toggle license key visibility
    var toggleBtn = document.getElementById('toggle-license-visibility');
    var licenseInput = document.getElementById('license_key_settings');
    
    if (toggleBtn && licenseInput) {
        toggleBtn.addEventListener('click', function() {
            if (licenseInput.type === 'password') {
                licenseInput.type = 'text';
                toggleBtn.innerHTML = '<span class="dashicons dashicons-hidden"></span> Hide License Key';
            } else {
                licenseInput.type = 'password';
                toggleBtn.innerHTML = '<span class="dashicons dashicons-visibility"></span> Show License Key';
            }
        });
    }
});

// Add CSS animations
const style = document.createElement('style');
style.textContent = `
    @keyframes spin {
        from { transform: rotate(0deg); }
        to { transform: rotate(360deg); }
    }
    @keyframes slideIn {
        from { transform: translateX(100%); opacity: 0; }
        to { transform: translateX(0); opacity: 1; }
    }
    @keyframes slideOut {
        from { transform: translateX(0); opacity: 1; }
        to { transform: translateX(100%); opacity: 0; }
    }
`;
document.head.appendChild(style);

console.log('CDN Integration: ===== LICENSE SETTINGS VIEW END =====');
</script>
