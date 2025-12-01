# Cyberpunk Sudoku WordPress Plugin

A fully-featured, cyberpunk-styled Sudoku game plugin for WordPress with arcade scoring, global leaderboards, and modern gameplay features.

## Features

### Core Gameplay
- **Standard 9x9 Sudoku** with digits 1-9
- **Four difficulty levels**: Easy, Medium, Hard, Expert
- **Pencil marks/candidate notes** per cell
- **Hint system** with configurable limits
- **3-strikes mode** (optional) - game over after X mistakes
- **Timer** tracking gameplay duration
- **Mobile-friendly** with touch support and responsive layout
- **Keyboard controls** for desktop users

### Scoring & Leaderboard
- **Dynamic scoring system** based on:
  - Speed (faster = higher score)
  - Accuracy (fewer mistakes = higher score)
  - Difficulty level (harder = higher base score)
  - Hints used (penalty per hint)
- **Arcade-style 3-letter initials** entry
- **Global high-score leaderboard**
- **Persistent scores** across games
- **Multiple leaderboard views** (all difficulties or filtered)

### Achievements System
Built-in achievements including:
- **Quantum Clairvoyant** - Perfect run (0 mistakes, 0 hints)
- **Neon Overclock** - Complete in under 3 minutes
- **Ghost in the Grid** - Never tap the same cell twice
- **Black ICE Breaker** - Win expert mode with 3-strikes enabled
- And more...

### Cyberpunk Aesthetic
- **Dark neon color scheme** with customizable accent colors
- **Glitch effects** and animations
- **Futuristic fonts** (Orbitron, Rajdhani)
- **Smooth transitions** and hover effects
- **Sound effect hooks** for custom audio implementation

## Installation

1. Upload the `cyberpunk-sudoku` folder to `/wp-content/plugins/`
2. Activate the plugin through the 'Plugins' menu in WordPress
3. Configure settings in **WordPress Admin → Cyberpunk Sudoku**
4. Use shortcodes to display the game on your site

## Usage

### Shortcodes

#### Display the Game
```
[cyberpunk_sudoku]
```

With custom difficulty:
```
[cyberpunk_sudoku difficulty="hard"]
```

With strikes disabled:
```
[cyberpunk_sudoku strikes="0"]
```

Hide the scoreboard below the game:
```
[cyberpunk_sudoku show_scoreboard="0"]
```

#### Display Leaderboard Only
```
[cyberpunk_sudoku_scoreboard]
```

Show top 10 only:
```
[cyberpunk_sudoku_scoreboard limit="10"]
```

Filter by difficulty:
```
[cyberpunk_sudoku_scoreboard difficulty="expert"]
```

### Keyboard Controls (Desktop)

- **1-9**: Place number in selected cell
- **Arrow Keys**: Navigate grid
- **Delete/Backspace**: Erase cell
- **N**: Toggle note mode
- **H**: Use hint

## Admin Settings

Access settings at **WordPress Admin → Cyberpunk Sudoku → Settings**

### Game Settings
- **Default Difficulty**: Easy, Medium, Hard, or Expert
- **Enable 3-Strikes Mode**: Toggle game-over on mistakes
- **Number of Strikes**: Configurable mistake limit (1-9)
- **Hint Limit**: Maximum hints per game (0 = unlimited)

### Scoreboard Settings
- **Leaderboard Size**: Number of top scores to display (5-100)

### Theme Settings
- **Accent Color**: Customize the neon highlight color
- **Theme Variant**: Dark (default), Light, or Neon Intense

### Features
- **Enable Sound Effects**: Hooks for custom sound implementation
- **Enable Achievements**: Toggle achievement tracking
- **Enable Daily Puzzle**: (Coming soon) Shared daily puzzles

## Database Tables

The plugin creates three custom tables:

1. **wp_cs_scores** - Stores all game scores
2. **wp_cs_achievements** - Tracks earned achievements
3. **wp_cs_user_stats** - Stores user statistics

## Technical Details

### File Structure
```
cyberpunk-sudoku/
├── cyberpunk-sudoku.php          # Main plugin file
├── includes/
│   ├── class-cs-activator.php    # Database setup
│   ├── class-cs-admin.php        # Admin interface
│   ├── class-cs-rest.php         # API endpoints
│   ├── class-cs-sudoku-generator.php  # Puzzle generation
│   └── class-cs-scoreboard.php   # Score handling
├── public/
│   ├── js/
│   │   └── cs-sudoku.js          # Front-end game logic
│   └── css/
│       └── cs-style.css          # Cyberpunk styles
└── templates/
    ├── game.php                   # Game template
    └── scoreboard.php             # Scoreboard template
```

### API Endpoints

#### REST API
- `GET /wp-json/cyberpunk-sudoku/v1/puzzle/{difficulty}` - Generate puzzle
- `POST /wp-json/cyberpunk-sudoku/v1/score` - Submit score
- `GET /wp-json/cyberpunk-sudoku/v1/leaderboard` - Get leaderboard
- `POST /wp-json/cyberpunk-sudoku/v1/hint` - Get hint

#### AJAX Actions
- `cs_generate_puzzle` - Generate new puzzle
- `cs_submit_score` - Submit score to leaderboard
- `cs_get_scores` - Retrieve top scores
- `cs_get_hint` - Get hint for selected cell

### Puzzle Generation Algorithm

The plugin uses a sophisticated Sudoku generation algorithm:

1. **Fill diagonal 3x3 boxes** with random valid numbers
2. **Use backtracking** to fill remaining cells
3. **Remove numbers** based on difficulty level:
   - Easy: 35-40 removed (41-46 given)
   - Medium: 45-50 removed (31-36 given)
   - Hard: 52-56 removed (25-29 given)
   - Expert: 57-60 removed (21-24 given)
4. **Validate unique solution** for each puzzle

### Scoring Formula

```
base = difficultyMultiplier × 1000
  - Easy: 1.0
  - Medium: 1.5
  - Hard: 2.0
  - Expert: 3.0

timeFactor = max(0.2, 1.5 - (timeSeconds / 600))
mistakePenalty = mistakes × 50
hintPenalty = hintsUsed × 100

finalScore = round((base × timeFactor) - mistakePenalty - hintPenalty)
```

## Customization

### Sound Effects

The plugin emits JavaScript events for sound effects:

```javascript
$(document).on('cs-sound-place', function() {
    // Play number placement sound
});

$(document).on('cs-sound-mistake', function() {
    // Play error sound
});

$(document).on('cs-sound-hint', function() {
    // Play hint sound
});

$(document).on('cs-sound-complete', function() {
    // Play completion sound
});
```

### Custom Styling

Override default styles by targeting these CSS classes:
- `.cs-sudoku-game` - Main container
- `.cs-grid` - Sudoku grid
- `.cs-cell` - Individual cells
- `.cs-number-pad` - Number input pad
- `.cs-scoreboard-table` - Leaderboard table

### Color Customization

Modify CSS variables in your theme:

```css
:root {
    --cs-bg-dark: #050612;
    --cs-accent-green: #00ff9f;
    --cs-accent-cyan: #00d9ff;
    --cs-accent-magenta: #ff006e;
    --cs-accent-purple: #8b5cf6;
}
```

## Browser Support

- Chrome/Edge 90+
- Firefox 88+
- Safari 14+
- Mobile browsers (iOS Safari, Chrome Mobile)

## Requirements

- WordPress 5.0 or higher
- PHP 7.2 or higher
- MySQL 5.6 or higher

## Credits

Developed by OmniAlive
Based on the Cyberpunk Sudoku WordPress Plugin Outline

## License

GPL-2.0+

## Support

For issues and feature requests, please use the GitHub repository issue tracker.

## Changelog

### Version 1.0.0
- Initial release
- Full Sudoku gameplay with 4 difficulty levels
- Pencil marks and hints
- 3-strikes mode
- Global leaderboard with arcade-style scoring
- Achievement system
- Cyberpunk UI theme
- Mobile-responsive design
- Keyboard controls
- WordPress admin settings
- REST API and AJAX endpoints
