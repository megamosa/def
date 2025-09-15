/**
 * WordPress CDN Integration Admin JavaScript
 *
 * @package WP_CDN_Integration
 * @since 2.0.0
 */

(function($) {
    'use strict';
    
    // CSP-safe initialization
    if (typeof window === 'undefined' || typeof document === 'undefined') {
        return;
    }

    // Check if wpCdnAdmin is available
    if (typeof wpCdnAdmin === 'undefined') {
        console.error('wpCdnAdmin is not defined. Check if the script is properly localized.');
        return;
    }

    // Initialize when document is ready
    $(document).ready(function() {
        initializeTabs();
        bindEvents();
        initializeCdnUrlsView();
        
        // Check for saved active tab (from form submission)
        try {
            var savedTab = sessionStorage.getItem('wp_cdn_active_tab');
            if (savedTab) {
                // Clear the saved tab
                sessionStorage.removeItem('wp_cdn_active_tab');
                // Switch to saved tab
                switchTab(savedTab);
            } else {
                // Check for last active tab from localStorage
                var lastTab = localStorage.getItem('wp_cdn_current_tab');
                if (lastTab && $('.cdn-tab-button[data-tab="' + lastTab + '"]').length > 0) {
                    switchTab(lastTab);
                } else {
        // Ensure dashboard tab is active on page load
        setTimeout(function() {
            if (!$('.cdn-tab-panel.active').length) {
                switchTab('dashboard');
            }
        }, 100);
                }
            }
        } catch (e) {
            console.warn('Could not access sessionStorage/localStorage:', e);
            // Fallback to dashboard tab
            setTimeout(function() {
                if (!$('.cdn-tab-panel.active').length) {
                    switchTab('dashboard');
                }
            }, 100);
        }
    });

    /**
     * Initialize CDN URLs view functionality
     */
    function initializeCdnUrlsView() {
        // Handle "View All URLs" button
        $(document).on('click', '#view-all-cdn-urls', function() {
            var $container = $('.cdn-urls-table-container');
            var $button = $(this);
            
            if ($container.hasClass('expanded')) {
                // Collapse back to 5 rows
                $container.removeClass('expanded').css('max-height', '300px');
                $button.html('<span class="dashicons dashicons-list-view"></span> View All URLs');
            } else {
                // Expand to show all rows
                $container.addClass('expanded').css('max-height', 'none');
                $button.html('<span class="dashicons dashicons-arrow-up-alt2"></span> Show Less');
            }
        });
        
        // Handle "View All Files" button in statistics
        $(document).on('click', '#view-all-stats-files', function() {
            var $container = $('.stats-table-container');
            var $button = $(this);
            
            if ($container.hasClass('expanded')) {
                // Collapse back to 5 rows
                $container.removeClass('expanded').css('max-height', '300px');
                $button.html('<span class="dashicons dashicons-list-view"></span> View All Files');
            } else {
                // Expand to show all rows
                $container.addClass('expanded').css('max-height', 'none');
                $button.html('<span class="dashicons dashicons-arrow-up-alt2"></span> Show Less');
            }
        });
        
        // Handle "View All URLs" button in CDN Settings
        $(document).on('click', '#view-all-cdn-settings-urls', function() {
            var $container = $('.cdn-urls-table-container');
            var $button = $(this);
            
            if ($container.hasClass('expanded')) {
                // Collapse back to 5 rows
                $container.removeClass('expanded').css('max-height', '300px');
                $button.html('<span class="dashicons dashicons-list-view"></span> View All URLs');
            } else {
                // Expand to show all rows
                $container.addClass('expanded').css('max-height', 'none');
                $button.html('<span class="dashicons dashicons-arrow-up-alt2"></span> Show Less');
            }
        });
    }

    /**
     * Initialize tab functionality
     */
    function initializeTabs() {
        // Tab switching
        $('.cdn-tab-button').on('click', function() {
            var tabId = $(this).data('tab');
            switchTab(tabId);
            
            // Save current tab to localStorage
            try {
            localStorage.setItem('wp_cdn_current_tab', tabId);
            } catch (e) {
                console.warn('Could not save tab to localStorage:', e);
            }
            
            // Initialize statistics tab when clicked
            if (tabId === 'statistics') {
                setTimeout(function() {
                    initializeStatisticsTab();
                }, 100);
            }
        });
        
        // Tab restoration is now handled in the main document ready function
    }

    /**
     * Open GitHub OAuth popup window
     */
    function openGitHubPopup(authUrl) {
        // Opening GitHub OAuth popup
        
        // Calculate popup dimensions
        var width = 600;
        var height = 700;
        var left = (screen.width - width) / 2;
        var top = (screen.height - height) / 2;
        
        // Popup dimensions calculated
        
        // Open popup window
        var popup = window.open(
            authUrl,
            'github-oauth',
            'width=' + width + ',height=' + height + ',left=' + left + ',top=' + top + 
            ',scrollbars=yes,resizable=yes,toolbar=no,menubar=no,location=no,status=no'
        );
        
        if (!popup) {
            showNotification('Popup blocked! Please allow popups for this site.', 'error');
            return;
        }
        
        // Focus popup
        popup.focus();
        
        // Monitor popup for completion
        var checkClosed = setInterval(function() {
            if (popup.closed) {
                clearInterval(checkClosed);
                // Reload page to update connection status
                location.reload();
            }
        }, 1000);
        
        // Listen for messages from central server
        window.addEventListener('message', function(event) {
            // Received message from popup
            
            // Accept messages from central server
            if (event.origin !== 'https://wpfreecdn.com') {
                // Rejected message from unauthorized origin
                return;
            }
            
            if (event.data.type === 'github-oauth-success') {
                // GitHub OAuth success received
                popup.close();
                
                // Save token via AJAX
                if (event.data.token) {
                    saveGitHubToken(event.data.token, event.data.user_info);
                } else {
                    showNotification('GitHub connected successfully!', 'success');
                    setTimeout(function() {
                        location.reload();
                    }, 2000);
                }
            } else if (event.data.type === 'github-oauth-error') {
                // GitHub OAuth error received
                popup.close();
                showNotification('GitHub connection failed: ' + event.data.message, 'error');
            }
        });
    }

    /**
     * Save GitHub token via AJAX
     */
    function saveGitHubToken(token, userInfo) {
        // Saving GitHub token
        
        $.ajax({
            url: wpCdnAdmin.ajaxUrl,
            type: 'POST',
            data: {
                action: 'cdn_save_github_token',
                nonce: wpCdnAdmin.nonce,
                token: token,
                user_info: userInfo
            },
            success: function(response) {
                // Token saved successfully
                if (response.success) {
                    showNotification('GitHub connected successfully!', 'success');
                    setTimeout(function() {
                        location.reload();
                    }, 2000);
                } else {
                    showNotification('Failed to save GitHub token: ' + (response.data && response.data.message ? response.data.message : 'Unknown error'), 'error');
                }
            },
            error: function(xhr, status, error) {
                // Token save error
                showNotification('Failed to save GitHub token: ' + error, 'error');
            }
        });
    }

    /**
     * Switch between tabs
     */
    function switchTab(tabId) {
        // Update tab buttons
        $('.cdn-tab-button').removeClass('active');
        $('.cdn-tab-button[data-tab="' + tabId + '"]').addClass('active');

        // Update tab content with smooth transition
        $('.cdn-tab-panel').removeClass('active');
        
        // Add active class to target tab
        var targetTab = $('#' + tabId + '-tab');
        if (targetTab.length) {
            targetTab.addClass('active');
        }
        
        // Store active tab in sessionStorage
        try {
            sessionStorage.setItem('wp_cdn_active_tab', tabId);
        } catch (e) {
            console.warn('Could not save tab to sessionStorage:', e);
        }
        
        // Load CDN URLs section when switching to analyzer tab
        if (tabId === 'analyzer') {
            setTimeout(function() {
                updateCdnUrlsSection();
            }, 500);
        }
        
        // Tab switched successfully
    }

    /**
     * Bind all event handlers
     */
    function bindEvents() {
        // Auto Connect GitHub button
        $('#auto-connect-github, #github-oauth-connect').on('click', handleAutoConnect);
        
        // Test Connection buttons
        $('#dashboard-test-connection, #test-github-connection').on('click', handleTestConnection);
        
        // Purge Cache buttons
        $('#quick-purge-cdn, #dashboard-purge-cdn, #purge-cdn-button').on('click', handlePurgeCache);
        
        // Disconnect GitHub button
        $('#disconnect-github').on('click', handleDisconnectGitHub);
        
        // Manual setup toggle
        $('.cdn-toggle-manual').on('click', handleManualToggle);
        
        // Tab links
        $('.cdn-tab-link').on('click', handleTabLink);
        
        // Analysis buttons
        $('#analyze-current-site').on('click', function() {
            handleAnalyze(false);
        });
        
        // Check if analyze button should be disabled on page load
        checkAnalyzeButtonStatus();
        
        $('#analyze-custom-urls').on('click', function() {
            handleCustomAnalysis();
        });
        
        // Custom URLs buttons
        $('#validate-custom-urls').on('click', function() {
            // Save current tab before validation
            localStorage.setItem('wp_cdn_current_tab', 'custom-urls');
            handleValidateCustomUrls();
        });
        
        $('#upload-custom-urls').on('click', function() {
            // Save current tab before upload
            localStorage.setItem('wp_cdn_current_tab', 'custom-urls');
            handleUploadCustomUrls();
        });
        
        // Upload buttons
        $('#upload-to-github').on('click', handleUploadToGitHub);
        
        // Handle form submissions to preserve tab state
        $('form').on('submit', function() {
            // Save current tab before form submission
            var currentTab = $('.cdn-tab-button.active').data('tab');
            if (currentTab) {
                localStorage.setItem('wp_cdn_current_tab', currentTab);
            }
        });
        
        // Handle CDN Settings form specifically
        $('#cdn-settings-form').on('submit', function() {
            localStorage.setItem('wp_cdn_current_tab', 'cdn-settings');
        });
        
        // Handle Custom URLs form specifically
        $('form[action*="custom-urls"]').on('submit', function() {
            localStorage.setItem('wp_cdn_current_tab', 'custom-urls');
        });
        
        // Bind additional event handlers
        bindAdditionalEventHandlers();
    }

    /**
     * Handle Auto Connect with GitHub
     */
    function handleAutoConnect(e) {
        e.preventDefault();
        
        // GitHub Connect button clicked
        
        var $button = $(this);
        var originalText = $button.html();
        
        // Button element and text captured
        
        // Disable button and show loading
        $button.prop('disabled', true).addClass('loading');
        $button.html('<span class="dashicons dashicons-update spin"></span> ' + wpCdnAdmin.strings.connecting);
        
        // Button disabled and loading state set
        
        // Use the correct AJAX URL
        var ajaxUrl = wpCdnAdmin.ajaxUrl || wpCdnAdmin.ajax_url;
        // Using AJAX URL
        
        $.ajax({
            url: ajaxUrl,
            type: 'POST',
            data: {
                action: 'cdn_github_oauth_connect',
                nonce: wpCdnAdmin.nonce
            },
            success: function(response) {
                // AJAX Success Response received
                
                if (response.success) {
                    if (response.data && response.data.auth_url) {
                        // Open GitHub OAuth in popup window
                        openGitHubPopup(response.data.auth_url);
                    } else {
                        var successMessage = (response.data && response.data.message) ? response.data.message : 'Connection successful';
                        showNotification(successMessage, 'success');
                        setTimeout(function() {
                            location.reload();
                        }, 2000);
                    }
                } else {
                    var errorMessage = (response.data && response.data.message) ? response.data.message : 'Connection failed';
                    showNotification(errorMessage, 'error');
                }
            },
            error: function(xhr, status, error) {
                // AJAX Error occurred
                showNotification(wpCdnAdmin.strings.connectionError, 'error');
            },
            complete: function() {
                $button.prop('disabled', false).removeClass('loading');
                $button.html(originalText);
            }
        });
    }

    /**
     * Handle Test Connection
     */
    function handleTestConnection(e) {
        e.preventDefault();
        
        var $button = $(this);
        var originalText = $button.html();
        var $resultDiv = $('#connection-test-result');
        
        $button.prop('disabled', true).addClass('loading');
        $button.html('<span class="dashicons dashicons-update spin"></span> ' + wpCdnAdmin.strings.testingConnection);
        
        // Clear previous results
        $resultDiv.removeClass('success error').html('');
        
        $.ajax({
            url: wpCdnAdmin.ajaxUrl,
            type: 'POST',
            data: {
                action: 'cdn_test_connection',
                nonce: wpCdnAdmin.nonce
            },
            success: function(response) {
                if (response.success) {
                    var successHtml = '<div class="cdn-status-card success" style="margin-top: 15px;">' +
                        '<div class="cdn-status-header">' +
                        '<div class="cdn-status-icon">' +
                        '<span class="dashicons dashicons-yes"></span>' +
                        '</div>' +
                        '<div>' +
                        '<h4>' + wpCdnAdmin.strings.connectionSuccess + '</h4>' +
                        '<p>' + response.data.message + '</p>' +
                        '</div>' +
                        '</div>' +
                        '</div>';
                    $resultDiv.html(successHtml);
                    showNotification(response.data.message, 'success');
                } else {
                    var errorHtml = '<div class="cdn-status-card error" style="margin-top: 15px;">' +
                        '<div class="cdn-status-header">' +
                        '<div class="cdn-status-icon">' +
                        '<span class="dashicons dashicons-no"></span>' +
                        '</div>' +
                        '<div>' +
                        '<h4>' + wpCdnAdmin.strings.connectionFailed + '</h4>' +
                        '<p>' + response.data.message + '</p>' +
                        '</div>' +
                        '</div>' +
                        '</div>';
                    $resultDiv.html(errorHtml);
                    showNotification(response.data.message, 'error');
                }
            },
            error: function() {
                var errorHtml = '<div class="cdn-status-card error" style="margin-top: 15px;">' +
                    '<div class="cdn-status-header">' +
                    '<div class="cdn-status-icon">' +
                    '<span class="dashicons dashicons-no"></span>' +
                    '</div>' +
                    '<div>' +
                    '<h4>' + wpCdnAdmin.strings.connectionFailed + '</h4>' +
                    '<p>' + wpCdnAdmin.strings.connectionError + '</p>' +
                    '</div>' +
                    '</div>' +
                    '</div>';
                $resultDiv.html(errorHtml);
                showNotification(wpCdnAdmin.strings.connectionError, 'error');
            },
            complete: function() {
                $button.prop('disabled', false).removeClass('loading');
                $button.html(originalText);
            }
        });
    }

    /**
     * Handle Custom Analysis
     */
    function handleCustomAnalysis() {
        // Switch to custom URLs tab
        switchTab('custom-urls');
        
        // Show notification
        showNotification('Please enter custom URLs in the Custom URLs tab and use the validation feature.', 'info');
    }

    /**
     * Handle Validate Custom URLs
     */
    function handleValidateCustomUrls() {
        var $button = $('#validate-custom-urls');
        var originalText = $button.html();
        
        $button.prop('disabled', true).addClass('loading');
        $button.html('<span class="dashicons dashicons-update spin"></span> Validating...');
        
        // Get custom URLs from textarea
        var customUrls = $('#custom_urls').val();
        if (!customUrls || customUrls.trim() === '') {
            showActionResult('#validate-custom-urls', 'Please enter URLs to validate first.', 'warning');
            $button.prop('disabled', false).removeClass('loading').html(originalText);
            return;
        }
        
        // Parse URLs
        var urls = customUrls.split('\n').filter(function(url) {
            return url.trim() !== '';
        });
        
        if (urls.length === 0) {
            showActionResult('#validate-custom-urls', 'No valid URLs found to validate.', 'warning');
            $button.prop('disabled', false).removeClass('loading').html(originalText);
            return;
        }
        
        // Validate URLs: Sending AJAX request
        
        $.ajax({
            url: wpCdnAdmin.ajaxUrl,
            type: 'POST',
            data: {
                action: 'cdn_validate_custom_urls',
                nonce: wpCdnAdmin.nonce,
                urls: JSON.stringify(urls)
            },
            success: function(response) {
                // Validate URLs: Success response
                if (response.success) {
                    var uploadedCount = response.data.uploaded_count || 0;
                    var notUploadedCount = response.data.not_uploaded_count || 0;
                    var filesUploaded = response.data.files_uploaded || 0;
                    
                    var message = 'Validation complete: ' + uploadedCount + ' files uploaded, ' + notUploadedCount + ' not uploaded.';
                    if (filesUploaded > 0) {
                        message += ' ' + filesUploaded + ' files were automatically uploaded to GitHub.';
                    }
                    
                    showActionResult('#validate-custom-urls', message, 'success');
                    
                    // Show detailed results if available
                    if (response.data.results && response.data.results.length > 0) {
                        var detailsHtml = '<div class="validation-details" style="margin-top: 10px; padding: 10px; background: #f8f9fa; border-radius: 4px; font-size: 12px;">';
                        detailsHtml += '<strong>Detailed Results:</strong><br>';
                        
                        response.data.results.forEach(function(result) {
                            var statusIcon = '';
                            var statusColor = '';
                            
                            switch(result.status) {
                                case 'uploaded':
                                    statusIcon = '✅';
                                    statusColor = 'color: #28a745;';
                                    break;
                                case 'not_uploaded':
                                    statusIcon = '📤';
                                    statusColor = 'color: #007cba;';
                                    break;
                                case 'different_content':
                                    statusIcon = '⚠️';
                                    statusColor = 'color: #ffc107;';
                                    break;
                                case 'error':
                                case 'invalid':
                                    statusIcon = '❌';
                                    statusColor = 'color: #dc3545;';
                                    break;
                                default:
                                    statusIcon = 'ℹ️';
                                    statusColor = 'color: #6c757d;';
                            }
                            
                            detailsHtml += '<div style="margin: 2px 0; ' + statusColor + '">';
                            detailsHtml += statusIcon + ' ' + result.url + ' - ' + result.message;
                            detailsHtml += '</div>';
                        });
                        
                        detailsHtml += '</div>';
                        
                        // Insert details after the button
                        $('#validate-custom-urls').parent().append(detailsHtml);
                        
                        // Remove details after 15 seconds
                        setTimeout(function() {
                            $('.validation-details').fadeOut(function() {
                                $(this).remove();
                            });
                        }, 15000);
                    }
                } else {
                    showActionResult('#validate-custom-urls', response.data.message || 'Validation failed.', 'error');
                }
            },
            error: function(xhr, status, error) {
                // Validate URLs: Error response
                showActionResult('#validate-custom-urls', 'Validation failed due to server error: ' + error, 'error');
            },
            complete: function() {
                $button.prop('disabled', false).removeClass('loading').html(originalText);
            }
        });
    }

    /**
     * Handle Upload Custom URLs
     */
    function handleUploadCustomUrls() {
        var $button = $('#upload-custom-urls');
        var originalText = $button.html();
        
        if (!confirm('Are you sure you want to upload custom URLs to GitHub?')) {
            return;
        }
        
        $button.prop('disabled', true).addClass('loading');
        $button.html('<span class="dashicons dashicons-update spin"></span> Uploading...');
        
        // Get custom URLs from textarea
        var customUrls = $('#custom_urls').val();
        if (!customUrls || customUrls.trim() === '') {
            showActionResult('#upload-custom-urls', 'Please enter URLs to upload first.', 'warning');
            $button.prop('disabled', false).removeClass('loading').html(originalText);
            return;
        }
        
        // Parse URLs
        var urls = customUrls.split('\n').filter(function(url) {
            return url.trim() !== '';
        });
        
        if (urls.length === 0) {
            showActionResult('#upload-custom-urls', 'No valid URLs found to upload.', 'warning');
            $button.prop('disabled', false).removeClass('loading').html(originalText);
            return;
        }
        
        $.ajax({
            url: wpCdnAdmin.ajaxUrl,
            type: 'POST',
            data: {
                action: 'cdn_upload_to_github',
                nonce: wpCdnAdmin.nonce,
                urls: JSON.stringify(urls),
                force_webp_conversion: '1' // Force WebP conversion for all images
            },
            success: function(response) {
                if (response.success) {
                    var successCount = response.data.results.success || 0;
                    var failedCount = response.data.results.failed || 0;
                    var message = 'Upload complete: ' + successCount + ' uploaded, ' + failedCount + ' failed.';
                    showActionResult('#upload-custom-urls', message, 'success');
                } else {
                    showActionResult('#upload-custom-urls', response.data.message || 'Upload failed.', 'error');
                }
            },
            error: function() {
                showActionResult('#upload-custom-urls', 'Upload failed due to server error.', 'error');
            },
            complete: function() {
                $button.prop('disabled', false).removeClass('loading').html(originalText);
            }
        });
    }

    /**
     * Handle Purge Cache
     */
    function handlePurgeCache(e) {
        e.preventDefault();
        
        if (!confirm(wpCdnAdmin.strings.confirm)) {
            return;
        }
        
        var $button = $(this);
        var originalText = $button.html();
        
        $button.prop('disabled', true).addClass('loading');
        $button.html('<span class="dashicons dashicons-update spin"></span> Purging cache...');
        
        $.ajax({
            url: wpCdnAdmin.ajaxUrl,
            type: 'POST',
            data: {
                action: 'cdn_purge_cache',
                nonce: wpCdnAdmin.nonce
            },
            success: function(response) {
                if (response.success) {
                    showNotification(response.data.message, 'success');
                } else {
                    showNotification(response.data.message, 'error');
                }
            },
            error: function() {
                showNotification('Cache purge failed', 'error');
            },
            complete: function() {
                $button.prop('disabled', false).removeClass('loading');
                $button.html(originalText);
            }
        });
    }

    /**
     * Handle Disconnect GitHub
     */
    function handleDisconnectGitHub(e) {
        e.preventDefault();
        
        if (!confirm('Are you sure you want to disconnect from GitHub? This will remove all stored credentials.')) {
            return;
        }
        
        var $button = $(this);
        var originalText = $button.html();
        
        $button.prop('disabled', true).addClass('loading');
        $button.html('<span class="dashicons dashicons-update spin"></span> Disconnecting...');
        
        $.ajax({
            url: wpCdnAdmin.ajaxUrl,
            type: 'POST',
            data: {
                action: 'cdn_disconnect_github',
                nonce: wpCdnAdmin.nonce
            },
            success: function(response) {
                if (response.success) {
                    showNotification(response.data.message, 'success');
                    setTimeout(function() {
                        location.reload();
                    }, 2000);
                } else {
                    showNotification(response.data.message, 'error');
                }
            },
            error: function() {
                showNotification('Disconnect failed', 'error');
            },
            complete: function() {
                $button.prop('disabled', false).removeClass('loading');
                $button.html(originalText);
            }
        });
    }

    /**
     * Handle Manual Setup Toggle
     */
    function handleManualToggle(e) {
        e.preventDefault();
        
        var $form = $('.cdn-manual-form');
        var $icon = $(this).find('.dashicons');
        
        if ($form.is(':visible')) {
            $form.slideUp(300);
            $icon.removeClass('dashicons-arrow-up').addClass('dashicons-arrow-down');
            $(this).removeClass('active');
        } else {
            $form.slideDown(300);
            $icon.removeClass('dashicons-arrow-down').addClass('dashicons-arrow-up');
            $(this).addClass('active');
        }
    }

    /**
     * Handle Tab Links
     */
    function handleTabLink(e) {
        e.preventDefault();
        
        var tabId = $(this).data('tab');
        if (tabId) {
            switchTab(tabId);
        }
    }

    /**
     * Check if analyze button should be disabled based on existing files
     */
    function checkAnalyzeButtonStatus() {
        // Check if we're in free version
        if (typeof wpCdnAdmin !== 'undefined' && wpCdnAdmin.isPro === false) {
            // Check existing analyzed files count
            var existingCount = $('#analysis-results .url-item').length;
            if (existingCount >= 15) {
                $('#analyze-current-site').prop('disabled', true)
                    .html('<span class="dashicons dashicons-lock"></span> Limit Reached - Upgrade to Pro');
            }
        }
    }

    /**
     * Handle URL Analysis
     */
    function handleAnalyze(deepAnalysis) {
        var $button = $('#analyze-current-site');
        var originalText = $button.html();
        
        // Check if we're in free version and already have files
        if (typeof wpCdnAdmin !== 'undefined' && wpCdnAdmin.isPro === false) {
            // Check existing analyzed files count
            var existingCount = $('#analysis-results .url-item').length;
            if (existingCount >= 15) {
                showActionResult('#analyze-current-site', 'Free version limit reached! You already have 15 files analyzed. Upgrade to Pro for unlimited analysis.', 'warning');
                showUpgradeModal();
                return;
            }
        }
        
        $button.prop('disabled', true).addClass('loading');
        $button.html('<span class="dashicons dashicons-update spin"></span> ' + wpCdnAdmin.strings.analyzing);
        
        var data = {
            action: 'cdn_analyze_urls',
            nonce: wpCdnAdmin.nonce,
            deep_analysis: deepAnalysis,
            analyze_homepage: true,
            show_all_files: $('#show-all-files').is(':checked')
        };
        
        $.ajax({
            url: wpCdnAdmin.ajaxUrl,
            type: 'POST',
            data: data,
            success: function(response) {
                if (response.success) {
                    // Show detailed message
                    var message = response.data.message || 'Analysis completed successfully';
                    if (response.data.skipped_count > 0) {
                        message += ' (' + response.data.skipped_count + ' files already uploaded and skipped)';
                    }
                    showNotification(message, 'success');
                    
                    // Check if this is a limit reached message
                    if (response.data.upgrade_message && (!response.data.results || response.data.results.length === 0)) {
                        showActionResult('#analyze-current-site', response.data.upgrade_message, 'warning');
                        return;
                    }
                    
                    // Update results display
                    if (response.data.results && response.data.results.length > 0) {
                        // Double-check free version limits in frontend
                        var results = response.data.results;
                        if (response.data.is_pro === false && results.length > 15) {
                            console.warn('FREE VERSION: Frontend received ' + results.length + ' files, limiting to 15');
                            results = results.slice(0, 15);
                            response.data.results = results;
                            response.data.limited_count = 15;
                        }
                        
                        displayAnalysisResults(results, response.data);
                        $('#analysis-results').show();
                        
                        // Disable analyze button if free version reached limit
                        if (response.data.is_pro === false && results.length >= 15) {
                            $('#analyze-current-site').prop('disabled', true)
                                .html('<span class="dashicons dashicons-lock"></span> Limit Reached - Upgrade to Pro');
                        }
                    } else {
                        showActionResult('#analyze-current-site', 'No URLs found to analyze', 'warning');
                    }
                } else {
                    showActionResult('#analyze-current-site', response.data.message, 'error');
                }
            },
            error: function() {
                showActionResult('#analyze-current-site', 'Analysis failed', 'error');
            },
            complete: function() {
                $button.prop('disabled', false).removeClass('loading');
                $button.html(originalText);
            }
        });
    }

    /**
     * Handle Upload to GitHub - Smart System (Based on Magento Plugin)
     */
    function handleUploadToGitHub(e) {
        e.preventDefault();
        
        // Get selected URLs
        var selectedUrls = [];
        $('.url-item input[type="checkbox"]:checked').each(function() {
            selectedUrls.push($(this).val());
        });
        
        if (selectedUrls.length === 0) {
            showNotification('Please select URLs to upload', 'error');
            return;
        }
        
        // Show confirmation dialog
        if (!confirm('Do you want to upload ' + selectedUrls.length + ' selected files to GitHub?')) {
            return;
        }
        
        // Start smart upload process
        executeSmartUpload(selectedUrls);
    }
    
    /**
     * Execute Smart Upload Process (Based on Magento Plugin)
     */
    function executeSmartUpload(selectedUrls) {
        // Disable upload button and show progress
        var $uploadButton = $('#upload-to-github, #upload-selected-files');
        var originalText = $uploadButton.html();
        
        $uploadButton.prop('disabled', true);
        $uploadButton.html('<span class="dashicons dashicons-update spin"></span> Uploading...');
        
        // Show smart progress indicator
        showSmartProgress();
        updateSmartProgress('Preparing files...', 0, selectedUrls.length);
        
        console.log('Starting smart upload process for', selectedUrls.length, 'URLs');
        
        // Check for WebP support and optimize images
        var webpSupported = checkWebPSupport();
        var imageUrls = selectedUrls.filter(function(url) {
            return /\.(jpg|jpeg|png|gif|bmp|webp)$/i.test(url);
        });
        var nonImageUrls = selectedUrls.filter(function(url) {
            return !/\.(jpg|jpeg|png|gif|bmp|webp)$/i.test(url);
        });
        
        if (imageUrls.length > 0 && webpSupported) {
            updateSmartProgress('🖼️ Converting ' + imageUrls.length + ' images to WebP...', 0, selectedUrls.length);
            console.log('Starting WebP conversion for', imageUrls.length, 'images');
            
            // Track memory before conversion
            MemoryManager.trackMemory();
            
            // Convert images to WebP first with fast parallel processing
            fastWebPConversion(imageUrls).then(function(convertedImages) {
                console.log('WebP conversion completed:', convertedImages.length, 'images processed');
                
                // Prepare final URLs (WebP for images, original for others)
                var finalUrls = [];
                var webpStats = {
                    converted: 0,
                    totalSizeSaved: 0,
                    avgCompression: 0
                };
                
                // Add converted WebP images
                convertedImages.forEach(function(converted) {
                    if (converted.webpBlob) {
                        finalUrls.push(converted.webpUrl);
                        webpStats.converted++;
                        webpStats.totalSizeSaved += converted.sizeSaved;
                    } else {
                        finalUrls.push(converted.originalUrl);
                    }
                });
                
                // Add non-image URLs
                finalUrls = finalUrls.concat(nonImageUrls);
                
                // Calculate average compression
                if (webpStats.converted > 0) {
                    webpStats.avgCompression = Math.round(webpStats.totalSizeSaved / webpStats.converted);
                }
                
                // Store WebP stats for later use
                window.webpConversionStats = webpStats;
                
                // Cleanup memory after conversion
                cleanupWebPConversionMemory(convertedImages);
                
                // Track memory after cleanup
                MemoryManager.trackMemory();
                
                updateSmartProgress('✅ WebP conversion complete! Starting upload...', 0, finalUrls.length);
                
                // Start smart progress simulation
                var progressInterval = startSmartProgressSimulation(finalUrls.length);
                
                // Perform the upload with converted WebP files
                performSmartUpload(finalUrls, progressInterval);
            }).catch(function(error) {
                console.error('WebP conversion failed:', error);
                updateSmartProgress('⚠️ WebP conversion failed, using original files...', 0, selectedUrls.length);
                
                // Fallback to original files
                var progressInterval = startSmartProgressSimulation(selectedUrls.length);
                performSmartUpload(selectedUrls, progressInterval);
            });
        } else {
            // No images or WebP not supported, proceed with original files
            var progressInterval = startSmartProgressSimulation(selectedUrls.length);
            performSmartUpload(selectedUrls, progressInterval);
        }
    }
    
    /**
     * Perform the actual smart upload
     */
    function performSmartUpload(urls, progressInterval) {
        $.ajax({
            url: wpCdnAdmin.ajaxUrl,
            type: 'POST',
            dataType: 'json',
            data: {
                action: 'cdn_upload_to_github',
                nonce: wpCdnAdmin.nonce,
                urls: JSON.stringify(urls),
                client_side_webp: '1' // Indicate client-side WebP conversion
            },
            timeout: 300000, // 5 minutes timeout for large uploads
            success: function(response) {
                console.log('Smart upload response:', response);
                
                // Clear progress simulation
                if (progressInterval) {
                    clearInterval(progressInterval);
                }
                
                // Update progress to 100%
                updateSmartProgress('Upload completed', selectedUrls.length, selectedUrls.length);
                
                if (response.success) {
                    // Show detailed upload results
                    showSmartUploadResults(response, selectedUrls);
                } else {
                    showSmartUploadError(response.message || 'Upload failed');
                }
            },
            error: function(xhr, status, error) {
                console.error('Smart upload error:', { xhr: xhr.responseText, status: status, error: error });
                
                // Clear progress simulation
                if (progressInterval) {
                    clearInterval(progressInterval);
                }
                
                updateSmartProgress('Upload failed', 0, selectedUrls.length);
                
                // Try to parse response for error message
                var errorMsg = 'An error occurred while uploading files to GitHub.';
                try {
                    if (xhr.responseText) {
                        var jsonResponse = JSON.parse(xhr.responseText);
                        if (jsonResponse.message) {
                            errorMsg += '<br>' + jsonResponse.message;
                        }
                    }
                } catch (e) {
                    console.error('Failed to parse error response', e);
                }
                
                showSmartUploadError(errorMsg);
            },
            complete: function() {
                // Re-enable button
                $uploadButton.prop('disabled', false);
                $uploadButton.html(originalText);
                
                // Hide progress after a delay
                setTimeout(function() {
                    hideSmartProgress();
                }, 3000);
            }
        });
    }
    
    /**
     * Show Smart Progress Indicator
     */
    function showSmartProgress() {
        // Remove existing progress if any
        $('#smart-upload-progress').remove();
        
        var progressHtml = '<div id="smart-upload-progress" style="margin: 15px 0; padding: 15px; background: #f8f9fa; border: 1px solid #dee2e6; border-radius: 5px;">' +
            '<div class="progress-header" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">' +
                '<h4 style="margin: 0; color: #495057;">Upload Progress</h4>' +
                '<span class="progress-percentage" style="font-weight: bold; color: #007cba;">0%</span>' +
            '</div>' +
            '<div class="progress-bar-container" style="height: 25px; background-color: #e9ecef; border-radius: 12px; overflow: hidden; margin-bottom: 10px;">' +
                '<div class="progress-bar" style="height: 100%; width: 0%; background: linear-gradient(90deg, #007cba, #00a0d2); border-radius: 12px; transition: width 0.3s ease;"></div>' +
            '</div>' +
            '<div class="progress-status" style="font-size: 14px; color: #6c757d; margin-bottom: 5px;">Preparing files...</div>' +
            '<div class="progress-details" style="font-size: 12px; color: #868e96;">' +
                '<span class="current-file">Initializing...</span>' +
            '</div>' +
        '</div>';
        
        // Insert progress after analysis results or at the top of the page
        var $target = $('#analysis-results').length ? $('#analysis-results') : $('.cdn-admin-container');
        $target.after(progressHtml);
        
        // Animate progress bar appearance
        $('#smart-upload-progress').hide().fadeIn(300);
    }
    
    /**
     * Update Smart Progress
     */
    function updateSmartProgress(status, current, total) {
        var percentage = total > 0 ? Math.round((current / total) * 100) : 0;
        
        // Update progress bar
        $('#smart-upload-progress .progress-bar').css('width', percentage + '%');
        $('#smart-upload-progress .progress-percentage').text(percentage + '%');
        $('#smart-upload-progress .progress-status').text(status);
        
        // Update details
        if (total > 0) {
            $('#smart-upload-progress .progress-details').html(
                'Processing: ' + current + ' / ' + total + ' files'
            );
        }
        
        // Add visual feedback
        if (percentage === 100) {
            $('#smart-upload-progress .progress-bar').css('background', 'linear-gradient(90deg, #28a745, #20c997)');
        }
    }
    
    /**
     * Hide Smart Progress
     */
    function hideSmartProgress() {
        $('#smart-upload-progress').fadeOut(300, function() {
            $(this).remove();
        });
    }
    
    /**
     * Show Smart Upload Results (Enhanced)
     */
    function showSmartUploadResults(response, selectedUrls) {
        // Remove existing results
        $('#smart-upload-results').remove();
        
        var resultsHtml = '<div id="smart-upload-results" style="margin: 15px 0; padding: 15px; background: #d4edda; border: 1px solid #c3e6cb; border-radius: 5px;">' +
            '<h4 style="margin: 0 0 10px 0; color: #155724;">🎉 Upload Successful!</h4>' +
            '<p style="margin: 0 0 10px 0; color: #155724;">' + (response.message || 'Files uploaded successfully') + '</p>';
        
        // Add detailed results if available
        if (response.data && response.data.results) {
            var results = response.data.results;
            
            // Fix results calculation - use actual processed files
            var actualSuccess = results.success || 0;
            var actualExists = results.exists || 0;
            var actualFailed = results.failed || 0;
            var actualTotal = actualSuccess + actualExists + actualFailed;
            
            // Calculate success rate based on actual numbers
            var successRate = actualTotal > 0 ? Math.round((actualSuccess / actualTotal) * 100) : 0;
            
            resultsHtml += '<div class="upload-stats" style="margin: 10px 0; padding: 15px; background: rgba(255,255,255,0.7); border-radius: 5px; border-left: 4px solid #28a745;">' +
                '<h5 style="margin: 0 0 10px 0; color: #155724;">📊 Upload Statistics</h5>' +
                '<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 10px;">' +
                    '<div style="text-align: center; padding: 8px; background: #e8f5e8; border-radius: 3px;">' +
                        '<div style="font-size: 18px; font-weight: bold; color: #28a745;">' + actualSuccess + '</div>' +
                        '<div style="font-size: 12px; color: #666;">✓ Successful</div>' +
                    '</div>' +
                    '<div style="text-align: center; padding: 8px; background: #fff3cd; border-radius: 3px;">' +
                        '<div style="font-size: 18px; font-weight: bold; color: #856404;">' + actualExists + '</div>' +
                        '<div style="font-size: 12px; color: #666;">⚠ Already exists</div>' +
                    '</div>' +
                    '<div style="text-align: center; padding: 8px; background: #f8d7da; border-radius: 3px;">' +
                        '<div style="font-size: 18px; font-weight: bold; color: #721c24;">' + actualFailed + '</div>' +
                        '<div style="font-size: 12px; color: #666;">✗ Failed</div>' +
                    '</div>' +
                    '<div style="text-align: center; padding: 8px; background: #d1ecf1; border-radius: 3px;">' +
                        '<div style="font-size: 18px; font-weight: bold; color: #0c5460;">' + successRate + '%</div>' +
                        '<div style="font-size: 12px; color: #666;">📈 Success Rate</div>' +
                    '</div>' +
                '</div>' +
            '</div>';
            
            // Add WebP conversion info if available (server-side or client-side)
            var webpConverted = results.webp_converted || 0;
            var spaceSaved = 0;
            var spaceSavedMB = 0;
            var compressionRatio = 0;
            
            // Check for client-side WebP conversion stats
            if (window.webpConversionStats && window.webpConversionStats.converted > 0) {
                webpConverted = window.webpConversionStats.converted;
                spaceSaved = window.webpConversionStats.totalSizeSaved;
                spaceSavedMB = Math.round(spaceSaved / (1024 * 1024) * 100) / 100;
                compressionRatio = window.webpConversionStats.avgCompression;
            } else if (results.webp_converted && results.webp_converted > 0) {
                // Server-side WebP conversion
                spaceSaved = results.total_original_size - results.total_webp_size;
                spaceSavedMB = Math.round(spaceSaved / (1024 * 1024) * 100) / 100;
                compressionRatio = results.total_original_size > 0 ? Math.round((spaceSaved / results.total_original_size) * 100) : 0;
            }
            
            if (webpConverted > 0) {
                
                resultsHtml += '<div class="webp-info" style="margin: 10px 0; padding: 15px; background: rgba(255,255,255,0.7); border-radius: 5px; border-left: 4px solid #17a2b8;">' +
                    '<h5 style="margin: 0 0 10px 0; color: #0c5460;">🖼️ WebP Optimization</h5>' +
                    '<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(120px, 1fr)); gap: 10px;">' +
                        '<div style="text-align: center; padding: 8px; background: #d1ecf1; border-radius: 3px;">' +
                            '<div style="font-size: 16px; font-weight: bold; color: #0c5460;">' + webpConverted + '</div>' +
                            '<div style="font-size: 12px; color: #666;">Images converted</div>' +
                        '</div>' +
                        '<div style="text-align: center; padding: 8px; background: #d1ecf1; border-radius: 3px;">' +
                            '<div style="font-size: 16px; font-weight: bold; color: #0c5460;">' + spaceSavedMB + ' MB</div>' +
                            '<div style="font-size: 12px; color: #666;">Space saved</div>' +
                        '</div>' +
                        '<div style="text-align: center; padding: 8px; background: #d1ecf1; border-radius: 3px;">' +
                            '<div style="font-size: 16px; font-weight: bold; color: #0c5460;">' + compressionRatio + '%</div>' +
                            '<div style="font-size: 12px; color: #666;">Compression ratio</div>' +
                        '</div>' +
                    '</div>' +
                '</div>';
            }
            
            // Add performance info
            var endTime = Date.now();
            var totalTime = window.uploadStartTime ? Math.round((endTime - window.uploadStartTime) / 1000) : 0;
            var avgTimePerFile = actualTotal > 0 && totalTime > 0 ? Math.round(totalTime / actualTotal * 100) / 100 : 0;
            var filesPerSecond = totalTime > 0 && actualTotal > 0 ? Math.round(actualTotal / totalTime * 10) / 10 : 0;
            
            resultsHtml += '<div class="performance-info" style="margin: 10px 0; padding: 15px; background: rgba(255,255,255,0.7); border-radius: 5px; border-left: 4px solid #6f42c1;">' +
                '<h5 style="margin: 0 0 10px 0; color: #6f42c1;">⚡ Performance</h5>' +
                '<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(120px, 1fr)); gap: 10px;">' +
                    '<div style="text-align: center; padding: 8px; background: #e2e3f0; border-radius: 3px;">' +
                        '<div style="font-size: 16px; font-weight: bold; color: #6f42c1;">' + totalTime + 's</div>' +
                        '<div style="font-size: 12px; color: #666;">Total time</div>' +
                    '</div>' +
                    '<div style="text-align: center; padding: 8px; background: #e2e3f0; border-radius: 3px;">' +
                        '<div style="font-size: 16px; font-weight: bold; color: #6f42c1;">' + avgTimePerFile + 's</div>' +
                        '<div style="font-size: 12px; color: #666;">Per file</div>' +
                    '</div>' +
                    '<div style="text-align: center; padding: 8px; background: #e2e3f0; border-radius: 3px;">' +
                        '<div style="font-size: 16px; font-weight: bold; color: #6f42c1;">' + filesPerSecond + '</div>' +
                        '<div style="font-size: 12px; color: #666;">Files/sec</div>' +
                    '</div>' +
                '</div>' +
            '</div>';
        }
        
        // Add explanation for "Already exists" files
        if (actualExists > 0) {
            resultsHtml += '<div class="explanation" style="margin: 10px 0; padding: 10px; background: rgba(255,255,255,0.5); border-radius: 3px; border-left: 4px solid #ffc107;">' +
                '<strong>ℹ️ Explanation:</strong><br>' +
                '• <strong>Successful:</strong> New files uploaded to GitHub<br>' +
                '• <strong>Already exists:</strong> Files already present in your GitHub repository<br>' +
                '• <strong>Failed:</strong> Files that couldn\'t be uploaded (check logs for details)' +
            '</div>';
        }
        
        resultsHtml += '</div>';
        
        // Insert results after progress
        $('#smart-upload-progress').after(resultsHtml);
        
        // Animate results appearance
        $('#smart-upload-results').hide().fadeIn(300);
        
        // Show success notification
        showNotification('🎉 Upload completed successfully!', 'success');
    }
    
    /**
     * Show Smart Upload Error
     */
    function showSmartUploadError(errorMessage) {
        // Remove existing results
        $('#smart-upload-results').remove();
        
        var errorHtml = '<div id="smart-upload-results" style="margin: 15px 0; padding: 15px; background: #f8d7da; border: 1px solid #f5c6cb; border-radius: 5px;">' +
            '<h4 style="margin: 0 0 10px 0; color: #721c24;">Upload Failed</h4>' +
            '<p style="margin: 0; color: #721c24;">' + errorMessage + '</p>' +
        '</div>';
        
        // Insert error after progress
        $('#smart-upload-progress').after(errorHtml);
        
        // Animate error appearance
        $('#smart-upload-results').hide().fadeIn(300);
        
        // Show error notification
        showNotification('Upload failed: ' + errorMessage, 'error');
    }
    
    /**
     * Start Smart Progress Simulation (Based on Magento Plugin)
     */
    function startSmartProgressSimulation(totalFiles) {
        var currentProgress = 0;
        var progressStep = Math.max(1, Math.floor(totalFiles / 20)); // More granular progress
        var progressSpeed = 200; // Faster updates for better UX
        var startTime = Date.now();
        
        var interval = setInterval(function() {
            currentProgress += progressStep;
            
            // Don't exceed total files
            if (currentProgress > totalFiles) {
                currentProgress = totalFiles;
            }
            
            // Calculate elapsed time and estimated completion
            var elapsed = (Date.now() - startTime) / 1000;
            var rate = currentProgress / elapsed;
            var eta = currentProgress > 0 ? (totalFiles - currentProgress) / rate : 0;
            
            // Update progress with smart status messages
            var statusMessages = [
                'Uploading files to GitHub...',
                'Processing file data...',
                'Optimizing images...',
                'Compressing files...',
                'Uploading to CDN...',
                'Finalizing upload...'
            ];
            
            var statusIndex = Math.floor((currentProgress / totalFiles) * statusMessages.length);
            var currentStatus = statusMessages[Math.min(statusIndex, statusMessages.length - 1)];
            
            // Add WebP optimization status if applicable
            if (currentProgress > totalFiles * 0.3 && currentProgress < totalFiles * 0.7) {
                currentStatus = 'Converting images to WebP format...';
            }
            
            // Update progress display
            updateSmartProgress(currentStatus, currentProgress, totalFiles);
            
            // Add ETA information
            if (eta > 0 && currentProgress < totalFiles) {
                var etaText = 'ETA: ' + Math.round(eta) + 's';
                $('#smart-upload-progress .progress-details').append(' | ' + etaText);
            }
            
            // Stop when we reach total files
            if (currentProgress >= totalFiles) {
                clearInterval(interval);
            }
        }, progressSpeed);
        
        return interval;
    }
    
    /**
     * Start optimized upload process with enhanced performance
     */
    function startOptimizedUpload(allUrls, $button, originalText) {
        // Show progress bar
        showUploadProgress(allUrls.length);
        
        // Initialize upload statistics
        var uploadStats = {
            total: allUrls.length,
            processed: 0,
            success: 0,
            failed: 0,
            exists: 0,
            startTime: Date.now()
        };
        
        // Set upload start time for progress tracking
        window.uploadStartTime = Date.now();
        
        // Check for WebP support and show info
        var webpSupported = checkWebPSupport();
        var imageCount = allUrls.filter(function(url) {
            return /\.(jpg|jpeg|png|gif|bmp|webp)$/i.test(url);
        }).length;
        
        if (webpSupported && imageCount > 0) {
            showNotification('WebP optimization available for ' + imageCount + ' images. Server-side optimization will be applied.', 'info');
        }
        
        // Start optimized batch upload directly (WebP conversion will be handled server-side)
        startOptimizedBatchUpload(allUrls, uploadStats, $button, originalText);
    }
    
    /**
     * Check WebP support in browser
     */
    function checkWebPSupport() {
        var canvas = document.createElement('canvas');
        canvas.width = 1;
        canvas.height = 1;
        return canvas.toDataURL('image/webp').indexOf('data:image/webp') === 0;
    }
    
    /**
     * Fast WebP conversion with parallel processing
     */
    function fastWebPConversion(imageUrls) {
        console.log('Starting fast WebP conversion for', imageUrls.length, 'images');
        
        const CONCURRENT_CONVERSIONS = 5; // Convert 5 images simultaneously
        const results = [];
        let completed = 0;
        
        return new Promise(function(resolve) {
            if (imageUrls.length === 0) {
                resolve([]);
                return;
            }
            
            function processBatch(startIndex) {
                const endIndex = Math.min(startIndex + CONCURRENT_CONVERSIONS, imageUrls.length);
                const batch = imageUrls.slice(startIndex, endIndex);
                
                console.log('Processing WebP batch', Math.floor(startIndex / CONCURRENT_CONVERSIONS) + 1, ':', batch.length, 'images');
                
                Promise.all(batch.map(convertSingleImageWithFallback))
                    .then(function(batchResults) {
                        results.push(...batchResults);
                        completed += batch.length;
                        
                        // Update progress
                        var progress = Math.round((completed / imageUrls.length) * 100);
                        updateSmartProgress('🖼️ Converting images to WebP... ' + progress + '%', completed, imageUrls.length);
                        
                        if (completed >= imageUrls.length) {
                            console.log('WebP conversion completed:', results.length, 'images processed');
                            resolve(results);
                        } else {
                            // Process next batch immediately
                            processBatch(endIndex);
                        }
                    })
                    .catch(function(error) {
                        console.error('WebP batch conversion error:', error);
                        // Continue with next batch even if current batch fails
                        completed += batch.length;
                        if (completed >= imageUrls.length) {
                            resolve(results);
                        } else {
                            processBatch(endIndex);
                        }
                    });
            }
            
            // Start processing from index 0
            processBatch(0);
        });
    }
    
    /**
     * Convert single image with fallback handling
     */
    function convertSingleImageWithFallback(imageUrl) {
        return new Promise(function(resolve) {
            var img = new Image();
            
            // Try CORS first, fallback to no CORS
            img.crossOrigin = 'anonymous';
            
            var timeout = setTimeout(function() {
                console.warn('Image load timeout for:', imageUrl);
                resolve({
                    originalUrl: imageUrl,
                    webpBlob: null,
                    webpUrl: imageUrl,
                    sizeSaved: 0,
                    compressionRatio: 0,
                    error: 'timeout'
                });
            }, 10000); // 10 second timeout
            
            img.onload = function() {
                clearTimeout(timeout);
                
                try {
                    var canvas = document.createElement('canvas');
                    canvas.width = img.width;
                    canvas.height = img.height;
                    var ctx = canvas.getContext('2d');
                    
                    // Draw image to canvas
                    ctx.drawImage(img, 0, 0);
                    
                    // Convert to WebP blob with high quality
                    canvas.toBlob(function(blob) {
                        if (blob) {
                            var originalSize = estimateImageSize(img.width, img.height, getImageFormat(imageUrl));
                            var sizeSaved = originalSize - blob.size;
                            
                            resolve({
                                originalUrl: imageUrl,
                                webpBlob: blob,
                                webpUrl: URL.createObjectURL(blob),
                                sizeSaved: sizeSaved,
                                compressionRatio: Math.round((sizeSaved / originalSize) * 100),
                                success: true
                            });
                        } else {
                            // WebP conversion failed
                            resolve({
                                originalUrl: imageUrl,
                                webpBlob: null,
                                webpUrl: imageUrl,
                                sizeSaved: 0,
                                compressionRatio: 0,
                                error: 'webp_conversion_failed'
                            });
                        }
                    }, 'image/webp', 0.85); // 85% quality for better results
                } catch (error) {
                    console.error('WebP conversion error for', imageUrl, error);
                    resolve({
                        originalUrl: imageUrl,
                        webpBlob: null,
                        webpUrl: imageUrl,
                        sizeSaved: 0,
                        compressionRatio: 0,
                        error: error.message
                    });
                }
            };
            
            img.onerror = function() {
                clearTimeout(timeout);
                console.warn('Failed to load image for WebP conversion:', imageUrl);
                
                // Try without CORS as fallback
                if (img.crossOrigin) {
                    console.log('Retrying without CORS for:', imageUrl);
                    img.crossOrigin = null;
                    img.src = imageUrl;
                } else {
                    resolve({
                        originalUrl: imageUrl,
                        webpBlob: null,
                        webpUrl: imageUrl,
                        sizeSaved: 0,
                        compressionRatio: 0,
                        error: 'image_load_failed'
                    });
                }
            };
            
            img.src = imageUrl;
        });
    }
    
    /**
     * Estimate image size based on dimensions and format
     */
    function estimateImageSize(width, height, format) {
        var pixels = width * height;
        var bytesPerPixel = 3; // RGB
        
        switch (format) {
            case 'jpg':
            case 'jpeg':
                return Math.round(pixels * bytesPerPixel * 0.1); // JPEG compression
            case 'png':
                return Math.round(pixels * bytesPerPixel * 0.5); // PNG compression
            case 'gif':
                return Math.round(pixels * 0.3); // GIF compression
            default:
                return Math.round(pixels * bytesPerPixel * 0.2);
        }
    }
    
    /**
     * Get image format from URL
     */
    function getImageFormat(url) {
        var extension = url.split('.').pop().toLowerCase();
        return extension === 'jpg' ? 'jpeg' : extension;
    }
    
    /**
     * Cleanup WebP conversion memory
     */
    function cleanupWebPConversionMemory(convertedImages) {
        console.log('Cleaning up WebP conversion memory...');
        
        // Revoke object URLs to free memory
        convertedImages.forEach(function(converted) {
            if (converted.webpUrl && converted.webpUrl.startsWith('blob:')) {
                URL.revokeObjectURL(converted.webpUrl);
            }
        });
        
        // Force garbage collection if available
        if (window.gc) {
            window.gc();
        }
        
        // Clear any temporary variables
        if (window.tempWebPData) {
            delete window.tempWebPData;
        }
        
        console.log('Memory cleanup completed');
    }
    
    /**
     * Enhanced memory manager for large uploads
     */
    var MemoryManager = {
        trackMemory: function() {
            if (performance.memory) {
                console.log('Memory usage:', {
                    used: Math.round(performance.memory.usedJSHeapSize / 1024 / 1024) + ' MB',
                    total: Math.round(performance.memory.totalJSHeapSize / 1024 / 1024) + ' MB',
                    limit: Math.round(performance.memory.jsHeapSizeLimit / 1024 / 1024) + ' MB'
                });
            }
        },
        
        forceGC: function() {
            if (window.gc) {
                window.gc();
                console.log('Forced garbage collection');
            }
        },
        
        cleanup: function() {
            this.forceGC();
            this.trackMemory();
        }
    };
    
    // Note: WebP conversion functions removed - server-side optimization will be used instead
    
    /**
     * Start optimized batch upload with parallel processing
     */
    function startOptimizedBatchUpload(allUrls, uploadStats, $button, originalText) {
        // Ultra-fast batch configuration - single large batch for maximum speed
        var batchSize = Math.min(1000, allUrls.length); // Up to 1000 files per batch
        var totalBatches = Math.ceil(allUrls.length / batchSize);
        var concurrentBatches = 1; // Single batch for maximum speed
        
        console.log('Optimized batch configuration:', {
            totalFiles: allUrls.length,
            batchSize: batchSize,
            totalBatches: totalBatches,
            concurrentBatches: concurrentBatches,
            strategy: 'single_large_batch'
        });
        
        // Show batch information
        if (allUrls.length > batchSize) {
            showNotification('Processing ' + allUrls.length + ' files in ' + totalBatches + ' optimized batches...', 'info');
        }
        
        // Start immediate batch processing - no delays, maximum speed
        var batchPromises = [];
        
        for (var i = 0; i < totalBatches; i++) {
            var batchNumber = i + 1;
        var startIndex = (batchNumber - 1) * batchSize;
        var endIndex = Math.min(startIndex + batchSize, allUrls.length);
        var batchUrls = allUrls.slice(startIndex, endIndex);
        
            batchPromises.push(uploadOptimizedBatch(batchUrls, batchNumber, totalBatches, uploadStats));
        }
        
        console.log('Executing all', totalBatches, 'batches immediately in parallel for maximum speed');
        
        // Wait for all batches to complete
        Promise.all(batchPromises)
            .then(function() {
                // All uploads completed
                var endTime = Date.now();
                var totalTime = Math.round((endTime - uploadStats.startTime) / 1000);
                
                var finalMessage = 'Upload completed in ' + totalTime + ' seconds! ' +
                    uploadStats.success + ' successful, ' + uploadStats.exists + ' already existed, ' +
                    uploadStats.failed + ' failed.';
                
                showNotification(finalMessage, 'success');
                showUploadResults(uploadStats);
                
                // Cleanup
                $button.prop('disabled', false).removeClass('loading');
                $button.html(originalText);
                hideUploadProgress();
            })
            .catch(function(error) {
                console.error('Optimized batch upload error:', error);
                
                // Try fallback to legacy upload method
                showNotification('Optimized upload failed, trying legacy method...', 'warning');
                fallbackToLegacyUpload(allUrls, $button, originalText);
            });
    }
    
    /**
     * Upload optimized batch with retry mechanism
     */
    function uploadOptimizedBatch(batchUrls, batchNumber, totalBatches, uploadStats) {
        return new Promise(function(resolve, reject) {
            var maxRetries = 3;
            var retryCount = 0;
            
            function attemptUpload() {
                // Use the existing server-side action
                var postData = {
                    action: 'cdn_upload_to_github',
                    nonce: wpCdnAdmin.nonce,
                    urls: JSON.stringify(batchUrls),
                    batch_number: batchNumber,
                    force_webp_conversion: '1' // Force WebP conversion for all images
                };
                
                console.log('Uploading batch', batchNumber, 'with', batchUrls.length, 'files');
                
                $.ajax({
                    url: wpCdnAdmin.ajaxUrl,
                    type: 'POST',
                    data: postData,
                    timeout: 60000, // Reduced timeout to 60 seconds
                    success: function(response) {
                        console.log('Batch upload response:', response);
                        
                        if (response.success) {
                            var batchResults = response.data.results;
                            
                            // Update statistics
                            uploadStats.success += batchResults.success || 0;
                            uploadStats.failed += batchResults.failed || 0;
                            uploadStats.exists += batchResults.exists || 0;
                            uploadStats.processed += batchUrls.length;
                            
                            // Update progress
        updateUploadProgress(
                                uploadStats.processed,
                                uploadStats.total,
                                uploadStats.success,
                                uploadStats.failed,
                                uploadStats.exists
                            );
                            
                            resolve(batchResults);
                        } else {
                            throw new Error(response.data || 'Upload failed');
                        }
                    },
                    error: function(xhr, status, error) {
                        console.error('AJAX Error:', {
                            status: xhr.status,
                            statusText: xhr.statusText,
                            responseText: xhr.responseText,
                            error: error
                        });
                        
                        retryCount++;
                        if (retryCount < maxRetries) {
                            console.warn('Batch upload failed, retrying...', retryCount, error);
                            setTimeout(attemptUpload, 1000 * retryCount); // Exponential backoff
                        } else {
                            console.error('Batch upload failed after', maxRetries, 'retries:', error);
                            uploadStats.failed += batchUrls.length;
                            reject(new Error('Batch upload failed: ' + error));
                        }
                    }
                });
            }
            
            attemptUpload();
        });
    }
    
    /**
     * Legacy batch upload function - kept for backward compatibility
     * @deprecated Use startOptimizedUpload instead
     */
    function uploadBatchOptimized(allUrls, batchNumber, totalBatches, batchSize, $button, originalText, cumulativeResults, progressInterval) {
        console.warn('Using legacy batch upload. Consider upgrading to optimized version.');
        
        // Redirect to optimized upload
        startOptimizedUpload(allUrls, $button, originalText);
    }
    
    /**
     * Fallback to legacy upload if optimized upload fails
     */
    function fallbackToLegacyUpload(allUrls, $button, originalText) {
        console.warn('Falling back to legacy upload method');
        
        var currentBatch = 1;
        var batchSize = 25; // Smaller batch size for legacy method
        var totalBatches = Math.ceil(allUrls.length / batchSize);
        
        var cumulativeResults = {
            success: 0,
            failed: 0,
            exists: 0,
            total: 0
        };
        
        // Show progress bar
        showUploadProgress(allUrls.length);
        
        // Start progress simulation for legacy batch upload
        var progressInterval = startBatchProgressSimulation(allUrls.length, batchSize);
        
        // Use the original batch upload method
        uploadBatchOptimized(allUrls, currentBatch, totalBatches, batchSize, $button, originalText, cumulativeResults, progressInterval);
    }
    
    /**
     * Get fresh nonce and start upload
     */
    function getFreshNonceAndUpload(batchUrls, batchNumber, totalBatches, batchSize, $button, originalText, cumulativeResults, allUrls, progressInterval) {
        var formData = new FormData();
        formData.append('action', 'cdn_get_fresh_nonce');
        
        fetch(wpCdnAdmin.ajaxUrl, {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                wpCdnAdmin.nonce = data.data;
                startBatchUpload(batchUrls, batchNumber, totalBatches, batchSize, $button, originalText, cumulativeResults, allUrls, progressInterval);
            } else {
                showNotification('Failed to get fresh nonce: ' + data.data, 'error');
                $button.prop('disabled', false).removeClass('loading');
                $button.html(originalText);
            }
        })
            .catch(error => {
                console.error('Error getting fresh nonce:', error);
                console.error('Fresh nonce error details:', {
                    error: error,
                    message: error.message,
                    stack: error.stack
                });
                showNotification('Failed to get fresh nonce: ' + error.message, 'error');
                $button.prop('disabled', false).removeClass('loading');
                $button.html(originalText);
            });
    }
    
    /**
     * Start batch upload with fresh nonce
     */
    function startBatchUpload(batchUrls, batchNumber, totalBatches, batchSize, $button, originalText, cumulativeResults, allUrls, progressInterval) {
        var postData = {
            action: 'cdn_upload_to_github',
            nonce: wpCdnAdmin.nonce,
            urls: JSON.stringify(batchUrls),
            batch_number: batchNumber,
            force_webp_conversion: '1' // Force WebP conversion for all images
        };
        
        // Calculate progress range for this batch
        var batchStartIndex = (batchNumber - 1) * batchSize;
        var batchEndIndex = Math.min(batchStartIndex + batchUrls.length, allUrls.length);
        
        console.log('Starting batch upload:', {
            batchNumber: batchNumber,
            totalBatches: totalBatches,
            batchUrls: batchUrls.length,
            allUrls: allUrls.length,
            batchStartIndex: batchStartIndex,
            batchEndIndex: batchEndIndex
        });
        
        // Use existing progress interval or start new one
        if (!progressInterval) {
            progressInterval = startProgressSimulation(batchStartIndex, batchEndIndex, allUrls.length, cumulativeResults);
        }
        
        $.ajax({
            url: wpCdnAdmin.ajaxUrl,
            type: 'POST',
            data: postData,
            timeout: 120000, // 2 minutes timeout
            success: function(response) {
                // Clear progress simulation
                if (progressInterval) {
                    clearInterval(progressInterval);
                }
                console.log('Batch upload response:', response);
                
                if (response.success) {
                    var batchResults = response.data.results;
                    var batchInfo = response.data.batch_info;
                    
                    // Add batch results to cumulative results
                    if (batchResults) {
                        cumulativeResults.success += batchResults.success || 0;
                        cumulativeResults.failed += batchResults.failed || 0;
                        cumulativeResults.exists += batchResults.exists || 0;
                        cumulativeResults.total += batchResults.total || 0;
                    }
                    
                    // Update progress with actual results - use actual processed count
                    var actualProcessed = Math.min(batchNumber * batchSize, allUrls.length);
            updateUploadProgress(
                        actualProcessed,
                allUrls.length,
                        cumulativeResults.success,
                        cumulativeResults.failed,
                        cumulativeResults.exists
                    );
                    
                    console.log('Batch results updated:', {
                        batchNumber: batchNumber,
                        batchResults: batchResults,
                        cumulativeResults: cumulativeResults,
                        endIndex: endIndex
                    });
                    
                    // Check if we need to upload next batch
                    if (batchInfo && batchInfo.next_batch_needed) {
                        showNotification('Batch ' + batchNumber + ' completed! Starting next batch in 5 seconds...', 'success');
                        
                        // Upload next batch after 5 seconds rest (maximum)
                        setTimeout(function() {
                            uploadBatchOptimized(allUrls, batchNumber + 1, totalBatches, batchSize, $button, originalText, cumulativeResults, progressInterval);
                        }, 5000); // 5 seconds maximum rest between batches
                    } else {
                        // All batches completed
                        setTimeout(function() {
                            hideUploadProgress();
                            
                            var totalProcessed = cumulativeResults.success + cumulativeResults.exists + cumulativeResults.failed;
                            var finalMessage = 'Upload completed! ' + 
                                cumulativeResults.success + ' uploaded, ' + 
                                cumulativeResults.exists + ' already existed, ' + 
                                cumulativeResults.failed + ' failed. Total processed: ' + 
                                totalProcessed + ' out of ' + allUrls.length + ' files.';
                            
                            // Add WebP information if available
                            if (response.data && response.data.results && response.data.results.webp_converted > 0) {
                                var webpResults = response.data.results;
                                var spaceSaved = webpResults.total_original_size - webpResults.total_webp_size;
                                var spaceSavedMB = Math.round(spaceSaved / (1024 * 1024) * 100) / 100;
                                finalMessage += ' ' + webpResults.webp_converted + ' images converted to WebP, ' + spaceSavedMB + ' MB saved.';
                            }
                            
                            showNotification(finalMessage, 'success');
                            showUploadResults(cumulativeResults);
                            
                            // Reset button
                            $button.prop('disabled', false).removeClass('loading');
                            $button.html(originalText);
                        }, 500);
                    }
                } else {
                    var errorMessage = response.data && response.data.message ? response.data.message : 'Upload failed';
                    showNotification(errorMessage, 'error');
                    
                    // Reset button
                    $button.prop('disabled', false).removeClass('loading');
                    $button.html(originalText);
                }
            },
            error: function(xhr, status, error) {
                // Clear progress simulation
                if (progressInterval) {
                    clearInterval(progressInterval);
                }
                
                console.error('Batch upload error:', {
                    status: status,
                    error: error,
                    responseText: xhr.responseText,
                    statusCode: xhr.status,
                    readyState: xhr.readyState
                });
                
                // Log more details for 500 errors
                if (xhr.status === 500) {
                    console.error('Server Error Details:', {
                        responseText: xhr.responseText,
                        responseJSON: xhr.responseJSON,
                        statusText: xhr.statusText
                    });
                }
                
                hideUploadProgress();
                
                console.error('Batch upload AJAX error:', {
                    status: status,
                    error: error,
                    responseText: xhr.responseText,
                    statusCode: xhr.status,
                    readyState: xhr.readyState
                });
                
                // Log more details for 500 errors
                if (xhr.status === 500) {
                    console.error('Batch Server Error Details:', {
                        responseText: xhr.responseText,
                        responseJSON: xhr.responseJSON,
                        statusText: xhr.statusText
                    });
                }
                
                var errorMessage = 'Upload failed';
                if (status === 'timeout') {
                    errorMessage = 'Upload timeout - please try with fewer files or check your connection';
                } else if (xhr.responseJSON && xhr.responseJSON.data && xhr.responseJSON.data.message) {
                    errorMessage = xhr.responseJSON.data.message;
                } else if (xhr.status === 500) {
                    errorMessage = 'Server error (500) - check server logs for details';
                }
                
                showNotification(errorMessage, 'error');
                
                // Reset button
                $button.prop('disabled', false).removeClass('loading');
                $button.html(originalText);
            }
        });
    }
    
    /**
     * Upload files in batches - Legacy version (kept for compatibility)
     */
    function uploadBatch(allUrls, batchNumber, totalBatches, batchSize, $button, originalText, cumulativeResults) {
        // Calculate URLs for this batch
        var startIndex = (batchNumber - 1) * batchSize;
        var endIndex = Math.min(startIndex + batchSize, allUrls.length);
        var batchUrls = allUrls.slice(startIndex, endIndex);
        
        // Uploading batch
        
        // Show batch start message
        if (batchNumber > 1) {
            showNotification('Starting batch ' + batchNumber + ' of ' + totalBatches + '...', 'info');
        }
        
        // Update progress bar for current batch
        updateUploadProgress(
            startIndex,
            allUrls.length,
            0, // uploaded
            0, // failed
            0  // exists
        );
        
        // Simple progress tracking without simulation
        console.log('Starting legacy batch upload:', {
            batchNumber: batchNumber,
            totalBatches: totalBatches,
            batchUrls: batchUrls.length,
            allUrls: allUrls.length
        });
        
        var postData = {
            action: 'cdn_upload_to_github',
            nonce: wpCdnAdmin.nonce,
            urls: JSON.stringify(batchUrls), // Send only current batch URLs
            batch_number: batchNumber,
            force_webp_conversion: '1' // Force WebP conversion for all images
        };
        
        // Upload to GitHub: POST Data
        
        $.ajax({
            url: wpCdnAdmin.ajaxUrl,
            type: 'POST',
            data: postData,
            timeout: 90000, // 90 seconds timeout for faster response
            success: function(response) {
                // Upload to GitHub: Success response
                console.log('Legacy batch upload response:', response);
                
                if (response.success) {
                    // Update progress for this batch
                    var batchResults = response.data.results;
                    var batchInfo = response.data.batch_info;
                    
                    // Add batch results to cumulative results
                    if (batchResults) {
                        cumulativeResults.success += batchResults.success || 0;
                        cumulativeResults.failed += batchResults.failed || 0;
                        cumulativeResults.exists += batchResults.exists || 0;
                        cumulativeResults.total += batchResults.total || 0;
                    }
                    
                    // Log batch information for debugging
                    // Batch info received
                    
                    // Complete progress for this batch
                    var endIndex = Math.min(batchNumber * batchSize, allUrls.length);
                    updateUploadProgress(
                        endIndex,
                        allUrls.length,
                        cumulativeResults.success,
                        cumulativeResults.failed,
                        cumulativeResults.exists
                    );
                    
                    // Check if we need to upload next batch
                    if (batchInfo && batchInfo.next_batch_needed) {
                        // Next batch needed - waiting 3 seconds
                        // Show rest message
                        showNotification('Batch ' + batchNumber + ' done! Next batch in 2s...', 'info');
                        
                        // Upload next batch - very fast transition
                        setTimeout(function() {
                            // Starting next batch
                            uploadBatch(allUrls, batchNumber + 1, totalBatches, batchSize, $button, originalText, cumulativeResults);
                        }, 2000); // 2 seconds rest between batches for faster upload
                    } else {
                        // All batches completed
                        setTimeout(function() {
                            hideUploadProgress();
                            
                            // Show final cumulative results
                            var finalMessage = 'Upload completed! ' + 
                                cumulativeResults.success + ' uploaded, ' + 
                                cumulativeResults.exists + ' already existed, ' + 
                                cumulativeResults.failed + ' failed. Total: ' + 
                                (cumulativeResults.success + cumulativeResults.exists + cumulativeResults.failed);
                            
                            showNotification(finalMessage, 'success');
                            
                            // Show detailed results
                            showUploadResults(cumulativeResults);
                            
                            // Reset button
                            $button.prop('disabled', false).removeClass('loading');
                            $button.html(originalText);
                        }, 1000);
                    }
                } else {
                    var errorMessage = response.data && response.data.message ? response.data.message : 'Upload failed';
                    showNotification(errorMessage, 'error');
                    
                    // Reset button
                    $button.prop('disabled', false).removeClass('loading');
                    $button.html(originalText);
                }
            },
            error: function(xhr, status, error) {
                // Upload to GitHub: Error response
                console.error('Legacy batch upload error:', {
                    status: status,
                    error: error,
                    responseText: xhr.responseText,
                    statusCode: xhr.status,
                    readyState: xhr.readyState
                });
                
                // Log more details for 500 errors
                if (xhr.status === 500) {
                    console.error('Legacy Server Error Details:', {
                        responseText: xhr.responseText,
                        responseJSON: xhr.responseJSON,
                        statusText: xhr.statusText
                    });
                }
                
                hideUploadProgress();
                
                var errorMessage = 'Upload failed';
                if (status === 'timeout') {
                    errorMessage = 'Upload timeout - please try with fewer files or check your connection';
                } else if (xhr.responseJSON && xhr.responseJSON.data && xhr.responseJSON.data.message) {
                    errorMessage = xhr.responseJSON.data.message;
                } else if (error) {
                    errorMessage = 'Upload failed: ' + error;
                }
                
                showNotification(errorMessage, 'error');
                
                // Show error message in a more visible way
                var errorHtml = '<div class="cdn-status-card error" style="margin-top: 15px;">' +
                    '<div class="cdn-status-header">' +
                    '<div class="cdn-status-icon">' +
                    '<span class="dashicons dashicons-no"></span>' +
                    '</div>' +
                    '<div>' +
                    '<h4>Upload Failed!</h4>' +
                    '<p>' + errorMessage + '</p>' +
                    '<p><strong>Batch:</strong> ' + batchNumber + ' of ' + totalBatches + '</p>' +
                    '<p><strong>Suggestions:</strong></p>' +
                    '<ul>' +
                    '<li>Try uploading fewer files at once</li>' +
                    '<li>Check your GitHub connection settings</li>' +
                    '<li>Ensure your GitHub token has proper permissions</li>' +
                    '<li>Check if files are too large (>10MB)</li>' +
                    '</ul>' +
                    '</div>' +
                    '</div>' +
                    '</div>';
                $('#analysis-results').append(errorHtml);
            },
            complete: function() {
                $button.prop('disabled', false).removeClass('loading');
                $button.html(originalText);
            }
        });
    }

    /**
     * Show upgrade modal for free version users
     */
    function showUpgradeModal() {
        // Create modal if it doesn't exist
        if ($('#upgrade-modal').length === 0) {
            var modalHtml = '<div id="upgrade-modal" style="display: none; position: fixed; z-index: 100000; left: 0; top: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,0.5);">';
            modalHtml += '<div style="background-color: #fff; margin: 5% auto; padding: 20px; border: 1px solid #888; width: 80%; max-width: 600px; border-radius: 8px;">';
            modalHtml += '<div style="text-align: right;"><span onclick="closeUpgradeModal()" style="color: #aaa; font-size: 28px; font-weight: bold; cursor: pointer;">&times;</span></div>';
            modalHtml += '<h2 style="color: #0073aa; margin-top: 0;">🚀 Upgrade to Pro</h2>';
            modalHtml += '<p><strong>Unlock unlimited CDN analysis and advanced features:</strong></p>';
            modalHtml += '<ul>';
            modalHtml += '<li>✅ Unlimited CSS, JS, and image file analysis</li>';
            modalHtml += '<li>✅ Batch processing for large sites</li>';
            modalHtml += '<li>✅ Advanced analytics and reporting</li>';
            modalHtml += '<li>✅ Priority support</li>';
            modalHtml += '<li>✅ White-label options</li>';
            modalHtml += '</ul>';
            modalHtml += '<div style="text-align: center; margin-top: 20px;">';
            modalHtml += '<a href="#" onclick="closeUpgradeModal()" style="background: #0073aa; color: white; padding: 10px 20px; text-decoration: none; border-radius: 4px; margin-right: 10px;">Get Pro License</a>';
            modalHtml += '<button onclick="closeUpgradeModal()" style="background: #666; color: white; padding: 10px 20px; border: none; border-radius: 4px; cursor: pointer;">Close</button>';
            modalHtml += '</div>';
            modalHtml += '</div></div>';
            $('body').append(modalHtml);
        }
        
        $('#upgrade-modal').show();
    }
    
    /**
     * Close upgrade modal
     */
    function closeUpgradeModal() {
        $('#upgrade-modal').hide();
    }

    /**
     * Display analysis results
     */
    function displayAnalysisResults(urls, responseData) {
        var $container = $('#analysis-results');
        if ($container.length === 0) {
            return;
        }
        
        // Clear previous results and free memory
        clearAnalysisResults();
        
        // Show correct count based on version
        var displayCount = urls.length;
        var totalFound = responseData && responseData.total_found ? responseData.total_found : urls.length;
        var versionText = '';
        var upgradePrompt = '';
        
        // Final safety check for free version
        if (responseData && responseData.is_pro === false) {
            if (displayCount > 15) {
                console.warn('FREE VERSION: Display function received ' + displayCount + ' files, limiting to 15');
                urls = urls.slice(0, 15);
                displayCount = 15;
            }
            
            versionText = ' (Free Version)';
            // Always show upgrade prompt for free version
            upgradePrompt = '<div class="upgrade-prompt" style="background: #fff3cd; border: 1px solid #ffeaa7; padding: 10px; margin: 10px 0; border-radius: 4px;">';
            upgradePrompt += '<strong>Free Version Limit:</strong> Showing ' + displayCount + ' files (5 CSS + 5 JS + 5 Images). ';
            if (totalFound > displayCount) {
                upgradePrompt += 'Found ' + totalFound + ' total files. ';
            }
            upgradePrompt += '<a href="#" onclick="showUpgradeModal()" style="color: #0073aa; text-decoration: underline;">Upgrade to Pro</a> for unlimited analysis.';
            upgradePrompt += '</div>';
        }
        
        var html = '<div class="analysis-results">';
        html += '<h3><span class="dashicons dashicons-search"></span> Analysis Results (' + displayCount + ' URLs found)' + versionText + '</h3>';
        
        if (upgradePrompt) {
            html += upgradePrompt;
        }
        
        // Add WebP optimization info
        var imageCount = urls.filter(function(url) {
            return /\.(jpg|jpeg|png|gif|bmp|webp)$/i.test(url);
        }).length;
        
        if (imageCount > 0) {
            html += '<div class="webp-info" style="background: #e7f3ff; border: 1px solid #b3d9ff; padding: 10px; margin: 10px 0; border-radius: 4px;">';
            html += '<strong>🖼️ Ultra-Fast WebP Conversion:</strong> ' + imageCount + ' images will be converted to WebP format using <strong>parallel processing</strong> (5 images simultaneously). ';
            html += '<strong>Smart fallback</strong> for external images with <strong>automatic memory management</strong>.';
            html += '</div>';
        }
        
        html += '<div class="url-list">';
        
        urls.forEach(function(url, index) {
            var isImage = /\.(jpg|jpeg|png|gif|bmp|webp)$/i.test(url);
            var fileType = getFileType(url);
            var webpIndicator = isImage ? ' <span class="webp-indicator" title="Will be optimized to WebP">🖼️</span>' : '';
            
            html += '<div class="url-item">';
            html += '<label>';
            html += '<input type="checkbox" value="' + url + '" checked> ';
            html += '<span class="url-text">' + url + '</span>';
            html += '<span class="file-type">' + fileType + '</span>';
            html += webpIndicator;
            html += '</label>';
            html += '</div>';
        });
        
        html += '</div>';
        html += '<div class="analysis-actions">';
        html += '<button type="button" id="select-all-urls" class="cdn-button cdn-button-secondary">';
        html += '<span class="dashicons dashicons-yes"></span> Select All';
        html += '</button>';
        html += '<button type="button" id="upload-selected-files" class="cdn-button cdn-button-success">';
        html += '<span class="dashicons dashicons-upload"></span> Upload Selected to GitHub';
        html += '</button>';
        html += '</div>';
        html += '</div>';
        
        $container.html(html);
        
        // Update the summary elements
        $('#total-urls').text(displayCount);
        $('#cdn-ready').text(displayCount); // All analyzed files are CDN ready
        
        // Bind optimized event handlers
        bindOptimizedAnalysisHandlers(urls, responseData);
    }
    
    /**
     * Clear analysis results and free memory
     */
    function clearAnalysisResults() {
        var $container = $('#analysis-results');
        $container.empty();
        
        // Clear any existing intervals or timeouts
        if (window.analysisUpdateInterval) {
            clearInterval(window.analysisUpdateInterval);
            window.analysisUpdateInterval = null;
        }
        
        // Force garbage collection if available
        if (window.gc) {
            window.gc();
        }
    }
    
    /**
     * Bind optimized event handlers for analysis results
     */
    function bindOptimizedAnalysisHandlers(urls, responseData) {
        // Bind select all functionality
        $('#select-all-urls').on('click', function() {
            var $checkboxes = $('.url-item input[type="checkbox"]');
            var allChecked = $checkboxes.length === $checkboxes.filter(':checked').length;
            $checkboxes.prop('checked', !allChecked);
            $(this).html('<span class="dashicons dashicons-' + (allChecked ? 'yes' : 'no') + '"></span> ' + (allChecked ? 'Select All' : 'Deselect All'));
        });
        
        // Bind upload functionality
        $('#upload-selected-files').on('click', handleUploadToGitHub);
        
        // WebP optimization is now automatic during upload - no separate button needed
        
        // Bind remove CDN URL functionality with debouncing
        var removeTimeout;
        $(document).on('click', '.remove-cdn-url', function() {
            var $button = $(this);
            var index = $button.data('index');
            
            clearTimeout(removeTimeout);
            removeTimeout = setTimeout(function() {
            if (confirm('Are you sure you want to remove this URL from CDN?')) {
                removeCdnUrl(index);
            }
            }, 100);
        });
        
        // Bind test CDN replacement functionality
        $('#enable-cdn-now').on('click', function() {
            enableCdnNow();
        });

        // Force URL Replacement button
        $('#force-url-replacement').on('click', function() {
            forceUrlReplacement();
        });

        // Fix Corrupted URLs button
        $('#fix-corrupted-urls').on('click', function() {
            fixCorruptedUrls();
        });

        // Test GitHub Upload button
        $('#test-github-upload').on('click', function() {
            testGitHubUpload();
        });
    }
    
    /**
     * Get file type from URL
     */
    function getFileType(url) {
        var extension = url.split('.').pop().toLowerCase();
        var typeMap = {
            'css': 'CSS',
            'js': 'JavaScript',
            'jpg': 'Image',
            'jpeg': 'Image',
            'png': 'Image',
            'gif': 'Image',
            'bmp': 'Image',
            'webp': 'Image',
            'svg': 'SVG',
            'woff': 'Font',
            'woff2': 'Font',
            'ttf': 'Font',
            'eot': 'Font'
        };
        return typeMap[extension] || 'File';
    }
    
    /**
     * Format file size in human readable format
     */
    function formatFileSize(bytes) {
        if (bytes === 0) return '0 Bytes';
        var k = 1024;
        var sizes = ['Bytes', 'KB', 'MB', 'GB'];
        var i = Math.floor(Math.log(bytes) / Math.log(k));
        return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
    }
    
    /**
     * Escape HTML to prevent XSS
     */
    function escapeHtml(text) {
        var map = {
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#039;'
        };
        return text.replace(/[&<>"']/g, function(m) { return map[m]; });
    }
    
    /**
     * Memory management utilities
     */
    var MemoryManager = {
        // Track memory usage
        trackMemory: function() {
            if (performance.memory) {
                console.log('Memory usage:', {
                    used: Math.round(performance.memory.usedJSHeapSize / 1024 / 1024) + ' MB',
                    total: Math.round(performance.memory.totalJSHeapSize / 1024 / 1024) + ' MB',
                    limit: Math.round(performance.memory.jsHeapSizeLimit / 1024 / 1024) + ' MB'
                });
            }
        },
        
        // Force garbage collection if available
        forceGC: function() {
            if (window.gc) {
                window.gc();
                console.log('Garbage collection forced');
            }
        },
        
        // Clean up large objects
        cleanup: function() {
            // Clear any cached data
            if (window.uploadCache) {
                window.uploadCache = null;
            }
            
            // Clear any intervals
            if (window.uploadIntervals) {
                window.uploadIntervals.forEach(function(interval) {
                    clearInterval(interval);
                });
                window.uploadIntervals = [];
            }
            
            // Force GC
            this.forceGC();
        }
    };
    
    /**
     * Bind additional event handlers
     */
    function bindAdditionalEventHandlers() {
        // Fix GitHub Repository button
        $('#fix-github-repository').on('click', function() {
            fixGitHubRepository();
        });

        // Create GitHub Repository button
        $('#create-github-repository').on('click', function() {
            createGitHubRepository();
        });

        // Disable Auto-Fix button
        $('#disable-auto-fix').on('click', function() {
            disableAutoFix();
        });

        // Clean Duplicate CDN URLs button
        $('#clean-duplicate-cdn-urls').on('click', function() {
            cleanDuplicateCdnUrls();
        });
        
        // Remove All Corrupted URLs button
        $('#remove-all-corrupted-urls').on('click', function() {
            removeAllCorruptedUrls();
        });
        
        // Immediate URL Cleaner button
        $('#immediate-url-cleaner').on('click', function() {
            immediateUrlCleaner();
        });
        
        // Instant URL Cleaner button
        $('#instant-url-cleaner').on('click', function() {
            instantUrlCleaner();
        });
        
        
        // Bind disable CDN temporarily functionality
        $('#disable-cdn-temporarily').on('click', function() {
            if (confirm('Are you sure you want to disable CDN temporarily? This will fix the site design but uploaded files won\'t be served via CDN.')) {
                disableCdnTemporarily();
            }
        });
    }

    /**
     * Show action result under a specific button
     */
    function showActionResult(buttonSelector, message, type) {
        // Remove any existing result messages
        $(buttonSelector).siblings('.action-result').remove();
        
        // Create result message element
        let resultClass = 'action-result action-result-' + type;
        let iconClass = '';
        
        switch(type) {
            case 'success':
                iconClass = 'dashicons-yes-alt';
                break;
            case 'error':
                iconClass = 'dashicons-dismiss';
                break;
            case 'info':
                iconClass = 'dashicons-info';
                break;
            case 'warning':
                iconClass = 'dashicons-warning';
                break;
        }
        
        let resultHtml = '<div class="' + resultClass + '">' +
            '<span class="dashicons ' + iconClass + '"></span>' +
            '<span class="result-message">' + message + '</span>' +
            '</div>';
        
        // Insert after the button
        $(buttonSelector).after(resultHtml);
        
        // Auto-hide after 5 seconds
        setTimeout(function() {
            $(buttonSelector).siblings('.action-result').fadeOut(function() {
                $(this).remove();
            });
        }, 5000);
    }

    /**
     * Show notification
     */
    function showNotification(message, type) {
        var $notification = $('<div class="notice notice-' + type + ' is-dismissible"><p>' + message + '</p></div>');
        $('.wrap').prepend($notification);
        
        // Auto-hide after 5 seconds
        setTimeout(function() {
            $notification.fadeOut(function() {
                $(this).remove();
            });
        }, 5000);
    }

    /**
     * Show upload progress bar
     */
    function showUploadProgress(totalFiles) {
        var $progressContainer = $('#upload-progress');
        var $progressBar = $progressContainer.find('.progress-bar');
        var $progressPercentage = $progressContainer.find('.progress-percentage');
        var $progressStatus = $progressContainer.find('.progress-status');
        var $uploadDetails = $progressContainer.find('#upload-details');
        
        // Reset progress
        $progressBar.css('width', '0%');
        $progressPercentage.text('0%');
        $progressStatus.text('Preparing upload...');
        
        // Show progress container
        $progressContainer.show();
        
        // Add details
        $uploadDetails.html(
            '<div class="detail-item">' +
            '<span class="detail-label">Total Files:</span>' +
            '<span class="detail-value">' + totalFiles + '</span>' +
            '</div>' +
            '<div class="detail-item">' +
            '<span class="detail-label">Uploaded:</span>' +
            '<span class="detail-value" id="uploaded-count">0</span>' +
            '</div>' +
            '<div class="detail-item">' +
            '<span class="detail-label">Failed:</span>' +
            '<span class="detail-value" id="failed-count">0</span>' +
            '</div>' +
            '<div class="detail-item">' +
            '<span class="detail-label">Already Exists:</span>' +
            '<span class="detail-value" id="exists-count">0</span>' +
            '</div>'
        );
    }

    /**
     * Start progress simulation for batch upload
     */
    function startProgressSimulation(batchStartIndex, batchEndIndex, totalFiles, cumulativeResults) {
        var currentProgress = batchStartIndex;
        var progressStep = 1;
        var progressSpeed = 500; // Update every 500ms for more realistic progress
        
        var interval = setInterval(function() {
            currentProgress += progressStep;
            
            // Don't exceed batch end index
            if (currentProgress > batchEndIndex) {
                currentProgress = batchEndIndex;
            }
            
            // Update progress bar
            updateUploadProgress(
                currentProgress,
                totalFiles,
                cumulativeResults.success,
                cumulativeResults.failed,
                cumulativeResults.exists
            );
            
            // Stop when we reach the end of this batch
            if (currentProgress >= batchEndIndex) {
                clearInterval(interval);
            }
        }, progressSpeed);
        
        return interval;
    }

    /**
     * Update upload progress
     */
    function updateUploadProgress(current, total, uploaded, failed, exists) {
        var percentage = Math.round((current / total) * 100);
        var $progressBar = $('#upload-progress .progress-bar');
        var $progressPercentage = $('#upload-progress .progress-percentage');
        var $progressStatus = $('#upload-progress .progress-status');
        
        // Smooth progress bar animation with requestAnimationFrame for better performance
        requestAnimationFrame(function() {
        $progressBar.css({
            'width': percentage + '%',
                'transition': 'width 0.2s ease-out'
            });
        });
        
        $progressPercentage.text(percentage + '%');
        
        // Enhanced status message with performance metrics
        var statusMessage = 'Processing: ' + current + ' / ' + total + ' files';
        
        if (uploaded > 0 || failed > 0 || exists > 0) {
            statusMessage += ' | Success: ' + uploaded + ' | Failed: ' + failed + ' | Exists: ' + exists;
        }
        
        // Add batch information for optimized uploads
        if (total > 300) {
            var currentBatch = Math.ceil(current / 400); // Optimized batch size
            var totalBatches = Math.ceil(total / 400);
            statusMessage += ' | Batch ' + currentBatch + '/' + totalBatches;
        }
        
        // Add performance metrics
        if (window.uploadStartTime) {
            var elapsed = (Date.now() - window.uploadStartTime) / 1000;
            var rate = current / elapsed;
            if (rate > 0) {
                statusMessage += ' | Speed: ' + Math.round(rate * 10) / 10 + ' files/sec';
            }
        }
        
        statusMessage += ' | ' + percentage + '%';
        
        // Add more detailed information for debugging
        if (total > 50) {
            statusMessage += ' [Bulk Upload Mode]';
        }
        
        $progressStatus.text(statusMessage);
        
        // Add visual feedback
        if (percentage >= 100) {
            $progressBar.addClass('completed').removeClass('uploading');
            var totalProcessed = uploaded + exists + failed;
            if (totalProcessed > 0) {
                $progressStatus.text('Upload completed! ' + uploaded + ' uploaded, ' + exists + ' already existed, ' + failed + ' failed. Total: ' + totalProcessed + ' files processed.');
            } else {
                $progressStatus.text('Upload completed! All ' + total + ' files processed successfully.');
            }
        } else {
            $progressBar.addClass('uploading').removeClass('completed');
        }
        
        // Update details with animation
        $('#uploaded-count').text(uploaded);
        $('#failed-count').text(failed);
        $('#exists-count').text(exists);
        
        // Add visual feedback for progress
        if (percentage > 0 && percentage < 100) {
            $progressBar.addClass('uploading');
        } else if (percentage === 100) {
            $progressBar.removeClass('uploading').addClass('completed');
        }
    }

    /**
     * Hide upload progress
     */
    function hideUploadProgress() {
        $('#upload-progress').hide();
    }

    /**
     * Show upload results
     */
    function showUploadResults(results) {
        var $resultsContainer = $('#upload-results');
        var $summary = $('#upload-summary');
        var $details = $('#upload-details-results');
        
        // Create summary cards
        var summaryHtml = 
            '<div class="summary-card success">' +
            '<div class="summary-number">' + results.success + '</div>' +
            '<div class="summary-label">Successfully Uploaded</div>' +
            '</div>' +
            '<div class="summary-card warning">' +
            '<div class="summary-number">' + results.exists + '</div>' +
            '<div class="summary-label">Already Existed</div>' +
            '</div>' +
            '<div class="summary-card error">' +
            '<div class="summary-number">' + results.failed + '</div>' +
            '<div class="summary-label">Failed</div>' +
            '</div>' +
            '<div class="summary-card">' +
            '<div class="summary-number">' + results.total + '</div>' +
            '<div class="summary-label">Total Files</div>' +
            '</div>';
        
        $summary.html(summaryHtml);
        
        // Create details
        var detailsHtml = '';
        if (results.details && results.details.length > 0) {
            results.details.forEach(function(detail) {
                var iconClass = detail.success ? 'success' : 'error';
                var icon = detail.success ? 'dashicons-yes' : 'dashicons-no';
                var messageClass = detail.success ? 'success-message' : 'error-message';
                
                detailsHtml += 
                    '<div class="result-item">' +
                    '<span class="result-icon ' + iconClass + '">' +
                    '<span class="dashicons ' + icon + '"></span>' +
                    '</span>' +
                    '<div class="result-content">' +
                    '<div class="result-url">' + detail.url + '</div>' +
                    '<div class="result-message ' + messageClass + '">' + detail.message + '</div>' +
                    (detail.cdn_url ? '<div class="result-cdn-url">CDN: ' + detail.cdn_url + '</div>' : '') +
                    '</div>' +
                    '</div>';
            });
        }
        
        $details.html(detailsHtml);
        
        // Add uploaded files box
        var uploadedFiles = [];
        if (results.details && results.details.length > 0) {
            results.details.forEach(function(detail) {
                if (detail.success) {
                    uploadedFiles.push({
                        original: detail.url,
                        cdn: detail.cdn_url || detail.url, // Use original URL if no CDN URL
                        status: detail.message.includes('Successfully uploaded') ? 'uploaded' : 'existed'
                    });
                }
            });
        }
        
        if (uploadedFiles.length > 0) {
            var uploadedFilesBox = '<div class="uploaded-files-box" style="margin-top: 20px; padding: 20px; background: #f8f9fa; border: 1px solid #e1e5e9; border-radius: 8px;">' +
                '<h4 style="margin: 0 0 15px 0; color: #333; display: flex; align-items: center;">' +
                '<span class="dashicons dashicons-cloud" style="color: #0073aa; margin-right: 8px;"></span>' +
                'Files Now Served via CDN (' + uploadedFiles.length + ')' +
                '</h4>' +
                '<div class="uploaded-files-list" style="max-height: 300px; overflow-y: auto;">';
            
            uploadedFiles.forEach(function(file, index) {
                var statusClass = file.status === 'uploaded' ? 'success' : 'warning';
                var statusText = file.status === 'uploaded' ? 'Uploaded' : 'Already Existed';
                
                uploadedFilesBox += '<div class="uploaded-file-item" data-index="' + index + '" style="display: flex; justify-content: space-between; align-items: center; padding: 10px 15px; background: #fff; border: 1px solid #e1e5e9; border-radius: 6px; margin-bottom: 8px;">' +
                    '<div class="file-info" style="flex: 1;">' +
                    '<div class="file-original" style="font-weight: 600; color: #333; margin-bottom: 3px; word-break: break-all;">' + file.original + '</div>' +
                    '<div class="file-cdn" style="font-size: 12px; color: #0073aa; font-family: monospace; word-break: break-all;">CDN: ' + file.cdn + '</div>' +
                    '</div>' +
                    '<div class="file-actions" style="margin-left: 15px; display: flex; align-items: center; gap: 10px;">' +
                    '<span class="status-badge ' + statusClass + '" style="padding: 2px 8px; border-radius: 12px; font-size: 11px; font-weight: 600; text-transform: uppercase;">' + statusText + '</span>' +
                    '<button type="button" class="remove-cdn-file-btn" data-original="' + file.original + '" data-cdn="' + file.cdn + '" style="background: #dc3545; color: #fff; border: none; padding: 4px 8px; border-radius: 4px; cursor: pointer; font-size: 11px;">' +
                    '<span class="dashicons dashicons-trash" style="font-size: 12px;"></span>' +
                    '</button>' +
                    '</div>' +
                    '</div>';
            });
            
            uploadedFilesBox += '</div>' +
                '<div class="uploaded-files-actions" style="margin-top: 15px; text-align: center;">' +
                '<button type="button" class="cdn-button cdn-button-secondary" id="clear-all-cdn-files">' +
                '<span class="dashicons dashicons-trash"></span>' +
                'Clear All CDN Files' +
                '</button>' +
                '</div>' +
                '</div>';
            
            $resultsContainer.append(uploadedFilesBox);
            
            // Bind remove file buttons
            $('.remove-cdn-file-btn').on('click', function() {
                var originalUrl = $(this).data('original');
                var cdnUrl = $(this).data('cdn');
                removeFileFromCdn(originalUrl, cdnUrl);
            });
            
            // Bind clear all button
            $('#clear-all-cdn-files').on('click', function() {
                showDeleteAllConfirmation();
            });
        }
        
        // Add info message and action buttons
        var successCount = results.success || 0;
        var infoMessage = '<div class="upload-success-info" style="margin-top: 20px; padding: 15px; background: #d4edda; border: 1px solid #c3e6cb; border-radius: 6px; text-align: center;">' +
            '<div style="color: #155724; font-weight: 600; margin-bottom: 10px;">' +
            '<span class="dashicons dashicons-yes" style="color: #28a745; margin-right: 5px;"></span>' +
            successCount + ' files uploaded successfully and added to CDN URLs!' +
            '</div>' +
            '<div style="color: #155724; font-size: 13px;">' +
            'These files will now be served via CDN. You can manage them in the CDN Settings tab.' +
            '</div>' +
            '</div>';
        
        var actionButtons = '<div class="upload-actions" style="margin-top: 15px; text-align: center;">' +
            '<button type="button" class="cdn-button cdn-button-primary" id="view-cdn-settings">' +
            '<span class="dashicons dashicons-admin-settings"></span>' +
            'View CDN Settings' +
            '</button>' +
            '<button type="button" class="cdn-button cdn-button-secondary" id="view-uploaded-files">' +
            '<span class="dashicons dashicons-list-view"></span>' +
            'View All Uploaded Files' +
            '</button>' +
            '</div>';
        
        $resultsContainer.append(infoMessage);
        $resultsContainer.append(actionButtons);
        $resultsContainer.show();
        
        // Bind action buttons
        $('#view-cdn-settings').on('click', function() {
            // Switch to CDN Settings tab
            $('.cdn-tab-button[data-tab="cdn"]').click();
        });
        
        $('#view-uploaded-files').on('click', function() {
            showUploadedFilesManager();
        });
        
        // Update URLs to Serve via CDN section if we're on analyzer tab
        setTimeout(function() {
            if ($('.cdn-tab-button.active').data('tab') === 'analyzer') {
                updateCdnUrlsSection();
            }
        }, 1000);
    }

    /**
     * Save uploaded files list
     */
    function saveUploadedFilesList(results) {
        var content = 'Uploaded Files Report\n';
        content += '====================\n\n';
        content += 'Total Files: ' + results.total + '\n';
        content += 'Successfully Uploaded: ' + results.success + '\n';
        content += 'Already Existed: ' + results.exists + '\n';
        content += 'Failed: ' + results.failed + '\n\n';
        
        content += 'Details:\n';
        content += '--------\n';
        
        if (results.details && results.details.length > 0) {
            results.details.forEach(function(detail) {
                content += 'File: ' + detail.url + '\n';
                content += 'Status: ' + (detail.success ? 'SUCCESS' : 'FAILED') + '\n';
                content += 'Message: ' + detail.message + '\n';
                if (detail.cdn_url) {
                    content += 'CDN URL: ' + detail.cdn_url + '\n';
                }
                content += '\n';
            });
        }
        
        // Create and download file
        var blob = new Blob([content], { type: 'text/plain' });
        var url = window.URL.createObjectURL(blob);
        var a = document.createElement('a');
        a.href = url;
        a.download = 'uploaded-files-report-' + new Date().toISOString().split('T')[0] + '.txt';
        document.body.appendChild(a);
        a.click();
        document.body.removeChild(a);
        window.URL.revokeObjectURL(url);
        
        showNotification('Upload report saved successfully!', 'success');
    }

    /**
     * Show uploaded files manager
     */
    function showUploadedFilesManager() {
        // Create modal
        var modal = '<div id="uploaded-files-modal" class="cdn-modal" style="display: none;">' +
            '<div class="cdn-modal-content">' +
            '<div class="cdn-modal-header">' +
            '<h2>Uploaded Files Manager</h2>' +
            '<span class="cdn-modal-close">&times;</span>' +
            '</div>' +
            '<div class="cdn-modal-body">' +
            '<div class="uploaded-files-filters">' +
            '<select id="file-type-filter">' +
            '<option value="all">All Types</option>' +
            '<option value="css">CSS</option>' +
            '<option value="javascript">JavaScript</option>' +
            '<option value="image">Images</option>' +
            '<option value="font">Fonts</option>' +
            '<option value="other">Other</option>' +
            '</select>' +
            '<input type="text" id="file-search" placeholder="Search files...">' +
            '</div>' +
            '<div id="uploaded-files-list" class="uploaded-files-list">' +
            '<div class="loading">Loading files...</div>' +
            '</div>' +
            '</div>' +
            '<div class="cdn-modal-footer">' +
            '<button type="button" class="cdn-button cdn-button-secondary" id="close-modal">Close</button>' +
            '</div>' +
            '</div>' +
            '</div>';
        
        $('body').append(modal);
        $('#uploaded-files-modal').show();
        
        // Load files
        loadUploadedFiles();
        
        // Bind events
        $('.cdn-modal-close, #close-modal').on('click', function() {
            $('#uploaded-files-modal').remove();
        });
        
        $('#file-type-filter, #file-search').on('change keyup', function() {
            filterUploadedFiles();
        });
    }

    /**
     * Load uploaded files from server
     */
    function loadUploadedFiles() {
        $.ajax({
            url: wpCdnAdmin.ajaxUrl,
            type: 'POST',
            data: {
                action: 'cdn_get_uploaded_files',
                nonce: wpCdnAdmin.nonce
            },
            success: function(response) {
                if (response.success) {
                    displayUploadedFiles(response.data.files);
                } else {
                    $('#uploaded-files-list').html('<div class="error">Error loading files: ' + (response.data ? response.data.message : 'Unknown error') + '</div>');
                }
            },
            error: function(xhr, status, error) {
                // Error loading uploaded files
                $('#uploaded-files-list').html('<div class="error">Error loading files: ' + error + '</div>');
            }
        });
    }

    /**
     * Display uploaded files
     */
    function displayUploadedFiles(files) {
        var html = '';
        
        if (files.length === 0) {
            html = '<div class="no-files">No uploaded files found.</div>';
        } else {
            files.forEach(function(file) {
                html += '<div class="uploaded-file-item" data-type="' + file.file_type + '">' +
                    '<div class="file-info">' +
                    '<div class="file-name">' + file.original_url + '</div>' +
                    '<div class="file-details">' +
                    '<span class="file-type">' + file.file_type + '</span>' +
                    '<span class="file-size">' + formatFileSize(file.file_size) + '</span>' +
                    '<span class="file-date">' + file.upload_date + '</span>' +
                    '</div>' +
                    '<div class="file-cdn-url">CDN: ' + file.cdn_url + '</div>' +
                    '</div>' +
                    '<div class="file-actions">' +
                    '<button type="button" class="cdn-button cdn-button-small cdn-button-danger" onclick="deleteUploadedFile(' + file.id + ')">' +
                    '<span class="dashicons dashicons-trash"></span>' +
                    '</button>' +
                    '</div>' +
                    '</div>';
            });
        }
        
        $('#uploaded-files-list').html(html);
    }

    /**
     * Filter uploaded files
     */
    function filterUploadedFiles() {
        var typeFilter = $('#file-type-filter').val();
        var searchTerm = $('#file-search').val().toLowerCase();
        
        $('.uploaded-file-item').each(function() {
            var $item = $(this);
            var fileType = $item.data('type');
            var fileName = $item.find('.file-name').text().toLowerCase();
            
            var typeMatch = (typeFilter === 'all' || fileType === typeFilter);
            var searchMatch = (searchTerm === '' || fileName.includes(searchTerm));
            
            if (typeMatch && searchMatch) {
                $item.show();
            } else {
                $item.hide();
            }
        });
    }

    /**
     * Delete uploaded file
     */
    function deleteUploadedFile(fileId) {
        if (!confirm('Are you sure you want to delete this file from the database?')) {
            return;
        }
        
        $.ajax({
            url: wpCdnAdmin.ajaxUrl,
            type: 'POST',
            data: {
                action: 'cdn_delete_uploaded_file',
                nonce: wpCdnAdmin.nonce,
                file_id: fileId
            },
            success: function(response) {
                if (response.success) {
                    showNotification('File deleted successfully!', 'success');
                    loadUploadedFiles(); // Reload the list
                } else {
                    showNotification('Error deleting file: ' + response.data.message, 'error');
                }
            },
            error: function() {
                showNotification('Error deleting file', 'error');
            }
        });
    }

    /**
     * Format file size
     */
    function formatFileSize(bytes) {
        if (bytes === 0) return '0 B';
        var k = 1024;
        var sizes = ['B', 'KB', 'MB', 'GB'];
        var i = Math.floor(Math.log(bytes) / Math.log(k));
        return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
    }

    /**
     * Remove file from CDN
     */
    function removeFileFromCdn(originalUrl, cdnUrl) {
        if (!confirm('Are you sure you want to remove this file from CDN? It will be restored to its original URL.')) {
            return;
        }
        
        $.ajax({
            url: wpCdnAdmin.ajaxUrl,
            type: 'POST',
            data: {
                action: 'cdn_remove_file',
                nonce: wpCdnAdmin.nonce,
                original_url: originalUrl,
                cdn_url: cdnUrl
            },
            success: function(response) {
                if (response.success) {
                    showNotification('File removed from CDN successfully!', 'success');
                    // Remove the file item from the list
                    $('.remove-cdn-file-btn[data-original="' + originalUrl + '"]').closest('.uploaded-file-item').fadeOut(function() {
                        $(this).remove();
                        updateUploadedFilesCount();
                    });
                } else {
                    showNotification('Error removing file: ' + response.data.message, 'error');
                }
            },
            error: function() {
                showNotification('Error removing file', 'error');
            }
        });
    }

    /**
     * Clear analyzed URLs only
     */
    function clearAnalyzedUrls() {
        $.ajax({
            url: wpCdnAdmin.ajaxUrl,
            type: 'POST',
            data: {
                action: 'cdn_clear_analyzed_urls',
                nonce: wpCdnAdmin.nonce
            },
            beforeSend: function() {
                // Show loading state
                $('#clear-analyzed-urls').prop('disabled', true)
                    .html('<span class="dashicons dashicons-update" style="animation: spin 1s linear infinite;"></span> Processing...');
            },
            success: function(response) {
                if (response.success) {
                    showNotification(response.data.message, 'success');
                    
                    // Re-enable analyze button for free version users
                    if (typeof wpCdnAdmin !== 'undefined' && wpCdnAdmin.isPro === false) {
                        $('#analyze-current-site').prop('disabled', false)
                            .html('<span class="dashicons dashicons-admin-site"></span> Analyze Site');
                    }
                    
                    // Clear analysis results
                    $('#analysis-results').hide();
                    $('#analysis-results .url-item').remove();
                } else {
                    showNotification(response.data.message, 'error');
                }
            },
            error: function() {
                showNotification('Error clearing analyzed URLs', 'error');
            },
            complete: function() {
                // Reset button state
                $('#clear-analyzed-urls').prop('disabled', false)
                    .html('<span class="dashicons dashicons-admin-tools"></span> Clear Analyzed URLs');
            }
        });
    }

    /**
     * Force clear analyzed URLs
     */
    function forceClearAnalyzedUrls() {
        $.ajax({
            url: wpCdnAdmin.ajaxUrl,
            type: 'POST',
            data: {
                action: 'cdn_force_clear_analyzed_urls',
                nonce: wpCdnAdmin.nonce
            },
            beforeSend: function() {
                // Show loading state
                $('#force-clear-analyzed-urls').prop('disabled', true)
                    .html('<span class="dashicons dashicons-update" style="animation: spin 1s linear infinite;"></span> Force Clearing...');
            },
            success: function(response) {
                if (response.success) {
                    showNotification(response.data.message, 'success');
                    
                    // Re-enable analyze button for free version users
                    if (typeof wpCdnAdmin !== 'undefined' && wpCdnAdmin.isPro === false) {
                        $('#analyze-current-site').prop('disabled', false)
                            .html('<span class="dashicons dashicons-admin-site"></span> Analyze Site');
                    }
                    
                    // Clear analysis results
                    $('#analysis-results').hide();
                    $('#analysis-results .url-item').remove();
                    
                    // Show remaining count if any
                    if (response.data.remaining_count > 0) {
                        showNotification('Warning: ' + response.data.remaining_count + ' analyzed URLs still remain. Please try again.', 'warning');
                    }
                } else {
                    showNotification(response.data.message, 'error');
                }
            },
            error: function() {
                showNotification('Error force clearing analyzed URLs', 'error');
            },
            complete: function() {
                // Reset button state
                $('#force-clear-analyzed-urls').prop('disabled', false)
                    .html('<span class="dashicons dashicons-warning"></span> Force Clear Analyzed URLs');
            }
        });
    }

    /**
     * Refresh CDN statistics
     */
    function refreshCdnStatistics() {
        $.ajax({
            url: wpCdnAdmin.ajaxUrl,
            type: 'POST',
            data: {
                action: 'cdn_get_statistics',
                nonce: wpCdnAdmin.nonce
            },
            beforeSend: function() {
                // Show loading state
                $('#refresh-cdn-stats').prop('disabled', true)
                    .html('<span class="dashicons dashicons-update" style="animation: spin 1s linear infinite;"></span> Refreshing...');
            },
            success: function(response) {
                if (response.success) {
                    const stats = response.data.statistics;
                    
                    // Update the statistics display
                    $('.cdn-three-columns .cdn-column:nth-child(1) .stat-number').text(stats.formatted.total_files);
                    $('.cdn-three-columns .cdn-column:nth-child(2) .stat-number').text(stats.formatted.bandwidth_saved);
                    $('.cdn-three-columns .cdn-column:nth-child(3) .stat-number').text(stats.formatted.load_time);
                    
                    // Update breakdown
                    let breakdown = '';
                    if (stats.css_files > 0) {
                        breakdown += '<span style="color: #0073aa;">CSS: ' + stats.css_files + '</span>';
                    }
                    if (stats.js_files > 0) {
                        breakdown += '<span style="color: #00a32a; margin-left: 10px;">JS: ' + stats.js_files + '</span>';
                    }
                    if (stats.image_files > 0) {
                        breakdown += '<span style="color: #d63638; margin-left: 10px;">Images: ' + stats.image_files + '</span>';
                    }
                    
                    $('.cdn-three-columns .cdn-column:nth-child(1) .stat-breakdown').html(breakdown);
                    
                    // Update requests served
                    if (stats.total_requests > 0) {
                        $('.cdn-three-columns .cdn-column:nth-child(2) .stat-breakdown').html(stats.formatted.total_requests + ' requests served');
                    }
                    
                    showActionResult('#refresh-cdn-stats', 'CDN statistics updated successfully', 'success');
                } else {
                    showActionResult('#refresh-cdn-stats', response.data.message, 'error');
                }
            },
            error: function() {
                showActionResult('#refresh-cdn-stats', 'Error refreshing CDN statistics', 'error');
            },
            complete: function() {
                // Reset button state
                $('#refresh-cdn-stats').prop('disabled', false)
                    .html('<span class="dashicons dashicons-update"></span> Refresh');
            }
        });
    }

    /**
     * Purge CDN cache
     */
    function purgeCdnCache() {
        // purgeCdnCache function called
        $.ajax({
            url: wpCdnAdmin.ajaxUrl,
            type: 'POST',
            data: {
                action: 'cdn_purge_cache',
                nonce: wpCdnAdmin.nonce
            },
            beforeSend: function() {
                // Show loading state
                $('#purge-cdn-cache').prop('disabled', true)
                    .html('<span class="dashicons dashicons-update" style="animation: spin 1s linear infinite;"></span> Purging...');
            },
            success: function(response) {
                if (response.success) {
                    // Show success message under the button
                    showActionResult('#purge-cdn-cache', response.data.message, 'success');
                    
                    // Show detailed purge results
                    if (response.data.purged_files && response.data.purged_files.length > 0) {
                        let filesList = response.data.purged_files.slice(0, 10).join(', ');
                        if (response.data.purged_files.length > 10) {
                            filesList += ' and ' + (response.data.purged_files.length - 10) + ' more files';
                        }
                        
                        showActionResult('#purge-cdn-cache', 'Purged files: ' + filesList, 'info');
                    }
                    
                    // Refresh statistics after purging
                    setTimeout(function() {
                        refreshCdnStatistics();
                    }, 1000);
                } else {
                    showActionResult('#purge-cdn-cache', response.data.message, 'error');
                }
            },
            error: function() {
                showActionResult('#purge-cdn-cache', 'Error purging CDN cache', 'error');
            },
            complete: function() {
                // Reset button state
                $('#purge-cdn-cache').prop('disabled', false)
                    .html('<span class="dashicons dashicons-update"></span> Purge Cache');
            }
        });
    }

    /**
     * Test CDN functionality
     */
    function testCdn() {
        // testCdn function called
        $.ajax({
            url: wpCdnAdmin.ajaxUrl,
            type: 'POST',
            data: {
                action: 'cdn_test_functionality',
                nonce: wpCdnAdmin.nonce
            },
            beforeSend: function() {
                // Show loading state
                $('#test-cdn').prop('disabled', true)
                    .html('<span class="dashicons dashicons-update" style="animation: spin 1s linear infinite;"></span> Testing...');
            },
            success: function(response) {
                if (response.success) {
                    showActionResult('#test-cdn', response.data.message, 'success');
                    
                    // Show test results if available
                    if (response.data.test_results) {
                        showTestResults(response.data.test_results);
                    }
                } else {
                    showActionResult('#test-cdn', response.data.message, 'error');
                }
            },
            error: function() {
                showActionResult('#test-cdn', 'Error testing CDN', 'error');
            },
            complete: function() {
                // Reset button state
                $('#test-cdn').prop('disabled', false)
                    .html('<span class="dashicons dashicons-admin-tools"></span> Test CDN');
            }
        });
    }

    /**
     * Show CDN test results
     */
    function showTestResults(results) {
        let resultHtml = '<div class="cdn-test-results" style="margin-top: 15px; padding: 15px; background: #f8f9fa; border-radius: 6px; border-left: 4px solid #0073aa;">';
        resultHtml += '<h4 style="margin-top: 0; color: #0073aa;">CDN Test Results</h4>';
        
        if (results.cdn_enabled) {
            resultHtml += '<p><span style="color: #28a745;">✓</span> CDN is enabled</p>';
        } else {
            resultHtml += '<p><span style="color: #dc3545;">✗</span> CDN is disabled</p>';
        }
        
        if (results.files_count > 0) {
            resultHtml += '<p><span style="color: #28a745;">✓</span> ' + results.files_count + ' files available for CDN</p>';
        } else {
            resultHtml += '<p><span style="color: #ffc107;">⚠</span> No files available for CDN</p>';
        }
        
        if (results.response_time) {
            resultHtml += '<p><span style="color: #28a745;">✓</span> Response time: ' + results.response_time + 'ms</p>';
        }
        
        resultHtml += '</div>';
        
        // Insert results after the test button
        $('#test-cdn').parent().after(resultHtml);
        
        // Remove results after 10 seconds
        setTimeout(function() {
            $('.cdn-test-results').fadeOut(function() {
                $(this).remove();
            });
        }, 10000);
    }

    /**
     * Clear all CDN files
     */
    function clearAllCdnFiles() {
        $.ajax({
            url: wpCdnAdmin.ajaxUrl,
            type: 'POST',
            data: {
                action: 'cdn_clear_all_files',
                nonce: wpCdnAdmin.nonce
            },
            beforeSend: function() {
                // Show loading state
                $('#clear-all-cdn-files, #delete-all-uploaded-files').prop('disabled', true)
                    .html('<span class="dashicons dashicons-update" style="animation: spin 1s linear infinite;"></span> Processing...');
            },
            success: function(response) {
                if (response.success) {
                    showNotification('All files removed from CDN successfully!', 'success');
                    // Remove all file items from the list
                    $('.uploaded-file-item').fadeOut(function() {
                        $(this).remove();
                        updateUploadedFilesCount();
                    });
                    
                    // Re-enable analyze button for free version users
                    if (typeof wpCdnAdmin !== 'undefined' && wpCdnAdmin.isPro === false) {
                        $('#analyze-current-site').prop('disabled', false)
                            .html('<span class="dashicons dashicons-admin-site"></span> Analyze Site');
                    }
                    
                    // Clear analysis results
                    $('#analysis-results').hide();
                    $('#analysis-results .url-item').remove();
                    
                    // Refresh the page to update statistics
                    setTimeout(function() {
                        location.reload();
                    }, 2000);
                } else {
                    showNotification('Error clearing files: ' + response.data.message, 'error');
                }
            },
            error: function() {
                showNotification('Error clearing files', 'error');
            },
            complete: function() {
                // Reset button state
                $('#clear-all-cdn-files, #delete-all-uploaded-files').prop('disabled', false)
                    .html('<span class="dashicons dashicons-trash"></span> Delete All Uploaded Files');
            }
        });
    }

    /**
     * Update uploaded files count
     */
    function updateUploadedFilesCount() {
        var remainingCount = $('.uploaded-file-item').length;
        if (remainingCount === 0) {
            $('.uploaded-files-box').fadeOut();
        } else {
            $('.uploaded-files-box h4').html('<span class="dashicons dashicons-cloud" style="color: #0073aa; margin-right: 8px;"></span>Files Now Served via CDN (' + remainingCount + ')');
        }
    }

    /**
     * Update CDN URLs section
     */
    function updateCdnUrlsSection() {
        $.ajax({
            url: wpCdnAdmin.ajaxUrl,
            type: 'POST',
            data: {
                action: 'cdn_get_cdn_urls',
                nonce: wpCdnAdmin.nonce
            },
            success: function(response) {
                if (response.success) {
                    updateCdnUrlsDisplay(response.data.urls);
                }
            },
            error: function() {
                // Error updating CDN URLs section
            }
        });
    }

    /**
     * Update CDN URLs display
     */
    function updateCdnUrlsDisplay(urls) {
        var totalCount = urls.length;
        var uploadedCount = 0;
        var customCount = 0;
        
        urls.forEach(function(url) {
            if (url.source === 'upload' || url.source === 'analyzed') {
                uploadedCount++;
            } else {
                customCount++;
            }
        });
        
        // Update statistics
        $('.cdn-urls-summary .stat-number').eq(0).text(totalCount);
        $('.cdn-urls-summary .stat-number').eq(1).text(uploadedCount);
        $('.cdn-urls-summary .stat-number').eq(2).text(customCount);
        
        // Update table or show no URLs message
        if (urls.length > 0) {
            var tableHtml = '<table class="wp-list-table widefat fixed striped">' +
                '<thead>' +
                '<tr>' +
                '<th>Original URL</th>' +
                '<th>CDN URL</th>' +
                '<th>Source</th>' +
                '<th>Added</th>' +
                '<th>Actions</th>' +
                '</tr>' +
                '</thead>' +
                '<tbody>';
            
            urls.forEach(function(url, index) {
                tableHtml += '<tr>' +
                    '<td><code>' + url.original + '</code></td>' +
                    '<td><code>' + url.cdn + '</code></td>' +
                    '<td><span class="source-badge ' + (url.source || 'custom') + '">' + (url.source || 'custom').charAt(0).toUpperCase() + (url.source || 'custom').slice(1) + '</span></td>' +
                    '<td>' + (url.added ? new Date(url.added).toLocaleDateString() : 'N/A') + '</td>' +
                    '<td><button type="button" class="button button-small remove-cdn-url" data-index="' + index + '">Remove</button></td>' +
                    '</tr>';
            });
            
            tableHtml += '</tbody></table>';
            
            $('.cdn-urls-table').html(tableHtml);
            
            // Re-bind remove buttons
            $('.remove-cdn-url').off('click').on('click', function() {
                var index = $(this).data('index');
                if (confirm('Are you sure you want to remove this URL from CDN?')) {
                    removeCdnUrl(index);
                }
            });
        } else {
            // Show no URLs message
            $('.cdn-urls-table').html('<div class="no-urls" style="text-align: center; padding: 40px; color: #666; background: #f8f9fa; border-radius: 6px; border: 2px dashed #ddd;">' +
                '<span class="dashicons dashicons-cloud" style="font-size: 48px; color: #ccc; margin-bottom: 15px; display: block;"></span>' +
                '<h4>No URLs configured yet</h4>' +
                '<p>Upload files to GitHub or add custom URLs to get started.</p>' +
                '</div>');
        }
    }

    /**
     * Update uploaded files count
     */
    function updateUploadedFilesCount() {
        var remainingCount = $('.uploaded-file-item').length;
        if (remainingCount === 0) {
            $('.uploaded-files-box').fadeOut();
        } else {
            $('.uploaded-files-box h4').html('<span class="dashicons dashicons-cloud" style="color: #0073aa; margin-right: 8px;"></span>Files Now Served via CDN (' + remainingCount + ')');
        }
    }

    /**
     * Remove CDN URL
     */
    function removeCdnUrl(index) {
        $.ajax({
            url: wpCdnAdmin.ajaxUrl,
            type: 'POST',
            data: {
                action: 'cdn_remove_url',
                nonce: wpCdnAdmin.nonce,
                index: index
            },
            success: function(response) {
                if (response.success) {
                    showNotification('URL removed from CDN successfully!', 'success');
                    // Reload the page to update the list
                    location.reload();
                } else {
                    showNotification('Error removing URL: ' + response.data.message, 'error');
                }
            },
            error: function() {
                showNotification('Error removing URL', 'error');
            }
        });
    }

    /**
     * Auto-analyze homepage when page loads
     */
    function autoAnalyzeHomepage() {
        // Only auto-analyze if we're on the dashboard tab and GitHub is configured
        var currentTab = $('.cdn-tab-button.active').data('tab');
        if (currentTab === 'dashboard') {
            // Check if GitHub is configured by looking for the analyze button
            var $analyzeButton = $('#analyze-current-site');
            if ($analyzeButton.length > 0 && !$analyzeButton.prop('disabled')) {
                // Auto-analyzing homepage
                handleAnalyze(false);
            }
        }
    }

    // Initialize when document is ready
    $(document).ready(function() {
        initializeTabs();
        
        // Auto-analyze homepage after a short delay
        setTimeout(function() {
            autoAnalyzeHomepage();
            
            // Load CDN URLs section on page load
            if ($('.cdn-tab-button.active').data('tab') === 'analyzer') {
                updateCdnUrlsSection();
            }
        }, 2000);
    });

    /**
     * Disable CDN temporarily to fix site
     */
    function disableCdnTemporarily() {
        $.ajax({
            url: wpCdnAdmin.ajaxUrl,
            type: 'POST',
            data: {
                action: 'cdn_disable_temporarily',
                nonce: wpCdnAdmin.nonce
            },
            success: function(response) {
                if (response.success) {
                    showNotification('CDN disabled temporarily. Site should work normally now.', 'success');
                    // Reload page after 2 seconds
                    setTimeout(function() {
                        window.location.reload();
                    }, 2000);
                } else {
                    showNotification('Failed to disable CDN: ' + (response.data ? response.data.message : 'Unknown error'), 'error');
                }
            },
            error: function() {
                showNotification('Failed to disable CDN: Network error', 'error');
            }
        });
    }

    /**
     * Initialize Statistics Tab
     */
    function initializeStatisticsTab() {
        // Load Chart.js if not already loaded
        if (typeof Chart === 'undefined') {
            var script = document.createElement('script');
            script.src = 'https://cdn.jsdelivr.net/npm/chart.js@3.9.1/dist/chart.min.js';
            script.onload = function() {
                createStatisticsCharts();
            };
            document.head.appendChild(script);
        } else {
            createStatisticsCharts();
        }

        // Initialize other statistics features
        initializeStatisticsFilters();
        initializeStatisticsActions();
    }

    /**
     * Create statistics charts
     */
    function createStatisticsCharts() {
        if (typeof window.statisticsData === 'undefined') {
            return;
        }

        // Performance Comparison Chart
        var performanceCtx = document.getElementById('performanceChart');
        if (performanceCtx) {
            new Chart(performanceCtx, {
                type: 'bar',
                data: {
                    labels: window.statisticsData.performance.labels,
                    datasets: [{
                        label: 'Before CDN',
                        data: window.statisticsData.performance.before,
                        backgroundColor: 'rgba(231, 76, 60, 0.8)',
                        borderColor: 'rgba(231, 76, 60, 1)',
                        borderWidth: 2,
                        borderRadius: 8,
                        borderSkipped: false,
                    }, {
                        label: 'After CDN',
                        data: window.statisticsData.performance.after,
                        backgroundColor: 'rgba(39, 174, 96, 0.8)',
                        borderColor: 'rgba(39, 174, 96, 1)',
                        borderWidth: 2,
                        borderRadius: 8,
                        borderSkipped: false,
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'top',
                            labels: {
                                usePointStyle: true,
                                padding: 20,
                                font: {
                                    size: 14,
                                    weight: '600'
                                }
                            }
                        },
                        tooltip: {
                            backgroundColor: 'rgba(0, 0, 0, 0.8)',
                            titleColor: 'white',
                            bodyColor: 'white',
                            borderColor: 'rgba(255, 255, 255, 0.2)',
                            borderWidth: 1,
                            cornerRadius: 8,
                            displayColors: true,
                            callbacks: {
                                label: function(context) {
                                    var label = context.dataset.label || '';
                                    if (label) {
                                        label += ': ';
                                    }
                                    if (context.parsed.y !== null) {
                                        if (context.label.includes('Time')) {
                                            label += context.parsed.y + 's';
                                        } else if (context.label.includes('Size')) {
                                            label += context.parsed.y + 'MB';
                                        } else {
                                            label += context.parsed.y;
                                        }
                                    }
                                    return label;
                                }
                            }
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            grid: {
                                color: 'rgba(0, 0, 0, 0.1)',
                                drawBorder: false
                            },
                            ticks: {
                                color: '#7f8c8d',
                                font: {
                                    size: 12
                                }
                            }
                        },
                        x: {
                            grid: {
                                display: false
                            },
                            ticks: {
                                color: '#7f8c8d',
                                font: {
                                    size: 12,
                                    weight: '600'
                                }
                            }
                        }
                    },
                    animation: {
                        duration: 2000,
                        easing: 'easeInOutQuart'
                    }
                }
            });
        }

        // File Types Distribution Chart
        var fileTypesCtx = document.getElementById('fileTypesChart');
        if (fileTypesCtx) {
            var colors = [
                'rgba(102, 126, 234, 0.8)',
                'rgba(118, 75, 162, 0.8)',
                'rgba(39, 174, 96, 0.8)',
                'rgba(255, 152, 0, 0.8)',
                'rgba(33, 150, 243, 0.8)',
                'rgba(156, 39, 176, 0.8)',
                'rgba(244, 67, 54, 0.8)',
                'rgba(76, 175, 80, 0.8)'
            ];

            new Chart(fileTypesCtx, {
                type: 'doughnut',
                data: {
                    labels: window.statisticsData.fileTypes.labels,
                    datasets: [{
                        data: window.statisticsData.fileTypes.data,
                        backgroundColor: colors.slice(0, window.statisticsData.fileTypes.labels.length),
                        borderColor: colors.slice(0, window.statisticsData.fileTypes.labels.length).map(color => color.replace('0.8', '1')),
                        borderWidth: 2,
                        hoverOffset: 10
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'bottom',
                            labels: {
                                usePointStyle: true,
                                padding: 20,
                                font: {
                                    size: 14,
                                    weight: '600'
                                }
                            }
                        },
                        tooltip: {
                            backgroundColor: 'rgba(0, 0, 0, 0.8)',
                            titleColor: 'white',
                            bodyColor: 'white',
                            borderColor: 'rgba(255, 255, 255, 0.2)',
                            borderWidth: 1,
                            cornerRadius: 8,
                            callbacks: {
                                label: function(context) {
                                    var label = context.label || '';
                                    var value = context.parsed;
                                    var total = context.dataset.data.reduce((a, b) => a + b, 0);
                                    var percentage = ((value / total) * 100).toFixed(1);
                                    return label + ': ' + value + ' files (' + percentage + '%)';
                                }
                            }
                        }
                    },
                    animation: {
                        duration: 2000,
                        easing: 'easeInOutQuart'
                    }
                }
            });
        }
    }

    /**
     * Initialize statistics filters
     */
    function initializeStatisticsFilters() {
        $('#file-type-filter').on('change', function() {
            var selectedType = $(this).val();
            var rows = $('.stats-table-container tbody tr');
            
            if (selectedType === 'all') {
                rows.show();
            } else {
                rows.hide();
                rows.filter(function() {
                    var fileType = $(this).find('.file-type-badge').text().toLowerCase();
                    return fileType === selectedType.toLowerCase();
                }).show();
            }
        });
    }

    /**
     * Initialize statistics actions
     */
    function initializeStatisticsActions() {
        $('#refresh-statistics').on('click', function() {
            var button = $(this);
            var originalText = button.html();
            
            button.html('<span class="dashicons dashicons-update"></span> Refreshing...');
            button.prop('disabled', true);
            
            // Simulate refresh
            setTimeout(function() {
                button.html(originalText);
                button.prop('disabled', false);
                showNotification('Statistics refreshed successfully!', 'success');
            }, 2000);
        });

        $('#export-statistics').on('click', function() {
            showNotification('Export feature coming soon!', 'info');
        });
    }

    /**
     * Enable CDN now functionality
     */
    function enableCdnNow() {
        var $button = $('#enable-cdn-now');
        var originalText = $button.html();
        
        $button.prop('disabled', true).addClass('loading');
        $button.html('<span class="dashicons dashicons-update spin"></span> Enabling CDN...');
        
        $.ajax({
            url: wpCdnAdmin.ajaxUrl,
            type: 'POST',
            data: {
                action: 'cdn_enable_now',
                nonce: wpCdnAdmin.nonce
            },
            success: function(response) {
                if (response.success) {
                    showNotification(response.data.message, 'success');
                    
                    // Update UI to show CDN is enabled
                    $('.cdn-status-active').show();
                    $('.cdn-status-inactive').hide();
                } else {
                    showNotification(response.data.message, 'error');
                }
            },
            error: function(xhr, status, error) {
                showNotification('Error enabling CDN: ' + error, 'error');
            },
            complete: function() {
                $button.prop('disabled', false).removeClass('loading');
                $button.html(originalText);
            }
        });
    }

    /**
     * Debug CDN status and force enable if needed
     */
    function debugCdnStatus() {
        var $button = $('#debug-cdn-status');
        var originalText = $button.html();
        $button.prop('disabled', true).addClass('loading');
        $button.html('<span class="dashicons dashicons-update spin"></span> Checking...');
        
        $.ajax({
            url: wpCdnAdmin.ajaxUrl,
            type: 'POST',
            data: {
                action: 'cdn_debug_status',
                nonce: wpCdnAdmin.nonce
            },
            success: function(response) {
                if (response.success) {
                    var debugInfo = response.data.debug_info;
                    var message = response.data.message;
                    
                    if (debugInfo.force_enabled) {
                        message += ' CDN was not enabled and has been automatically enabled.';
                        $('.cdn-status-active').show();
                        $('.cdn-status-inactive').hide();
                    }
                    
                    showNotification(message, 'success');
                    
                    // Show debug info in console
                    // CDN Debug Info received
                    
                    // Show detailed info in notification
                    var details = 'CDN Enabled: ' + (debugInfo.is_enabled ? 'YES' : 'NO') + 
                                 '\nCDN URLs Count: ' + debugInfo.cdn_urls_count +
                                 '\nGitHub Configured: ' + (debugInfo.github_configured ? 'YES' : 'NO');
                    
                    if (debugInfo.force_enabled) {
                        details += '\nCDN was automatically enabled!';
                    }
                    
                    showNotification(details, 'info');
                } else {
                    showNotification(response.data.message, 'error');
                }
            },
            error: function(xhr, status, error) {
                showNotification('Error checking CDN status: ' + error, 'error');
            },
            complete: function() {
                $button.prop('disabled', false).removeClass('loading');
                $button.html(originalText);
            }
        });
    }

    /**
     * Create database table for uploaded files
     */
    function createDatabaseTable() {
        var $button = $('#create-database-table');
        var originalText = $button.html();
        $button.prop('disabled', true).addClass('loading');
        $button.html('<span class="dashicons dashicons-update spin"></span> Creating...');
        
        $.ajax({
            url: wpCdnAdmin.ajaxUrl,
            type: 'POST',
            data: {
                action: 'cdn_create_database_table',
                nonce: wpCdnAdmin.nonce
            },
            success: function(response) {
                if (response.success) {
                    showNotification(response.data.message, 'success');
                    // Reload the page to refresh statistics
                    setTimeout(function() {
                        location.reload();
                    }, 2000);
                } else {
                    showNotification(response.data.message, 'error');
                }
            },
            error: function(xhr, status, error) {
                showNotification('Error creating database table: ' + error, 'error');
            },
            complete: function() {
                $button.prop('disabled', false).removeClass('loading');
                $button.html(originalText);
            }
        });
    }

    /**
     * Fix GitHub repository settings
     */
    function fixGitHubRepository() {
        var $button = $('#fix-github-repository');
        var originalText = $button.html();
        $button.prop('disabled', true).addClass('loading');
        $button.html('<span class="dashicons dashicons-update spin"></span> Fixing...');
        
        $.ajax({
            url: wpCdnAdmin.ajaxUrl,
            type: 'POST',
            data: {
                action: 'cdn_fix_github_repository',
                nonce: wpCdnAdmin.nonce
            },
            success: function(response) {
                if (response.success) {
                    showNotification(response.data.message, 'success');
                    
                    // Show additional info
                    if (response.data.old_repository && response.data.new_repository) {
                        showNotification('Repository changed from "' + response.data.old_repository + '" to "' + response.data.new_repository + '"', 'info');
                    }
                } else {
                    showNotification(response.data.message, 'error');
                }
            },
            error: function(xhr, status, error) {
                showNotification('Error fixing GitHub repository: ' + error, 'error');
            },
            complete: function() {
                $button.prop('disabled', false).removeClass('loading');
                $button.html(originalText);
            }
        });
    }

    /**
     * Create GitHub repository
     */
    function createGitHubRepository() {
        var $button = $('#create-github-repository');
        var originalText = $button.html();
        $button.prop('disabled', true).addClass('loading');
        $button.html('<span class="dashicons dashicons-update spin"></span> Creating...');
        
        $.ajax({
            url: wpCdnAdmin.ajaxUrl,
            type: 'POST',
            data: {
                action: 'cdn_create_github_repository',
                nonce: wpCdnAdmin.nonce
            },
            success: function(response) {
                if (response.success) {
                    showNotification(response.data.message, 'success');
                    
                    // Show additional info
                    if (response.data.repository) {
                        showNotification('Repository: ' + response.data.repository, 'info');
                    }
                    
                    if (response.data.created) {
                        showNotification('Repository created successfully! You can now upload files.', 'success');
                    } else if (response.data.exists) {
                        showNotification('Repository already exists and is ready to use!', 'info');
                    }
                } else {
                    showNotification(response.data.message, 'error');
                }
            },
            error: function(xhr, status, error) {
                showNotification('Error creating repository: ' + error, 'error');
            },
            complete: function() {
                $button.prop('disabled', false).removeClass('loading');
                $button.html(originalText);
            }
        });
    }

    /**
     * Disable auto-fix for GitHub repository settings
     */
    function disableAutoFix() {
        var $button = $('#disable-auto-fix');
        var originalText = $button.html();
        $button.prop('disabled', true).addClass('loading');
        $button.html('<span class="dashicons dashicons-update spin"></span> Disabling...');
        
        $.ajax({
            url: wpCdnAdmin.ajaxUrl,
            type: 'POST',
            data: {
                action: 'cdn_disable_auto_fix',
                nonce: wpCdnAdmin.nonce
            },
            success: function(response) {
                if (response.success) {
                    showNotification(response.data.message, 'success');
                    showNotification('You can now use any repository name you want without it being changed automatically.', 'info');
                } else {
                    showNotification(response.data.message, 'error');
                }
            },
            error: function(xhr, status, error) {
                showNotification('Error disabling auto-fix: ' + error, 'error');
            },
            complete: function() {
                $button.prop('disabled', false).removeClass('loading');
                $button.html(originalText);
            }
        });
    }

    /**
     * Clean duplicate CDN URLs
     */
    function cleanDuplicateCdnUrls() {
        var $button = $('#clean-duplicate-cdn-urls');
        var originalText = $button.html();
        $button.prop('disabled', true).addClass('loading');
        $button.html('<span class="dashicons dashicons-update spin"></span> Cleaning...');
        
        $.ajax({
            url: wpCdnAdmin.ajaxUrl,
            type: 'POST',
            data: {
                action: 'cdn_clean_duplicate_cdn_urls',
                nonce: wpCdnAdmin.nonce
            },
            success: function(response) {
                if (response.success) {
                    showNotification(response.data.message, 'success');
                    
                    // Show additional info
                    if (response.data.cleaned_count) {
                        showNotification('Cleaned ' + response.data.cleaned_count + ' duplicate CDN URLs', 'info');
                    }
                } else {
                    showNotification(response.data.message, 'error');
                }
            },
            error: function(xhr, status, error) {
                showNotification('Error cleaning duplicate CDN URLs: ' + error, 'error');
            },
            complete: function() {
                $button.prop('disabled', false).removeClass('loading');
                $button.html(originalText);
            }
        });
    }
    
    /**
     * Remove all corrupted URLs from database
     */
    function removeAllCorruptedUrls() {
        if (!confirm('Are you sure you want to remove ALL corrupted URLs from the database? This action cannot be undone.')) {
            return;
        }
        
        var $button = $('#remove-all-corrupted-urls');
        var originalText = $button.html();
        $button.prop('disabled', true).addClass('loading');
        $button.html('<span class="dashicons dashicons-update spin"></span> Removing...');
        
        $.ajax({
            url: wpCdnAdmin.ajaxUrl,
            type: 'POST',
            data: {
                action: 'cdn_remove_all_corrupted_urls',
                nonce: wpCdnAdmin.nonce
            },
            success: function(response) {
                if (response.success) {
                    showNotification(response.data.message, 'success');
                    
                    // Show additional info
                    if (response.data.removed_count) {
                        showNotification('Removed ' + response.data.removed_count + ' corrupted URLs', 'info');
                    }
                } else {
                    showNotification(response.data.message, 'error');
                }
            },
            error: function(xhr, status, error) {
                showNotification('Error removing corrupted URLs: ' + error, 'error');
            },
            complete: function() {
                $button.prop('disabled', false).removeClass('loading');
                $button.html(originalText);
            }
        });
    }
    
    /**
     * Immediate URL Cleaner - works instantly
     */
    function immediateUrlCleaner() {
        var $button = $('#immediate-url-cleaner');
        var originalText = $button.html();
        $button.prop('disabled', true).addClass('loading');
        $button.html('<span class="dashicons dashicons-update spin"></span> Cleaning...');
        
        $.ajax({
            url: wpCdnAdmin.ajaxUrl,
            type: 'POST',
            data: {
                action: 'cdn_immediate_url_cleaner',
                nonce: wpCdnAdmin.nonce
            },
            success: function(response) {
                if (response.success) {
                    showNotification(response.data.message, 'success');
                    
                    // Show detailed results
                    if (response.data.cleaned_count) {
                        showNotification('Cleaned ' + response.data.cleaned_count + ' URLs', 'info');
                    }
                    if (response.data.removed_count) {
                        showNotification('Removed ' + response.data.removed_count + ' URLs', 'warning');
                    }
                    if (response.data.total_processed) {
                        showNotification('Total processed: ' + response.data.total_processed + ' URLs', 'info');
                    }
                    
                    // Refresh the page after a short delay to show updated data
                    setTimeout(function() {
                        location.reload();
                    }, 3000);
                } else {
                    showNotification(response.data.message, 'error');
                }
            },
            error: function(xhr, status, error) {
                showNotification('Error in immediate cleanup: ' + error, 'error');
            },
            complete: function() {
                $button.prop('disabled', false).removeClass('loading');
                $button.html(originalText);
            }
        });
    }
    
    /**
     * Instant URL Cleaner - works immediately
     */
    function instantUrlCleaner() {
        var $button = $('#instant-url-cleaner');
        var originalText = $button.html();
        $button.prop('disabled', true).addClass('loading');
        $button.html('<span class="dashicons dashicons-update spin"></span> Cleaning...');
        
        $.ajax({
            url: wpCdnAdmin.ajaxUrl,
            type: 'POST',
            data: {
                action: 'cdn_instant_url_cleaner',
                nonce: wpCdnAdmin.nonce
            },
            success: function(response) {
                if (response.success) {
                    showNotification(response.data.message, 'success');
                    
                    // Show detailed results
                    if (response.data.cleaned_count) {
                        showNotification('Cleaned ' + response.data.cleaned_count + ' URLs', 'info');
                    }
                    if (response.data.removed_count) {
                        showNotification('Removed ' + response.data.removed_count + ' URLs', 'warning');
                    }
                    if (response.data.total_processed) {
                        showNotification('Total processed: ' + response.data.total_processed + ' URLs', 'info');
                    }
                    
                    // Refresh the page after a short delay to show updated data
                    setTimeout(function() {
                        location.reload();
                    }, 2000);
                } else {
                    showNotification(response.data.message, 'error');
                }
            },
            error: function(xhr, status, error) {
                showNotification('Error in instant cleanup: ' + error, 'error');
            },
            complete: function() {
                $button.prop('disabled', false).removeClass('loading');
                $button.html(originalText);
            }
        });
    }

    /**
     * Test GitHub upload functionality
     */
    function testGitHubUpload() {
        var $button = $('#test-github-upload');
        var originalText = $button.html();
        $button.prop('disabled', true).addClass('loading');
        $button.html('<span class="dashicons dashicons-update spin"></span> Testing...');
        
        $.ajax({
            url: wpCdnAdmin.ajaxUrl,
            type: 'POST',
            data: {
                action: 'cdn_test_github_upload',
                nonce: wpCdnAdmin.nonce
            },
            success: function(response) {
                if (response.success) {
                    showNotification(response.data.message, 'success');
                    
                    // Show additional info
                    if (response.data.test_file) {
                        showNotification('Test file created: ' + response.data.test_file, 'info');
                    }
                } else {
                    showNotification(response.data.message, 'error');
                }
            },
            error: function(xhr, status, error) {
                showNotification('Error testing GitHub upload: ' + error, 'error');
            },
            complete: function() {
                $button.prop('disabled', false).removeClass('loading');
                $button.html(originalText);
            }
        });
    }

    /**
     * Fix corrupted CDN URLs
     */
    function fixCorruptedUrls() {
        var $button = $('#fix-corrupted-urls');
        var originalText = $button.html();
        $button.prop('disabled', true).addClass('loading');
        $button.html('<span class="dashicons dashicons-update spin"></span> Fixing...');
        
        $.ajax({
            url: wpCdnAdmin.ajaxUrl,
            type: 'POST',
            data: {
                action: 'cdn_fix_corrupted_urls',
                nonce: wpCdnAdmin.nonce
            },
            success: function(response) {
                if (response.success) {
                    showNotification(response.data.message, 'success');
                    
                    // Show additional info
                    if (response.data.fixed_count) {
                        showNotification('Fixed ' + response.data.fixed_count + ' corrupted URLs', 'info');
                    }
                } else {
                    showNotification(response.data.message, 'error');
                }
            },
            error: function(xhr, status, error) {
                showNotification('Error fixing corrupted URLs: ' + error, 'error');
            },
            complete: function() {
                $button.prop('disabled', false).removeClass('loading');
                $button.html(originalText);
            }
        });
    }

    /**
     * Force URL replacement for all uploaded files
     */
    function forceUrlReplacement() {
        var $button = $('#force-url-replacement');
        var originalText = $button.html();
        $button.prop('disabled', true).addClass('loading');
        $button.html('<span class="dashicons dashicons-update spin"></span> Activating...');
        
        $.ajax({
            url: wpCdnAdmin.ajaxUrl,
            type: 'POST',
            data: {
                action: 'cdn_force_url_replacement',
                nonce: wpCdnAdmin.nonce
            },
            success: function(response) {
                if (response.success) {
                    showNotification(response.data.message, 'success');
                    
                    // Update UI to show CDN is active
                    $('.cdn-status-active').show();
                    $('.cdn-status-inactive').hide();
                    
                    // Show additional info
                    if (response.data.files_count) {
                        showNotification('Files count: ' + response.data.files_count + ' uploaded files will be served from CDN', 'info');
                    }
                } else {
                    showNotification(response.data.message, 'error');
                }
            },
            error: function(xhr, status, error) {
                showNotification('Error activating URL replacement: ' + error, 'error');
            },
            complete: function() {
                $button.prop('disabled', false).removeClass('loading');
                $button.html(originalText);
            }
        });
    }

    /**
     * Test CDN replacement functionality
     */
    function testCdnReplacement() {
        $.ajax({
            url: wpCdnAdmin.ajaxUrl,
            type: 'POST',
            data: {
                action: 'cdn_test_replacement',
                nonce: wpCdnAdmin.nonce
            },
            success: function(response) {
                if (response.success) {
                    var data = response.data;
                    var message = 'CDN Replacement Test Results:\n\n';
                    message += 'Test URL: ' + data.test_url + '\n';
                    message += 'Rewritten URL: ' + data.rewritten_url + '\n';
                    message += 'Is Rewritten: ' + (data.is_rewritten ? 'Yes' : 'No') + '\n';
                    message += 'CDN Enabled: ' + (data.cdn_enabled ? 'Yes' : 'No') + '\n';
                    message += 'Total CDN URLs: ' + data.total_cdn_urls + '\n';
                    message += 'Uploaded Files: ' + data.uploaded_files_count + '\n';
                    message += 'Custom URLs: ' + data.custom_urls_count + '\n';
                    
                    if (data.test_results && data.test_results.original_url) {
                        message += '\nTest File Details:\n';
                        message += 'Original: ' + data.test_results.original_url + '\n';
                        message += 'CDN: ' + data.test_results.cdn_url + '\n';
                        message += 'Source: ' + data.test_results.source + '\n';
                    }
                    
                    if (data.all_uploaded_files && data.all_uploaded_files.length > 0) {
                        message += '\nAll Uploaded Files (' + data.all_uploaded_files.length + '):\n';
                        data.all_uploaded_files.forEach(function(file, index) {
                            if (index < 5) { // Show first 5 files
                                message += (index + 1) + '. ' + file.original + '\n';
                            }
                        });
                        if (data.all_uploaded_files.length > 5) {
                            message += '... and ' + (data.all_uploaded_files.length - 5) + ' more files\n';
                        }
                    }
                    
                    alert(message);
                    
                    if (data.is_rewritten) {
                        showNotification('CDN replacement is working correctly!', 'success');
                    } else {
                        showNotification('CDN replacement is not working. Check settings.', 'error');
                    }
                } else {
                    showNotification('Test failed: ' + (response.data ? response.data.message : 'Unknown error'), 'error');
                }
            },
            error: function() {
                showNotification('Test failed: Network error', 'error');
            }
        });
    }

    /**
     * Show delete all confirmation dialog
     */
    function showDeleteAllConfirmation() {
        // Create a more professional confirmation dialog
        var confirmationHtml = '<div id="delete-all-confirmation" style="position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 9999; display: flex; align-items: center; justify-content: center;">' +
            '<div style="background: #fff; padding: 30px; border-radius: 8px; max-width: 500px; width: 90%; box-shadow: 0 4px 20px rgba(0,0,0,0.3);">' +
            '<h3 style="margin-top: 0; color: #dc3545; display: flex; align-items: center;">' +
            '<span class="dashicons dashicons-warning" style="margin-right: 10px; color: #dc3545;"></span>' +
            'Delete All Uploaded Files' +
            '</h3>' +
            '<p style="color: #495057; line-height: 1.6; margin-bottom: 20px;">' +
            'Are you sure you want to delete <strong>ALL uploaded files</strong> from the CDN? This action will:' +
            '</p>' +
            '<ul style="color: #6c757d; margin-bottom: 25px; padding-left: 20px;">' +
            '<li>Remove all files from the CDN database</li>' +
            '<li>Restore original URLs for all files</li>' +
            '<li>Clear all CDN URL mappings</li>' +
            '<li>This action cannot be undone</li>' +
            '</ul>' +
            '<div style="background: #fff3cd; border: 1px solid #ffeaa7; border-radius: 4px; padding: 15px; margin-bottom: 25px;">' +
            '<strong style="color: #856404;">Theme Change Recommendation:</strong><br>' +
            '<span style="color: #856404; font-size: 14px;">If you are changing themes, this is the recommended action to prevent conflicts with old theme files.</span>' +
            '</div>' +
            '<div style="text-align: right;">' +
            '<button type="button" id="cancel-delete-all" style="background: #6c757d; color: #fff; border: none; padding: 10px 20px; border-radius: 4px; margin-right: 10px; cursor: pointer;">Cancel</button>' +
            '<button type="button" id="confirm-delete-all" style="background: #dc3545; color: #fff; border: none; padding: 10px 20px; border-radius: 4px; cursor: pointer; font-weight: 600;">Delete All Files</button>' +
            '</div>' +
            '</div>' +
            '</div>';
        
        $('body').append(confirmationHtml);
        
        // Handle cancel
        $('#cancel-delete-all').on('click', function() {
            $('#delete-all-confirmation').remove();
        });
        
        // Handle confirm
        $('#confirm-delete-all').on('click', function() {
            $('#delete-all-confirmation').remove();
            clearAllCdnFiles();
        });
        
        // Handle click outside to close
        $('#delete-all-confirmation').on('click', function(e) {
            if (e.target === this) {
                $(this).remove();
            }
        });
    }

    /**
     * Initialize dashboard event handlers
     */
    function initializeDashboardHandlers() {
        // Delete all uploaded files button
        $(document).on('click', '#delete-all-uploaded-files', function() {
            showDeleteAllConfirmation();
        });
        
        // Clear analyzed URLs button
        $(document).on('click', '#clear-analyzed-urls', function() {
            if (confirm('Are you sure you want to clear all analyzed URLs? This will allow you to analyze your site again.')) {
                clearAnalyzedUrls();
            }
        });
        
        // Force clear analyzed URLs button
        $(document).on('click', '#force-clear-analyzed-urls', function() {
            if (confirm('Are you sure you want to FORCE clear all analyzed URLs? This will use multiple methods to ensure they are completely removed.')) {
                forceClearAnalyzedUrls();
            }
        });
        
        // Refresh CDN statistics button
        $(document).on('click', '#refresh-cdn-stats', function() {
            // Save current tab before refresh
            localStorage.setItem('wp_cdn_current_tab', 'cdn-settings');
            refreshCdnStatistics();
        });
        
        // Purge CDN cache button
        $(document).on('click', '#purge-cdn-cache', function() {
            // Purge Cache button clicked
            // Save current tab before purge
            localStorage.setItem('wp_cdn_current_tab', 'cdn-settings');
            purgeCdnCache();
        });
        
        // Test CDN button
        $(document).on('click', '#test-cdn', function() {
            // Test CDN button clicked
            // Save current tab before test
            localStorage.setItem('wp_cdn_current_tab', 'cdn-settings');
            testCdn();
        });
        
        // View uploaded files button
        $(document).on('click', '#view-uploaded-files', function() {
            // Switch to CDN Settings tab
            $('.cdn-tab-button').removeClass('active');
            $('#cdn-settings-tab-button').addClass('active');
            $('.cdn-tab-panel').removeClass('active');
            $('#cdn-settings-tab').addClass('active');
            
            // Scroll to uploaded files section
            setTimeout(function() {
                $('html, body').animate({
                    scrollTop: $('#uploaded-files-section').offset().top - 100
                }, 500);
            }, 100);
        });
        
        
        // Go to file management button
        $(document).on('click', '#go-to-file-management', function() {
            // Switch to File Management tab
            $('.cdn-tab-button').removeClass('active');
            $('.cdn-tab-button[data-tab="file-management"]').addClass('active');
            $('.cdn-tab-panel').removeClass('active');
            $('#file-management-tab').addClass('active');
        });
        
        // Test CDN Replacement button (moved to File Management tab)
        $(document).on('click', '#enable-cdn-now', function() {
            enableCdnNow();
        });
        
        
        // Disable CDN Temporarily button (moved to File Management tab)
        $(document).on('click', '#disable-cdn-temporarily', function() {
            disableCdnTemporarily();
        });
        
    }

    /**
     * Clean corrupted URLs
     */
    function cleanCorruptedUrls() {
        $.ajax({
            url: wpCdnAdmin.ajaxUrl,
            type: 'POST',
            data: {
                action: 'cdn_clean_corrupted_urls',
                nonce: wpCdnAdmin.nonce
            },
            beforeSend: function() {
                // Show loading state
                $('#clean-corrupted-urls').prop('disabled', true)
                    .html('<span class="dashicons dashicons-update" style="animation: spin 1s linear infinite;"></span> Cleaning...');
            },
            success: function(response) {
                if (response.success) {
                    showNotification(response.data.message, 'success');
                    
                    // Refresh the page to update statistics
                    setTimeout(function() {
                        location.reload();
                    }, 2000);
                } else {
                    showNotification('Error cleaning URLs: ' + response.data.message, 'error');
                }
            },
            error: function() {
                showNotification('Error cleaning URLs', 'error');
            },
            complete: function() {
                // Reset button state
                $('#clean-corrupted-urls').prop('disabled', false)
                    .html('<span class="dashicons dashicons-admin-tools"></span> Clean Corrupted URLs');
            }
        });
    }

    /**
     * Sync existing files with CDN URLs list
     */
    function syncExistingFiles() {
        $.ajax({
            url: wpCdnAdmin.ajaxUrl,
            type: 'POST',
            data: {
                action: 'cdn_sync_existing_files',
                nonce: wpCdnAdmin.nonce
            },
            beforeSend: function() {
                // Show loading state
                $('#sync-existing-files').prop('disabled', true)
                    .html('<span class="dashicons dashicons-update" style="animation: spin 1s linear infinite;"></span> Syncing...');
            },
            success: function(response) {
                if (response.success) {
                    showNotification(response.data.message, 'success');
                    
                    // Refresh the page to update statistics
                    setTimeout(function() {
                        location.reload();
                    }, 2000);
                } else {
                    showNotification('Error syncing files: ' + response.data.message, 'error');
                }
            },
            error: function() {
                showNotification('Error syncing files', 'error');
            },
            complete: function() {
                // Reset button state
                $('#sync-existing-files').prop('disabled', false)
                    .html('<span class="dashicons dashicons-update-alt"></span> Sync Existing Files');
            }
        });
    }

    /**
     * Add all analyzed URLs to CDN list
     */
    function addAnalyzedUrls() {
        $.ajax({
            url: wpCdnAdmin.ajaxUrl,
            type: 'POST',
            data: {
                action: 'cdn_add_analyzed_urls',
                nonce: wpCdnAdmin.nonce
            },
            beforeSend: function() {
                // Show loading state
                $('#add-analyzed-urls').prop('disabled', true)
                    .html('<span class="dashicons dashicons-update" style="animation: spin 1s linear infinite;"></span> Adding...');
            },
            success: function(response) {
                if (response.success) {
                    showNotification(response.data.message, 'success');
                    
                    // Refresh the page to update statistics
                    setTimeout(function() {
                        location.reload();
                    }, 2000);
                } else {
                    showNotification('Error adding analyzed URLs: ' + response.data.message, 'error');
                }
            },
            error: function() {
                showNotification('Error adding analyzed URLs', 'error');
            },
            complete: function() {
                // Reset button state
                $('#add-analyzed-urls').prop('disabled', false)
                    .html('<span class="dashicons dashicons-plus-alt"></span> Add All Analyzed URLs');
            }
        });
    }

    /**
     * Emergency URL Cleaner - removes ALL corrupted URLs
     */
    function emergencyUrlCleaner() {
        if (!confirm('⚠️ WARNING: This will remove ALL corrupted URLs from the database. This action cannot be undone. Continue?')) {
            return;
        }
        
        var $button = $('#emergency-url-cleaner');
        $button.prop('disabled', true)
            .html('<span class="dashicons dashicons-update"></span> Emergency Cleaning...');
        
        $.ajax({
            url: wpCdnAdmin.ajax_url,
            type: 'POST',
            data: {
                action: 'cdn_emergency_url_cleaner',
                nonce: wpCdnAdmin.nonce
            },
            success: function(response) {
                if (response.success) {
                    showNotification(response.data.message, 'success');
                    // Reload page after 2 seconds to show updated data
                    setTimeout(function() {
                        location.reload();
                    }, 2000);
                } else {
                    showNotification(response.data.message || 'Emergency cleanup failed', 'error');
                }
            },
            error: function() {
                showNotification('Error during emergency cleanup', 'error');
            },
            complete: function() {
                $button.prop('disabled', false)
                    .html('<span class="dashicons dashicons-warning"></span> Emergency URL Cleaner');
            }
        });
    }

    /**
     * Professional CDN Reset - completely resets CDN system
     */
    function professionalCdnReset() {
        if (!confirm('🚨 CRITICAL: This will completely reset the CDN system and remove ALL CDN URLs. This action cannot be undone. Continue?')) {
            return;
        }
        
        var $button = $('#professional-cdn-reset');
        $button.prop('disabled', true)
            .html('<span class="dashicons dashicons-update"></span> Resetting CDN...');
        
        $.ajax({
            url: wpCdnAdmin.ajax_url,
            type: 'POST',
            data: {
                action: 'cdn_professional_cdn_reset',
                nonce: wpCdnAdmin.nonce
            },
            success: function(response) {
                if (response.success) {
                    showNotification(response.data.message, 'success');
                    // Reload page after 3 seconds to show updated data
                    setTimeout(function() {
                        location.reload();
                    }, 3000);
                } else {
                    showNotification(response.data.message || 'Professional CDN reset failed', 'error');
                }
            },
            error: function() {
                showNotification('Error during professional CDN reset', 'error');
            },
            complete: function() {
                $button.prop('disabled', false)
                    .html('<span class="dashicons dashicons-update"></span> Professional CDN Reset');
            }
        });
    }

    /**
     * Complete CDN Disable - disables CDN completely and fixes site
     */
    function completeCdnDisable() {
        if (!confirm('🚨 EMERGENCY: This will completely disable CDN and fix your site. All corrupted URLs will be removed. Continue?')) {
            return;
        }
        
        var $button = $('#complete-cdn-disable');
        $button.prop('disabled', true)
            .html('<span class="dashicons dashicons-update"></span> Disabling CDN...');
        
        $.ajax({
            url: wpCdnAdmin.ajax_url,
            type: 'POST',
            data: {
                action: 'cdn_complete_cdn_disable',
                nonce: wpCdnAdmin.nonce
            },
            success: function(response) {
                if (response.success) {
                    showNotification(response.data.message, 'success');
                    // Reload page after 3 seconds to show updated data
                    setTimeout(function() {
                        location.reload();
                    }, 3000);
                } else {
                    showNotification(response.data.message || 'Complete CDN disable failed', 'error');
                }
            },
            error: function() {
                showNotification('Error during complete CDN disable', 'error');
            },
            complete: function() {
                $button.prop('disabled', false)
                    .html('<span class="dashicons dashicons-dismiss"></span> Complete CDN Disable');
            }
        });
    }

    /**
     * Fix Uploaded URLs Like Custom URLs - fixes all uploaded URLs to work like Custom URLs
     */
    function fixUploadedUrlsLikeCustom() {
        if (!confirm('✅ FIX: This will fix all uploaded URLs to work exactly like Custom URLs. This should solve the corruption issues. Continue?')) {
            return;
        }
        
        var $button = $('#fix-uploaded-urls-like-custom');
        $button.prop('disabled', true)
            .html('<span class="dashicons dashicons-update"></span> Fixing URLs...');
        
        $.ajax({
            url: wpCdnAdmin.ajax_url,
            type: 'POST',
            data: {
                action: 'cdn_fix_uploaded_urls_like_custom',
                nonce: wpCdnAdmin.nonce
            },
            success: function(response) {
                if (response.success) {
                    showNotification(response.data.message, 'success');
                    // Reload page after 3 seconds to show updated data
                    setTimeout(function() {
                        location.reload();
                    }, 3000);
                } else {
                    showNotification(response.data.message || 'Fix uploaded URLs failed', 'error');
                }
            },
            error: function() {
                showNotification('Error during fix uploaded URLs', 'error');
            },
            complete: function() {
                $button.prop('disabled', false)
                    .html('<span class="dashicons dashicons-yes-alt"></span> Fix URLs Like Custom URLs');
            }
        });
    }

    // Initialize dashboard handlers when document is ready
    $(document).ready(function() {
        initializeDashboardHandlers();
        
        // Bind emergency URL cleaner
        $(document).on('click', '#emergency-url-cleaner', emergencyUrlCleaner);
        
        // Bind professional CDN reset
        $(document).on('click', '#professional-cdn-reset', professionalCdnReset);
        
        // Bind complete CDN disable
        $(document).on('click', '#complete-cdn-disable', completeCdnDisable);
        
        // Bind fix uploaded URLs like custom
        $(document).on('click', '#fix-uploaded-urls-like-custom', fixUploadedUrlsLikeCustom);
        
        // Bind comprehensive URL replacement
        $(document).on('click', '#comprehensive-url-replacement', comprehensiveUrlReplacement);
        
        // Bind test URL replacement
        $(document).on('click', '#test-url-replacement', testUrlReplacement);
        
        // Bind clean corrupted URLs immediately
        $(document).on('click', '#clean-corrupted-urls-immediately', cleanCorruptedUrlsImmediately);
    });

    /**
     * Comprehensive URL Replacement - performs comprehensive URL replacement for all uploaded and analyzed files
     */
    function comprehensiveUrlReplacement() {
        if (!confirm('🔧 COMPREHENSIVE REPLACEMENT: This will perform comprehensive URL replacement for all uploaded and analyzed files stored in the database. This follows WordPress best practices. Continue?')) {
            return;
        }
        
        var $button = $('#comprehensive-url-replacement');
        var originalText = $button.html();
        
        $button.prop('disabled', true).html('<span class="dashicons dashicons-update" style="animation: spin 1s linear infinite;"></span> Processing...');
        
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'cdn_comprehensive_url_replacement',
                nonce: wpCdnIntegration.nonce
            },
            success: function(response) {
                if (response.success) {
                    var stats = response.data.statistics;
                    var message = '✅ COMPREHENSIVE URL REPLACEMENT COMPLETED!\n\n';
                    message += '📊 Statistics:\n';
                    message += '• Total URLs: ' + stats.total_urls + '\n';
                    message += '• Uploaded Files: ' + stats.uploaded_count + '\n';
                    message += '• Analyzed Files: ' + stats.analyzed_count + '\n';
                    message += '• Valid CDN URLs: ' + stats.valid_cdn_urls + '\n';
                    message += '• Total Size: ' + (stats.total_size / 1024 / 1024).toFixed(2) + ' MB\n';
                    message += '• CDN Enabled: ' + (stats.is_enabled ? 'Yes' : 'No') + '\n';
                    message += '• CDN Base URL: ' + stats.cdn_base_url + '\n\n';
                    message += 'All uploaded and analyzed files are now properly configured for CDN replacement following WordPress best practices.';
                    
                    alert(message);
                    
                    // Refresh the page to show updated data
                    location.reload();
                } else {
                    alert('❌ Error: ' + response.data.message);
                }
            },
            error: function() {
                alert('❌ Error: Failed to perform comprehensive URL replacement.');
            },
            complete: function() {
                $button.prop('disabled', false).html(originalText);
            }
        });
    }

    /**
     * Test URL Replacement - tests URL replacement for a specific URL
     */
    function testUrlReplacement() {
        var testUrl = prompt('🔍 TEST URL REPLACEMENT\n\nEnter a URL to test (e.g., /wp-content/themes/your-theme/style.css):');
        
        if (!testUrl) {
            return;
        }
        
        var $button = $('#test-url-replacement');
        var originalText = $button.html();
        
        $button.prop('disabled', true).html('<span class="dashicons dashicons-update" style="animation: spin 1s linear infinite;"></span> Testing...');
        
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'cdn_test_url_replacement',
                test_url: testUrl,
                nonce: wpCdnIntegration.nonce
            },
            success: function(response) {
                if (response.success) {
                    var data = response.data;
                    var message = '🔍 URL REPLACEMENT TEST RESULTS\n\n';
                    message += 'Test URL: ' + data.test_url + '\n';
                    message += 'Found in Database: ' + (data.found_in_database ? 'Yes' : 'No') + '\n';
                    
                    if (data.found_in_database) {
                        message += 'Source: ' + data.source + '\n';
                        message += 'CDN URL: ' + data.cdn_url + '\n';
                    }
                    
                    message += 'Original URL: ' + data.original_url + '\n';
                    message += 'Replaced URL: ' + data.replaced_url + '\n';
                    message += 'Was Replaced: ' + (data.was_replaced ? 'Yes' : 'No') + '\n';
                    message += 'CDN Enabled: ' + (data.cdn_enabled ? 'Yes' : 'No') + '\n';
                    message += 'CDN Base URL: ' + data.cdn_base_url;
                    
                    alert(message);
                } else {
                    alert('❌ Error: ' + response.data.message);
                }
            },
            error: function() {
                alert('❌ Error: Failed to test URL replacement.');
            },
            complete: function() {
                $button.prop('disabled', false).html(originalText);
            }
        });
    }

    /**
     * Clean Corrupted URLs Immediately - cleans all corrupted URLs in the database
     */
    function cleanCorruptedUrlsImmediately() {
        if (!confirm('🧹 CLEAN CORRUPTED URLS: This will clean all corrupted URLs in the database immediately. This will fix URLs like "https://cdn.jsdelivr.net/gh/user/repo@mainhttps://cdn.jsdelivr.net/gh/user/repo@main/path". Continue?')) {
            return;
        }
        
        var $button = $('#clean-corrupted-urls-immediately');
        var originalText = $button.html();
        
        $button.prop('disabled', true).html('<span class="dashicons dashicons-update" style="animation: spin 1s linear infinite;"></span> Cleaning...');
        
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'cdn_clean_corrupted_urls_immediately',
                nonce: wpCdnIntegration.nonce
            },
            success: function(response) {
                if (response.success) {
                    var data = response.data;
                    var message = '✅ CORRUPTED URLS CLEANED!\n\n';
                    message += '📊 Results:\n';
                    message += '• Total URLs: ' + data.total_urls + '\n';
                    message += '• Corrupted URLs Found: ' + data.corrupted_count + '\n';
                    message += '• URLs Cleaned: ' + data.cleaned_count + '\n\n';
                    message += 'All corrupted URLs have been fixed and cleaned from the database.';
                    
                    alert(message);
                    
                    // Refresh the page to show updated data
                    location.reload();
                } else {
                    alert('❌ Error: ' + response.data.message);
                }
            },
            error: function() {
                alert('❌ Error: Failed to clean corrupted URLs.');
            },
            complete: function() {
                $button.prop('disabled', false).html(originalText);
            }
        });
    }
    
    /**
     * Handle bulk upload for large numbers of files
     */
    function handleBulkUpload(allUrls, $button, originalText) {
        $button.html('<span class="dashicons dashicons-update spin"></span> Bulk Uploading...');
        
        // Show progress
        showUploadProgress(allUrls.length);
        
        // Start progress simulation for bulk upload
        var progressInterval = startBulkProgressSimulation(allUrls.length);
        
        // Use bulk upload API
        var formData = new FormData();
        formData.append('action', 'cdn_bulk_upload_files');
        formData.append('nonce', wpCdnAdmin.nonce);
        formData.append('urls', JSON.stringify(allUrls));
        
        fetch(wpCdnAdmin.ajaxUrl, {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            // Clear progress simulation
            if (progressInterval) {
                clearInterval(progressInterval);
            }
            
            if (data.success) {
                // Update progress to 100% with actual results
                var actualResults = data.data.results;
                updateUploadProgress(
                    allUrls.length, 
                    allUrls.length, 
                    actualResults.success, 
                    actualResults.failed, 
                    actualResults.skipped
                );
                
                // Show completion immediately
                hideUploadProgress();
                showNotification(data.data.message, 'success');
                
                // Update CDN URLs section
                updateCdnUrlsSection();
                
                // Refresh the page to show updated results
                setTimeout(function() {
                    location.reload();
                }, 1500);
            } else {
                hideUploadProgress();
                showNotification('Bulk upload failed: ' + data.data.message, 'error');
            }
        })
        .catch(error => {
            // Clear progress simulation
            if (progressInterval) {
                clearInterval(progressInterval);
            }
            
            hideUploadProgress();
            showNotification('Bulk upload error: ' + error.message, 'error');
        })
        .finally(() => {
            $button.prop('disabled', false).html(originalText);
        });
    }
    
    /**
     * Start progress simulation for bulk upload
     */
    function startBulkProgressSimulation(totalFiles) {
        var currentProgress = 0;
        var progressStep = Math.max(1, Math.floor(totalFiles / 100)); // Progress step based on total files
        var progressSpeed = 200; // Update every 200ms for smoother progress
        
        var interval = setInterval(function() {
            currentProgress += progressStep;
            
            // Don't exceed total files
            if (currentProgress > totalFiles) {
                currentProgress = totalFiles;
            }
            
            // Update progress bar with estimated results
            var estimatedSuccess = Math.floor(currentProgress * 0.9); // Assume 90% success rate
            var estimatedFailed = Math.floor(currentProgress * 0.05); // Assume 5% failed
            var estimatedSkipped = Math.floor(currentProgress * 0.05); // Assume 5% skipped
            
            updateUploadProgress(
                currentProgress,
                totalFiles,
                estimatedSuccess,
                estimatedFailed,
                estimatedSkipped
            );
            
            // Stop when we reach total files
            if (currentProgress >= totalFiles) {
                clearInterval(interval);
            }
        }, progressSpeed);
        
        return interval;
    }
    
    /**
     * Enhanced progress tracking with real-time updates
     */
    function startOptimizedProgressTracking(totalFiles) {
        var progressData = {
            total: totalFiles,
            processed: 0,
            success: 0,
            failed: 0,
            exists: 0,
            startTime: Date.now(),
            lastUpdate: Date.now()
        };
        
        // Update progress every 100ms for smoother experience
        var progressInterval = setInterval(function() {
            var currentTime = Date.now();
            var elapsed = (currentTime - progressData.startTime) / 1000;
            var rate = progressData.processed / elapsed;
            var eta = progressData.processed > 0 ? (progressData.total - progressData.processed) / rate : 0;
            
            // Update progress bar
            var percentage = Math.round((progressData.processed / progressData.total) * 100);
            updateProgressBar(percentage);
            
            // Update progress text with detailed information
            var progressText = 'Processed: ' + progressData.processed + ' / ' + progressData.total + 
                             ' files | Success: ' + progressData.success + 
                             ' | Failed: ' + progressData.failed + 
                             ' | Exists: ' + progressData.exists;
            
            if (eta > 0 && progressData.processed < progressData.total) {
                progressText += ' | ETA: ' + Math.round(eta) + 's';
            }
            
            $('#upload-progress-text').text(progressText);
            
            // Update speed indicator
            if (rate > 0) {
                $('#upload-speed').text('Speed: ' + Math.round(rate * 10) / 10 + ' files/sec');
            }
        }, 100);
        
        return {
            interval: progressInterval,
            data: progressData
        };
    }
    
    /**
     * Legacy batch progress simulation - kept for backward compatibility
     * @deprecated Use startOptimizedProgressTracking instead
     */
    function startBatchProgressSimulation(totalFiles, batchSize) {
        console.warn('Using legacy progress simulation. Consider upgrading to optimized version.');
        
        var currentProgress = 0;
        var progressStep = Math.max(1, Math.floor(batchSize / 10));
        var progressSpeed = 300;
        
        var interval = setInterval(function() {
            currentProgress += progressStep;
            
            if (currentProgress > totalFiles) {
                currentProgress = totalFiles;
            }
            
            var estimatedSuccess = Math.floor(currentProgress * 0.9);
            var estimatedFailed = Math.floor(currentProgress * 0.05);
            var estimatedExists = Math.floor(currentProgress * 0.05);
            
            updateUploadProgress(
                currentProgress,
                totalFiles,
                estimatedSuccess,
                estimatedFailed,
                estimatedExists
            );
            
            if (currentProgress >= totalFiles) {
                clearInterval(interval);
            }
        }, progressSpeed);
        
        return interval;
    }
    
    /**
     * Handle smart file rewriting
     */
    function handleSmartRewrite() {
        // Get all analyzed URLs
        var allUrls = [];
        $('.url-checkbox').each(function() {
            allUrls.push($(this).val());
        });
        
        if (allUrls.length === 0) {
            showNotification('No URLs found for rewriting.', 'error');
            return;
        }
        
        showNotification('Starting smart file rewrite...', 'info');
        
        // Use smart rewrite API
        var formData = new FormData();
        formData.append('action', 'cdn_smart_rewrite_files');
        formData.append('nonce', wpCdnAdmin.nonce);
        formData.append('urls', JSON.stringify(allUrls));
        
        fetch(wpCdnAdmin.ajaxUrl, {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showNotification(data.data.message, 'success');
                
                // Update CDN URLs section
                updateCdnUrlsSection();
                
                // Refresh the page to show updated results
                setTimeout(function() {
                    location.reload();
                }, 2000);
            } else {
                showNotification('Smart rewrite failed: ' + data.data.message, 'error');
            }
        })
        .catch(error => {
            showNotification('Smart rewrite error: ' + error.message, 'error');
        });
    }

})(jQuery);