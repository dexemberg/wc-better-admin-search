<?php
/**
 * Plugin Name: WooCommerce Better Admin Search
 * Plugin URI: https://dexemberg.com/wc-better-admin-search
 * Description: Tired of WooCommerce admin search missing your products? This plugin fixes the broken search and makes it work the way you expect. Fast. Accurate. Finally.
 * Version: 1.0.0
 * Author: dexemberg
 * Author URI: https://dexemberg.com
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * Requires Plugins: woocommerce
 * WC requires at least: 8.0.0
 * WC tested up to: 10.4.2
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Update URI: false
 * Text Domain: wc-better-admin-search
 * Domain Path: /languages
 * Tags: woocommerce, search, admin, performance, ajax
 */


if (!defined('ABSPATH')) {
    exit;
}

class WC_Better_Admin_Search {
    
    private $settings = null;
    
    public function __construct() {
        // Load plugin textdomain
        add_action('plugins_loaded', array($this, 'load_textdomain'));
        
        // 1. AJAX search
        add_action('wp_ajax_woocommerce_json_search_products_and_variations', array($this, 'ajax_search_products'), 1);
        add_action('wp_ajax_woocommerce_json_search_products', array($this, 'ajax_search_products'), 1);
        add_action('wp_ajax_woocommerce_json_search_downloadable_products_and_variations', array($this, 'ajax_search_downloadable_products'), 1);
        
        // Add early modification to disable WC default search
        add_action('pre_get_posts', array($this, 'modify_admin_query'), 1);
        
        // 2. Modify main SQL query (Main logic here)
        add_filter('posts_clauses', array($this, 'modify_search_clauses'), 99999, 2);
        
        // 3. Disable standard WP search
        add_filter('posts_search', array($this, 'disable_standard_search'), 99999, 2);

        // Settings
        add_action('admin_menu', array($this, 'add_hidden_settings_page'));
        add_action('admin_init', array($this, 'register_settings'));
        add_filter('plugin_action_links_' . plugin_basename(__FILE__), array($this, 'add_settings_link'));
    }

    /**
     * Load plugin textdomain
     */
    public function load_textdomain() {
        load_plugin_textdomain('wc-better-admin-search', false, dirname(plugin_basename(__FILE__)) . '/languages');
    }

    /**
     * Get cached settings
     */
    private function get_settings() {
        if ($this->settings === null) {
            $this->settings = get_option('wc_better_admin_search_settings', array(
                'include_variations' => 'yes',
                'sort_order' => 'id_desc',
                'ajax_results_limit' => 30
            ));
        }
        return $this->settings;
    }

    /**
     * Early modification to unset 's' (to bypass WC default search)
     */
    public function modify_admin_query($query) {
        if (!$this->is_admin_product_search($query)) {
            return;
        }

        // Unset 's' to prevent WC from applying its post__in limitation
        $query->set('s', '');
    }

    /**
     * Disable standard SQL search generation
     */
    public function disable_standard_search($search, $query) {
        if (!$this->is_admin_product_search($query)) {
            return $search;
        }
        return '';
    }

    /**
     * Modify WHERE and ORDERBY
     */
    public function modify_search_clauses($clauses, $query) {
        global $wpdb;
        
        if (!$this->is_admin_product_search($query)) {
            return $clauses;
        }

        // Use $_GET['s'] as fallback
        $search_term = isset($_GET['s']) ? sanitize_text_field($_GET['s']) : $query->get('s');
        $like = '%' . $wpdb->esc_like($search_term) . '%';
        $id = is_numeric($search_term) ? absint($search_term) : 0;

        // Base search for parent products
        $search_conditions = array(
            "{$wpdb->posts}.post_title LIKE %s",
            "{$wpdb->posts}.ID = %d",
            "EXISTS (
                SELECT 1 FROM {$wpdb->postmeta} pm
                WHERE pm.post_id = {$wpdb->posts}.ID
                AND pm.meta_key = '_sku'
                AND pm.meta_value LIKE %s
            )"
        );

        $prepare_params = array($like, $id, $like);

        // Add conditions for variations if enabled
        if ($this->include_variations()) {
            $search_conditions[] = "EXISTS (
                SELECT 1 FROM {$wpdb->posts} var
                WHERE var.post_parent = {$wpdb->posts}.ID
                AND var.post_type = 'product_variation'
                AND var.post_title LIKE %s
            )";
            $prepare_params[] = $like;

            $search_conditions[] = "EXISTS (
                SELECT 1 FROM {$wpdb->posts} var
                INNER JOIN {$wpdb->postmeta} pm ON var.ID = pm.post_id
                WHERE var.post_parent = {$wpdb->posts}.ID
                AND var.post_type = 'product_variation'
                AND pm.meta_key = '_sku'
                AND pm.meta_value LIKE %s
            )";
            $prepare_params[] = $like;

            $search_conditions[] = "EXISTS (
                SELECT 1 FROM {$wpdb->posts} var
                WHERE var.post_parent = {$wpdb->posts}.ID
                AND var.post_type = 'product_variation'
                AND var.ID = %d
            )";
            $prepare_params[] = $id;
        }

        $search_sql = " AND (" . implode(' OR ', $search_conditions) . ")";
        $search_sql = $wpdb->prepare($search_sql, $prepare_params);

        $clauses['where'] .= $search_sql;

        // Apply sorting
        $settings = $this->get_settings();
        switch ($settings['sort_order']) {
            case 'id_asc':
                $clauses['orderby'] = "{$wpdb->posts}.ID ASC";
                break;
            case 'alpha':
                $clauses['orderby'] = "{$wpdb->posts}.post_title ASC";
                break;
            case 'id_desc':
            default:
                $clauses['orderby'] = "{$wpdb->posts}.ID DESC";
                break;
        }

        return $clauses;
    }
    
    /**
     * Check if it's admin product search
     */
    private function is_admin_product_search($query) {
        global $pagenow;

        // Basic checks: admin, main query, products list page
        if (!is_admin() || !$query->is_main_query() || $pagenow !== 'edit.php') {
            return false;
        }

        // Check post type
        $post_type = $query->get('post_type');
        if ($post_type !== 'product' && (!is_array($post_type) || !in_array('product', $post_type))) {
            return false;
        }

        // Check if search term exists
        $s = isset($_GET['s']) ? $_GET['s'] : $query->get('s');
        if (empty($s)) {
            return false;
        }

        return true;
    }

    /* Settings and AJAX */

    public function add_settings_link($links) {
        $settings_link = '<a href="' . admin_url('admin.php?page=wc-better-admin-search-settings') . '">' . 
            __('Settings', 'wc-better-admin-search') . '</a>';
        array_unshift($links, $settings_link);
        return $links;
    }
    
    public function add_hidden_settings_page() {
        add_submenu_page(
            null, 
            __('WC Better Admin Search Settings', 'wc-better-admin-search'),
            __('Search', 'wc-better-admin-search'),
            'manage_woocommerce',
            'wc-better-admin-search-settings',
            array($this, 'render_settings_page')
        );
    }
    
    public function register_settings() {
        register_setting('wc_better_admin_search_settings_group', 'wc_better_admin_search_settings');
    }
    
    public function render_settings_page() {
        if (isset($_POST['submit'])) {
            check_admin_referer('wc_better_admin_search_settings');
            
            $settings = array(
                'include_variations' => isset($_POST['include_variations']) ? 'yes' : 'no',
                'sort_order' => sanitize_text_field($_POST['sort_order']),
                'ajax_results_limit' => absint($_POST['ajax_results_limit'])
            );
            
            update_option('wc_better_admin_search_settings', $settings);
            // Reset cache to force reload on next get_settings() call
            $this->settings = null;
            
            echo '<div class="notice notice-success"><p>' . 
                __('Settings saved!', 'wc-better-admin-search') . '</p></div>';
        }
        
        $settings = $this->get_settings();
        
        ?>
        <div class="wrap">
            <h1><?php _e('WooCommerce Better Admin Search Settings', 'wc-better-admin-search'); ?></h1>
            <form method="post" action="">
                <?php wp_nonce_field('wc_better_admin_search_settings'); ?>
                
                <h2><?php _e('AJAX searches', 'wc-better-admin-search'); ?></h2>
                <p class="description">
                    <?php _e('This setting applies only to AJAX searches, such as on order pages, upsells, cross-sells, and grouped products.', 'wc-better-admin-search'); ?>
                </p>
                
                <table class="form-table">
                    <tr>
                        <th scope="row"><?php _e('Search in variations', 'wc-better-admin-search'); ?></th>
                        <td>
                            <label>
                                <input type="checkbox" name="include_variations" value="yes" 
                                    <?php checked($settings['include_variations'], 'yes'); ?>>
                                <?php _e('Include product variations in search results', 'wc-better-admin-search'); ?>
                            </label>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><?php _e('AJAX Results Limit', 'wc-better-admin-search'); ?></th>
                        <td>
                            <input type="number" name="ajax_results_limit" 
                                value="<?php echo esc_attr($settings['ajax_results_limit']); ?>" 
                                min="0" step="1">
                            <p class="description">
                                <?php _e('Maximum number of results to return in AJAX searches. Set to 0 for no limit (default: 30).', 'wc-better-admin-search'); ?>
                            </p>
                        </td>
                    </tr>
                </table>
                
                <h2><?php _e('Products Page', 'wc-better-admin-search'); ?></h2>
                
                <table class="form-table">
                    <tr>
                        <th scope="row"><?php _e('Sort order', 'wc-better-admin-search'); ?></th>
                        <td>
                            <select name="sort_order">
                                <option value="id_desc" <?php selected($settings['sort_order'], 'id_desc'); ?>>
                                    <?php _e('Newest first (largest ID first)', 'wc-better-admin-search'); ?>
                                </option>
                                <option value="id_asc" <?php selected($settings['sort_order'], 'id_asc'); ?>>
                                    <?php _e('Oldest first (smallest ID first)', 'wc-better-admin-search'); ?>
                                </option>
                                <option value="alpha" <?php selected($settings['sort_order'], 'alpha'); ?>>
                                    <?php _e('Alphabetical (A-Z)', 'wc-better-admin-search'); ?>
                                </option>
                            </select>
                        </td>
                    </tr>
                </table>
                
                <?php submit_button(); ?>
            </form>
        </div>
        <?php
    }

    private function include_variations() {
        $settings = $this->get_settings();
        return $settings['include_variations'] === 'yes';
    }

    /**
     * Base AJAX search logic
     * 
     * @param string $additional_where Additional WHERE conditions for SQL query
     */
    private function ajax_search_base($additional_where = '') {
        global $wpdb;
        
        check_ajax_referer('search-products', 'security');
        
        $term = isset($_GET['term']) ? sanitize_text_field($_GET['term']) : '';
        if (empty($term)) {
            wp_die();
        }
        
        $like = '%' . $wpdb->esc_like($term) . '%';
        
        $post_types = array('product');
        if ($this->include_variations()) {
            $post_types[] = 'product_variation';
        }
        
        // Fix SQL injection: properly prepare post types
        $placeholders = implode(',', array_fill(0, count($post_types), '%s'));
        
        $settings = $this->get_settings();
        $limit = (int)$settings['ajax_results_limit'];
        $limit_sql = $limit > 0 ? $wpdb->prepare('LIMIT %d', $limit) : '';
        
        // Build WHERE clause
        $where_parts = array("p.post_type IN ($placeholders)", "p.post_status = 'publish'");
        if (!empty($additional_where)) {
            $where_parts[] = $additional_where;
        }
        $where_clause = implode(' AND ', $where_parts);
        
        $sql = "SELECT DISTINCT p.ID, p.post_title, p.post_type, p.post_parent 
                FROM {$wpdb->posts} p
                LEFT JOIN {$wpdb->postmeta} pm ON p.ID = pm.post_id AND pm.meta_key = '_sku'
                WHERE {$where_clause}
                AND (
                    p.post_title LIKE %s
                    OR pm.meta_value LIKE %s
                    OR p.ID = %d
                )
                {$limit_sql}";
        
        // Prepare parameters
        $prepare_params = array_merge(
            $post_types,
            array($like, $like, is_numeric($term) ? absint($term) : 0)
        );
        
        $sql = $wpdb->prepare($sql, $prepare_params);
        $products = $wpdb->get_results($sql);
        
        // Check for database errors
        if ($wpdb->last_error) {
            wp_send_json_error(array('message' => __('Database error occurred', 'wc-better-admin-search')));
            return;
        }
        
        $found_products = array();

        foreach ($products as $product) {
            $title = rawurldecode($product->post_title);

            if ($product->post_type === 'product_variation' && $product->post_parent) {
                $parent = get_post($product->post_parent);

                if ($parent) {
                    $parent_title = rawurldecode($parent->post_title);
                    $child_title  = $title;

                    if (stripos($child_title, $parent_title) === 0) {
                        $title = $child_title;
                    } else {
                        $title = $parent_title . ' - ' . $child_title;
                    }
                }
            }

            $found_products[$product->ID] = sprintf('%s (#%d)', $title, $product->ID);
        }
        
        wp_send_json($found_products);
    }

    /**
     * AJAX search for products
     */
    public function ajax_search_products() {
        $this->ajax_search_base();
    }

    /**
     * AJAX search for downloadable products (for order download permissions)
     */
    public function ajax_search_downloadable_products() {
        global $wpdb;
        
        // Additional WHERE condition for downloadable products only
        $additional_where = "EXISTS (
            SELECT 1 FROM {$wpdb->postmeta} pm_dl
            WHERE pm_dl.post_id = p.ID
            AND pm_dl.meta_key = '_downloadable'
            AND pm_dl.meta_value = 'yes'
        )";
        
        $this->ajax_search_base($additional_where);
    }
}

/**
 * Declare compatibility with WooCommerce features
 */
add_action('before_woocommerce_init', function() {
    if (class_exists(\Automattic\WooCommerce\Utilities\FeaturesUtil::class)) {
        \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility(
            'custom_order_tables',
            __FILE__,
            true
        );
        
        \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility(
            'orders_cache',
            __FILE__,
            true
        );
    }
});

add_action('plugins_loaded', function() {
    if (class_exists('WooCommerce')) {
        new WC_Better_Admin_Search();
    } else {
        add_action('admin_notices', function() {
            echo '<div class="error"><p>' . 
            __('WooCommerce Better Admin Search requires WooCommerce.', 'wc-better-admin-search') . 
            '</p></div>';
        });
    }
});