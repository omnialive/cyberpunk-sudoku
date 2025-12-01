<?php
/**
 * Game Template
 *
 * Displays the Cyberpunk Sudoku game
 */

// If this file is called directly, abort.
if (!defined('WPINC')) {
    die;
}
?>

<div class="cs-sudoku-game" data-difficulty="<?php echo esc_attr($atts['difficulty']); ?>" data-strikes="<?php echo esc_attr($atts['strikes']); ?>">
    <div class="cs-game-container">
        <!-- Game will be rendered here by JavaScript -->
    </div>
</div>

<?php if ($atts['show_scoreboard'] === '1') : ?>
    <div class="cs-scoreboard-wrapper" style="margin-top: 30px;">
        <?php
        $scores = CS_Scoreboard::get_top_scores(
            get_option('cs_scoreboard_limit', 20),
            'all'
        );

        if (!empty($scores)) :
        ?>
            <h3 class="cs-scoreboard-title">GLOBAL LEADERBOARD</h3>
            <div style="overflow-x: auto;">
                <table class="cs-scoreboard-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>INITIALS</th>
                            <th>SCORE</th>
                            <th>DIFFICULTY</th>
                            <th>TIME</th>
                            <th>DATE</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($scores as $index => $score) : ?>
                            <tr>
                                <td class="cs-rank"><?php echo $index + 1; ?></td>
                                <td class="cs-initials"><?php echo esc_html($score['initials']); ?></td>
                                <td class="cs-score"><?php echo number_format($score['score']); ?></td>
                                <td>
                                    <span class="cs-difficulty-<?php echo esc_attr($score['difficulty']); ?>">
                                        <?php echo strtoupper($score['difficulty']); ?>
                                    </span>
                                </td>
                                <td><?php echo gmdate('i:s', $score['time_seconds']); ?></td>
                                <td><?php echo date('M j', strtotime($score['completed_at'])); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
<?php endif; ?>
