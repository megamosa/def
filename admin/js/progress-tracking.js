/**
 * Progress Tracking JavaScript for WordPress CDN Integration
 * 
 * @package WP_CDN_Integration
 * @since 2.0.0
 */

(function($) {
    'use strict';

    // Progress tracking object
    var ProgressTracker = {
        isUploading: false,
        currentUpload: null,
        progressInterval: null,
        
        init: function() {
            this.bindEvents();
            this.initializeProgressElements();
        },
        
        bindEvents: function() {
            // Bulk upload button
            $(document).on('click', '#bulk-upload-files', this.handleBulkUpload.bind(this));
            
            // WebP conversion button
            $(document).on('click', '#convert-to-webp', this.handleWebPConversion.bind(this));
            
            // Cancel upload button
            $(document).on('click', '#cancel-upload', this.cancelUpload.bind(this));
            
            // Test connection button
            $(document).on('click', '#test-github-connection', this.testConnection.bind(this));
        },
        
        initializeProgressElements: function() {
            // Initialize progress bar elements
            this.progressContainer = $('#upload-progress-container');
            this.progressFill = $('#progress-fill');
            this.progressPercentage = $('#progress-percentage');
            this.progressFiles = $('#progress-files');
            this.progressStatus = $('#progress-status');
            this.currentFile = $('#current-file');
            this.uploadSpeed = $('#upload-speed');
            this.uploadEta = $('#upload-eta');
            this.successCount = $('#success-count');
            this.failedCount = $('#failed-count');
            this.skippedCount = $('#skipped-count');
            this.resultsContainer = $('#upload-results');
            this.resultsContent = $('#results-content');
        },
        
        handleBulkUpload: function(e) {
            e.preventDefault();
            
            if (this.isUploading) {
                this.showNotification('Upload already in progress', 'warning');
                return;
            }
            
            // Get files to upload (this would be populated from URL analyzer or file selection)
            var filesToUpload = this.getFilesToUpload();
            
            if (filesToUpload.length === 0) {
                this.showNotification('No files selected for upload', 'error');
                return;
            }
            
            this.startUpload(filesToUpload, 'bulk');
        },
        
        handleWebPConversion: function(e) {
            e.preventDefault();
            
            if (this.isUploading) {
                this.showNotification('Conversion already in progress', 'warning');
                return;
            }
            
            // Confirm WebP conversion
            if (!confirm('This will convert all eligible images to WebP format. Continue?')) {
                return;
            }
            
            this.startWebPConversion();
        },
        
        startUpload: function(files, type) {
            this.isUploading = true;
            this.currentUpload = {
                type: type,
                files: files,
                startTime: Date.now(),
                processed: 0,
                successful: 0,
                failed: 0,
                skipped: 0
            };
            
            this.showProgressContainer();
            this.resetProgress();
            this.updateProgressStatus('Initializing upload...');
            
            // Use the new bulk upload system
            this.startBulkUpload(files);
        },
        
        startBulkUpload: function(files) {
            var uploadData = {
                action: 'cdn_bulk_upload_files',
                urls: JSON.stringify(files),
                nonce: wp_cdn_integration.nonce
            };
            
            this.updateProgressStatus('Starting bulk upload...');
            
            $.ajax({
                url: wp_cdn_integration.ajax_url,
                type: 'POST',
                data: uploadData,
                success: function(response) {
                    this.handleBulkUploadResponse(response);
                }.bind(this),
                error: function(xhr, status, error) {
                    this.handleBulkUploadError(error);
                }.bind(this)
            });
            
            // Start progress polling
            this.startProgressPolling();
        },
        
        startWebPConversion: function() {
            this.isUploading = true;
            this.currentUpload = {
                type: 'webp',
                startTime: Date.now(),
                processed: 0,
                successful: 0,
                failed: 0,
                skipped: 0
            };
            
            this.showProgressContainer();
            this.resetProgress();
            this.updateProgressStatus('Starting WebP conversion...');
            
            // Start WebP conversion
            this.processWebPConversion();
        },
        
        processUploadBatch: function(files, batchIndex) {
            var batchSize = 5; // Process 5 files at a time
            var startIndex = batchIndex * batchSize;
            var endIndex = Math.min(startIndex + batchSize, files.length);
            var batch = files.slice(startIndex, endIndex);
            
            if (batch.length === 0) {
                this.completeUpload();
                return;
            }
            
            this.updateProgressStatus('Processing batch ' + (batchIndex + 1) + '...');
            
            // Process batch
            var promises = batch.map(function(file, index) {
                return this.uploadSingleFile(file, startIndex + index);
            }.bind(this));
            
            // Wait for all files in batch to complete
            Promise.all(promises).then(function() {
                // Process next batch
                setTimeout(function() {
                    this.processUploadBatch(files, batchIndex + 1);
                }.bind(this), 1000); // 1 second delay between batches
            }.bind(this));
        },
        
        uploadSingleFile: function(file, index) {
            return new Promise(function(resolve) {
                this.updateCurrentFile(file.name || file.url);
                
                // Simulate upload (replace with actual AJAX call)
                var uploadData = {
                    action: 'cdn_upload_to_github',
                    file: file,
                    nonce: wp_cdn_integration.nonce
                };
                
                $.ajax({
                    url: wp_cdn_integration.ajax_url,
                    type: 'POST',
                    data: uploadData,
                    success: function(response) {
                        this.handleUploadResponse(response, file);
                        resolve();
                    }.bind(this),
                    error: function(xhr, status, error) {
                        this.handleUploadError(file, error);
                        resolve();
                    }.bind(this)
                });
            }.bind(this));
        },
        
        processWebPConversion: function() {
            var conversionData = {
                action: 'cdn_convert_existing_images_to_webp',
                nonce: wp_cdn_integration.nonce
            };
            
            $.ajax({
                url: wp_cdn_integration.ajax_url,
                type: 'POST',
                data: conversionData,
                success: function(response) {
                    this.handleWebPResponse(response);
                }.bind(this),
                error: function(xhr, status, error) {
                    this.handleConversionError(error);
                }.bind(this)
            });
        },
        
        handleUploadResponse: function(response, file) {
            this.currentUpload.processed++;
            
            if (response.success) {
                this.currentUpload.successful++;
                this.updateSuccessCount(this.currentUpload.successful);
            } else {
                this.currentUpload.failed++;
                this.updateFailedCount(this.currentUpload.failed);
            }
            
            this.updateProgress();
        },
        
        handleUploadError: function(file, error) {
            this.currentUpload.processed++;
            this.currentUpload.failed++;
            this.updateFailedCount(this.currentUpload.failed);
            this.updateProgress();
            
            console.error('Upload error for file:', file, error);
        },
        
        handleWebPResponse: function(response) {
            if (response.success) {
                this.currentUpload.successful = response.data.converted || 0;
                this.currentUpload.failed = response.data.failed || 0;
                this.currentUpload.skipped = response.data.skipped || 0;
                this.currentUpload.processed = this.currentUpload.successful + this.currentUpload.failed + this.currentUpload.skipped;
                
                this.updateSuccessCount(this.currentUpload.successful);
                this.updateFailedCount(this.currentUpload.failed);
                this.updateSkippedCount(this.currentUpload.skipped);
                
                this.updateProgressStatus('WebP conversion completed');
                this.updateProgress(100);
                
                // Show results
                this.showWebPResults(response.data);
            } else {
                this.handleConversionError(response.data || 'Unknown error');
            }
        },
        
        handleConversionError: function(error) {
            this.updateProgressStatus('Conversion failed: ' + error);
            this.isUploading = false;
            this.showNotification('WebP conversion failed: ' + error, 'error');
        },
        
        updateProgress: function(percentage) {
            if (percentage === undefined) {
                var total = this.currentUpload.files ? this.currentUpload.files.length : this.currentUpload.processed;
                percentage = total > 0 ? (this.currentUpload.processed / total) * 100 : 0;
            }
            
            this.progressFill.css('width', percentage + '%');
            this.progressPercentage.text(Math.round(percentage) + '%');
            this.progressFiles.text(this.currentUpload.processed + ' / ' + (this.currentUpload.files ? this.currentUpload.files.length : this.currentUpload.processed) + ' files');
            
            // Update speed and ETA
            this.updateSpeedAndETA();
        },
        
        updateSpeedAndETA: function() {
            var elapsed = (Date.now() - this.currentUpload.startTime) / 1000; // seconds
            var speed = this.currentUpload.processed / elapsed; // files per second
            var remaining = (this.currentUpload.files ? this.currentUpload.files.length : this.currentUpload.processed) - this.currentUpload.processed;
            var eta = remaining / speed; // seconds
            
            this.uploadSpeed.text(speed.toFixed(2) + ' files/sec');
            this.uploadEta.text(this.formatTime(eta));
        },
        
        updateProgressStatus: function(status) {
            this.progressStatus.text(status);
        },
        
        updateCurrentFile: function(filename) {
            this.currentFile.text(filename);
        },
        
        updateSuccessCount: function(count) {
            this.successCount.text(count);
        },
        
        updateFailedCount: function(count) {
            this.failedCount.text(count);
        },
        
        updateSkippedCount: function(count) {
            this.skippedCount.text(count);
        },
        
        showProgressContainer: function() {
            this.progressContainer.show();
        },
        
        hideProgressContainer: function() {
            this.progressContainer.hide();
        },
        
        resetProgress: function() {
            this.progressFill.css('width', '0%');
            this.progressPercentage.text('0%');
            this.progressFiles.text('0 / 0 files');
            this.progressStatus.text('Initializing...');
            this.currentFile.text('-');
            this.uploadSpeed.text('-');
            this.uploadEta.text('-');
            this.successCount.text('0');
            this.failedCount.text('0');
            this.skippedCount.text('0');
        },
        
        completeUpload: function() {
            this.isUploading = false;
            this.updateProgressStatus('Upload completed');
            this.updateProgress(100);
            
            // Show results
            this.showUploadResults();
            
            // Hide progress after delay
            setTimeout(function() {
                this.hideProgressContainer();
            }.bind(this), 5000);
        },
        
        showUploadResults: function() {
            var results = this.currentUpload;
            var html = '<div class="upload-summary">';
            html += '<h5>Upload Summary</h5>';
            html += '<div class="summary-stats">';
            html += '<div class="stat-item success">✓ ' + results.successful + ' Successful</div>';
            html += '<div class="stat-item failed">✗ ' + results.failed + ' Failed</div>';
            html += '<div class="stat-item skipped">- ' + results.skipped + ' Skipped</div>';
            html += '</div>';
            html += '</div>';
            
            this.resultsContent.html(html);
            this.resultsContainer.show();
        },
        
        showWebPResults: function(data) {
            var html = '<div class="webp-conversion-stats">';
            html += '<h5>WebP Conversion Results</h5>';
            html += '<div class="conversion-summary">';
            html += '<div class="stat-item">Total Images: ' + data.total_images + '</div>';
            html += '<div class="stat-item">Converted: ' + data.converted + '</div>';
            html += '<div class="stat-item">Failed: ' + data.failed + '</div>';
            html += '<div class="stat-item">Skipped: ' + data.skipped + '</div>';
            html += '<div class="stat-item">Total Savings: ' + this.formatBytes(data.total_savings) + '</div>';
            html += '<div class="stat-item">Average Compression: ' + data.average_compression + '%</div>';
            html += '</div>';
            html += '</div>';
            
            this.resultsContent.html(html);
            this.resultsContainer.show();
        },
        
        cancelUpload: function() {
            if (this.isUploading) {
                this.isUploading = false;
                this.updateProgressStatus('Upload cancelled');
                this.showNotification('Upload cancelled', 'warning');
                
                setTimeout(function() {
                    this.hideProgressContainer();
                }.bind(this), 2000);
            }
        },
        
        testConnection: function(e) {
            e.preventDefault();
            
            var button = $(e.target);
            var originalText = button.html();
            
            button.prop('disabled', true).html('<span class="dashicons dashicons-update"></span> Testing...');
            
            $.ajax({
                url: wp_cdn_integration.ajax_url,
                type: 'POST',
                data: {
                    action: 'cdn_github_test_connection',
                    nonce: wp_cdn_integration.nonce
                },
                success: function(response) {
                    var resultDiv = $('#connection-test-result');
                    
                    if (response.success) {
                        resultDiv.html('<div class="notice notice-success"><p>' + response.data.message + '</p></div>');
                    } else {
                        resultDiv.html('<div class="notice notice-error"><p>' + response.data.message + '</p></div>');
                    }
                },
                error: function() {
                    $('#connection-test-result').html('<div class="notice notice-error"><p>Connection test failed</p></div>');
                },
                complete: function() {
                    button.prop('disabled', false).html(originalText);
                }
            });
        },
        
        getFilesToUpload: function() {
            // Get selected URLs from analysis results
            var selectedUrls = [];
            $('.url-item input[type="checkbox"]:checked').each(function() {
                selectedUrls.push($(this).val());
            });
            
            // If no URLs selected, get all URLs from analysis results
            if (selectedUrls.length === 0) {
                $('.url-item input[type="checkbox"]').each(function() {
                    selectedUrls.push($(this).val());
                });
            }
            
            return selectedUrls;
        },
        
        formatTime: function(seconds) {
            if (seconds < 60) {
                return Math.round(seconds) + 's';
            } else if (seconds < 3600) {
                return Math.round(seconds / 60) + 'm';
            } else {
                return Math.round(seconds / 3600) + 'h';
            }
        },
        
        formatBytes: function(bytes) {
            if (bytes === 0) return '0 Bytes';
            
            var k = 1024;
            var sizes = ['Bytes', 'KB', 'MB', 'GB'];
            var i = Math.floor(Math.log(bytes) / Math.log(k));
            
            return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
        },
        
        startProgressPolling: function() {
            this.progressInterval = setInterval(function() {
                this.pollProgress();
            }.bind(this), 1000); // Poll every second
        },
        
        pollProgress: function() {
            $.ajax({
                url: wp_cdn_integration.ajax_url,
                type: 'POST',
                data: {
                    action: 'cdn_get_upload_progress',
                    nonce: wp_cdn_integration.nonce
                },
                success: function(response) {
                    if (response.success && response.data) {
                        this.updateProgressFromData(response.data);
                    }
                }.bind(this),
                error: function() {
                    // Stop polling on error
                    if (this.progressInterval) {
                        clearInterval(this.progressInterval);
                    }
                }.bind(this)
            });
        },
        
        updateProgressFromData: function(data) {
            if (data.progress_percent !== undefined) {
                this.progressFill.css('width', data.progress_percent + '%');
                this.progressPercentage.text(Math.round(data.progress_percent) + '%');
            }
            
            if (data.processed_files !== undefined && data.total_files !== undefined) {
                this.progressFiles.text(data.processed_files + ' / ' + data.total_files + ' files');
            }
            
            if (data.speed !== undefined) {
                this.uploadSpeed.text(data.speed + ' files/sec');
            }
            
            if (data.eta !== undefined) {
                this.uploadEta.text(this.formatTime(data.eta));
            }
            
            if (data.status !== undefined) {
                this.progressStatus.text(data.status);
            }
            
            // Update counts
            if (data.success !== undefined) {
                this.updateSuccessCount(data.success);
            }
            if (data.failed !== undefined) {
                this.updateFailedCount(data.failed);
            }
            if (data.skipped !== undefined) {
                this.updateSkippedCount(data.skipped);
            }
            
            // Check if completed
            if (data.completed) {
                this.completeUpload();
                if (this.progressInterval) {
                    clearInterval(this.progressInterval);
                }
            }
        },
        
        handleBulkUploadResponse: function(response) {
            if (response.success) {
                this.currentUpload.successful = response.data.results.success || 0;
                this.currentUpload.failed = response.data.results.failed || 0;
                this.currentUpload.skipped = response.data.results.skipped || 0;
                this.currentUpload.processed = this.currentUpload.successful + this.currentUpload.failed + this.currentUpload.skipped;
                
                this.updateSuccessCount(this.currentUpload.successful);
                this.updateFailedCount(this.currentUpload.failed);
                this.updateSkippedCount(this.currentUpload.skipped);
                
                this.updateProgressStatus('Upload completed');
                this.updateProgress(100);
                
                // Show results immediately
                this.showUploadResults();
                
                // Hide progress after delay
                setTimeout(function() {
                    this.hideProgressContainer();
                }.bind(this), 5000);
                
                this.isUploading = false;
            } else {
                this.handleBulkUploadError(response.data || 'Unknown error');
            }
        },
        
        handleBulkUploadError: function(error) {
            this.updateProgressStatus('Upload failed: ' + error);
            this.isUploading = false;
            this.showNotification('Bulk upload failed: ' + error, 'error');
            
            if (this.progressInterval) {
                clearInterval(this.progressInterval);
            }
        },
        
        showNotification: function(message, type) {
            type = type || 'info';
            
            var noticeClass = 'notice-' + type;
            var icon = type === 'success' ? 'yes-alt' : type === 'error' ? 'dismiss' : 'info';
            
            var notice = $('<div class="notice ' + noticeClass + ' is-dismissible"><p><span class="dashicons dashicons-' + icon + '"></span> ' + message + '</p></div>');
            
            $('.wrap h1').after(notice);
            
            // Auto-dismiss after 5 seconds
            setTimeout(function() {
                notice.fadeOut();
            }, 5000);
        }
    };
    
    // Initialize when document is ready
    $(document).ready(function() {
        ProgressTracker.init();
    });
    
    // Make ProgressTracker available globally
    window.WPCDNProgressTracker = ProgressTracker;
    
})(jQuery);
