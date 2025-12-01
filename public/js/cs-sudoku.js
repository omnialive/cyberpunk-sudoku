/**
 * Cyberpunk Sudoku - Front-end Game Logic
 */

(function($) {
    'use strict';

    class CyberpunkSudoku {
        constructor(containerEl) {
            this.container = $(containerEl);
            this.grid = [];
            this.solution = [];
            this.initialGrid = [];
            this.selectedCell = null;
            this.noteMode = false;
            this.difficulty = 'medium';
            this.timeElapsed = 0;
            this.mistakes = 0;
            this.hintsUsed = 0;
            this.timerInterval = null;
            this.gameActive = false;
            this.cellInteractions = {}; // Track cell interactions for achievements

            // Settings from WordPress
            this.settings = csSudoku.settings || {};
            this.strikesEnabled = this.settings.strikesEnabled === '1';
            this.strikeLimit = parseInt(this.settings.strikeLimit) || 3;
            this.hintLimit = parseInt(this.settings.hintLimit) || 3;

            this.init();
        }

        init() {
            this.bindEvents();
            this.showStartMenu();
        }

        bindEvents() {
            const self = this;

            // Difficulty selection
            this.container.on('click', '.cs-difficulty-btn', function() {
                self.difficulty = $(this).data('difficulty');
                self.startNewGame();
            });

            // Cell selection
            this.container.on('click', '.cs-cell', function() {
                if (!self.gameActive) return;

                const row = $(this).data('row');
                const col = $(this).data('col');
                self.selectCell(row, col);
            });

            // Number pad
            this.container.on('click', '.cs-number-btn', function() {
                if (!self.gameActive || !self.selectedCell) return;

                const number = parseInt($(this).data('number'));
                self.placeNumber(number);
            });

            // Erase button
            this.container.on('click', '.cs-erase-btn', function() {
                if (!self.gameActive || !self.selectedCell) return;
                self.eraseCell();
            });

            // Note mode toggle
            this.container.on('click', '.cs-note-toggle', function() {
                self.noteMode = !self.noteMode;
                $(this).toggleClass('active', self.noteMode);
                self.updateUI();
            });

            // Hint button
            this.container.on('click', '.cs-hint-btn', function() {
                if (!self.gameActive) return;
                self.useHint();
            });

            // New game button
            this.container.on('click', '.cs-new-game-btn', function() {
                self.showStartMenu();
            });

            // Submit score
            this.container.on('click', '.cs-submit-score-btn', function() {
                self.submitScore();
            });

            // Initial input navigation
            this.container.on('click', '.cs-initial-btn', function() {
                const direction = $(this).data('direction');
                self.navigateInitials(direction);
            });

            // Keyboard controls
            $(document).on('keydown', function(e) {
                if (!self.gameActive) return;

                // Number keys
                if (e.key >= '1' && e.key <= '9') {
                    self.placeNumber(parseInt(e.key));
                }
                // Arrow keys
                else if (['ArrowUp', 'ArrowDown', 'ArrowLeft', 'ArrowRight'].includes(e.key)) {
                    e.preventDefault();
                    self.navigateGrid(e.key);
                }
                // Delete/Backspace
                else if (e.key === 'Delete' || e.key === 'Backspace') {
                    self.eraseCell();
                }
                // N for note mode
                else if (e.key.toLowerCase() === 'n') {
                    self.noteMode = !self.noteMode;
                    $('.cs-note-toggle').toggleClass('active', self.noteMode);
                    self.updateUI();
                }
                // H for hint
                else if (e.key.toLowerCase() === 'h') {
                    self.useHint();
                }
            });
        }

        showStartMenu() {
            this.stopTimer();
            this.gameActive = false;

            const menuHtml = `
                <div class="cs-start-menu">
                    <h2 class="cs-title">CYBERPUNK SUDOKU</h2>
                    <p class="cs-subtitle">SELECT DIFFICULTY</p>
                    <div class="cs-difficulty-buttons">
                        <button class="cs-difficulty-btn cs-easy" data-difficulty="easy">EASY</button>
                        <button class="cs-difficulty-btn cs-medium" data-difficulty="medium">MEDIUM</button>
                        <button class="cs-difficulty-btn cs-hard" data-difficulty="hard">HARD</button>
                        <button class="cs-difficulty-btn cs-expert" data-difficulty="expert">EXPERT</button>
                    </div>
                </div>
            `;

            this.container.find('.cs-game-container').html(menuHtml);
        }

        startNewGame() {
            const self = this;

            this.container.find('.cs-game-container').html('<div class="cs-loading">INITIALIZING GRID...</div>');

            // Generate puzzle via AJAX
            $.ajax({
                url: csSudoku.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'cs_generate_puzzle',
                    nonce: csSudoku.nonce,
                    difficulty: this.difficulty
                },
                success: function(response) {
                    if (response.success) {
                        self.initializeGame(response.data.puzzle, response.data.solution);
                    } else {
                        alert('Failed to generate puzzle. Please try again.');
                    }
                },
                error: function() {
                    alert('Connection error. Please try again.');
                }
            });
        }

        initializeGame(puzzle, solution) {
            this.grid = JSON.parse(JSON.stringify(puzzle));
            this.solution = solution;
            this.initialGrid = JSON.parse(JSON.stringify(puzzle));
            this.selectedCell = null;
            this.noteMode = false;
            this.timeElapsed = 0;
            this.mistakes = 0;
            this.hintsUsed = 0;
            this.gameActive = true;
            this.cellInteractions = {};

            // Initialize cell data
            for (let row = 0; row < 9; row++) {
                for (let col = 0; col < 9; col++) {
                    if (this.grid[row][col] === 0) {
                        this.grid[row][col] = {
                            value: 0,
                            notes: [],
                            given: false
                        };
                    } else {
                        this.grid[row][col] = {
                            value: this.grid[row][col],
                            notes: [],
                            given: true
                        };
                    }
                }
            }

            this.renderGame();
            this.startTimer();
        }

        renderGame() {
            let html = `
                <div class="cs-game-header">
                    <div class="cs-game-info">
                        <div class="cs-info-item">
                            <span class="cs-info-label">TIME</span>
                            <span class="cs-info-value cs-timer">00:00</span>
                        </div>
                        <div class="cs-info-item">
                            <span class="cs-info-label">DIFFICULTY</span>
                            <span class="cs-info-value cs-difficulty-${this.difficulty}">${this.difficulty.toUpperCase()}</span>
                        </div>
                        <div class="cs-info-item">
                            <span class="cs-info-label">MISTAKES</span>
                            <span class="cs-info-value cs-mistakes">${this.mistakes}${this.strikesEnabled ? '/' + this.strikeLimit : ''}</span>
                        </div>
                        <div class="cs-info-item">
                            <span class="cs-info-label">HINTS</span>
                            <span class="cs-info-value cs-hints">${this.hintsUsed}${this.hintLimit > 0 ? '/' + this.hintLimit : ''}</span>
                        </div>
                    </div>
                </div>

                <div class="cs-game-board">
                    <div class="cs-grid">
            `;

            // Render grid
            for (let row = 0; row < 9; row++) {
                for (let col = 0; col < 9; col++) {
                    const cell = this.grid[row][col];
                    const classes = ['cs-cell'];

                    if (cell.given) {
                        classes.push('cs-given');
                    }

                    if (row % 3 === 2 && row < 8) classes.push('cs-border-bottom');
                    if (col % 3 === 2 && col < 8) classes.push('cs-border-right');

                    html += `<button class="cs-cell ${classes.join(' ')}" data-row="${row}" data-col="${col}">`;

                    if (cell.value > 0) {
                        html += `<span class="cs-cell-value">${cell.value}</span>`;
                    } else if (cell.notes.length > 0) {
                        html += '<div class="cs-cell-notes">';
                        for (let i = 1; i <= 9; i++) {
                            html += cell.notes.includes(i) ? `<span>${i}</span>` : '<span></span>';
                        }
                        html += '</div>';
                    }

                    html += '</button>';
                }
            }

            html += `
                    </div>
                </div>

                <div class="cs-game-controls">
                    <div class="cs-control-buttons">
                        <button class="cs-control-btn cs-note-toggle" title="Toggle Note Mode (N)">
                            <span>✎</span> NOTES
                        </button>
                        <button class="cs-control-btn cs-hint-btn" title="Get Hint (H)">
                            <span>?</span> HINT
                        </button>
                        <button class="cs-control-btn cs-new-game-btn" title="New Game">
                            <span>⟲</span> NEW
                        </button>
                    </div>

                    <div class="cs-number-pad">
            `;

            for (let i = 1; i <= 9; i++) {
                html += `<button class="cs-number-btn" data-number="${i}">${i}</button>`;
            }

            html += `
                        <button class="cs-erase-btn">ERASE</button>
                    </div>
                </div>
            `;

            this.container.find('.cs-game-container').html(html);
            this.updateUI();
        }

        selectCell(row, col) {
            const cell = this.grid[row][col];

            if (cell.given) {
                return; // Can't select given cells
            }

            this.selectedCell = { row, col };
            this.updateUI();

            // Track cell interaction for achievements
            const cellKey = `${row}-${col}`;
            this.cellInteractions[cellKey] = (this.cellInteractions[cellKey] || 0) + 1;
        }

        placeNumber(number) {
            if (!this.selectedCell) return;

            const { row, col } = this.selectedCell;
            const cell = this.grid[row][col];

            if (cell.given) return;

            if (this.noteMode) {
                // Toggle note
                const index = cell.notes.indexOf(number);
                if (index > -1) {
                    cell.notes.splice(index, 1);
                } else {
                    cell.notes.push(number);
                    cell.notes.sort();
                }
            } else {
                // Place number
                cell.value = number;
                cell.notes = [];

                // Check if correct
                if (this.solution[row][col] !== number) {
                    this.handleMistake(row, col);
                } else {
                    this.playSoundEffect('place');

                    // Check if puzzle is complete
                    if (this.isPuzzleComplete()) {
                        this.handlePuzzleComplete();
                    }
                }
            }

            this.updateUI();
        }

        eraseCell() {
            if (!this.selectedCell) return;

            const { row, col } = this.selectedCell;
            const cell = this.grid[row][col];

            if (cell.given) return;

            cell.value = 0;
            cell.notes = [];

            this.updateUI();
        }

        navigateGrid(direction) {
            if (!this.selectedCell) {
                this.selectCell(0, 0);
                return;
            }

            let { row, col } = this.selectedCell;

            switch (direction) {
                case 'ArrowUp':
                    row = Math.max(0, row - 1);
                    break;
                case 'ArrowDown':
                    row = Math.min(8, row + 1);
                    break;
                case 'ArrowLeft':
                    col = Math.max(0, col - 1);
                    break;
                case 'ArrowRight':
                    col = Math.min(8, col + 1);
                    break;
            }

            this.selectCell(row, col);
        }

        useHint() {
            if (this.hintLimit > 0 && this.hintsUsed >= this.hintLimit) {
                alert('No hints remaining!');
                return;
            }

            // Find an empty cell (prefer selected cell)
            let row, col;

            if (this.selectedCell && this.grid[this.selectedCell.row][this.selectedCell.col].value === 0) {
                row = this.selectedCell.row;
                col = this.selectedCell.col;
            } else {
                // Find random empty cell
                const emptyCells = [];
                for (let r = 0; r < 9; r++) {
                    for (let c = 0; c < 9; c++) {
                        if (this.grid[r][c].value === 0) {
                            emptyCells.push({ r, c });
                        }
                    }
                }

                if (emptyCells.length === 0) return;

                const randomCell = emptyCells[Math.floor(Math.random() * emptyCells.length)];
                row = randomCell.r;
                col = randomCell.c;
            }

            // Fill in the correct value
            this.grid[row][col].value = this.solution[row][col];
            this.grid[row][col].notes = [];

            this.hintsUsed++;
            this.updateUI();

            this.playSoundEffect('hint');

            // Check if puzzle is complete
            if (this.isPuzzleComplete()) {
                this.handlePuzzleComplete();
            }
        }

        handleMistake(row, col) {
            this.mistakes++;
            this.updateUI();

            // Add shake animation
            const cellEl = this.container.find(`.cs-cell[data-row="${row}"][data-col="${col}"]`);
            cellEl.addClass('cs-mistake-shake');
            setTimeout(() => cellEl.removeClass('cs-mistake-shake'), 500);

            this.playSoundEffect('mistake');

            // Check for game over
            if (this.strikesEnabled && this.mistakes >= this.strikeLimit) {
                this.handleGameOver();
            }
        }

        handleGameOver() {
            this.stopTimer();
            this.gameActive = false;

            const overlayHtml = `
                <div class="cs-game-over-overlay">
                    <div class="cs-game-over-content">
                        <div class="cs-glitch-text">SYSTEM LOCKDOWN</div>
                        <p class="cs-game-over-message">${this.strikeLimit} SECURITY BREACHES. GAME OVER.</p>
                        <div class="cs-game-over-actions">
                            <button class="cs-btn cs-new-game-btn">START NEW GRID</button>
                        </div>
                    </div>
                </div>
            `;

            this.container.find('.cs-game-container').append(overlayHtml);
        }

        isPuzzleComplete() {
            for (let row = 0; row < 9; row++) {
                for (let col = 0; col < 9; col++) {
                    if (this.grid[row][col].value !== this.solution[row][col]) {
                        return false;
                    }
                }
            }
            return true;
        }

        handlePuzzleComplete() {
            this.stopTimer();
            this.gameActive = false;

            this.playSoundEffect('complete');

            // Calculate score
            const score = this.calculateScore();

            // Check for achievements
            const achievements = this.checkAchievements();

            // Show completion modal
            this.showCompletionModal(score, achievements);
        }

        calculateScore() {
            const difficultyMultipliers = {
                'easy': 1.0,
                'medium': 1.5,
                'hard': 2.0,
                'expert': 3.0
            };

            const base = 1000 * (difficultyMultipliers[this.difficulty] || 1.0);
            const timeFactor = Math.max(0.2, 1.5 - (this.timeElapsed / 600));
            const mistakePenalty = this.mistakes * 50;
            const hintPenalty = this.hintsUsed * 100;

            const score = Math.round((base * timeFactor) - mistakePenalty - hintPenalty);

            return Math.max(0, score);
        }

        checkAchievements() {
            const achievements = [];

            // Quantum Clairvoyant - Perfect run
            if (this.mistakes === 0 && this.hintsUsed === 0) {
                achievements.push({ name: 'Quantum Clairvoyant', desc: 'Perfect run!' });
            }

            // Neon Overclock - Under 3 minutes
            if (this.timeElapsed < 180) {
                achievements.push({ name: 'Neon Overclock', desc: 'Under 3 minutes!' });
            }

            // Ghost in the Grid - No cell tapped twice
            let ghostAchieved = true;
            for (const cellKey in this.cellInteractions) {
                if (this.cellInteractions[cellKey] > 1) {
                    ghostAchieved = false;
                    break;
                }
            }
            if (ghostAchieved) {
                achievements.push({ name: 'Ghost in the Grid', desc: 'Ultra-efficient!' });
            }

            return achievements;
        }

        showCompletionModal(score, achievements) {
            const minutes = Math.floor(this.timeElapsed / 60);
            const seconds = this.timeElapsed % 60;
            const timeStr = `${minutes.toString().padStart(2, '0')}:${seconds.toString().padStart(2, '0')}`;

            let html = `
                <div class="cs-completion-overlay">
                    <div class="cs-completion-content">
                        <h2 class="cs-completion-title">PUZZLE COMPLETE</h2>

                        <div class="cs-completion-stats">
                            <div class="cs-stat">
                                <span class="cs-stat-label">Difficulty</span>
                                <span class="cs-stat-value">${this.difficulty.toUpperCase()}</span>
                            </div>
                            <div class="cs-stat">
                                <span class="cs-stat-label">Time</span>
                                <span class="cs-stat-value">${timeStr}</span>
                            </div>
                            <div class="cs-stat">
                                <span class="cs-stat-label">Mistakes</span>
                                <span class="cs-stat-value">${this.mistakes}</span>
                            </div>
                            <div class="cs-stat">
                                <span class="cs-stat-label">Hints</span>
                                <span class="cs-stat-value">${this.hintsUsed}</span>
                            </div>
                        </div>

                        <div class="cs-final-score">
                            <span class="cs-score-label">FINAL SCORE</span>
                            <span class="cs-score-value">${score.toLocaleString()}</span>
                        </div>
            `;

            if (achievements.length > 0) {
                html += '<div class="cs-achievements">';
                achievements.forEach(ach => {
                    html += `<div class="cs-achievement"><strong>${ach.name}</strong> - ${ach.desc}</div>`;
                });
                html += '</div>';
            }

            html += `
                        <div class="cs-initials-input">
                            <p class="cs-initials-label">ENTER YOUR INITIALS</p>
                            <div class="cs-initials-container">
                                <div class="cs-initial">
                                    <button class="cs-initial-btn" data-direction="up" data-index="0">▲</button>
                                    <input type="text" class="cs-initial-input" data-index="0" maxlength="1" value="A">
                                    <button class="cs-initial-btn" data-direction="down" data-index="0">▼</button>
                                </div>
                                <div class="cs-initial">
                                    <button class="cs-initial-btn" data-direction="up" data-index="1">▲</button>
                                    <input type="text" class="cs-initial-input" data-index="1" maxlength="1" value="A">
                                    <button class="cs-initial-btn" data-direction="down" data-index="1">▼</button>
                                </div>
                                <div class="cs-initial">
                                    <button class="cs-initial-btn" data-direction="up" data-index="2">▲</button>
                                    <input type="text" class="cs-initial-input" data-index="2" maxlength="1" value="A">
                                    <button class="cs-initial-btn" data-direction="down" data-index="2">▼</button>
                                </div>
                            </div>
                        </div>

                        <div class="cs-completion-actions">
                            <button class="cs-btn cs-submit-score-btn">SUBMIT SCORE</button>
                            <button class="cs-btn cs-new-game-btn">NEW GAME</button>
                        </div>
                    </div>
                </div>
            `;

            this.container.find('.cs-game-container').append(html);

            // Focus first initial input
            this.container.find('.cs-initial-input[data-index="0"]').focus();
        }

        navigateInitials(direction) {
            const btn = event.target.closest('.cs-initial-btn');
            const index = parseInt($(btn).data('index'));
            const input = this.container.find(`.cs-initial-input[data-index="${index}"]`);
            const currentChar = input.val().toUpperCase().charCodeAt(0) || 65;

            let newChar;
            if (direction === 'up') {
                newChar = currentChar === 90 ? 65 : currentChar + 1;
            } else {
                newChar = currentChar === 65 ? 90 : currentChar - 1;
            }

            input.val(String.fromCharCode(newChar));
        }

        submitScore() {
            const initials = this.container.find('.cs-initial-input')
                .map(function() { return $(this).val().toUpperCase(); })
                .get()
                .join('');

            if (initials.length !== 3 || !/^[A-Z]{3}$/.test(initials)) {
                alert('Please enter 3 letters for your initials.');
                return;
            }

            const self = this;

            $.ajax({
                url: csSudoku.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'cs_submit_score',
                    nonce: csSudoku.nonce,
                    initials: initials,
                    difficulty: this.difficulty,
                    time_seconds: this.timeElapsed,
                    mistakes: this.mistakes,
                    hints_used: this.hintsUsed
                },
                success: function(response) {
                    if (response.success) {
                        alert('Score submitted successfully!');
                        self.showStartMenu();

                        // Refresh scoreboard if visible
                        if ($('.cs-scoreboard').length) {
                            location.reload();
                        }
                    } else {
                        alert('Failed to submit score.');
                    }
                },
                error: function() {
                    alert('Connection error.');
                }
            });
        }

        updateUI() {
            // Update timer
            const minutes = Math.floor(this.timeElapsed / 60);
            const seconds = this.timeElapsed % 60;
            this.container.find('.cs-timer').text(
                `${minutes.toString().padStart(2, '0')}:${seconds.toString().padStart(2, '0')}`
            );

            // Update mistakes
            this.container.find('.cs-mistakes').text(
                `${this.mistakes}${this.strikesEnabled ? '/' + this.strikeLimit : ''}`
            );

            // Update hints
            this.container.find('.cs-hints').text(
                `${this.hintsUsed}${this.hintLimit > 0 ? '/' + this.hintLimit : ''}`
            );

            // Update cell highlighting
            this.container.find('.cs-cell').removeClass('cs-selected cs-highlight cs-same-number');

            if (this.selectedCell) {
                const { row, col } = this.selectedCell;
                const selectedValue = this.grid[row][col].value;

                // Highlight selected cell
                this.container.find(`.cs-cell[data-row="${row}"][data-col="${col}"]`).addClass('cs-selected');

                // Highlight row, column, and 3x3 box
                for (let i = 0; i < 9; i++) {
                    this.container.find(`.cs-cell[data-row="${row}"][data-col="${i}"]`).addClass('cs-highlight');
                    this.container.find(`.cs-cell[data-row="${i}"][data-col="${col}"]`).addClass('cs-highlight');
                }

                const boxRow = Math.floor(row / 3) * 3;
                const boxCol = Math.floor(col / 3) * 3;
                for (let r = boxRow; r < boxRow + 3; r++) {
                    for (let c = boxCol; c < boxCol + 3; c++) {
                        this.container.find(`.cs-cell[data-row="${r}"][data-col="${c}"]`).addClass('cs-highlight');
                    }
                }

                // Highlight same numbers
                if (selectedValue > 0) {
                    for (let r = 0; r < 9; r++) {
                        for (let c = 0; c < 9; c++) {
                            if (this.grid[r][c].value === selectedValue) {
                                this.container.find(`.cs-cell[data-row="${r}"][data-col="${c}"]`).addClass('cs-same-number');
                            }
                        }
                    }
                }
            }

            // Re-render grid content
            for (let row = 0; row < 9; row++) {
                for (let col = 0; col < 9; col++) {
                    const cell = this.grid[row][col];
                    const cellEl = this.container.find(`.cs-cell[data-row="${row}"][data-col="${col}"]`);

                    cellEl.html('');

                    if (cell.value > 0) {
                        cellEl.html(`<span class="cs-cell-value">${cell.value}</span>`);
                    } else if (cell.notes.length > 0) {
                        let notesHtml = '<div class="cs-cell-notes">';
                        for (let i = 1; i <= 9; i++) {
                            notesHtml += cell.notes.includes(i) ? `<span>${i}</span>` : '<span></span>';
                        }
                        notesHtml += '</div>';
                        cellEl.html(notesHtml);
                    }
                }
            }
        }

        startTimer() {
            const self = this;
            this.timerInterval = setInterval(function() {
                self.timeElapsed++;
                self.updateUI();
            }, 1000);
        }

        stopTimer() {
            if (this.timerInterval) {
                clearInterval(this.timerInterval);
                this.timerInterval = null;
            }
        }

        playSoundEffect(type) {
            // Hook for sound effects - developers can implement custom sounds
            $(document).trigger('cs-sound-' + type);
        }
    }

    // Initialize on page load
    $(document).ready(function() {
        $('.cs-sudoku-game').each(function() {
            new CyberpunkSudoku(this);
        });
    });

})(jQuery);
