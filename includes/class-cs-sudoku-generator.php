<?php
/**
 * Sudoku Generator and Solver
 *
 * Generates valid Sudoku puzzles with unique solutions at various difficulty levels
 */

class CS_Sudoku_Generator {

    private $grid = array();
    private $solution = array();

    /**
     * Generate a new Sudoku puzzle
     *
     * @param string $difficulty Difficulty level: easy, medium, hard, expert
     * @return array Puzzle and solution
     */
    public function generate($difficulty = 'medium') {
        // Initialize empty grid
        $this->grid = array_fill(0, 9, array_fill(0, 9, 0));

        // Fill diagonal 3x3 boxes first (they don't affect each other)
        $this->fill_diagonal_boxes();

        // Fill remaining cells
        $this->fill_remaining(0, 3);

        // Save the complete solution
        $this->solution = array_map(function($row) {
            return array_slice($row, 0);
        }, $this->grid);

        // Remove numbers based on difficulty
        $this->remove_numbers($difficulty);

        return array(
            'puzzle' => $this->grid,
            'solution' => $this->solution
        );
    }

    /**
     * Fill diagonal 3x3 boxes
     */
    private function fill_diagonal_boxes() {
        for ($box = 0; $box < 9; $box += 3) {
            $this->fill_box($box, $box);
        }
    }

    /**
     * Fill a 3x3 box with random valid numbers
     */
    private function fill_box($row, $col) {
        $nums = range(1, 9);
        shuffle($nums);

        $index = 0;
        for ($i = 0; $i < 3; $i++) {
            for ($j = 0; $j < 3; $j++) {
                $this->grid[$row + $i][$col + $j] = $nums[$index++];
            }
        }
    }

    /**
     * Check if a number is safe to place at position
     */
    private function is_safe($row, $col, $num) {
        return $this->is_safe_row($row, $num) &&
               $this->is_safe_col($col, $num) &&
               $this->is_safe_box($row - $row % 3, $col - $col % 3, $num);
    }

    /**
     * Check if number is safe in row
     */
    private function is_safe_row($row, $num) {
        for ($col = 0; $col < 9; $col++) {
            if ($this->grid[$row][$col] == $num) {
                return false;
            }
        }
        return true;
    }

    /**
     * Check if number is safe in column
     */
    private function is_safe_col($col, $num) {
        for ($row = 0; $row < 9; $row++) {
            if ($this->grid[$row][$col] == $num) {
                return false;
            }
        }
        return true;
    }

    /**
     * Check if number is safe in 3x3 box
     */
    private function is_safe_box($box_row, $box_col, $num) {
        for ($row = 0; $row < 3; $row++) {
            for ($col = 0; $col < 3; $col++) {
                if ($this->grid[$box_row + $row][$box_col + $col] == $num) {
                    return false;
                }
            }
        }
        return true;
    }

    /**
     * Fill remaining cells using backtracking
     */
    private function fill_remaining($row, $col) {
        // Move to next row if we've filled current row
        if ($col >= 9 && $row < 8) {
            $row++;
            $col = 0;
        }

        // We've filled the entire grid
        if ($row >= 9 && $col >= 9) {
            return true;
        }

        // Skip diagonal boxes (already filled)
        if ($row < 3) {
            if ($col < 3) {
                $col = 3;
            }
        } else if ($row < 6) {
            if ($col == (int)($row / 3) * 3) {
                $col += 3;
            }
        } else {
            if ($col == 6) {
                $row++;
                $col = 0;
                if ($row >= 9) {
                    return true;
                }
            }
        }

        // Try placing numbers 1-9
        for ($num = 1; $num <= 9; $num++) {
            if ($this->is_safe($row, $col, $num)) {
                $this->grid[$row][$col] = $num;

                if ($this->fill_remaining($row, $col + 1)) {
                    return true;
                }

                $this->grid[$row][$col] = 0;
            }
        }

        return false;
    }

    /**
     * Remove numbers based on difficulty
     */
    private function remove_numbers($difficulty) {
        // Determine how many cells to remove
        $remove_count = $this->get_remove_count($difficulty);

        $removed = 0;
        $attempts = 0;
        $max_attempts = $remove_count * 3;

        while ($removed < $remove_count && $attempts < $max_attempts) {
            $row = rand(0, 8);
            $col = rand(0, 8);

            // Skip if already removed
            if ($this->grid[$row][$col] == 0) {
                $attempts++;
                continue;
            }

            // Store the value
            $backup = $this->grid[$row][$col];
            $this->grid[$row][$col] = 0;

            // Check if puzzle still has unique solution
            if ($this->has_unique_solution()) {
                $removed++;
            } else {
                // Restore the value
                $this->grid[$row][$col] = $backup;
            }

            $attempts++;
        }
    }

    /**
     * Get number of cells to remove based on difficulty
     */
    private function get_remove_count($difficulty) {
        switch ($difficulty) {
            case 'easy':
                return rand(35, 40); // 41-46 given cells
            case 'medium':
                return rand(45, 50); // 31-36 given cells
            case 'hard':
                return rand(52, 56); // 25-29 given cells
            case 'expert':
                return rand(57, 60); // 21-24 given cells
            default:
                return 45;
        }
    }

    /**
     * Check if puzzle has a unique solution (simplified check)
     */
    private function has_unique_solution() {
        // Create a copy of the grid
        $test_grid = array_map(function($row) {
            return array_slice($row, 0);
        }, $this->grid);

        // Count solutions (limit to 2 to save time)
        $solution_count = $this->count_solutions($test_grid, 0, 0, 0);

        return $solution_count == 1;
    }

    /**
     * Count number of solutions (recursive)
     */
    private function count_solutions(&$grid, $row, $col, $count) {
        // Limit to 2 solutions for efficiency
        if ($count >= 2) {
            return $count;
        }

        // Move to next row
        if ($col >= 9) {
            $row++;
            $col = 0;
        }

        // Found a complete solution
        if ($row >= 9) {
            return $count + 1;
        }

        // Skip filled cells
        if ($grid[$row][$col] != 0) {
            return $this->count_solutions($grid, $row, $col + 1, $count);
        }

        // Try each number
        for ($num = 1; $num <= 9; $num++) {
            if ($this->is_safe_in_grid($grid, $row, $col, $num)) {
                $grid[$row][$col] = $num;
                $count = $this->count_solutions($grid, $row, $col + 1, $count);
                $grid[$row][$col] = 0;

                if ($count >= 2) {
                    return $count;
                }
            }
        }

        return $count;
    }

    /**
     * Check if number is safe in a given grid
     */
    private function is_safe_in_grid($grid, $row, $col, $num) {
        // Check row
        for ($c = 0; $c < 9; $c++) {
            if ($grid[$row][$c] == $num) {
                return false;
            }
        }

        // Check column
        for ($r = 0; $r < 9; $r++) {
            if ($grid[$r][$col] == $num) {
                return false;
            }
        }

        // Check 3x3 box
        $box_row = $row - $row % 3;
        $box_col = $col - $col % 3;

        for ($r = 0; $r < 3; $r++) {
            for ($c = 0; $c < 3; $c++) {
                if ($grid[$box_row + $r][$box_col + $c] == $num) {
                    return false;
                }
            }
        }

        return true;
    }

    /**
     * Validate a completed puzzle
     */
    public function validate($grid) {
        // Check if all cells are filled
        for ($row = 0; $row < 9; $row++) {
            for ($col = 0; $col < 9; $col++) {
                if ($grid[$row][$col] == 0) {
                    return false;
                }
            }
        }

        // Check all rows, columns, and boxes
        for ($i = 0; $i < 9; $i++) {
            if (!$this->is_valid_unit($grid, 'row', $i) ||
                !$this->is_valid_unit($grid, 'col', $i) ||
                !$this->is_valid_unit($grid, 'box', $i)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Check if a row, column, or box is valid
     */
    private function is_valid_unit($grid, $type, $index) {
        $seen = array();

        for ($i = 0; $i < 9; $i++) {
            switch ($type) {
                case 'row':
                    $value = $grid[$index][$i];
                    break;
                case 'col':
                    $value = $grid[$i][$index];
                    break;
                case 'box':
                    $row = (int)($index / 3) * 3 + (int)($i / 3);
                    $col = ($index % 3) * 3 + ($i % 3);
                    $value = $grid[$row][$col];
                    break;
            }

            if ($value < 1 || $value > 9 || in_array($value, $seen)) {
                return false;
            }

            $seen[] = $value;
        }

        return true;
    }
}
