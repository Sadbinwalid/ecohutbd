# Eco হাট BD — WooCommerce theme

A WordPress + WooCommerce theme for **Eco হাট BD** (date palm jaggery from Jhenaidah). The front
page is a single-screen, Bangla-first ordering experience. Customers add any mix of products with a
− / + kg stepper on each one, enter a mobile number and address, and confirm a cash-on-delivery order.

![Desktop walkthrough](docs/walkthrough-desktop.gif)

| Mobile | Product info pop-up |
|---|---|
| ![Mobile walkthrough](docs/walkthrough-mobile.gif) | ![Product info](docs/screenshots/product-info-mobile.png) |

---

## Install on a WordPress site

1. Requirements: WordPress 6.5+, PHP 7.4+, **WooCommerce 8+** (installed and active).
2. Download **[`dist/ecohaat.zip`](dist/ecohaat.zip)**.
3. WordPress admin → **Appearance → Themes → Add New → Upload Theme**. Choose `ecohaat.zip`, install, then activate.
4. Optional: click **Import sample products** in the admin notice. It creates the jaggery catalogue
   (Patali, Jhola, Chocolate, Danadar at 1 / 2 / 3 kg), hidden Honey and Ghee categories, BDT
   currency, kg weights, and Cash on Delivery.
5. **Appearance → Customize → Eco হাট BD**:
   - Set your phone, WhatsApp, Facebook, YouTube and Instagram links.
   - Upload a real photo for the image card.
   - Review the offers and delivery charge.

## What the front page does

| Area | Behaviour |
|---|---|
| Utility bar | Thin dark-green bar above the header with the editable tagline ("Freshness you can trust, Quality you'll love."), centred. |
| Header | Logo, location (Jhenaidah), EN/বাং switch, phone number, WhatsApp icon, "Order now". |
| Left column | Headline and copy; "starts at" price with a cash-on-delivery tag; 3 key points; image card with, on top of the image, the ★ rating (from Facebook when connected) linking to the Facebook reviews, rotating review quotes, the caption title and Facebook / YouTube / Instagram icons; bulk-order box with a copyable phone number and a "Call us" button. |
| Order panel header | Title, "pay on delivery" note and the "Free delivery from 3 kg" pill. |
| 1. Choose products | Every product row has its price per pack (e.g. ৳690 / 1 kg) and its own − / + stepper, so any mix can be ordered (e.g. 2 kg Patali + 1 kg Jhola). Large, easy-to-read rows (name and "৳690 / 1 kg" at 16 px+, big − / + buttons). Rows with a quantity turn green; a dark chip beside the delivery pill shows the total weight and the products amount (after discount), e.g. "Total 3 kg · ৳1,773". At 5 kg a highlighted notice appears below it: "Ordering more than 5 kg? Get a quotation." with a "Call us" button (phone; WhatsApp if no phone is set). Above 5 kg the same yellow banner reassures the customer instead — "Nothing is wrong — orders over 5 kg are confirmed by phone. Call us for a quotation." — and online booking pauses. With several category tabs, quantities are kept across tabs and each tab shows a count badge. Each product has an ⓘ button that opens an info-only pop-up (image, short text, details); it becomes a bottom sheet on mobile. The delivery pill switches between "৳120" and "free". |
| 2. Your details | Opens after the first quantity change and can be collapsed. Mobile number and address are required; name and special instructions are optional. |
| Summary | One line per product, a yellow discount line, delivery (struck through when free), and an "add 1 kg more for …" nudge. |
| Confirm | Stays inactive until at least one product is added and a valid BD mobile number and an address are entered. Creates one on-hold WooCommerce order with a line per product and shows "our team will call you within 24 hours". |
| Bulk | More than 5 kg in total → ordering is blocked and the customer is sent to WhatsApp (message lists the products) or a call for a quote. |
| Mobile | Ordering comes first, then the image and bulk box. A sticky total + confirm bar appears. |

## Managing content (no code changes)

| What | Where |
|---|---|
| Products, sizes, prices, stock, images | WooCommerce products. Variable products with the "Pack size" attribute; **weights must be set** (they drive offers and the bulk rule). The panel orders each product in its lightest in-stock pack (normally 1 kg), so the stepper counts kg. Featured image and description feed the info pop-up. |
| Bangla product texts | Product edit screen → **Hero ordering panel** box: Bangla name, short description, pop-up details, optional add-ons. |
| Which categories show | Products → Categories → *Show as a tab in the hero ordering panel*. One category shows in the panel header; two or more become tabs. |
| Hero copy (EN + BN), price tag, key points, image, rating | Customize → Eco হাট BD → **Hero content** |
| Trust strip | Customize → Eco হাট BD → **Trust strip** |
| Utility bar tagline (EN + BN), show/hide | Customize → Eco হাট BD → **Utility bar** |
| Facebook rating & reviews, fallback rating, hand-picked reviews | Customize → Eco হাট BD → **Facebook reviews** (see below) |
| Phone, WhatsApp, email, location, social links | Customize → Eco হাট BD → **Business contact** |
| Offers, delivery charge, bulk limit, booking mode, Add-to-cart button, default language | Customize → Eco হাট BD → **Ordering & delivery** |

**Quantity offers** are one line per tier, as `min KG | discount % | free delivery`. The default is
`2 | 10 | no` and `3 | 10 | yes`. They apply to the **total order weight across all products**, so 1 kg Patali + 1 kg Jhola + 1 kg Chocolate earns
the 3 kg offer. The discount is taken off the whole goods subtotal and delivery is charged once.

**Facebook reviews:** the image card shows your Facebook Page rating and its latest positive written
recommendations, read through the Graph API and cached (6 hours by default). To connect, a Page admin
creates an app in Meta for Developers, gets a Page access token with `pages_read_user_content` and
`pages_read_engagement` in the Graph API Explorer, exchanges it for a long-lived token, and pastes it into
Customize → Eco হাট BD → Facebook reviews (the Page ID is taken from the Facebook page URL if left blank).
The section shows whether the last check worked. Until then — or if Facebook is unreachable — the manual
rating and any hand-picked reviews (`Name | Review`, one per line) are shown; nothing is made up.
Filters: `ecohaat_reviews`, `ecohaat_facebook_api_version`.

**Booking mode:**
- *Order request* (default) creates a WooCommerce order directly: status On hold, payment Cash on
  delivery, with product, discount, delivery and customer note. Stock is reduced and admin emails go out.
- *WooCommerce checkout* adds the item to the cart and redirects to checkout with the details prefilled.

## Project structure

```
ecohaat/                         The WordPress theme (this folder is what gets zipped)
├── style.css                    Theme header (name, version, requirements)
├── functions.php                Loads the modules in inc/ — start reading here
├── readme.txt                   WordPress-format readme
├── screenshot.png               Theme thumbnail (1200×900)
├── header.php / footer.php      Header (logo, location, language, call, WhatsApp, CTA) / closing tags
├── front-page.php               Hero + trust strip
├── index.php, woocommerce.php   Fallbacks for cart, checkout, shop and other pages
├── inc/                         PHP modules, one concern each
│   ├── i18n.php                 Language detection (?lang=, cookie, Polylang/WPML), digit helpers
│   ├── icons.php                Inline SVG icon library
│   ├── settings.php             Customizer settings + helpers (texts, contact, socials, offers, zones)
│   ├── facebook.php             Facebook Page rating + reviews (Graph API, cached) with manual fallback
│   ├── setup.php                Theme supports, CSS/JS enqueue, JS config + UI strings, logo
│   ├── term-meta.php            Category "show in panel"/icon/Bangla name; Bangla names for sizes
│   ├── product-meta.php         Product box: Bangla fields, pop-up details, add-ons
│   ├── catalog.php              Builds the panel catalog from WooCommerce data
│   ├── pricing.php              Server-side quote for one or more products: offers, delivery, bulk, nudge
│   ├── cart.php                 Cart fees (offers, delivery, add-ons), checkout prefill, order meta
│   ├── ajax.php                 ?wc-ajax= endpoints: quote, add to cart, book order (+ validation)
│   └── demo.php                 Sample-content importer
├── template-parts/hero/         hero.php, intro.php (left column), order-panel.php, trust-strip.php
├── assets/
│   ├── css/main.css             All styles: tokens at the top, then components, then responsive rules
│   ├── js/order-panel.js        Panel controller (vanilla JS): rendering, quote, pop-up, validation
│   └── img/                     logo.png, story-placeholder.svg (replace via Customizer)
└── languages/                   ecohaat.pot + bn_BD.po/.mo/.l10n.php (generated — do not edit by hand)

tools/
├── extract.py                   Finds every translatable string in the theme
├── build_i18n.py                Bangla dictionary → .pot/.po/.mo/.l10n.php (fails on missing strings)
└── package.sh                   Rebuilds translations and creates dist/ecohaat.zip

dev/                             Local WordPress for development and tests (not part of the theme)
├── blueprint.json               WordPress Playground setup: WooCommerce + theme + sample data
├── e2e.mjs                      Front-end end-to-end tests (81 checks)
├── e2e-backend.mjs              Add-to-cart / checkout-mode tests (9 checks)
├── shoot.mjs                    Screenshots at several viewport sizes
├── walkthrough.mjs              Records the GIFs in docs/ and the theme screenshot
└── zip-test/blueprint.json      Installs dist/ecohaat.zip into a clean WordPress

docs/                            GIF walkthroughs, screenshots, original brand logo
dist/ecohaat.zip                 Installable theme
```

### Request flow

```
order-panel.js ──POST ?wc-ajax=ecohaat_quote──────▶ ajax.php → pricing.php (WooCommerce prices + offers)
               ──POST ?wc-ajax=ecohaat_book_order─▶ ajax.php → validate → pricing.php → WC order (on-hold, COD)
               ──POST ?wc-ajax=ecohaat_add_to_cart▶ ajax.php → WC cart → cart.php fees (offer, delivery)
```

Each request carries the order as `items[n][product_id|variation_id|quantity|addons][]` plus `zone`
(the older single-item `product_id` / `variation_id` / `quantity` fields are still accepted). The quote
returns one entry per product in `lines` with order-level totals. The browser shows an instant estimate
and then the server quote; prices sent from the browser are ignored. Extension hooks: `ecohaat_quote`, `ecohaat_panel_catalog`, `ecohaat_price_tiers`,
`ecohaat_delivery_zones`, `ecohaat_social_links`, `ecohaat_order_request_status`,
`ecohaat_order_request_created`, `ecohaat_phone_pattern`, `ecohaat_bulk_threshold`,
`ecohaat_text_fields`, `ecohaat_icons`, `ecohaat_fonts_url`.

## Development

```bash
cd dev && npm install
npx wp-playground-cli server --port 9400 --php 8.2 \
  --mount=$PWD/../ecohaat:/wordpress/wp-content/themes/ecohaat --blueprint=./blueprint.json
# → http://127.0.0.1:9400  (admin / password; the local site is reset on every start)

node e2e.mjs && node e2e-backend.mjs   # run against a freshly started server
node walkthrough.mjs                   # regenerate GIFs + screenshot.png
bash ../tools/package.sh               # rebuild translations and dist/ecohaat.zip
```

After editing any translatable string, add its Bangla to `tools/build_i18n.py` and run `package.sh`.
The build fails if a translation is missing.

## Before going live

- Replace the placeholder phone (`+880 1700-000000`), WhatsApp, email, YouTube and Instagram links
  (Facebook defaults to facebook.com/ecohaatbd51).
- Connect Facebook reviews (Customize → Eco হাট BD → Facebook reviews), or set the fallback rating.
- Upload a real making-process photo (Customize → Hero content → Hero image).
- Replace the sample products and prices with the real catalogue, and set the variation weights.
- Fonts load from Google Fonts. Filter `ecohaat_fonts_url` to self-host them.
