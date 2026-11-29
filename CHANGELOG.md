# Changelog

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
