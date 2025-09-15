<?php
/**
 * Upgrade Prompts View
 * 
 * @package WP_CDN_Integration
 * @since 2.0.0
 */

if (!defined('ABSPATH')) {
    exit;
}

// Get license manager instance
$license_manager = new CDN_Integration_License_Manager();
$freemium_features = new CDN_Integration_Freemium_Features();

// Get current license info
$license_info = $license_manager->get_license_info();
$usage_stats = $freemium_features->get_usage_stats();
?>

<?php if (!$license_info['is_valid']): ?>
<div class="wp-cdn-upgrade-prompts">
    
    <!-- Usage Limit Reached Modal -->
    <div id="usage-limit-modal" class="wp-cdn-modal" style="display: none;">
        <div class="modal-overlay"></div>
        <div class="modal-content">
            <div class="modal-header">
                <h3><?php _e('Free Version Limit Reached', 'wp-cdn-integration'); ?></h3>
                <button type="button" class="modal-close">&times;</button>
            </div>
            <div class="modal-body">
                <div class="limit-reached-content">
                    <div class="limit-icon">
                        <span class="dashicons dashicons-warning"></span>
                    </div>
                    <div class="limit-message">
                        <h4 id="limit-message-title"><?php _e('File Limit Reached', 'wp-cdn-integration'); ?></h4>
                        <p id="limit-message-text"><?php _e('You have reached the maximum number of files allowed in the free version.', 'wp-cdn-integration'); ?></p>
                    </div>
                </div>
                
                <div class="upgrade-benefits">
                    <h4><?php _e('Upgrade to Pro and get:', 'wp-cdn-integration'); ?></h4>
                    <ul>
                        <li><span class="dashicons dashicons-yes"></span> <?php _e('Unlimited file uploads', 'wp-cdn-integration'); ?></li>
                        <li><span class="dashicons dashicons-yes"></span> <?php _e('Custom URL management', 'wp-cdn-integration'); ?></li>
                        <li><span class="dashicons dashicons-yes"></span> <?php _e('Batch processing', 'wp-cdn-integration'); ?></li>
                        <li><span class="dashicons dashicons-yes"></span> <?php _e('Advanced analytics', 'wp-cdn-integration'); ?></li>
                        <li><span class="dashicons dashicons-yes"></span> <?php _e('Priority support', 'wp-cdn-integration'); ?></li>
                    </ul>
                </div>
            </div>
            <div class="modal-footer">
                <a href="<?php echo esc_url($license_manager->get_upgrade_url()); ?>" class="button button-primary button-large" target="_blank">
                    <span class="dashicons dashicons-star-filled"></span>
                    <?php _e('Upgrade to Pro', 'wp-cdn-integration'); ?>
                </a>
                <button type="button" class="button button-secondary modal-close">
                    <?php _e('Maybe Later', 'wp-cdn-integration'); ?>
                </button>
            </div>
        </div>
    </div>
    
    <!-- Pro Feature Locked Modal -->
    <div id="pro-feature-modal" class="wp-cdn-modal" style="display: none;">
        <div class="modal-overlay"></div>
        <div class="modal-content">
            <div class="modal-header">
                <h3><?php _e('Pro Feature', 'wp-cdn-integration'); ?></h3>
                <button type="button" class="modal-close">&times;</button>
            </div>
            <div class="modal-body">
                <div class="pro-feature-content">
                    <div class="pro-feature-icon">
                        <span class="dashicons dashicons-lock"></span>
                    </div>
                    <div class="pro-feature-message">
                        <h4 id="pro-feature-title"><?php _e('Feature Locked', 'wp-cdn-integration'); ?></h4>
                        <p id="pro-feature-text"><?php _e('This feature is available in the Pro version only.', 'wp-cdn-integration'); ?></p>
                    </div>
                </div>
                
                <div class="pro-feature-benefits">
                    <h4><?php _e('Unlock with Pro:', 'wp-cdn-integration'); ?></h4>
                    <ul id="pro-feature-benefits-list">
                        <!-- Benefits will be populated by JavaScript -->
                    </ul>
                </div>
            </div>
            <div class="modal-footer">
                <a href="<?php echo esc_url($license_manager->get_upgrade_url()); ?>" class="button button-primary button-large" target="_blank">
                    <span class="dashicons dashicons-star-filled"></span>
                    <?php _e('Upgrade to Pro', 'wp-cdn-integration'); ?>
                </a>
                <button type="button" class="button button-secondary modal-close">
                    <?php _e('Close', 'wp-cdn-integration'); ?>
                </button>
            </div>
        </div>
    </div>
    
    <!-- Floating Upgrade Button -->
    <?php if (!$license_info['is_valid']): ?>
        <div class="wp-cdn-floating-upgrade">
            <a href="<?php echo esc_url($license_manager->get_upgrade_url()); ?>" class="floating-upgrade-btn" target="_blank">
                <span class="dashicons dashicons-star-filled"></span>
                <span class="upgrade-text"><?php _e('Upgrade to Pro', 'wp-cdn-integration'); ?></span>
            </a>
        </div>
    <?php endif; ?>
    
    <!-- Usage Warning Banner -->
    <?php if (!$license_info['is_valid']): ?>
        <?php
        $show_warning = false;
        $warning_type = '';
        $warning_message = '';
        
        foreach (array('css', 'js', 'image') as $type) {
            $stat = $usage_stats[$type];
            if ($stat['percentage'] >= 80) {
                $show_warning = true;
                $warning_type = $type;
                $warning_message = sprintf(
                    __('You\'re using %d of %d %s files (%.0f%%). Consider upgrading to Pro for unlimited files.', 'wp-cdn-integration'),
                    $stat['current'],
                    $stat['limit'],
                    strtoupper($type),
                    $stat['percentage']
                );
                break;
            }
        }
        ?>
        
        <?php if ($show_warning): ?>
            <div class="wp-cdn-usage-warning-banner">
                <div class="warning-content">
                    <span class="dashicons dashicons-warning"></span>
                    <span class="warning-message"><?php echo esc_html($warning_message); ?></span>
                    <a href="<?php echo esc_url($license_manager->get_upgrade_url()); ?>" class="button button-primary button-small" target="_blank">
                        <?php _e('Upgrade Now', 'wp-cdn-integration'); ?>
                    </a>
                </div>
                <button type="button" class="warning-dismiss">&times;</button>
            </div>
        <?php endif; ?>
    <?php endif; ?>
    
    <!-- Inline Upgrade Prompts -->
    <div class="wp-cdn-inline-prompts">
        <!-- File Upload Limits -->
        <div class="inline-prompt file-limit-prompt" style="display: none;">
            <div class="prompt-content">
                <span class="dashicons dashicons-info"></span>
                <div class="prompt-text">
                    <strong><?php _e('Free Version Limit', 'wp-cdn-integration'); ?></strong>
                    <span class="prompt-message"></span>
                </div>
                <a href="<?php echo esc_url($license_manager->get_upgrade_url()); ?>" class="button button-primary button-small" target="_blank">
                    <?php _e('Upgrade', 'wp-cdn-integration'); ?>
                </a>
            </div>
        </div>
        
        <!-- Custom URLs Feature -->
        <div class="inline-prompt custom-urls-prompt" style="display: none;">
            <div class="prompt-content">
                <span class="dashicons dashicons-lock"></span>
                <div class="prompt-text">
                    <strong><?php _e('Pro Feature', 'wp-cdn-integration'); ?></strong>
                    <span><?php _e('Custom URLs are available in Pro version only.', 'wp-cdn-integration'); ?></span>
                </div>
                <a href="<?php echo esc_url($license_manager->get_upgrade_url()); ?>" class="button button-primary button-small" target="_blank">
                    <?php _e('Upgrade', 'wp-cdn-integration'); ?>
                </a>
            </div>
        </div>
        
        <!-- Batch Processing Feature -->
        <div class="inline-prompt batch-processing-prompt" style="display: none;">
            <div class="prompt-content">
                <span class="dashicons dashicons-lock"></span>
                <div class="prompt-text">
                    <strong><?php _e('Pro Feature', 'wp-cdn-integration'); ?></strong>
                    <span><?php _e('Batch processing is available in Pro version only.', 'wp-cdn-integration'); ?></span>
                </div>
                <a href="<?php echo esc_url($license_manager->get_upgrade_url()); ?>" class="button button-primary button-small" target="_blank">
                    <?php _e('Upgrade', 'wp-cdn-integration'); ?>
                </a>
            </div>
        </div>
    </div>
</div>

<style>
/* Modal Styles */
.wp-cdn-modal {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    z-index: 999999;
    display: flex;
    align-items: center;
    justify-content: center;
}

.modal-overlay {
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0, 0, 0, 0.5);
}

.modal-content {
    position: relative;
    background: #fff;
    border-radius: 8px;
    box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
    max-width: 500px;
    width: 90%;
    max-height: 90vh;
    overflow-y: auto;
}

.modal-header {
    padding: 20px 20px 0 20px;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.modal-header h3 {
    margin: 0;
    font-size: 20px;
}

.modal-close {
    background: none;
    border: none;
    font-size: 24px;
    cursor: pointer;
    color: #666;
    padding: 0;
    width: 30px;
    height: 30px;
    display: flex;
    align-items: center;
    justify-content: center;
}

.modal-close:hover {
    color: #000;
}

.modal-body {
    padding: 20px;
}

.modal-footer {
    padding: 0 20px 20px 20px;
    display: flex;
    gap: 10px;
    justify-content: flex-end;
}

/* Limit Reached Content */
.limit-reached-content {
    display: flex;
    align-items: center;
    margin-bottom: 20px;
}

.limit-icon {
    margin-right: 15px;
}

.limit-icon .dashicons {
    font-size: 48px;
    color: #dba617;
}

.limit-message h4 {
    margin: 0 0 5px 0;
    color: #dba617;
}

.limit-message p {
    margin: 0;
    color: #666;
}

/* Pro Feature Content */
.pro-feature-content {
    display: flex;
    align-items: center;
    margin-bottom: 20px;
}

.pro-feature-icon {
    margin-right: 15px;
}

.pro-feature-icon .dashicons {
    font-size: 48px;
    color: #666;
}

.pro-feature-message h4 {
    margin: 0 0 5px 0;
    color: #333;
}

.pro-feature-message p {
    margin: 0;
    color: #666;
}

/* Benefits Lists */
.upgrade-benefits ul,
.pro-feature-benefits ul {
    list-style: none;
    padding: 0;
    margin: 0;
}

.upgrade-benefits li,
.pro-feature-benefits li {
    padding: 8px 0;
    display: flex;
    align-items: center;
}

.upgrade-benefits .dashicons,
.pro-feature-benefits .dashicons {
    color: #28a745;
    margin-right: 10px;
}

/* Floating Upgrade Button */
.wp-cdn-floating-upgrade {
    position: fixed;
    bottom: 20px;
    right: 20px;
    z-index: 9999;
}

.floating-upgrade-btn {
    display: flex;
    align-items: center;
    gap: 8px;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: #fff;
    text-decoration: none;
    padding: 12px 20px;
    border-radius: 25px;
    box-shadow: 0 4px 15px rgba(102, 126, 234, 0.4);
    transition: all 0.3s ease;
    font-weight: 500;
}

.floating-upgrade-btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 20px rgba(102, 126, 234, 0.6);
    color: #fff;
}

.floating-upgrade-btn .dashicons {
    font-size: 18px;
}

/* Usage Warning Banner */
.wp-cdn-usage-warning-banner {
    position: fixed;
    top: 32px;
    left: 0;
    right: 0;
    background: #fff3cd;
    border: 1px solid #ffeaa7;
    border-left: 4px solid #dba617;
    padding: 10px 20px;
    z-index: 9998;
    display: flex;
    align-items: center;
    justify-content: space-between;
}

.warning-content {
    display: flex;
    align-items: center;
    gap: 10px;
    flex: 1;
}

.warning-content .dashicons {
    color: #dba617;
    font-size: 20px;
}

.warning-message {
    color: #856404;
    font-weight: 500;
}

.warning-dismiss {
    background: none;
    border: none;
    font-size: 20px;
    color: #856404;
    cursor: pointer;
    padding: 0;
    width: 24px;
    height: 24px;
    display: flex;
    align-items: center;
    justify-content: center;
}

/* Inline Prompts */
.wp-cdn-inline-prompts {
    margin: 20px 0;
}

.inline-prompt {
    background: #f8f9fa;
    border: 1px solid #dee2e6;
    border-left: 4px solid #dba617;
    border-radius: 4px;
    padding: 15px;
    margin-bottom: 15px;
}

.prompt-content {
    display: flex;
    align-items: center;
    gap: 12px;
}

.prompt-content .dashicons {
    color: #dba617;
    font-size: 20px;
}

.prompt-text {
    flex: 1;
}

.prompt-text strong {
    display: block;
    color: #333;
    margin-bottom: 2px;
}

.prompt-text span {
    color: #666;
    font-size: 14px;
}

/* Responsive Design */
@media (max-width: 768px) {
    .modal-content {
        width: 95%;
        margin: 20px;
    }
    
    .modal-footer {
        flex-direction: column;
    }
    
    .modal-footer .button {
        width: 100%;
        margin-bottom: 10px;
    }
    
    .floating-upgrade-btn .upgrade-text {
        display: none;
    }
    
    .wp-cdn-usage-warning-banner {
        top: 46px;
        padding: 8px 15px;
    }
    
    .warning-content {
        flex-direction: column;
        align-items: flex-start;
        gap: 5px;
    }
    
    .prompt-content {
        flex-direction: column;
        align-items: flex-start;
        gap: 8px;
    }
    
    .prompt-content .button {
        align-self: flex-start;
    }
}
</style>

<script>
jQuery(document).ready(function($) {
    // Modal functionality
    $('.modal-close').on('click', function() {
        $(this).closest('.wp-cdn-modal').hide();
    });
    
    $('.modal-overlay').on('click', function() {
        $(this).closest('.wp-cdn-modal').hide();
    });
    
    // Warning banner dismiss
    $('.warning-dismiss').on('click', function() {
        $(this).closest('.wp-cdn-usage-warning-banner').fadeOut();
    });
    
    // Global functions for showing prompts
    window.showUsageLimitModal = function(fileType, current, limit) {
        const title = fileType.toUpperCase() + ' Files Limit Reached';
        const text = `You have reached the limit of ${limit} ${fileType.toUpperCase()} files in the free version.`;
        
        $('#limit-message-title').text(title);
        $('#limit-message-text').text(text);
        $('#usage-limit-modal').show();
    };
    
    window.showProFeatureModal = function(feature, benefits) {
        const titles = {
            'custom_urls': 'Custom URLs - Pro Feature',
            'batch_processing': 'Batch Processing - Pro Feature',
            'analytics': 'Advanced Analytics - Pro Feature'
        };
        
        const texts = {
            'custom_urls': 'Custom URL management is available in Pro version only.',
            'batch_processing': 'Batch processing is available in Pro version only.',
            'analytics': 'Advanced analytics is available in Pro version only.'
        };
        
        $('#pro-feature-title').text(titles[feature] || 'Pro Feature');
        $('#pro-feature-text').text(texts[feature] || 'This feature is available in Pro version only.');
        
        if (benefits && benefits.length > 0) {
            const benefitsList = benefits.map(benefit => 
                `<li><span class="dashicons dashicons-yes"></span> ${benefit}</li>`
            ).join('');
            $('#pro-feature-benefits-list').html(benefitsList);
        }
        
        $('#pro-feature-modal').show();
    };
    
    window.showInlinePrompt = function(type, message) {
        const prompt = $(`.${type}-prompt`);
        if (prompt.length) {
            if (message) {
                prompt.find('.prompt-message').text(message);
            }
            prompt.show();
        }
    };
    
    window.hideInlinePrompt = function(type) {
        $(`.${type}-prompt`).hide();
    };
    
    // Auto-hide floating button on scroll
    let lastScrollTop = 0;
    $(window).scroll(function() {
        const scrollTop = $(this).scrollTop();
        const floatingBtn = $('.wp-cdn-floating-upgrade');
        
        if (scrollTop > lastScrollTop && scrollTop > 100) {
            floatingBtn.fadeOut();
        } else {
            floatingBtn.fadeIn();
        }
        
        lastScrollTop = scrollTop;
    });
});
</script>
<?php endif; ?>
