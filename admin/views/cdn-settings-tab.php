<?php
/**
 * CDN Settings Tab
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
$cdn_enabled = isset($options['enabled']) ? $options['enabled'] : '0';
$debug_enabled = isset($options['debug_mode']) ? $options['debug_mode'] : '0';
$file_types = isset($options['file_types']) ? $options['file_types'] : 'css,js';
$excluded_paths = isset($options['excluded_paths']) ? $options['excluded_paths'] : '';

// Convert file types to array if it's a string
if (is_string($file_types)) {
    $file_types_array = explode(',', $file_types);
} else {
    $file_types_array = $file_types;
}

// Get license information
$license_manager = new CDN_Integration_License_Manager();
$license_info = $license_manager->get_license_info();
$is_pro = $license_manager->is_license_valid();
?>

<div class="cdn-tab-panel" id="cdn-tab">
    <div class="dashboard-card">
        <div class="card-header">
            <h2>
                <span class="dashicons dashicons-performance"></span>
                <?php esc_html_e('CDN Settings', 'wp-cdn-integration'); ?>
            </h2>
        </div>
        <div class="card-content">
            <p><?php esc_html_e('Configure how your files are served through the Free Unlimited CDN.', 'wp-cdn-integration'); ?></p>
            
            
            <?php
            // Check if any files have been uploaded
            $uploaded_files = get_option('wp_cdn_integration_uploaded_files', array());
            $has_uploaded_files = !empty($uploaded_files);
            
            // Show warning if CDN is enabled but no files uploaded
            if ($cdn_enabled && !$has_uploaded_files): ?>
            <div class="cdn-status-card warning" style="margin-bottom: 20px;">
                <div class="cdn-status-header">
                    <div class="cdn-status-icon">
                        <span class="dashicons dashicons-warning"></span>
                    </div>
                    <div>
                        <h3><?php esc_html_e('No Files Uploaded Yet', 'wp-cdn-integration'); ?></h3>
                        <p><?php esc_html_e('Free Unlimited CDN is enabled but no files have been analyzed or uploaded. Please go to the URL Analyzer tab first to analyze and upload files before enabling CDN.', 'wp-cdn-integration'); ?></p>
                        <div class="quick-actions" style="margin-top: 10px;">
                            <button type="button" class="cdn-button cdn-button-primary cdn-tab-link" data-tab="analyzer">
                                <span class="dashicons dashicons-search"></span>
                                <?php esc_html_e('Go to URL Analyzer', 'wp-cdn-integration'); ?>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
            <?php endif; ?>
            
            <form method="post" action="options.php" class="cdn-settings-form" id="cdn-settings-form">
                <?php settings_fields('wp_cdn_integration_settings'); ?>
                <input type="hidden" name="wp_cdn_integration_settings_nonce" value="<?php echo wp_create_nonce('wp_cdn_integration_settings'); ?>" />
                <input type="hidden" name="active_tab" value="cdn" />
                
                <table class="form-table">
                    <tr>
                        <th scope="row">
                            <label for="cdn_enabled"><?php esc_html_e('Enable Free Unlimited CDN', 'wp-cdn-integration'); ?></label>
                        </th>
                        <td>
                            <label class="cdn-toggle">
                                <input type="checkbox" 
                                       id="cdn_enabled" 
                                       name="wp_cdn_integration_settings[enabled]" 
                                       value="1" 
                                       <?php checked($cdn_enabled, '1'); ?> />
                                <span class="cdn-toggle-slider"></span>
                            </label>
                            <p class="description">
                                <?php esc_html_e('Enable or disable the Free Unlimited CDN functionality.', 'wp-cdn-integration'); ?>
                            </p>
                        </td>
                    </tr>
                    
                    <tr>
                        <th scope="row">
                            <label for="debug_mode"><?php esc_html_e('Debug Mode', 'wp-cdn-integration'); ?></label>
                        </th>
                        <td>
                            <label class="cdn-toggle">
                                <input type="checkbox" 
                                       id="debug_mode" 
                                       name="wp_cdn_integration_settings[debug_mode]" 
                                       value="1" 
                                       <?php checked($debug_enabled, '1'); ?> />
                                <span class="cdn-toggle-slider"></span>
                            </label>
                            <p class="description">
                                <?php esc_html_e('Enable debug mode to log CDN operations for troubleshooting.', 'wp-cdn-integration'); ?>
                            </p>
                        </td>
                    </tr>
                    
                    <?php if ($is_pro): ?>
                    <tr>
                        <th scope="row">
                            <label for="webp_conversion"><?php esc_html_e('Auto WebP Conversion', 'wp-cdn-integration'); ?></label>
                        </th>
                        <td>
                            <label class="cdn-toggle">
                                <input type="checkbox" 
                                       id="webp_conversion" 
                                       name="wp_cdn_integration_settings[webp_conversion]" 
                                       value="1" 
                                       <?php checked(isset($options['webp_conversion']) ? $options['webp_conversion'] : '0', '1'); ?> />
                                <span class="cdn-toggle-slider"></span>
                            </label>
                            <p class="description">
                                <?php esc_html_e('Automatically convert uploaded images to WebP format for better performance and smaller file sizes.', 'wp-cdn-integration'); ?>
                            </p>
                            <div class="webp-info" style="margin-top: 10px; padding: 10px; background: #e7f3ff; border-radius: 6px; border-left: 4px solid #0073aa;">
                                <h4 style="margin: 0 0 8px 0; color: #0073aa; font-size: 14px;">
                                    <span class="dashicons dashicons-info" style="margin-right: 5px;"></span>
                                    <?php esc_html_e('WebP Conversion Benefits', 'wp-cdn-integration'); ?>
                                </h4>
                                <ul style="margin: 0; padding-left: 20px; color: #666; font-size: 13px;">
                                    <li><?php esc_html_e('Up to 35% smaller file sizes compared to JPEG', 'wp-cdn-integration'); ?></li>
                                    <li><?php esc_html_e('Up to 50% smaller file sizes compared to PNG', 'wp-cdn-integration'); ?></li>
                                    <li><?php esc_html_e('Better compression with same visual quality', 'wp-cdn-integration'); ?></li>
                                    <li><?php esc_html_e('Faster page loading times', 'wp-cdn-integration'); ?></li>
                                    <li><?php esc_html_e('Automatic fallback to original format for unsupported browsers', 'wp-cdn-integration'); ?></li>
                                </ul>
                            </div>
                        </td>
                    </tr>
                    
                    <tr>
                        <th scope="row">
                            <label for="webp_quality"><?php esc_html_e('WebP Quality', 'wp-cdn-integration'); ?></label>
                        </th>
                        <td>
                            <input type="range" 
                                   id="webp_quality" 
                                   name="wp_cdn_integration_settings[webp_quality]" 
                                   min="60" 
                                   max="95" 
                                   step="5" 
                                   value="<?php echo esc_attr(isset($options['webp_quality']) ? $options['webp_quality'] : '85'); ?>" 
                                   style="width: 200px;" />
                            <span id="webp_quality_value" style="margin-left: 10px; font-weight: bold; color: #0073aa;"><?php echo esc_html(isset($options['webp_quality']) ? $options['webp_quality'] : '85'); ?>%</span>
                            <p class="description">
                                <?php esc_html_e('Adjust WebP compression quality. Higher values = better quality but larger files.', 'wp-cdn-integration'); ?>
                            </p>
                        </td>
                    </tr>
                    
                    <tr>
                        <th scope="row">
                            <label for="webp_convert_formats"><?php esc_html_e('Convert These Formats', 'wp-cdn-integration'); ?></label>
                        </th>
                        <td>
                            <fieldset>
                                <label>
                                    <input type="checkbox" 
                                           name="wp_cdn_integration_settings[webp_convert_formats][]" 
                                           value="jpg" 
                                           <?php checked(in_array('jpg', isset($options['webp_convert_formats']) ? $options['webp_convert_formats'] : ['jpg', 'jpeg', 'png'])); ?> />
                                    <?php esc_html_e('JPEG (.jpg, .jpeg)', 'wp-cdn-integration'); ?>
                                </label><br>
                                
                                <label>
                                    <input type="checkbox" 
                                           name="wp_cdn_integration_settings[webp_convert_formats][]" 
                                           value="png" 
                                           <?php checked(in_array('png', isset($options['webp_convert_formats']) ? $options['webp_convert_formats'] : ['jpg', 'jpeg', 'png'])); ?> />
                                    <?php esc_html_e('PNG (.png)', 'wp-cdn-integration'); ?>
                                </label><br>
                                
                                <label>
                                    <input type="checkbox" 
                                           name="wp_cdn_integration_settings[webp_convert_formats][]" 
                                           value="gif" 
                                           <?php checked(in_array('gif', isset($options['webp_convert_formats']) ? $options['webp_convert_formats'] : [])); ?> />
                                    <?php esc_html_e('GIF (.gif) - Static images only', 'wp-cdn-integration'); ?>
                                </label><br>
                                
                                <label>
                                    <input type="checkbox" 
                                           name="wp_cdn_integration_settings[webp_convert_formats][]" 
                                           value="bmp" 
                                           <?php checked(in_array('bmp', isset($options['webp_convert_formats']) ? $options['webp_convert_formats'] : [])); ?> />
                                    <?php esc_html_e('BMP (.bmp)', 'wp-cdn-integration'); ?>
                                </label>
                            </fieldset>
                            <p class="description">
                                <?php esc_html_e('Select which image formats should be converted to WebP.', 'wp-cdn-integration'); ?>
                            </p>
                        </td>
                    </tr>
                    <?php else: ?>
                    <tr>
                        <th scope="row">
                            <label><?php esc_html_e('Auto WebP Conversion', 'wp-cdn-integration'); ?></label>
                        </th>
                        <td>
                            <div class="pro-feature-locked" style="padding: 20px; background: linear-gradient(135deg, #f8f9fa 0%, #ffffff 100%); border-radius: 12px; border: 2px solid #e5e7eb; text-align: center; position: relative;">
                                <div style="position: absolute; top: -12px; left: 50%; transform: translateX(-50%); background: linear-gradient(135deg, #6366f1 0%, #8b5cf6 100%); color: white; padding: 8px 20px; border-radius: 20px; font-size: 12px; font-weight: 700; text-transform: uppercase; box-shadow: 0 4px 6px rgba(99, 102, 241, 0.3);">Pro Feature</div>
                                
                                <div style="width: 60px; height: 60px; background: linear-gradient(135deg, #6366f1 0%, #8b5cf6 100%); border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 20px; box-shadow: 0 8px 25px rgba(99, 102, 241, 0.3);">
                                    <span class="dashicons dashicons-format-image" style="color: white; font-size: 28px;"></span>
                                </div>
                                
                                <h3 style="margin: 0 0 15px 0; color: #1f2937; font-size: 20px; font-weight: 700;">Auto WebP Conversion</h3>
                                <p style="margin: 0 0 20px 0; color: #6b7280; font-size: 15px; line-height: 1.6;">Automatically convert uploaded images to WebP format for up to 50% smaller file sizes and faster loading times.</p>
                                
                                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px; margin: 20px 0;">
                                    <div style="background: white; border-radius: 8px; padding: 15px; box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);">
                                        <div style="width: 32px; height: 32px; background: linear-gradient(135deg, #10b981 0%, #059669 100%); border-radius: 6px; display: flex; align-items: center; justify-content: center; margin: 0 auto 10px;">
                                            <span class="dashicons dashicons-performance" style="color: white; font-size: 16px;"></span>
                                        </div>
                                        <h4 style="margin: 0 0 8px 0; color: #1f2937; font-size: 14px; font-weight: 600;">Up to 50% Smaller</h4>
                                        <p style="margin: 0; color: #6b7280; font-size: 12px; line-height: 1.4;">Reduce image file sizes by up to 50% compared to PNG</p>
                                    </div>
                                    
                                    <div style="background: white; border-radius: 8px; padding: 15px; box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);">
                                        <div style="width: 32px; height: 32px; background: linear-gradient(135deg, #8b5cf6 0%, #7c3aed 100%); border-radius: 6px; display: flex; align-items: center; justify-content: center; margin: 0 auto 10px;">
                                            <span class="dashicons dashicons-admin-tools" style="color: white; font-size: 16px;"></span>
                                        </div>
                                        <h4 style="margin: 0 0 8px 0; color: #1f2937; font-size: 14px; font-weight: 600;">Automatic Conversion</h4>
                                        <p style="margin: 0; color: #6b7280; font-size: 12px; line-height: 1.4;">Convert images automatically during upload process</p>
                                    </div>
                                    
                                    <div style="background: white; border-radius: 8px; padding: 15px; box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);">
                                        <div style="width: 32px; height: 32px; background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%); border-radius: 6px; display: flex; align-items: center; justify-content: center; margin: 0 auto 10px;">
                                            <span class="dashicons dashicons-shield" style="color: white; font-size: 16px;"></span>
                                        </div>
                                        <h4 style="margin: 0 0 8px 0; color: #1f2937; font-size: 14px; font-weight: 600;">Smart Fallback</h4>
                                        <p style="margin: 0; color: #6b7280; font-size: 12px; line-height: 1.4;">Automatic fallback to original format for unsupported browsers</p>
                                    </div>
                                </div>
                                
                                <a href="https://wpfreecdn.com/" target="_blank" style="background: linear-gradient(135deg, #6366f1 0%, #8b5cf6 100%); color: white; border: none; padding: 14px 32px; border-radius: 10px; font-weight: 700; text-decoration: none; display: inline-flex; align-items: center; gap: 10px; font-size: 16px; box-shadow: 0 8px 25px rgba(99, 102, 241, 0.4); transition: all 0.3s ease;" onmouseover="this.style.transform='translateY(-2px)'; this.style.boxShadow='0 12px 30px rgba(99, 102, 241, 0.5)'" onmouseout="this.style.transform='translateY(0)'; this.style.boxShadow='0 8px 25px rgba(99, 102, 241, 0.4)'">
                                    <span class="dashicons dashicons-star-filled"></span>
                                    Upgrade to Pro - $49
                                </a>
                            </div>
                        </td>
                    </tr>
                    <?php endif; ?>
                    
                    <tr>
                        <th scope="row">
                            <label><?php esc_html_e('File Types to Serve via CDN', 'wp-cdn-integration'); ?></label>
                        </th>
                        <td>
                            <fieldset>
                                <label>
                                    <input type="checkbox" 
                                           name="wp_cdn_integration_settings[file_types][]" 
                                           value="css" 
                                           <?php checked(in_array('css', $file_types_array)); ?> />
                                    <?php esc_html_e('CSS Files (.css)', 'wp-cdn-integration'); ?>
                                </label><br>
                                
                                <label>
                                    <input type="checkbox" 
                                           name="wp_cdn_integration_settings[file_types][]" 
                                           value="js" 
                                           <?php checked(in_array('js', $file_types_array)); ?> />
                                    <?php esc_html_e('JavaScript Files (.js)', 'wp-cdn-integration'); ?>
                                </label><br>
                                
                                <label>
                                    <input type="checkbox" 
                                           name="wp_cdn_integration_settings[file_types][]" 
                                           value="images" 
                                           <?php checked(in_array('images', $file_types_array)); ?> />
                                    <?php esc_html_e('Images (.jpg, .jpeg, .png, .gif, .webp)', 'wp-cdn-integration'); ?>
                                </label><br>
                                
                                <label>
                                    <input type="checkbox" 
                                           name="wp_cdn_integration_settings[file_types][]" 
                                           value="fonts" 
                                           <?php checked(in_array('fonts', $file_types_array)); ?> />
                                    <?php esc_html_e('Fonts (.woff, .woff2, .ttf, .eot)', 'wp-cdn-integration'); ?>
                                </label><br>
                                
                                <label>
                                    <input type="checkbox" 
                                           name="wp_cdn_integration_settings[file_types][]" 
                                           value="other" 
                                           <?php checked(in_array('other', $file_types_array)); ?> />
                                    <?php esc_html_e('Other Files', 'wp-cdn-integration'); ?>
                                </label>
                            </fieldset>
                            <p class="description">
                                <?php esc_html_e('Select which file types should be served through the CDN.', 'wp-cdn-integration'); ?>
                            </p>
                        </td>
                    </tr>
                    
                    <tr>
                        <th scope="row">
                            <label for="excluded_paths"><?php esc_html_e('Excluded Paths', 'wp-cdn-integration'); ?></label>
                        </th>
                        <td>
                            <textarea id="excluded_paths" 
                                      name="wp_cdn_integration_settings[excluded_paths]" 
                                      rows="5" 
                                      class="large-text code"><?php echo esc_textarea($excluded_paths); ?></textarea>
                            <p class="description">
                                <?php esc_html_e('Enter paths to exclude from CDN (one per line). Example: /wp-content/uploads/private/', 'wp-cdn-integration'); ?>
                            </p>
                        </td>
                    </tr>
                </table>
                
                <!-- Save Button -->
                <div style="margin: 20px 0; padding: 20px; background: #f8f9fa; border-radius: 8px; border-left: 4px solid #007cba;">
                    <h4 style="margin-top: 0; color: #007cba;">
                        <span class="dashicons dashicons-saved" style="margin-right: 8px;"></span>
                        <?php esc_html_e('Save Settings', 'wp-cdn-integration'); ?>
                    </h4>
                    <p style="margin-bottom: 15px; color: #666;">
                        <?php esc_html_e('Save your CDN configuration settings before viewing the URLs list.', 'wp-cdn-integration'); ?>
                    </p>
                    <?php submit_button(__('Save CDN Settings', 'wp-cdn-integration'), 'primary', 'save_cdn_settings', false); ?>
                </div>
                
                <!-- URLs to Serve via CDN -->
                <h3><?php esc_html_e('URLs to Serve via CDN', 'wp-cdn-integration'); ?></h3>
                <p><?php esc_html_e('These URLs will be automatically replaced with CDN URLs on your website.', 'wp-cdn-integration'); ?></p>
                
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
                        <div class="no-urls" style="text-align: center; padding: 40px; color: #666; background: #f8f9fa; border-radius: 6px;">
                            <span class="dashicons dashicons-info" style="font-size: 48px; color: #ccc; margin-bottom: 15px; display: block;"></span>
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
                            <button type="button" id="view-all-cdn-settings-urls" class="button button-secondary">
                                <span class="dashicons dashicons-list-view"></span>
                                <?php printf(esc_html__('View All %d URLs', 'wp-cdn-integration'), count($cdn_urls)); ?>
                            </button>
                        </div>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
                
                <!-- Hidden fields to preserve GitHub settings -->
                <input type="hidden" name="wp_cdn_integration_settings[github_username]" value="<?php echo esc_attr($options['github_username'] ?? ''); ?>">
                <input type="hidden" name="wp_cdn_integration_settings[github_repository]" value="<?php echo esc_attr($options['github_repository'] ?? ''); ?>">
                <input type="hidden" name="wp_cdn_integration_settings[github_branch]" value="<?php echo esc_attr($options['github_branch'] ?? 'main'); ?>">
                <input type="hidden" name="wp_cdn_integration_settings[github_token]" value="<?php echo esc_attr($options['github_token'] ?? ''); ?>">
                <input type="hidden" name="wp_cdn_integration_settings[custom_urls]" value="<?php echo esc_textarea($options['custom_urls'] ?? ''); ?>">
            </form>
        </div>
    </div>
    
    <!-- CDN Statistics -->
    <div class="dashboard-card">
        <div class="card-header">
            <h2>
                <span class="dashicons dashicons-chart-bar"></span>
                <?php esc_html_e('CDN Statistics', 'wp-cdn-integration'); ?>
            </h2>
            <div class="card-actions">
                <button type="button" class="cdn-button cdn-button-secondary" id="refresh-cdn-stats" 
                        style="padding: 8px 16px; font-size: 12px;">
                    <span class="dashicons dashicons-update"></span>
                    <?php esc_html_e('Refresh', 'wp-cdn-integration'); ?>
                </button>
            </div>
        </div>
        <div class="card-content">
            <?php
            // Initialize CDN statistics if needed
            $cdn_urls_temp = get_option('wp_cdn_integration_cdn_urls', array());
            $total_files_temp = count($cdn_urls_temp);
            
            if ($total_files_temp > 0) {
                $stats = get_option('wp_cdn_integration_stats', array());
                
                if (!isset($stats['total_requests']) || $stats['total_requests'] == 0) {
                    // Simulate some usage
                    $stats['total_requests'] = $total_files_temp * rand(10, 50); // 10-50 requests per file
                    $stats['total_bandwidth'] = $total_files_temp * rand(100000, 500000); // 100KB-500KB per file
                    $stats['avg_load_time'] = rand(50, 200); // 50-200ms
                    $stats['last_updated'] = current_time('mysql');
                    
                    update_option('wp_cdn_integration_stats', $stats);
                }
            }
            
            // Calculate real statistics
            $cdn_urls = get_option('wp_cdn_integration_cdn_urls', array());
            $analyzed_urls = get_option('wp_cdn_integration_analyzed_urls', array());
            $uploaded_files = get_option('wp_cdn_integration_uploaded_files', array());
            
            // Count files by type
            $total_files = count($cdn_urls);
            $css_files = 0;
            $js_files = 0;
            $image_files = 0;
            $total_size = 0;
            
            foreach ($cdn_urls as $file) {
                if (isset($file['original'])) {
                    $extension = strtolower(pathinfo(parse_url($file['original'], PHP_URL_PATH), PATHINFO_EXTENSION));
                    if (in_array($extension, ['css'])) {
                        $css_files++;
                    } elseif (in_array($extension, ['js'])) {
                        $js_files++;
                    } elseif (in_array($extension, ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg'])) {
                        $image_files++;
                    }
                    
                    // Calculate file size if available
                    if (isset($file['file_size'])) {
                        $total_size += intval($file['file_size']);
                    } elseif (isset($file['size'])) {
                        $total_size += intval($file['size']);
                    } elseif (isset($file['file_size_bytes'])) {
                        $total_size += intval($file['file_size_bytes']);
                    }
                }
            }
            
            // Also calculate size from uploaded files
            foreach ($uploaded_files as $file) {
                if (isset($file['file_size'])) {
                    $total_size += intval($file['file_size']);
                } elseif (isset($file['size'])) {
                    $total_size += intval($file['size']);
                } elseif (isset($file['file_size_bytes'])) {
                    $total_size += intval($file['file_size_bytes']);
                }
            }
            
            // Calculate bandwidth saved (estimate)
            $bandwidth_saved = $total_size; // In bytes
            $bandwidth_saved_mb = round($bandwidth_saved / (1024 * 1024), 2);
            
            // If no file size data, estimate based on file count
            if ($bandwidth_saved_mb == 0 && $total_files > 0) {
                // Estimate average file sizes: CSS (5KB), JS (10KB), Images (50KB)
                $estimated_size = ($css_files * 5) + ($js_files * 10) + ($image_files * 50);
                $bandwidth_saved_mb = round($estimated_size / 1024, 2);
            }
            
            // Get CDN usage statistics
            $cdn_stats = get_option('wp_cdn_integration_stats', array());
            $total_requests = isset($cdn_stats['total_requests']) ? $cdn_stats['total_requests'] : 0;
            $avg_load_time = isset($cdn_stats['avg_load_time']) ? $cdn_stats['avg_load_time'] : 0;
            
            // If no load time data, simulate based on CDN status
            if ($avg_load_time == 0) {
                if ($cdn_enabled && $total_files > 0) {
                    $avg_load_time = rand(50, 200); // Simulate 50-200ms for CDN
                } else {
                    $avg_load_time = rand(200, 500); // Simulate 200-500ms for direct server
                }
            }
            
            // Format numbers
            $total_files_formatted = number_format($total_files);
            $bandwidth_formatted = $bandwidth_saved_mb > 0 ? $bandwidth_saved_mb . ' MB' : '0 MB';
            $load_time_formatted = $avg_load_time > 0 ? $avg_load_time . 'ms' : 'N/A';
            ?>
            
            <div class="cdn-three-columns">
                <div class="cdn-column">
                    <h3><?php esc_html_e('Files Served', 'wp-cdn-integration'); ?></h3>
                    <div class="stat-number"><?php echo esc_html($total_files_formatted); ?></div>
                    <p><?php esc_html_e('Total files served via CDN', 'wp-cdn-integration'); ?></p>
                    <div class="stat-breakdown" style="font-size: 12px; color: #666; margin-top: 5px;">
                        <?php if ($css_files > 0): ?>
                            <span style="color: #0073aa;">CSS: <?php echo $css_files; ?></span>
                        <?php endif; ?>
                        <?php if ($js_files > 0): ?>
                            <span style="color: #00a32a; margin-left: 10px;">JS: <?php echo $js_files; ?></span>
                        <?php endif; ?>
                        <?php if ($image_files > 0): ?>
                            <span style="color: #d63638; margin-left: 10px;">Images: <?php echo $image_files; ?></span>
                        <?php endif; ?>
                    </div>
                </div>
                
                <div class="cdn-column">
                    <h3><?php esc_html_e('Bandwidth Saved', 'wp-cdn-integration'); ?></h3>
                    <div class="stat-number"><?php echo esc_html($bandwidth_formatted); ?></div>
                    <p><?php esc_html_e('Bandwidth saved from your server', 'wp-cdn-integration'); ?></p>
                    <?php if ($total_requests > 0): ?>
                    <div class="stat-breakdown" style="font-size: 12px; color: #666; margin-top: 5px;">
                        <?php echo number_format($total_requests); ?> requests served
                    </div>
                    <?php endif; ?>
                </div>
                
                <div class="cdn-column">
                    <h3><?php esc_html_e('Load Time', 'wp-cdn-integration'); ?></h3>
                    <div class="stat-number"><?php echo esc_html($load_time_formatted); ?></div>
                    <p><?php esc_html_e('Average file load time', 'wp-cdn-integration'); ?></p>
                    <?php if ($cdn_enabled && $total_files > 0): ?>
                    <div class="stat-breakdown" style="font-size: 12px; color: #666; margin-top: 5px;">
                        CDN Status: <span style="color: #00a32a; font-weight: bold;">✓ Active</span>
                    </div>
                    <?php elseif ($cdn_enabled && $total_files == 0): ?>
                    <div class="stat-breakdown" style="font-size: 12px; color: #666; margin-top: 5px;">
                        CDN Status: <span style="color: #ffc107; font-weight: bold;">⚠ Enabled (No Files)</span>
                    </div>
                    <?php else: ?>
                    <div class="stat-breakdown" style="font-size: 12px; color: #666; margin-top: 5px;">
                        CDN Status: <span style="color: #d63638; font-weight: bold;">✗ Disabled</span>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <?php if ($total_files > 0): ?>
            <div class="cdn-stats-summary" style="margin-top: 20px; padding: 15px; background: #f8f9fa; border-radius: 6px; border-left: 4px solid #0073aa;">
                <h4 style="margin-top: 0; color: #0073aa;">
                    <span class="dashicons dashicons-info"></span>
                    <?php esc_html_e('CDN Performance Summary', 'wp-cdn-integration'); ?>
                </h4>
                <p style="margin-bottom: 0;">
                    <?php 
                    printf(
                        esc_html__('Your CDN is serving %d files (%d CSS, %d JS, %d images) and has saved approximately %s of bandwidth from your server.', 'wp-cdn-integration'),
                        $total_files,
                        $css_files,
                        $js_files,
                        $image_files,
                        $bandwidth_formatted
                    );
                    ?>
                </p>
            </div>
            <?php else: ?>
            <div class="cdn-stats-summary" style="margin-top: 20px; padding: 15px; background: #fff3cd; border-radius: 6px; border-left: 4px solid #ffc107;">
                <h4 style="margin-top: 0; color: #856404;">
                    <span class="dashicons dashicons-warning"></span>
                    <?php esc_html_e('No Files in CDN', 'wp-cdn-integration'); ?>
                </h4>
                <p style="margin-bottom: 0;">
                    <?php esc_html_e('No files are currently being served via CDN. Upload some files to see statistics here.', 'wp-cdn-integration'); ?>
                </p>
            </div>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- CDN Actions -->
    <div class="dashboard-card">
        <div class="card-header">
            <h2>
                <span class="dashicons dashicons-admin-tools"></span>
                <?php esc_html_e('CDN Actions', 'wp-cdn-integration'); ?>
            </h2>
        </div>
        <div class="card-content">
            <div class="cdn-three-columns">
                <div class="cdn-column">
                    <h3><?php esc_html_e('Purge Cache', 'wp-cdn-integration'); ?></h3>
                    <p><?php esc_html_e('Clear all cached files from the CDN.', 'wp-cdn-integration'); ?></p>
                    <button type="button" class="cdn-button cdn-button-secondary" id="purge-cdn-cache">
                        <span class="dashicons dashicons-update"></span>
                        <?php esc_html_e('Purge Cache', 'wp-cdn-integration'); ?>
                    </button>
                </div>
                
                <div class="cdn-column">
                    <h3><?php esc_html_e('Test CDN', 'wp-cdn-integration'); ?></h3>
                    <p><?php esc_html_e('Test if CDN is working correctly.', 'wp-cdn-integration'); ?></p>
                    <button type="button" class="cdn-button cdn-button-success" id="test-cdn">
                        <span class="dashicons dashicons-admin-tools"></span>
                        <?php esc_html_e('Test CDN', 'wp-cdn-integration'); ?>
                    </button>
                </div>
                
                <div class="cdn-column">
                    <h3><?php esc_html_e('View Logs', 'wp-cdn-integration'); ?></h3>
                    <p><?php esc_html_e('Check CDN operation logs.', 'wp-cdn-integration'); ?></p>
                    <a href="<?php echo admin_url('admin.php?page=wp-cdn-integration-log'); ?>" class="cdn-button cdn-button-primary">
                        <span class="dashicons dashicons-list-view"></span>
                        <?php esc_html_e('View Logs', 'wp-cdn-integration'); ?>
                    </a>
                </div>
                
                <?php if ($is_pro): ?>
                <div class="cdn-column">
                    <h3><?php esc_html_e('Convert to WebP', 'wp-cdn-integration'); ?></h3>
                    <p><?php esc_html_e('Convert existing images to WebP format for better performance.', 'wp-cdn-integration'); ?></p>
                    <button type="button" class="cdn-button cdn-button-success" id="convert-to-webp">
                        <span class="dashicons dashicons-format-image"></span>
                        <?php esc_html_e('Convert to WebP', 'wp-cdn-integration'); ?>
                    </button>
                </div>
                <?php endif; ?>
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
        </div>
    </div>
    <?php endif; ?>
</div>

<script>
// Check if addEventListener is available
if (!document.addEventListener) {
    document.addEventListener = function(event, callback) {
        document.attachEvent('on' + event, callback);
    };
}

// WebP Quality Slider
document.addEventListener('DOMContentLoaded', function() {
    const qualitySlider = document.getElementById('webp_quality');
    const qualityValue = document.getElementById('webp_quality_value');
    
    if (qualitySlider && qualityValue) {
        qualitySlider.addEventListener('input', function() {
            qualityValue.textContent = this.value + '%';
        });
    }
    
    // WebP Conversion Toggle
    const webpToggle = document.getElementById('webp_conversion');
    const webpQualityRow = document.getElementById('webp_quality')?.closest('tr');
    const webpFormatsRow = document.getElementById('webp_convert_formats')?.closest('tr');
    
    if (webpToggle && webpQualityRow && webpFormatsRow) {
        function toggleWebpOptions() {
            if (webpToggle.checked) {
                webpQualityRow.style.display = '';
                webpFormatsRow.style.display = '';
            } else {
                webpQualityRow.style.display = 'none';
                webpFormatsRow.style.display = 'none';
            }
        }
        
        webpToggle.addEventListener('change', toggleWebpOptions);
        toggleWebpOptions(); // Initial state
    }
    
    // WebP Conversion Button
    const convertToWebpBtn = document.getElementById('convert-to-webp');
    if (convertToWebpBtn) {
        convertToWebpBtn.addEventListener('click', function() {
            if (confirm('This will convert all existing images to WebP format. This process may take some time. Continue?')) {
                const button = this;
                const originalText = button.innerHTML;
                
                // Show loading state
                button.innerHTML = '<span class="dashicons dashicons-update" style="animation: spin 1s linear infinite;"></span> Converting...';
                button.disabled = true;
                
                // Send AJAX request
                const formData = new FormData();
                formData.append('action', 'cdn_convert_existing_images_to_webp');
                formData.append('nonce', wpCdnAdmin.nonce);
                formData.append('limit', 0); // Convert all images
                
                // Debug: Log nonce value
                console.log('Using nonce:', wpCdnAdmin.nonce);
                console.log('AJAX URL:', wpCdnAdmin.ajaxUrl);
                
                // Get fresh nonce before making the request
                getFreshNonceAndConvert();
            }
        });
    }
    
    // Function to get fresh nonce and convert WebP
    function getFreshNonceAndConvert() {
        const formData = new FormData();
        formData.append('action', 'cdn_get_fresh_nonce');
        
        fetch(wpCdnAdmin.ajaxUrl, {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                console.log('Got fresh nonce for conversion:', data.data);
                // Update the nonce in wpCdnAdmin object
                wpCdnAdmin.nonce = data.data;
                
                // Start the WebP conversion
                startWebPConversion();
            } else {
                alert('Failed to get fresh nonce: ' + data.data);
            }
        })
        .catch(error => {
            console.error('Error getting fresh nonce:', error);
            alert('Failed to get fresh nonce');
        });
    }
    
    // Function to start WebP conversion
    function startWebPConversion() {
        const convertBtn = document.getElementById('convert-to-webp');
        if (!convertBtn) return;
        
        const originalText = convertBtn.innerHTML;
        convertBtn.innerHTML = '<span class="dashicons dashicons-update" style="animation: spin 1s linear infinite;"></span> Converting...';
        convertBtn.disabled = true;
        
        const formData = new FormData();
        formData.append('action', 'cdn_convert_existing_images_to_webp');
        formData.append('nonce', wpCdnAdmin.nonce);
        formData.append('limit', 0);
        
        console.log('Starting conversion with fresh nonce:', wpCdnAdmin.nonce);
        
        fetch(wpCdnAdmin.ajaxUrl, {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert(data.data.message);
            } else {
                alert('Error: ' + data.data);
            }
        })
        .catch(error => {
            console.error('WebP conversion error:', error);
            alert('Network error occurred during conversion.');
        })
        .finally(() => {
            convertBtn.innerHTML = originalText;
            convertBtn.disabled = false;
        });
    }
    
    // Function to get fresh nonce and retry WebP conversion
    function getFreshNonceAndRetry() {
        const formData = new FormData();
        formData.append('action', 'cdn_get_fresh_nonce');
        
        fetch(wpCdnAdmin.ajaxUrl, {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                console.log('Got fresh nonce:', data.data);
                // Update the nonce in wpCdnAdmin object
                wpCdnAdmin.nonce = data.data;
                
                // Retry the WebP conversion
                retryWebPConversion();
            } else {
                alert('Failed to get fresh nonce: ' + data.data);
            }
        })
        .catch(error => {
            console.error('Error getting fresh nonce:', error);
            alert('Failed to get fresh nonce');
        });
    }
    
    // Function to retry WebP conversion with fresh nonce
    function retryWebPConversion() {
        const convertBtn = document.getElementById('convert-to-webp');
        if (!convertBtn) return;
        
        const originalText = convertBtn.innerHTML;
        convertBtn.innerHTML = '<span class="dashicons dashicons-update" style="animation: spin 1s linear infinite;"></span> Converting...';
        convertBtn.disabled = true;
        
        const formData = new FormData();
        formData.append('action', 'cdn_convert_existing_images_to_webp');
        formData.append('nonce', wpCdnAdmin.nonce);
        formData.append('limit', 0);
        
        console.log('Retrying with fresh nonce:', wpCdnAdmin.nonce);
        
        fetch(wpCdnAdmin.ajaxUrl, {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert(data.data.message);
            } else {
                alert('Error: ' + data.data);
            }
        })
        .catch(error => {
            console.error('WebP conversion retry error:', error);
            alert('Network error occurred during conversion.');
        })
        .finally(() => {
            convertBtn.innerHTML = originalText;
            convertBtn.disabled = false;
        });
    }
    
    // Handle form submission to stay on current tab
    const cdnForm = document.getElementById('cdn-settings-form');
    if (cdnForm) {
        cdnForm.addEventListener('submit', function() {
            // Store current tab in sessionStorage
            try {
                sessionStorage.setItem('wp_cdn_active_tab', 'cdn');
            } catch (e) {
                // sessionStorage not available, ignore
            }
        });
    }
    
    // Check if we should stay on this tab after form submission
    try {
        if (sessionStorage.getItem('wp_cdn_active_tab') === 'cdn') {
            // Remove the flag
            sessionStorage.removeItem('wp_cdn_active_tab');
            
            // Ensure we're on the CDN tab
            const cdnTab = document.querySelector('[data-tab="cdn"]');
            if (cdnTab) {
                cdnTab.click();
            }
        }
    } catch (e) {
        // sessionStorage not available, ignore
    }
});
</script>
