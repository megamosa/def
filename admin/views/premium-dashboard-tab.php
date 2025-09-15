<?php
/**
 * Premium Dashboard Tab
 * Commercial-Grade Interface Design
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

// Calculate usage statistics
$total_files = $uploaded_stats['total_files'];
$total_size = $uploaded_stats['total_size'];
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

// Free version limits (for upgrade prompts)
$free_file_limit = 100;
$free_size_limit = 50 * 1024 * 1024; // 50MB
$usage_percentage = min(($total_files / $free_file_limit) * 100, 100);
$size_usage_percentage = min(($total_size / $free_size_limit) * 100, 100);
?>

<div class="cdn-premium-tab-panel active" id="premium-dashboard-tab">
    
    <!-- Premium Header -->
    <div class="cdn-premium-header">
        <div class="cdn-premium-header-content">
            <div class="cdn-brand-section">
                <div class="cdn-brand-icon">
                    <span class="dashicons dashicons-performance"></span>
                </div>
                <div class="cdn-brand-text">
                    <h1>🚀 Free Unlimited CDN</h1>
                    <p class="cdn-brand-subtitle">The First WordPress Plugin That Gives You Unlimited FREE CDN — Forever!</p>
                </div>
                <span class="cdn-version-badge">v2.0</span>
            </div>
            <div class="cdn-action-section">
                <?php if (!$is_pro): ?>
                <button class="cdn-upgrade-btn" onclick="openUpgradeModal()">
                    <span class="dashicons dashicons-star-filled"></span>
                    Upgrade to PRO
                </button>
                <?php endif; ?>
                <button class="cdn-license-btn" onclick="openLicenseModal()">
                    <span class="dashicons dashicons-admin-network"></span>
                    License Key
                </button>
            </div>
        </div>
    </div>

    <!-- Premium Status Cards -->
    <div class="cdn-premium-stats-grid">
        <!-- GitHub Status Card -->
        <div class="cdn-premium-stat-card <?php echo $github_configured ? 'success' : 'error'; ?>">
            <div class="cdn-premium-stat-icon">
                <span class="dashicons dashicons-<?php echo $github_configured ? 'yes-alt' : 'dismiss'; ?>"></span>
            </div>
            <div class="cdn-premium-stat-content">
                <h3 class="cdn-premium-stat-title">GitHub Status</h3>
                <p class="cdn-premium-stat-description">
                    <?php echo $github_configured ? 'Repository connected and active' : 'GitHub repository not configured'; ?>
                </p>
                <div class="cdn-premium-stat-value">
                    <?php echo $github_configured ? 'Connected' : 'Disconnected'; ?>
                </div>
                <div class="cdn-premium-stat-action">
                    <button class="cdn-premium-btn cdn-premium-btn-outline cdn-tab-link" data-tab="github">
                        <span class="dashicons dashicons-admin-settings"></span>
                        <?php echo $github_configured ? 'Manage' : 'Setup'; ?>
                    </button>
                </div>
            </div>
        </div>

        <!-- CDN Status Card -->
        <div class="cdn-premium-stat-card <?php echo $cdn_enabled ? 'success' : 'warning'; ?>">
            <div class="cdn-premium-stat-icon">
                <span class="dashicons dashicons-<?php echo $cdn_enabled ? 'yes-alt' : 'warning'; ?>"></span>
            </div>
            <div class="cdn-premium-stat-content">
                <h3 class="cdn-premium-stat-title">CDN Status</h3>
                <p class="cdn-premium-stat-description">
                    <?php echo $cdn_enabled ? 'CDN is actively serving your files' : 'CDN is currently disabled'; ?>
                </p>
                <div class="cdn-premium-stat-value">
                    <?php echo $cdn_enabled ? 'Active' : 'Inactive'; ?>
                </div>
                <div class="cdn-premium-stat-action">
                    <button class="cdn-premium-btn cdn-premium-btn-outline cdn-tab-link" data-tab="cdn">
                        <span class="dashicons dashicons-performance"></span>
                        Configure
                    </button>
                </div>
            </div>
        </div>

        <!-- Files Uploaded Card -->
        <div class="cdn-premium-stat-card info">
            <div class="cdn-premium-stat-icon">
                <span class="dashicons dashicons-upload"></span>
            </div>
            <div class="cdn-premium-stat-content">
                <h3 class="cdn-premium-stat-title">Files Uploaded</h3>
                <p class="cdn-premium-stat-description">
                    Total files uploaded to GitHub repository
                </p>
                <div class="cdn-premium-stat-value"><?php echo esc_html($total_files); ?></div>
                <div class="cdn-premium-stat-action">
                    <button class="cdn-premium-btn cdn-premium-btn-outline cdn-tab-link" data-tab="files">
                        <span class="dashicons dashicons-admin-tools"></span>
                        Manage Files
                    </button>
                </div>
            </div>
        </div>

        <!-- Pro Features Card -->
        <div class="cdn-premium-stat-card <?php echo $is_pro ? 'success' : 'warning'; ?>">
            <div class="cdn-premium-stat-icon">
                <span class="dashicons dashicons-<?php echo $is_pro ? 'awards' : 'star-filled'; ?>"></span>
            </div>
            <div class="cdn-premium-stat-content">
                <h3 class="cdn-premium-stat-title"><?php echo $is_pro ? 'Pro License' : 'Upgrade Available'; ?></h3>
                <p class="cdn-premium-stat-description">
                    <?php echo $is_pro ? 'All premium features unlocked' : 'Unlock advanced features and priority support'; ?>
                </p>
                <div class="cdn-premium-stat-value">
                    <?php echo $is_pro ? 'Pro' : 'Free'; ?>
                </div>
                <div class="cdn-premium-stat-action">
                    <?php if ($is_pro): ?>
                    <button class="cdn-premium-btn cdn-premium-btn-success">
                        <span class="dashicons dashicons-awards"></span>
                        Pro Active
                    </button>
                    <?php else: ?>
                    <button class="cdn-premium-btn cdn-premium-btn-primary" onclick="openUpgradeModal()">
                        <span class="dashicons dashicons-star-filled"></span>
                        Upgrade Now
                    </button>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Premium Dashboard Cards -->
    <div class="cdn-premium-dashboard-card">
        <div class="cdn-premium-card-header">
            <div>
                <h2 class="cdn-premium-card-title">
                    <div class="cdn-premium-card-icon">
                        <span class="dashicons dashicons-chart-bar"></span>
                    </div>
                    Performance Statistics
                </h2>
            </div>
            <div class="cdn-premium-card-actions">
                <button class="cdn-premium-btn cdn-premium-btn-ghost" onclick="refreshStats()">
                    <span class="dashicons dashicons-update"></span>
                    Refresh
                </button>
            </div>
        </div>
        <div class="cdn-premium-card-content">
            <div class="cdn-premium-metrics-grid">
                <div class="cdn-premium-metric-card">
                    <div class="cdn-premium-metric-value"><?php echo esc_html($total_files); ?></div>
                    <div class="cdn-premium-metric-label">Total Files</div>
                    <div class="cdn-premium-metric-description">Uploaded to CDN</div>
                </div>
                <div class="cdn-premium-metric-card">
                    <div class="cdn-premium-metric-value"><?php echo esc_html($this->format_file_size($total_size)); ?></div>
                    <div class="cdn-premium-metric-label">Total Size</div>
                    <div class="cdn-premium-metric-description">Bandwidth saved</div>
                </div>
                <div class="cdn-premium-metric-card">
                    <div class="cdn-premium-metric-value"><?php echo esc_html(count($cdn_urls)); ?></div>
                    <div class="cdn-premium-metric-label">CDN URLs</div>
                    <div class="cdn-premium-metric-description">Active replacements</div>
                </div>
                <div class="cdn-premium-metric-card">
                    <div class="cdn-premium-metric-value"><?php echo esc_html(count($uploaded_stats['by_type'])); ?></div>
                    <div class="cdn-premium-metric-label">File Types</div>
                    <div class="cdn-premium-metric-description">Supported formats</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Usage Limits (Free Version) -->
    <?php if (!$is_pro): ?>
    <div class="cdn-premium-dashboard-card">
        <div class="cdn-premium-card-header">
            <div>
                <h2 class="cdn-premium-card-title">
                    <div class="cdn-premium-card-icon">
                        <span class="dashicons dashicons-chart-pie"></span>
                    </div>
                    Usage Limits
                    <span class="cdn-premium-pro-badge">Free Plan</span>
                </h2>
            </div>
            <div class="cdn-premium-card-actions">
                <button class="cdn-premium-btn cdn-premium-btn-primary" onclick="openUpgradeModal()">
                    <span class="dashicons dashicons-star-filled"></span>
                    Upgrade for Unlimited
                </button>
            </div>
        </div>
        <div class="cdn-premium-card-content">
            <div class="cdn-premium-metrics-grid">
                <div class="cdn-premium-metric-card">
                    <div class="cdn-premium-metric-value"><?php echo esc_html($total_files); ?> / <?php echo esc_html($free_file_limit); ?></div>
                    <div class="cdn-premium-metric-label">Files Used</div>
                    <div class="cdn-premium-progress <?php echo $usage_percentage > 80 ? 'cdn-premium-progress-warning' : ''; ?>">
                        <div class="cdn-premium-progress-bar" style="width: <?php echo esc_attr($usage_percentage); ?>%"></div>
                    </div>
                </div>
                <div class="cdn-premium-metric-card">
                    <div class="cdn-premium-metric-value"><?php echo esc_html($this->format_file_size($total_size)); ?> / <?php echo esc_html($this->format_file_size($free_size_limit)); ?></div>
                    <div class="cdn-premium-metric-label">Storage Used</div>
                    <div class="cdn-premium-progress <?php echo $size_usage_percentage > 80 ? 'cdn-premium-progress-warning' : ''; ?>">
                        <div class="cdn-premium-progress-bar" style="width: <?php echo esc_attr($size_usage_percentage); ?>%"></div>
                    </div>
                </div>
            </div>
            <?php if (!$is_pro): ?>
            <div class="cdn-premium-upgrade-card">
                <div class="cdn-premium-upgrade-content">
                    <h3 class="cdn-premium-upgrade-title">🚀 Unlock Unlimited Potential</h3>
                    <p class="cdn-premium-upgrade-description">
                        Upgrade to PRO for unlimited files, advanced analytics, priority support, and premium features.
                    </p>
                    <div class="cdn-premium-upgrade-features">
                        <div class="cdn-premium-upgrade-feature">Unlimited file uploads</div>
                        <div class="cdn-premium-upgrade-feature">Advanced analytics dashboard</div>
                        <div class="cdn-premium-upgrade-feature">Priority support</div>
                        <div class="cdn-premium-upgrade-feature">White-label options</div>
                        <div class="cdn-premium-upgrade-feature">Advanced CDN configurations</div>
                        <div class="cdn-premium-upgrade-feature">Custom domain support</div>
                    </div>
                    <button class="cdn-premium-upgrade-btn" onclick="openUpgradeModal()">
                        <span class="dashicons dashicons-star-filled"></span>
                        Upgrade to PRO - $69/year
                    </button>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
    <?php endif; ?>

    <!-- Quick Actions -->
    <div class="cdn-premium-dashboard-card">
        <div class="cdn-premium-card-header">
            <div>
                <h2 class="cdn-premium-card-title">
                    <div class="cdn-premium-card-icon">
                        <span class="dashicons dashicons-admin-tools"></span>
                    </div>
                    Quick Actions
                </h2>
            </div>
        </div>
        <div class="cdn-premium-card-content">
            <div class="cdn-premium-metrics-grid">
                <div class="cdn-premium-metric-card">
                    <div class="cdn-premium-metric-value">
                        <span class="dashicons dashicons-search" style="font-size: 32px; color: var(--cdn-primary);"></span>
                    </div>
                    <div class="cdn-premium-metric-label">Analyze Site</div>
                    <div class="cdn-premium-metric-description">Scan and upload files</div>
                    <button class="cdn-premium-btn cdn-premium-btn-primary cdn-tab-link" data-tab="analyzer" style="margin-top: 15px; width: 100%;">
                        <span class="dashicons dashicons-search"></span>
                        Start Analysis
                    </button>
                </div>
                <div class="cdn-premium-metric-card">
                    <div class="cdn-premium-metric-value">
                        <span class="dashicons dashicons-performance" style="font-size: 32px; color: var(--cdn-success);"></span>
                    </div>
                    <div class="cdn-premium-metric-label">CDN Settings</div>
                    <div class="cdn-premium-metric-description">Configure CDN options</div>
                    <button class="cdn-premium-btn cdn-premium-btn-success cdn-tab-link" data-tab="cdn" style="margin-top: 15px; width: 100%;">
                        <span class="dashicons dashicons-performance"></span>
                        Configure CDN
                    </button>
                </div>
                <div class="cdn-premium-metric-card">
                    <div class="cdn-premium-metric-value">
                        <span class="dashicons dashicons-update" style="font-size: 32px; color: var(--cdn-warning);"></span>
                    </div>
                    <div class="cdn-premium-metric-label">Purge Cache</div>
                    <div class="cdn-premium-metric-description">Clear CDN cache</div>
                    <button class="cdn-premium-btn cdn-premium-btn-warning" id="quick-purge-cdn" style="margin-top: 15px; width: 100%;" <?php echo $cdn_enabled ? '' : 'disabled'; ?>>
                        <span class="dashicons dashicons-update"></span>
                        Purge Cache
                    </button>
                </div>
                <div class="cdn-premium-metric-card">
                    <div class="cdn-premium-metric-value">
                        <span class="dashicons dashicons-admin-tools" style="font-size: 32px; color: var(--cdn-info);"></span>
                    </div>
                    <div class="cdn-premium-metric-label">File Management</div>
                    <div class="cdn-premium-metric-description">Manage uploaded files</div>
                    <button class="cdn-premium-btn cdn-premium-btn-secondary cdn-tab-link" data-tab="files" style="margin-top: 15px; width: 100%;">
                        <span class="dashicons dashicons-admin-tools"></span>
                        Manage Files
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Recent Activity -->
    <?php if (!empty($uploaded_stats['recent_uploads'])): ?>
    <div class="cdn-premium-dashboard-card">
        <div class="cdn-premium-card-header">
            <div>
                <h2 class="cdn-premium-card-title">
                    <div class="cdn-premium-card-icon">
                        <span class="dashicons dashicons-clock"></span>
                    </div>
                    Recent Activity
                </h2>
            </div>
            <div class="cdn-premium-card-actions">
                <button class="cdn-premium-btn cdn-premium-btn-ghost cdn-tab-link" data-tab="files">
                    View All
                    <span class="dashicons dashicons-arrow-right-alt"></span>
                </button>
            </div>
        </div>
        <div class="cdn-premium-card-content">
            <div style="max-height: 300px; overflow-y: auto;">
                <?php foreach (array_slice($uploaded_stats['recent_uploads'], 0, 10) as $upload): ?>
                <div style="display: flex; align-items: center; gap: 15px; padding: 15px; border-bottom: 1px solid var(--cdn-border-light);">
                    <div style="width: 40px; height: 40px; background: var(--cdn-gradient-primary); border-radius: 8px; display: flex; align-items: center; justify-content: center; color: white;">
                        <span class="dashicons dashicons-upload"></span>
                    </div>
                    <div style="flex: 1;">
                        <div style="font-weight: 600; color: var(--cdn-text-primary); margin-bottom: 4px;">
                            <?php echo esc_html(basename($upload['original_url'])); ?>
                        </div>
                        <div style="font-size: 13px; color: var(--cdn-text-secondary);">
                            <?php echo esc_html(ucfirst($upload['file_type'])); ?> • 
                            <?php echo esc_html(human_time_diff(strtotime($upload['upload_date'])) . ' ago'); ?>
                        </div>
                    </div>
                    <div style="padding: 4px 8px; background: var(--cdn-gradient-success); color: white; border-radius: 4px; font-size: 11px; font-weight: 600;">
                        Uploaded
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    <?php endif; ?>

</div>

<!-- Premium Upgrade Modal - Only show for free users -->
<?php if (!$is_pro): ?>
<div class="cdn-premium-modal" id="upgrade-modal">
    <div class="cdn-premium-modal-content">
        <div class="cdn-premium-modal-header">
            <h2 class="cdn-premium-modal-title">🚀 Upgrade to PRO</h2>
            <button class="cdn-premium-modal-close" onclick="closeUpgradeModal()">
                <span class="dashicons dashicons-no"></span>
            </button>
        </div>
        <div class="cdn-premium-modal-body">
            <div class="cdn-premium-upgrade-card" style="margin: 0; background: var(--cdn-gradient-primary);">
                <div class="cdn-premium-upgrade-content">
                    <h3 class="cdn-premium-upgrade-title">Unlock Premium Features</h3>
                    <p class="cdn-premium-upgrade-description">
                        Get unlimited file uploads, advanced analytics, priority support, and much more.
                    </p>
                    <div class="cdn-premium-upgrade-features">
                        <div class="cdn-premium-upgrade-feature">Unlimited file uploads</div>
                        <div class="cdn-premium-upgrade-feature">Advanced analytics dashboard</div>
                        <div class="cdn-premium-upgrade-feature">Priority support</div>
                        <div class="cdn-premium-upgrade-feature">White-label options</div>
                        <div class="cdn-premium-upgrade-feature">Advanced CDN configurations</div>
                        <div class="cdn-premium-upgrade-feature">Custom domain support</div>
                        <div class="cdn-premium-upgrade-feature">API access</div>
                        <div class="cdn-premium-upgrade-feature">Bulk operations</div>
                    </div>
                </div>
            </div>
            <div style="text-align: center; margin-top: 30px;">
                <div style="font-size: 48px; font-weight: 800; color: var(--cdn-primary); margin-bottom: 10px;">$49</div>
                <div style="color: var(--cdn-text-secondary); margin-bottom: 30px;">per year • Cancel anytime</div>
                <a href="https://example.com/upgrade" class="cdn-premium-upgrade-btn" target="_blank">
                    <span class="dashicons dashicons-star-filled"></span>
                    Upgrade Now - Secure Payment
                </a>
            </div>
        </div>
    </div>
</div>

<!-- License Modal -->
<div class="cdn-premium-modal" id="license-modal">
    <div class="cdn-premium-modal-content">
        <div class="cdn-premium-modal-header">
            <h2 class="cdn-premium-modal-title">License Key</h2>
            <button class="cdn-premium-modal-close" onclick="closeLicenseModal()">
                <span class="dashicons dashicons-no"></span>
            </button>
        </div>
        <div class="cdn-premium-modal-body">
            <form method="post" action="">
                <?php wp_nonce_field('cdn_license_action', 'cdn_license_nonce'); ?>
                <div class="cdn-premium-form-group">
                    <label class="cdn-premium-form-label" for="license_key_premium">License Key</label>
                    <input type="text" id="license_key_premium" name="license_key" class="cdn-premium-form-input" 
                           placeholder="Enter your PRO license key" 
                           value="<?php echo esc_attr($license_status['key'] ?? ''); ?>">
                    <div class="cdn-premium-form-description">
                        Enter your PRO license key to unlock premium features.
                    </div>
                </div>
            </form>
        </div>
        <div class="cdn-premium-modal-footer">
            <button class="cdn-premium-btn cdn-premium-btn-ghost" onclick="closeLicenseModal()">Cancel</button>
            <button class="cdn-premium-btn cdn-premium-btn-primary" onclick="activateLicense()">
                <span class="dashicons dashicons-yes-alt"></span>
                Activate License
            </button>
        </div>
    </div>
</div>

<script>
// Premium Modal Functions
function openUpgradeModal() {
    document.getElementById('upgrade-modal').classList.add('active');
}

function closeUpgradeModal() {
    document.getElementById('upgrade-modal').classList.remove('active');
}

function openLicenseModal() {
    document.getElementById('license-modal').classList.add('active');
}

function closeLicenseModal() {
    document.getElementById('license-modal').classList.remove('active');
}

function activateLicense() {
    // License activation logic here
    alert('License activation feature will be implemented');
}

function refreshStats() {
    // Refresh statistics
    location.reload();
}

// Close modals when clicking outside
document.addEventListener('click', function(e) {
    if (e.target.classList.contains('cdn-premium-modal')) {
        e.target.classList.remove('active');
    }
});
</script>
<?php endif; ?>
