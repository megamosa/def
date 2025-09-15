<?php
/**
 * Uninstall script for WordPress GitHub OAuth Integration
 *
 * This file is executed when the plugin is uninstalled
 *
 * @package WP_GitHub_OAuth
 * @since 1.0.0
 */

// If uninstall not called from WordPress, then exit
if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

// Remove plugin options
delete_option('wp_github_oauth_settings');

// Remove user meta for all users
global $wpdb;
$wpdb->query("DELETE FROM {$wpdb->usermeta} WHERE meta_key = 'wp_github_oauth_data'");

// Remove any transients
$wpdb->query("DELETE FROM {$wpdb->options} WHERE option_name LIKE '_transient_github_oauth_%'");
$wpdb->query("DELETE FROM {$wpdb->options} WHERE option_name LIKE '_transient_timeout_github_oauth_%'");

// Clear any cached data
wp_cache_flush();
