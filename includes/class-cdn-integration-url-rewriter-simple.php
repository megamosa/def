<?php
/**
 * Simple URL Rewriter - Enhanced and Fixed Version
 *
 * @package WP_CDN_Integration
 * @since 1.0.0
 */

// If this file is called directly, abort.
if (!defined('WPINC')) {
    die;
}

/**
 * Enhanced CDN URL Rewriter Class
 *
 * @since 1.0.0
 */
class CDN_Integration_URL_Rewriter_Simple {

    /**
     * The helper instance.
     *
     * @since 1.0.0
     * @access protected
     * @var CDN_Integration_Helper $helper
     */
    protected $helper;

    /**
     * URL cache for better performance.
     *
     * @since 1.0.0
     * @access protected
     * @var array $url_cache
     */
    protected $url_cache = array();

    /**
     * Cache for normalized URLs.
     *
     * @since 1.0.0
     * @access protected
     * @var array $normalized_cache
     */
    protected $normalized_cache = array();

    /**
     * Initialize the URL rewriter.
     *
     * @since 1.0.0
     * @param CDN_Integration_Helper $helper The helper instance.
     */
    public function __construct($helper) {
        $this->helper = $helper;
        $this->init_hooks();
    }

    /**
     * Initialize WordPress hooks.
     *
     * @since 1.0.0
     */
    private function init_hooks() {
        if (is_admin() || !$this->helper->is_enabled()) {
            return;
        }

        // Add CDN configuration script
        add_action('wp_head', array($this, 'add_cdn_config_script'), 1);

        // WordPress filters for URL rewriting
        add_filter('style_loader_src', array($this, 'rewrite_url'), 10, 2);
        add_filter('script_loader_src', array($this, 'rewrite_url'), 10, 2);
        add_filter('wp_get_attachment_url', array($this, 'rewrite_url'), 10, 2);
        add_filter('wp_get_attachment_image_src', array($this, 'rewrite_image_src'), 10, 4);
        add_filter('wp_calculate_image_srcset', array($this, 'rewrite_image_srcset'), 10, 5);
        
        // Content filters with higher priority
        add_filter('the_content', array($this, 'rewrite_content_urls'), 999);
        add_filter('the_excerpt', array($this, 'rewrite_content_urls'), 999);
        add_filter('widget_text', array($this, 'rewrite_content_urls'), 999);
        add_filter('widget_custom_html_content', array($this, 'rewrite_content_urls'), 999);
        
        // Additional useful filters
        add_filter('wp_get_attachment_image_attributes', array($this, 'rewrite_image_attributes'), 10, 3);
        add_filter('wp_get_attachment_link', array($this, 'rewrite_url'), 10, 1);
        add_filter('image_send_to_editor', array($this, 'rewrite_content_urls'), 10, 1);
        
        // Theme customizer and other areas
        add_filter('theme_mod_custom_logo', array($this, 'rewrite_url'), 10, 1);
        add_filter('get_custom_logo', array($this, 'rewrite_content_urls'), 10, 1);
        
        // Custom post meta for featured images
        add_filter('wp_get_attachment_metadata', array($this, 'rewrite_attachment_metadata'), 10, 2);
        
        // Output buffer for final cleanup (optional)
        if (apply_filters('cdn_integration_use_output_buffer', false)) {
            add_action('template_redirect', array($this, 'start_output_buffer'));
        }
    }

    /**
     * Add CDN configuration script to the head.
     *
     * @since 1.0.0
     */
    public function add_cdn_config_script() {
        $cdn_base_url = $this->helper->get_cdn_base_url();
        if (empty($cdn_base_url)) {
            return;
        }
        
        // Get the list of custom URLs
        $custom_urls = $this->helper->get_custom_urls();
        
        // Get uploaded files
        $cdn_urls = get_option('wp_cdn_integration_cdn_urls', array());
        $uploaded_urls = array();
        if (!empty($cdn_urls)) {
            foreach ($cdn_urls as $item) {
                if (isset($item['original']) && isset($item['cdn'])) {
                    $source = isset($item['source']) ? $item['source'] : 'upload';
                    if ($source === 'upload' || $source === 'analyzed') {
                        $uploaded_urls[] = $item['original'];
                    }
                }
            }
        }
        
        // If no custom URLs and no uploaded files, no need to continue
        if (empty($custom_urls) && empty($uploaded_urls)) {
            return;
        }
        
        $config = array(
            'baseUrl' => site_url(),
            'cdnBaseUrl' => $cdn_base_url,
            'customUrls' => $custom_urls,
            'uploadedUrls' => $uploaded_urls,
            'excludedPaths' => $this->helper->get_excluded_paths()
        );
        
        ?>
        <script type="text/javascript">
        /* WordPress CDN Integration Config */
        window.wpCdnConfig = <?php echo wp_json_encode($config); ?>;
        
        /* Dynamic URL rewriting for late-loaded resources */
        (function() {
            var cdnBaseUrl = "<?php echo esc_js($cdn_base_url); ?>";
            if (!cdnBaseUrl) return;
            
            // Helper function to check if a URL should be rewritten
            function shouldRewriteUrl(url) {
                if (!url) return false;
                
                // Skip if not from our domain
                if (url.indexOf('http') === 0 && url.indexOf(window.wpCdnConfig.baseUrl) !== 0) {
                    return false;
                }
                
                // Skip data URLs, mailto, tel, etc.
                if (/^(data:|mailto:|tel:|javascript:)/i.test(url)) {
                    return false;
                }
                
                // Skip admin URLs
                if (url.indexOf('/wp-admin') !== -1 || url.indexOf('/wp-login') !== -1) {
                    return false;
                }
                
                // Get the path part of the URL
                var path = url;
                if (url.indexOf('http') === 0) {
                    try {
                        var parser = document.createElement('a');
                        parser.href = url;
                        path = parser.pathname;
                    } catch (e) {
                        return false;
                    }
                }
                
                // Make sure path starts with a slash
                if (path.indexOf('/') !== 0) {
                    path = '/' + path;
                }
                
                // Remove query string for comparison
                path = path.replace(/[?#].*$/, '');
                
                // Check if path is excluded
                for (var i = 0; i < window.wpCdnConfig.excludedPaths.length; i++) {
                    var excludedPath = window.wpCdnConfig.excludedPaths[i];
                    
                    // Check for wildcard at the end
                    if (excludedPath.slice(-1) === '*') {
                        var basePath = excludedPath.slice(0, -1);
                        if (path.indexOf(basePath) === 0) {
                            return false;
                        }
                    } else if (path === excludedPath) {
                        return false;
                    }
                }
                
                // Check if path matches any uploaded URL
                for (var k = 0; k < window.wpCdnConfig.uploadedUrls.length; k++) {
                    var uploadedUrl = window.wpCdnConfig.uploadedUrls[k].trim();
                    
                    // Make sure uploaded URL starts with a slash
                    if (uploadedUrl.indexOf('/') !== 0) {
                        uploadedUrl = '/' + uploadedUrl;
                    }
                    
                    // Remove query string from uploaded URL for comparison
                    uploadedUrl = uploadedUrl.replace(/[?#].*$/, '');
                    
                    // Check for exact match
                    if (uploadedUrl === path) {
                        return true;
                    }
                }
                
                // Check if path matches any custom URL
                for (var j = 0; j < window.wpCdnConfig.customUrls.length; j++) {
                    var customUrl = window.wpCdnConfig.customUrls[j].trim();
                    
                    // Make sure custom URL starts with a slash
                    if (customUrl.indexOf('/') !== 0) {
                        customUrl = '/' + customUrl;
                    }
                    
                    // Remove query string from custom URL for comparison
                    customUrl = customUrl.replace(/[?#].*$/, '');
                    
                    // Check for exact match
                    if (customUrl === path) {
                        return true;
                    }
                    // Check for wildcard match
                    else if (customUrl.slice(-1) === '*') {
                        var wildcardBase = customUrl.slice(0, -1);
                        if (path.indexOf(wildcardBase) === 0) {
                            return true;
                        }
                    }
                }
                
                return false;
            }
            
            // Helper function to rewrite a URL
            function rewriteUrl(url) {
                if (!shouldRewriteUrl(url)) return url;
                
                var path = url;
                if (url.indexOf('http') === 0) {
                    try {
                        var parser = document.createElement('a');
                        parser.href = url;
                        path = parser.pathname + parser.search + parser.hash;
                    } catch (e) {
                        return url;
                    }
                }
                
                // Remove leading slash for CDN
                path = path.replace(/^\//, '');
                
                return cdnBaseUrl + (cdnBaseUrl.slice(-1) === '/' ? '' : '/') + path;
            }
                
            // Patch for dynamically added script/link elements
            var originalCreateElement = document.createElement;
            document.createElement = function(tagName) {
                var element = originalCreateElement.apply(document, arguments);
                
                if (tagName && (tagName.toLowerCase() === 'script' || tagName.toLowerCase() === 'link' || tagName.toLowerCase() === 'img')) {
                    var originalSetAttribute = element.setAttribute;
                    element.setAttribute = function(name, value) {
                        if ((name === 'src' || name === 'href') && value && shouldRewriteUrl(value)) {
                            value = rewriteUrl(value);
                        }
                        return originalSetAttribute.call(this, name, value);
                    };
                    
                    // Also handle property assignments
                    var srcDescriptor = Object.getOwnPropertyDescriptor(element.constructor.prototype, 'src') || 
                                       Object.getOwnPropertyDescriptor(HTMLElement.prototype, 'src');
                    var hrefDescriptor = Object.getOwnPropertyDescriptor(element.constructor.prototype, 'href') || 
                                        Object.getOwnPropertyDescriptor(HTMLElement.prototype, 'href');
                    
                    if (srcDescriptor && srcDescriptor.set) {
                        Object.defineProperty(element, 'src', {
                            set: function(value) {
                                if (shouldRewriteUrl(value)) {
                                    value = rewriteUrl(value);
                                }
                                srcDescriptor.set.call(this, value);
                            },
                            get: srcDescriptor.get
                        });
                    }
                    
                    if (hrefDescriptor && hrefDescriptor.set) {
                        Object.defineProperty(element, 'href', {
                            set: function(value) {
                                if (shouldRewriteUrl(value)) {
                                    value = rewriteUrl(value);
                                }
                                hrefDescriptor.set.call(this, value);
                            },
                            get: hrefDescriptor.get
                        });
                    }
                }
                
                return element;
            };
            
            // Observer for DOM changes
            if (window.MutationObserver) {
                var observer = new MutationObserver(function(mutations) {
                    mutations.forEach(function(mutation) {
                        if (mutation.type === 'childList') {
                            mutation.addedNodes.forEach(function(node) {
                                if (node.nodeType === 1) { // Element node
                                    // Handle the node itself
                                    processNode(node);
                                    
                                    // Handle child nodes
                                    var elements = node.querySelectorAll ? node.querySelectorAll('script[src], link[href], img[src]') : [];
                                    for (var i = 0; i < elements.length; i++) {
                                        processNode(elements[i]);
                                    }
                                }
                            });
                        } else if (mutation.type === 'attributes') {
                            if (mutation.attributeName === 'src' || mutation.attributeName === 'href') {
                                processNode(mutation.target);
                            }
                        }
                    });
                });
                
                function processNode(node) {
                    if (!node.tagName) return;
                    
                    var tagName = node.tagName.toLowerCase();
                    if (tagName === 'script' && node.src && shouldRewriteUrl(node.src)) {
                        node.src = rewriteUrl(node.src);
                    } else if (tagName === 'link' && node.href && shouldRewriteUrl(node.href)) {
                        node.href = rewriteUrl(node.href);
                    } else if (tagName === 'img' && node.src && shouldRewriteUrl(node.src)) {
                        node.src = rewriteUrl(node.src);
                    }
                }
                
                observer.observe(document, { 
                    childList: true, 
                    subtree: true, 
                    attributes: true, 
                    attributeFilter: ['src', 'href'] 
                });
            }
        })();
        </script>
        <?php
    }

    /**
     * Rewrite URLs to use the CDN.
     *
     * @since 1.0.0
     * @param string $url URL to potentially rewrite.
     * @return string Rewritten URL.
     */
    public function rewrite_url($url) {
        // Skip if disabled, empty, or admin URL
        if (!$this->helper->is_enabled() || empty($url) || is_admin()) {
            return $url;
        }
        
        if (strpos($url, '/wp-admin') !== false || strpos($url, '/wp-login') !== false) {
            return $url;
        }
        
        // Check cache
        $cache_key = md5($url);
        if (isset($this->url_cache[$cache_key])) {
            return $this->url_cache[$cache_key];
        }
        
        $cdn_base_url = $this->helper->get_cdn_base_url();
        if (empty($cdn_base_url)) {
            $this->url_cache[$cache_key] = $url;
            return $url;
        }
        
        // First check if this URL is in uploaded files
        $cdn_urls = get_option('wp_cdn_integration_cdn_urls', array());
        if (!empty($cdn_urls)) {
            foreach ($cdn_urls as $item) {
                if (!isset($item['original']) || !isset($item['cdn'])) {
                    continue;
                }
                
                $source = isset($item['source']) ? $item['source'] : 'upload';
                if ($source !== 'upload' && $source !== 'analyzed') {
                    continue;
                }
                
                // Check for exact match
                if ($item['original'] === $url) {
                    if ($this->helper->is_debug_enabled()) {
                        error_log("CDN Debug: Found exact match in uploaded files: {$url} -> {$item['cdn']}");
                    }
                    $this->url_cache[$cache_key] = $item['cdn'];
                    return $item['cdn'];
                }
                
                // Check for relative/absolute match
                $site_url = site_url();
                if (strpos($url, $site_url) === 0) {
                    $relative_url = substr($url, strlen($site_url));
                    if ($item['original'] === $relative_url) {
                        if ($this->helper->is_debug_enabled()) {
                            error_log("CDN Debug: Found relative match in uploaded files: {$url} -> {$item['cdn']}");
                        }
                        $this->url_cache[$cache_key] = $item['cdn'];
                        return $item['cdn'];
                    }
                }
            }
        }
        
        // If not found in uploaded files, check custom URLs
        $custom_urls = $this->helper->get_custom_urls();
        if (empty($custom_urls)) {
            $this->url_cache[$cache_key] = $url;
            return $url;
        }
        
        // Debug logging
        if ($this->helper->is_debug_enabled()) {
            error_log("CDN Debug: Processing URL: " . $url);
        }
        
        // Normalize the URL for matching
        $normalized_url = $this->normalize_url_for_matching($url);
        if (!$normalized_url) {
            if ($this->helper->is_debug_enabled()) {
                error_log("CDN Debug: URL normalization failed for: " . $url);
            }
            $this->url_cache[$cache_key] = $url;
            return $url;
        }
        
        if ($this->helper->is_debug_enabled()) {
            error_log("CDN Debug: Normalized URL: " . $normalized_url);
            error_log("CDN Debug: Custom URLs: " . print_r($custom_urls, true));
        }
        
        // Check for matches in custom URLs
        $match_found = false;
        $matched_pattern = '';
        foreach ($custom_urls as $pattern) {
            $pattern = trim($pattern);
            
            // Skip empty patterns
            if (empty($pattern)) {
                continue;
            }
            
            // Normalize the pattern
            if (strpos($pattern, '/') !== 0) {
                $pattern = '/' . $pattern;
            }
            
            // Is it a wildcard pattern?
            if (substr($pattern, -1) === '*') {
                $pattern_base = substr($pattern, 0, -1);
                if (strpos($normalized_url, $pattern_base) === 0) {
                    $match_found = true;
                    $matched_pattern = $pattern;
                    break;
                }
            } 
            // Exact match
            else if ($pattern === $normalized_url) {
                $match_found = true;
                $matched_pattern = $pattern;
                break;
            }
        }
        
        if ($this->helper->is_debug_enabled()) {
            if ($match_found) {
                error_log("CDN Debug: Match found with pattern: " . $matched_pattern);
            } else {
                error_log("CDN Debug: No match found for: " . $normalized_url);
            }
        }
        
        if (!$match_found) {
            $this->url_cache[$cache_key] = $url;
            return $url;
        }
        
        // Create CDN URL
        $cdn_url = $this->build_cdn_url($url, $cdn_base_url);
        
        if ($this->helper->is_debug_enabled()) {
            error_log("CDN Debug: Rewrote URL: {$url} to {$cdn_url}");
        }
        
        $this->url_cache[$cache_key] = $cdn_url;
        return $cdn_url;
    }

    /**
     * Build CDN URL from original URL.
     *
     * @param string $url Original URL.
     * @param string $cdn_base_url CDN base URL.
     * @return string CDN URL.
     */
    private function build_cdn_url($url, $cdn_base_url) {
        $site_url = site_url();
        
        // Handle absolute URLs
        if (strpos($url, $site_url) === 0) {
            $path = substr($url, strlen($site_url));
        }
        // Handle protocol-relative URLs
        else if (strpos($url, '//') === 0) {
            $parsed_site = parse_url($site_url);
            $site_host = $parsed_site['host'];
            if (strpos($url, '//' . $site_host) === 0) {
                $path = substr($url, strlen('//' . $site_host));
            } else {
                return $url; // External URL
            }
        }
        // Handle relative URLs
        else if (strpos($url, '/') === 0) {
            $path = $url;
        }
        else {
            // Relative path without leading slash
            $path = '/' . $url;
        }
        
        // Clean up the path
        $path = ltrim($path, '/');
        
        // Build final CDN URL
        return rtrim($cdn_base_url, '/') . '/' . $path;
    }

    /**
     * Normalize a URL for matching with patterns.
     *
     * @param string $url The URL to normalize.
     * @return string|false The normalized URL or false if invalid.
     */
    private function normalize_url_for_matching($url) {
        // Check cache first
        $cache_key = md5($url);
        if (isset($this->normalized_cache[$cache_key])) {
            return $this->normalized_cache[$cache_key];
        }
        
        // Skip empty URLs
        if (empty($url)) {
            $this->normalized_cache[$cache_key] = false;
            return false;
        }
        
        // Skip data URLs and external protocols
        if (preg_match('/^(data:|mailto:|tel:|javascript:|#)/i', $url)) {
            $this->normalized_cache[$cache_key] = false;
            return false;
        }
        
        $site_url = site_url();
        $original_url = $url;
        
        // Handle absolute URLs
        if (preg_match('/^https?:\/\//', $url)) {
            // Check if it's from our site
            if (strpos($url, $site_url) !== 0) {
                // Try with www and without www
                $site_url_www = str_replace('://', '://www.', $site_url);
                $site_url_no_www = str_replace('://www.', '://', $site_url);
                
                if (strpos($url, $site_url_www) === 0) {
                    $url = substr($url, strlen($site_url_www));
                } elseif (strpos($url, $site_url_no_www) === 0) {
                    $url = substr($url, strlen($site_url_no_www));
                } else {
                    $this->normalized_cache[$cache_key] = false;
                    return false; // External URL
                }
            } else {
                $url = substr($url, strlen($site_url));
            }
        }
        
        // Handle protocol-relative URLs
        if (strpos($url, '//') === 0) {
            $parsed_site = parse_url($site_url);
            $site_host = $parsed_site['host'];
            if (strpos($url, '//' . $site_host) === 0) {
                $url = substr($url, strlen('//' . $site_host));
            } else {
                $this->normalized_cache[$cache_key] = false;
                return false; // External URL
            }
        }
        
        // Ensure URL starts with a slash
        if (strpos($url, '/') !== 0) {
            $url = '/' . $url;
        }
        
        // Remove query string and fragment
        $url = preg_replace('/[?#].*$/', '', $url);
        
        // Remove double slashes
        $url = preg_replace('/\/+/', '/', $url);
        
        // Remove trailing slash unless it's the root
        if (strlen($url) > 1) {
            $url = rtrim($url, '/');
        }
        
        $this->normalized_cache[$cache_key] = $url;
        return $url;
    }

    /**
     * Rewrite URLs in content.
     *
     * @since 1.0.0
     * @param string $content Content to rewrite URLs in.
     * @return string Content with rewritten URLs.
     */
    public function rewrite_content_urls($content) {
        // Skip if in admin area
        if (is_admin() || !$this->helper->is_enabled() || empty($content)) {
            return $content;
        }
        
        $cdn_base_url = $this->helper->get_cdn_base_url();
        if (empty($cdn_base_url)) {
            return $content;
        }
        
        // Get site URL for matching
        $site_url = site_url();
        $site_url_escaped = preg_quote($site_url, '/');
        
        // Patterns to match URLs in various HTML attributes
        $patterns = array(
            // Images src attribute
            '/<img([^>]*)\ssrc=["\'](' . $site_url_escaped . '[^"\']*)["\']([^>]*)>/i',
            
            // Link href attribute (for stylesheets, etc)
            '/<link([^>]*)\shref=["\'](' . $site_url_escaped . '[^"\']*)["\']([^>]*)>/i',
            
            // Script src attribute
            '/<script([^>]*)\ssrc=["\'](' . $site_url_escaped . '[^"\']*)["\']([^>]*)>/i',
            
            // Any src attribute
            '/\ssrc=["\'](' . $site_url_escaped . '[^"\']*)["\']/',
            
            // Any href attribute
            '/\shref=["\'](' . $site_url_escaped . '[^"\']*)["\']/',
        );
        
        foreach ($patterns as $pattern) {
            $content = preg_replace_callback($pattern, array($this, 'replace_url_callback'), $content);
        }
        
        // Handle CSS background images and other url() references
        $content = preg_replace_callback('/url\s*\(\s*["\']?(' . $site_url_escaped . '[^"\')\s]*)["\']?\s*\)/i', array($this, 'replace_url_callback'), $content);
        
        // Handle srcset attributes
        $content = preg_replace_callback('/\ssrcset=["\']([^"\']*' . $site_url_escaped . '[^"\']*)["\']/', function($matches) {
            return ' srcset="' . $this->rewrite_srcset_urls($matches[1]) . '"';
        }, $content);
        
        return $content;
    }

    /**
     * Callback function for URL replacement in content.
     *
     * @param array $matches Regex matches.
     * @return string Replaced content.
     */
    private function replace_url_callback($matches) {
        $url = end($matches); // Get the last match (the URL)
        $new_url = $this->rewrite_url($url);
        
        if ($new_url !== $url) {
            return str_replace($url, $new_url, $matches[0]);
        }
        
        return $matches[0];
    }

    /**
     * Rewrite URLs in srcset attribute.
     *
     * @param string $srcset Srcset string.
     * @return string Modified srcset.
     */
    private function rewrite_srcset_urls($srcset) {
        return preg_replace_callback('/(\S+)(\s+\d+[wx])/i', function($matches) {
            return $this->rewrite_url($matches[1]) . $matches[2];
        }, $srcset);
    }

    /**
     * Rewrite image source.
     *
     * @since 1.0.0
     * @param array $image Image data from wp_get_attachment_image_src.
     * @return array Modified image data.
     */
    public function rewrite_image_src($image) {
        // Skip if in admin area
        if (is_admin() || !$this->helper->is_enabled() || !is_array($image) || empty($image[0])) {
            return $image;
        }
        
        $image[0] = $this->rewrite_url($image[0]);
        return $image;
    }

    /**
     * Rewrite image srcset.
     *
     * @since 1.0.0
     * @param array $sources Array of image sources.
     * @return array Modified sources.
     */
    public function rewrite_image_srcset($sources) {
        // Skip if in admin area
        if (is_admin() || !$this->helper->is_enabled() || !is_array($sources)) {
            return $sources;
        }
        
        foreach ($sources as &$source) {
            if (isset($source['url'])) {
                $source['url'] = $this->rewrite_url($source['url']);
            }
        }
        
        return $sources;
    }

    /**
     * Rewrite image attributes.
     *
     * @param array $attr Image attributes.
     * @param WP_Post $attachment Image attachment post.
     * @param string $size Image size.
     * @return array Modified attributes.
     */
    public function rewrite_image_attributes($attr, $attachment, $size) {
        if (is_admin() || !$this->helper->is_enabled()) {
            return $attr;
        }
        
        if (isset($attr['src'])) {
            $attr['src'] = $this->rewrite_url($attr['src']);
        }
        if (isset($attr['srcset'])) {
            $attr['srcset'] = $this->rewrite_srcset_urls($attr['srcset']);
        }
        return $attr;
    }

    /**
     * Rewrite attachment metadata URLs.
     *
     * @param array $data Attachment metadata.
     * @param int $attachment_id Attachment ID.
     * @return array Modified metadata.
     */
    public function rewrite_attachment_metadata($data, $attachment_id) {
        if (is_admin() || !$this->helper->is_enabled() || !is_array($data)) {
            return $data;
        }
        
        if (isset($data['file'])) {
            $upload_dir = wp_upload_dir();
            $file_url = $upload_dir['baseurl'] . '/' . $data['file'];
            $rewritten_url = $this->rewrite_url($file_url);
            if ($rewritten_url !== $file_url) {
                // Store original for reference
                $data['original_file_url'] = $file_url;
            }
        }
        
        return $data;
    }

    /**
     * Start output buffer for final HTML cleanup.
     * Use this only if other methods don't work.
     */
    public function start_output_buffer() {
        if (!is_admin() && $this->helper->is_enabled()) {
            ob_start(array($this, 'rewrite_final_html'));
        }
    }

    /**
     * Final HTML rewriting using output buffer.
     * WARNING: This can be resource-intensive.
     *
     * @param string $html Final HTML output.
     * @return string Modified HTML.
     */
    public function rewrite_final_html($html) {
        return $this->rewrite_content_urls($html);
    }

    /**
     * Clear URL cache.
     *
     * @since 1.0.0
     */
    public function clear_cache() {
        $this->url_cache = array();
        $this->normalized_cache = array();
    }

    /**
     * Get cache statistics.
     *
     * @since 1.0.0
     * @return array Cache statistics.
     */
    public function get_cache_stats() {
        return array(
            'url_cache_size' => count($this->url_cache),
            'normalized_cache_size' => count($this->normalized_cache)
        );
    }
}