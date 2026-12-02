<?php
/**
 * Image proxy
 *
 * Same-origin image proxy for the Home Listing PDF export. Listing photos are
 * served by the Legacy parent site without CORS headers, which would taint the
 * export canvas.
 *
 * @package ListingsAPI
 */

namespace ListingsAPI;

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

class ImageProxy {

    private static $instance = null;

    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        $this->init_hooks();
    }

    private function init_hooks() {
        add_action('rest_api_init', array($this, 'register_route'));
    }

    /**
     * Hosts whose images the export proxy is allowed to fetch.
     *
     * @return string[]
     */
    public static function allowed_hosts() {
        $hosts = array('www.legacymhc.com', 'legacymhc.com');
        $home  = wp_parse_url(home_url(), PHP_URL_HOST);
        if ($home) {
            $hosts[] = strtolower($home);
        }
        return apply_filters('brm_api_listings_image_proxy_hosts', array_values(array_unique($hosts)));
    }

    /**
     * GET /wp-json/listings-api/v1/image-proxy?url=https://www.legacymhc.com/app/uploads/...
     *
     * Re-serves a listing photo from this site's own origin so the PDF export canvas
     * is not tainted. Restricted to https URLs on allow-listed hosts that actually
     * return an image.
     */
    public function register_route() {
        register_rest_route('listings-api/v1', '/image-proxy', array(
            'methods'             => \WP_REST_Server::READABLE,
            'callback'            => array($this, 'handle_request'),
            'permission_callback' => '__return_true', // public images only; host allow-list enforced in the callback
            'args'                => array(
                'url' => array(
                    'required'          => true,
                    'type'              => 'string',
                    'sanitize_callback' => 'esc_url_raw',
                ),
            ),
        ));
    }

    public function handle_request(\WP_REST_Request $request) {
        $url   = (string) $request->get_param('url');
        $parts = wp_parse_url($url);
        $host  = isset($parts['host']) ? strtolower($parts['host']) : '';
        $path  = isset($parts['path']) ? $parts['path'] : '';

        if (empty($parts['scheme']) || $parts['scheme'] !== 'https' || !in_array($host, self::allowed_hosts(), true)) {
            return new \WP_Error('forbidden_host', 'Image host not allowed.', array('status' => 403));
        }
        if (!preg_match('/\.(jpe?g|png|gif|webp)$/i', $path)) {
            return new \WP_Error('not_image', 'Only image files can be proxied.', array('status' => 400));
        }

        $response = wp_safe_remote_get($url, array(
            'timeout'             => 15,
            'redirection'         => 2,
            'limit_response_size' => 12 * MB_IN_BYTES,
        ));
        if (is_wp_error($response) || (int) wp_remote_retrieve_response_code($response) !== 200) {
            return new \WP_Error('fetch_failed', 'Image could not be fetched.', array('status' => 502));
        }

        $type = wp_remote_retrieve_header($response, 'content-type');
        if (!is_string($type) || strpos($type, 'image/') !== 0) {
            return new \WP_Error('not_image', 'Upstream did not return an image.', array('status' => 502));
        }

        $body = wp_remote_retrieve_body($response);
        nocache_headers();
        header('Content-Type: ' . $type);
        header('Content-Length: ' . strlen($body));
        header('Cache-Control: public, max-age=86400');
        header('Access-Control-Allow-Origin: *');
        header('X-Content-Type-Options: nosniff');
        echo $body; // phpcs:ignore WordPress.Security.EscapeOutput -- binary image body
        exit;
    }
}

ImageProxy::get_instance();
