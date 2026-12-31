# HexaAddOns - changelog

Same list as in readme.txt, newest first.

## 0.18.0
* The module list, the menu and the icons know the five new modules of HexaAddOns PRO (exchange rates, VIES, invoices, pickup points, Przelewy24).

## 0.17.0
* New module "Captcha": Cloudflare Turnstile, hCaptcha or Google reCAPTCHA (checkbox) on forms, login, registration, lost password, comments and checkout. If the service does not answer, the visitor is let through (can be changed).
* New module "Sign in with Google": a button on the login and registration forms; accounts are made or matched only for a verified e-mail.
* New module "Activity log": who changed what and when (pages, users, logins, plugins, settings, orders), with search, CSV export, privacy export and erase, and e-mail about a new administrator or a new plugin.
* New module "Legal texts": drafts of a privacy policy, cookie policy, shop terms and information about returns as pages in draft. Not legal advice.
* New module "Accessibility toolbar": bigger text, high contrast, underlined links, readable font and stopped animations for visitors, as a floating button or a widget.

## 0.16.0
* New: the widgets that stay empty until the site has data (product safety information) have the option "Show an example", for a page of examples.

## 0.15.1
* Fix: a screen that shares an item of the HexaApp menu with other modules (for example "Orders", "Cart and checkout", "Cookie consent") shows the name of that item above its tabs, so the name in the menu and on the screen agree.

## 0.15.0
* Modules are in the common HexaApp menu of HexaBuilder 1.18.0 / PRO 2.12.0. Lists and settings that belong together are tabs of one screen, for example forms, messages and newsletter.
* Every module has a "?" that says what it is for, what can be set and which widgets it adds. Free and PRO modules are listed separately.
* New switch "Show in the left menu" in every module.
* The logo, colours, company name, contact details, address for notifications and terms come from the settings of the site. A module can still have its own.
* Works as before with older versions of HexaBuilder, only without the common menu.

## 0.14.0
* New module "Question about age": a window that asks whether the visitor is old enough, on the whole site, on chosen pages and categories or on chosen products. The answer is kept in the browser, so cached pages work.

## 0.13.0
* The list of modules is ready for the new modules of HexaAddOns PRO 0.26.0.

## 0.12.0
* New module "Product labels" for WooCommerce: your own labels on product pictures ("New", "Last pieces", "Bestseller", the size of the reduction in per cent), shown by themselves when a product meets the condition.
* The list of modules is ready for the new modules of HexaAddOns PRO 0.25.0.

## 0.11.0
* New module "Login protection": a limit of wrong passwords, your own login address instead of wp-login.php and a second step with a code from an app on the phone. It does nothing until its settings are saved for the first time.
* The list of modules is ready for the new modules of HexaAddOns PRO 0.24.0.

## 0.10.0
* New module "Accessibility check": shows weak contrast, pictures without a description, wrong order of headings, links and fields without a name, in the editor and on the site. It also prepares an accessibility statement to fill in. It finds common mistakes and is not a proof that a site meets the law.
* The list of modules is ready for the new modules of HexaAddOns PRO 0.23.0.

## 0.9.0
* New module "Order, files and comments": posts and pages in your own order by dragging, a new file under the address of the old one, comments switched off on the whole site.
* New module "Product information required in the EU" for WooCommerce: producer, responsible person, warnings and documents (GPSR), the EU notice about the legal guarantee and the label of a producer's durability guarantee (GARAN), with a widget for product templates.

## 0.8.2
* Fix: addresses given to the importer are checked again after every redirect, and addresses inside a private network or a hosting provider's own services are refused.
* Fix: the limits of forms count every attempt, also when many arrive at the same moment, and treat one IPv6 connection as one visitor.

## 0.8.1
* Icons and descriptions for the cart, checkout and purchase widgets of HexaAddOns PRO 0.21.0.

## 0.8.0
* New module "Safe SVG files": logos and icons as SVG in the media library, cleaned of scripts and links to other sites before they are saved. Only administrators may upload them until you choose otherwise.
* The list of modules is ready for the new modules of HexaAddOns PRO 0.20.0.

## 0.7.1
* The list of modules is ready for the new modules of HexaAddOns PRO 0.19.0.
* Fix: icons of our widgets in the editor are drawn whole.

## 0.7.0
* New module "E-mail through SMTP": messages of the whole site go through your own mailbox; test message and a log of what was sent and what failed.
* New module "Duplicate pages and templates": a "Duplicate" link in the lists of pages, posts and templates, with the whole layout.
* New module "Code in the header and footer": tags, scripts and CSS of the whole site; statistics and marketing code can wait for the cookie consent.
* New module "Lowest price from 30 days (Omnibus)" for WooCommerce: remembers prices and shows the lowest one from the 30 days before the reduction.

## 0.6.0
* New: on a new site only the basic set of modules is switched on; the rest can be switched on when needed. Sites that already use HexaAddOns keep their modules.
* New: button "Only the basic set" on the Modules screen.
* New: Forms: setting for sites behind a proxy (e.g. Cloudflare), so that the limit of messages counts real visitors.
* Fix: Maintenance mode also blocks the public list of events.

## 0.5.1
* Fix: Forms: messages go only to the site's admin e-mail or to an address an administrator has used in a form. Addresses in forms published before the update keep working.

## 0.5.0
* New: HexaAddOns has its own menu in WordPress: Modules and Messages (before, they were in the HexaBuilder menu).
* New: the Modules screen is sorted into groups, with icons, search and filters.
* With HexaBuilder 1.11.0 or newer: our widgets have their own icons in the editor.
* New logo and banners.

## 0.4.1
* With HexaBuilder 1.10.0 or newer: our widgets are sorted into the groups of the Add panel, and "Copy to another site" is in the "More" menu of the editor, so it no longer covers the widgets.

## 0.4.0
* New module "Moving strip of logos and texts": logos, pictures and short texts in endless motion, with a pause button.
* New module "Announcement bar": messages at the top or bottom of the site, with a button, a countdown, start and end date.
* New module "Back to top and reading progress".
* New module "PDF on the page": pages, zoom and full screen, also on phones, without outside services.
* New module "Audio and podcast player": a recording, a list or a podcast from its RSS address.

## 0.3.0
* New module "Animated headline": words that change (typing, fading, sliding, flipping) or a marked word (underline, circle, highlighter and more).
* New module "Price list and menu": items with prices, sections, labels, pictures, in one to three columns.
* New module "Share buttons": 14 ways to share a page, as ordinary links, without scripts of other companies.
* Fix, copying sections: pictures of galleries are copied to the other site too.

## 0.2.0
* New module "Cookie banner": consent by category, Google Consent Mode v2, optional Google tag loaded after consent.
* New module "WhatsApp and Messenger button": floating contact button, also Telegram, phone and e-mail.
* New module "Coming soon and maintenance mode": your own page or a ready-made one, opening time, preview link.
* New module "Copy sections between pages and sites": copy an element in the editor and paste it on another page or site, with pictures.
* Settings pages for modules (HexaBuilder > HexaAddOns > Settings).
* Fix: deleting the plugin removes its settings again.

## 0.1.1
* Ready for WordPress.org: translations come from WordPress.org (no own languages folder in the Free version), shorter summary.

## 0.1.0
* First version: module system and the Forms module (contact form widget, spam protection, saved messages, CSV export, privacy tools).
