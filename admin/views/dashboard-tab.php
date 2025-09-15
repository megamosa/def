<?php
/**
 * Dashboard Tab
 * 
 * @package WP_CDN_Integration
 * @since 2.0.0
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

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

// Get uploaded files statistics
$uploaded_stats = $this->get_uploaded_files_stats();

// Get license info
$license_manager = new CDN_Integration_License_Manager();
$license_info = $license_manager->get_license_info();
$is_pro = $license_manager->is_license_valid();
?>

<div class="cdn-tab-panel active" id="dashboard-tab">
    <?php if (!$is_pro): ?>
    <div class="cdn-status-card warning" style="margin-bottom: 20px;">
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
    
    <!-- Premium Status Cards -->
    <div class="cdn-three-columns">
        <!-- GitHub Status Card -->
        <div class="cdn-status-card <?php echo $github_configured ? 'success' : 'error'; ?>">
            <div class="cdn-status-icon">
                <span class="dashicons dashicons-<?php echo $github_configured ? 'yes-alt' : 'dismiss'; ?>"></span>
            </div>
            <div class="cdn-status-content">
                <h3 class="cdn-status-title">GitHub Status</h3>
                <p class="cdn-status-description">
                    <?php echo $github_configured ? 'Repository connected and active' : 'GitHub repository not configured'; ?>
                </p>
                <div class="cdn-status-value">
                    <?php echo $github_configured ? 'Connected' : 'Disconnected'; ?>
                </div>
                <div class="cdn-status-action">
                    <button class="cdn-button cdn-button-primary cdn-tab-link" data-tab="github">
                        <span class="dashicons dashicons-admin-settings"></span>
                        <?php echo $github_configured ? 'Manage' : 'Setup'; ?>
                    </button>
                </div>
            </div>
        </div>

        <!-- Upload Status Card -->
        <div class="cdn-status-card info">
            <div class="cdn-status-icon">
                <span class="dashicons dashicons-upload"></span>
            </div>
            <div class="cdn-status-content">
                <h3 class="cdn-status-title">Upload Status</h3>
                <p class="cdn-status-description">
                    Total files uploaded to GitHub repository
                </p>
                <div class="cdn-status-value"><?php echo esc_html($uploaded_stats['total_files']); ?></div>
                <div class="cdn-status-action">
                    <button class="cdn-button cdn-button-primary cdn-tab-link" data-tab="analyzer">
                        <span class="dashicons dashicons-search"></span>
                        Analyze Site
                    </button>
                </div>
            </div>
        </div>

        <!-- CDN Status Card -->
        <div class="cdn-status-card <?php echo $cdn_enabled ? 'success' : 'warning'; ?>">
            <div class="cdn-status-icon">
                <span class="dashicons dashicons-<?php echo $cdn_enabled ? 'yes-alt' : 'warning'; ?>"></span>
            </div>
            <div class="cdn-status-content">
                <h3 class="cdn-status-title">CDN Status</h3>
                <p class="cdn-status-description">
                    <?php echo $cdn_enabled ? 'CDN is actively serving your files' : 'CDN is currently disabled'; ?>
                </p>
                <div class="cdn-status-value">
                    <?php echo $cdn_enabled ? 'Active' : 'Inactive'; ?>
                </div>
                <div class="cdn-status-action">
                    <button class="cdn-button cdn-button-primary cdn-tab-link" data-tab="cdn">
                        <span class="dashicons dashicons-performance"></span>
                        Configure
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Pro Features Card -->
    <?php if (!$is_pro): ?>
    <div class="cdn-status-card warning">
        <div class="cdn-status-icon">
            <span class="dashicons dashicons-star-filled"></span>
        </div>
        <div class="cdn-status-content">
            <h3 class="cdn-status-title">Pro Features</h3>
            <p class="cdn-status-description">
                Unlock advanced features and priority support
            </p>
            <div class="cdn-status-value">Upgrade for more</div>
            <div class="cdn-status-action">
                <a href="https://wpfreecdn.com/" target="_blank" class="cdn-button cdn-button-primary">
                    <span class="dashicons dashicons-star-filled"></span>
                    Upgrade Now
                </a>
            </div>
        </div>
    </div>
    <?php endif; ?>
    
    <!-- Upload Statistics -->
    <div class="dashboard-card">
        <div class="card-header">
            <h2>
                <span class="dashicons dashicons-chart-bar"></span>
                <?php esc_html_e('Upload Statistics', 'wp-cdn-integration'); ?>
            </h2>
        </div>
        <div class="card-content">
            <div class="cdn-four-columns">
                <div class="cdn-column">
                    <div class="stat-card">
                        <div class="stat-number"><?php echo esc_html($uploaded_stats['total_files']); ?></div>
                        <div class="stat-label"><?php esc_html_e('Total Files', 'wp-cdn-integration'); ?></div>
                    </div>
                </div>
                <div class="cdn-column">
                    <div class="stat-card">
                        <div class="stat-number"><?php echo esc_html($this->format_file_size($uploaded_stats['total_size'])); ?></div>
                        <div class="stat-label"><?php esc_html_e('Total Size', 'wp-cdn-integration'); ?></div>
                    </div>
                </div>
                <div class="cdn-column">
                    <div class="stat-card">
                        <div class="stat-number"><?php echo esc_html(count($uploaded_stats['by_type'])); ?></div>
                        <div class="stat-label"><?php esc_html_e('File Types', 'wp-cdn-integration'); ?></div>
                    </div>
                </div>
                <div class="cdn-column">
                    <div class="stat-card">
                        <div class="stat-number"><?php echo esc_html(count($uploaded_stats['recent_uploads'])); ?></div>
                        <div class="stat-label"><?php esc_html_e('Recent Uploads', 'wp-cdn-integration'); ?></div>
                    </div>
                </div>
            </div>
            
            <!-- CDN URLs Statistics -->
            <div class="cdn-four-columns" style="margin-top: 20px;">
                <?php
                // Get CDN URLs
                $cdn_urls = get_option('wp_cdn_integration_cdn_urls', array());
                $uploaded_cdn_count = 0;
                $custom_cdn_count = 0;
                
                foreach ($cdn_urls as $url_item) {
                    if (isset($url_item['source']) && $url_item['source'] === 'upload') {
                        $uploaded_cdn_count++;
                    } else {
                        $custom_cdn_count++;
                    }
                }
                ?>
                <div class="cdn-column">
                    <div class="stat-card">
                        <div class="stat-number"><?php echo esc_html(count($cdn_urls)); ?></div>
                        <div class="stat-label"><?php esc_html_e('CDN URLs Active', 'wp-cdn-integration'); ?></div>
                    </div>
                </div>
                <div class="cdn-column">
                    <div class="stat-card">
                        <div class="stat-number"><?php echo esc_html($uploaded_cdn_count); ?></div>
                        <div class="stat-label"><?php esc_html_e('Auto-Replaced Files', 'wp-cdn-integration'); ?></div>
                    </div>
                </div>
                <div class="cdn-column">
                    <div class="stat-card">
                        <div class="stat-number"><?php echo esc_html($custom_cdn_count); ?></div>
                        <div class="stat-label"><?php esc_html_e('Custom URLs', 'wp-cdn-integration'); ?></div>
                    </div>
                </div>
                <div class="cdn-column">
                    <div class="stat-card">
                        <div class="stat-number"><?php echo esc_html($uploaded_cdn_count > 0 ? '100%' : '0%'); ?></div>
                        <div class="stat-label"><?php esc_html_e('Auto-Replacement', 'wp-cdn-integration'); ?></div>
                    </div>
                </div>
            </div>
            
            <?php if (!empty($uploaded_stats['by_type'])): ?>
            <div class="file-types-breakdown">
                <h4><?php esc_html_e('Files by Type', 'wp-cdn-integration'); ?></h4>
                <div class="file-types-grid">
                    <?php foreach ($uploaded_stats['by_type'] as $type): ?>
                    <div class="file-type-item">
                        <span class="file-type-name"><?php echo esc_html(ucfirst($type['file_type'])); ?></span>
                        <span class="file-type-count"><?php echo esc_html($type['count']); ?> files</span>
                        <span class="file-type-size"><?php echo esc_html($this->format_file_size($type['total_size'])); ?></span>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>
            
            <?php if (!empty($uploaded_stats['recent_uploads'])): ?>
            <div class="recent-uploads">
                <h4><?php esc_html_e('Recent Uploads', 'wp-cdn-integration'); ?></h4>
                <div class="recent-uploads-list">
                    <?php foreach (array_slice($uploaded_stats['recent_uploads'], 0, 5) as $upload): ?>
                    <div class="recent-upload-item">
                        <span class="upload-file"><?php echo esc_html(basename($upload['original_url'])); ?></span>
                        <span class="upload-type"><?php echo esc_html(ucfirst($upload['file_type'])); ?></span>
                        <span class="upload-date"><?php echo esc_html(human_time_diff(strtotime($upload['upload_date'])) . ' ago'); ?></span>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>
            
        </div>
    </div>
    
    <!-- Premium Upgrade Banner -->
    <?php if (!$is_pro): ?>
    <div class="cdn-premium-upgrade-banner">
        <div class="cdn-premium-upgrade-content">
            <h3 class="cdn-premium-upgrade-title">🚀 Unlock Advanced Features</h3>
            <p class="cdn-premium-upgrade-description">
                Get unlimited file uploads, advanced analytics, priority support, and white-label options with PRO!
            </p>
            <a href="https://wpfreecdn.com/" target="_blank" class="cdn-premium-upgrade-btn">
                <span class="dashicons dashicons-star-filled"></span>
                Upgrade to PRO - Only $49/lifetime
            </a>
        </div>
    </div>
    <?php endif; ?>
</div>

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
</script>
