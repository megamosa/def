<?php
/**
 * File Management Tab
 * 
 * @package WP_CDN_Integration
 * @since 2.0.0
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Get uploaded files statistics
$uploaded_stats = $this->get_uploaded_files_stats();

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

// Get license information
$license_manager = new CDN_Integration_License_Manager();
$license_info = $license_manager->get_license_info();
$is_pro = $license_manager->is_license_valid();
$batch_processing = $license_manager->is_feature_available('batch_processing');
?>

<div class="cdn-tab-panel" id="file-management-tab">
    <div class="dashboard-card">
        <div class="card-header">
            <h2>
                <span class="dashicons dashicons-admin-tools"></span>
                <?php esc_html_e('File Management', 'wp-cdn-integration'); ?>
            </h2>
        </div>
        <div class="card-content">
            <p><?php esc_html_e('Manage your uploaded files and CDN URLs. Use these tools when changing themes or cleaning up your CDN.', 'wp-cdn-integration'); ?></p>
            
            
            <!-- GitHub Repository Info -->
            <div class="cdn-info-box" style="background: #f8f9fa; border: 1px solid #dee2e6; border-radius: 6px; padding: 15px; margin-bottom: 20px;">
                <h4 style="margin: 0 0 10px 0; color: #495057; font-size: 14px;">
                    <span class="dashicons dashicons-info" style="margin-right: 6px; color: #17a2b8;"></span>
                    <?php esc_html_e('GitHub Repository Setup', 'wp-cdn-integration'); ?>
                </h4>
                <p style="margin: 0; color: #6c757d; font-size: 13px; line-height: 1.4;">
                    <?php esc_html_e('The plugin automatically creates a unique repository name for each site using the format: username-site-name-cdn. This ensures no conflicts between different WordPress sites using the same plugin.', 'wp-cdn-integration'); ?>
                </p>
            </div>
            
            <!-- CDN Information -->
            <div class="cdn-auto-replacement-info" style="background: #e7f3ff; border: 1px solid #0073aa; border-radius: 8px; padding: 20px; margin-bottom: 30px;">
                <h4 style="margin: 0 0 15px 0; color: #0073aa; display: flex; align-items: center;">
                    <span class="dashicons dashicons-cloud" style="margin-right: 8px;"></span>
                    <?php esc_html_e('CDN Status', 'wp-cdn-integration'); ?>
                </h4>
                <p style="margin: 0 0 15px 0; color: #0073aa; font-size: 14px; line-height: 1.5;">
                    <?php esc_html_e('These URLs are automatically served via CDN. Files uploaded to GitHub are automatically added here and replaced on the frontend.', 'wp-cdn-integration'); ?>
                </p>
                
                <div class="cdn-status-active" style="background: #d4edda; border: 1px solid #c3e6cb; border-radius: 6px; padding: 15px; margin-bottom: 15px;">
                    <h5 style="margin: 0 0 10px 0; color: #155724; display: flex; align-items: center;">
                        <span class="dashicons dashicons-update" style="margin-right: 8px;"></span>
                        <?php esc_html_e('Automatic Replacement Active', 'wp-cdn-integration'); ?>
                    </h5>
                    <p style="margin: 0; color: #155724; font-size: 13px;">
                        <?php esc_html_e('All uploaded files are automatically replaced with their CDN URLs on the frontend. This includes CSS, JavaScript, images, fonts, and other assets.', 'wp-cdn-integration'); ?>
                    </p>
                </div>
                
                <div class="cdn-actions" style="display: flex; gap: 10px; flex-wrap: wrap;">
                    <button type="button" id="enable-cdn-now" class="cdn-button cdn-button-success" 
                            style="background: #28a745; border-color: #28a745; color: #fff; padding: 8px 16px; border-radius: 4px; border: none; cursor: pointer; font-size: 13px;">
                        <span class="dashicons dashicons-yes" style="margin-right: 6px;"></span>
                        <?php esc_html_e('Enable CDN Now', 'wp-cdn-integration'); ?>
                    </button>
                    <button type="button" id="disable-cdn-temporarily" class="cdn-button cdn-button-danger" 
                            style="background: #dc3545; border-color: #dc3545; color: #fff; padding: 8px 16px; border-radius: 4px; border: none; cursor: pointer; font-size: 13px;">
                        <span class="dashicons dashicons-dismiss" style="margin-right: 6px;"></span>
                        <?php esc_html_e('Disable CDN (Fix Site)', 'wp-cdn-integration'); ?>
                    </button>
                </div>
            </div>
            
            <!-- Statistics Overview -->
            <div class="cdn-four-columns" style="margin-bottom: 30px;">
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
                        <div class="stat-number"><?php echo esc_html($uploaded_cdn_count); ?></div>
                        <div class="stat-label"><?php esc_html_e('CDN Files', 'wp-cdn-integration'); ?></div>
                    </div>
                </div>
                <div class="cdn-column">
                    <div class="stat-card">
                        <div class="stat-number"><?php echo esc_html($custom_cdn_count); ?></div>
                        <div class="stat-label"><?php esc_html_e('Custom URLs', 'wp-cdn-integration'); ?></div>
                    </div>
                </div>
            </div>
            
            <!-- File Management Actions -->
            <div class="file-management-actions" style="padding: 20px; background: #f8f9fa; border: 1px solid #e9ecef; border-radius: 8px; margin-bottom: 30px;">
                <h4 style="margin-top: 0; color: #495057;">
                    <span class="dashicons dashicons-admin-tools" style="margin-right: 8px;"></span>
                    <?php esc_html_e('File Management Tools', 'wp-cdn-integration'); ?>
                </h4>
                <p style="color: #6c757d; margin-bottom: 20px;">
                    <?php esc_html_e('Use these tools to manage your CDN files and fix any issues.', 'wp-cdn-integration'); ?>
                </p>
                
                <div class="action-buttons" style="display: flex; gap: 15px; flex-wrap: wrap;">
                    <button type="button" class="cdn-button cdn-button-danger" id="delete-all-uploaded-files" 
                            style="background: #dc3545; border-color: #dc3545; color: #fff; padding: 12px 24px; border-radius: 6px; border: none; cursor: pointer; font-weight: 600; font-size: 14px;">
                        <span class="dashicons dashicons-trash" style="margin-right: 8px;"></span>
                        <?php esc_html_e('Delete All Uploaded Files', 'wp-cdn-integration'); ?>
                    </button>
                    
                    <button type="button" class="cdn-button cdn-button-warning" id="clear-analyzed-urls" 
                            style="background: #fd7e14; border-color: #fd7e14; color: #fff; padding: 12px 24px; border-radius: 6px; border: none; cursor: pointer; font-weight: 600; font-size: 14px;">
                        <span class="dashicons dashicons-admin-tools" style="margin-right: 8px;"></span>
                        <?php esc_html_e('Clear Analyzed URLs', 'wp-cdn-integration'); ?>
                    </button>
                    
                    <button type="button" class="cdn-button cdn-button-danger" id="force-clear-analyzed-urls" 
                            style="background: #e74c3c; border-color: #e74c3c; color: #fff; padding: 12px 24px; border-radius: 6px; border: none; cursor: pointer; font-weight: 600; font-size: 14px;">
                        <span class="dashicons dashicons-warning" style="margin-right: 8px;"></span>
                        <?php esc_html_e('Force Clear Analyzed URLs', 'wp-cdn-integration'); ?>
                    </button>
                    
                    
                    <button type="button" class="cdn-button cdn-button-secondary" id="view-uploaded-files" 
                            style="background: #6c757d; border-color: #6c757d; color: #fff; padding: 12px 24px; border-radius: 6px; border: none; cursor: pointer; font-weight: 600; font-size: 14px;">
                        <span class="dashicons dashicons-list-view" style="margin-right: 8px;"></span>
                        <?php esc_html_e('View All Files', 'wp-cdn-integration'); ?>
                    </button>
                    
                    <button type="button" class="cdn-button cdn-button-info" id="refresh-file-stats" 
                            style="background: #17a2b8; border-color: #17a2b8; color: #fff; padding: 12px 24px; border-radius: 6px; border: none; cursor: pointer; font-weight: 600; font-size: 14px;">
                        <span class="dashicons dashicons-update" style="margin-right: 8px;"></span>
                        <?php esc_html_e('Refresh Statistics', 'wp-cdn-integration'); ?>
                    </button>
                    
                </div>
            </div>
            
            <!-- Theme Change Warning -->
            <div class="theme-change-warning" style="padding: 20px; background: #fff3cd; border: 1px solid #ffeaa7; border-radius: 8px; border-left: 4px solid #f39c12; margin-bottom: 30px;">
                <h5 style="margin-top: 0; color: #856404; display: flex; align-items: center;">
                    <span class="dashicons dashicons-warning" style="margin-right: 8px; color: #f39c12;"></span>
                    <?php esc_html_e('Important: Theme Change Instructions', 'wp-cdn-integration'); ?>
                </h5>
                <div style="color: #856404; font-size: 14px; line-height: 1.6;">
                    <p style="margin-bottom: 15px;">
                        <strong><?php esc_html_e('When changing your WordPress theme:', 'wp-cdn-integration'); ?></strong>
                    </p>
                    <ol style="margin: 0; padding-left: 20px; margin-bottom: 15px;">
                        <li><?php esc_html_e('It is highly recommended to delete all uploaded files from the CDN before switching themes', 'wp-cdn-integration'); ?></li>
                        <li><?php esc_html_e('Old theme files may conflict with your new theme and cause display issues', 'wp-cdn-integration'); ?></li>
                        <li><?php esc_html_e('After theme change, re-upload only the files needed for your new theme', 'wp-cdn-integration'); ?></li>
                        <li><?php esc_html_e('This ensures optimal performance and prevents broken links or styling conflicts', 'wp-cdn-integration'); ?></li>
                    </ol>
                    <p style="margin-bottom: 0; font-style: italic; background: #fef7e0; padding: 10px; border-radius: 4px;">
                        <?php esc_html_e('Use the "Delete All Uploaded Files" button above to safely remove all CDN files before theme changes.', 'wp-cdn-integration'); ?>
                    </p>
                </div>
            </div>
            
            <!-- Files by Type Breakdown -->
            <?php if (!empty($uploaded_stats['by_type'])): ?>
            <div class="file-types-breakdown" style="margin-bottom: 30px;">
                <h4 style="color: #495057; margin-bottom: 15px;">
                    <span class="dashicons dashicons-media-document" style="margin-right: 8px;"></span>
                    <?php esc_html_e('Files by Type', 'wp-cdn-integration'); ?>
                </h4>
                <div class="file-types-grid" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px;">
                    <?php foreach ($uploaded_stats['by_type'] as $type): ?>
                    <div class="file-type-item" style="background: #fff; border: 1px solid #e9ecef; border-radius: 6px; padding: 15px; text-align: center;">
                        <div style="font-weight: 600; color: #495057; margin-bottom: 5px;">
                            <?php echo esc_html(ucfirst($type['file_type'])); ?>
                        </div>
                        <div style="font-size: 24px; font-weight: 700; color: #007cba; margin-bottom: 5px;">
                            <?php echo esc_html($type['count']); ?>
                        </div>
                        <div style="font-size: 12px; color: #6c757d;">
                            <?php echo esc_html($this->format_file_size($type['total_size'])); ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>
            
            <!-- Recent Uploads -->
            <?php if (!empty($uploaded_stats['recent_uploads'])): ?>
            <div class="recent-uploads">
                <h4 style="color: #495057; margin-bottom: 15px;">
                    <span class="dashicons dashicons-clock" style="margin-right: 8px;"></span>
                    <?php esc_html_e('Recent Uploads', 'wp-cdn-integration'); ?>
                </h4>
                <div class="recent-uploads-list" style="background: #fff; border: 1px solid #e9ecef; border-radius: 6px; overflow: hidden;">
                    <?php foreach (array_slice($uploaded_stats['recent_uploads'], 0, 10) as $upload): ?>
                    <div class="recent-upload-item" style="padding: 12px 15px; border-bottom: 1px solid #f1f3f4; display: flex; justify-content: space-between; align-items: center;">
                        <div style="flex: 1;">
                            <div style="font-weight: 600; color: #495057; margin-bottom: 2px;">
                                <?php echo esc_html(basename($upload['original_url'])); ?>
                            </div>
                            <div style="font-size: 12px; color: #6c757d;">
                                <?php echo esc_html($upload['original_url']); ?>
                            </div>
                        </div>
                        <div style="text-align: right;">
                            <div style="font-size: 12px; color: #6c757d; margin-bottom: 2px;">
                                <?php echo esc_html(ucfirst($upload['file_type'])); ?>
                            </div>
                            <div style="font-size: 11px; color: #999;">
                                <?php echo esc_html(human_time_diff(strtotime($upload['upload_date'])) . ' ago'); ?>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>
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
                        <p><?php printf(esc_html__('Free version allows maximum 5 CSS files, 5 JS files, and 5 image files. Batch processing is disabled. Upgrade to PRO for unlimited files and advanced features.', 'wp-cdn-integration')); ?></p>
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
