<?php
/**
 * Admin Settings Page
 *
 * Handles WordPress admin interface and settings
 */

class CS_Admin {

    public function __construct() {
        add_action('admin_menu', array($this, 'add_admin_menu'));
        add_action('admin_init', array($this, 'register_settings'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_assets'));
    }

    /**
     * Add admin menu
     */
    public function add_admin_menu() {
        add_menu_page(
            'Cyberpunk Sudoku',
            'Cyberpunk Sudoku',
            'manage_options',
            'cyberpunk-sudoku',
            array($this, 'render_settings_page'),
            'dashicons-grid-view',
            30
        );

        add_submenu_page(
            'cyberpunk-sudoku',
            'Settings',
            'Settings',
            'manage_options',
            'cyberpunk-sudoku',
            array($this, 'render_settings_page')
        );

        add_submenu_page(
            'cyberpunk-sudoku',
            'Leaderboard',
            'Leaderboard',
            'manage_options',
            'cyberpunk-sudoku-leaderboard',
            array($this, 'render_leaderboard_page')
        );
    }

    /**
     * Register settings
     */
    public function register_settings() {
        // General Settings
        register_setting('cs_settings_group', 'cs_default_difficulty');
        register_setting('cs_settings_group', 'cs_strikes_enabled');
        register_setting('cs_settings_group', 'cs_strike_limit');
        register_setting('cs_settings_group', 'cs_hint_limit');
        register_setting('cs_settings_group', 'cs_scoreboard_limit');
        register_setting('cs_settings_group', 'cs_accent_color');
        register_setting('cs_settings_group', 'cs_theme_variant');
        register_setting('cs_settings_group', 'cs_sound_enabled');
        register_setting('cs_settings_group', 'cs_achievements_enabled');
        register_setting('cs_settings_group', 'cs_daily_puzzle_enabled');

        // Game Settings Section
        add_settings_section(
            'cs_game_settings',
            'Game Settings',
            array($this, 'game_settings_callback'),
            'cyberpunk-sudoku'
        );

        add_settings_field(
            'cs_default_difficulty',
            'Default Difficulty',
            array($this, 'difficulty_field_callback'),
            'cyberpunk-sudoku',
            'cs_game_settings'
        );

        add_settings_field(
            'cs_strikes_enabled',
            'Enable 3-Strikes Mode',
            array($this, 'strikes_enabled_callback'),
            'cyberpunk-sudoku',
            'cs_game_settings'
        );

        add_settings_field(
            'cs_strike_limit',
            'Number of Strikes',
            array($this, 'strike_limit_callback'),
            'cyberpunk-sudoku',
            'cs_game_settings'
        );

        add_settings_field(
            'cs_hint_limit',
            'Hint Limit Per Game',
            array($this, 'hint_limit_callback'),
            'cyberpunk-sudoku',
            'cs_game_settings'
        );

        // Scoreboard Settings Section
        add_settings_section(
            'cs_scoreboard_settings',
            'Scoreboard Settings',
            array($this, 'scoreboard_settings_callback'),
            'cyberpunk-sudoku'
        );

        add_settings_field(
            'cs_scoreboard_limit',
            'Leaderboard Size',
            array($this, 'scoreboard_limit_callback'),
            'cyberpunk-sudoku',
            'cs_scoreboard_settings'
        );

        // Theme Settings Section
        add_settings_section(
            'cs_theme_settings',
            'Theme Settings',
            array($this, 'theme_settings_callback'),
            'cyberpunk-sudoku'
        );

        add_settings_field(
            'cs_accent_color',
            'Accent Color',
            array($this, 'accent_color_callback'),
            'cyberpunk-sudoku',
            'cs_theme_settings'
        );

        add_settings_field(
            'cs_theme_variant',
            'Theme Variant',
            array($this, 'theme_variant_callback'),
            'cyberpunk-sudoku',
            'cs_theme_settings'
        );

        // Features Section
        add_settings_section(
            'cs_features_settings',
            'Features',
            array($this, 'features_settings_callback'),
            'cyberpunk-sudoku'
        );

        add_settings_field(
            'cs_sound_enabled',
            'Enable Sound Effects',
            array($this, 'sound_enabled_callback'),
            'cyberpunk-sudoku',
            'cs_features_settings'
        );

        add_settings_field(
            'cs_achievements_enabled',
            'Enable Achievements',
            array($this, 'achievements_enabled_callback'),
            'cyberpunk-sudoku',
            'cs_features_settings'
        );

        add_settings_field(
            'cs_daily_puzzle_enabled',
            'Enable Daily Puzzle',
            array($this, 'daily_puzzle_enabled_callback'),
            'cyberpunk-sudoku',
            'cs_features_settings'
        );
    }

    /**
     * Enqueue admin assets
     */
    public function enqueue_admin_assets($hook) {
        if (strpos($hook, 'cyberpunk-sudoku') === false) {
            return;
        }

        wp_enqueue_style('wp-color-picker');
        wp_enqueue_script('wp-color-picker');

        wp_add_inline_script('wp-color-picker', '
            jQuery(document).ready(function($) {
                $(".cs-color-picker").wpColorPicker();
            });
        ');
    }

    /**
     * Render settings page
     */
    public function render_settings_page() {
        ?>
        <div class="wrap">
            <h1>Cyberpunk Sudoku Settings</h1>

            <?php if (isset($_GET['reset_leaderboard']) && $_GET['reset_leaderboard'] == 'success') : ?>
                <div class="notice notice-success is-dismissible">
                    <p>Leaderboard has been reset successfully.</p>
                </div>
            <?php endif; ?>

            <form method="post" action="options.php">
                <?php
                settings_fields('cs_settings_group');
                do_settings_sections('cyberpunk-sudoku');
                submit_button();
                ?>
            </form>

            <hr>

            <h2>Shortcodes</h2>
            <p>Use these shortcodes to display the game on your site:</p>
            <ul>
                <li><code>[cyberpunk_sudoku]</code> - Display the game</li>
                <li><code>[cyberpunk_sudoku difficulty="hard"]</code> - Display game with specific difficulty</li>
                <li><code>[cyberpunk_sudoku_scoreboard]</code> - Display leaderboard</li>
                <li><code>[cyberpunk_sudoku_scoreboard limit="10" difficulty="expert"]</code> - Display filtered leaderboard</li>
            </ul>

            <hr>

            <h2>Reset Leaderboard</h2>
            <p>This will permanently delete all scores from the leaderboard.</p>
            <form method="post" action="<?php echo admin_url('admin-post.php'); ?>" onsubmit="return confirm('Are you sure you want to reset the leaderboard? This cannot be undone.');">
                <input type="hidden" name="action" value="cs_reset_leaderboard">
                <?php wp_nonce_field('cs_reset_leaderboard'); ?>
                <button type="submit" class="button button-secondary">Reset Leaderboard</button>
            </form>
        </div>
        <?php
    }

    /**
     * Render leaderboard page
     */
    public function render_leaderboard_page() {
        $scores = CS_Scoreboard::get_top_scores(50);
        ?>
        <div class="wrap">
            <h1>Leaderboard</h1>

            <table class="wp-list-table widefat fixed striped">
                <thead>
                    <tr>
                        <th>Rank</th>
                        <th>Initials</th>
                        <th>Score</th>
                        <th>Difficulty</th>
                        <th>Time</th>
                        <th>Mistakes</th>
                        <th>Hints</th>
                        <th>Date</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($scores)) : ?>
                        <tr>
                            <td colspan="8">No scores yet.</td>
                        </tr>
                    <?php else : ?>
                        <?php foreach ($scores as $index => $score) : ?>
                            <tr>
                                <td><?php echo $index + 1; ?></td>
                                <td><strong><?php echo esc_html($score['initials']); ?></strong></td>
                                <td><?php echo number_format($score['score']); ?></td>
                                <td>
                                    <span class="cs-difficulty-badge cs-<?php echo esc_attr($score['difficulty']); ?>">
                                        <?php echo ucfirst($score['difficulty']); ?>
                                    </span>
                                </td>
                                <td><?php echo gmdate('i:s', $score['time_seconds']); ?></td>
                                <td><?php echo $score['mistakes']; ?></td>
                                <td><?php echo $score['hints_used']; ?></td>
                                <td><?php echo date('Y-m-d H:i', strtotime($score['completed_at'])); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <style>
            .cs-difficulty-badge {
                padding: 3px 8px;
                border-radius: 3px;
                color: #fff;
                font-size: 11px;
                font-weight: bold;
                text-transform: uppercase;
            }
            .cs-easy { background: #4caf50; }
            .cs-medium { background: #ff9800; }
            .cs-hard { background: #f44336; }
            .cs-expert { background: #9c27b0; }
        </style>
        <?php
    }

    // Settings callbacks
    public function game_settings_callback() {
        echo '<p>Configure game behavior and difficulty settings.</p>';
    }

    public function scoreboard_settings_callback() {
        echo '<p>Configure leaderboard display options.</p>';
    }

    public function theme_settings_callback() {
        echo '<p>Customize the cyberpunk visual theme.</p>';
    }

    public function features_settings_callback() {
        echo '<p>Enable or disable optional features.</p>';
    }

    public function difficulty_field_callback() {
        $value = get_option('cs_default_difficulty', 'medium');
        ?>
        <select name="cs_default_difficulty">
            <option value="easy" <?php selected($value, 'easy'); ?>>Easy</option>
            <option value="medium" <?php selected($value, 'medium'); ?>>Medium</option>
            <option value="hard" <?php selected($value, 'hard'); ?>>Hard</option>
            <option value="expert" <?php selected($value, 'expert'); ?>>Expert</option>
        </select>
        <?php
    }

    public function strikes_enabled_callback() {
        $value = get_option('cs_strikes_enabled', '1');
        ?>
        <label>
            <input type="checkbox" name="cs_strikes_enabled" value="1" <?php checked($value, '1'); ?>>
            Enable "3 strikes and you're out" mode
        </label>
        <?php
    }

    public function strike_limit_callback() {
        $value = get_option('cs_strike_limit', '3');
        ?>
        <input type="number" name="cs_strike_limit" value="<?php echo esc_attr($value); ?>" min="1" max="9">
        <p class="description">Number of mistakes allowed before game over</p>
        <?php
    }

    public function hint_limit_callback() {
        $value = get_option('cs_hint_limit', '3');
        ?>
        <input type="number" name="cs_hint_limit" value="<?php echo esc_attr($value); ?>" min="0" max="20">
        <p class="description">Maximum hints per game (0 = unlimited)</p>
        <?php
    }

    public function scoreboard_limit_callback() {
        $value = get_option('cs_scoreboard_limit', '20');
        ?>
        <input type="number" name="cs_scoreboard_limit" value="<?php echo esc_attr($value); ?>" min="5" max="100">
        <p class="description">Number of top scores to display</p>
        <?php
    }

    public function accent_color_callback() {
        $value = get_option('cs_accent_color', '#00ff9f');
        ?>
        <input type="text" name="cs_accent_color" value="<?php echo esc_attr($value); ?>" class="cs-color-picker">
        <?php
    }

    public function theme_variant_callback() {
        $value = get_option('cs_theme_variant', 'dark');
        ?>
        <select name="cs_theme_variant">
            <option value="dark" <?php selected($value, 'dark'); ?>>Dark (Default)</option>
            <option value="light" <?php selected($value, 'light'); ?>>Light</option>
            <option value="neon" <?php selected($value, 'neon'); ?>>Neon Intense</option>
        </select>
        <?php
    }

    public function sound_enabled_callback() {
        $value = get_option('cs_sound_enabled', '1');
        ?>
        <label>
            <input type="checkbox" name="cs_sound_enabled" value="1" <?php checked($value, '1'); ?>>
            Enable sound effect hooks (requires custom sound implementation)
        </label>
        <?php
    }

    public function achievements_enabled_callback() {
        $value = get_option('cs_achievements_enabled', '1');
        ?>
        <label>
            <input type="checkbox" name="cs_achievements_enabled" value="1" <?php checked($value, '1'); ?>>
            Enable achievements system
        </label>
        <?php
    }

    public function daily_puzzle_enabled_callback() {
        $value = get_option('cs_daily_puzzle_enabled', '0');
        ?>
        <label>
            <input type="checkbox" name="cs_daily_puzzle_enabled" value="1" <?php checked($value, '1'); ?>>
            Enable daily puzzle mode
        </label>
        <?php
    }
}

// Handle leaderboard reset
add_action('admin_post_cs_reset_leaderboard', function() {
    check_admin_referer('cs_reset_leaderboard');

    if (!current_user_can('manage_options')) {
        wp_die('Unauthorized');
    }

    CS_Scoreboard::reset_leaderboard();

    wp_redirect(admin_url('admin.php?page=cyberpunk-sudoku&reset_leaderboard=success'));
    exit;
});
