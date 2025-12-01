<?php
/**
 * Plugin Name: Cyberpunk Sudoku
 * Plugin URI: https://github.com/omnialive/cyberpunk-sudoku
 * Description: A cyberpunk-styled Sudoku game with arcade scoring, leaderboards, and modern gameplay features
 * Version: 1.0.0
 * Author: OmniAlive
 * Author URI: https://github.com/omnialive
 * License: GPL-2.0+
 * License URI: http://www.gnu.org/licenses/gpl-2.0.txt
 * Text Domain: cyberpunk-sudoku
 */

// If this file is called directly, abort.
if (!defined('WPINC')) {
    die;
}

// Plugin constants
define('CS_VERSION', '1.0.0');
define('CS_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('CS_PLUGIN_URL', plugin_dir_url(__FILE__));
define('CS_PLUGIN_BASENAME', plugin_basename(__FILE__));

// Include required files
require_once CS_PLUGIN_DIR . 'includes/class-cs-activator.php';
require_once CS_PLUGIN_DIR . 'includes/class-cs-admin.php';
require_once CS_PLUGIN_DIR . 'includes/class-cs-rest.php';
require_once CS_PLUGIN_DIR . 'includes/class-cs-sudoku-generator.php';
require_once CS_PLUGIN_DIR . 'includes/class-cs-scoreboard.php';

/**
 * Activation hook
 */
function activate_cyberpunk_sudoku() {
    CS_Activator::activate();
}
register_activation_hook(__FILE__, 'activate_cyberpunk_sudoku');

/**
 * Deactivation hook
 */
function deactivate_cyberpunk_sudoku() {
    // Cleanup if needed
}
register_deactivation_hook(__FILE__, 'deactivate_cyberpunk_sudoku');

/**
 * Initialize the plugin
 */
function run_cyberpunk_sudoku() {
    // Initialize admin
    if (is_admin()) {
        $admin = new CS_Admin();
    }

    // Initialize REST API
    $rest = new CS_REST();

    // Register shortcodes
    add_shortcode('cyberpunk_sudoku', 'cs_render_game_shortcode');
    add_shortcode('cyberpunk_sudoku_scoreboard', 'cs_render_scoreboard_shortcode');

    // Enqueue scripts and styles
    add_action('wp_enqueue_scripts', 'cs_enqueue_assets');
}
add_action('plugins_loaded', 'run_cyberpunk_sudoku');

/**
 * Enqueue front-end assets
 */
function cs_enqueue_assets() {
    // Enqueue styles
    wp_enqueue_style(
        'cs-style',
        CS_PLUGIN_URL . 'public/css/cs-style.css',
        array(),
        CS_VERSION
    );

    // Enqueue Google Fonts for cyberpunk aesthetic
    wp_enqueue_style(
        'cs-fonts',
        'https://fonts.googleapis.com/css2?family=Orbitron:wght@400;700;900&family=Rajdhani:wght@300;400;600;700&display=swap',
        array(),
        null
    );

    // Enqueue scripts
    wp_enqueue_script(
        'cs-sudoku',
        CS_PLUGIN_URL . 'public/js/cs-sudoku.js',
        array('jquery'),
        CS_VERSION,
        true
    );

    // Localize script with AJAX URL and nonce
    wp_localize_script('cs-sudoku', 'csSudoku', array(
        'ajaxUrl' => admin_url('admin-ajax.php'),
        'restUrl' => rest_url('cyberpunk-sudoku/v1/'),
        'nonce' => wp_create_nonce('cs_nonce'),
        'settings' => array(
            'defaultDifficulty' => get_option('cs_default_difficulty', 'medium'),
            'strikesEnabled' => get_option('cs_strikes_enabled', '1'),
            'strikeLimit' => get_option('cs_strike_limit', '3'),
            'hintLimit' => get_option('cs_hint_limit', '3'),
            'accentColor' => get_option('cs_accent_color', '#00ff9f')
        )
    ));
}

/**
 * Render game shortcode
 */
function cs_render_game_shortcode($atts) {
    $atts = shortcode_atts(array(
        'difficulty' => get_option('cs_default_difficulty', 'medium'),
        'strikes' => get_option('cs_strikes_enabled', '1'),
        'show_scoreboard' => '1'
    ), $atts);

    ob_start();
    include CS_PLUGIN_DIR . 'templates/game.php';
    return ob_get_clean();
}

/**
 * Render scoreboard shortcode
 */
function cs_render_scoreboard_shortcode($atts) {
    $atts = shortcode_atts(array(
        'limit' => get_option('cs_scoreboard_limit', '20'),
        'difficulty' => 'all'
    ), $atts);

    ob_start();
    include CS_PLUGIN_DIR . 'templates/scoreboard.php';
    return ob_get_clean();
}
