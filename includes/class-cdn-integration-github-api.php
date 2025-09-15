<?php
/**
 * Class for GitHub API interactions.
 *
 * @since 1.0.0
 */
class CDN_Integration_Github_API {

    /**
     * GitHub API base URL.
     */
    const API_URL = 'https://api.github.com';

    /**
     * The helper instance.
     *
     * @since 1.0.0
     * @access protected
     * @var CDN_Integration_Helper $helper
     */
    protected $helper;

    /**
     * Initialize the GitHub API.
     *
     * @since 1.0.0
     * @param CDN_Integration_Helper $helper The helper instance.
     */
    public function __construct($helper) {
        $this->helper = $helper;
    }

    /**
     * Test GitHub connection with comprehensive validation.
     *
     * @since 1.0.0
     * @return array|bool Connection test results with detailed information.
     */
    public function test_connection() {
        try {
            $username = $this->helper->get_github_username();
            $repository = $this->helper->get_github_repository();
            $token = $this->helper->get_github_token();
            
            $this->helper->log("Testing GitHub connection for {$username}/{$repository}", 'info');
            
            // Validate required fields
            if (empty($username)) {
                $this->helper->log('GitHub username is not configured', 'error');
                return array(
                    'success' => false,
                    'message' => __('GitHub username is required', 'wp-cdn-integration'),
                    'code' => 'missing_username'
                );
            }
            
            if (empty($repository)) {
                $this->helper->log('GitHub repository is not configured', 'error');
                return array(
                    'success' => false,
                    'message' => __('GitHub repository name is required', 'wp-cdn-integration'),
                    'code' => 'missing_repository'
                );
            }
            
            if (empty($token)) {
                $this->helper->log('GitHub token is not configured', 'error');
                return array(
                    'success' => false,
                    'message' => __('GitHub Personal Access Token is required', 'wp-cdn-integration'),
                    'code' => 'missing_token'
                );
            }
            
            // Test token validity first
            $token_test = $this->test_token_validity();
            if (!$token_test['success']) {
                return $token_test;
            }
            
            // Build URL to check repository permissions directly
            $url = self::API_URL . "/repos/{$username}/{$repository}";
            $this->helper->log("Testing GitHub connection: GET {$url}", 'info');
            
            $response = $this->make_request($url);
            
            if (is_wp_error($response)) {
                $error_message = $response->get_error_message();
                $this->helper->log('GitHub API error: ' . $error_message, 'error');
                return array(
                    'success' => false,
                    'message' => sprintf(__('GitHub API error: %s', 'wp-cdn-integration'), $error_message),
                    'code' => 'api_error'
                );
            }
            
            $status_code = wp_remote_retrieve_response_code($response);
            $body = wp_remote_retrieve_body($response);
            
            $this->helper->log("GitHub connection test response code: {$status_code}", 'info');
            
            if ($status_code === 404) {
                $this->helper->log("Repository not found: {$username}/{$repository}", 'error');
                return array(
                    'success' => false,
                    'message' => sprintf(__('Repository "%s/%s" not found. Please check the repository name and ensure it exists.', 'wp-cdn-integration'), $username, $repository),
                    'code' => 'repository_not_found'
                );
            }
            
            if ($status_code === 403) {
                $this->helper->log("Access forbidden to repository: {$username}/{$repository}", 'error');
                return array(
                    'success' => false,
                    'message' => sprintf(__('Access denied to repository "%s/%s". Please check your token permissions.', 'wp-cdn-integration'), $username, $repository),
                    'code' => 'access_denied'
                );
            }
            
            if ($status_code >= 200 && $status_code < 300) {
                $response_data = json_decode($body, true);
                
                if (!$response_data) {
                    $this->helper->log("Invalid JSON response from GitHub API", 'error');
                    return array(
                        'success' => false,
                        'message' => __('Invalid response from GitHub API', 'wp-cdn-integration'),
                        'code' => 'invalid_response'
                    );
                }
                
                // Log repository details
                $this->helper->log("Repository info fetched successfully", 'debug');
                
                // Check if we have push permission
                if (isset($response_data['permissions']) && 
                    isset($response_data['permissions']['push']) && 
                    $response_data['permissions']['push'] === true) {
                    
                    $this->helper->log("GitHub permissions test successful: Read and Write access confirmed", 'info');
                    return array(
                        'success' => true,
                        'message' => sprintf(__('Successfully connected to repository "%s/%s" with write access', 'wp-cdn-integration'), $username, $repository),
                        'code' => 'success',
                        'repository' => array(
                            'name' => $response_data['name'],
                            'full_name' => $response_data['full_name'],
                            'private' => $response_data['private'],
                            'default_branch' => $response_data['default_branch']
                        )
                    );
                } else {
                    $this->helper->log("GitHub permissions test failed: Write access not confirmed", 'error');
                    return array(
                        'success' => false,
                        'message' => sprintf(__('Token does not have write access to repository "%s/%s". Please ensure your token has "repo" scope.', 'wp-cdn-integration'), $username, $repository),
                        'code' => 'insufficient_permissions'
                    );
                }
            }
            
            $this->helper->log("GitHub API error: Status {$status_code}, Response: {$body}", 'error');
            return array(
                'success' => false,
                'message' => sprintf(__('GitHub API returned status code %d', 'wp-cdn-integration'), $status_code),
                'code' => 'api_error'
            );
        } catch (Exception $e) {
            $this->helper->log("GitHub connection test exception: " . $e->getMessage(), 'error');
            return array(
                'success' => false,
                'message' => sprintf(__('Connection test failed: %s', 'wp-cdn-integration'), $e->getMessage()),
                'code' => 'exception'
            );
        }
    }

    /**
     * Test GitHub token validity.
     *
     * @since 1.0.0
     * @return array Token test results.
     */
    private function test_token_validity() {
        try {
            $url = self::API_URL . '/user';
            $response = $this->make_request($url);
            
            if (is_wp_error($response)) {
                return array(
                    'success' => false,
                    'message' => __('Failed to validate GitHub token', 'wp-cdn-integration'),
                    'code' => 'token_validation_failed'
                );
            }
            
            $status_code = wp_remote_retrieve_response_code($response);
            
            if ($status_code === 401) {
                return array(
                    'success' => false,
                    'message' => __('Invalid GitHub Personal Access Token. Please check your token and try again.', 'wp-cdn-integration'),
                    'code' => 'invalid_token'
                );
            }
            
            if ($status_code >= 200 && $status_code < 300) {
                $user_data = json_decode(wp_remote_retrieve_body($response), true);
                $this->helper->log("GitHub token validated for user: " . $user_data['login'], 'info');
                return array(
                    'success' => true,
                    'message' => sprintf(__('Token validated for user: %s', 'wp-cdn-integration'), $user_data['login']),
                    'code' => 'token_valid'
                );
            }
            
            return array(
                'success' => false,
                'message' => __('Token validation failed with unexpected response', 'wp-cdn-integration'),
                'code' => 'token_validation_error'
            );
        } catch (Exception $e) {
            return array(
                'success' => false,
                'message' => sprintf(__('Token validation exception: %s', 'wp-cdn-integration'), $e->getMessage()),
                'code' => 'token_exception'
            );
        }
    }

    /**
     * Get repository contents for a specific file or path.
     *
     * @since 1.0.0
     * @param string $path File or directory path in the repository.
     * @return array|bool Response data on success, false on failure.
     */
    public function get_contents($path = '') {
        try {
            $username = $this->helper->get_github_username();
            $repository = $this->helper->get_github_repository();
            $branch = $this->helper->get_github_branch();
            
            $this->helper->log("Getting repository contents for path: {$path}", 'debug');
            
            if (empty($username) || empty($repository)) {
                $this->helper->log('GitHub username or repository is not configured', 'error');
                return false;
            }
            
            $url = self::API_URL . "/repos/{$username}/{$repository}/contents/{$path}";
            if (!empty($branch)) {
                $url .= "?ref={$branch}";
            }
            
            $this->helper->log("GitHub API URL: {$url}", 'debug');
            
            $response = $this->make_request($url);
            
            if (is_wp_error($response)) {
                $this->helper->log('GitHub API error: ' . $response->get_error_message(), 'error');
                return false;
            }
            
            $status_code = wp_remote_retrieve_response_code($response);
            $body = wp_remote_retrieve_body($response);
            
            if ($status_code >= 200 && $status_code < 300) {
                $this->helper->log("Successfully got contents from GitHub", 'debug');
                return json_decode($body, true);
            } else if ($status_code == 404) {
                // File doesn't exist, not an error
                $this->helper->log("Path not found on GitHub: {$path}", 'debug');
                return false;
            }
            
            $this->helper->log("Failed to get contents. Status: {$status_code}, Response: {$body}", 'error');
            return false;
        } catch (Exception $e) {
            $this->helper->log("Exception when getting contents for path: {$path}. Error: " . $e->getMessage(), 'error');
            return false;
        }
    }

    /**
     * Check if file exists on GitHub repository.
     *
     * @since 2.0.0
     * @param string $remote_path Remote file path in repository.
     * @return array File existence check result.
     */
    public function check_file_exists($remote_path) {
        try {
            $username = $this->helper->get_github_username();
            $repository = $this->helper->get_github_repository();
            $token = $this->helper->get_github_token();
            $branch = $this->helper->get_github_branch();
            
            if (empty($username) || empty($repository) || empty($token)) {
                return array(
                    'exists' => false,
                    'error' => 'GitHub not configured'
                );
            }
            
            // Clean remote path
            $remote_path = ltrim($remote_path, '/');
            
            $url = self::API_URL . "/repos/{$username}/{$repository}/contents/{$remote_path}";
            $url .= "?ref={$branch}";
            
            $this->helper->log("Checking file existence: {$remote_path}", 'info');
            
            $response = wp_remote_get($url, array(
                'headers' => array(
                    'Authorization' => 'token ' . $token,
                    'Accept' => 'application/vnd.github.v3+json',
                    'User-Agent' => 'WordPress-CDN-Integration'
                ),
                'timeout' => 30
            ));
            
            if (is_wp_error($response)) {
                $this->helper->log("File existence check failed: " . $response->get_error_message(), 'error');
                return array(
                    'exists' => false,
                    'error' => $response->get_error_message()
                );
            }
            
            $status_code = wp_remote_retrieve_response_code($response);
            $body = wp_remote_retrieve_body($response);
            $data = json_decode($body, true);
            
            if ($status_code === 200) {
                // File exists
                $this->helper->log("File exists on GitHub: {$remote_path}", 'info');
                return array(
                    'exists' => true,
                    'sha' => $data['sha'] ?? '',
                    'size' => $data['size'] ?? 0,
                    'download_url' => $data['download_url'] ?? ''
                );
            } elseif ($status_code === 404) {
                // File doesn't exist
                $this->helper->log("File doesn't exist on GitHub: {$remote_path}", 'info');
                return array(
                    'exists' => false,
                    'error' => 'File not found'
                );
            } else {
                $this->helper->log("File existence check failed with status: {$status_code}", 'error');
                return array(
                    'exists' => false,
                    'error' => "HTTP {$status_code}: " . ($data['message'] ?? 'Unknown error')
                );
            }
            
        } catch (Exception $e) {
            $this->helper->log("File existence check exception: " . $e->getMessage(), 'error');
            return array(
                'exists' => false,
                'error' => $e->getMessage()
            );
        }
    }
    
    /**
     * Compare local and remote file content.
     *
     * @since 2.0.0
     * @param string $local_path Local file path.
     * @param string $remote_path Remote file path in repository.
     * @return array Comparison result.
     */
    public function compare_file_content($local_path, $remote_path) {
        try {
            // Check if remote file exists
            $remote_check = $this->check_file_exists($remote_path);
            
            if (!$remote_check['exists']) {
                return array(
                    'same' => false,
                    'reason' => 'Remote file does not exist',
                    'needs_upload' => true
                );
            }
            
            // Get local file info
            if (!file_exists($local_path)) {
                return array(
                    'same' => false,
                    'reason' => 'Local file does not exist',
                    'needs_upload' => false
                );
            }
            
            $local_size = filesize($local_path);
            $remote_size = $remote_check['size'];
            
            // Compare file sizes first (quick check)
            if ($local_size !== $remote_size) {
                $this->helper->log("File size differs: local={$local_size}, remote={$remote_size}", 'info');
                return array(
                    'same' => false,
                    'reason' => 'File size differs',
                    'needs_upload' => true,
                    'local_size' => $local_size,
                    'remote_size' => $remote_size
                );
            }
            
            // For small files, compare content hash
            if ($local_size < 1024 * 1024) { // Less than 1MB
                $local_hash = hash_file('sha256', $local_path);
                
                // Get remote file content
                $username = $this->helper->get_github_username();
                $repository = $this->helper->get_github_repository();
                $token = $this->helper->get_github_token();
                $branch = $this->helper->get_github_branch();
                
                $url = self::API_URL . "/repos/{$username}/{$repository}/contents/{$remote_path}";
                $url .= "?ref={$branch}";
                
                $response = wp_remote_get($url, array(
                    'headers' => array(
                        'Authorization' => 'token ' . $token,
                        'Accept' => 'application/vnd.github.v3+json',
                        'User-Agent' => 'WordPress-CDN-Integration'
                    ),
                    'timeout' => 30
                ));
                
                if (!is_wp_error($response)) {
                    $body = wp_remote_retrieve_body($response);
                    $data = json_decode($body, true);
                    
                    if (isset($data['content'])) {
                        $remote_content = base64_decode($data['content']);
                        $remote_hash = hash('sha256', $remote_content);
                        
                        if ($local_hash === $remote_hash) {
                            $this->helper->log("File content is identical: {$remote_path}", 'info');
                            return array(
                                'same' => true,
                                'reason' => 'Content identical',
                                'needs_upload' => false
                            );
                        } else {
                            $this->helper->log("File content differs: {$remote_path}", 'info');
                            return array(
                                'same' => false,
                                'reason' => 'Content differs',
                                'needs_upload' => true
                            );
                        }
                    }
                }
            }
            
            // For large files or if content comparison failed, assume different
            $this->helper->log("Assuming file needs upload (large file or comparison failed): {$remote_path}", 'info');
            return array(
                'same' => false,
                'reason' => 'Large file or comparison failed',
                'needs_upload' => true
            );
            
        } catch (Exception $e) {
            $this->helper->log("File comparison exception: " . $e->getMessage(), 'error');
            return array(
                'same' => false,
                'reason' => 'Comparison failed: ' . $e->getMessage(),
                'needs_upload' => true
            );
        }
    }
    
    /**
     * Upload a file to the repository.
     *
     * @since 1.0.0
     * @param string $local_path  Local file path.
     * @param string $remote_path Remote file path in the repository.
     * @return bool True on success, false on failure.
     */
    public function upload_file($local_path, $remote_path) {
        try {
            $this->helper->log("Starting upload of file: {$local_path} to {$remote_path}", 'info');
            
            if (!file_exists($local_path)) {
                $this->helper->log("Local file does not exist: {$local_path}", 'error');
                return false;
            }
            
            // Log file metadata
            $file_size = filesize($local_path);
            $file_type = mime_content_type($local_path);
            $this->helper->log("File size: {$file_size} bytes, File type: {$file_type}", 'debug');
            
            // Read file content with detailed error handling
            $file_content = @file_get_contents($local_path);
            if ($file_content === false) {
                $error = error_get_last();
                $this->helper->log("Failed to read local file: {$local_path}. Error: " . print_r($error, true), 'error');
                return false;
            }
            
            $this->helper->log("Successfully read file content, length: " . strlen($file_content) . " bytes", 'debug');
            
            // Make sure remotePath doesn't start with a slash
            $remote_path = ltrim($remote_path, '/');
            $this->helper->log("Normalized remote path: {$remote_path}", 'debug');
            
            // Check if the file already exists in the repository
            $this->helper->log("Checking if file already exists in repository", 'debug');
            $existing_file = $this->get_contents($remote_path);
            $sha = null;
            
            if ($existing_file && isset($existing_file['sha'])) {
                $sha = $existing_file['sha'];
                $this->helper->log("File already exists with SHA: {$sha}", 'debug');
            } else {
                $this->helper->log("File does not exist in repository", 'debug');
            }
            
            // Create the commit message
            $file_name = basename($local_path);
            $message = $sha 
                ? "Update {$file_name} via WordPress CDN Integration" 
                : "Add {$file_name} via WordPress CDN Integration";
                
            $this->helper->log("Commit message: {$message}", 'debug');
            
            return $this->create_or_update_file($remote_path, $file_content, $message, $sha);
        } catch (Exception $e) {
            $this->helper->log("Exception when uploading file: {$local_path} to {$remote_path}. Error: " . $e->getMessage(), 'error');
            return false;
        }
    }

    /**
     * Create or update a file in the repository.
     *
     * @since 1.0.0
     * @param string $path     File path in the repository.
     * @param string $content  File content.
     * @param string $message  Commit message.
     * @param string $sha      Optional. Existing file SHA for updates.
     * @return bool True on success, false on failure.
     */
    public function create_or_update_file($path, $content, $message, $sha = null) {
        try {
            $username = $this->helper->get_github_username();
            $repository = $this->helper->get_github_repository();
            $branch = $this->helper->get_github_branch();
            
            $this->helper->log("Creating/updating file on GitHub: {$path}", 'debug');
            
            if (empty($username) || empty($repository)) {
                $this->helper->log('GitHub username or repository is not configured', 'error');
                return false;
            }
            
            $url = self::API_URL . "/repos/{$username}/{$repository}/contents/{$path}";
            $this->helper->log("GitHub API URL: {$url}", 'debug');
            
            // Base64 encode content
            $encoded_content = base64_encode($content);
            $this->helper->log("Base64 encoded content length: " . strlen($encoded_content), 'debug');
            
            if (empty($encoded_content) && !empty($content)) {
                $this->helper->log("Failed to base64 encode file content", 'error');
                return false;
            }
            
            $data = array(
                'message' => $message,
                'content' => $encoded_content,
                'branch' => $branch
            );
            
            // If SHA is provided, it means we're updating an existing file
            if ($sha) {
                $data['sha'] = $sha;
                $this->helper->log("Updating existing file with SHA: {$sha}", 'debug');
            } else {
                $this->helper->log("Creating new file", 'debug');
            }
            
            $response = $this->make_request($url, 'PUT', $data);
            
            if (is_wp_error($response)) {
                $this->helper->log('GitHub API error: ' . $response->get_error_message(), 'error');
                return false;
            }
            
            $status_code = wp_remote_retrieve_response_code($response);
            $body = wp_remote_retrieve_body($response);
            
            $this->helper->log("GitHub API create/update status: {$status_code}", 'debug');
            
            if ($status_code >= 200 && $status_code < 300) {
                $this->helper->log("Successfully created/updated file on GitHub", 'info');
                error_log("GitHub upload SUCCESS: {$path} - Status: {$status_code}");
                return true;
            }
            
            // Log detailed error information
            $this->helper->log("Failed to create/update file. Status: {$status_code}, Response: {$body}", 'error');
            error_log("GitHub upload FAILED: {$path} - Status: {$status_code}, Response: {$body}");
            
            if (!empty($body)) {
                $response_data = json_decode($body, true);
                if (isset($response_data['message'])) {
                    $this->helper->log("GitHub error message: " . $response_data['message'], 'error');
                    error_log("GitHub error message: " . $response_data['message']);
                }
            }
            
            return false;
        } catch (Exception $e) {
            $this->helper->log("Exception when creating/updating file: {$path}. Error: " . $e->getMessage(), 'error');
            return false;
        }
    }

    /**
     * Make an HTTP request to the GitHub API.
     *
     * @since 1.0.0
     * @param string $url    API endpoint URL.
     * @param string $method Optional. Request method. Default is 'GET'.
     * @param array  $data   Optional. Request data.
     * @return array|WP_Error Response array or WP_Error.
     */
    protected function make_request($url, $method = 'GET', $data = null) {
        // Ultra-fast timeout for maximum speed
        $timeout = ($method === 'PUT' || $method === 'POST') ? 10 : 5; // Ultra-fast timeouts
        
        $args = array(
            'timeout'     => $timeout,
            'redirection' => 3, // Reduced redirections
            'method'      => $method,
            'headers'     => array(
                'Authorization' => 'token ' . $this->helper->get_github_token(),
                'User-Agent'    => 'WordPress-CDN-Integration/2.0.0',
                'Accept'        => 'application/vnd.github.v3+json',
                'Content-Type'  => 'application/json',
            ),
        );
        
        if (!is_null($data) && ($method === 'POST' || $method === 'PUT')) {
            $args['body'] = json_encode($data);
        }
        
        return wp_remote_request($url, $args);
    }

    /**
     * Check if a file exists in GitHub repository.
     *
     * @since 2.0.0
     * @param string $file_path The file path to check.
     * @return bool True if file exists, false otherwise.
     */
    public function file_exists($file_path) {
        try {
            $username = $this->helper->get_github_username();
            $repository = $this->helper->get_github_repository();
            $branch = $this->helper->get_github_branch();
            
            $url = "https://api.github.com/repos/{$username}/{$repository}/contents/{$file_path}?ref={$branch}";
            
            $response = $this->make_request($url, 'GET');
            
            if (is_wp_error($response)) {
                return false;
            }
            
            $status_code = wp_remote_retrieve_response_code($response);
            return $status_code === 200;
            
        } catch (Exception $e) {
            return false;
        }
    }

    /**
     * Get file content from GitHub repository.
     *
     * @since 2.0.0
     * @param string $file_path The file path to get content for.
     * @return string|false File content on success, false on failure.
     */
    public function get_file_content($file_path) {
        try {
            $username = $this->helper->get_github_username();
            $repository = $this->helper->get_github_repository();
            $branch = $this->helper->get_github_branch();
            
            $url = "https://api.github.com/repos/{$username}/{$repository}/contents/{$file_path}?ref={$branch}";
            
            $response = $this->make_request($url, 'GET');
            
            if (is_wp_error($response)) {
                return false;
            }
            
            $status_code = wp_remote_retrieve_response_code($response);
            if ($status_code !== 200) {
                return false;
            }
            
            $body = wp_remote_retrieve_body($response);
            $data = json_decode($body, true);
            
            if (isset($data['content']) && isset($data['encoding'])) {
                if ($data['encoding'] === 'base64') {
                    return base64_decode($data['content']);
                } else {
                    return $data['content'];
                }
            }
            
            return false;
            
        } catch (Exception $e) {
            return false;
        }
    }
    
    /**
     * Bulk upload files to GitHub with advanced progress tracking and optimization.
     *
     * @since 2.0.0
     * @param array $files Array of files with local_path and remote_path.
     * @param int $batch_size Number of files to process per batch.
     * @param callable $progress_callback Optional progress callback.
     * @return array Upload results with detailed progress information.
     */
    public function bulk_upload_files($files, $batch_size = 5, $progress_callback = null) {
        $start_time = microtime(true);
        $results = array(
            'total' => count($files),
            'success' => 0,
            'failed' => 0,
            'skipped' => 0,
            'details' => array(),
            'start_time' => $start_time,
            'end_time' => null,
            'total_time' => 0,
            'average_speed' => 0
        );
        
        $this->helper->log("Starting advanced bulk upload of " . count($files) . " files in batches of {$batch_size}", 'info');
        
        // Pre-validate files and calculate total size
        $total_size = 0;
        $valid_files = array();
        
        foreach ($files as $file) {
            $local_path = $file['local_path'];
            if (file_exists($local_path)) {
                $file_size = filesize($local_path);
                $total_size += $file_size;
                $file['file_size'] = $file_size;
                $valid_files[] = $file;
            } else {
                $results['failed']++;
                $results['details'][] = array(
                    'file' => $file['remote_path'],
                    'status' => 'failed',
                    'reason' => 'Local file not found',
                    'original_url' => $file['original_url'] ?? ''
                );
            }
        }
        
        $this->helper->log("Total files to process: " . count($valid_files) . ", Total size: " . $this->format_bytes($total_size), 'info');
        
        // Process files in optimized batches
        $batches = array_chunk($valid_files, $batch_size);
        $processed_size = 0;
        
        foreach ($batches as $batch_index => $batch) {
            $batch_start_time = microtime(true);
            $this->helper->log("Processing batch " . ($batch_index + 1) . " of " . count($batches) . " (" . count($batch) . " files)", 'info');
            
            // Process batch files in parallel where possible
            $batch_results = $this->process_batch_parallel($batch, $progress_callback, $results);
            
            // Merge batch results
            $results['success'] += $batch_results['success'];
            $results['failed'] += $batch_results['failed'];
            $results['skipped'] += $batch_results['skipped'];
            $results['details'] = array_merge($results['details'], $batch_results['details']);
            
            // Update processed size
            foreach ($batch as $file) {
                if (isset($file['file_size'])) {
                    $processed_size += $file['file_size'];
                }
            }
            
            // Calculate and log progress
            $progress_percent = round(($results['success'] + $results['failed'] + $results['skipped']) / $results['total'] * 100, 2);
            $elapsed_time = microtime(true) - $start_time;
            $speed = $processed_size > 0 ? $processed_size / $elapsed_time : 0;
            $remaining_size = $total_size - $processed_size;
            $eta = $speed > 0 ? $remaining_size / $speed : 0;
            
            $this->helper->log("Batch " . ($batch_index + 1) . " completed. Progress: {$progress_percent}%, Speed: " . $this->format_bytes($speed) . "/s, ETA: " . round($eta) . "s", 'info');
            
            // Call progress callback with detailed information
            if ($progress_callback && is_callable($progress_callback)) {
                $progress_data = array(
                    'batch_index' => $batch_index + 1,
                    'total_batches' => count($batches),
                    'progress_percent' => $progress_percent,
                    'processed_files' => $results['success'] + $results['failed'] + $results['skipped'],
                    'total_files' => $results['total'],
                    'processed_size' => $processed_size,
                    'total_size' => $total_size,
                    'speed' => $speed,
                    'eta' => $eta,
                    'elapsed_time' => $elapsed_time
                );
                $progress_callback($results, $progress_data);
            }
            
            // Smart delay between batches based on server load
            if ($batch_index < count($batches) - 1) {
                $batch_time = microtime(true) - $batch_start_time;
                $delay = max(0.5, min(2.0, $batch_time * 0.1)); // Adaptive delay
                usleep($delay * 1000000);
            }
        }
        
        // Finalize results
        $results['end_time'] = microtime(true);
        $results['total_time'] = $results['end_time'] - $results['start_time'];
        $results['average_speed'] = $total_size > 0 ? $total_size / $results['total_time'] : 0;
        
        $this->helper->log("Bulk upload completed in " . round($results['total_time'], 2) . "s. " . 
                          $results['success'] . " success, " . $results['failed'] . " failed, " . 
                          $results['skipped'] . " skipped. Average speed: " . 
                          $this->format_bytes($results['average_speed']) . "/s", 'info');
        
        return $results;
    }
    
    /**
     * Process a batch of files with parallel processing where possible.
     *
     * @since 2.0.0
     * @param array $batch Array of files in the batch.
     * @param callable $progress_callback Progress callback function.
     * @param array $overall_results Overall results array for reference.
     * @return array Batch processing results.
     */
    private function process_batch_parallel($batch, $progress_callback, $overall_results) {
        $batch_results = array(
            'success' => 0,
            'failed' => 0,
            'skipped' => 0,
            'details' => array()
        );
        
        // For small batches, process sequentially for better error handling
        if (count($batch) <= 3) {
            foreach ($batch as $file) {
                $result = $this->process_single_file($file);
                $batch_results[$result['status']]++;
                $batch_results['details'][] = $result;
                
                // Call progress callback for each file
                if ($progress_callback && is_callable($progress_callback)) {
                    $temp_results = array_merge($overall_results, $batch_results);
                    $progress_callback($temp_results);
                }
            }
        } else {
            // For larger batches, use parallel processing
            $promises = array();
            foreach ($batch as $index => $file) {
                $promises[$index] = $this->process_single_file_async($file);
            }
            
            // Wait for all promises to complete
            foreach ($promises as $index => $promise) {
                $result = $promise;
                $batch_results[$result['status']]++;
                $batch_results['details'][] = $result;
            }
        }
        
        return $batch_results;
    }
    
    /**
     * Process a single file with comprehensive error handling.
     *
     * @since 2.0.0
     * @param array $file File information array.
     * @return array Processing result.
     */
    private function process_single_file($file) {
        $local_path = $file['local_path'];
        $remote_path = $file['remote_path'];
        
        try {
            // Enhanced file validation
            if (!file_exists($local_path)) {
                return array(
                    'file' => $remote_path,
                    'status' => 'failed',
                    'reason' => 'Local file not found',
                    'original_url' => $file['original_url'] ?? ''
                );
            }
            
            if (!is_readable($local_path)) {
                return array(
                    'file' => $remote_path,
                    'status' => 'failed',
                    'reason' => 'File not readable',
                    'original_url' => $file['original_url'] ?? ''
                );
            }
            
            $file_size = filesize($local_path);
            if ($file_size === 0) {
                return array(
                    'file' => $remote_path,
                    'status' => 'failed',
                    'reason' => 'File is empty',
                    'original_url' => $file['original_url'] ?? ''
                );
            }
            
            // Check GitHub file size limit (100MB)
            if ($file_size > 100 * 1024 * 1024) {
                return array(
                    'file' => $remote_path,
                    'status' => 'failed',
                    'reason' => 'File too large (>100MB)',
                    'original_url' => $file['original_url'] ?? ''
                );
            }
            
            // Smart comparison to avoid unnecessary uploads
            $comparison = $this->compare_file_content($local_path, $remote_path);
            
            if (!$comparison['needs_upload']) {
                $this->helper->log("File skipped (already exists and identical): {$remote_path}", 'info');
                return array(
                    'file' => $remote_path,
                    'status' => 'skipped',
                    'reason' => $comparison['reason'],
                    'original_url' => $file['original_url'] ?? ''
                );
            }
            
            // Upload file with retry mechanism
            $success = $this->upload_file_with_retry($local_path, $remote_path);
            
            if ($success) {
                $this->helper->log("File uploaded successfully: {$remote_path} (" . $this->format_bytes($file_size) . ")", 'info');
                return array(
                    'file' => $remote_path,
                    'status' => 'success',
                    'file_size' => $file_size,
                    'original_url' => $file['original_url'] ?? ''
                );
            } else {
                $this->helper->log("File upload failed: {$remote_path}", 'error');
                return array(
                    'file' => $remote_path,
                    'status' => 'failed',
                    'reason' => 'Upload failed after retries',
                    'original_url' => $file['original_url'] ?? ''
                );
            }
            
        } catch (Exception $e) {
            $this->helper->log("Exception processing file {$remote_path}: " . $e->getMessage(), 'error');
            return array(
                'file' => $remote_path,
                'status' => 'failed',
                'reason' => 'Exception: ' . $e->getMessage(),
                'original_url' => $file['original_url'] ?? ''
            );
        }
    }
    
    /**
     * Process a single file asynchronously (placeholder for future implementation).
     *
     * @since 2.0.0
     * @param array $file File information array.
     * @return array Processing result.
     */
    private function process_single_file_async($file) {
        // For now, just process synchronously
        // In future, this could use WordPress HTTP API with async capabilities
        return $this->process_single_file($file);
    }
    
    /**
     * Upload file with retry mechanism for better reliability.
     *
     * @since 2.0.0
     * @param string $local_path Local file path.
     * @param string $remote_path Remote file path.
     * @param int $max_retries Maximum number of retries.
     * @return bool Success status.
     */
    private function upload_file_with_retry($local_path, $remote_path, $max_retries = 3) {
        $retry_count = 0;
        
        while ($retry_count < $max_retries) {
            $success = $this->upload_file($local_path, $remote_path);
            
            if ($success) {
                return true;
            }
            
            $retry_count++;
            if ($retry_count < $max_retries) {
                $delay = pow(2, $retry_count); // Exponential backoff
                $this->helper->log("Upload failed, retrying in {$delay}s (attempt {$retry_count}/{$max_retries})", 'warning');
                sleep($delay);
            }
        }
        
        return false;
    }
    
    /**
     * Format bytes into human readable format.
     *
     * @since 2.0.0
     * @param int $bytes Number of bytes.
     * @param int $precision Decimal precision.
     * @return string Formatted string.
     */
    private function format_bytes($bytes, $precision = 2) {
        $units = array('B', 'KB', 'MB', 'GB', 'TB');
        
        for ($i = 0; $bytes > 1024 && $i < count($units) - 1; $i++) {
            $bytes /= 1024;
        }
        
        return round($bytes, $precision) . ' ' . $units[$i];
    }
    
    /**
     * Smart file rewriting system for design files.
     *
     * @since 2.0.0
     * @param array $urls Array of URLs to process.
     * @return array Processed URLs with CDN replacements.
     */
    public function smart_file_rewrite($urls) {
        $processed_urls = array();
        $cdn_urls = get_option('wp_cdn_integration_cdn_urls', array());
        
        $this->helper->log("Starting smart file rewrite for " . count($urls) . " URLs", 'info');
        
        foreach ($urls as $url) {
            $processed_url = $url;
            
            // Check if URL is already in CDN list
            foreach ($cdn_urls as $cdn_item) {
                if (isset($cdn_item['original']) && $cdn_item['original'] === $url) {
                    $processed_url = $cdn_item['cdn'];
                    break;
                }
            }
            
            // Check for Page Builder compatibility
            if (isset($GLOBALS['page_builder_detector'])) {
                $page_builder_detector = $GLOBALS['page_builder_detector'];
                $builder = $page_builder_detector->is_page_builder_url($url);
                
                if ($builder) {
                    $settings = $page_builder_detector->get_page_builder_settings($builder);
                    
                    // Add page builder specific optimizations
                    if ($settings['cache_busting']) {
                        $processed_url = $this->add_cache_busting($processed_url);
                    }
                    
                    if ($settings['webp_support'] && $this->is_image_url($processed_url)) {
                        $processed_url = $this->add_webp_support($processed_url);
                    }
                }
            }
            
            $processed_urls[] = array(
                'original' => $url,
                'processed' => $processed_url,
                'changed' => ($url !== $processed_url)
            );
        }
        
        $changed_count = count(array_filter($processed_urls, function($item) {
            return $item['changed'];
        }));
        
        $this->helper->log("Smart file rewrite completed: {$changed_count} URLs changed", 'info');
        
        return $processed_urls;
    }
    
    /**
     * Add cache busting to URL.
     *
     * @since 2.0.0
     * @param string $url URL.
     * @return string URL with cache busting.
     */
    private function add_cache_busting($url) {
        $version = get_option('wp_cdn_integration_version', '1.0.0');
        $separator = strpos($url, '?') !== false ? '&' : '?';
        return $url . $separator . 'v=' . $version;
    }
    
    /**
     * Add WebP support to image URL.
     *
     * @since 2.0.0
     * @param string $url Image URL.
     * @return string URL with WebP support.
     */
    private function add_webp_support($url) {
        $settings = get_option('wp_cdn_integration_settings', array());
        if (isset($settings['webp_conversion']) && $settings['webp_conversion'] === '1') {
            $extension = pathinfo($url, PATHINFO_EXTENSION);
            if (in_array(strtolower($extension), array('jpg', 'jpeg', 'png', 'gif'))) {
                return str_replace('.' . $extension, '.webp', $url);
            }
        }
        return $url;
    }
    
    /**
     * Check if URL is an image.
     *
     * @since 2.0.0
     * @param string $url URL.
     * @return bool
     */
    private function is_image_url($url) {
        $extension = strtolower(pathinfo($url, PATHINFO_EXTENSION));
        return in_array($extension, array('jpg', 'jpeg', 'png', 'gif', 'webp', 'svg'));
    }
}