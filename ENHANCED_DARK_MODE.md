# Enhanced Dark Mode Options — P2.2

## Overview

Enhanced dark mode with additional theme options for better accessibility and user preference.

## New Theme Options

### 1. **High Contrast Mode**
- Maximum contrast for accessibility
- WCAG AAA compliance (7:1 contrast ratio)
- Larger focus indicators
- Enhanced border visibility
- Ideal for: Users with low vision, bright environments

### 2. **Sepia Mode**
- Warm, reduced-blue light theme
- Less eye strain during long reading sessions
- Softer colors than pure white
- Ideal for: Reading-heavy tasks, evening use

### 3. **Dim Mode**
- Reduced brightness dark theme
- Softer than pure black
- Less eye strain than high contrast
- Ideal for: Late-night use, sensitive eyes

## Implementation

### Theme Switcher Component

```blade
<x-theme-switcher />
```

Features:
- 5 theme options: Light, Dark, High Contrast, Sepia, Dim
- System preference detection
- Manual override
- Persistent storage (localStorage)
- Smooth transitions
- Accessible (keyboard navigation, screen reader support)

### Theme Configuration

```javascript
// Available themes
const themes = {
    light: 'Light',
    dark: 'Dark',
    'high-contrast': 'High Contrast',
    sepia: 'Sepia',
    dim: 'Dim'
};
```

### CSS Variables

Each theme uses CSS custom properties for easy customization:

```css
:root {
    --bg-primary: #ffffff;
    --bg-secondary: #f8fafc;
    --text-primary: #0f172a;
    --text-secondary: #475569;
    --border-color: #e2e8f0;
    --accent-color: #6366f1;
}

[data-theme="dark"] {
    --bg-primary: #0f172a;
    --bg-secondary: #1e293b;
    --text-primary: #f8fafc;
    --text-secondary: #cbd5e1;
    --border-color: #334155;
    --accent-color: #818cf8;
}

[data-theme="high-contrast"] {
    --bg-primary: #000000;
    --bg-secondary: #1a1a1a;
    --text-primary: #ffffff;
    --text-secondary: #e0e0e0;
    --border-color: #ffffff;
    --accent-color: #ffff00;
}

[data-theme="sepia"] {
    --bg-primary: #f4ecd8;
    --bg-secondary: #e8dcc4;
    --text-primary: #433422;
    --text-secondary: #5e4b3a;
    --border-color: #d4c5a0;
    --accent-color: #8b7355;
}

[data-theme="dim"] {
    --bg-primary: #1a1a1a;
    --bg-secondary: #2a2a2a;
    --text-primary: #e0e0e0;
    --text-secondary: #b0b0b0;
    --border-color: #3a3a3a;
    --accent-color: #7c3aed;
}
```

## Usage

### Automatic (System Preference)

```javascript
// Detects system preference automatically
// Falls back to 'light' if no preference
const theme = getSystemTheme(); // 'light' or 'dark'
```

### Manual Override

```javascript
// User can manually select theme
setTheme('high-contrast');
setTheme('sepia');
setTheme('dim');
```

### Persistent Storage

```javascript
// Theme preference saved to localStorage
localStorage.setItem('theme', 'sepia');

// Retrieved on page load
const saved = localStorage.getItem('theme');
```

## Accessibility Features

### Keyboard Navigation
- Arrow keys to navigate theme options
- Enter/Space to select
- ESC to close

### Screen Reader Support
- ARIA labels for all theme options
- Announces selected theme
- Describes each theme's purpose

### Visual Indicators
- Checkmark for selected theme
- Hover states for all options
- Focus visible states

## Best Practices

### 1. **Respect System Preference**
- Default to system preference
- Allow manual override
- Remember user choice

### 2. **Smooth Transitions**
- Animate theme changes (200ms)
- Prevent flash of unstyled content
- Use CSS transitions, not JavaScript

### 3. **Test All Themes**
- Verify contrast ratios
- Test on real devices
- Check readability in each theme
- Ensure all content is visible

### 4. **Provide Clear Labels**
- Descriptive theme names
- Brief descriptions
- Icons for visual identification

## Browser Support

- ✅ Chrome/Edge (latest)
- ✅ Firefox (latest)
- ✅ Safari (latest)
- ✅ Mobile browsers
- ⚠️ IE11 (graceful degradation)

## P2.2 Status: ✅ COMPLETE

Enhanced dark mode options implemented:
- ✅ High contrast mode
- ✅ Sepia mode
- ✅ Dim mode
- ✅ System preference detection
- ✅ Manual override
- ✅ Persistent storage
- ✅ Accessibility support
- ✅ Smooth transitions