<?php
/**
 * REST API and AJAX Endpoints
 *
 * Handles all API requests for game functionality
 */

class CS_REST {

    public function __construct() {
        // Register REST API routes
        add_action('rest_api_init', array($this, 'register_routes'));

        // Register AJAX handlers
        add_action('wp_ajax_cs_generate_puzzle', array($this, 'ajax_generate_puzzle'));
        add_action('wp_ajax_nopriv_cs_generate_puzzle', array($this, 'ajax_generate_puzzle'));

        add_action('wp_ajax_cs_submit_score', array($this, 'ajax_submit_score'));
        add_action('wp_ajax_nopriv_cs_submit_score', array($this, 'ajax_submit_score'));

        add_action('wp_ajax_cs_get_scores', array($this, 'ajax_get_scores'));
        add_action('wp_ajax_nopriv_cs_get_scores', array($this, 'ajax_get_scores'));

        add_action('wp_ajax_cs_get_hint', array($this, 'ajax_get_hint'));
        add_action('wp_ajax_nopriv_cs_get_hint', array($this, 'ajax_get_hint'));
    }

    /**
     * Register REST API routes
     */
    public function register_routes() {
        $namespace = 'cyberpunk-sudoku/v1';

        // Generate puzzle
        register_rest_route($namespace, '/puzzle/(?P<difficulty>[a-z]+)', array(
            'methods' => 'GET',
            'callback' => array($this, 'rest_generate_puzzle'),
            'permission_callback' => '__return_true',
            'args' => array(
                'difficulty' => array(
                    'required' => true,
                    'type' => 'string',
                    'enum' => array('easy', 'medium', 'hard', 'expert')
                )
            )
        ));

        // Submit score
        register_rest_route($namespace, '/score', array(
            'methods' => 'POST',
            'callback' => array($this, 'rest_submit_score'),
            'permission_callback' => '__return_true'
        ));

        // Get leaderboard
        register_rest_route($namespace, '/leaderboard', array(
            'methods' => 'GET',
            'callback' => array($this, 'rest_get_leaderboard'),
            'permission_callback' => '__return_true'
        ));

        // Get hint
        register_rest_route($namespace, '/hint', array(
            'methods' => 'POST',
            'callback' => array($this, 'rest_get_hint'),
            'permission_callback' => '__return_true'
        ));
    }

    /**
     * REST: Generate puzzle
     */
    public function rest_generate_puzzle($request) {
        $difficulty = $request->get_param('difficulty');

        $generator = new CS_Sudoku_Generator();
        $puzzle_data = $generator->generate($difficulty);

        return new WP_REST_Response(array(
            'success' => true,
            'puzzle' => $puzzle_data['puzzle'],
            'solution' => $puzzle_data['solution']
        ), 200);
    }

    /**
     * REST: Submit score
     */
    public function rest_submit_score($request) {
        $params = $request->get_json_params();

        // Validate required fields
        if (empty($params['initials']) || empty($params['difficulty']) ||
            !isset($params['time_seconds']) || !isset($params['mistakes'])) {
            return new WP_REST_Response(array(
                'success' => false,
                'message' => 'Missing required fields'
            ), 400);
        }

        $score_id = CS_Scoreboard::save_score($params);

        if ($score_id) {
            return new WP_REST_Response(array(
                'success' => true,
                'score_id' => $score_id,
                'score' => CS_Scoreboard::calculate_score(
                    $params['difficulty'],
                    $params['time_seconds'],
                    $params['mistakes'],
                    isset($params['hints_used']) ? $params['hints_used'] : 0
                )
            ), 200);
        }

        return new WP_REST_Response(array(
            'success' => false,
            'message' => 'Failed to save score'
        ), 500);
    }

    /**
     * REST: Get leaderboard
     */
    public function rest_get_leaderboard($request) {
        $limit = $request->get_param('limit') ?: 20;
        $difficulty = $request->get_param('difficulty') ?: 'all';

        $scores = CS_Scoreboard::get_top_scores($limit, $difficulty);

        return new WP_REST_Response(array(
            'success' => true,
            'scores' => $scores
        ), 200);
    }

    /**
     * REST: Get hint
     */
    public function rest_get_hint($request) {
        $params = $request->get_json_params();

        if (empty($params['solution']) || !isset($params['row']) || !isset($params['col'])) {
            return new WP_REST_Response(array(
                'success' => false,
                'message' => 'Invalid parameters'
            ), 400);
        }

        $solution = $params['solution'];
        $row = intval($params['row']);
        $col = intval($params['col']);

        if ($row < 0 || $row > 8 || $col < 0 || $col > 8) {
            return new WP_REST_Response(array(
                'success' => false,
                'message' => 'Invalid cell coordinates'
            ), 400);
        }

        return new WP_REST_Response(array(
            'success' => true,
            'value' => $solution[$row][$col]
        ), 200);
    }

    /**
     * AJAX: Generate puzzle
     */
    public function ajax_generate_puzzle() {
        check_ajax_referer('cs_nonce', 'nonce');

        $difficulty = isset($_POST['difficulty']) ? sanitize_text_field($_POST['difficulty']) : 'medium';

        if (!in_array($difficulty, array('easy', 'medium', 'hard', 'expert'))) {
            wp_send_json_error(array('message' => 'Invalid difficulty'));
        }

        $generator = new CS_Sudoku_Generator();
        $puzzle_data = $generator->generate($difficulty);

        wp_send_json_success(array(
            'puzzle' => $puzzle_data['puzzle'],
            'solution' => $puzzle_data['solution']
        ));
    }

    /**
     * AJAX: Submit score
     */
    public function ajax_submit_score() {
        check_ajax_referer('cs_nonce', 'nonce');

        $data = array(
            'initials' => isset($_POST['initials']) ? sanitize_text_field($_POST['initials']) : '',
            'difficulty' => isset($_POST['difficulty']) ? sanitize_text_field($_POST['difficulty']) : '',
            'time_seconds' => isset($_POST['time_seconds']) ? intval($_POST['time_seconds']) : 0,
            'mistakes' => isset($_POST['mistakes']) ? intval($_POST['mistakes']) : 0,
            'hints_used' => isset($_POST['hints_used']) ? intval($_POST['hints_used']) : 0
        );

        $score_id = CS_Scoreboard::save_score($data);

        if ($score_id) {
            wp_send_json_success(array(
                'score_id' => $score_id,
                'score' => CS_Scoreboard::calculate_score(
                    $data['difficulty'],
                    $data['time_seconds'],
                    $data['mistakes'],
                    $data['hints_used']
                )
            ));
        } else {
            wp_send_json_error(array('message' => 'Failed to save score'));
        }
    }

    /**
     * AJAX: Get scores
     */
    public function ajax_get_scores() {
        check_ajax_referer('cs_nonce', 'nonce');

        $limit = isset($_POST['limit']) ? intval($_POST['limit']) : 20;
        $difficulty = isset($_POST['difficulty']) ? sanitize_text_field($_POST['difficulty']) : 'all';

        $scores = CS_Scoreboard::get_top_scores($limit, $difficulty);

        wp_send_json_success(array('scores' => $scores));
    }

    /**
     * AJAX: Get hint
     */
    public function ajax_get_hint() {
        check_ajax_referer('cs_nonce', 'nonce');

        if (!isset($_POST['solution']) || !isset($_POST['row']) || !isset($_POST['col'])) {
            wp_send_json_error(array('message' => 'Invalid parameters'));
        }

        $solution = json_decode(stripslashes($_POST['solution']), true);
        $row = intval($_POST['row']);
        $col = intval($_POST['col']);

        if ($row < 0 || $row > 8 || $col < 0 || $col > 8) {
            wp_send_json_error(array('message' => 'Invalid cell coordinates'));
        }

        wp_send_json_success(array('value' => $solution[$row][$col]));
    }
}
