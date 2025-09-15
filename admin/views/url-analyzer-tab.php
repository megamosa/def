<?php
/**
 * URL Analyzer Tab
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
$github_configured = (!empty($options['github_username']) && 
                     !empty($options['github_repository']) && 
                     !empty($options['github_token']));

// Get license information
$license_manager = new CDN_Integration_License_Manager();
$license_info = $license_manager->get_license_info();
$is_pro = $license_manager->is_license_valid();
$css_limit = $license_manager->get_file_limit('css');
$js_limit = $license_manager->get_file_limit('js');
$image_limit = $license_manager->get_file_limit('image');
?>

<div class="cdn-tab-panel" id="analyzer-tab">
    <div class="dashboard-card">
        <div class="card-header">
            <h2>
                <span class="dashicons dashicons-search"></span>
                <?php esc_html_e('URL Analyzer', 'wp-cdn-integration'); ?>
            </h2>
        </div>
        <div class="card-content">
            <p><?php esc_html_e('Analyze your website URLs and identify files that can be served via CDN.', 'wp-cdn-integration'); ?></p>
            
            
            <?php if (!$github_configured): ?>
            <div class="cdn-status-card error">
                <div class="cdn-status-header">
                    <div class="cdn-status-icon">
                        <span class="dashicons dashicons-warning"></span>
                    </div>
                    <div>
                        <h3><?php esc_html_e('GitHub Not Configured', 'wp-cdn-integration'); ?></h3>
                        <p><?php esc_html_e('Please configure GitHub settings first to use the URL Analyzer.', 'wp-cdn-integration'); ?></p>
                    </div>
                </div>
            </div>
            
            <div class="quick-actions">
                <button type="button" class="cdn-button cdn-button-primary cdn-tab-link" data-tab="github">
                    <span class="dashicons dashicons-admin-settings"></span>
                    <?php esc_html_e('Configure GitHub', 'wp-cdn-integration'); ?>
                </button>
            </div>
            <?php else: ?>
            
            <!-- Analysis Options -->
            <div class="analyzer-options">
                <h3><?php esc_html_e('Analysis Options', 'wp-cdn-integration'); ?></h3>
                
                <div class="cdn-three-columns">
                    <div class="cdn-column">
                        <h4><?php esc_html_e('Analyze Current Site', 'wp-cdn-integration'); ?></h4>
                        <p><?php esc_html_e('Automatically analyze your current website for CDN opportunities.', 'wp-cdn-integration'); ?></p>
                        
                        <!-- Show All Files Option -->
                        <div class="show-all-files-option" style="margin-bottom: 15px;">
                            <label>
                                <input type="checkbox" id="show-all-files" />
                                <?php esc_html_e('Show all files (including already uploaded)', 'wp-cdn-integration'); ?>
                            </label>
                            <p class="description" style="font-size: 12px; color: #666; margin: 5px 0 0 0;">
                                <?php esc_html_e('By default, already uploaded files are hidden to avoid duplicates.', 'wp-cdn-integration'); ?>
                            </p>
                        </div>
                        
                        <button type="button" class="cdn-button cdn-button-primary" id="analyze-current-site">
                            <span class="dashicons dashicons-admin-site"></span>
                            <?php esc_html_e('Analyze Site', 'wp-cdn-integration'); ?>
                        </button>
                    </div>
                    
                    <div class="cdn-column">
                        <h4><?php esc_html_e('Custom URLs', 'wp-cdn-integration'); ?></h4>
                        <p><?php esc_html_e('Enter specific URLs to analyze for CDN optimization.', 'wp-cdn-integration'); ?></p>
                        <button type="button" class="cdn-button cdn-button-secondary" id="analyze-custom-urls">
                            <span class="dashicons dashicons-admin-links"></span>
                            <?php esc_html_e('Custom Analysis', 'wp-cdn-integration'); ?>
                        </button>
                    </div>
                    
                    <div class="cdn-column">
                        <h4><?php esc_html_e('File Type Filter', 'wp-cdn-integration'); ?></h4>
                        <p><?php esc_html_e('Filter analysis by specific file types.', 'wp-cdn-integration'); ?></p>
                        <select id="file-type-filter" class="regular-text">
                            <option value="all"><?php esc_html_e('All Types', 'wp-cdn-integration'); ?></option>
                            <option value="css"><?php esc_html_e('CSS Files', 'wp-cdn-integration'); ?></option>
                            <option value="js"><?php esc_html_e('JavaScript Files', 'wp-cdn-integration'); ?></option>
                            <option value="images"><?php esc_html_e('Images', 'wp-cdn-integration'); ?></option>
                            <option value="fonts"><?php esc_html_e('Fonts', 'wp-cdn-integration'); ?></option>
                        </select>
                    </div>
                </div>
            </div>
            
            <!-- Analysis Progress -->
            <div id="analysis-progress" class="analysis-progress" style="display: none;">
                <div class="progress-header">
                    <h3><?php esc_html_e('Analysis in Progress', 'wp-cdn-integration'); ?></h3>
                    <div class="progress-percentage">0%</div>
                </div>
                <div class="progress-bar-container">
                    <div class="progress-bar" style="width: 0%;"></div>
                </div>
                <div class="progress-status"><?php esc_html_e('Starting analysis...', 'wp-cdn-integration'); ?></div>
            </div>
            
            <!-- Analysis Results -->
            <div id="analysis-results" class="analysis-results" style="display: none;">
                <div class="results-header">
                    <h3><?php esc_html_e('Analysis Results', 'wp-cdn-integration'); ?></h3>
                    <div class="results-summary">
                        <span id="total-urls">0</span> <?php esc_html_e('URLs found', 'wp-cdn-integration'); ?> | 
                        <span id="cdn-ready">0</span> <?php esc_html_e('CDN ready', 'wp-cdn-integration'); ?>
                    </div>
                </div>
                
                <div class="results-filters">
                    <label for="results-filter"><?php esc_html_e('Filter results:', 'wp-cdn-integration'); ?></label>
                    <select id="results-filter">
                        <option value="all"><?php esc_html_e('All Results', 'wp-cdn-integration'); ?></option>
                        <option value="cdn-ready"><?php esc_html_e('CDN Ready Only', 'wp-cdn-integration'); ?></option>
                        <option value="needs-upload"><?php esc_html_e('Needs Upload', 'wp-cdn-integration'); ?></option>
                    </select>
                </div>
                
                <div class="results-actions">
                    <button type="button" class="cdn-button cdn-button-primary" id="select-all-results">
                        <span class="dashicons dashicons-yes"></span>
                        <?php esc_html_e('Select All', 'wp-cdn-integration'); ?>
                    </button>
                    <button type="button" class="cdn-button cdn-button-secondary" id="add-selected-to-custom">
                        <span class="dashicons dashicons-plus"></span>
                        <?php esc_html_e('Add to Custom URLs', 'wp-cdn-integration'); ?>
                    </button>
                    <button type="button" class="cdn-button cdn-button-success" id="upload-selected-files">
                        <span class="dashicons dashicons-upload"></span>
                        <?php esc_html_e('Upload to GitHub', 'wp-cdn-integration'); ?>
                    </button>
                </div>
                
                <div id="results-list" class="results-list">
                    <!-- Results will be populated here -->
                </div>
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
            
            <?php endif; ?>
        </div>
    </div>
    
    <!-- URLs to Serve via CDN -->
    <div class="dashboard-card">
        <div class="card-header">
            <h2>
                <span class="dashicons dashicons-cloud"></span>
                <?php esc_html_e('URLs to Serve via CDN', 'wp-cdn-integration'); ?>
            </h2>
        </div>
        <div class="card-content">
            <p><?php esc_html_e('These URLs are automatically served via CDN. Files uploaded to GitHub are automatically added here and replaced on the frontend.', 'wp-cdn-integration'); ?></p>
            
            <?php
            // Get CDN URLs
            $cdn_urls = get_option('wp_cdn_integration_cdn_urls', array());
            $uploaded_count = 0;
            $custom_count = 0;
            
            foreach ($cdn_urls as $url_item) {
                if (isset($url_item['source']) && $url_item['source'] === 'upload') {
                    $uploaded_count++;
                } else {
                    $custom_count++;
                }
            }
            ?>
            
            <div class="cdn-urls-summary" style="margin-bottom: 20px;">
                <div class="cdn-three-columns">
                    <div class="cdn-column">
                        <div class="stat-card">
                            <div class="stat-number"><?php echo count($cdn_urls); ?></div>
                            <div class="stat-label">Total URLs</div>
                        </div>
                    </div>
                    <div class="cdn-column">
                        <div class="stat-card">
                            <div class="stat-number"><?php echo $uploaded_count; ?></div>
                            <div class="stat-label">Uploaded Files</div>
                        </div>
                    </div>
                    <div class="cdn-column">
                        <div class="stat-card">
                            <div class="stat-number"><?php echo $custom_count; ?></div>
                            <div class="stat-label">Custom URLs</div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="cdn-urls-list">
                <?php if (empty($cdn_urls)): ?>
                    <div class="no-urls" style="text-align: center; padding: 40px; color: #666; background: #f8f9fa; border-radius: 6px; border: 2px dashed #ddd;">
                        <span class="dashicons dashicons-cloud" style="font-size: 48px; color: #ccc; margin-bottom: 15px; display: block;"></span>
                        <h4><?php esc_html_e('No URLs configured yet', 'wp-cdn-integration'); ?></h4>
                        <p><?php esc_html_e('Upload files to GitHub or add custom URLs to get started.', 'wp-cdn-integration'); ?></p>
                    </div>
                <?php else: ?>
                    <div class="cdn-urls-table-container" style="max-height: 300px; overflow-y: auto; border: 1px solid #ddd; border-radius: 6px;">
                        <div class="cdn-urls-table">
                            <table class="wp-list-table widefat fixed striped" style="margin: 0;">
                                <thead style="position: sticky; top: 0; background: #f1f1f1; z-index: 10;">
                                    <tr>
                                        <th><?php esc_html_e('Original URL', 'wp-cdn-integration'); ?></th>
                                        <th><?php esc_html_e('CDN URL', 'wp-cdn-integration'); ?></th>
                                        <th><?php esc_html_e('Source', 'wp-cdn-integration'); ?></th>
                                        <th><?php esc_html_e('Added', 'wp-cdn-integration'); ?></th>
                                        <th><?php esc_html_e('Actions', 'wp-cdn-integration'); ?></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php 
                                    $displayed_count = 0;
                                    $max_display = 5; // Maximum 5 rows visible
                                    foreach ($cdn_urls as $index => $url_item): 
                                        if ($displayed_count >= $max_display) break;
                                        $displayed_count++;
                                    ?>
                                    <tr>
                                        <td>
                                            <code style="word-break: break-all; max-width: 200px; display: inline-block;"><?php echo esc_html($url_item['original']); ?></code>
                                        </td>
                                        <td>
                                            <code style="word-break: break-all; max-width: 200px; display: inline-block;"><?php echo esc_html($url_item['cdn']); ?></code>
                                        </td>
                                        <td>
                                            <span class="source-badge <?php echo esc_attr($url_item['source'] ?? 'custom'); ?>">
                                                <?php echo esc_html(ucfirst($url_item['source'] ?? 'custom')); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php echo esc_html(isset($url_item['added']) ? date('M j, Y', strtotime($url_item['added'])) : 'N/A'); ?>
                                        </td>
                                        <td>
                                            <button type="button" class="button button-small remove-cdn-url" data-index="<?php echo $index; ?>">
                                                <?php esc_html_e('Remove', 'wp-cdn-integration'); ?>
                                            </button>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                    
                                    <?php if (count($cdn_urls) > $max_display): ?>
                                    <tr style="background: #f8f9fa; font-style: italic; color: #666;">
                                        <td colspan="5" style="text-align: center; padding: 15px;">
                                            <span class="dashicons dashicons-arrow-down-alt2" style="margin-right: 5px;"></span>
                                            <?php printf(esc_html__('Scroll down to see %d more URLs...', 'wp-cdn-integration'), count($cdn_urls) - $max_display); ?>
                                        </td>
                                    </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    
                    <?php if (count($cdn_urls) > $max_display): ?>
                    <div style="margin-top: 10px; text-align: center;">
                        <button type="button" id="view-all-cdn-urls" class="button button-secondary">
                            <span class="dashicons dashicons-list-view"></span>
                            <?php printf(esc_html__('View All %d URLs', 'wp-cdn-integration'), count($cdn_urls)); ?>
                        </button>
                    </div>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <!-- Analysis Tips -->
    <div class="dashboard-card">
        <div class="card-header">
            <h2>
                <span class="dashicons dashicons-lightbulb"></span>
                <?php esc_html_e('Analysis Tips', 'wp-cdn-integration'); ?>
            </h2>
        </div>
        <div class="card-content">
            <div class="cdn-three-columns">
                <div class="cdn-column">
                    <h4><?php esc_html_e('Best Practices', 'wp-cdn-integration'); ?></h4>
                    <ul>
                        <li><?php esc_html_e('Start with CSS and JavaScript files', 'wp-cdn-integration'); ?></li>
                        <li><?php esc_html_e('Include images and fonts for better performance', 'wp-cdn-integration'); ?></li>
                        <li><?php esc_html_e('Test after uploading to ensure everything works', 'wp-cdn-integration'); ?></li>
                    </ul>
                </div>
                
                <div class="cdn-column">
                    <h4><?php esc_html_e('File Types', 'wp-cdn-integration'); ?></h4>
                    <ul>
                        <li><?php esc_html_e('CSS: .css files', 'wp-cdn-integration'); ?></li>
                        <li><?php esc_html_e('JavaScript: .js files', 'wp-cdn-integration'); ?></li>
                        <li><?php esc_html_e('Images: .jpg, .png, .gif, .webp', 'wp-cdn-integration'); ?></li>
                        <li><?php esc_html_e('Fonts: .woff, .woff2, .ttf', 'wp-cdn-integration'); ?></li>
                    </ul>
                </div>
                
                <div class="cdn-column">
                    <h4><?php esc_html_e('Troubleshooting', 'wp-cdn-integration'); ?></h4>
                    <ul>
                        <li><?php esc_html_e('Check GitHub connection if upload fails', 'wp-cdn-integration'); ?></li>
                        <li><?php esc_html_e('Verify file permissions and paths', 'wp-cdn-integration'); ?></li>
                        <li><?php esc_html_e('Check debug logs for detailed information', 'wp-cdn-integration'); ?></li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
    
    <?php if (!$is_pro): ?>
    <div class="dashboard-card">
        <div class="card-content">
            <div class="cdn-status-card warning">
                <div class="cdn-status-header">
                    <div class="cdn-status-icon">
                        <span class="dashicons dashicons-info"></span>
                    </div>
                    <div>
                        <h3><?php esc_html_e('Free Version Limits', 'wp-cdn-integration'); ?></h3>
                        <p><?php printf(esc_html__('Free version allows maximum %d CSS files, %d JS files, and %d image files. Upgrade to PRO for unlimited files.', 'wp-cdn-integration'), $css_limit, $js_limit, $image_limit); ?></p>
                    </div>
                </div>
                <div class="cdn-status-action">
                    <a href="https://wpfreecdn.com/" target="_blank" class="cdn-button cdn-button-primary">
                        <span class="dashicons dashicons-star-filled"></span>
                        Upgrade to PRO
                    </a>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>
