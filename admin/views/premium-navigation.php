<?php
/**
 * Premium Navigation Template
 * Professional Tab Navigation with Pro Badges
 * 
 * @package WP_CDN_Integration
 * @since 2.0.0
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Get license info for pro badges
$license_manager = new CDN_Integration_License_Manager();
$license_info = $license_manager->get_license_info();
$is_pro = $license_manager->is_license_valid();
?>

<!-- Premium Navigation Tabs -->
<div class="cdn-premium-tabs">
    <div class="cdn-premium-tabs-nav">
        <button class="cdn-premium-tab active" data-tab="dashboard">
            <span class="cdn-tab-icon dashicons dashicons-dashboard"></span>
            <span>Dashboard</span>
        </button>
        
        <button class="cdn-premium-tab" data-tab="github">
            <span class="cdn-tab-icon dashicons dashicons-admin-links"></span>
            <span>GitHub Setup</span>
        </button>
        
        <button class="cdn-premium-tab" data-tab="cdn">
            <span class="cdn-tab-icon dashicons dashicons-performance"></span>
            <span>CDN Settings</span>
        </button>
        
        <button class="cdn-premium-tab" data-tab="analyzer">
            <span class="cdn-tab-icon dashicons dashicons-search"></span>
            <span>URL Analyzer</span>
        </button>
        
        <button class="cdn-premium-tab" data-tab="files">
            <span class="cdn-tab-icon dashicons dashicons-admin-tools"></span>
            <span>File Management</span>
        </button>
        
        <button class="cdn-premium-tab" data-tab="custom-urls">
            <span class="cdn-tab-icon dashicons dashicons-admin-links"></span>
            <span>Custom URLs</span>
        </button>
        
        <button class="cdn-premium-tab" data-tab="statistics">
            <span class="cdn-tab-icon dashicons dashicons-chart-bar"></span>
            <span>Statistics</span>
            <?php if (!$is_pro): ?>
            <span class="cdn-tab-badge premium">PRO</span>
            <?php endif; ?>
        </button>
        
        <button class="cdn-premium-tab" data-tab="license">
            <span class="cdn-tab-icon dashicons dashicons-admin-network"></span>
            <span>License</span>
            <?php if (!$is_pro): ?>
            <span class="cdn-tab-badge">Upgrade</span>
            <?php endif; ?>
        </button>
    </div>
</div>

<!-- Premium Content Area -->
<div class="cdn-premium-content">
    <!-- Dashboard Tab Panel -->
    <div class="cdn-premium-tab-panel active" id="dashboard-panel">
        <?php include plugin_dir_path(__FILE__) . 'premium-dashboard-tab.php'; ?>
    </div>
    
    <!-- GitHub Setup Tab Panel -->
    <div class="cdn-premium-tab-panel" id="github-panel">
        <?php include plugin_dir_path(__FILE__) . 'github-settings-tab.php'; ?>
    </div>
    
    <!-- CDN Settings Tab Panel -->
    <div class="cdn-premium-tab-panel" id="cdn-panel">
        <?php include plugin_dir_path(__FILE__) . 'cdn-settings-tab.php'; ?>
    </div>
    
    <!-- URL Analyzer Tab Panel -->
    <div class="cdn-premium-tab-panel" id="analyzer-panel">
        <?php include plugin_dir_path(__FILE__) . 'url-analyzer-tab.php'; ?>
    </div>
    
    <!-- File Management Tab Panel -->
    <div class="cdn-premium-tab-panel" id="files-panel">
        <?php include plugin_dir_path(__FILE__) . 'file-management-tab.php'; ?>
    </div>
    
    <!-- Custom URLs Tab Panel -->
    <div class="cdn-premium-tab-panel" id="custom-urls-panel">
        <?php include plugin_dir_path(__FILE__) . 'custom-urls-tab.php'; ?>
    </div>
    
    <!-- Statistics Tab Panel -->
    <div class="cdn-premium-tab-panel" id="statistics-panel">
        <?php if ($is_pro): ?>
            <?php include plugin_dir_path(__FILE__) . 'statistics-tab.php'; ?>
        <?php else: ?>
            <div style="padding: 60px 40px; text-align: center;">
                <div style="width: 80px; height: 80px; background: var(--cdn-gradient-primary); border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 30px; color: white; font-size: 32px;">
                    <span class="dashicons dashicons-chart-bar"></span>
                </div>
                <h2 style="color: var(--cdn-text-primary); margin-bottom: 15px;">Advanced Statistics</h2>
                <p style="color: var(--cdn-text-secondary); margin-bottom: 30px; font-size: 16px;">
                    Unlock detailed analytics, performance metrics, and advanced reporting with PRO.
                </p>
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin: 40px 0;">
                    <div style="padding: 20px; background: var(--cdn-gradient-surface); border-radius: 12px; border: 1px solid var(--cdn-border);">
                        <div style="font-size: 24px; margin-bottom: 10px;">📊</div>
                        <h4 style="margin: 0 0 10px 0; color: var(--cdn-text-primary);">Performance Analytics</h4>
                        <p style="margin: 0; color: var(--cdn-text-secondary); font-size: 14px;">Detailed performance metrics and insights</p>
                    </div>
                    <div style="padding: 20px; background: var(--cdn-gradient-surface); border-radius: 12px; border: 1px solid var(--cdn-border);">
                        <div style="font-size: 24px; margin-bottom: 10px;">📈</div>
                        <h4 style="margin: 0 0 10px 0; color: var(--cdn-text-primary);">Usage Reports</h4>
                        <p style="margin: 0; color: var(--cdn-text-secondary); font-size: 14px;">Comprehensive usage and bandwidth reports</p>
                    </div>
                    <div style="padding: 20px; background: var(--cdn-gradient-surface); border-radius: 12px; border: 1px solid var(--cdn-border);">
                        <div style="font-size: 24px; margin-bottom: 10px;">🎯</div>
                        <h4 style="margin: 0 0 10px 0; color: var(--cdn-text-primary);">Optimization Tips</h4>
                        <p style="margin: 0; color: var(--cdn-text-secondary); font-size: 14px;">AI-powered optimization recommendations</p>
                    </div>
                </div>
                <button class="cdn-premium-btn cdn-premium-btn-primary" onclick="openUpgradeModal()" style="font-size: 16px; padding: 15px 30px;">
                    <span class="dashicons dashicons-star-filled"></span>
                    Upgrade to PRO - $69/year
                </button>
            </div>
        <?php endif; ?>
    </div>
    
    <!-- License Tab Panel -->
    <div class="cdn-premium-tab-panel" id="license-panel">
        <?php include plugin_dir_path(__FILE__) . 'license-settings.php'; ?>
    </div>
</div>

<script>
// Premium Tab Navigation
document.addEventListener('DOMContentLoaded', function() {
    const tabs = document.querySelectorAll('.cdn-premium-tab');
    const panels = document.querySelectorAll('.cdn-premium-tab-panel');
    
    tabs.forEach(tab => {
        tab.addEventListener('click', function() {
            const targetTab = this.getAttribute('data-tab');
            
            // Remove active class from all tabs and panels
            tabs.forEach(t => t.classList.remove('active'));
            panels.forEach(p => p.classList.remove('active'));
            
            // Add active class to clicked tab and corresponding panel
            this.classList.add('active');
            const targetPanel = document.getElementById(targetTab + '-panel');
            if (targetPanel) {
                targetPanel.classList.add('active');
            }
            
            // Smooth scroll to top of content
            document.querySelector('.cdn-premium-content').scrollIntoView({
                behavior: 'smooth',
                block: 'start'
            });
        });
    });
    
    // Handle tab links from other elements
    document.addEventListener('click', function(e) {
        if (e.target.classList.contains('cdn-tab-link') || e.target.closest('.cdn-tab-link')) {
            e.preventDefault();
            const link = e.target.classList.contains('cdn-tab-link') ? e.target : e.target.closest('.cdn-tab-link');
            const targetTab = link.getAttribute('data-tab');
            
            if (targetTab) {
                const tab = document.querySelector(`[data-tab="${targetTab}"]`);
                if (tab) {
                    tab.click();
                }
            }
        }
    });
});
</script>
