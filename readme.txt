=== Oversight Accessibility ===
Contributors: oversightil
Tags: accessibility, a11y, wcag, is5568, נגישות
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Accessibility toolbar, statement generator, safe auto-fixes and a WCAG audit toward the Israeli standard IS 5568 (WCAG 2.0 AA).

== Description ==

Oversight Accessibility helps WordPress sites move toward the Israeli standard **IS 5568 Part 1**, which adopts **WCAG 2.0 Level AA**. It provides four pillars:

1. **Accessibility toolbar** — a front-end widget letting visitors adjust font size, spacing, contrast, grayscale, link/heading highlighting, readable fonts, animations, cursor size, a reading guide, and keyboard navigation. Preferences are remembered per visitor.
2. **Accessibility statement generator** — publishes an accessibility statement (הצהרת נגישות, in Hebrew on Hebrew sites) with your accessibility coordinator's contact details, as required by the Equal Rights for Persons with Disabilities (Service Accessibility) Regulations 5773-2013.
3. **Automated safe fixes** — conservative, toggleable fixes such as a skip-to-content link, `lang` attribute, ARIA landmarks, visible focus outlines, new-window warnings, and labels for unlabeled form controls.
4. **Audit / scanner** — runs axe-core against your pages and reports issues mapped to WCAG 2.0 / IS 5568 success criteria to guide real remediation.

= Important: legal disclaimer =

This plugin is an **assistive tool only**. A front-end accessibility widget by itself does not make a website legally compliant. Real compliance requires the site's own content and code to meet WCAG. Oversight is **not responsible** for the site's legal compliance with IS 5568 or any law. See the About tab in the plugin for the full disclaimer.

= Credit link =

The plugin does not add any credit or link to your public site by default. You can opt in to a small "Powered by Oversight" credit in the toolbar and at the bottom of the accessibility statement under **Accessibility → Settings → General → Credit**.

= Translations =

The plugin is fully translatable. Translations, including Hebrew (he_IL), are delivered through translate.wordpress.org. By default the interface language follows your WordPress language; it can also be fixed to Hebrew or English under **Accessibility → Settings → General → Interface language**. Translations are welcome at translate.wordpress.org.

= Source code and third-party libraries =

The audit/scanner bundles [axe-core](https://github.com/dequelabs/axe-core) 4.9.1 by Deque Systems (MPL-2.0) as `assets/vendor/axe.min.js`. Its human-readable source code is available at https://github.com/dequelabs/axe-core/tree/v4.9.1. All other plugin code is included unminified.

The toolbar button and some panel icons are inline SVG glyphs from [Font Awesome Free](https://fontawesome.com/) by Fonticons, Inc., licensed under CC BY 4.0 (https://fontawesome.com/license/free).

== External services ==

The plugin does not connect to any external service. The audit/scanner runs the bundled axe-core locally in your browser, and the toolbar's read-aloud features use your visitor's browser (Web Speech API). No data leaves your site.

== Installation ==

1. Install the plugin from **Plugins → Add New**, or upload the `oversight-accessibility` folder to `/wp-content/plugins/`.
2. Activate the plugin through the "Plugins" menu in WordPress.
3. Go to **Accessibility** in the admin menu to configure the widget, generate your accessibility statement, enable safe fixes, and run audits.

== Frequently Asked Questions ==

= Does this plugin make my site legally compliant? =

No. It is an assistive tool. The toolbar, safe fixes and audit help, but compliance with IS 5568 / WCAG depends on the site's own content and code. Oversight is not responsible for the site's legal compliance.

= Is the plugin available in Hebrew? =

Yes. The Hebrew (he_IL) translation is delivered through translate.wordpress.org. On a Hebrew site the admin screens, the toolbar and the accessibility statement are shown in Hebrew, right-to-left. To show the Hebrew toolbar and statement on a site in another language, set **Interface language** to Hebrew.

= Does the plugin send any data? =

No. The plugin makes no external requests. See **External services**.

== Screenshots ==

1. The accessibility toolbar open on a Hebrew (RTL) site: color and contrast modes, read aloud, screen reader, and text-size and spacing controls.
2. Larger text and highlighted links applied to the page from the toolbar.
3. Reading and navigation tools: readable font, reading guide, large cursors, image descriptions, stop animations, keyboard navigation, and a link to the accessibility statement.
4. The same toolbar in English on a left-to-right site.

== Changelog ==

= 1.1.0 =
* Prepared for the WordPress.org plugin directory: updates are now delivered through WordPress.org.
* The "Powered by Oversight" credit in the toolbar and accessibility statement is now opt-in (Settings → General → Credit) and off by default. The front end carries no link to the Oversight site unless the site owner turns the credit on.
* Removed the unused remote-reporting stub: the plugin makes no external requests, and its REST routes accept only logged-in administrators.
* Fix: "Highlight headings" and "Highlight links" no longer outline the toolbar panel's own title, section headings and statement/credit links — only page content is highlighted.
* Fully translatable: every admin, toolbar, statement and audit string now uses English source strings with gettext. Translations, including Hebrew, come from translate.wordpress.org; the plugin no longer bundles translation files.
* The English accessibility statement now has the same full content as the Hebrew one (usage guide, keyboard shortcuts, browser support, known limitations).
* The interface language now defaults to "Auto", which follows the WordPress site language. It can still be fixed to Hebrew or English; sites that already saved a language keep it.
* Front-end scripts load with "defer"; the auto-fix CSS and statement-page script are now enqueued instead of printed inline.

= 1.0.20 =
* New: Image Alt Manager admin page — manage all image alt texts (by page + Media Library views, missing/done tabs, inline save).

= 1.0.19 =
* Internal update-delivery changes (superseded in 1.1.0).

= 1.0.18 =
* Widget: replaced the small/medium/large size option with precise numeric Button size (px) and Icon size (px) controls, so the button can be tuned per site. Live preview reflects both.

= 1.0.17 =
* Admin: adjusted the checkbox checkmark margin so it sits centered in the box.

= 1.0.16 =
* Settings > Widget: live preview of the toolbar button (icon/color/size).
* Admin footer disclaimer updated (As-Is) with a linked "Oversight" (new tab).
* Admin checkboxes vertically centered with their labels.
* Statement: customizable link text; statement generation now requires accepting a disclaimer (mandatory checkbox) shown at the bottom.
* About page: added a Contact block (website + service@oversight.co.il).

= 1.0.15 =
* Statement footer: merged into a single sentence "…תוסף Oversight Accessibility של חברת Oversight…" with the link only on the trailing company name.

= 1.0.14 =
* Updated the accessibility-statement footer text; the link is now only on the "Oversight" company name at the end.

= 1.0.13 =
* Force display:flex on the close (X) button so it stays centered under themes that override button display.

= 1.0.12 =
* Close (X) button icon vertically centered (SVG).
* RTL slider fill now grows from the start (right) side.
* Widget credit: © moved to the start and "Oversight" links to the Oversight site (new tab).
* Statement link and footer statement link open in a new tab.
* Updated the accessibility-statement footer disclaimer text, with "Oversight" linked (new tab).

= 1.0.11 =
* Moved "highlight links" into the lower tile group, next to "highlight headings", for a cleaner layout.

= 1.0.10 =
* Fix: on mobile the screen-reader control bar no longer covers the widget panel header (panel sits above the bar).
* Clicking the floating button again now closes the panel (toggle), like the X button.

= 1.0.9 =
* Fix: the "skip to content" link no longer causes a large horizontal scroll on RTL sites (uses the clip hiding technique instead of left:-9999px).

= 1.0.8 =
* Replaced the toggle button icons (person, accessible, eye) with Font Awesome solid glyphs.

= 1.0.7 =
* Tile layout: align tile content to the top (justify-content: flex-start).

= 1.0.6 =
* Fix: choosing an existing statement page saved correctly (the statement link no longer disappears).
* Redesigned the wheelchair toggle icon.

= 1.0.5 =
* Statement generator: choose between auto-generating the statement page or using an existing page (selected from a dropdown). Hebrew translations added.

= 1.0.4 =
* Lock toggle/close/slider button dimensions with !important so themes that force button width/padding can no longer distort them (close button stays circular, toggle stays a 56px circle).
* Larger toolbar toggle icon (82%).

= 1.0.3 =
* Larger toolbar toggle icon; tile content vertically centered.
* Accessibility statement rewritten to the full Israeli template (intro, toolbar guide, keyboard shortcuts, browser compatibility, coordinator contact); the public page is titled "הצהרת נגישות".

= 1.0.2 =
* Widget UI polish: larger toggle icon, centered tile icons, wrapped labels, full-width reset, fixed slider-label colors.
* Full Hebrew admin translation (he_IL); interface language now follows the plugin's language setting (he / en / auto).

= 1.0.1 =
* Theme isolation: the widget now renders identically regardless of the active theme's button/link styles.
* Audit: run axe-core inside the scan iframe to fix the "axe.run arguments are invalid" error.
* Settings: saving one tab no longer resets the others.
* Keyboard navigation shortcuts, native screen reader, image-description tooltip/overlay, improved icons and hand cursor.

= 1.0.0 =
* Initial release: toolbar, statement generator, automated safe fixes, audit/scanner, REST API, Hebrew/English (RTL).

== Upgrade Notice ==

= 1.1.0 =
Moves updates to WordPress.org. The Hebrew translation now comes from translate.wordpress.org instead of being bundled with the plugin.

© Oversight
