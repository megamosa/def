<?php
/**
 * Page Builder Detector Class
 * 
 * Detects and handles compatibility with popular WordPress page builders
 * 
 * @package WP_CDN_Integration
 * @since 2.0.0
 */

if (!defined('ABSPATH')) {
    exit;
}

class CDN_Integration_Page_Builder_Detector {
    
    /**
     * Logger instance
     * 
     * @var CDN_Integration_Logger
     */
    private $logger;
    
    /**
     * Constructor
     * 
     * @since 2.0.0
     */
    public function __construct() {
        $this->logger = new CDN_Integration_Logger();
    }
    
    /**
     * Detect active page builders
     * 
     * @since 2.0.0
     * @return array List of active page builders
     */
    public function detect_active_page_builders() {
        $active_builders = array();
        
        // Elementor
        if (defined('ELEMENTOR_VERSION') || is_plugin_active('elementor/elementor.php')) {
            $active_builders[] = 'elementor';
        }
        
        // Divi Builder
        if (defined('ET_BUILDER_VERSION') || function_exists('et_setup_theme')) {
            $active_builders[] = 'divi';
        }
        
        // Beaver Builder
        if (class_exists('FLBuilder') || is_plugin_active('beaver-builder-lite-version/fl-builder.php')) {
            $active_builders[] = 'beaver_builder';
        }
        
        // Visual Composer
        if (defined('WPB_VC_VERSION') || is_plugin_active('js_composer/js_composer.php')) {
            $active_builders[] = 'visual_composer';
        }
        
        // Gutenberg (WordPress 5.0+)
        if (function_exists('register_block_type') || version_compare(get_bloginfo('version'), '5.0', '>=')) {
            $active_builders[] = 'gutenberg';
        }
        
        // Classic Editor
        if (function_exists('add_editor_style')) {
            $active_builders[] = 'classic_editor';
        }
        
        $this->logger->log('Detected page builders: ' . implode(', ', $active_builders), 'info');
        
        return $active_builders;
    }
    
    /**
     * Get page builder specific URL patterns
     * 
     * @since 2.0.0
     * @param string $builder Page builder name
     * @return array URL patterns
     */
    public function get_page_builder_patterns($builder) {
        $patterns = array();
        
        switch ($builder) {
            case 'elementor':
                $patterns = array(
                    'css' => array(
                        '/wp-content/uploads/elementor/css/',
                        '/wp-content/plugins/elementor/',
                        '/wp-content/themes/.*/elementor/'
                    ),
                    'js' => array(
                        '/wp-content/uploads/elementor/js/',
                        '/wp-content/plugins/elementor/',
                        '/wp-content/themes/.*/elementor/'
                    ),
                    'images' => array(
                        '/wp-content/uploads/elementor/',
                        '/wp-content/plugins/elementor/',
                        '/wp-content/themes/.*/elementor/'
                    )
                );
                break;
                
            case 'divi':
                $patterns = array(
                    'css' => array(
                        '/wp-content/uploads/et/',
                        '/wp-content/themes/Divi/',
                        '/wp-content/plugins/divi-builder/'
                    ),
                    'js' => array(
                        '/wp-content/uploads/et/',
                        '/wp-content/themes/Divi/',
                        '/wp-content/plugins/divi-builder/'
                    ),
                    'images' => array(
                        '/wp-content/uploads/et/',
                        '/wp-content/themes/Divi/',
                        '/wp-content/plugins/divi-builder/'
                    )
                );
                break;
                
            case 'beaver_builder':
                $patterns = array(
                    'css' => array(
                        '/wp-content/uploads/bb-plugin/',
                        '/wp-content/plugins/beaver-builder-lite-version/',
                        '/wp-content/plugins/bb-plugin/'
                    ),
                    'js' => array(
                        '/wp-content/uploads/bb-plugin/',
                        '/wp-content/plugins/beaver-builder-lite-version/',
                        '/wp-content/plugins/bb-plugin/'
                    ),
                    'images' => array(
                        '/wp-content/uploads/bb-plugin/',
                        '/wp-content/plugins/beaver-builder-lite-version/',
                        '/wp-content/plugins/bb-plugin/'
                    )
                );
                break;
                
            case 'visual_composer':
                $patterns = array(
                    'css' => array(
                        '/wp-content/uploads/js_composer/',
                        '/wp-content/plugins/js_composer/',
                        '/wp-content/themes/.*/js_composer/'
                    ),
                    'js' => array(
                        '/wp-content/uploads/js_composer/',
                        '/wp-content/plugins/js_composer/',
                        '/wp-content/themes/.*/js_composer/'
                    ),
                    'images' => array(
                        '/wp-content/uploads/js_composer/',
                        '/wp-content/plugins/js_composer/',
                        '/wp-content/themes/.*/js_composer/'
                    )
                );
                break;
                
            case 'gutenberg':
                $patterns = array(
                    'css' => array(
                        '/wp-content/themes/.*/assets/css/',
                        '/wp-content/themes/.*/dist/css/',
                        '/wp-content/themes/.*/build/css/'
                    ),
                    'js' => array(
                        '/wp-content/themes/.*/assets/js/',
                        '/wp-content/themes/.*/dist/js/',
                        '/wp-content/themes/.*/build/js/'
                    ),
                    'images' => array(
                        '/wp-content/themes/.*/assets/images/',
                        '/wp-content/themes/.*/dist/images/',
                        '/wp-content/themes/.*/build/images/'
                    )
                );
                break;
        }
        
        return $patterns;
    }
    
    /**
     * Check if URL is from page builder
     * 
     * @since 2.0.0
     * @param string $url URL to check
     * @param array $active_builders Active page builders
     * @return bool|string Page builder name if found, false otherwise
     */
    public function is_page_builder_url($url, $active_builders = null) {
        if (!$active_builders) {
            $active_builders = $this->detect_active_page_builders();
        }
        
        foreach ($active_builders as $builder) {
            $patterns = $this->get_page_builder_patterns($builder);
            
            foreach ($patterns as $type => $type_patterns) {
                foreach ($type_patterns as $pattern) {
                    if (preg_match('#' . $pattern . '#', $url)) {
                        $this->logger->log("URL {$url} detected as {$builder} {$type}", 'info');
                        return $builder;
                    }
                }
            }
        }
        
        return false;
    }
    
    /**
     * Get page builder specific settings
     * 
     * @since 2.0.0
     * @param string $builder Page builder name
     * @return array Settings
     */
    public function get_page_builder_settings($builder) {
        $settings = array();
        
        switch ($builder) {
            case 'elementor':
                $settings = array(
                    'priority' => 'high',
                    'cache_busting' => true,
                    'webp_support' => true,
                    'lazy_loading' => true,
                    'critical_css' => true
                );
                break;
                
            case 'divi':
                $settings = array(
                    'priority' => 'high',
                    'cache_busting' => true,
                    'webp_support' => true,
                    'lazy_loading' => true,
                    'critical_css' => false
                );
                break;
                
            case 'beaver_builder':
                $settings = array(
                    'priority' => 'medium',
                    'cache_busting' => true,
                    'webp_support' => true,
                    'lazy_loading' => true,
                    'critical_css' => true
                );
                break;
                
            case 'visual_composer':
                $settings = array(
                    'priority' => 'medium',
                    'cache_busting' => true,
                    'webp_support' => true,
                    'lazy_loading' => false,
                    'critical_css' => false
                );
                break;
                
            case 'gutenberg':
                $settings = array(
                    'priority' => 'high',
                    'cache_busting' => true,
                    'webp_support' => true,
                    'lazy_loading' => true,
                    'critical_css' => true
                );
                break;
        }
        
        return $settings;
    }
    
    /**
     * Optimize URLs for page builder compatibility
     * 
     * @since 2.0.0
     * @param array $urls URLs to optimize
     * @return array Optimized URLs
     */
    public function optimize_urls_for_page_builders($urls) {
        $active_builders = $this->detect_active_page_builders();
        $optimized_urls = array();
        
        foreach ($urls as $url) {
            $builder = $this->is_page_builder_url($url, $active_builders);
            
            if ($builder) {
                $settings = $this->get_page_builder_settings($builder);
                
                // Add page builder specific optimizations
                $optimized_url = $url;
                
                // Add cache busting for page builders that support it
                if ($settings['cache_busting']) {
                    $optimized_url = $this->add_cache_busting($optimized_url);
                }
                
                // Add WebP support for compatible page builders
                if ($settings['webp_support'] && $this->is_image_url($url)) {
                    $optimized_url = $this->add_webp_support($optimized_url);
                }
                
                $optimized_urls[] = array(
                    'original' => $url,
                    'optimized' => $optimized_url,
                    'builder' => $builder,
                    'settings' => $settings
                );
            } else {
                $optimized_urls[] = array(
                    'original' => $url,
                    'optimized' => $url,
                    'builder' => null,
                    'settings' => array()
                );
            }
        }
        
        return $optimized_urls;
    }
    
    /**
     * Add cache busting to URL
     * 
     * @since 2.0.0
     * @param string $url URL
     * @return string URL with cache busting
     */
    private function add_cache_busting($url) {
        $version = get_option('wp_cdn_integration_version', '1.0.0');
        $separator = strpos($url, '?') !== false ? '&' : '?';
        return $url . $separator . 'v=' . $version;
    }
    
    /**
     * Add WebP support to image URL
     * 
     * @since 2.0.0
     * @param string $url Image URL
     * @return string URL with WebP support
     */
    private function add_webp_support($url) {
        // Check if WebP conversion is enabled
        $settings = get_option('wp_cdn_integration_settings', array());
        if (isset($settings['webp_conversion']) && $settings['webp_conversion'] === '1') {
            // Add WebP format support
            $extension = pathinfo($url, PATHINFO_EXTENSION);
            if (in_array(strtolower($extension), array('jpg', 'jpeg', 'png', 'gif'))) {
                return str_replace('.' . $extension, '.webp', $url);
            }
        }
        
        return $url;
    }
    
    /**
     * Check if URL is an image
     * 
     * @since 2.0.0
     * @param string $url URL
     * @return bool
     */
    private function is_image_url($url) {
        $extension = strtolower(pathinfo($url, PATHINFO_EXTENSION));
        return in_array($extension, array('jpg', 'jpeg', 'png', 'gif', 'webp', 'svg'));
    }
    
    /**
     * Get page builder compatibility report
     * 
     * @since 2.0.0
     * @return array Compatibility report
     */
    public function get_compatibility_report() {
        $active_builders = $this->detect_active_page_builders();
        $report = array(
            'active_builders' => $active_builders,
            'compatibility' => array(),
            'recommendations' => array()
        );
        
        foreach ($active_builders as $builder) {
            $settings = $this->get_page_builder_settings($builder);
            $report['compatibility'][$builder] = $settings;
            
            // Add recommendations
            if ($settings['priority'] === 'high') {
                $report['recommendations'][] = "{$builder} detected - High priority for CDN optimization";
            }
            
            if ($settings['webp_support']) {
                $report['recommendations'][] = "{$builder} supports WebP conversion";
            }
            
            if ($settings['lazy_loading']) {
                $report['recommendations'][] = "{$builder} supports lazy loading optimization";
            }
        }
        
        return $report;
    }
}
