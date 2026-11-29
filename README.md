# TLDers Hosting Affiliates

Hosting provider directory with plans, pricing, coupons and affiliate program management for WordPress.

**Requires:** [TLDers Core](https://github.com/tlderscom/tlders-core-wordpress), which must be installed and active first.
**Works with:** [TLDers Affiliate Link Manager](https://github.com/tlderscom/tlders-affiliate-links-wordpress) (optional), which gives every provider a tracked `/go/provider` link with click counts.

**Requirements:** WordPress 6.5+, PHP 8.0+.

## Features
- **Hosting Providers** post type, at `/hosting/provider-name/` with an archive at `/hosting/`. Each provider has a logo, description, hosting types (Shared, WordPress, VPS, Cloud, Dedicated, Reseller) and feature tags.
- **Provider fields:**
  - Plans: starting and renewal price, currency, billing period, money-back days, uptime guarantee, storage, free domain/SSL/migration, coupon code and offer.
  - Company: website, editorial rating, year founded, headquarters, data centers, support channels.
  - Affiliate program (private, never shown publicly or in the REST API): affiliate URL, network, commission, cookie length, notes.
- **Tracked links:** with the Link Manager active, saving a provider creates or updates its `/go/` link, and admin shows its click count.
- **Affiliate programs overview** at **TLDers → Hosting Settings**: network, commission, cookie, missing affiliate URLs and clicks for every provider.
- A **key facts box** on each provider page (above or below the content, or off).
- Affiliate buttons get `rel="sponsored nofollow noopener"` automatically.

## Shortcodes

| Shortcode | Output |
|---|---|
| `[tlders_hosts]` | Provider directory as cards, with search, type filter and sort |
| `[tlders_hosts layout="table"]` | Comparison table |
| `[tlders_hosts type="vps,cloud" feature="free-ssl" limit="5" orderby="price"]` | Filtered list. `orderby` is `rating` (default), `price`, `title` or `menu_order` |
| `[tlders_hosts ids="12,7,30" filters="no"]` | Hand-picked providers in a fixed order |
| `[tlders_host slug="bluehost"]` | One provider card |
| `[tlders_host slug="bluehost" show="button" text="Get 70% off"]` | Just the affiliate button |
| `[tlders_host slug="bluehost" show="price"]` | "from $2.95/mo" |
| `[tlders_host slug="bluehost" show="rating"]` | Star rating |
| `[tlders_host slug="bluehost" show="coupon"]` | Coupon with a copy button |
| `[tlders_host slug="bluehost" show="facts"]` | Key facts box |

## For developers
Other TLDers hosting plugins read providers through `TLDers\Hosting\Provider`:

```php
$provider  = TLDers\Hosting\Provider::find( 'bluehost' );            // array|null
$providers = TLDers\Hosting\Provider::query( [ 'type' => 'vps', 'orderby' => 'price' ] );
```

Filters: `tlders_host_fields` (add fields), `tlders_host_data` (change provider data), `tlders_currency_symbols`.

## Install
Copy this folder to `wp-content/plugins/tlders-hosting-affiliates/` (the folder must be named `tlders-hosting-affiliates`), or zip it and upload it in **Plugins → Add New → Upload**. Then activate it.
