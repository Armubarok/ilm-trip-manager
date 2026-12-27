# ILM Tours Trip Management

A WordPress plugin for managing Trip Packages, Destinations, Hotels, Galleries, Registrations, and Payment Entries for ILM Tours. Designed to replace the ACF + Fluent Forms setup with native WordPress structures and Elementor compatibility.

## Key Features

- **Native Custom Post Types (CPTs)** — Manages `trip-packages`, `destination`, and `hotel` directly from WordPress Admin.
- **Custom Meta & Payment Tables** — Dedicated `{prefix}ilm_payment_entries` table for storing payment requests and entries cleanly.
- **ACF Compatibility Layer** — `class-ilm-acf-compat.php` keeps existing Elementor layouts working seamlessly without requiring ACF.
- **Gallery Admin** — Manage trip media galleries directly within the plugin admin panel.
- **Email Notifications** — Built-in email utility for registration and payment workflows.
- **Migration Tool** — `tools/class-ilm-migration.php` helps migrate legacy data into the new plugin schema.

## Directory Structure

```text
ilm-trip-manager/
├── ilm-trip-manager.php                 # Entry point, PSR-like autoloader & activation hooks
├── admin/
│   ├── class-ilm-admin.php              # Admin menus & settings pages
│   ├── class-ilm-gallery-admin.php      # Gallery management UI
│   └── class-ilm-payment-entries-list.php # Payment entries list table
├── frontend/
│   └── class-ilm-shortcodes.php         # Registration & payment form shortcodes
├── includes/
│   ├── class-ilm-acf-compat.php         # Elementor field compatibility layer
│   ├── class-ilm-core.php               # Plugin bootstrap & hook registration
│   ├── class-ilm-cpt.php                # CPT registration (trip-packages, destination, hotel)
│   ├── class-ilm-db.php                 # Custom database table creation & queries
│   ├── class-ilm-email.php              # Email notification utility
│   ├── class-ilm-gallery.php            # Gallery data logic
│   ├── class-ilm-meta.php               # Custom metadata handling
│   └── class-ilm-payment.php            # Payment recording logic
└── tools/
    └── class-ilm-migration.php          # Legacy data migration helper
```

## Requirements & Installation

- WordPress with PHP 7.4+ (PHP 8.0+ recommended)

Installation steps:
1. Upload the `ilm-trip-manager` folder to `/wp-content/plugins/`.
2. Activate the plugin from the **Plugins** screen in WordPress Admin.
3. On activation, custom database tables are created automatically and rewrite rules are flushed.

## Usage

- **Trips, Destinations, Hotels** — Manage items under the **ILM Tours** menu in WordPress Admin.
- **Payment Settings** — Configure your Stripe link and office location under **ILM Tours → Settings**.
- **Registration Document** — Upload the global registration PDF under **ILM Tours → Settings**.

### Shortcodes

| Shortcode | Description |
| --- | --- |
| `[ilm_registration_form]` | Renders the trip registration form button/link |
| `[ilm_payment_form]` | Renders the payment selection and confirmation form |

### Customizing the PayNow Logo

The PayNow logo URL is not hardcoded to a staging domain. Override it using the `ilm_trip_paynow_logo_url` filter in your theme or custom plugin:

```php
add_filter( 'ilm_trip_paynow_logo_url', function () {
    return 'https://your-domain.com/path/to/paynow-logo.png';
} );
```

## Security Notes

- No API credentials, production payment links, or sensitive data are stored in this repository.
- All environment-specific configuration (such as Stripe payment links and office addresses) is managed through WordPress Admin settings.
