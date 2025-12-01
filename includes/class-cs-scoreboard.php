<?php
/**
 * Scoreboard Handler
 *
 * Manages high scores and leaderboard functionality
 */

class CS_Scoreboard {

    /**
     * Save a new score
     *
     * @param array $data Score data
     * @return int|false Inserted row ID or false on failure
     */
    public static function save_score($data) {
        global $wpdb;

        $table_name = $wpdb->prefix . 'cs_scores';

        // Sanitize initials (3 uppercase letters)
        $initials = strtoupper(substr(preg_replace('/[^A-Z]/i', '', $data['initials']), 0, 3));

        if (strlen($initials) < 3) {
            return false;
        }

        // Calculate score
        $score = self::calculate_score(
            $data['difficulty'],
            $data['time_seconds'],
            $data['mistakes'],
            isset($data['hints_used']) ? $data['hints_used'] : 0
        );

        // Prepare data for insertion
        $insert_data = array(
            'initials' => $initials,
            'score' => $score,
            'difficulty' => $data['difficulty'],
            'time_seconds' => intval($data['time_seconds']),
            'mistakes' => intval($data['mistakes']),
            'hints_used' => isset($data['hints_used']) ? intval($data['hints_used']) : 0,
            'completed_at' => current_time('mysql'),
            'ip_hash' => self::get_ip_hash(),
            'user_id' => is_user_logged_in() ? get_current_user_id() : null
        );

        $result = $wpdb->insert($table_name, $insert_data);

        if ($result) {
            // Update user stats
            self::update_user_stats(true);

            // Check for achievements
            self::check_achievements($insert_data);

            return $wpdb->insert_id;
        }

        return false;
    }

    /**
     * Calculate score based on performance
     *
     * @param string $difficulty
     * @param int $time_seconds
     * @param int $mistakes
     * @param int $hints_used
     * @return int Calculated score
     */
    public static function calculate_score($difficulty, $time_seconds, $mistakes, $hints_used = 0) {
        // Base score multiplier by difficulty
        $difficulty_multipliers = array(
            'easy' => 1.0,
            'medium' => 1.5,
            'hard' => 2.0,
            'expert' => 3.0
        );

        $base = 1000 * ($difficulty_multipliers[$difficulty] ?? 1.0);

        // Time factor (faster = higher score)
        // Max bonus for < 10 minutes, decreases linearly
        $time_factor = max(0.2, 1.5 - ($time_seconds / 600));

        // Penalties
        $mistake_penalty = $mistakes * 50;
        $hint_penalty = $hints_used * 100;

        // Calculate final score
        $score = round(($base * $time_factor) - $mistake_penalty - $hint_penalty);

        // Clamp at minimum 0
        return max(0, $score);
    }

    /**
     * Get top scores
     *
     * @param int $limit Number of scores to retrieve
     * @param string $difficulty Filter by difficulty (optional)
     * @return array Top scores
     */
    public static function get_top_scores($limit = 20, $difficulty = 'all') {
        global $wpdb;

        $table_name = $wpdb->prefix . 'cs_scores';

        $sql = "SELECT * FROM $table_name";

        if ($difficulty !== 'all' && in_array($difficulty, array('easy', 'medium', 'hard', 'expert'))) {
            $sql .= $wpdb->prepare(" WHERE difficulty = %s", $difficulty);
        }

        $sql .= " ORDER BY score DESC, time_seconds ASC LIMIT %d";

        $scores = $wpdb->get_results($wpdb->prepare($sql, $limit), ARRAY_A);

        return $scores;
    }

    /**
     * Get minimum score to make the leaderboard
     *
     * @param int $limit Leaderboard size
     * @param string $difficulty Difficulty level
     * @return int Minimum score or 0 if leaderboard not full
     */
    public static function get_minimum_score($limit = 20, $difficulty = 'all') {
        global $wpdb;

        $table_name = $wpdb->prefix . 'cs_scores';

        $sql = "SELECT score FROM $table_name";

        if ($difficulty !== 'all' && in_array($difficulty, array('easy', 'medium', 'hard', 'expert'))) {
            $sql .= $wpdb->prepare(" WHERE difficulty = %s", $difficulty);
        }

        $sql .= " ORDER BY score DESC LIMIT 1 OFFSET %d";

        $min_score = $wpdb->get_var($wpdb->prepare($sql, $limit - 1));

        return $min_score ? intval($min_score) : 0;
    }

    /**
     * Get user's personal best scores
     *
     * @param int $user_id User ID (optional, uses current user if not provided)
     * @return array Personal best scores by difficulty
     */
    public static function get_personal_bests($user_id = null) {
        global $wpdb;

        if ($user_id === null && !is_user_logged_in()) {
            return array();
        }

        $user_id = $user_id ?: get_current_user_id();
        $table_name = $wpdb->prefix . 'cs_scores';

        $sql = $wpdb->prepare(
            "SELECT difficulty, MAX(score) as best_score, MIN(time_seconds) as best_time
             FROM $table_name
             WHERE user_id = %d
             GROUP BY difficulty",
            $user_id
        );

        return $wpdb->get_results($sql, ARRAY_A);
    }

    /**
     * Update user statistics
     *
     * @param bool $won Whether the game was won
     */
    private static function update_user_stats($won = true) {
        global $wpdb;

        $stats_table = $wpdb->prefix . 'cs_user_stats';
        $user_id = is_user_logged_in() ? get_current_user_id() : null;
        $ip_hash = self::get_ip_hash();

        // Check if stats exist
        $where = $user_id ? array('user_id' => $user_id) : array('ip_hash' => $ip_hash);
        $stats = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM $stats_table WHERE " . ($user_id ? "user_id = %d" : "ip_hash = %s"),
            $user_id ?: $ip_hash
        ), ARRAY_A);

        if ($stats) {
            // Update existing stats
            $wpdb->update(
                $stats_table,
                array(
                    'total_games' => $stats['total_games'] + 1,
                    'total_wins' => $stats['total_wins'] + ($won ? 1 : 0)
                ),
                $where
            );
        } else {
            // Create new stats
            $wpdb->insert(
                $stats_table,
                array(
                    'user_id' => $user_id,
                    'ip_hash' => $ip_hash,
                    'total_games' => 1,
                    'total_wins' => $won ? 1 : 0
                )
            );
        }
    }

    /**
     * Check and award achievements
     *
     * @param array $score_data Score data to check
     */
    private static function check_achievements($score_data) {
        if (get_option('cs_achievements_enabled') !== '1') {
            return;
        }

        $achievements = array();

        // 1. Quantum Clairvoyant - Perfect run
        if ($score_data['mistakes'] == 0 && $score_data['hints_used'] == 0) {
            $achievements[] = 'quantum_clairvoyant';
        }

        // 2. Neon Overclock - Under 3 minutes
        if ($score_data['time_seconds'] < 180) {
            $achievements[] = 'neon_overclock';
        }

        // 3. Speed Demon - Under 5 minutes
        if ($score_data['time_seconds'] < 300) {
            $achievements[] = 'speed_demon';
        }

        // 4. Circuit Breaker - 2 mistakes but completed
        if ($score_data['mistakes'] == 2) {
            $achievements[] = 'circuit_breaker';
        }

        // 5. Black ICE Breaker - Expert + 3-strikes
        if ($score_data['difficulty'] == 'expert' && get_option('cs_strikes_enabled') == '1') {
            $achievements[] = 'black_ice_breaker';
        }

        // Save achievements
        foreach ($achievements as $achievement_key) {
            self::save_achievement($achievement_key);
        }
    }

    /**
     * Save an achievement
     *
     * @param string $achievement_key Achievement identifier
     */
    private static function save_achievement($achievement_key) {
        global $wpdb;

        $table_name = $wpdb->prefix . 'cs_achievements';
        $user_id = is_user_logged_in() ? get_current_user_id() : null;
        $ip_hash = self::get_ip_hash();

        // Check if already earned
        $where = $user_id
            ? array('user_id' => $user_id, 'achievement_key' => $achievement_key)
            : array('ip_hash' => $ip_hash, 'achievement_key' => $achievement_key);

        $exists = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM $table_name WHERE achievement_key = %s AND " .
            ($user_id ? "user_id = %d" : "ip_hash = %s"),
            $achievement_key,
            $user_id ?: $ip_hash
        ));

        if (!$exists) {
            $wpdb->insert(
                $table_name,
                array(
                    'user_id' => $user_id,
                    'ip_hash' => $ip_hash,
                    'achievement_key' => $achievement_key
                )
            );
        }
    }

    /**
     * Get user achievements
     *
     * @return array List of earned achievements
     */
    public static function get_user_achievements() {
        global $wpdb;

        $table_name = $wpdb->prefix . 'cs_achievements';
        $user_id = is_user_logged_in() ? get_current_user_id() : null;
        $ip_hash = self::get_ip_hash();

        $achievements = $wpdb->get_results($wpdb->prepare(
            "SELECT achievement_key, earned_at FROM $table_name WHERE " .
            ($user_id ? "user_id = %d" : "ip_hash = %s") .
            " ORDER BY earned_at DESC",
            $user_id ?: $ip_hash
        ), ARRAY_A);

        return $achievements;
    }

    /**
     * Get hashed IP address for anonymous tracking
     *
     * @return string Hashed IP
     */
    private static function get_ip_hash() {
        $ip = '';

        if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
            $ip = $_SERVER['HTTP_CLIENT_IP'];
        } elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            $ip = $_SERVER['HTTP_X_FORWARDED_FOR'];
        } else {
            $ip = $_SERVER['REMOTE_ADDR'];
        }

        return hash('sha256', $ip . wp_salt());
    }

    /**
     * Reset leaderboard (admin function)
     *
     * @return bool Success
     */
    public static function reset_leaderboard() {
        global $wpdb;

        $table_name = $wpdb->prefix . 'cs_scores';

        $result = $wpdb->query("TRUNCATE TABLE $table_name");

        return $result !== false;
    }
}
