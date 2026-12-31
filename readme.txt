=== HexaAddOns ===
Contributors: hexaapp
Tags: page builder, contact form, cookie consent, maintenance mode, whatsapp
Requires at least: 7.0
Tested up to: 7.2
Requires PHP: 8.3
Stable tag: 0.18.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Add-on modules for HexaBuilder: contact form, cookie banner, contact button, price list, announcement bar, PDF, audio, share buttons, maintenance.

== Description ==

HexaAddOns adds modules to HexaBuilder (Free or PRO, version 1.8.0 or newer). Every module can be switched on and off under HexaAddOns > Modules; a switched-off module loads nothing. Modules with settings have a "Settings" link there.

= Forms =

* Contact form widget with your own fields: text, e-mail, phone, long text, drop-down list, checkbox. Full or half width.
* Consent checkbox with a link to your privacy policy page.
* Spam protection without outside services and without cookies: a hidden honeypot field, a minimum time to fill in the form and a limit of messages per visitor.
* The recipient address and the fields are kept on the server: the page only carries a key, so nobody can send mail to another address by changing the page.
* E-mail to you with Reply-To set to the sender. Messages saved under HexaAddOns > Forms, CSV export, automatic deletion after 180 days, export and erasure of personal data in Tools > Privacy. IP addresses are not saved.
* Light: the form's CSS and JavaScript load only on pages that use it.

= Cookie banner =

* Consent by category: necessary, preferences, statistics, marketing. "Accept" and "Only necessary" are equally easy to choose, and the choice can be changed at any time.
* Google Consent Mode v2: Google tags are told what the visitor agreed to. Optionally adds your Google tag (Analytics, Ads or Tag Manager), by default only after consent.
* Works with page caches, supports the WP Consent API, own texts and colours, four positions. The choice is kept only in the visitor's browser.
* The banner is a tool. Whether a site meets the law also depends on its privacy policy and on the scripts it uses.

= WhatsApp and Messenger button =

* A floating button with WhatsApp, Messenger, Telegram, phone and e-mail. One contact gives a direct link, more contacts a short list.
* Opening hours, phones or computers only, pages to leave out. Ordinary links: nothing is loaded from other companies.

= Coming soon and maintenance mode =

* Visitors see one page - your own, built with HexaBuilder, or a simple ready-made one - while you work on the site.
* Maintenance answers with the code 503, so search engines come back later. Opens by itself at a chosen time, preview link for people without an account.

= Copy sections between pages and sites =

* "Copy to another site" in the HexaBuilder editor: copy a section, paste it on another page or another WordPress site. Pictures are added to the media library of the other site.

= E-mail through SMTP =

* All messages of the site (forms, shop, WordPress) go through your own mailbox, so they do not end up in spam. Test message with a plain explanation of errors.
* Optional log: date, recipient, subject and result. The text of messages is never saved.

= Duplicate pages and templates =

* A "Duplicate" link in the lists: the copy has the whole HexaBuilder layout, picture, categories and settings, and waits as a draft.

= Code in the header and footer =

* Analytics, pixels, verification tags, chat scripts and own CSS. Statistics and marketing code can wait for the consent given in the cookie banner. Only people who may use unfiltered HTML can change it; PHP is never run.

= Lowest price from 30 days (Omnibus) =

* For WooCommerce: remembers how prices change, also in variations and planned sales, and shows the lowest price from the 30 days before the reduction. The amount can also be typed by hand.

= Safe SVG files =

* Logos and icons as SVG in the media library. Scripts, links to other sites and other unsafe parts are removed before the file is saved.

= Order, files and comments =

* Posts, pages and other types in your own order: drag the rows of the list or use the arrow keys. The blog, categories and archives follow it.
* "Replace the file" in the media library: a new picture or document gets the address of the old one, so pages do not have to be changed.
* One switch turns comments off on the whole site and hides the old ones. Product reviews in WooCommerce keep working.

= Product information required in the EU =

* For WooCommerce: producer, responsible person, product identifier, warnings and documents (GPSR) as a tab, below the "Add to cart" button or as a widget. Producers are typed in once and matched by the brand.
* The official notice about the legal guarantee and the GARAN label of a producer's durability guarantee, in the product and at the checkout. You choose the official files; the module never changes them. It is a tool, not legal advice.

= Accessibility check =

* Shows in the HexaBuilder editor and on the site what makes a page hard to use for people with disabilities: weak contrast, pictures without a description, wrong order of headings, links and fields without a name.
* Prepares an accessibility statement as a draft to fill in. The check finds common mistakes, not all of them, and is not a proof that a site meets the law or the WCAG standard.

= Product labels =

* For WooCommerce: labels on product pictures, such as "New", "-20%", "Last pieces" or "Bestseller", with your own text and colour.
* Conditions: added lately, on sale, few pieces left, sold well, featured, from a category or with a tag, on backorder. One product can also have a label of its own.
* When the lowest price of the last 30 days is shown, the reduction is counted from that price.

= Login protection =

* Blocks an internet address after too many wrong passwords, also in the login form of WooCommerce and other plugins.
* Your own login address: wp-login.php and wp-admin stop answering people who are not logged in.
* A second step after the password: a code from an app on the phone, with recovery codes. The QR code is made on your site, the key is not sent anywhere.
* It starts working after you save its settings. If you ever lock yourself out, one line in wp-config.php switches it off.

= Animated headline =

* A headline with words that change - typed letter by letter, faded, slid or flipped - or with one marked word: underline, circle, highlighter and more. Still for visitors who prefer reduced motion.

= Price list and menu =

* A menu of a restaurant or a price list of services: sections, items with prices and old prices, labels, pictures, one to three columns.

= Share buttons =

* Facebook, X, LinkedIn, WhatsApp, Telegram, Pinterest, Reddit, Bluesky, Threads, Wykop, e-mail, copying the link, printing and the share menu of the phone. Ordinary links: nothing is loaded from other companies.

= Moving strip of logos and texts =

* Logos of clients, pictures or short texts moving without end. Stops under the pointer, has a pause button and stands still for visitors who prefer reduced motion.

= Announcement bar =

* A strip at the top or bottom of the site: up to six messages, a button, a countdown, start and end date, chosen pages and devices. Closed bars stay closed for as long as you choose; this is kept only in the visitor's browser.

= Back to top and reading progress =

* A button that takes the visitor back to the top, with a ring that shows the progress, and a thin progress bar for posts.

= PDF on the page =

* Shows a catalogue, menu or price list on the page: scrolled in a box, page by page or as a button that opens it full screen. Works on phones. The file is shown by PDF.js, which is part of the plugin.

= Audio and podcast player =

* One recording, a list, or the latest episodes of a podcast from its RSS address. Speed, skipping, download, and it remembers where the listener stopped.

== External services ==

The plugin works without outside services. These are used only when you set them up:

* Google tag (googletagmanager.com, Google LLC): loaded in the browsers of your visitors only if you enter a Google tag ID in the settings of the cookie banner, and by default only after a visitor agrees to statistics or marketing. Google then receives the address of the visited page, the IP address and data about the browser. [Terms](https://marketingplatform.google.com/about/analytics/terms/us/), [Privacy policy](https://policies.google.com/privacy).
* WhatsApp (wa.me), Messenger (m.me), Telegram (t.me): ordinary links in the contact button. Nothing is sent until a visitor clicks one of them. [WhatsApp terms](https://www.whatsapp.com/legal/terms-of-service), [WhatsApp privacy](https://www.whatsapp.com/legal/privacy-policy), [Meta terms](https://www.facebook.com/legal/terms), [Meta privacy](https://www.facebook.com/privacy/policy/), [Telegram terms](https://telegram.org/tos), [Telegram privacy](https://telegram.org/privacy).
* Share buttons: ordinary links to the services you choose. The address and title of the page are sent only when a visitor clicks one of them. [Facebook](https://www.facebook.com/privacy/policy/), [X](https://x.com/en/privacy), [LinkedIn](https://www.linkedin.com/legal/privacy-policy), [WhatsApp](https://www.whatsapp.com/legal/privacy-policy), [Telegram](https://telegram.org/privacy), [Pinterest](https://policy.pinterest.com/privacy-policy), [Reddit](https://www.reddit.com/policies/privacy-policy), [Bluesky](https://bsky.social/about/support/privacy-policy), [Threads](https://help.instagram.com/515230437301944), [Wykop](https://wykop.pl/polityka-prywatnosci).
* Podcasts: if you enter the RSS address of a podcast, your server reads it once in a while, and the recordings are loaded from the server of the podcast when a visitor presses play. Pictures of the podcast are loaded from there only if you switch them on.
* E-mail through SMTP: if you enter the details of a mail server, the e-mails of the site are sent through that server instead of the server of your hosting.
* Code in the header and footer: nothing is loaded by itself; services in the code you paste (e.g. Google Analytics) are used as that code says.
* Copying a section with pictures between two sites: the site where you paste downloads the pictures from the site where you copied.

== Libraries and their source ==

* PDF.js 6.5.438 by Mozilla (Apache 2.0), used by the module "PDF on the page": [source](https://github.com/mozilla/pdf.js/tree/v6.5.438).

== Frequently Asked Questions ==

= Does it need HexaBuilder? =

Yes, HexaBuilder 1.8.0 or newer (Free or PRO).

= Why does the form need JavaScript? =

Sending is checked by a short script, which stops most spam bots without any outside service. People without JavaScript see a note.

= Can I change how long messages are kept? =

Yes, with the filter `hexa_addons_forms_retention_days` (0 keeps them until you delete them).

== Changelog ==

= 0.18.0 =
* The module list, the menu and the icons know the five new modules of HexaAddOns PRO (exchange rates, VIES, invoices, pickup points, Przelewy24).

= 0.17.0 =
* New module "Captcha": Cloudflare Turnstile, hCaptcha or Google reCAPTCHA (checkbox) on forms, login, registration, lost password, comments and checkout. If the service does not answer, the visitor is let through (can be changed).
* New module "Sign in with Google": a button on the login and registration forms; accounts are made or matched only for a verified e-mail.
* New module "Activity log": who changed what and when (pages, users, logins, plugins, settings, orders), with search, CSV export, privacy export and erase, and e-mail about a new administrator or a new plugin.
* New module "Legal texts": drafts of a privacy policy, cookie policy, shop terms and information about returns as pages in draft. Not legal advice.
* New module "Accessibility toolbar": bigger text, high contrast, underlined links, readable font and stopped animations for visitors, as a floating button or a widget.

= 0.16.0 =
* New: the widgets that stay empty until the site has data (product safety information) have the option "Show an example", for a page of examples.

= 0.15.1 =
* Fix: a screen that shares an item of the HexaApp menu with other modules (for example "Orders", "Cart and checkout", "Cookie consent") shows the name of that item above its tabs, so the name in the menu and on the screen agree.

= 0.15.0 =
* Modules are in the common HexaApp menu of HexaBuilder 1.18.0 / PRO 2.12.0. Lists and settings that belong together are tabs of one screen, for example forms, messages and newsletter.
* Every module has a "?" that says what it is for, what can be set and which widgets it adds. Free and PRO modules are listed separately.
* New switch "Show in the left menu" in every module.
* The logo, colours, company name, contact details, address for notifications and terms come from the settings of the site. A module can still have its own.
* Works as before with older versions of HexaBuilder, only without the common menu.

= 0.14.0 =
* New module "Question about age": a window that asks whether the visitor is old enough, on the whole site, on chosen pages and categories or on chosen products. The answer is kept in the browser, so cached pages work.

= 0.13.0 =
* The list of modules is ready for the new modules of HexaAddOns PRO 0.26.0.

= 0.12.0 =
* New module "Product labels" for WooCommerce: your own labels on product pictures ("New", "Last pieces", "Bestseller", the size of the reduction in per cent), shown by themselves when a product meets the condition.
* The list of modules is ready for the new modules of HexaAddOns PRO 0.25.0.

= 0.11.0 =
* New module "Login protection": a limit of wrong passwords, your own login address instead of wp-login.php and a second step with a code from an app on the phone. It does nothing until its settings are saved for the first time.
* The list of modules is ready for the new modules of HexaAddOns PRO 0.24.0.

= 0.10.0 =
* New module "Accessibility check": shows weak contrast, pictures without a description, wrong order of headings, links and fields without a name, in the editor and on the site. It also prepares an accessibility statement to fill in. It finds common mistakes and is not a proof that a site meets the law.
* The list of modules is ready for the new modules of HexaAddOns PRO 0.23.0.

= 0.9.0 =
* New module "Order, files and comments": posts and pages in your own order by dragging, a new file under the address of the old one, comments switched off on the whole site.
* New module "Product information required in the EU" for WooCommerce: producer, responsible person, warnings and documents (GPSR), the EU notice about the legal guarantee and the label of a producer's durability guarantee (GARAN), with a widget for product templates.

= 0.8.2 =
* Fix: addresses given to the importer are checked again after every redirect, and addresses inside a private network or a hosting provider's own services are refused.
* Fix: the limits of forms count every attempt, also when many arrive at the same moment, and treat one IPv6 connection as one visitor.

= 0.8.1 =
* Icons and descriptions for the cart, checkout and purchase widgets of HexaAddOns PRO 0.21.0.

= 0.8.0 =
* New module "Safe SVG files": logos and icons as SVG in the media library, cleaned of scripts and links to other sites before they are saved. Only administrators may upload them until you choose otherwise.
* The list of modules is ready for the new modules of HexaAddOns PRO 0.20.0.

= 0.7.1 =
* The list of modules is ready for the new modules of HexaAddOns PRO 0.19.0.
* Fix: icons of our widgets in the editor are drawn whole.

= 0.7.0 =
* New module "E-mail through SMTP": messages of the whole site go through your own mailbox; test message and a log of what was sent and what failed.
* New module "Duplicate pages and templates": a "Duplicate" link in the lists of pages, posts and templates, with the whole layout.
* New module "Code in the header and footer": tags, scripts and CSS of the whole site; statistics and marketing code can wait for the cookie consent.
* New module "Lowest price from 30 days (Omnibus)" for WooCommerce: remembers prices and shows the lowest one from the 30 days before the reduction.

= 0.6.0 =
* New: on a new site only the basic set of modules is switched on; the rest can be switched on when needed. Sites that already use HexaAddOns keep their modules.
* New: button "Only the basic set" on the Modules screen.
* New: Forms: setting for sites behind a proxy (e.g. Cloudflare), so that the limit of messages counts real visitors.
* Fix: Maintenance mode also blocks the public list of events.

= 0.5.1 =
* Fix: Forms: messages go only to the site's admin e-mail or to an address an administrator has used in a form. Addresses in forms published before the update keep working.

= 0.5.0 =
* New: HexaAddOns has its own menu in WordPress: Modules and Messages (before, they were in the HexaBuilder menu).
* New: the Modules screen is sorted into groups, with icons, search and filters.
* With HexaBuilder 1.11.0 or newer: our widgets have their own icons in the editor.
* New logo and banners.

= 0.4.1 =
* With HexaBuilder 1.10.0 or newer: our widgets are sorted into the groups of the Add panel, and "Copy to another site" is in the "More" menu of the editor, so it no longer covers the widgets.

= 0.4.0 =
* New module "Moving strip of logos and texts": logos, pictures and short texts in endless motion, with a pause button.
* New module "Announcement bar": messages at the top or bottom of the site, with a button, a countdown, start and end date.
* New module "Back to top and reading progress".
* New module "PDF on the page": pages, zoom and full screen, also on phones, without outside services.
* New module "Audio and podcast player": a recording, a list or a podcast from its RSS address.

= 0.3.0 =
* New module "Animated headline": words that change (typing, fading, sliding, flipping) or a marked word (underline, circle, highlighter and more).
* New module "Price list and menu": items with prices, sections, labels, pictures, in one to three columns.
* New module "Share buttons": 14 ways to share a page, as ordinary links, without scripts of other companies.
* Fix, copying sections: pictures of galleries are copied to the other site too.

= 0.2.0 =
* New module "Cookie banner": consent by category, Google Consent Mode v2, optional Google tag loaded after consent.
* New module "WhatsApp and Messenger button": floating contact button, also Telegram, phone and e-mail.
* New module "Coming soon and maintenance mode": your own page or a ready-made one, opening time, preview link.
* New module "Copy sections between pages and sites": copy an element in the editor and paste it on another page or site, with pictures.
* Settings pages for modules (HexaBuilder > HexaAddOns > Settings).
* Fix: deleting the plugin removes its settings again.

= 0.1.1 =
* Ready for WordPress.org: translations come from WordPress.org (no own languages folder in the Free version), shorter summary.

= 0.1.0 =
* First version: module system and the Forms module (contact form widget, spam protection, saved messages, CSV export, privacy tools).
