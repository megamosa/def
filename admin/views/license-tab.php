<?php
/**
 * License Tab Template
 *
 * @package WP_CDN_Integration
 * @since 2.0.0
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Get license information
$license_manager = new CDN_Integration_License_Manager();
$license_info = $license_manager->get_license_info();
$is_pro = $license_manager->is_license_valid();

// Handle license actions
if (isset($_POST['license_action'])) {
    $action = sanitize_text_field($_POST['license_action']);
    
    if ($action === 'activate' && isset($_POST['license_key'])) {
        $license_key = sanitize_text_field($_POST['license_key']);
        $result = $license_manager->validate_license($license_key);
        
        if ($result['success']) {
            $license_info = $license_manager->get_license_info(); // Refresh info
            $is_pro = $license_manager->is_license_valid(); // Refresh status
            echo '<div class="notice notice-success"><p>' . esc_html($result['message']) . '</p></div>';
        } else {
            echo '<div class="notice notice-error"><p>' . esc_html($result['message']) . '</p></div>';
        }
    } elseif ($action === 'deactivate') {
        $result = $license_manager->deactivate_license();
        $license_info = $license_manager->get_license_info(); // Refresh info
        $is_pro = $license_manager->is_license_valid(); // Refresh status
        echo '<div class="notice notice-success"><p>' . esc_html($result['message']) . '</p></div>';
    }
}
?>

<div class="cdn-tab-panel" id="license-tab">
    <!-- License Status Card -->
    <div class="dashboard-card">
        <div class="card-header">
            <h2>
                <span class="dashicons dashicons-admin-network"></span>
                <?php esc_html_e('License Status', 'wp-cdn-integration'); ?>
            </h2>
        </div>
        <div class="card-content">
            <?php if ($is_pro): ?>
                <!-- Pro License Active -->
                <div class="cdn-status-card success">
                    <div class="cdn-status-icon">
                        <span class="dashicons dashicons-awards"></span>
                    </div>
                    <div class="cdn-status-content">
                        <h3 class="cdn-status-title">Pro License Active</h3>
                        <p class="cdn-status-description">
                            You have access to all premium features and priority support.
                        </p>
                        <div class="cdn-status-value">Active</div>
                        <div class="cdn-status-action">
                            <button class="cdn-button cdn-button-secondary" onclick="deactivateLicense()">
                                <span class="dashicons dashicons-dismiss"></span>
                                Deactivate License
                            </button>
                        </div>
                    </div>
                </div>
                
                <!-- License Details -->
                <div class="license-details" style="margin-top: 30px; padding: 20px; background: #f8fafc; border-radius: 12px; border: 1px solid #e5e7eb;">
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
            <?php else: ?>
                <!-- Free License -->
                <div class="cdn-status-card warning">
                    <div class="cdn-status-icon">
                        <span class="dashicons dashicons-admin-network"></span>
                    </div>
                    <div class="cdn-status-content">
                        <h3 class="cdn-status-title">Free License</h3>
                        <p class="cdn-status-description">
                            You're using the free version. Upgrade to PRO for unlimited features.
                        </p>
                        <div class="cdn-status-value">Free</div>
                        <div class="cdn-status-action">
                            <a href="https://wpfreecdn.com/" target="_blank" class="cdn-button cdn-button-primary">
                                <span class="dashicons dashicons-star-filled"></span>
                                Upgrade to PRO
                            </a>
                        </div>
                    </div>
                </div>
                
                <!-- License Activation Form -->
                <div class="license-activation" style="margin-top: 30px; padding: 30px; background: linear-gradient(135deg, #f8fafc 0%, #ffffff 100%); border-radius: 16px; border: 2px solid #e5e7eb; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);">
                    <div style="display: flex; align-items: center; gap: 12px; margin-bottom: 20px;">
                        <div style="width: 40px; height: 40px; background: linear-gradient(135deg, #6366f1 0%, #8b5cf6 100%); border-radius: 10px; display: flex; align-items: center; justify-content: center;">
                            <span class="dashicons dashicons-admin-network" style="color: white; font-size: 20px;"></span>
                        </div>
                        <h3 style="margin: 0; color: #1f2937; font-size: 20px; font-weight: 700;">Activate Pro License</h3>
                    </div>
                    <p style="color: #6b7280; margin-bottom: 25px; font-size: 16px; line-height: 1.6;">Enter your PRO license key to unlock premium features and get unlimited access.</p>
                    
                    <form id="license-activation-form">
                        <div style="display: flex; gap: 15px; align-items: end;">
                            <div style="flex: 1;">
                                <label for="license_key" style="display: block; font-weight: 600; color: #374151; margin-bottom: 8px; font-size: 14px;">License Key</label>
                                <div style="margin-bottom: 8px;">
                                    <button type="button" id="toggle-license-visibility-tab" style="background: none; border: none; color: #6366f1; cursor: pointer; font-size: 12px; padding: 0;">
                                        <span class="dashicons dashicons-visibility"></span> Show/Hide
                                    </button>
                                </div>
                                <input type="password" id="license_key" name="license_key" placeholder="Enter your PRO license key" 
                                       style="width: 100%; padding: 14px 18px; border: 2px solid #e5e7eb; border-radius: 10px; font-size: 15px; transition: all 0.2s; background: white; box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1); font-family: monospace; letter-spacing: 1px;"
                                       onfocus="this.style.borderColor='#6366f1'; this.style.boxShadow='0 0 0 3px rgba(99, 102, 241, 0.1)'"
                                       onblur="this.style.borderColor='#e5e7eb'; this.style.boxShadow='0 1px 3px rgba(0, 0, 0, 0.1)'"
                                       autocomplete="off"
                                       onchange="syncLicenseKey(this.value)" oninput="syncLicenseKey(this.value)">
                            </div>
                            <div style="display: flex; gap: 10px;">
                                <button type="submit" id="activate-license-btn" class="cdn-button cdn-button-primary" style="height: 52px; padding: 0 28px; background: linear-gradient(135deg, #6366f1 0%, #8b5cf6 100%); border: none; border-radius: 10px; font-weight: 600; font-size: 15px; box-shadow: 0 4px 6px -1px rgba(99, 102, 241, 0.3);">
                                    <span class="dashicons dashicons-yes-alt"></span>
                                    Activate License
                                </button>
                                <?php if ($license_info['is_valid'] || !empty($license_info['key'])): ?>
                                <button type="button" id="deactivate-license-btn" class="cdn-button cdn-button-secondary" style="height: 52px; padding: 0 28px; background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%); border: none; border-radius: 10px; font-weight: 600; font-size: 15px; box-shadow: 0 4px 6px -1px rgba(239, 68, 68, 0.3); color: white;" onclick="deactivateLicense()">
                                    <span class="dashicons dashicons-no-alt"></span>
                                    Deactivate License
                                </button>
                                <?php endif; ?>
                            </div>
                        </div>
                    </form>
                    
                    <div style="margin-top: 25px; padding: 20px; background: linear-gradient(135deg, #fef3c7 0%, #fde68a 100%); border: 2px solid #f59e0b; border-radius: 12px; box-shadow: 0 2px 4px rgba(245, 158, 11, 0.1);">
                        <div style="display: flex; align-items: center; gap: 12px;">
                            <div style="width: 32px; height: 32px; background: #f59e0b; border-radius: 8px; display: flex; align-items: center; justify-content: center;">
                                <span class="dashicons dashicons-info" style="color: white; font-size: 16px;"></span>
                            </div>
                            <p style="margin: 0; color: #92400e; font-size: 15px; line-height: 1.5;">
                                <strong>Don't have a license key?</strong> 
                                <a href="https://wpfreecdn.com/" target="_blank" style="color: #6366f1; text-decoration: none; font-weight: 600; margin-left: 8px;">
                                    Purchase PRO License →
                                </a>
                            </p>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Pro Features Comparison -->
    <?php if (!$is_pro): ?>
    <div class="dashboard-card">
        <div class="card-header">
            <div style="display: flex; align-items: center; gap: 12px;">
                <div style="width: 48px; height: 48px; background: linear-gradient(135deg, #6366f1 0%, #8b5cf6 100%); border-radius: 12px; display: flex; align-items: center; justify-content: center;">
                    <span class="dashicons dashicons-star-filled" style="color: white; font-size: 24px;"></span>
                </div>
                <h2 style="margin: 0; font-size: 24px; font-weight: 800; color: #1f2937;">
                    Free vs Pro Comparison
                </h2>
            </div>
        </div>
        <div class="card-content">
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap: 30px; margin-top: 20px;">
                <!-- Free Features -->
                <div style="padding: 30px; background: linear-gradient(135deg, #f8fafc 0%, #ffffff 100%); border-radius: 16px; border: 2px solid #e5e7eb; position: relative; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);">
                    <div style="position: absolute; top: -12px; left: 50%; transform: translateX(-50%); background: linear-gradient(135deg, #6b7280 0%, #9ca3af 100%); color: white; padding: 8px 20px; border-radius: 20px; font-size: 12px; font-weight: 700; text-transform: uppercase; box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);">Free</div>
                    <div style="text-align: center; margin-bottom: 25px;">
                        <div style="width: 60px; height: 60px; background: linear-gradient(135deg, #6b7280 0%, #9ca3af 100%); border-radius: 15px; display: flex; align-items: center; justify-content: center; margin: 0 auto 15px;">
                            <span class="dashicons dashicons-admin-users" style="color: white; font-size: 28px;"></span>
                        </div>
                        <h3 style="margin: 0; color: #1f2937; font-size: 22px; font-weight: 700;">Free Version</h3>
                    </div>
                    <ul style="list-style: none; padding: 0; margin: 20px 0;">
                        <li style="padding: 8px 0; color: #6b7280; display: flex; align-items: center;">
                            <span class="dashicons dashicons-yes-alt" style="color: #10b981; margin-right: 10px;"></span>
                            GitHub CDN Integration
                        </li>
                        <li style="padding: 8px 0; color: #6b7280; display: flex; align-items: center;">
                            <span class="dashicons dashicons-yes-alt" style="color: #10b981; margin-right: 10px;"></span>
                            5 CSS Files Upload
                        </li>
                        <li style="padding: 8px 0; color: #6b7280; display: flex; align-items: center;">
                            <span class="dashicons dashicons-yes-alt" style="color: #10b981; margin-right: 10px;"></span>
                            5 JavaScript Files
                        </li>
                        <li style="padding: 8px 0; color: #6b7280; display: flex; align-items: center;">
                            <span class="dashicons dashicons-yes-alt" style="color: #10b981; margin-right: 10px;"></span>
                            5 Image Files
                        </li>
                        <li style="padding: 8px 0; color: #6b7280; display: flex; align-items: center;">
                            <span class="dashicons dashicons-yes-alt" style="color: #10b981; margin-right: 10px;"></span>
                            URL Analyzer Tool
                        </li>
                        <li style="padding: 8px 0; color: #6b7280; display: flex; align-items: center;">
                            <span class="dashicons dashicons-yes-alt" style="color: #10b981; margin-right: 10px;"></span>
                            File Management
                        </li>
                        <li style="padding: 8px 0; color: #6b7280; display: flex; align-items: center;">
                            <span class="dashicons dashicons-yes-alt" style="color: #10b981; margin-right: 10px;"></span>
                            Community Support
                        </li>
                        <li style="padding: 8px 0; color: #ef4444; display: flex; align-items: center;">
                            <span class="dashicons dashicons-dismiss" style="color: #ef4444; margin-right: 10px;"></span>
                            Custom URLs (Pro Only)
                        </li>
                        <li style="padding: 8px 0; color: #ef4444; display: flex; align-items: center;">
                            <span class="dashicons dashicons-dismiss" style="color: #ef4444; margin-right: 10px;"></span>
                            Advanced Statistics
                        </li>
                    </ul>
                </div>
                
                <!-- Pro Features -->
                <div style="padding: 30px; background: linear-gradient(135deg, #6366f1 0%, #8b5cf6 100%); border-radius: 16px; border: 2px solid #6366f1; position: relative; color: white; box-shadow: 0 8px 25px -5px rgba(99, 102, 241, 0.3);">
                    <div style="position: absolute; top: -12px; left: 50%; transform: translateX(-50%); background: linear-gradient(135deg, #ffd700 0%, #ffed4e 100%); color: #1f2937; padding: 8px 20px; border-radius: 20px; font-size: 12px; font-weight: 700; text-transform: uppercase; box-shadow: 0 4px 6px rgba(255, 215, 0, 0.3);">Pro</div>
                    <div style="text-align: center; margin-bottom: 25px;">
                        <div style="width: 60px; height: 60px; background: rgba(255, 255, 255, 0.2); border-radius: 15px; display: flex; align-items: center; justify-content: center; margin: 0 auto 15px; backdrop-filter: blur(10px); border: 1px solid rgba(255, 255, 255, 0.3);">
                            <span class="dashicons dashicons-star-filled" style="color: white; font-size: 28px;"></span>
                        </div>
                        <h3 style="margin: 0; color: white; font-size: 22px; font-weight: 700;">Pro Version</h3>
                    </div>
                    <ul style="list-style: none; padding: 0; margin: 20px 0;">
                        <li style="padding: 8px 0; color: rgba(255,255,255,0.9); display: flex; align-items: center;">
                            <span class="dashicons dashicons-yes-alt" style="color: #10b981; margin-right: 10px;"></span>
                            Everything in Free Version
                        </li>
                        <li style="padding: 8px 0; color: rgba(255,255,255,0.9); display: flex; align-items: center;">
                            <span class="dashicons dashicons-yes-alt" style="color: #10b981; margin-right: 10px;"></span>
                            Unlimited CSS Files
                        </li>
                        <li style="padding: 8px 0; color: rgba(255,255,255,0.9); display: flex; align-items: center;">
                            <span class="dashicons dashicons-yes-alt" style="color: #10b981; margin-right: 10px;"></span>
                            Unlimited JavaScript Files
                        </li>
                        <li style="padding: 8px 0; color: rgba(255,255,255,0.9); display: flex; align-items: center;">
                            <span class="dashicons dashicons-yes-alt" style="color: #10b981; margin-right: 10px;"></span>
                            Unlimited Image Files
                        </li>
                        <li style="padding: 8px 0; color: rgba(255,255,255,0.9); display: flex; align-items: center;">
                            <span class="dashicons dashicons-yes-alt" style="color: #10b981; margin-right: 10px;"></span>
                            Custom URLs Management
                        </li>
                        <li style="padding: 8px 0; color: rgba(255,255,255,0.9); display: flex; align-items: center;">
                            <span class="dashicons dashicons-yes-alt" style="color: #10b981; margin-right: 10px;"></span>
                            Advanced Performance Analytics
                        </li>
                        <li style="padding: 8px 0; color: rgba(255,255,255,0.9); display: flex; align-items: center;">
                            <span class="dashicons dashicons-yes-alt" style="color: #10b981; margin-right: 10px;"></span>
                            Batch Processing
                        </li>
                        <li style="padding: 8px 0; color: rgba(255,255,255,0.9); display: flex; align-items: center;">
                            <span class="dashicons dashicons-yes-alt" style="color: #10b981; margin-right: 10px;"></span>
                            Priority Support
                        </li>
                        <li style="padding: 8px 0; color: rgba(255,255,255,0.9); display: flex; align-items: center;">
                            <span class="dashicons dashicons-yes-alt" style="color: #10b981; margin-right: 10px;"></span>
                            White-label Options
                        </li>
                        <li style="padding: 8px 0; color: rgba(255,255,255,0.9); display: flex; align-items: center;">
                            <span class="dashicons dashicons-yes-alt" style="color: #10b981; margin-right: 10px;"></span>
                            Auto WebP Conversion
                        </li>
                    </ul>
                    <?php if (!$license_info['is_valid']): ?>
                        <div style="text-align: center; margin-top: 30px;">
                            <a href="https://wpfreecdn.com/" target="_blank" class="cdn-button" style="background: linear-gradient(135deg, #ffd700 0%, #ffed4e 100%); color: #1f2937; border: none; padding: 16px 32px; border-radius: 12px; font-weight: 700; cursor: pointer; text-decoration: none; display: inline-flex; align-items: center; gap: 10px; font-size: 16px; box-shadow: 0 4px 15px rgba(255, 215, 0, 0.4); transition: all 0.2s;"
                               onmouseover="this.style.transform='translateY(-2px)'; this.style.boxShadow='0 6px 20px rgba(255, 215, 0, 0.5)'"
                               onmouseout="this.style.transform='translateY(0)'; this.style.boxShadow='0 4px 15px rgba(255, 215, 0, 0.4)'">
                                <span class="dashicons dashicons-star-filled"></span>
                                Upgrade Now - $49/lifetime
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Detailed Feature Comparison Table -->
            <div style="margin-top: 40px; background: #ffffff; border-radius: 16px; border: 1px solid #e5e7eb; overflow: hidden; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);">
                <div style="background: linear-gradient(135deg, #f8fafc 0%, #ffffff 100%); padding: 20px; border-bottom: 1px solid #e5e7eb;">
                    <h3 style="margin: 0; color: #1f2937; font-size: 20px; font-weight: 700; text-align: center;">Detailed Feature Comparison</h3>
                </div>
                <div style="overflow-x: auto;">
                    <table style="width: 100%; border-collapse: collapse; margin: 0;">
                        <thead>
                            <tr style="background: #f8fafc;">
                                <th style="padding: 16px; text-align: left; font-weight: 600; color: #374151; border-bottom: 1px solid #e5e7eb;">Feature</th>
                                <th style="padding: 16px; text-align: center; font-weight: 600; color: #6b7280; border-bottom: 1px solid #e5e7eb; width: 120px;">Free</th>
                                <th style="padding: 16px; text-align: center; font-weight: 600; color: #6366f1; border-bottom: 1px solid #e5e7eb; width: 120px;">Pro</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr style="border-bottom: 1px solid #f3f4f6;">
                                <td style="padding: 16px; font-weight: 500; color: #374151;">GitHub CDN Integration</td>
                                <td style="padding: 16px; text-align: center;"><span class="dashicons dashicons-yes-alt" style="color: #10b981; font-size: 20px;"></span></td>
                                <td style="padding: 16px; text-align: center;"><span class="dashicons dashicons-yes-alt" style="color: #10b981; font-size: 20px;"></span></td>
                            </tr>
                            <tr style="border-bottom: 1px solid #f3f4f6; background: #f9fafb;">
                                <td style="padding: 16px; font-weight: 500; color: #374151;">CSS Files Upload</td>
                                <td style="padding: 16px; text-align: center; color: #6b7280; font-weight: 600;">5 files</td>
                                <td style="padding: 16px; text-align: center; color: #10b981; font-weight: 600;">Unlimited</td>
                            </tr>
                            <tr style="border-bottom: 1px solid #f3f4f6;">
                                <td style="padding: 16px; font-weight: 500; color: #374151;">JavaScript Files Upload</td>
                                <td style="padding: 16px; text-align: center; color: #6b7280; font-weight: 600;">5 files</td>
                                <td style="padding: 16px; text-align: center; color: #10b981; font-weight: 600;">Unlimited</td>
                            </tr>
                            <tr style="border-bottom: 1px solid #f3f4f6; background: #f9fafb;">
                                <td style="padding: 16px; font-weight: 500; color: #374151;">Image Files Upload</td>
                                <td style="padding: 16px; text-align: center; color: #6b7280; font-weight: 600;">5 files</td>
                                <td style="padding: 16px; text-align: center; color: #10b981; font-weight: 600;">Unlimited</td>
                            </tr>
                            <tr style="border-bottom: 1px solid #f3f4f6;">
                                <td style="padding: 16px; font-weight: 500; color: #374151;">URL Analyzer Tool</td>
                                <td style="padding: 16px; text-align: center;"><span class="dashicons dashicons-yes-alt" style="color: #10b981; font-size: 20px;"></span></td>
                                <td style="padding: 16px; text-align: center;"><span class="dashicons dashicons-yes-alt" style="color: #10b981; font-size: 20px;"></span></td>
                            </tr>
                            <tr style="border-bottom: 1px solid #f3f4f6; background: #f9fafb;">
                                <td style="padding: 16px; font-weight: 500; color: #374151;">File Management</td>
                                <td style="padding: 16px; text-align: center;"><span class="dashicons dashicons-yes-alt" style="color: #10b981; font-size: 20px;"></span></td>
                                <td style="padding: 16px; text-align: center;"><span class="dashicons dashicons-yes-alt" style="color: #10b981; font-size: 20px;"></span></td>
                            </tr>
                            <tr style="border-bottom: 1px solid #f3f4f6;">
                                <td style="padding: 16px; font-weight: 500; color: #374151;">Custom URLs Management</td>
                                <td style="padding: 16px; text-align: center;"><span class="dashicons dashicons-dismiss" style="color: #ef4444; font-size: 20px;"></span></td>
                                <td style="padding: 16px; text-align: center;"><span class="dashicons dashicons-yes-alt" style="color: #10b981; font-size: 20px;"></span></td>
                            </tr>
                            <tr style="border-bottom: 1px solid #f3f4f6; background: #f9fafb;">
                                <td style="padding: 16px; font-weight: 500; color: #374151;">Advanced Performance Analytics</td>
                                <td style="padding: 16px; text-align: center;"><span class="dashicons dashicons-dismiss" style="color: #ef4444; font-size: 20px;"></span></td>
                                <td style="padding: 16px; text-align: center;"><span class="dashicons dashicons-yes-alt" style="color: #10b981; font-size: 20px;"></span></td>
                            </tr>
                            <tr style="border-bottom: 1px solid #f3f4f6;">
                                <td style="padding: 16px; font-weight: 500; color: #374151;">Batch Processing</td>
                                <td style="padding: 16px; text-align: center;"><span class="dashicons dashicons-dismiss" style="color: #ef4444; font-size: 20px;"></span></td>
                                <td style="padding: 16px; text-align: center;"><span class="dashicons dashicons-yes-alt" style="color: #10b981; font-size: 20px;"></span></td>
                            </tr>
                            <tr style="border-bottom: 1px solid #f3f4f6; background: #f9fafb;">
                                <td style="padding: 16px; font-weight: 500; color: #374151;">Support Level</td>
                                <td style="padding: 16px; text-align: center; color: #6b7280; font-weight: 600;">Community</td>
                                <td style="padding: 16px; text-align: center; color: #10b981; font-weight: 600;">Priority</td>
                            </tr>
                            <tr style="background: #f9fafb;">
                                <td style="padding: 16px; font-weight: 500; color: #374151;">White-label Options</td>
                                <td style="padding: 16px; text-align: center;"><span class="dashicons dashicons-dismiss" style="color: #ef4444; font-size: 20px;"></span></td>
                                <td style="padding: 16px; text-align: center;"><span class="dashicons dashicons-yes-alt" style="color: #10b981; font-size: 20px;"></span></td>
                            </tr>
                            <tr style="border-bottom: 1px solid #f3f4f6;">
                                <td style="padding: 16px; font-weight: 500; color: #374151;">Auto WebP Conversion</td>
                                <td style="padding: 16px; text-align: center;"><span class="dashicons dashicons-dismiss" style="color: #ef4444; font-size: 20px;"></span></td>
                                <td style="padding: 16px; text-align: center;"><span class="dashicons dashicons-yes-alt" style="color: #10b981; font-size: 20px;"></span></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
            
            <!-- Why Upgrade Section -->
            <div style="margin-top: 40px; background: linear-gradient(135deg, #f0f9ff 0%, #e0f2fe 100%); border-radius: 16px; border: 1px solid #0ea5e9; padding: 30px; text-align: center;">
                <div style="margin-bottom: 25px;">
                    <div style="width: 60px; height: 60px; background: linear-gradient(135deg, #0ea5e9 0%, #0284c7 100%); border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 20px; box-shadow: 0 8px 25px rgba(14, 165, 233, 0.3);">
                        <span class="dashicons dashicons-lightbulb" style="color: white; font-size: 28px;"></span>
                    </div>
                    <h3 style="margin: 0 0 15px 0; color: #0c4a6e; font-size: 24px; font-weight: 700;">Why Upgrade to Pro?</h3>
                    <p style="margin: 0; color: #075985; font-size: 16px; line-height: 1.6; max-width: 600px; margin: 0 auto;">Unlock the full potential of your WordPress site with unlimited CDN capabilities and advanced performance optimization tools.</p>
                </div>
                
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px; margin-top: 30px;">
                    <div style="background: white; border-radius: 12px; padding: 20px; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1); border: 1px solid #e5e7eb;">
                        <div style="width: 40px; height: 40px; background: linear-gradient(135deg, #10b981 0%, #059669 100%); border-radius: 8px; display: flex; align-items: center; justify-content: center; margin: 0 auto 15px;">
                            <span class="dashicons dashicons-performance" style="color: white; font-size: 20px;"></span>
                        </div>
                        <h4 style="margin: 0 0 10px 0; color: #1f2937; font-size: 16px; font-weight: 600;">Unlimited Performance</h4>
                        <p style="margin: 0; color: #6b7280; font-size: 14px; line-height: 1.5;">Upload unlimited CSS, JS, and image files for maximum site optimization.</p>
                    </div>
                    
                    <div style="background: white; border-radius: 12px; padding: 20px; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1); border: 1px solid #e5e7eb;">
                        <div style="width: 40px; height: 40px; background: linear-gradient(135deg, #8b5cf6 0%, #7c3aed 100%); border-radius: 8px; display: flex; align-items: center; justify-content: center; margin: 0 auto 15px;">
                            <span class="dashicons dashicons-chart-bar" style="color: white; font-size: 20px;"></span>
                        </div>
                        <h4 style="margin: 0 0 10px 0; color: #1f2937; font-size: 16px; font-weight: 600;">Advanced Analytics</h4>
                        <p style="margin: 0; color: #6b7280; font-size: 14px; line-height: 1.5;">Get detailed performance insights and optimization recommendations.</p>
                    </div>
                    
                    <div style="background: white; border-radius: 12px; padding: 20px; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1); border: 1px solid #e5e7eb;">
                        <div style="width: 40px; height: 40px; background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%); border-radius: 8px; display: flex; align-items: center; justify-content: center; margin: 0 auto 15px;">
                            <span class="dashicons dashicons-admin-tools" style="color: white; font-size: 20px;"></span>
                        </div>
                        <h4 style="margin: 0 0 10px 0; color: #1f2937; font-size: 16px; font-weight: 600;">Professional Tools</h4>
                        <p style="margin: 0; color: #6b7280; font-size: 14px; line-height: 1.5;">Access custom URL management and batch processing capabilities.</p>
                    </div>
                </div>
                
                <div style="margin-top: 30px;">
                    <a href="https://wpfreecdn.com/" target="_blank" style="background: linear-gradient(135deg, #0ea5e9 0%, #0284c7 100%); color: white; border: none; padding: 16px 40px; border-radius: 12px; font-weight: 700; text-decoration: none; display: inline-flex; align-items: center; gap: 10px; font-size: 16px; box-shadow: 0 8px 25px rgba(14, 165, 233, 0.4); transition: all 0.3s ease;" onmouseover="this.style.transform='translateY(-2px)'; this.style.boxShadow='0 12px 30px rgba(14, 165, 233, 0.5)'" onmouseout="this.style.transform='translateY(0)'; this.style.boxShadow='0 8px 25px rgba(14, 165, 233, 0.4)'">
                        <span class="dashicons dashicons-star-filled"></span>
                        Upgrade to Pro - $49 Lifetime
                    </a>
                </div>
            </div>
            
            <!-- Success Stories Section -->
            <div style="margin-top: 40px; background: #ffffff; border-radius: 16px; border: 1px solid #e5e7eb; padding: 30px; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);">
                <div style="text-align: center; margin-bottom: 30px;">
                    <h3 style="margin: 0 0 10px 0; color: #1f2937; font-size: 22px; font-weight: 700;">Success Stories</h3>
                    <p style="margin: 0; color: #6b7280; font-size: 16px;">See how Pro users are achieving amazing results</p>
                </div>
                
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 25px;">
                    <div style="background: #f8fafc; border-radius: 12px; padding: 25px; border-left: 4px solid #10b981;">
                        <div style="display: flex; align-items: center; margin-bottom: 15px;">
                            <div style="width: 40px; height: 40px; background: linear-gradient(135deg, #10b981 0%, #059669 100%); border-radius: 50%; display: flex; align-items: center; justify-content: center; margin-right: 12px;">
                                <span style="color: white; font-weight: 700; font-size: 16px;">A</span>
                            </div>
                            <div>
                                <h4 style="margin: 0; color: #1f2937; font-size: 16px; font-weight: 600;">Ahmed M.</h4>
                                <p style="margin: 0; color: #6b7280; font-size: 14px;">E-commerce Store Owner</p>
                            </div>
                        </div>
                        <p style="margin: 0; color: #374151; font-size: 15px; line-height: 1.6; font-style: italic;">"Pro version reduced my site load time by 60%! The unlimited file uploads and advanced analytics helped me optimize my store perfectly."</p>
                    </div>
                    
                    <div style="background: #f8fafc; border-radius: 12px; padding: 25px; border-left: 4px solid #8b5cf6;">
                        <div style="display: flex; align-items: center; margin-bottom: 15px;">
                            <div style="width: 40px; height: 40px; background: linear-gradient(135deg, #8b5cf6 0%, #7c3aed 100%); border-radius: 50%; display: flex; align-items: center; justify-content: center; margin-right: 12px;">
                                <span style="color: white; font-weight: 700; font-size: 16px;">S</span>
                            </div>
                            <div>
                                <h4 style="margin: 0; color: #1f2937; font-size: 16px; font-weight: 600;">Sarah K.</h4>
                                <p style="margin: 0; color: #6b7280; font-size: 14px;">WordPress Developer</p>
                            </div>
                        </div>
                        <p style="margin: 0; color: #374151; font-size: 15px; line-height: 1.6; font-style: italic;">"The custom URL management and batch processing features saved me hours of work. My clients love the performance improvements!"</p>
                    </div>
                    
                    <div style="background: #f8fafc; border-radius: 12px; padding: 25px; border-left: 4px solid #f59e0b;">
                        <div style="display: flex; align-items: center; margin-bottom: 15px;">
                            <div style="width: 40px; height: 40px; background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%); border-radius: 50%; display: flex; align-items: center; justify-content: center; margin-right: 12px;">
                                <span style="color: white; font-weight: 700; font-size: 16px;">M</span>
                            </div>
                            <div>
                                <h4 style="margin: 0; color: #1f2937; font-size: 16px; font-weight: 600;">Mohamed R.</h4>
                                <p style="margin: 0; color: #6b7280; font-size: 14px;">Blog Owner</p>
                            </div>
                        </div>
                        <p style="margin: 0; color: #374151; font-size: 15px; line-height: 1.6; font-style: italic;">"Best investment I made for my blog! The advanced analytics helped me understand my site's performance and optimize accordingly."</p>
                    </div>
                </div>
            </div>
            
            <!-- FAQ Section -->
            <div style="margin-top: 40px; background: #ffffff; border-radius: 16px; border: 1px solid #e5e7eb; padding: 30px; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);">
                <div style="text-align: center; margin-bottom: 30px;">
                    <h3 style="margin: 0 0 10px 0; color: #1f2937; font-size: 22px; font-weight: 700;">Frequently Asked Questions</h3>
                    <p style="margin: 0; color: #6b7280; font-size: 16px;">Everything you need to know about upgrading to Pro</p>
                </div>
                
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(400px, 1fr)); gap: 25px;">
                    <div style="background: #f8fafc; border-radius: 12px; padding: 25px; border: 1px solid #e5e7eb;">
                        <h4 style="margin: 0 0 15px 0; color: #1f2937; font-size: 18px; font-weight: 600; display: flex; align-items: center;">
                            <span class="dashicons dashicons-help" style="color: #6366f1; margin-right: 10px; font-size: 20px;"></span>
                            What's included in the Pro version?
                        </h4>
                        <p style="margin: 0; color: #6b7280; font-size: 15px; line-height: 1.6;">Pro version includes unlimited file uploads, custom URL management, advanced performance analytics, batch processing, priority support, and white-label options.</p>
                    </div>
                    
                    <div style="background: #f8fafc; border-radius: 12px; padding: 25px; border: 1px solid #e5e7eb;">
                        <h4 style="margin: 0 0 15px 0; color: #1f2937; font-size: 18px; font-weight: 600; display: flex; align-items: center;">
                            <span class="dashicons dashicons-money-alt" style="color: #10b981; margin-right: 10px; font-size: 20px;"></span>
                            Is it a one-time payment?
                        </h4>
                        <p style="margin: 0; color: #6b7280; font-size: 15px; line-height: 1.6;">Yes! Pro version is a one-time payment of $49 for lifetime access. No monthly or yearly subscriptions required.</p>
                    </div>
                    
                    <div style="background: #f8fafc; border-radius: 12px; padding: 25px; border: 1px solid #e5e7eb;">
                        <h4 style="margin: 0 0 15px 0; color: #1f2937; font-size: 18px; font-weight: 600; display: flex; align-items: center;">
                            <span class="dashicons dashicons-shield" style="color: #f59e0b; margin-right: 10px; font-size: 20px;"></span>
                            Can I use it on multiple sites?
                        </h4>
                        <p style="margin: 0; color: #6b7280; font-size: 15px; line-height: 1.6;">Pro license allows use on one site. For multiple sites, you'll need separate licenses or consider our Enterprise plan.</p>
                    </div>
                    
                    <div style="background: #f8fafc; border-radius: 12px; padding: 25px; border: 1px solid #e5e7eb;">
                        <h4 style="margin: 0 0 15px 0; color: #1f2937; font-size: 18px; font-weight: 600; display: flex; align-items: center;">
                            <span class="dashicons dashicons-undo" style="color: #ef4444; margin-right: 10px; font-size: 20px;"></span>
                            What if I'm not satisfied?
                        </h4>
                        <p style="margin: 0; color: #6b7280; font-size: 15px; line-height: 1.6;">We offer a 30-day money-back guarantee. If you're not completely satisfied, we'll refund your purchase.</p>
                    </div>
                </div>
            </div>
            
            <!-- Final Call to Action -->
            <div style="margin-top: 40px; background: linear-gradient(135deg, #1f2937 0%, #374151 100%); border-radius: 16px; padding: 40px; text-align: center; color: white; position: relative; overflow: hidden;">
                <div style="position: absolute; top: -50%; left: -50%; width: 200%; height: 200%; background: radial-gradient(circle, rgba(99, 102, 241, 0.1) 0%, transparent 70%); animation: rotate 20s linear infinite;"></div>
                <div style="position: relative; z-index: 1;">
                    <div style="width: 80px; height: 80px; background: linear-gradient(135deg, #6366f1 0%, #8b5cf6 100%); border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 25px; box-shadow: 0 15px 35px rgba(99, 102, 241, 0.4);">
                        <span class="dashicons dashicons-star-filled" style="color: white; font-size: 36px;"></span>
                    </div>
                    <h3 style="margin: 0 0 15px 0; color: white; font-size: 28px; font-weight: 700;">Ready to Supercharge Your Site?</h3>
                    <p style="margin: 0 0 30px 0; color: rgba(255, 255, 255, 0.9); font-size: 18px; line-height: 1.6; max-width: 600px; margin: 0 auto 30px;">Join thousands of satisfied users who have already upgraded to Pro and are experiencing faster, more optimized websites.</p>
                    
                    <div style="display: flex; gap: 20px; justify-content: center; align-items: center; flex-wrap: wrap;">
                        <a href="https://wpfreecdn.com/" target="_blank" style="background: linear-gradient(135deg, #ffd700 0%, #ffed4e 100%); color: #1f2937; border: none; padding: 18px 45px; border-radius: 12px; font-weight: 700; text-decoration: none; display: inline-flex; align-items: center; gap: 12px; font-size: 18px; box-shadow: 0 8px 25px rgba(255, 215, 0, 0.4); transition: all 0.3s ease;" onmouseover="this.style.transform='translateY(-3px)'; this.style.boxShadow='0 12px 30px rgba(255, 215, 0, 0.5)'" onmouseout="this.style.transform='translateY(0)'; this.style.boxShadow='0 8px 25px rgba(255, 215, 0, 0.4)'">
                            <span class="dashicons dashicons-star-filled"></span>
                            Upgrade to Pro - $49
                        </a>
                        
                        <div style="display: flex; align-items: center; gap: 8px; color: rgba(255, 255, 255, 0.8); font-size: 14px;">
                            <span class="dashicons dashicons-shield" style="color: #10b981;"></span>
                            <span>30-day money-back guarantee</span>
                        </div>
                    </div>
                    
                    <div style="margin-top: 25px; padding: 20px; background: rgba(255, 255, 255, 0.1); border-radius: 12px; backdrop-filter: blur(10px); border: 1px solid rgba(255, 255, 255, 0.2);">
                        <p style="margin: 0; color: rgba(255, 255, 255, 0.9); font-size: 14px; line-height: 1.5;">
                            <strong>Limited Time Offer:</strong> Get lifetime access to all Pro features for just $49. 
                            <br>No monthly fees, no hidden costs, no strings attached.
                        </p>
                    </div>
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

// License activation
const licenseForm = document.getElementById('license-activation-form');
if (licenseForm) {
    licenseForm.addEventListener('submit', function(e) {
    e.preventDefault();
    
    // Check if wpCdnAdmin is available
    if (typeof wpCdnAdmin === 'undefined') {
        console.error('wpCdnAdmin is not defined');
        console.error('Available globals:', Object.keys(window).filter(key => key.includes('wp') || key.includes('ajax')));
        showLicenseMessage('Admin configuration not loaded. Please refresh the page.', 'error');
        return;
    }
    
    console.log('wpCdnAdmin is available:', wpCdnAdmin);
    console.log('wpCdnAdmin.ajaxUrl:', wpCdnAdmin.ajaxUrl);
    console.log('wpCdnAdmin.nonce:', wpCdnAdmin.nonce);
    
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
    formData.append('nonce', wpCdnAdmin.nonce);
    
    console.log('License activation request:', {
        action: 'cdn_activate_license',
        license_key: licenseKey,
        nonce: wpCdnAdmin.nonce,
        ajaxUrl: wpCdnAdmin.ajaxUrl
    });
    
    fetch(wpCdnAdmin.ajaxUrl, {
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
        if (data.success) {
            showLicenseMessage(data.data?.message || data.message || 'License activated successfully!', 'success');
            // Reload page to show updated license status
            setTimeout(() => {
                location.reload();
            }, 2000);
        } else {
            showLicenseMessage(data.data?.message || data.message || 'License activation failed!', 'error');
        }
    })
    .catch(error => {
        console.error('License activation error:', error);
        console.error('Error details:', {
            message: error.message,
            stack: error.stack,
            response: error.response
        });
        showLicenseMessage('Network error: ' + (error.message || 'Unknown error occurred'), 'error');
    })
    .finally(() => {
        button.innerHTML = originalText;
        button.disabled = false;
    });
});
}

// License deactivation
function deactivateLicense() {
    // Check if wpCdnAdmin is available
    if (typeof wpCdnAdmin === 'undefined') {
        showLicenseMessage('Admin configuration not loaded. Please refresh the page.', 'error');
        return;
    }
    
    if (confirm('Are you sure you want to deactivate your PRO license?')) {
        const formData = new FormData();
        formData.append('action', 'cdn_deactivate_license');
        formData.append('nonce', wpCdnAdmin.nonce);
        
        fetch(wpCdnAdmin.ajaxUrl, {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showLicenseMessage(data.data?.message || data.message || 'License deactivated successfully!', 'success');
                // Reload page to show updated license status
                setTimeout(() => {
                    location.reload();
                }, 2000);
            } else {
                showLicenseMessage(data.data?.message || data.message || 'License deactivation failed!', 'error');
            }
        })
        .catch(error => {
            console.error('License deactivation error:', error);
            showLicenseMessage('Network error: ' + (error.message || 'Unknown error occurred'), 'error');
        });
    }
}

// Show license message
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
    @keyframes rotate {
        0% { transform: rotate(0deg); }
        100% { transform: rotate(360deg); }
    }
    @keyframes pulse {
        0%, 100% { transform: scale(1); }
        50% { transform: scale(1.05); }
    }
    @keyframes glow {
        0%, 100% { box-shadow: 0 0 5px rgba(99, 102, 241, 0.5); }
        50% { box-shadow: 0 0 20px rgba(99, 102, 241, 0.8); }
    }
    @keyframes float {
        0%, 100% { transform: translateY(0px); }
        50% { transform: translateY(-10px); }
    }
    @keyframes shimmer {
        0% { transform: translateX(-100%); }
        100% { transform: translateX(100%); }
    }
    @keyframes sparkle {
        0%, 100% { opacity: 0; transform: scale(0); }
        50% { opacity: 1; transform: scale(1); }
    }
    @keyframes gradient-shift {
        0%, 100% { 
            background: linear-gradient(135deg, #667eea 0%, #764ba2 50%, #f093fb 100%);
            -webkit-background-clip: text;
            background-clip: text;
        }
        50% { 
            background: linear-gradient(135deg, #f093fb 0%, #667eea 50%, #764ba2 100%);
            -webkit-background-clip: text;
            background-clip: text;
        }
    }
    @keyframes pulse-border {
        0%, 100% { 
            border-color: rgba(255, 255, 255, 0.2);
            box-shadow: 0 20px 40px rgba(255, 107, 107, 0.3);
        }
        50% { 
            border-color: rgba(255, 255, 255, 0.6);
            box-shadow: 0 20px 40px rgba(255, 107, 107, 0.3), 0 0 30px rgba(255, 107, 107, 0.5);
        }
    }
    @keyframes bounce {
        0%, 20%, 50%, 80%, 100% { transform: translateY(0); }
        40% { transform: translateY(-10px); }
        60% { transform: translateY(-5px); }
    }
    @keyframes blink {
        0%, 50% { opacity: 1; }
        51%, 100% { opacity: 0.5; }
    }
`;
document.head.appendChild(style);

// Function to sync license key between License Tab and License Settings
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
    
    // Sync with License Settings page if it's open
    if (window.opener && window.opener.document) {
        var licenseSettingsInput = window.opener.document.getElementById('license_key');
        if (licenseSettingsInput) {
            licenseSettingsInput.value = value;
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
        var licenseInput = document.getElementById('license_key');
        if (licenseInput && !licenseInput.value) {
            licenseInput.value = storedKey;
        }
    }
    
    // Toggle license key visibility
    var toggleBtn = document.getElementById('toggle-license-visibility-tab');
    var licenseInput = document.getElementById('license_key');
    
    if (toggleBtn && licenseInput) {
        toggleBtn.addEventListener('click', function() {
            if (licenseInput.type === 'password') {
                licenseInput.type = 'text';
                toggleBtn.innerHTML = '<span class="dashicons dashicons-hidden"></span> Hide';
            } else {
                licenseInput.type = 'password';
                toggleBtn.innerHTML = '<span class="dashicons dashicons-visibility"></span> Show';
            }
        });
    }
});
</script>
