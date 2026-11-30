# Changelog

## 1.3.0 — 2026-11-30

- Utility bar above the header with the editable, centred tagline (EN + BN, default "Freshness you can
  trust, Quality you'll love."); can be switched off in the Customizer. The header keeps the phone number
  and WhatsApp next to "Order now".
- Order panel: bigger, easier-to-read product cards and steppers (for older customers); at 5 kg a
  highlighted "Ordering more than 5 kg? Get a quotation." notice with a "Call us" button, which
  above 5 kg explains that larger orders are confirmed by phone (replaces the old bulk alert);
  "Your details" title matches "Choose products"; larger total chip.
- Left column: larger "Starts at" price.
- Facebook reviews: the Page rating, review count and latest positive recommendations are read from the
  Graph API (Page access token in Customize → Eco হাট BD → Facebook reviews), cached, with a status line in
  the Customizer. Falls back to the manual rating and hand-picked reviews when not connected.
- Image card: rating pill, rotating review quotes, caption title and Facebook / YouTube / Instagram icons now
  sit on the image; the "See how we make it" button and the separate rating/social row are removed.
- Facebook links default to facebook.com/ecohaatbd51.
- Order panel: category label above the title removed; "Choose products" title is larger; the price line
  under added products is gone — a "Total 3 kg · ৳1,773" chip now sits beside the delivery pill.

## 1.2.0 — 2026-11-30

- Order several products at once: "Choose product" and "Size & quantity" are merged into one step,
  "Choose products", where every product has its own − / + kg stepper (e.g. 2 kg Patali + 1 kg Jhola).
  Rows with a quantity are highlighted with their line total; the step header shows the total weight;
  category tabs keep their quantities and show a count badge. "Your details" is now step 2.
- Each product is ordered in its lightest in-stock pack (normally 1 kg); the 2 kg / 3 kg size cards are gone.
- Offers, free delivery and the 5 kg bulk limit use the total weight of all products; the discount applies
  to the whole goods subtotal and delivery is charged once.
- Server: the quote, order request and add-to-cart take `items[n][…]` and return/create one line per product.
  The old single-item fields still work. The `ecohaat_quote` filter's third argument is now an array of products.
- Confirm stays inactive (with a hint) until at least one product is added; the bulk WhatsApp message lists every product.
- Tests updated for the new panel (61 front-end, 9 back-end checks).

## 1.1.0 — 2026-11-30

- Product rows: subtext removed; ⓘ button opens an info-only pop-up (image, short text, details, close; bottom sheet on mobile).
- New product: Chocolate Jaggery (sample data).
- Left column: 3 key points, cash-on-delivery tag beside the starting price, image card linking to Facebook,
  ★ 4.9 rating, Facebook / YouTube / Instagram icons (X optional), bulk box with a copyable number and "Call us".
- Size cards simplified, with an overlapping bright-yellow "10% off" tag; yellow discount line in the summary.
- Delivery pill switches between "৳120" and "free" (from 3 kg).
- Confirm button stays inactive until a valid mobile number and an address are entered; name is optional.
- Success message: "our team will call you within 24 hours".
- Header: location set to Jhenaidah; WhatsApp shown as an icon.
- Fix: the instant price estimate wrongly flagged every order as bulk (`wp_localize_script` stringified the threshold).
- Packaging: `readme.txt`, `screenshot.png`, `tools/package.sh`, GIF walkthroughs, back-end tests.

## 1.0.0

- Hero ordering experience: product → size & quantity → details → summary → confirm.
- Quantity offers (2 kg: 10% off; 3 kg: 10% off + free delivery), flat ৳120 delivery, bulk orders above 5 kg.
- On-hold cash-on-delivery WooCommerce orders, or WooCommerce checkout mode; optional Add to cart.
- Full Bangla / English support (Bangla default), Polylang/WPML compatible.
