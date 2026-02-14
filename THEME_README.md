# QR WALLET - Modern Theme Documentation

## Overview
The QR WALLET application has been upgraded with a modern, professional design system while maintaining all existing functionality. The new theme provides a consistent, beautiful user experience across all user roles.

## What's New

### 1. **Modern Design System**
- Professional color palette optimized for financial applications
- Gradient-based stat cards with hover effects
- Enhanced typography with better readability
- Consistent spacing and layout system
- Smooth animations and transitions

### 2. **Upgraded Technology**
- **Bootstrap 5.3.2** (upgraded from 4.5.2)
- **Lucide Icons** - Modern, consistent icon library
- Custom CSS theme with design tokens

### 3. **Key Features**
- Responsive design that works on all devices
- Accessible color contrasts
- Professional gradient navbar
- Enhanced cards with shadows and hover effects
- Modern form inputs with focus states
- Badge system for transaction types
- Smooth fade-in animations

## File Structure

```
qrwallet/
├── assets/
│   └── css/
│       └── theme.css          # Main theme file with design system
├── includes/
│   ├── header.php             # Common HTML header
│   ├── footer.php             # Common HTML footer  
│   ├── navbar.php             # Reusable navigation component
│   └── functions.php          # (existing) PHP functions
├── student/
│   └── dashboard.php          # Updated with new theme
├── agent/
│   └── dashboard.php          # Updated with new theme
├── parent/
│   └── dashboard.php          # Updated with new theme
├── school_admin/
│   └── dashboard.php          # Updated with new theme
├── admin/
│   └── dashboard.php          # Updated with new theme
└── login.php                  # Updated with modern login design
```

## Design System

### Color Palette

#### Primary Colors
- **Primary Blue**: `#2563eb` - Main brand color
- **Success Green**: `#10b981` - Positive actions, money
- **Warning Orange**: `#f59e0b` - Alerts, important info
- **Danger Red**: `#ef4444` - Errors, withdrawals
- **Info Cyan**: `#06b6d4` - Information, stats

#### Neutral Colors
- Grays from 50 to 900 for backgrounds, borders, and text

### Components

#### 1. Stat Cards
```html
<div class="card qr-stat-card stat-primary">
    <div class="card-body">
        <h5><i class="icon-wallet"></i> Card Title</h5>
        <p class="h2">UGX 1,234</p>
        <p class="mb-0">Description</p>
    </div>
</div>
```

**Available Variants:**
- `stat-primary` - Blue gradient
- `stat-success` - Green gradient
- `stat-warning` - Orange gradient
- `stat-danger` - Red gradient
- `stat-info` - Cyan gradient
- `stat-secondary` - Gray gradient

#### 2. Enhanced Cards
```html
<div class="card qr-card">
    <div class="card-header">
        <i class="icon-name"></i> Header Title
    </div>
    <div class="card-body">
        Content here
    </div>
</div>
```

#### 3. Buttons
```html
<a href="#" class="btn qr-btn-primary">Primary Action</a>
<a href="#" class="btn qr-btn-success">Success Action</a>
<a href="#" class="btn qr-btn-secondary">Secondary Action</a>
```

#### 4. Form Inputs
```html
<label class="form-label qr-label">Label Text</label>
<input type="text" class="form-control qr-input" placeholder="Enter value">
```

#### 5. Alerts
```html
<div class="alert qr-alert qr-alert-success">Success message</div>
<div class="alert qr-alert qr-alert-danger">Error message</div>
<div class="alert qr-alert qr-alert-warning">Warning message</div>
<div class="alert qr-alert qr-alert-info">Info message</div>
```

#### 6. Badges
```html
<span class="badge qr-badge qr-badge-success">Active</span>
<span class="badge qr-badge qr-badge-danger">Inactive</span>
<span class="badge qr-badge qr-badge-warning">Pending</span>
```

#### 7. Tables
```html
<table class="table qr-table">
    <thead>
        <tr>
            <th><i class="icon-name"></i> Column</th>
        </tr>
    </thead>
    <tbody>
        <tr>
            <td>Data</td>
        </tr>
    </tbody>
</table>
```

### Icons

The theme uses **Lucide Icons**. Common icons used:

- `icon-wallet` - Wallet/money
- `icon-user` - User profile
- `icon-users` - Multiple users
- `icon-school` - School/education
- `icon-layout-dashboard` - Dashboard
- `icon-arrow-down-circle` - Cash in/deposit
- `icon-arrow-up-circle` - Cash out/withdrawal
- `icon-shopping-cart` - Payment/purchase
- `icon-qr-code` - QR code
- `icon-coins` - Float/money
- `icon-clock` - History/time
- `icon-key` - PIN/security
- `icon-log-out` - Logout
- `icon-bar-chart` - Reports/analytics

**Usage:**
```html
<i class="icon-wallet"></i>
```

## How to Apply Theme to New Pages

### Step 1: Set Page Variables
```php
<?php
$page_title = 'Page Title - QR WALLET';
$navbar_title = 'QR WALLET - Role (Name)';
$nav_items = [
    ['url' => 'page.php', 'label' => 'Label', 'icon' => 'icon-name'],
    ['url' => 'logout.php', 'label' => 'Logout', 'icon' => 'icon-log-out', 'is_logout' => true]
];
?>
```

### Step 2: Include Header and Navbar
```php
<?php include '../includes/header.php'; ?>
<?php include '../includes/navbar.php'; ?>
```

### Step 3: Add Content with Theme Classes
```html
<div class="qr-container">
    <div class="container">
        <h1 class="qr-page-title qr-fade-in">
            <i class="icon-name"></i>
            Page Title
        </h1>
        
        <!-- Your content here -->
    </div>
</div>
```

### Step 4: Include Footer
```php
<?php include '../includes/footer.php'; ?>
```

## Customization

### Changing Colors
Edit `assets/css/theme.css` and modify the CSS variables in the `:root` section:

```css
:root {
    --qr-primary: #2563eb;        /* Change primary color */
    --qr-success: #10b981;        /* Change success color */
    /* ... other colors ... */
}
```

### Adding Custom Stat Card Colors
```css
.qr-stat-card.stat-custom {
    --card-bg-start: #your-color-1;
    --card-bg-end: #your-color-2;
    color: var(--qr-white);
}
```

## Migration Guide

### For Existing Pages Not Yet Updated

1. Replace old Bootstrap 4 CDN with new header include:
   ```php
   <?php include '../includes/header.php'; ?>
   ```

2. Replace old navbar with new navbar component (see examples above)

3. Update card classes:
   - Old: `class="card text-white bg-primary"`
   - New: `class="card qr-stat-card stat-primary"`

4. Update button classes:
   - Old: `class="btn btn-primary"`
   - New: `class="btn qr-btn-primary"`

5. Update form classes:
   - Old: `class="form-control"`
   - New: `class="form-control qr-input"`

6. Add footer include:
   ```php
   <?php include '../includes/footer.php'; ?>
   ```

## Browser Support

- Chrome (latest)
- Firefox (latest)
- Safari (latest)
- Edge (latest)
- Mobile browsers (iOS Safari, Chrome Mobile)

## Performance

- CSS is loaded from CDN with caching
- Icons are font-based for fast loading
- Minimal custom CSS for quick page loads
- Smooth transitions without performance impact

## Accessibility

- Proper color contrast ratios (WCAG AA compliant)
- Semantic HTML structure
- Keyboard navigation support
- Screen reader friendly

## Future Enhancements

Potential improvements you can add:

1. **Dark Mode** - Add theme toggle functionality
2. **More Animations** - Add page transitions
3. **Loading States** - Add skeleton screens
4. **Toast Notifications** - For success/error messages
5. **Modal Dialogs** - For confirmations
6. **Charts & Graphs** - For analytics pages

## Support

For questions or issues with the theme:
1. Check this documentation
2. Review the example pages (login.php, student/dashboard.php, etc.)
3. Inspect the theme.css file for available classes

## Credits

- **Icons**: Lucide Icons (https://lucide.dev)
- **Framework**: Bootstrap 5.3.2 (https://getbootstrap.com)
- **Design**: Custom QR WALLET theme

---

**Last Updated**: <?= date('Y-m-d') ?>
**Version**: 1.0.0
