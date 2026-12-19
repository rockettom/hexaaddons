=== HexaAddOns ===
Contributors: hexaapp
Tags: page builder, contact form, hexabuilder, widgets, form
Requires at least: 7.0
Tested up to: 7.2
Requires PHP: 8.3
Stable tag: 0.1.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Add-on modules for HexaBuilder. Starts with a contact form: your own fields, spam protection without outside services, messages saved in the admin.

== Description ==

HexaAddOns adds modules to HexaBuilder (Free or PRO, version 1.8.0 or newer). Every module can be switched on and off under HexaBuilder > HexaAddOns; a switched-off module loads nothing.

= Forms (free) =

* Contact form widget with your own fields: text, e-mail, phone, long text, drop-down list, checkbox. Full or half width.
* Consent checkbox with a link to your privacy policy page.
* Spam protection without outside services and without cookies: a hidden honeypot field, a minimum time to fill in the form and a limit of messages per visitor.
* The recipient address and the fields are kept on the server: the page only carries a key, so nobody can send mail to another address by changing the page.
* E-mail to you with Reply-To set to the sender. Messages saved under HexaBuilder > Form messages, CSV export, automatic deletion after 180 days, export and erasure of personal data in Tools > Privacy. IP addresses are not saved.
* Light: the form's CSS and JavaScript load only on pages that use it.

== Frequently Asked Questions ==

= Does it need HexaBuilder? =

Yes, HexaBuilder 1.8.0 or newer (Free or PRO).

= Why does the form need JavaScript? =

Sending is checked by a short script, which stops most spam bots without any outside service. People without JavaScript see a note.

= Can I change how long messages are kept? =

Yes, with the filter `hexa_addons_forms_retention_days` (0 keeps them until you delete them).

== Changelog ==

= 0.1.1 =
* Ready for WordPress.org: translations come from WordPress.org (no own languages folder in the Free version), shorter summary.

= 0.1.0 =
* First version: module system and the Forms module (contact form widget, spam protection, saved messages, CSV export, privacy tools).
