#!/usr/bin/env python3
"""Build theme translation files: ecohaat.pot, bn_BD.po, bn_BD.mo, bn_BD.l10n.php.

Usage: python3 tools/build_i18n.py ecohaat
Fails if any extracted string is missing a Bangla translation.
"""
import os
import struct
import sys

sys.path.insert(0, os.path.dirname(__file__))
from extract import extract  # noqa: E402

BN = {
    'Call': 'কল করুন',
    'Ordering more than %s kg? Get a quotation.': '%s কেজির বেশি নিচ্ছেন? কোটেশন নিন।',
    "Freshness you can trust, Quality you'll love.": 'ভরসার সতেজতা, ভালোবাসার মান।',
    'Tagline': 'ট্যাগলাইন',
    'Utility bar': 'ইউটিলিটি বার',
    'Show the utility bar above the header': 'হেডারের ওপরে ইউটিলিটি বার দেখান',
    '1 review on Facebook': 'ফেসবুকে ১টি রিভিউ',
    '%s reviews on Facebook': 'ফেসবুকে %sটি রিভিউ',
    'Facebook reviews': 'ফেসবুক রিভিউ',
    'Connected. Reviews refresh automatically.': 'সংযুক্ত। রিভিউ স্বয়ংক্রিয়ভাবে হালনাগাদ হয়।',
    'Facebook Page ID or username (blank = taken from the Facebook page URL)': 'ফেসবুক পেজ আইডি বা ইউজারনেম (ফাঁকা রাখলে ফেসবুক পেজের লিংক থেকে নেওয়া হবে)',
    'Facebook returned an unreadable response.': 'ফেসবুক থেকে পড়া যায় না এমন উত্তর এসেছে।',
    'Hand-picked reviews, used when Facebook is not connected — one per line: Name | Review': 'বাছাই করা রিভিউ, ফেসবুক সংযুক্ত না থাকলে দেখানো হয় — প্রতি লাইনে একটি: নাম | রিভিউ',
    'Last check failed: %s': 'শেষ যাচাই ব্যর্থ: %s',
    'Not connected yet. The manual rating and reviews below are shown instead.': 'এখনো সংযুক্ত নয়। এর বদলে নিচের রেটিং ও রিভিউ দেখানো হচ্ছে।',
    'Not connected: add the Page ID and a Page access token.': 'সংযুক্ত নয়: পেজ আইডি ও পেজ অ্যাক্সেস টোকেন দিন।',
    'Page access token (kept private, never shown on the site)': 'পেজ অ্যাক্সেস টোকেন (গোপন থাকে, সাইটে কখনো দেখানো হয় না)',
    'Rating shown when Facebook is not connected (e.g. 4.9, blank hides it)': 'ফেসবুক সংযুক্ত না থাকলে দেখানো রেটিং (যেমন ৪.৯, ফাঁকা রাখলে লুকানো থাকবে)',
    'Refresh reviews every (hours)': 'রিভিউ হালনাগাদের বিরতি (ঘণ্টা)',
    'Shown as a card in the left column, with the caption, rating, reviews and social links on top of it.': 'বাঁ পাশে কার্ড হিসেবে দেখানো হয়, ওপরে ক্যাপশন, রেটিং, রিভিউ ও সোশ্যাল লিংকসহ।',
    'Shows your Facebook Page rating and recommendations on the hero image. To connect: in Meta for Developers create an app, then use the Graph API Explorer to get a Page access token for your Page with the pages_read_user_content and pages_read_engagement permissions (exchange it for a long-lived token). Paste the Page ID and token here.': 'হিরো ছবিতে আপনার ফেসবুক পেজের রেটিং ও রিকমেন্ডেশন দেখায়। সংযোগ করতে: Meta for Developers-এ একটি অ্যাপ তৈরি করুন, তারপর Graph API Explorer দিয়ে pages_read_user_content ও pages_read_engagement অনুমতিসহ আপনার পেজের অ্যাক্সেস টোকেন নিন (দীর্ঘমেয়াদি টোকেনে বদলে নিন)। এখানে পেজ আইডি ও টোকেন দিন।',
    'Choose products': 'পণ্য ও পরিমাণ বেছে নিন',
    'Add 1 more %s': 'আরও ১টি %s যোগ করুন',
    'Remove 1 from %s': '%s থেকে ১টি কমান',
    'Quantity of %s': '%s-এর পরিমাণ',
    'Add at least one product to continue': 'এগোতে অন্তত একটি পণ্য যোগ করুন',
    'Please add at least one product.': 'অন্তত একটি পণ্য যোগ করুন।',
    '%1$s: only %2$s available in stock.': '%1$s: স্টকে মাত্র %2$sটি আছে।',
    'Hi! I would like a bulk quotation for: %s': 'আসসালামু আলাইকুম! এগুলোর জন্য বাল্ক কোটেশন চাই: %s',
    'About %s': '%s সম্পর্কে',
    'Close': 'বন্ধ করুন',
    'Follow us': 'আমাদের ফলো করুন',
    'Info pop-up details (Bangla) — English uses the main product description': 'ইনফো পপ-আপের বিবরণ (বাংলা) — ইংরেজিতে মূল প্রোডাক্ট বিবরণ দেখানো হয়',
    'Instagram profile URL': 'ইনস্টাগ্রাম প্রোফাইলের লিংক',
    'Our team will call you within 24 hours to confirm the order and delivery time.': 'অর্ডার ও ডেলিভারির সময় নিশ্চিত করতে আমাদের টিম ২৪ ঘণ্টার মধ্যে আপনাকে কল করবে।',
    'Rating label': 'রেটিং লেবেল',
    'Tag next to the price': 'দামের পাশের ট্যাগ',
    'X (Twitter) profile URL (optional)': 'X (টুইটার) প্রোফাইলের লিংক (ঐচ্ছিক)',
    'YouTube channel URL': 'ইউটিউব চ্যানেলের লিংক',
    'customer rating': 'গ্রাহক রেটিং',
    '(optional)': '(ঐচ্ছিক)',
    'Add your mobile number and address to confirm the order': 'অর্ডার কনফার্ম করতে মোবাইল নম্বর ও ঠিকানা দিন',
    'Call us': 'কল করুন',
    'Copied': 'কপি হয়েছে',
    'Copy': 'কপি',
    'Copy number': 'নম্বর কপি করুন',
    'Delivery charge: free': 'ডেলিভারি চার্জ ফ্রি',
    'Facebook page URL': 'ফেসবুক পেজের লিংক',
    'Hero image (making process, natural light works best)': 'হিরো ছবি (তৈরির প্রক্রিয়া, প্রাকৃতিক আলোয় তোলা ছবি ভালো)',
    'Image card caption': 'ছবির ক্যাপশন',
    'Jhenaidah, Bangladesh': 'ঝিনাইদহ, বাংলাদেশ',
    'Made fresh every morning in Jhenaidah': 'ঝিনাইদহে প্রতিদিন ভোরে তৈরি',
    'No advance payment': 'অগ্রিম টাকা লাগবে না',
    'Pay only when your order is delivered': 'পণ্য হাতে পেয়ে টাকা পরিশোধ করুন',
    '%s% discount': '%s% ছাড়',
    '%s% off': '%s% ছাড়',
    '%s% off + free delivery': '%s% ছাড় + ফ্রি ডেলিভারি',
    '%s%% quantity discount': '%s%% পরিমাণভিত্তিক ছাড়',
    'Add %1$s more and get %2$s% off': 'আর %1$s নিলেই %2$s% ছাড়',
    'Add %1$s more and get free delivery': 'আর %1$s নিলেই ফ্রি ডেলিভারি',
    'Add %1$s more: %2$s% off + free delivery': 'আর %1$s নিলেই %2$s% ছাড় + ফ্রি ডেলিভারি',
    'Bulk-order threshold (KG). Orders heavier than this are routed to a quotation. 0 disables.': 'বাল্ক অর্ডারের সীমা (কেজি)। এর বেশি ওজনের অর্ডার কোটেশনে যাবে। ০ দিলে বন্ধ।',
    'Chemical-free': 'কেমিক্যাল মুক্ত',
    'Confirm order': 'অর্ডার কনফার্ম করুন',
    'Delivery charge': 'ডেলিভারি চার্জ',
    'Delivery charge %s': 'ডেলিভারি চার্জ %s',
    'Delivery charge — one line per zone: Label EN | Label BN | Charge. With a single line no area picker is shown.': 'ডেলিভারি চার্জ — প্রতি জোনে এক লাইন: ইংরেজি নাম | বাংলা নাম | চার্জ। এক লাইন থাকলে এলাকা বাছাই দেখানো হয় না।',
    'Free delivery': 'ফ্রি ডেলিভারি',
    'Free delivery from %s': '%s থেকে ফ্রি ডেলিভারি',
    'Full delivery address': 'পুরো ঠিকানা',
    'House, road, area, thana, district': 'বাসা, রোড, এলাকা, থানা, জেলা',
    'Leak-proof pack': 'লিক-প্রুফ প্যাক',
    'Made from fresh morning sap, slow-boiled the traditional way. No sugar, no colour, no chemicals — just the real winter taste for your pitha and payesh.': 'ভোরের টাটকা রস, ধীর আঁচে জ্বাল দেওয়া। চিনি, রং বা কেমিক্যাল — কিছুই নেই। এই শীতে পিঠা-পায়েস হোক খাঁটি গুড়ের স্বাদে।',
    'Mobile number': 'মোবাইল নম্বর',
    'New season · Limited stock': 'নতুন মৌসুমের গুড় · স্টক সীমিত',
    'No added sugar': 'চিনি মেশানো নেই',
    'Order your jaggery': 'আপনার গুড় অর্ডার করুন',
    'Ordering more than %s KG?': '%s কেজির বেশি লাগবে?',
    'Orders of more than %s KG are handled as bulk orders. Please contact us for a custom quotation.': '%s কেজির বেশি অর্ডার বাল্ক হিসেবে নেওয়া হয়। কাস্টম কোটেশনের জন্য যোগাযোগ করুন।',
    'Please enter your mobile number.': 'আপনার মোবাইল নম্বর দিন।',
    'Pure Date Palm Jaggery': 'শীতের খাঁটি খেজুরের গুড়',
    'Quantity offers — one per line: minimum KG | discount % | free delivery (yes/no)': 'পরিমাণভিত্তিক অফার — প্রতি লাইনে একটি: সর্বনিম্ন কেজি | ছাড় % | ফ্রি ডেলিভারি (yes/no)',
    'Regular price': 'নিয়মিত দাম',
    'Show the “Add to cart” button in the order panel': 'অর্ডার প্যানেলে “কার্টে যোগ করুন” বাটন দেখান',
    'Starts at': 'শুরু মাত্র',
    'Nothing is wrong — orders over %s kg are confirmed by phone. Call us for a quotation.': 'কোনো সমস্যা নেই — %s কেজির বেশি অর্ডার আমরা ফোনে নিশ্চিত করি। কোটেশনের জন্য কল করুন।',
    'Total': 'মোট',
    'Total %s': 'মোট %s',
    'Your name': 'আপনার নাম',
    '%s g': '%s গ্রাম',
    '%s kg': '%s কেজি',
    'Add add-on': 'অ্যাড-অন যোগ করুন',
    'Add suggestions or special instructions': 'পরামর্শ বা বিশেষ নির্দেশনা যোগ করুন',
    'Add to cart': 'কার্টে যোগ করুন',
    'Add-ons': 'অ্যাড-অন',
    'Added to your cart.': 'কার্টে যোগ হয়েছে।',
    'Adding…': 'যোগ হচ্ছে…',
    'Admin: activate WooCommerce, then tick “Show as a tab in the hero ordering panel” on product categories (or import the sample products).': 'অ্যাডমিন: WooCommerce চালু করুন, তারপর প্রোডাক্ট ক্যাটাগরিতে “হিরো অর্ডার প্যানেলে ট্যাব হিসেবে দেখান” টিক দিন (অথবা নমুনা প্রোডাক্ট ইমপোর্ট করুন)।',
    'Bangla name': 'বাংলা নাম',
    'Book & checkout': 'বুক করে চেকআউট',
    'Book Order workflow': 'বুক অর্ডার প্রক্রিয়া',
    'Booked from the homepage ordering panel — confirm with the customer by phone.': 'হোমপেজের অর্ডার প্যানেল থেকে বুক করা হয়েছে — ফোনে গ্রাহকের সাথে নিশ্চিত করুন।',
    'Booking success message': 'বুকিং সফল হওয়ার বার্তা',
    'Booking…': 'বুক হচ্ছে…',
    'Bulk order text': 'বাল্ক অর্ডারের লেখা',
    'Bulk order title': 'বাল্ক অর্ডারের শিরোনাম',
    'Bulk orders': 'বাল্ক অর্ডার',
    'Business contact': 'ব্যবসার যোগাযোগ',
    'Business location': 'ব্যবসার ঠিকানা',
    'Calculated at checkout': 'চেকআউটে হিসাব হবে',
    'Cash on delivery': 'ক্যাশ অন ডেলিভারি',
    'Charged': 'চার্জ',
    'Checkout': 'চেকআউট',
    'Competitive Pricing': 'সাশ্রয়ী দাম',
    'Confirm on WhatsApp': 'WhatsApp-এ নিশ্চিত করুন',
    'Contact us for a custom quotation.': 'কাস্টম কোটেশনের জন্য যোগাযোগ করুন।',
    'Custom Bulk Orders': 'কাস্টম বাল্ক অর্ডার',
    'Default language (when no multilingual plugin is active)': 'ডিফল্ট ভাষা (মাল্টিলিঙ্গুয়াল প্লাগইন না থাকলে)',
    'Delivery': 'ডেলিভারি চার্জ',
    'Delivery area': 'ডেলিভারি এলাকা',
    'Delivery charges': 'ডেলিভারি চার্জ',
    'Delivery zones — one per line: Label EN | Label BN | Charge': 'ডেলিভারি জোন — প্রতি লাইনে একটি: ইংরেজি নাম | বাংলা নাম | চার্জ',
    'Delivery — %s': 'ডেলিভারি — %s',
    'Direct-from-producer rates': 'উৎপাদকের কাছ থেকে সরাসরি দাম',
    'Eco হাট BD': 'Eco হাট BD',
    'Eco হাট BD needs WooCommerce for the ordering panel. Please install and activate WooCommerce.': 'অর্ডার প্যানেলের জন্য Eco হাট BD-তে WooCommerce প্রয়োজন। অনুগ্রহ করে WooCommerce ইনস্টল ও চালু করুন।',
    'Eco হাট BD: import sample categories, products and add-ons to preview the ordering panel?': 'Eco হাট BD: অর্ডার প্যানেল দেখতে নমুনা ক্যাটাগরি, প্রোডাক্ট ও অ্যাড-অন ইমপোর্ট করবেন?',
    'Email address': 'ইমেইল ঠিকানা',
    'Enter a valid 11-digit mobile number, e.g. 01712345678.': 'সঠিক ১১ সংখ্যার মোবাইল নম্বর দিন, যেমন ০১৭১২৩৪৫৬৭৮।',
    'Enter a valid email address.': 'সঠিক ইমেইল ঠিকানা দিন।',
    'Eyebrow': 'উপরের ছোট লেখা',
    'Flat zones defined below': 'নিচে নির্ধারিত নির্দিষ্ট জোন',
    'Free': 'ফ্রি',
    'Ghee pot': 'ঘিয়ের পাত্র',
    'Header button label': 'হেডার বাটনের লেখা',
    'Headline (3–4 words)': 'শিরোনাম (৩–৪ শব্দ)',
    'Hero content': 'হিরো কনটেন্ট',
    'Hero ordering panel': 'হিরো অর্ডার প্যানেল',
    'Hi! I just booked order #%s on your website. Please confirm.': 'আসসালামু আলাইকুম! আমি আপনাদের ওয়েবসাইটে #%s নম্বর অর্ডার করেছি। অনুগ্রহ করে নিশ্চিত করুন।',
    'Honey jar': 'মধুর জার',
    'Import sample products': 'নমুনা প্রোডাক্ট ইমপোর্ট করুন',
    'Jaggery block': 'গুড়ের পাটালি',
    'Key point 1': 'মূল বৈশিষ্ট্য ১',
    'Key point 2': 'মূল বৈশিষ্ট্য ২',
    'Key point 3': 'মূল বৈশিষ্ট্য ৩',
    'Label': 'নাম',
    'Label (Bangla)': 'নাম (বাংলা)',
    'Language': 'ভাষা',
    'Leaf': 'পাতা',
    'Leave a field blank to use the built-in translated text. Bangla fields are shown to visitors browsing in Bangla.': 'বিল্ট-ইন অনূদিত লেখা ব্যবহার করতে ঘর ফাঁকা রাখুন। বাংলা ঘরগুলো বাংলায় ব্রাউজ করা ভিজিটরদের দেখানো হয়।',
    'Nationwide, cash on delivery': 'সারা দেশে, ক্যাশ অন ডেলিভারি',
    'Nothing found.': 'কিছু পাওয়া যায়নি।',
    'Oil bottle': 'তেলের বোতল',
    'Once per order': 'প্রতি অর্ডারে একবার',
    'Optional add-ons': 'ঐচ্ছিক অ্যাড-অন',
    'Optional — e.g. call before delivery': 'ঐচ্ছিক — যেমন: ডেলিভারির আগে কল করবেন',
    'Order #%1$s · Total %2$s': 'অর্ডার #%1$s · মোট %2$s',
    'Order booked!': 'অর্ডার বুক হয়েছে!',
    'Order now': 'অর্ডার করুন',
    'Order panel note': 'অর্ডার প্যানেলের নোট',
    'Order panel title': 'অর্ডার প্যানেলের শিরোনাম',
    'Order request — create an on-hold order, team confirms by phone (recommended)': 'অর্ডার অনুরোধ — অন-হোল্ড অর্ডার তৈরি হবে, টিম ফোনে নিশ্চিত করবে (প্রস্তাবিত)',
    'Ordering & delivery': 'অর্ডার ও ডেলিভারি',
    'Out of stock': 'স্টকে নেই',
    'Pack label (Bangla)': 'প্যাকের নাম (বাংলা)',
    'Pack label for simple products (e.g. 1 kg tin)': 'সিম্পল প্রোডাক্টের প্যাকের নাম (যেমন ১ কেজি কৌটা)',
    'Per item': 'প্রতি পিস',
    'Phone number': 'ফোন নম্বর',
    'Place another order': 'আরেকটি অর্ডার করুন',
    'Please add your delivery address or order details.': 'ডেলিভারি ঠিকানা বা অর্ডারের বিবরণ লিখুন।',
    'Please choose a size.': 'অনুগ্রহ করে সাইজ বেছে নিন।',
    'Please enable JavaScript to order online, or call us to order by phone.': 'অনলাইনে অর্ডার করতে JavaScript চালু করুন, অথবা ফোনে অর্ডার করতে কল করুন।',
    'Please enter your full name.': 'অনুগ্রহ করে আপনার পুরো নাম লিখুন।',
    'Please fix the highlighted fields.': 'চিহ্নিত ঘরগুলো ঠিক করুন।',
    'Point 1 text': 'পয়েন্ট ১ বিবরণ',
    'Point 1 title': 'পয়েন্ট ১ শিরোনাম',
    'Point 2 text': 'পয়েন্ট ২ বিবরণ',
    'Point 2 title': 'পয়েন্ট ২ শিরোনাম',
    'Point 3 text': 'পয়েন্ট ৩ বিবরণ',
    'Point 3 title': 'পয়েন্ট ৩ শিরোনাম',
    'Point 4 text': 'পয়েন্ট ৪ বিবরণ',
    'Point 4 title': 'পয়েন্ট ৪ শিরোনাম',
    'Price (0 = free)': 'মূল্য (০ = ফ্রি)',
    'Price label': 'দামের লেবেল',
    'Product categories': 'পণ্যের ক্যাটাগরি',
    'Product name (Bangla)': 'পণ্যের নাম (বাংলা)',
    'Products will appear here soon. Meanwhile, call or WhatsApp us to order.': 'শিগগিরই এখানে পণ্য দেখা যাবে। এর মধ্যে অর্ডার করতে কল বা WhatsApp করুন।',
    'Quality Assured': 'মান নিশ্চিত',
    'Reliable Delivery': 'নির্ভরযোগ্য ডেলিভারি',
    'Remove': 'মুছুন',
    'Request a quotation': 'কোটেশন চান',
    'Rice & grains': 'চাল ও শস্য',
    'Shopping bag': 'শপিং ব্যাগ',
    'Short description (Bangla)': 'সংক্ষিপ্ত বিবরণ (বাংলা)',
    'Show as a tab in the hero ordering panel': 'হিরো অর্ডার প্যানেলে ট্যাব হিসেবে দেখান',
    'Shown to visitors browsing in Bangla. Not needed when Polylang/WPML translates categories.': 'বাংলায় ব্রাউজ করা ভিজিটরদের দেখানো হয়। Polylang/WPML ক্যাটাগরি অনুবাদ করলে প্রয়োজন নেই।',
    'Skip to content': 'মূল কনটেন্টে যান',
    'Small batches, checked before packing': 'ছোট ব্যাচ, প্যাকিংয়ের আগে যাচাই করা',
    'Something went wrong. Please try again or call us.': 'কোনো সমস্যা হয়েছে। আবার চেষ্টা করুন বা আমাদের কল করুন।',
    'Sorry, this size is out of stock.': 'দুঃখিত, এই সাইজটি স্টকে নেই।',
    'Special instructions:': 'বিশেষ নির্দেশনা:',
    'Spices': 'মসলা',
    'Standard': 'স্ট্যান্ডার্ড',
    'Suggestions or special instructions (optional)': 'পরামর্শ বা বিশেষ নির্দেশনা (ঐচ্ছিক)',
    'Supporting description': 'সহায়ক বিবরণ',
    'Tab icon': 'ট্যাব আইকন',
    'Tabs follow the category order (drag & drop on the categories list).': 'ট্যাবগুলো ক্যাটাগরির ক্রম অনুসরণ করে (ক্যাটাগরি তালিকায় ড্র্যাগ করে সাজান)।',
    'Tailored quotes for shops & offices': 'দোকান ও অফিসের জন্য বিশেষ কোটেশন',
    'The panel uses the product short description, WooCommerce prices, variations and weights (for the bulk-order threshold). Bangla fields are optional when Polylang/WPML translates products.': 'প্যানেলটি প্রোডাক্টের সংক্ষিপ্ত বিবরণ, WooCommerce দাম, ভ্যারিয়েশন ও ওজন (বাল্ক সীমার জন্য) ব্যবহার করে। Polylang/WPML প্রোডাক্ট অনুবাদ করলে বাংলা ঘরগুলো ঐচ্ছিক।',
    'This item could not be added to the cart.': 'পণ্যটি কার্টে যোগ করা যায়নি।',
    'This product cannot be ordered here.': 'এই পণ্যটি এখান থেকে অর্ডার করা যাবে না।',
    'This product cannot be purchased right now.': 'এই পণ্যটি এখন কেনা যাচ্ছে না।',
    'This product is no longer available.': 'এই পণ্যটি আর পাওয়া যাচ্ছে না।',
    'Too many orders from this connection. Please call us to complete your order.': 'এই সংযোগ থেকে অনেকগুলো অর্ডার এসেছে। অর্ডার সম্পন্ন করতে আমাদের কল করুন।',
    'Trust strip': 'ট্রাস্ট স্ট্রিপ',
    'View cart': 'কার্ট দেখুন',
    'We could not place the order. Please call us and we will take it by phone.': 'অর্ডারটি নেওয়া যায়নি। অনুগ্রহ করে কল করুন, আমরা ফোনে অর্ডার নেব।',
    'WhatsApp number (international format, digits only)': 'WhatsApp নম্বর (আন্তর্জাতিক ফরম্যাট, শুধু সংখ্যা)',
    'Why shop with us': 'কেন আমাদের কাছ থেকে কিনবেন',
    'WooCommerce checkout — add to cart and go to checkout': 'WooCommerce চেকআউট — কার্টে যোগ করে চেকআউটে যান',
    'WooCommerce shipping zones (calculated at checkout)': 'WooCommerce শিপিং জোন (চেকআউটে হিসাব)',
    'You are not allowed to do this.': 'আপনার এটি করার অনুমতি নেই।',
    'You save %s on this order': 'এই অর্ডারে আপনার সাশ্রয় %s',
    'Your details': 'আপনার তথ্য',
    'Your session expired. Please refresh the page and try again.': 'সেশনের মেয়াদ শেষ। পেজটি রিফ্রেশ করে আবার চেষ্টা করুন।',
    'e.g. Rahim Uddin': 'যেমন: রহিম উদ্দিন',
    'kg': 'কেজি',
    'pcs': 'পিস',
    'per item': 'প্রতি পিস',
    'per order': 'প্রতি অর্ডার',
}

HEADER = {
    'Project-Id-Version': 'Eco হাট BD 1.1.0',
    'Language': 'bn_BD',
    'MIME-Version': '1.0',
    'Content-Type': 'text/plain; charset=UTF-8',
    'Content-Transfer-Encoding': '8bit',
    'Plural-Forms': 'nplurals=2; plural=(n != 1);',
    'X-Domain': 'ecohaat',
}


def po_escape(s):
    return s.replace('\\', '\\\\').replace('"', '\\"').replace('\n', '\\n')


def write_po(path, strings, refs, translations, header):
    lines = ['msgid ""', 'msgstr ""']
    lines += ['"%s: %s\\n"' % (k, v) for k, v in header.items()]
    lines.append('')
    for s in strings:
        lines.append('#: ' + ' '.join(refs[s][:3]))
        if '%' in s:
            lines.append('#, php-format')
        lines.append('msgid "%s"' % po_escape(s))
        lines.append('msgstr "%s"' % po_escape(translations.get(s, '')))
        lines.append('')
    open(path, 'w', encoding='utf-8').write('\n'.join(lines))


def write_mo(path, translations, header):
    entries = dict(translations)
    entries[''] = ''.join('%s: %s\n' % kv for kv in header.items())
    keys = sorted(entries)
    ids = [k.encode('utf-8') for k in keys]
    strs = [entries[k].encode('utf-8') for k in keys]
    n = len(keys)
    key_start = 7 * 4 + 16 * n
    offsets, blob_ids, blob_strs = [], b'', b''
    for i, s in zip(ids, strs):
        offsets.append((len(i), len(blob_ids), len(s), len(blob_strs)))
        blob_ids += i + b'\0'
        blob_strs += s + b'\0'
    val_start = key_start + len(blob_ids)
    out = struct.pack('Iiiiiii', 0x950412de, 0, n, 7 * 4, 7 * 4 + n * 8, 0, 0)
    for l, o, _, _ in offsets:
        out += struct.pack('ii', l, key_start + o)
    for _, _, l, o in offsets:
        out += struct.pack('ii', l, val_start + o)
    open(path, 'wb').write(out + blob_ids + blob_strs)


def php_str(s):
    return "'" + s.replace('\\', '\\\\').replace("'", "\\'") + "'"


def write_l10n_php(path, translations, header):
    msgs = ',\n'.join('\t\t%s => %s' % (php_str(k), php_str(v)) for k, v in sorted(translations.items()))
    src = (
        "<?php\n// Generated by tools/build_i18n.py — do not edit.\nreturn array(\n"
        "\t'domain' => 'ecohaat',\n"
        "\t'plural-forms' => %s,\n"
        "\t'language' => 'bn_BD',\n"
        "\t'project-id-version' => %s,\n"
        "\t'messages' => array(\n%s,\n\t),\n);\n"
    ) % (php_str(header['Plural-Forms']), php_str(header['Project-Id-Version']), msgs)
    open(path, 'w', encoding='utf-8').write(src)


def main():
    theme = sys.argv[1]
    refs = extract(theme)
    strings = sorted(refs)
    missing = [s for s in strings if s not in BN]
    unused = [s for s in BN if s not in refs]
    if missing:
        print('MISSING translations:\n  ' + '\n  '.join(missing))
        sys.exit(1)
    lang = os.path.join(theme, 'languages')
    os.makedirs(lang, exist_ok=True)
    pot_header = dict(HEADER, Language='')
    write_po(os.path.join(lang, 'ecohaat.pot'), strings, refs, {}, pot_header)
    used = {s: BN[s] for s in strings}
    write_po(os.path.join(lang, 'bn_BD.po'), strings, refs, used, HEADER)
    write_mo(os.path.join(lang, 'bn_BD.mo'), used, HEADER)
    write_l10n_php(os.path.join(lang, 'bn_BD.l10n.php'), used, HEADER)
    print('OK: %d strings translated%s' % (len(strings), ('; unused: %s' % unused) if unused else ''))


if __name__ == '__main__':
    main()
