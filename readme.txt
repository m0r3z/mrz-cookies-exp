=== MRZ Cookies Exp ===
Contributors: m0r3z
Tags: cookies, consent, gdpr, consent mode, google tag manager
Requires at least: 6.3
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.1.0
License: GPLv3 or later
License URI: https://www.gnu.org/licenses/gpl-3.0.html

Lightweight cookie consent banner with Google Consent Mode v2 and Google Tag Manager.

== Description ==

MRZ Cookies Exp shows a cookie consent banner and sends the Google Consent Mode v2 signals. It loads your Google Tag Manager container after the default consent state, so your tags can depend on the visitor's choice. The plugin itself never loads a tracker.

The banner is built on the open source [cookieconsent](https://github.com/orestbida/cookieconsent) library (MIT), version 3.3.0, shipped minified in `assets/vendor/cookieconsent/`. Its readable source is on GitHub.

= Features =

* Non-blocking banner with three buttons: accept all, reject all, customize. The close button means "continue without accepting".
* Preferences by purpose: audience measurement (Google Analytics 4) and advertising (Google Ads, Meta Pixel). A purpose without any service is not shown.
* Google Consent Mode v2: default state set to denied first thing in the head, updated right away for returning visitors, then on each choice.
* Google Tag Manager container loaded by the plugin, after the default consent state.
* `mrzco_update` event and `mrzco_analytics`, `mrzco_ads`, `mrzco_mode` variables in the data layer.
* Choice kept for 6 months. The banner shows again when the list of services changes, or for everyone with the "Ask all visitors for consent again" button.
* `[mrzco_cookies]` shortcode: table of the cookies used (purpose, service, cookie names), for the privacy policy.
* Polylang: the banner follows the language of the page, and the privacy policy link points to the translated page.
* Withdrawal: known cookies (`_ga`, `_gid`, `_gcl_*`, `_fbp`, `_fbc`) are erased and the page reloads.
* Reopen the preferences with a menu link to `#mrzco`, any element with the `mrzco-open` class, or the `[mrzco_manage]` shortcode.
* JavaScript API: `window.mrzCookies.has( 'analytics' )`, `window.mrzCookies.onChange( callback )` and the `mrzco:change` event on `document`.
* Tracker detection: known tracking plugins and other consent banners, plus an analysis of the homepage HTML (another Google Tag Manager, gtag.js, Meta Pixel, another default consent state) on each save or on demand. Logged-in administrators also get a console warning and an admin bar alert when Google Tag Manager loads before the default consent state.
* Minimal design: plain background, no shadow, the theme's font, three identical outlined buttons by default.
* Button order of your choice: Accept all first, Reject all first, or Customize first. The keyboard order follows the displayed order.
* Layout: box at the bottom left, box in the middle of the screen, bar along the bottom or compact floating bar, with an optional darkened and blurred background, in the color of your choice.
* Editable banner title and text (empty fields keep the translated default text), translatable with Polylang. The text accepts links and simple formatting (`a`, `strong`, `em`, `br`).
* "View the banner" button in the settings to preview it, even after making your own choice.
* Style settings: banner background and text colors (by default the palette of a block theme), button color and text color, button style (all outlined, all filled, or only Accept all filled), corner radius. Also available as CSS variables for the theme: `--mrzco-banner-bg`, `--mrzco-banner-color`, `--mrzco-button-bg`, `--mrzco-button-color`, `--mrzco-radius`.
* Proof of consent: each choice is recorded in the site's database (random identifier, date, configuration version, choice per purpose, page address without parameters), with no IP address or browser data. Kept 12 months, then deleted automatically. CSV export in the settings.
* Works with page caching: everything is decided in the browser. Scripts are excluded from WP Rocket's "Delay JavaScript execution".

= Privacy / external services =

The plugin itself sets one cookie, `mrzco_consent`, which stores the visitor's choice (a random identifier, the date, the configuration version and the accepted purposes) for 6 months. It collects no telemetry.

Each choice is also recorded in a table of the site's own database, as proof of consent: the identifier from the cookie, the date, the configuration version, the choice for each purpose and the page address without its parameters. No IP address and no browser data are stored. Entries are deleted after 12 months. Nothing is sent outside the site.

When a Google Tag Manager container ID is set, the plugin loads Google Tag Manager from `https://www.googletagmanager.com/gtm.js` on every page. Google Tag Manager is provided by Google: [terms of service](https://marketingplatform.google.com/about/analytics/tag-manager/use-policy/), [privacy policy](https://policies.google.com/privacy). The tags it fires, and the data they send, depend on your container and on the visitor's choice.

= Source code and contributions =

Development happens publicly on GitHub: https://github.com/m0r3z/mrz-cookies-exp

== Installation ==

1. Upload the plugin to `/wp-content/plugins/mrz-cookies-exp` and activate it.
2. Open Settings > MRZ Cookies, enter your Google Tag Manager container ID and check the services used on the site.
3. Remove any other Google Tag Manager, Google Analytics or Meta Pixel code from the site.
4. Add a "Cookie settings" link to the footer: a menu link to `#mrzco`, or the `[mrzco_manage]` shortcode. Add the `[mrzco_cookies]` shortcode to the privacy policy page.
5. If the site uses a page cache, clear it after each change of settings.

== Changelog ==

= 1.1.0 =
* New button style: "Accept all" highlighted (filled), with the other two buttons outlined. The outlined style remains the default.

= 1.0.0 =
* Initial release: consent banner with editable texts and three layouts, Google Consent Mode v2 (advanced mode by default), Google Tag Manager loading, tracker detection, proof of consent with CSV export, `[mrzco_cookies]` and `[mrzco_manage]` shortcodes.
