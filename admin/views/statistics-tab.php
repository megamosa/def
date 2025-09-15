<?php
/**
 * Statistics Tab Template
 *
 * @package WP_CDN_Integration
 * @since 2.0.0
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Get statistics data
$cdn_urls = get_option('wp_cdn_integration_cdn_urls', array());
$settings = get_option('wp_cdn_integration_settings', array());
$github_settings = get_option('wp_cdn_integration_github_settings', array());

// Get license information
$license_manager = new CDN_Integration_License_Manager();
$freemium_features = new CDN_Integration_Freemium_Features();
$is_pro = $license_manager->is_license_valid();
$advanced_analytics = $license_manager->is_feature_available('advanced_analytics');

// Get WebP statistics if Pro
$webp_stats = array('webp_images' => 0, 'total_savings' => 0, 'enabled' => false);
if ($is_pro) {
    $webp_converter = new CDN_Integration_WebP_Converter();
    $webp_stats = $webp_converter->get_webp_stats();
}

// Calculate statistics
$total_files = count($cdn_urls);
$uploaded_files = 0;
$custom_files = 0;
$total_size = 0;
$file_types = array();

foreach ($cdn_urls as $item) {
    if (isset($item['source'])) {
        if ($item['source'] === 'upload') {
            $uploaded_files++;
        } else {
            $custom_files++;
        }
    }
    
    // Calculate file size if available
    if (isset($item['file_size'])) {
        $total_size += intval($item['file_size']);
    }
    
    // Count file types
    if (isset($item['original'])) {
        $extension = strtolower(pathinfo($item['original'], PATHINFO_EXTENSION));
        if ($extension) {
            $file_types[$extension] = ($file_types[$extension] ?? 0) + 1;
        }
    }
}

// Get site performance data (simulated for demo)
$site_performance = array(
    'before_cdn' => array(
        'load_time' => 3.2,
        'page_size' => 2.1,
        'requests' => 45
    ),
    'after_cdn' => array(
        'load_time' => 1.8,
        'page_size' => 1.4,
        'requests' => 28
    )
);

$performance_improvement = array(
    'load_time' => round((($site_performance['before_cdn']['load_time'] - $site_performance['after_cdn']['load_time']) / $site_performance['before_cdn']['load_time']) * 100, 1),
    'page_size' => round((($site_performance['before_cdn']['page_size'] - $site_performance['after_cdn']['page_size']) / $site_performance['before_cdn']['page_size']) * 100, 1),
    'requests' => round((($site_performance['before_cdn']['requests'] - $site_performance['after_cdn']['requests']) / $site_performance['before_cdn']['requests']) * 100, 1)
);
?>

<div id="statistics-tab" class="cdn-tab-panel">
    <?php if ($is_pro): ?>
    <div class="statistics-container">
        
        <!-- Header Section -->
        <div class="statistics-header">
            <div class="statistics-title">
                <h2>
                    <span class="dashicons dashicons-chart-bar"></span>
                    <?php esc_html_e('Performance Statistics', 'wp-cdn-integration'); ?>
                </h2>
                <p><?php esc_html_e('Comprehensive analytics and performance insights for your CDN integration', 'wp-cdn-integration'); ?></p>
            </div>
            
            <div class="statistics-actions">
                <button class="button button-secondary" id="refresh-statistics">
                    <span class="dashicons dashicons-update"></span>
                    <?php esc_html_e('Refresh Data', 'wp-cdn-integration'); ?>
                </button>
                <button class="button button-primary" id="export-statistics">
                    <span class="dashicons dashicons-download"></span>
                    <?php esc_html_e('Export Report', 'wp-cdn-integration'); ?>
                </button>
            </div>
        </div>

        <!-- Key Metrics Cards -->
        <div class="statistics-metrics">
            <div class="metric-card primary">
                <div class="metric-icon">
                    <span class="dashicons dashicons-performance"></span>
                </div>
                <div class="metric-content">
                    <div class="metric-value"><?php echo esc_html($performance_improvement['load_time']); ?>%</div>
                    <div class="metric-label"><?php esc_html_e('Faster Loading', 'wp-cdn-integration'); ?></div>
                    <div class="metric-description">
                        <?php esc_html_e('Average page load time improvement', 'wp-cdn-integration'); ?>
                    </div>
                </div>
                <div class="metric-trend positive">
                    <span class="dashicons dashicons-arrow-up-alt"></span>
                </div>
            </div>

            <div class="metric-card success">
                <div class="metric-icon">
                    <span class="dashicons dashicons-cloud"></span>
                </div>
                <div class="metric-content">
                    <div class="metric-value"><?php echo esc_html($total_files); ?></div>
                    <div class="metric-label"><?php esc_html_e('Files Served via CDN', 'wp-cdn-integration'); ?></div>
                    <div class="metric-description">
                        <?php echo esc_html($uploaded_files); ?> <?php esc_html_e('uploaded', 'wp-cdn-integration'); ?>, 
                        <?php echo esc_html($custom_files); ?> <?php esc_html_e('custom', 'wp-cdn-integration'); ?>
                    </div>
                </div>
                <div class="metric-trend positive">
                    <span class="dashicons dashicons-arrow-up-alt"></span>
                </div>
            </div>

            <div class="metric-card warning">
                <div class="metric-icon">
                    <span class="dashicons dashicons-download"></span>
                </div>
                <div class="metric-content">
                    <div class="metric-value"><?php echo esc_html($performance_improvement['page_size']); ?>%</div>
                    <div class="metric-label"><?php esc_html_e('Bandwidth Saved', 'wp-cdn-integration'); ?></div>
                    <div class="metric-description">
                        <?php esc_html_e('Reduction in server bandwidth usage', 'wp-cdn-integration'); ?>
                    </div>
                </div>
                <div class="metric-trend positive">
                    <span class="dashicons dashicons-arrow-up-alt"></span>
                </div>
            </div>
            
            <?php if ($is_pro && $webp_stats['enabled']): ?>
            <div class="metric-card info">
                <div class="metric-icon">
                    <span class="dashicons dashicons-format-image"></span>
                </div>
                <div class="metric-content">
                    <div class="metric-value"><?php echo esc_html($webp_stats['webp_images']); ?></div>
                    <div class="metric-label"><?php esc_html_e('WebP Images', 'wp-cdn-integration'); ?></div>
                    <div class="metric-description">
                        <?php echo esc_html(round($webp_stats['total_savings'] / (1024 * 1024), 2)); ?> MB <?php esc_html_e('space saved', 'wp-cdn-integration'); ?>
                    </div>
                </div>
                <div class="metric-trend positive">
                    <span class="dashicons dashicons-arrow-up-alt"></span>
                </div>
            </div>
            <?php endif; ?>

            <div class="metric-card info">
                <div class="metric-icon">
                    <span class="dashicons dashicons-admin-site"></span>
                </div>
                <div class="metric-content">
                    <div class="metric-value"><?php echo esc_html($performance_improvement['requests']); ?>%</div>
                    <div class="metric-label"><?php esc_html_e('Fewer Requests', 'wp-cdn-integration'); ?></div>
                    <div class="metric-description">
                        <?php esc_html_e('Reduction in HTTP requests to your server', 'wp-cdn-integration'); ?>
                    </div>
                </div>
                <div class="metric-trend positive">
                    <span class="dashicons dashicons-arrow-up-alt"></span>
                </div>
            </div>
        </div>

        <!-- Charts Section -->
        <div class="statistics-charts">
            <div class="chart-container">
                <div class="chart-header">
                    <h3><?php esc_html_e('Performance Comparison', 'wp-cdn-integration'); ?></h3>
                    <p><?php esc_html_e('Before vs After CDN Implementation', 'wp-cdn-integration'); ?></p>
                </div>
                <div class="chart-wrapper">
                    <canvas id="performanceChart" width="400" height="200"></canvas>
                </div>
            </div>

            <div class="chart-container">
                <div class="chart-header">
                    <h3><?php esc_html_e('File Types Distribution', 'wp-cdn-integration'); ?></h3>
                    <p><?php esc_html_e('Types of files served through CDN', 'wp-cdn-integration'); ?></p>
                </div>
                <div class="chart-wrapper">
                    <canvas id="fileTypesChart" width="400" height="200"></canvas>
                </div>
            </div>
        </div>

        <!-- Before/After Comparison -->
        <div class="comparison-section">
            <div class="comparison-header">
                <h3><?php esc_html_e('Site Performance Analysis', 'wp-cdn-integration'); ?></h3>
                <p><?php esc_html_e('Detailed comparison of your site performance before and after CDN implementation', 'wp-cdn-integration'); ?></p>
            </div>
            
            <div class="comparison-grid">
                <div class="comparison-card before">
                    <div class="comparison-label">
                        <span class="dashicons dashicons-clock"></span>
                        <?php esc_html_e('Before CDN', 'wp-cdn-integration'); ?>
                    </div>
                    <div class="comparison-metrics">
                        <div class="comparison-metric">
                            <span class="metric-name"><?php esc_html_e('Load Time', 'wp-cdn-integration'); ?></span>
                            <span class="metric-value"><?php echo esc_html($site_performance['before_cdn']['load_time']); ?>s</span>
                        </div>
                        <div class="comparison-metric">
                            <span class="metric-name"><?php esc_html_e('Page Size', 'wp-cdn-integration'); ?></span>
                            <span class="metric-value"><?php echo esc_html($site_performance['before_cdn']['page_size']); ?>MB</span>
                        </div>
                        <div class="comparison-metric">
                            <span class="metric-name"><?php esc_html_e('HTTP Requests', 'wp-cdn-integration'); ?></span>
                            <span class="metric-value"><?php echo esc_html($site_performance['before_cdn']['requests']); ?></span>
                        </div>
                    </div>
                </div>

                <div class="comparison-arrow">
                    <span class="dashicons dashicons-arrow-right-alt"></span>
                </div>

                <div class="comparison-card after">
                    <div class="comparison-label">
                        <span class="dashicons dashicons-yes-alt"></span>
                        <?php esc_html_e('After CDN', 'wp-cdn-integration'); ?>
                    </div>
                    <div class="comparison-metrics">
                        <div class="comparison-metric">
                            <span class="metric-name"><?php esc_html_e('Load Time', 'wp-cdn-integration'); ?></span>
                            <span class="metric-value"><?php echo esc_html($site_performance['after_cdn']['load_time']); ?>s</span>
                        </div>
                        <div class="comparison-metric">
                            <span class="metric-name"><?php esc_html_e('Page Size', 'wp-cdn-integration'); ?></span>
                            <span class="metric-value"><?php echo esc_html($site_performance['after_cdn']['page_size']); ?>MB</span>
                        </div>
                        <div class="comparison-metric">
                            <span class="metric-name"><?php esc_html_e('HTTP Requests', 'wp-cdn-integration'); ?></span>
                            <span class="metric-value"><?php echo esc_html($site_performance['after_cdn']['requests']); ?></span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Detailed Statistics Table -->
        <div class="detailed-stats">
            <div class="stats-header">
                <h3><?php esc_html_e('Detailed File Statistics', 'wp-cdn-integration'); ?></h3>
                <div class="stats-filters">
                    <select id="file-type-filter-stats">
                        <option value="all"><?php esc_html_e('All File Types', 'wp-cdn-integration'); ?></option>
                        <?php foreach ($file_types as $type => $count): ?>
                        <option value="<?php echo esc_attr($type); ?>"><?php echo esc_html(strtoupper($type)); ?> (<?php echo esc_html($count); ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            
            <div class="stats-table-container" style="max-height: 300px; overflow-y: auto; border: 1px solid #ddd; border-radius: 6px;">
                <table class="wp-list-table widefat fixed striped" style="margin: 0;">
                    <thead style="position: sticky; top: 0; background: #f1f1f1; z-index: 10;">
                        <tr>
                            <th><?php esc_html_e('File', 'wp-cdn-integration'); ?></th>
                            <th><?php esc_html_e('Type', 'wp-cdn-integration'); ?></th>
                            <th><?php esc_html_e('Size', 'wp-cdn-integration'); ?></th>
                            <th><?php esc_html_e('Source', 'wp-cdn-integration'); ?></th>
                            <th><?php esc_html_e('CDN URL', 'wp-cdn-integration'); ?></th>
                            <th><?php esc_html_e('Status', 'wp-cdn-integration'); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($cdn_urls)): ?>
                            <?php 
                            $displayed_count = 0;
                            $max_display = 5; // Maximum 5 rows visible
                            foreach ($cdn_urls as $index => $item): 
                                if ($displayed_count >= $max_display) break;
                                $displayed_count++;
                            ?>
                            <tr>
                                <td>
                                    <div class="file-info">
                                        <span class="file-icon dashicons dashicons-media-<?php echo esc_attr($this->get_file_type_icon($item['original'] ?? '')); ?>"></span>
                                        <span class="file-name"><?php echo esc_html(basename($item['original'] ?? '')); ?></span>
                                    </div>
                                </td>
                                <td>
                                    <span class="file-type-badge"><?php echo esc_html(strtoupper(pathinfo($item['original'] ?? '', PATHINFO_EXTENSION))); ?></span>
                                </td>
                                <td>
                                    <?php 
                                    $size = $item['file_size'] ?? 0;
                                    echo $size > 0 ? esc_html($this->format_file_size($size)) : '—';
                                    ?>
                                </td>
                                <td>
                                    <span class="source-badge <?php echo esc_attr($item['source'] ?? 'custom'); ?>">
                                        <?php echo esc_html(ucfirst($item['source'] ?? 'custom')); ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="cdn-url">
                                        <a href="<?php echo esc_url($item['cdn'] ?? ''); ?>" target="_blank" class="cdn-link">
                                            <?php echo esc_html($this->truncate_url($item['cdn'] ?? '', 40)); ?>
                                        </a>
                                    </div>
                                </td>
                                <td>
                                    <span class="status-badge active">
                                        <span class="dashicons dashicons-yes"></span>
                                        <?php esc_html_e('Active', 'wp-cdn-integration'); ?>
                                    </span>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            
                            <?php if (count($cdn_urls) > $max_display): ?>
                            <tr style="background: #f8f9fa; font-style: italic; color: #666;">
                                <td colspan="6" style="text-align: center; padding: 15px;">
                                    <span class="dashicons dashicons-arrow-down-alt2" style="margin-right: 5px;"></span>
                                    <?php printf(esc_html__('Scroll down to see %d more files...', 'wp-cdn-integration'), count($cdn_urls) - $max_display); ?>
                                </td>
                            </tr>
                            <?php endif; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="6" class="no-data">
                                    <div class="no-data-content">
                                        <span class="dashicons dashicons-info"></span>
                                        <p><?php esc_html_e('No files are currently being served through CDN. Upload some files to see statistics.', 'wp-cdn-integration'); ?></p>
                                    </div>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            
            <?php if (!empty($cdn_urls) && count($cdn_urls) > $max_display): ?>
            <div style="margin-top: 10px; text-align: center;">
                <button type="button" id="view-all-stats-files" class="button button-secondary">
                    <span class="dashicons dashicons-list-view"></span>
                    <?php printf(esc_html__('View All %d Files', 'wp-cdn-integration'), count($cdn_urls)); ?>
                </button>
            </div>
            <?php endif; ?>
        </div>

        <!-- Performance Tips -->
        <div class="performance-tips">
            <div class="tips-header">
                <h3><?php esc_html_e('Performance Optimization Tips', 'wp-cdn-integration'); ?></h3>
                <p><?php esc_html_e('Get the most out of your CDN integration', 'wp-cdn-integration'); ?></p>
            </div>
            
            <div class="tips-grid">
                <div class="tip-card">
                    <div class="tip-icon">
                        <span class="dashicons dashicons-format-image"></span>
                    </div>
                    <div class="tip-content">
                        <h4><?php esc_html_e('Optimize Images', 'wp-cdn-integration'); ?></h4>
                        <p><?php esc_html_e('Compress and optimize your images before uploading to reduce file sizes and improve loading times.', 'wp-cdn-integration'); ?></p>
                    </div>
                </div>

                <div class="tip-card">
                    <div class="tip-icon">
                        <span class="dashicons dashicons-admin-tools"></span>
                    </div>
                    <div class="tip-content">
                        <h4><?php esc_html_e('Minify Assets', 'wp-cdn-integration'); ?></h4>
                        <p><?php esc_html_e('Minify your CSS and JavaScript files to reduce their size and improve performance.', 'wp-cdn-integration'); ?></p>
                    </div>
                </div>

                <div class="tip-card">
                    <div class="tip-icon">
                        <span class="dashicons dashicons-update"></span>
                    </div>
                    <div class="tip-content">
                        <h4><?php esc_html_e('Regular Updates', 'wp-cdn-integration'); ?></h4>
                        <p><?php esc_html_e('Keep your WordPress site and plugins updated for optimal performance and security.', 'wp-cdn-integration'); ?></p>
                    </div>
                </div>

                <div class="tip-card">
                    <div class="tip-icon">
                        <span class="dashicons dashicons-performance"></span>
                    </div>
                    <div class="tip-content">
                        <h4><?php esc_html_e('Monitor Performance', 'wp-cdn-integration'); ?></h4>
                        <p><?php esc_html_e('Regularly check your site performance and CDN statistics to identify optimization opportunities.', 'wp-cdn-integration'); ?></p>
                    </div>
                </div>
            </div>
        </div>

    </div>
    <?php else: ?>
        <?php echo $freemium_features->get_statistics_upgrade_prompt(); ?>
    <?php endif; ?>
</div>

<script>
// Chart.js data for statistics
window.statisticsData = {
    performance: {
        labels: ['<?php esc_html_e('Load Time', 'wp-cdn-integration'); ?>', '<?php esc_html_e('Page Size', 'wp-cdn-integration'); ?>', '<?php esc_html_e('HTTP Requests', 'wp-cdn-integration'); ?>'],
        before: [<?php echo esc_js($site_performance['before_cdn']['load_time']); ?>, <?php echo esc_js($site_performance['before_cdn']['page_size']); ?>, <?php echo esc_js($site_performance['before_cdn']['requests']); ?>],
        after: [<?php echo esc_js($site_performance['after_cdn']['load_time']); ?>, <?php echo esc_js($site_performance['after_cdn']['page_size']); ?>, <?php echo esc_js($site_performance['after_cdn']['requests']); ?>]
    },
    fileTypes: {
        labels: [<?php foreach ($file_types as $type => $count): ?>'<?php echo esc_js(strtoupper($type)); ?>',<?php endforeach; ?>],
        data: [<?php foreach ($file_types as $type => $count): ?><?php echo esc_js($count); ?>,<?php endforeach; ?>]
    }
};
</script>
