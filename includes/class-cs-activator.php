<?php
/**
 * Plugin Activation Handler
 *
 * Sets up database tables and default options on plugin activation
 */

class CS_Activator {

    /**
     * Activate the plugin
     */
    public static function activate() {
        self::create_tables();
        self::set_default_options();

        // Flush rewrite rules
        flush_rewrite_rules();
    }

    /**
     * Create custom database tables
     */
    private static function create_tables() {
        global $wpdb;

        $charset_collate = $wpdb->get_charset_collate();
        $table_name = $wpdb->prefix . 'cs_scores';

        $sql = "CREATE TABLE IF NOT EXISTS $table_name (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            initials varchar(3) NOT NULL,
            score int(11) NOT NULL,
            difficulty enum('easy','medium','hard','expert') NOT NULL,
            time_seconds int(11) NOT NULL,
            mistakes tinyint(4) NOT NULL DEFAULT 0,
            hints_used tinyint(4) NOT NULL DEFAULT 0,
            completed_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            ip_hash varchar(64) DEFAULT NULL,
            user_id bigint(20) DEFAULT NULL,
            PRIMARY KEY  (id),
            KEY difficulty (difficulty),
            KEY score (score),
            KEY completed_at (completed_at)
        ) $charset_collate;";

        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql);

        // Create achievements table (optional)
        $achievements_table = $wpdb->prefix . 'cs_achievements';

        $sql_achievements = "CREATE TABLE IF NOT EXISTS $achievements_table (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            user_id bigint(20) DEFAULT NULL,
            ip_hash varchar(64) DEFAULT NULL,
            achievement_key varchar(50) NOT NULL,
            earned_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY  (id),
            KEY user_id (user_id),
            KEY achievement_key (achievement_key)
        ) $charset_collate;";

        dbDelta($sql_achievements);

        // Create user stats table (optional)
        $stats_table = $wpdb->prefix . 'cs_user_stats';

        $sql_stats = "CREATE TABLE IF NOT EXISTS $stats_table (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            user_id bigint(20) DEFAULT NULL,
            ip_hash varchar(64) DEFAULT NULL,
            total_games int(11) NOT NULL DEFAULT 0,
            total_wins int(11) NOT NULL DEFAULT 0,
            total_losses int(11) NOT NULL DEFAULT 0,
            best_score int(11) NOT NULL DEFAULT 0,
            total_playtime int(11) NOT NULL DEFAULT 0,
            updated_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY  (id),
            KEY user_id (user_id)
        ) $charset_collate;";

        dbDelta($sql_stats);
    }

    /**
     * Set default plugin options
     */
    private static function set_default_options() {
        $defaults = array(
            'cs_default_difficulty' => 'medium',
            'cs_strikes_enabled' => '1',
            'cs_strike_limit' => '3',
            'cs_hint_limit' => '3',
            'cs_scoreboard_limit' => '20',
            'cs_accent_color' => '#00ff9f',
            'cs_theme_variant' => 'dark',
            'cs_sound_enabled' => '1',
            'cs_achievements_enabled' => '1',
            'cs_daily_puzzle_enabled' => '0'
        );

        foreach ($defaults as $key => $value) {
            if (get_option($key) === false) {
                add_option($key, $value);
            }
        }
    }
}
