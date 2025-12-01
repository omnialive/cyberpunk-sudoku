<?php
/**
 * Scoreboard Template
 *
 * Displays the leaderboard
 */

// If this file is called directly, abort.
if (!defined('WPINC')) {
    die;
}

$limit = isset($atts['limit']) ? intval($atts['limit']) : 20;
$difficulty = isset($atts['difficulty']) ? $atts['difficulty'] : 'all';

$scores = CS_Scoreboard::get_top_scores($limit, $difficulty);
?>

<div class="cs-scoreboard">
    <h2 class="cs-scoreboard-title">
        <?php
        if ($difficulty === 'all') {
            echo 'GLOBAL LEADERBOARD';
        } else {
            echo strtoupper($difficulty) . ' LEADERBOARD';
        }
        ?>
    </h2>

    <?php if ($difficulty === 'all') : ?>
        <div style="text-align: center; margin-bottom: 20px;">
            <a href="?difficulty=easy" style="margin: 0 10px; color: #4ade80;">EASY</a>
            <a href="?difficulty=medium" style="margin: 0 10px; color: #fbbf24;">MEDIUM</a>
            <a href="?difficulty=hard" style="margin: 0 10px; color: #f87171;">HARD</a>
            <a href="?difficulty=expert" style="margin: 0 10px; color: #c084fc;">EXPERT</a>
            <a href="?" style="margin: 0 10px; color: #00ff9f;">ALL</a>
        </div>
    <?php endif; ?>

    <?php if (empty($scores)) : ?>
        <p style="text-align: center; color: #94a3b8; padding: 40px;">
            No scores yet. Be the first to play!
        </p>
    <?php else : ?>
        <div style="overflow-x: auto;">
            <table class="cs-scoreboard-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>INITIALS</th>
                        <th>SCORE</th>
                        <?php if ($difficulty === 'all') : ?>
                            <th>DIFFICULTY</th>
                        <?php endif; ?>
                        <th>TIME</th>
                        <th>MISTAKES</th>
                        <th>HINTS</th>
                        <th>DATE</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($scores as $index => $score) : ?>
                        <tr>
                            <td class="cs-rank"><?php echo $index + 1; ?></td>
                            <td class="cs-initials"><?php echo esc_html($score['initials']); ?></td>
                            <td class="cs-score"><?php echo number_format($score['score']); ?></td>
                            <?php if ($difficulty === 'all') : ?>
                                <td>
                                    <span class="cs-difficulty-<?php echo esc_attr($score['difficulty']); ?>">
                                        <?php echo strtoupper($score['difficulty']); ?>
                                    </span>
                                </td>
                            <?php endif; ?>
                            <td><?php echo gmdate('i:s', $score['time_seconds']); ?></td>
                            <td><?php echo $score['mistakes']; ?></td>
                            <td><?php echo $score['hints_used']; ?></td>
                            <td><?php echo date('M j, Y', strtotime($score['completed_at'])); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
