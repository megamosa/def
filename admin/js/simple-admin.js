jQuery(document).ready(function($) {
    'use strict';

    // Simple Admin JavaScript for CDN Integration
    console.log('CDN Integration Admin JS loaded');

    // Check if wpCdnAdmin is available
    if (typeof wpCdnAdmin === 'undefined') {
        console.error('wpCdnAdmin not loaded');
        return;
    }

    console.log('wpCdnAdmin available:', wpCdnAdmin);

    // Handle Auto Connect GitHub button
    $(document).on('click', '#auto-connect-github', function(e) {
        e.preventDefault();
        console.log('Auto connect button clicked');
        
        var $button = $(this);
        $button.addClass('loading').prop('disabled', true).text('Connecting...');
        
        // Simple test - just show alert for now
        setTimeout(function() {
            alert('Auto Connect GitHub clicked! (This is a test)');
            $button.removeClass('loading').prop('disabled', false).text('Auto Connect with GitHub');
        }, 2000);
    });

    // Handle Test Connection button
    $(document).on('click', '#dashboard-test-connection', function(e) {
        e.preventDefault();
        console.log('Test connection button clicked');
        
        var $button = $(this);
        $button.addClass('loading').prop('disabled', true).text('Testing...');
        
        $.ajax({
            url: wpCdnAdmin.ajaxUrl,
            type: 'POST',
            data: {
                action: 'cdn_test_connection',
                nonce: wpCdnAdmin.nonce
            },
            success: function(response) {
                console.log('Test connection response:', response);
                if (response.success) {
                    alert('Connection successful: ' + response.data.message);
                } else {
                    alert('Connection failed: ' + (response.data.message || 'Unknown error'));
                }
            },
            error: function(xhr, status, error) {
                console.error('AJAX error:', error);
                alert('AJAX error: ' + error);
            },
            complete: function() {
                $button.removeClass('loading').prop('disabled', false).text('Test Connection');
            }
        });
    });

    // Handle Purge Cache button
    $(document).on('click', '#quick-purge-cdn', function(e) {
        e.preventDefault();
        console.log('Purge cache button clicked');
        
        var $button = $(this);
        $button.addClass('loading').prop('disabled', true).text('Purging...');
        
        $.ajax({
            url: wpCdnAdmin.ajaxUrl,
            type: 'POST',
            data: {
                action: 'cdn_purge_cache',
                nonce: wpCdnAdmin.nonce
            },
            success: function(response) {
                console.log('Purge cache response:', response);
                if (response.success) {
                    alert('Cache purged successfully');
                } else {
                    alert('Cache purge failed: ' + (response.data.message || 'Unknown error'));
                }
            },
            error: function(xhr, status, error) {
                console.error('AJAX error:', error);
                alert('AJAX error: ' + error);
            },
            complete: function() {
                $button.removeClass('loading').prop('disabled', false).text('Purge CDN Cache');
            }
        });
    });

    // Handle Tab switching
    $(document).on('click', '.cdn-tab-button', function(e) {
        e.preventDefault();
        console.log('Tab button clicked');
        
        var $button = $(this);
        var targetTab = $button.data('tab');
        
        // Remove active class from all tabs and panes
        $('.cdn-tab-button').removeClass('active');
        $('.cdn-tab-pane').removeClass('active');
        
        // Add active class to clicked tab and corresponding pane
        $button.addClass('active');
        $('#' + targetTab + '-tab').addClass('active');
    });

    console.log('CDN Integration Admin JS initialized');
});
