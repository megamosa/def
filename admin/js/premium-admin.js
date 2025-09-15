/**
 * Premium WordPress CDN Integration Admin JavaScript
 * Commercial-Grade Interactive Features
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

    // Premium Admin Object
    const PremiumAdmin = {
        
        // Initialize premium features
        init: function() {
            this.initTabNavigation();
            this.initModals();
            this.initAnimations();
            this.initProgressBars();
            this.initTooltips();
            this.initUpgradePrompts();
            this.initLicenseManager();
            this.initStatistics();
        },

        // Premium Tab Navigation
        initTabNavigation: function() {
            const tabs = document.querySelectorAll('.cdn-premium-tab');
            const panels = document.querySelectorAll('.cdn-premium-tab-panel');
            
            tabs.forEach(tab => {
                if (tab && tab.addEventListener) {
                    tab.addEventListener('click', function(e) {
                    e.preventDefault();
                    
                    const targetTab = this.getAttribute('data-tab');
                    
                    // Remove active class from all tabs and panels
                    tabs.forEach(t => {
                        t.classList.remove('active');
                        t.style.transform = 'translateY(0)';
                    });
                    panels.forEach(p => p.classList.remove('active'));
                    
                    // Add active class to clicked tab
                    this.classList.add('active');
                    this.style.transform = 'translateY(-2px)';
                    
                    // Show corresponding panel with animation
                    const targetPanel = document.getElementById(targetTab + '-panel');
                    if (targetPanel) {
                        targetPanel.classList.add('active');
                        
                        // Trigger custom events for tab-specific initialization
                        const event = new CustomEvent('tabChanged', {
                            detail: { tab: targetTab, panel: targetPanel }
                        });
                        document.dispatchEvent(event);
                    }
                    
                    // Smooth scroll to content
                    setTimeout(() => {
                        document.querySelector('.cdn-premium-content').scrollIntoView({
                            behavior: 'smooth',
                            block: 'start'
                        });
                    }, 100);
                });
                }
            });
            
            // Handle external tab links
            document.addEventListener('click', function(e) {
                if (e.target.classList.contains('cdn-tab-link') || e.target.closest('.cdn-tab-link')) {
                    e.preventDefault();
                    const link = e.target.classList.contains('cdn-tab-link') ? e.target : e.target.closest('.cdn-tab-link');
                    const targetTab = link.getAttribute('data-tab');
                    
                    if (targetTab) {
                        const tab = document.querySelector(`[data-tab="${targetTab}"]`);
                        if (tab) {
                            tab.click();
                        }
                    }
                }
            });
        },

        // Premium Modal System
        initModals: function() {
            // Modal open/close functionality
            window.openUpgradeModal = function() {
                const modal = document.getElementById('upgrade-modal');
                if (modal) {
                    modal.classList.add('active');
                    document.body.style.overflow = 'hidden';
                    
                    // Track upgrade modal view
                    if (typeof gtag !== 'undefined') {
                        gtag('event', 'upgrade_modal_view', {
                            'event_category': 'engagement',
                            'event_label': 'premium_upgrade'
                        });
                    }
                }
            };
            
            window.closeUpgradeModal = function() {
                const modal = document.getElementById('upgrade-modal');
                if (modal) {
                    modal.classList.remove('active');
                    document.body.style.overflow = '';
                }
            };
            
            window.openLicenseModal = function() {
                const modal = document.getElementById('license-modal');
                if (modal) {
                    modal.classList.add('active');
                    document.body.style.overflow = 'hidden';
                }
            };
            
            window.closeLicenseModal = function() {
                const modal = document.getElementById('license-modal');
                if (modal) {
                    modal.classList.remove('active');
                    document.body.style.overflow = '';
                }
            };
            
            // Close modals when clicking outside
            document.addEventListener('click', function(e) {
                if (e.target.classList.contains('cdn-premium-modal')) {
                    e.target.classList.remove('active');
                    document.body.style.overflow = '';
                }
            });
            
            // Close modals with Escape key
            document.addEventListener('keydown', function(e) {
                if (e.key === 'Escape') {
                    const activeModal = document.querySelector('.cdn-premium-modal.active');
                    if (activeModal) {
                        activeModal.classList.remove('active');
                        document.body.style.overflow = '';
                    }
                }
            });
        },

        // Premium Animations
        initAnimations: function() {
            // Intersection Observer for scroll animations
            const observerOptions = {
                threshold: 0.1,
                rootMargin: '0px 0px -50px 0px'
            };
            
            const observer = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        entry.target.style.opacity = '1';
                        entry.target.style.transform = 'translateY(0)';
                    }
                });
            }, observerOptions);
            
            // Observe elements for animation
            document.querySelectorAll('.cdn-premium-stat-card, .cdn-premium-dashboard-card').forEach(el => {
                el.style.opacity = '0';
                el.style.transform = 'translateY(20px)';
                el.style.transition = 'all 0.6s cubic-bezier(0.4, 0, 0.2, 1)';
                observer.observe(el);
            });
            
            // Hover animations for cards
            document.querySelectorAll('.cdn-premium-stat-card, .cdn-premium-dashboard-card').forEach(card => {
                card.addEventListener('mouseenter', function() {
                    this.style.transform = 'translateY(-4px) scale(1.02)';
                });
                
                card.addEventListener('mouseleave', function() {
                    this.style.transform = 'translateY(0) scale(1)';
                });
            });
        },

        // Premium Progress Bars
        initProgressBars: function() {
            const progressBars = document.querySelectorAll('.cdn-premium-progress-bar');
            
            progressBars.forEach(bar => {
                const width = bar.style.width || bar.getAttribute('data-width') || '0%';
                bar.style.width = '0%';
                
                setTimeout(() => {
                    bar.style.width = width;
                }, 500);
            });
        },

        // Premium Tooltips
        initTooltips: function() {
            const tooltipElements = document.querySelectorAll('[data-tooltip]');
            
            tooltipElements.forEach(element => {
                element.addEventListener('mouseenter', function(e) {
                    const tooltip = document.createElement('div');
                    tooltip.className = 'cdn-premium-tooltip';
                    tooltip.textContent = this.getAttribute('data-tooltip');
                    tooltip.style.cssText = `
                        position: absolute;
                        background: var(--cdn-text-primary);
                        color: white;
                        padding: 8px 12px;
                        border-radius: 6px;
                        font-size: 12px;
                        font-weight: 500;
                        z-index: 10000;
                        pointer-events: none;
                        opacity: 0;
                        transition: opacity 0.2s ease;
                        white-space: nowrap;
                    `;
                    
                    document.body.appendChild(tooltip);
                    
                    const rect = this.getBoundingClientRect();
                    tooltip.style.left = rect.left + (rect.width / 2) - (tooltip.offsetWidth / 2) + 'px';
                    tooltip.style.top = rect.top - tooltip.offsetHeight - 8 + 'px';
                    
                    setTimeout(() => {
                        tooltip.style.opacity = '1';
                    }, 10);
                    
                    this._tooltip = tooltip;
                });
                
                element.addEventListener('mouseleave', function() {
                    if (this._tooltip) {
                        this._tooltip.remove();
                        this._tooltip = null;
                    }
                });
            });
        },

        // Premium Upgrade Prompts
        initUpgradePrompts: function() {
            // Track upgrade button clicks
            document.addEventListener('click', function(e) {
                if (e.target.closest('.cdn-upgrade-btn, .cdn-premium-upgrade-btn')) {
                    // Track upgrade click
                    if (typeof gtag !== 'undefined') {
                        gtag('event', 'upgrade_button_click', {
                            'event_category': 'engagement',
                            'event_label': 'premium_upgrade',
                            'value': 49
                        });
                    }
                    
                    // Show upgrade modal
                    openUpgradeModal();
                }
            });
            
            // Pro badge animations
            const proBadges = document.querySelectorAll('.cdn-premium-pro-badge, .cdn-tab-badge.premium');
            proBadges.forEach(badge => {
                badge.addEventListener('mouseenter', function() {
                    this.style.transform = 'scale(1.1)';
                });
                
                badge.addEventListener('mouseleave', function() {
                    this.style.transform = 'scale(1)';
                });
            });
        },

        // Premium License Manager
        initLicenseManager: function() {
            window.activateLicense = function() {
                const licenseKey = document.getElementById('license_key').value;
                
                if (!licenseKey.trim()) {
                    alert('Please enter a license key');
                    return;
                }
                
                // Show loading state
                const button = document.querySelector('#license-modal .cdn-premium-btn-primary');
                const originalText = button.innerHTML;
                button.innerHTML = '<span class="cdn-premium-loading"></span> Activating...';
                button.disabled = true;
                
                // Simulate license activation (replace with actual AJAX call)
                setTimeout(() => {
                    // Reset button
                    button.innerHTML = originalText;
                    button.disabled = false;
                    
                    // Close modal
                    closeLicenseModal();
                    
                    // Show success message
                    PremiumAdmin.showNotification('License activated successfully!', 'success');
                    
                    // Reload page to show pro features
                    setTimeout(() => {
                        location.reload();
                    }, 2000);
                }, 2000);
            };
        },

        // Premium Statistics
        initStatistics: function() {
            window.refreshStats = function() {
                const button = document.querySelector('[onclick="refreshStats()"]');
                if (button) {
                    const originalText = button.innerHTML;
                    button.innerHTML = '<span class="cdn-premium-loading"></span> Refreshing...';
                    button.disabled = true;
                    
                    setTimeout(() => {
                        location.reload();
                    }, 1000);
                }
            };
            
            window.exportStats = function() {
                // Export statistics functionality
                PremiumAdmin.showNotification('Export feature coming soon!', 'info');
            };
            
            // Real-time statistics updates (if needed)
            this.initRealTimeStats();
        },

        // Real-time Statistics Updates
        initRealTimeStats: function() {
            // Update statistics every 30 seconds
            setInterval(() => {
                this.updateStatistics();
            }, 30000);
        },

        // Update Statistics
        updateStatistics: function() {
            // AJAX call to get updated statistics
            $.ajax({
                url: ajaxurl,
                type: 'POST',
                data: {
                    action: 'cdn_get_statistics',
                    nonce: $('#cdn_nonce').val()
                },
                success: function(response) {
                    if (response.success) {
                        PremiumAdmin.updateStatisticsDisplay(response.data);
                    }
                }
            });
        },

        // Update Statistics Display
        updateStatisticsDisplay: function(data) {
            // Update metric values with animation
            Object.keys(data).forEach(key => {
                const element = document.querySelector(`[data-metric="${key}"]`);
                if (element) {
                    this.animateNumber(element, data[key]);
                }
            });
        },

        // Animate Number Changes
        animateNumber: function(element, targetValue) {
            const currentValue = parseInt(element.textContent) || 0;
            const increment = (targetValue - currentValue) / 20;
            let current = currentValue;
            
            const timer = setInterval(() => {
                current += increment;
                if ((increment > 0 && current >= targetValue) || (increment < 0 && current <= targetValue)) {
                    current = targetValue;
                    clearInterval(timer);
                }
                element.textContent = Math.round(current);
            }, 50);
        },

        // Premium Notifications
        showNotification: function(message, type = 'info') {
            const notification = document.createElement('div');
            notification.className = `cdn-premium-notification cdn-premium-notification-${type}`;
            notification.innerHTML = `
                <div class="cdn-premium-notification-content">
                    <span class="dashicons dashicons-${this.getNotificationIcon(type)}"></span>
                    <span>${message}</span>
                </div>
                <button class="cdn-premium-notification-close">
                    <span class="dashicons dashicons-no"></span>
                </button>
            `;
            
            notification.style.cssText = `
                position: fixed;
                top: 32px;
                right: 20px;
                background: var(--cdn-surface);
                border: 1px solid var(--cdn-border);
                border-radius: 8px;
                padding: 16px 20px;
                box-shadow: var(--cdn-shadow-lg);
                z-index: 100001;
                display: flex;
                align-items: center;
                gap: 12px;
                min-width: 300px;
                transform: translateX(100%);
                transition: transform 0.3s ease;
            `;
            
            document.body.appendChild(notification);
            
            setTimeout(() => {
                notification.style.transform = 'translateX(0)';
            }, 10);
            
            // Auto remove after 5 seconds
            setTimeout(() => {
                this.removeNotification(notification);
            }, 5000);
            
            // Close button
            notification.querySelector('.cdn-premium-notification-close').addEventListener('click', () => {
                this.removeNotification(notification);
            });
        },

        // Remove Notification
        removeNotification: function(notification) {
            notification.style.transform = 'translateX(100%)';
            setTimeout(() => {
                if (notification.parentNode) {
                    notification.parentNode.removeChild(notification);
                }
            }, 300);
        },

        // Get Notification Icon
        getNotificationIcon: function(type) {
            const icons = {
                success: 'yes-alt',
                error: 'dismiss',
                warning: 'warning',
                info: 'info'
            };
            return icons[type] || 'info';
        },

        // Premium Loading States
        showLoading: function(element) {
            element.classList.add('cdn-premium-loading');
        },

        hideLoading: function(element) {
            element.classList.remove('cdn-premium-loading');
        },

        // Premium Form Validation
        validateForm: function(form) {
            const inputs = form.querySelectorAll('input[required], select[required], textarea[required]');
            let isValid = true;
            
            inputs.forEach(input => {
                if (!input.value.trim()) {
                    input.style.borderColor = 'var(--cdn-error)';
                    isValid = false;
                } else {
                    input.style.borderColor = 'var(--cdn-border)';
                }
            });
            
            return isValid;
        },

        // Premium AJAX Helper
        ajaxRequest: function(options) {
            const defaults = {
                type: 'POST',
                dataType: 'json',
                beforeSend: function() {
                    if (options.loadingElement) {
                        PremiumAdmin.showLoading(options.loadingElement);
                    }
                },
                complete: function() {
                    if (options.loadingElement) {
                        PremiumAdmin.hideLoading(options.loadingElement);
                    }
                }
            };
            
            return $.ajax($.extend(defaults, options));
        }
    };

    // Initialize when DOM is ready
    $(document).ready(function() {
        PremiumAdmin.init();
    });

    // Expose to global scope
    window.PremiumAdmin = PremiumAdmin;

})(jQuery);
