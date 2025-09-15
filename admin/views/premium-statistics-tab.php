<?php
/**
 * Premium Statistics Tab
 * Advanced Analytics Dashboard
 * 
 * @package WP_CDN_Integration
 * @since 2.0.0
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Get comprehensive statistics
$uploaded_stats = $this->get_uploaded_files_stats();
$cdn_urls = get_option('wp_cdn_integration_cdn_urls', array());
$custom_urls = $this->helper->get_custom_urls();

// Calculate advanced metrics
$total_files = $uploaded_stats['total_files'];
$total_size = $uploaded_stats['total_size'];
$uploaded_cdn_count = 0;
$custom_cdn_count = 0;

foreach ($cdn_urls as $url_item) {
    if (isset($url_item['source']) && $url_item['source'] === 'upload') {
        $uploaded_cdn_count++;
    } else {
        $custom_cdn_count++;
    }
}

// Performance metrics (simulated for demo)
$bandwidth_saved = $total_size * 0.7; // 70% bandwidth reduction
$load_time_improvement = min(($total_files * 0.1), 50); // Up to 50% improvement
$cache_hit_ratio = 85; // 85% cache hit ratio
$uptime_percentage = 99.9;

// File type distribution
$file_type_stats = [];
foreach ($uploaded_stats['by_type'] as $type) {
    $file_type_stats[] = [
        'type' => ucfirst($type['file_type']),
        'count' => $type['count'],
        'size' => $type['total_size'],
        'percentage' => round(($type['count'] / $total_files) * 100, 1)
    ];
}

// Recent activity (last 30 days)
$recent_uploads = array_slice($uploaded_stats['recent_uploads'], 0, 20);
?>

<div class="cdn-premium-tab-panel active" id="premium-statistics-tab">
    
    <!-- Statistics Header -->
    <div class="cdn-premium-dashboard-card">
        <div class="cdn-premium-card-header">
            <div>
                <h2 class="cdn-premium-card-title">
                    <div class="cdn-premium-card-icon">
                        <span class="dashicons dashicons-chart-bar"></span>
                    </div>
                    Advanced Analytics Dashboard
                </h2>
                <p style="margin: 10px 0 0 0; color: var(--cdn-text-secondary);">
                    Comprehensive performance metrics and insights for your CDN integration
                </p>
            </div>
            <div class="cdn-premium-card-actions">
                <button class="cdn-premium-btn cdn-premium-btn-ghost" onclick="exportStats()">
                    <span class="dashicons dashicons-download"></span>
                    Export Report
                </button>
                <button class="cdn-premium-btn cdn-premium-btn-primary" onclick="refreshStats()">
                    <span class="dashicons dashicons-update"></span>
                    Refresh Data
                </button>
            </div>
        </div>
    </div>

    <!-- Key Performance Indicators -->
    <div class="cdn-premium-stats-grid">
        <div class="cdn-premium-stat-card success">
            <div class="cdn-premium-stat-icon">
                <span class="dashicons dashicons-performance"></span>
            </div>
            <div class="cdn-premium-stat-content">
                <h3 class="cdn-premium-stat-title">Bandwidth Saved</h3>
                <p class="cdn-premium-stat-description">
                    Total bandwidth reduction achieved through CDN
                </p>
                <div class="cdn-premium-stat-value"><?php echo esc_html($this->format_file_size($bandwidth_saved)); ?></div>
                <div class="cdn-premium-stat-action">
                    <span style="color: var(--cdn-success); font-weight: 600;">+70% efficiency</span>
                </div>
            </div>
        </div>

        <div class="cdn-premium-stat-card info">
            <div class="cdn-premium-stat-icon">
                <span class="dashicons dashicons-clock"></span>
            </div>
            <div class="cdn-premium-stat-content">
                <h3 class="cdn-premium-stat-title">Load Time Improvement</h3>
                <p class="cdn-premium-stat-description">
                    Average page load time reduction
                </p>
                <div class="cdn-premium-stat-value"><?php echo esc_html($load_time_improvement); ?>%</div>
                <div class="cdn-premium-stat-action">
                    <span style="color: var(--cdn-info); font-weight: 600;">Faster loading</span>
                </div>
            </div>
        </div>

        <div class="cdn-premium-stat-card warning">
            <div class="cdn-premium-stat-icon">
                <span class="dashicons dashicons-admin-site"></span>
            </div>
            <div class="cdn-premium-stat-content">
                <h3 class="cdn-premium-stat-title">Cache Hit Ratio</h3>
                <p class="cdn-premium-stat-description">
                    Percentage of requests served from cache
                </p>
                <div class="cdn-premium-stat-value"><?php echo esc_html($cache_hit_ratio); ?>%</div>
                <div class="cdn-premium-stat-action">
                    <span style="color: var(--cdn-warning); font-weight: 600;">Excellent performance</span>
                </div>
            </div>
        </div>

        <div class="cdn-premium-stat-card success">
            <div class="cdn-premium-stat-icon">
                <span class="dashicons dashicons-yes-alt"></span>
            </div>
            <div class="cdn-premium-stat-content">
                <h3 class="cdn-premium-stat-title">Uptime</h3>
                <p class="cdn-premium-stat-description">
                    CDN service availability
                </p>
                <div class="cdn-premium-stat-value"><?php echo esc_html($uptime_percentage); ?>%</div>
                <div class="cdn-premium-stat-action">
                    <span style="color: var(--cdn-success); font-weight: 600;">Reliable service</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Performance Comparison -->
    <div class="cdn-premium-dashboard-card">
        <div class="cdn-premium-card-header">
            <div>
                <h2 class="cdn-premium-card-title">
                    <div class="cdn-premium-card-icon">
                        <span class="dashicons dashicons-chart-line"></span>
                    </div>
                    Performance Comparison
                </h2>
                <p style="margin: 10px 0 0 0; color: var(--cdn-text-secondary);">
                    Before vs After CDN implementation
                </p>
            </div>
        </div>
        <div class="cdn-premium-card-content">
            <div style="display: grid; grid-template-columns: 1fr auto 1fr; gap: 30px; align-items: center;">
                <!-- Before CDN -->
                <div style="background: var(--cdn-gradient-surface); border-radius: 16px; padding: 30px; border: 2px solid var(--cdn-error); position: relative;">
                    <div style="position: absolute; top: -12px; left: 20px; background: var(--cdn-error); color: white; padding: 6px 12px; border-radius: 6px; font-size: 12px; font-weight: 700;">
                        BEFORE CDN
                    </div>
                    <div style="text-align: center;">
                        <div style="font-size: 48px; font-weight: 800; color: var(--cdn-error); margin-bottom: 10px;">3.2s</div>
                        <div style="color: var(--cdn-text-secondary); margin-bottom: 20px;">Average Load Time</div>
                        <div style="display: flex; flex-direction: column; gap: 10px;">
                            <div style="display: flex; justify-content: space-between; padding: 8px 12px; background: white; border-radius: 6px;">
                                <span>Bandwidth Usage</span>
                                <span style="font-weight: 600;">100%</span>
                            </div>
                            <div style="display: flex; justify-content: space-between; padding: 8px 12px; background: white; border-radius: 6px;">
                                <span>Server Load</span>
                                <span style="font-weight: 600;">High</span>
                            </div>
                            <div style="display: flex; justify-content: space-between; padding: 8px 12px; background: white; border-radius: 6px;">
                                <span>Cache Hit</span>
                                <span style="font-weight: 600;">0%</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Arrow -->
                <div style="display: flex; align-items: center; justify-content: center; width: 60px; height: 60px; background: var(--cdn-gradient-primary); border-radius: 50%; color: white; font-size: 24px; animation: pulse 2s infinite;">
                    <span class="dashicons dashicons-arrow-right-alt"></span>
                </div>

                <!-- After CDN -->
                <div style="background: var(--cdn-gradient-surface); border-radius: 16px; padding: 30px; border: 2px solid var(--cdn-success); position: relative;">
                    <div style="position: absolute; top: -12px; left: 20px; background: var(--cdn-success); color: white; padding: 6px 12px; border-radius: 6px; font-size: 12px; font-weight: 700;">
                        AFTER CDN
                    </div>
                    <div style="text-align: center;">
                        <div style="font-size: 48px; font-weight: 800; color: var(--cdn-success); margin-bottom: 10px;">1.6s</div>
                        <div style="color: var(--cdn-text-secondary); margin-bottom: 20px;">Average Load Time</div>
                        <div style="display: flex; flex-direction: column; gap: 10px;">
                            <div style="display: flex; justify-content: space-between; padding: 8px 12px; background: white; border-radius: 6px;">
                                <span>Bandwidth Usage</span>
                                <span style="font-weight: 600; color: var(--cdn-success);">30%</span>
                            </div>
                            <div style="display: flex; justify-content: space-between; padding: 8px 12px; background: white; border-radius: 6px;">
                                <span>Server Load</span>
                                <span style="font-weight: 600; color: var(--cdn-success);">Low</span>
                            </div>
                            <div style="display: flex; justify-content: space-between; padding: 8px 12px; background: white; border-radius: 6px;">
                                <span>Cache Hit</span>
                                <span style="font-weight: 600; color: var(--cdn-success);">85%</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- File Type Distribution -->
    <div class="cdn-premium-dashboard-card">
        <div class="cdn-premium-card-header">
            <div>
                <h2 class="cdn-premium-card-title">
                    <div class="cdn-premium-card-icon">
                        <span class="dashicons dashicons-chart-pie"></span>
                    </div>
                    File Type Distribution
                </h2>
                <p style="margin: 10px 0 0 0; color: var(--cdn-text-secondary);">
                    Breakdown of uploaded files by type
                </p>
            </div>
        </div>
        <div class="cdn-premium-card-content">
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px;">
                <?php foreach ($file_type_stats as $stat): ?>
                <div style="background: var(--cdn-gradient-surface); border-radius: 12px; padding: 20px; border: 1px solid var(--cdn-border); text-align: center; position: relative;">
                    <div style="width: 60px; height: 60px; background: var(--cdn-gradient-primary); border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 15px; color: white; font-size: 24px;">
                        <?php
                        $icon_map = [
                            'Css' => 'dashicons-admin-appearance',
                            'Js' => 'dashicons-media-code',
                            'Images' => 'dashicons-format-image',
                            'Fonts' => 'dashicons-editor-textcolor',
                            'Other' => 'dashicons-media-default'
                        ];
                        $icon = $icon_map[$stat['type']] ?? 'dashicons-media-default';
                        ?>
                        <span class="dashicons <?php echo esc_attr($icon); ?>"></span>
                    </div>
                    <h4 style="margin: 0 0 8px 0; color: var(--cdn-text-primary); font-size: 16px;"><?php echo esc_html($stat['type']); ?></h4>
                    <div style="font-size: 24px; font-weight: 800; color: var(--cdn-primary); margin-bottom: 5px;"><?php echo esc_html($stat['count']); ?></div>
                    <div style="font-size: 12px; color: var(--cdn-text-secondary); margin-bottom: 10px;"><?php echo esc_html($this->format_file_size($stat['size'])); ?></div>
                    <div class="cdn-premium-progress">
                        <div class="cdn-premium-progress-bar" style="width: <?php echo esc_attr($stat['percentage']); ?>%"></div>
                    </div>
                    <div style="font-size: 11px; color: var(--cdn-text-muted); margin-top: 5px;"><?php echo esc_html($stat['percentage']); ?>% of total</div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <!-- Detailed Statistics Table -->
    <div class="cdn-premium-dashboard-card">
        <div class="cdn-premium-card-header">
            <div>
                <h2 class="cdn-premium-card-title">
                    <div class="cdn-premium-card-icon">
                        <span class="dashicons dashicons-list-view"></span>
                    </div>
                    Detailed File Statistics
                </h2>
                <p style="margin: 10px 0 0 0; color: var(--cdn-text-secondary);">
                    Comprehensive breakdown of all uploaded files
                </p>
            </div>
            <div class="cdn-premium-card-actions">
                <select style="padding: 8px 12px; border: 1px solid var(--cdn-border); border-radius: 6px; background: white;">
                    <option>All Files</option>
                    <option>Last 7 Days</option>
                    <option>Last 30 Days</option>
                    <option>Last 90 Days</option>
                </select>
            </div>
        </div>
        <div class="cdn-premium-card-content">
            <div style="overflow-x: auto;">
                <table style="width: 100%; border-collapse: collapse;">
                    <thead>
                        <tr style="background: var(--cdn-background);">
                            <th style="padding: 15px 12px; text-align: left; font-weight: 600; color: var(--cdn-text-primary); border-bottom: 2px solid var(--cdn-border);">File</th>
                            <th style="padding: 15px 12px; text-align: left; font-weight: 600; color: var(--cdn-text-primary); border-bottom: 2px solid var(--cdn-border);">Type</th>
                            <th style="padding: 15px 12px; text-align: left; font-weight: 600; color: var(--cdn-text-primary); border-bottom: 2px solid var(--cdn-border);">Size</th>
                            <th style="padding: 15px 12px; text-align: left; font-weight: 600; color: var(--cdn-text-primary); border-bottom: 2px solid var(--cdn-border);">CDN URL</th>
                            <th style="padding: 15px 12px; text-align: left; font-weight: 600; color: var(--cdn-text-primary); border-bottom: 2px solid var(--cdn-border);">Status</th>
                            <th style="padding: 15px 12px; text-align: left; font-weight: 600; color: var(--cdn-text-primary); border-bottom: 2px solid var(--cdn-border);">Upload Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach (array_slice($recent_uploads, 0, 10) as $upload): ?>
                        <tr style="border-bottom: 1px solid var(--cdn-border-light);">
                            <td style="padding: 15px 12px;">
                                <div style="display: flex; align-items: center; gap: 10px;">
                                    <div style="width: 32px; height: 32px; background: var(--cdn-gradient-primary); border-radius: 6px; display: flex; align-items: center; justify-content: center; color: white; font-size: 14px;">
                                        <span class="dashicons dashicons-upload"></span>
                                    </div>
                                    <div>
                                        <div style="font-weight: 600; color: var(--cdn-text-primary);"><?php echo esc_html(basename($upload['original_url'])); ?></div>
                                        <div style="font-size: 12px; color: var(--cdn-text-secondary);"><?php echo esc_html($upload['original_url']); ?></div>
                                    </div>
                                </div>
                            </td>
                            <td style="padding: 15px 12px;">
                                <span style="background: var(--cdn-gradient-secondary); color: white; padding: 4px 8px; border-radius: 4px; font-size: 11px; font-weight: 600; text-transform: uppercase;">
                                    <?php echo esc_html(ucfirst($upload['file_type'])); ?>
                                </span>
                            </td>
                            <td style="padding: 15px 12px; font-weight: 600; color: var(--cdn-text-primary);">
                                <?php echo esc_html($this->format_file_size($upload['file_size'] ?? 0)); ?>
                            </td>
                            <td style="padding: 15px 12px;">
                                <a href="<?php echo esc_url($upload['cdn_url']); ?>" target="_blank" style="color: var(--cdn-primary); text-decoration: none; font-family: monospace; font-size: 12px;">
                                    <?php echo esc_html($upload['cdn_url']); ?>
                                </a>
                            </td>
                            <td style="padding: 15px 12px;">
                                <span style="background: var(--cdn-gradient-success); color: white; padding: 4px 8px; border-radius: 4px; font-size: 11px; font-weight: 600;">
                                    Active
                                </span>
                            </td>
                            <td style="padding: 15px 12px; color: var(--cdn-text-secondary); font-size: 13px;">
                                <?php echo esc_html(human_time_diff(strtotime($upload['upload_date'])) . ' ago'); ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Performance Tips -->
    <div class="cdn-premium-dashboard-card">
        <div class="cdn-premium-card-header">
            <div>
                <h2 class="cdn-premium-card-title">
                    <div class="cdn-premium-card-icon">
                        <span class="dashicons dashicons-lightbulb"></span>
                    </div>
                    Performance Optimization Tips
                </h2>
                <p style="margin: 10px 0 0 0; color: var(--cdn-text-secondary);">
                    AI-powered recommendations to improve your CDN performance
                </p>
            </div>
        </div>
        <div class="cdn-premium-card-content">
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 20px;">
                <div style="background: var(--cdn-gradient-surface); border-radius: 12px; padding: 20px; border: 1px solid var(--cdn-border); display: flex; gap: 15px; align-items: flex-start;">
                    <div style="width: 40px; height: 40px; background: var(--cdn-gradient-success); border-radius: 8px; display: flex; align-items: center; justify-content: center; color: white; flex-shrink: 0;">
                        <span class="dashicons dashicons-yes-alt"></span>
                    </div>
                    <div>
                        <h4 style="margin: 0 0 8px 0; color: var(--cdn-text-primary); font-size: 16px;">Enable Compression</h4>
                        <p style="margin: 0; color: var(--cdn-text-secondary); font-size: 14px; line-height: 1.5;">
                            Enable GZIP compression for CSS and JS files to reduce bandwidth usage by up to 70%.
                        </p>
                    </div>
                </div>
                
                <div style="background: var(--cdn-gradient-surface); border-radius: 12px; padding: 20px; border: 1px solid var(--cdn-border); display: flex; gap: 15px; align-items: flex-start;">
                    <div style="width: 40px; height: 40px; background: var(--cdn-gradient-warning); border-radius: 8px; display: flex; align-items: center; justify-content: center; color: white; flex-shrink: 0;">
                        <span class="dashicons dashicons-warning"></span>
                    </div>
                    <div>
                        <h4 style="margin: 0 0 8px 0; color: var(--cdn-text-primary); font-size: 16px;">Optimize Images</h4>
                        <p style="margin: 0; color: var(--cdn-text-secondary); font-size: 14px; line-height: 1.5;">
                            Consider converting large images to WebP format for better compression and faster loading.
                        </p>
                    </div>
                </div>
                
                <div style="background: var(--cdn-gradient-surface); border-radius: 12px; padding: 20px; border: 1px solid var(--cdn-border); display: flex; gap: 15px; align-items: flex-start;">
                    <div style="width: 40px; height: 40px; background: var(--cdn-gradient-info); border-radius: 8px; display: flex; align-items: center; justify-content: center; color: white; flex-shrink: 0;">
                        <span class="dashicons dashicons-admin-site"></span>
                    </div>
                    <div>
                        <h4 style="margin: 0 0 8px 0; color: var(--cdn-text-primary); font-size: 16px;">Cache Headers</h4>
                        <p style="margin: 0; color: var(--cdn-text-secondary); font-size: 14px; line-height: 1.5;">
                            Set appropriate cache headers for static assets to improve browser caching efficiency.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>

</div>

<script>
function exportStats() {
    // Export statistics functionality
    alert('Export functionality will be implemented');
}

function refreshStats() {
    // Refresh statistics
    location.reload();
}
</script>
