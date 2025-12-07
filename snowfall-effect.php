<?php
/**
 * Plugin Name: Snowfall Effect
 * Plugin URI: https://yourwebsite.com
 * Description: Thêm hiệu ứng tuyết rơi đẹp mắt cho website WordPress của bạn với tương tác và tích tụ
 * Version: 1.1.0
 * Author: Your Name
 * Author URI: https://yourwebsite.com
 * License: MIT
 * Text Domain: snowfall-effect
 */

// Ngăn truy cập trực tiếp
if (!defined('ABSPATH')) {
    exit;
}

// Define plugin constants
define('SNOWFALL_VERSION', '1.1.0');
define('SNOWFALL_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('SNOWFALL_PLUGIN_URL', plugin_dir_url(__FILE__));

class SnowfallEffect {
    
    private static $instance = null;
    
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    private function __construct() {
        // Hooks
        add_action('wp_enqueue_scripts', array($this, 'enqueue_scripts'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_scripts'));
        add_action('wp_footer', array($this, 'add_snowfall_html'));
        add_action('admin_menu', array($this, 'add_admin_menu'));
        add_action('admin_init', array($this, 'register_settings'));
    }
    
    /**
     * Enqueue scripts và styles
     */
    public function enqueue_scripts() {
        // Kiểm tra nếu hiệu ứng được bật
        if (!get_option('snowfall_enabled', true)) {
            return;
        }
        
        // Enqueue CSS
        wp_enqueue_style(
            'snowfall-effect',
            SNOWFALL_PLUGIN_URL . 'assets/css/snowfall.css',
            array(),
            SNOWFALL_VERSION
        );
        
        // Enqueue JavaScript
        wp_enqueue_script(
            'snowfall-effect',
            SNOWFALL_PLUGIN_URL . 'assets/js/snowfall.js',
            array(),
            SNOWFALL_VERSION,
            true
        );
        
        // Pass settings to JavaScript
        wp_localize_script('snowfall-effect', 'snowfallSettings', array(
            'color' => get_option('snowfall_color', '#dee4fd'),
            'snowflakeCount' => intval(get_option('snowfall_count', 150)),
            'radius' => array(
                floatval(get_option('snowfall_radius_min', 0.5)),
                floatval(get_option('snowfall_radius_max', 3.0))
            ),
            'speed' => array(
                floatval(get_option('snowfall_speed_min', 1.0)),
                floatval(get_option('snowfall_speed_max', 3.0))
            ),
            'wind' => array(
                floatval(get_option('snowfall_wind_min', -0.5)),
                floatval(get_option('snowfall_wind_max', 2.0))
            ),
            'enable3D' => get_option('snowfall_3d_rotation', false),
            'enableInteraction' => get_option('snowfall_interaction', true),
            'enableAccumulation' => get_option('snowfall_accumulation', true)
        ));
    }
    
    /**
     * Enqueue admin scripts
     */
    public function enqueue_admin_scripts($hook) {
        // Chỉ load trên trang settings của plugin
        if ($hook !== 'settings_page_snowfall-effect') {
            return;
        }
        
        // Enqueue WordPress color picker
        wp_enqueue_style('wp-color-picker');
        wp_enqueue_script('wp-color-picker');
        
        // Enqueue snowfall CSS & JS cho preview
        wp_enqueue_style(
            'snowfall-effect',
            SNOWFALL_PLUGIN_URL . 'assets/css/snowfall.css',
            array(),
            SNOWFALL_VERSION
        );
        
        wp_enqueue_script(
            'snowfall-effect',
            SNOWFALL_PLUGIN_URL . 'assets/js/snowfall.js',
            array(),
            SNOWFALL_VERSION,
            true
        );
        
        // Enqueue custom admin script
        wp_enqueue_script(
            'snowfall-admin',
            SNOWFALL_PLUGIN_URL . 'assets/js/admin.js',
            array('wp-color-picker', 'snowfall-effect'),
            SNOWFALL_VERSION,
            true
        );
        
        // Admin CSS
        wp_enqueue_style(
            'snowfall-admin',
            SNOWFALL_PLUGIN_URL . 'assets/css/admin.css',
            array(),
            SNOWFALL_VERSION
        );
    }
    
    /**
     * Thêm HTML canvas vào footer
     */
    public function add_snowfall_html() {
        if (!get_option('snowfall_enabled', true)) {
            return;
        }
        
        echo '<canvas id="snowfall-canvas"></canvas>';
    }
    
    /**
     * Thêm menu admin
     */
    public function add_admin_menu() {
        add_options_page(
            'Snowfall Effect Settings',
            'Snowfall Effect',
            'manage_options',
            'snowfall-effect',
            array($this, 'settings_page')
        );
    }
    
    /**
     * Đăng ký settings
     */
    public function register_settings() {
        register_setting('snowfall_settings', 'snowfall_enabled');
        register_setting('snowfall_settings', 'snowfall_color');
        register_setting('snowfall_settings', 'snowfall_count');
        register_setting('snowfall_settings', 'snowfall_radius_min');
        register_setting('snowfall_settings', 'snowfall_radius_max');
        register_setting('snowfall_settings', 'snowfall_speed_min');
        register_setting('snowfall_settings', 'snowfall_speed_max');
        register_setting('snowfall_settings', 'snowfall_wind_min');
        register_setting('snowfall_settings', 'snowfall_wind_max');
        register_setting('snowfall_settings', 'snowfall_3d_rotation');
        register_setting('snowfall_settings', 'snowfall_interaction');
        register_setting('snowfall_settings', 'snowfall_accumulation');
    }
    
    /**
     * Trang settings
     */
    public function settings_page() {
        ?>
        <div class="wrap snowfall-admin-wrap">
            <h1><?php echo esc_html(get_admin_page_title()); ?></h1>
            
            <div class="snowfall-admin-container">
                <div class="snowfall-settings-panel">
                    <form method="post" action="options.php" id="snowfall-settings-form">
                        <?php
                        settings_fields('snowfall_settings');
                        do_settings_sections('snowfall_settings');
                        ?>
                        
                        <table class="form-table">
                            <tr>
                                <th scope="row">
                                    <label for="snowfall_enabled">Bật hiệu ứng tuyết rơi</label>
                                </th>
                                <td>
                                    <input type="checkbox" id="snowfall_enabled" name="snowfall_enabled" value="1" <?php checked(1, get_option('snowfall_enabled', true)); ?> class="snowfall-preview-trigger" />
                                </td>
                            </tr>
                            
                            <tr>
                                <th scope="row">
                                    <label for="snowfall_color">Màu sắc</label>
                                </th>
                                <td>
                                    <input type="text" id="snowfall_color" name="snowfall_color" value="<?php echo esc_attr(get_option('snowfall_color', '#dee4fd')); ?>" class="snowfall-color-picker snowfall-preview-trigger" />
                                    <p class="description">Chọn màu cho bông tuyết</p>
                                </td>
                            </tr>
                            
                            <tr>
                                <th scope="row">
                                    <label for="snowfall_count">Số lượng bông tuyết</label>
                                </th>
                                <td>
                                    <input type="number" id="snowfall_count" name="snowfall_count" value="<?php echo esc_attr(get_option('snowfall_count', 150)); ?>" min="10" max="500" class="snowfall-preview-trigger" />
                                    <input type="range" id="snowfall_count_range" min="10" max="500" value="<?php echo esc_attr(get_option('snowfall_count', 150)); ?>" class="snowfall-range" />
                                    <p class="description">Từ 10 đến 500</p>
                                </td>
                            </tr>
                            
                            <tr>
                                <th scope="row">Kích thước bông tuyết (Radius)</th>
                                <td>
                                    <label>Min: <input type="number" name="snowfall_radius_min" value="<?php echo esc_attr(get_option('snowfall_radius_min', 0.5)); ?>" step="0.1" min="0.1" max="10" style="width: 80px;" class="snowfall-preview-trigger" /></label>
                                    <label style="margin-left: 10px;">Max: <input type="number" name="snowfall_radius_max" value="<?php echo esc_attr(get_option('snowfall_radius_max', 3.0)); ?>" step="0.1" min="0.1" max="10" style="width: 80px;" class="snowfall-preview-trigger" /></label>
                                    <p class="description">Đơn vị: pixels</p>
                                </td>
                            </tr>
                            
                            <tr>
                                <th scope="row">Tốc độ rơi (Speed)</th>
                                <td>
                                    <label>Min: <input type="number" name="snowfall_speed_min" value="<?php echo esc_attr(get_option('snowfall_speed_min', 1.0)); ?>" step="0.1" min="0.1" max="10" style="width: 80px;" class="snowfall-preview-trigger" /></label>
                                    <label style="margin-left: 10px;">Max: <input type="number" name="snowfall_speed_max" value="<?php echo esc_attr(get_option('snowfall_speed_max', 3.0)); ?>" step="0.1" min="0.1" max="10" style="width: 80px;" class="snowfall-preview-trigger" /></label>
                                    <p class="description">Pixels per frame</p>
                                </td>
                            </tr>
                            
                            <tr>
                                <th scope="row">Gió (Wind)</th>
                                <td>
                                    <label>Min: <input type="number" name="snowfall_wind_min" value="<?php echo esc_attr(get_option('snowfall_wind_min', -0.5)); ?>" step="0.1" min="-5" max="5" style="width: 80px;" class="snowfall-preview-trigger" /></label>
                                    <label style="margin-left: 10px;">Max: <input type="number" name="snowfall_wind_max" value="<?php echo esc_attr(get_option('snowfall_wind_max', 2.0)); ?>" step="0.1" min="-5" max="5" style="width: 80px;" class="snowfall-preview-trigger" /></label>
                                    <p class="description">Giá trị âm = gió thổi sang trái</p>
                                </td>
                            </tr>
                            
                            <tr>
                                <th scope="row">
                                    <label for="snowfall_3d_rotation">Bật xoay 3D</label>
                                </th>
                                <td>
                                    <input type="checkbox" id="snowfall_3d_rotation" name="snowfall_3d_rotation" value="1" <?php checked(1, get_option('snowfall_3d_rotation', false)); ?> class="snowfall-preview-trigger" />
                                    <p class="description">Hiệu ứng xoay 3D như lá rơi</p>
                                </td>
                            </tr>
                            
                            <tr>
                                <th scope="row">
                                    <label for="snowfall_interaction">Hiệu ứng tương tác</label>
                                </th>
                                <td>
                                    <input type="checkbox" id="snowfall_interaction" name="snowfall_interaction" value="1" <?php checked(1, get_option('snowfall_interaction', true)); ?> class="snowfall-preview-trigger" />
                                    <p class="description">Bông tuyết nổ khi click chuột</p>
                                </td>
                            </tr>
                            
                            <tr>
                                <th scope="row">
                                    <label for="snowfall_accumulation">Tích tụ ở đáy trang</label>
                                </th>
                                <td>
                                    <input type="checkbox" id="snowfall_accumulation" name="snowfall_accumulation" value="1" <?php checked(1, get_option('snowfall_accumulation', true)); ?> class="snowfall-preview-trigger" />
                                    <p class="description">Bông tuyết tích tụ ở cuối trang</p>
                                </td>
                            </tr>
                        </table>
                        
                        <?php submit_button(); ?>
                    </form>
                </div>
                
                <div class="snowfall-preview-panel">
                    <div class="preview-header">
                        <h2>🎨 Live Preview</h2>
                        <p>Thay đổi cài đặt để xem hiệu ứng ngay lập tức</p>
                    </div>
                    <div class="preview-container">
                        <canvas id="snowfall-preview-canvas"></canvas>
                        <div class="preview-ground"></div>
                    </div>
                </div>
            </div>
        </div>
        <?php
    }
}

// Initialize plugin
SnowfallEffect::get_instance();