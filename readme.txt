=== AP Family Trees ===
Contributors: ancestorpress
Tags: genealogy, family history, family tree, GEDCOM, pedigree chart
Requires at least: 6.2
Tested up to: 7.1
Requires PHP: 8.0
Stable tag: 1.7.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Publish beautiful, interactive family trees on WordPress from GEDCOM. Multiple charts, profile pages, and your family data stays on your own site.

== Description ==

**Keep your family history on your own WordPress site - self-hosted, with your data in your own database rather than locked inside a third-party genealogy platform.** AP Family Trees is a versatile genealogy plugin built for family historians, authors, publishers and institutions who want to publish genealogical research on their WordPress websites. Import from GEDCOM, display interactive charts, and give every ancestor their own profile page. Insert family member profile 'cards' into other blog content to create lovely 'pull outs' linking to profile pages. The plugin includes multiple ways to access and display family history content and links on your site so you can integrate your genealogical information seamlessly - whether as a full-page family tree chart or a small profile linking box on longer text articles.

Built by [AncestorPress](https://ancestorpress.com) - tools for family history, built to last.

---

### What You Can Do With the Free Version

- **Import GEDCOM files** from any genealogy application (Family Tree Maker, Gramps, MacFamilyTree, Ancestry, and all standard GEDCOM 5.5 exporters)
- **Export your data as GEDCOM** - take your complete lineage back to any genealogy application at any time, at full fidelity (people, families, events, relationships, notes, and source citations). Your data is never locked in
- **Display a Descendant Vertical chart** - the classic top-down family tree, pan and zoom enabled
- **Unlimited family members** in a single lineage
- **Living person privacy controls** - living people are auto-detected and their details hidden on the front end (configurable; GEDCOM flags and manual marking are also honoured)
- **Configurable chart boxes** - show or hide photos, dates, spouses, and gender indicators; set name and date formats
- **Gender colour indicators** - customisable male/female colours in chart boxes
- **Click any person to re-root the chart** - visitors can make any ancestor or descendant the new starting point
- **Embed on any page** via shortcode or Gutenberg block

---

### Pro

Unlock the full publishing toolkit:

- **Unlimited lineages** - manage separate family histories or multiple GEDCOM files side by side
- **Ancestor Horizontal chart** - the industry-standard pedigree view, left to right
- **Full profile pages** for every person - photo, dates, relationships, notes, and custom fields, embeddable via shortcode or block
- **Compact profile cards** - inline photo, name, and dates card embeddable in any post or page
- **Photo gallery on profiles**
- **GEDCOM notes** displayed on profile pages
- **Custom fields** - unlimited per lineage (text, date, URL, select)
- **Member search** via shortcode or Gutenberg block
- **Person box links to profile page** - click a name in the chart to open their full profile
- **Chart edit controls** - add and remove people directly from the chart
- **Generations control** - floating panel lets visitors adjust how many generations are shown

---

### Pro Plus

The complete set, including every chart type and export format:

Everything in Pro, plus:

- **Descendant Horizontal chart**
- **Ancestor Vertical chart** - youngest at the bottom, ancestors ascending
- **Descendant Compact Text chart**
- **Hourglass chart** - ancestors and descendants of one person in a single view; ancestors branch left, the person is in the centre, descendants branch right
- **Custom chart colours** - full control over boxes, borders, connectors, name text, and date text
- **PDF export** - print or save the chart directly from the viewer
- **SVG export** - download as a scalable vector file for print or design use
- **Member directory** - sortable by surname, first name, or birth date

---

> All plans use the same plugin. Upgrade at any time by entering a licence key - no reinstall required. Multi-site licensing available on request.

---

### Who It Is For

AP Family Trees is designed for:

- **Family history researchers** who want to publish their tree online as part of a WordPress site or blog
- **Genealogy societies and archives** that need to present lineage data in a structured, professional format
- **Historians and heritage organisations** building public-facing ancestor resources
- **Anyone who has been using desktop genealogy software** and wants to move their data onto their own website

### What Makes It Different

Most genealogy plugins are either too simple (a basic chart widget with no data management) or too complex (requiring server configuration and database imports). AP Family Trees sits in the middle: a proper data-driven plugin that stores your family data cleanly in WordPress, imports from the standard GEDCOM format used by every major genealogy application, and renders interactive, publication-quality charts and profile pages.

Your data stays on your server, stored in your own WordPress database - not uploaded to an external genealogy platform or locked behind someone else's service.

---

= More from AncestorPress =

AP Family Trees is one of a small family of AncestorPress tools for publishing family history research. Each works on its own, and all are free on WordPress.org:

* [AP Family Archive](https://wordpress.org/plugins/ap-family-archive/) - publish your family history as a complete website: a person page for every ancestor, family group pages, a surname index and full search, with living people protected automatically. Shares its data core with Family Trees - the same people appear in both with no re-import.
* [AP Family Research](https://wordpress.org/plugins/ap-family-research/) - the private workbench behind the published tree: capture certificates, photos and notes as artefacts, work your research questions, and log every search, including the ones that found nothing. Nothing it holds is ever published; a proven conclusion is promoted into the same shared data core with its citations attached, so it appears in your Family Trees charts.
* [AP One-Name Studies](https://wordpress.org/plugins/ap-one-name-studies/) - give a one-name study a home on your own site: surname variants and deviants, a searchable occurrence index, and historic-county distribution maps.
* [AP One-Place Studies](https://wordpress.org/plugins/ap-one-place-studies/) - give a one-place study a home on your own site: the records of a parish, village, street or house as a searchable occurrence index, place and household pages, and full export.

---

= Third-party libraries =

This plugin bundles the following open-source libraries. All are GPL-compatible.

* [php-gedcom](https://github.com/mrkrstphr/php-gedcom) by Kristopher Wilson - MIT licence. Used for parsing GEDCOM files on import.
* [Panzoom](https://github.com/anvaka/panzoom) by Andrei Kashcha - MIT licence. Used for interactive pan and zoom on family tree charts.
* [Select2](https://select2.org/) by Kevin Brown, Igor Vaynberg, and contributors - MIT licence. Used for searchable dropdowns in the admin interface.
* [Freemius WordPress SDK](https://github.com/Freemius/wordpress-sdk) by Freemius - GPLv3. Used for licence management on Pro and Pro Plus plans.

= Privacy and data =

All family tree data is stored exclusively in your own WordPress database. The plugin never transmits your family history data: no person, family, event, source or media record leaves your site, and neither does the name of any tree.

Two optional services can send other, non-genealogical information, and only when you choose to use them: the Freemius SDK, if you connect an account or activate a paid licence, and the AncestorPress Support Service, if you open the support assistant and accept its privacy notice. Both are described in full in the **External services** section below, including exactly what is sent and what is never sent.

== Installation ==

1. Upload the plugin files to `/wp-content/plugins/ap-family-trees`, or install the plugin directly from the WordPress plugin repository under **Plugins > Add New**.
2. Activate the plugin through the **Plugins** menu in WordPress.
3. Go to **AP Family Trees > Lineages** and click **Create Lineage** to start adding members manually, or go to **AP Family Trees > Import** to create a lineage from a GEDCOM file exported from any genealogy application.
4. Once your lineage has members, go to **AP Family Trees > Charts**, create a chart, and note the chart ID.
5. Use the shortcode `[APFTChart id="1"]` or the **AP Family Trees Chart** Gutenberg block to display your tree on any page or post. Replace `1` with the chart ID shown in AP Family Trees > Charts.

For full documentation, visit [ancestorpress.com](https://ancestorpress.com).

== Frequently Asked Questions ==

= Does it work with GEDCOM files from Ancestry, Family Tree Maker, MacFamilyTree, or Gramps? =

Yes. AP Family Trees imports standard GEDCOM 5.5 files, which is the export format used by all major genealogy applications including Ancestry.com, Family Tree Maker, MacFamilyTree, Gramps, RootsMagic, and Legacy Family Tree.

= Is my family data stored on my own server? =

Yes. All family tree data is stored in your WordPress database and never leaves your server, on every plan. If you activate a paid Pro or Pro Plus licence, the Freemius SDK is used for licence validation and may collect basic site data as part of that process. If you open the optional support assistant and accept its privacy notice, your question and a small snapshot of settings and totals are sent to the AncestorPress Support Service so it can answer you — never any person, family, event, source or media record, and never a tree name. Both services are documented in full in the External services section below.

= Can I have more than one family tree? =

The free version supports one family lineage. Pro and Pro Plus support unlimited family lineages, so you can manage separate lineages or multiple GEDCOM imports side by side.

= How do I upgrade from Free to Pro or Pro Plus? =

Purchase a licence from the Upgrade tab in the plugin sidebar. After purchase, activate your licence key and the Pro version of the plugin is downloaded and installed for you - the Pro code is not part of this free plugin.

= What is the difference between Pro and Pro Plus? =

Pro unlocks the full publishing toolkit: unlimited lineages, full profile pages and compact profile cards, photo galleries, custom fields, member search, and the Ancestor Horizontal (pedigree) chart. Pro Plus adds every remaining chart type - Descendant Horizontal, Ancestor Vertical, Descendant Compact Text and Hourglass - plus custom chart colours, PDF and SVG export, and a sortable member directory.

= Does it handle living persons correctly? =

Yes. Living person privacy controls are included in all versions. On import, anyone with no recorded death date and born within a configurable number of years of today (default 100, adjustable under AP Family Trees > Options) is automatically treated as living. People flagged as living in your GEDCOM, or marked as living manually in the plugin, are also covered. Details for all living people are suppressed on the front end.

= Can visitors interact with the chart? =

All versions include pan, zoom, full screen, and the ability to click any person to re-root the chart. Pro adds a generations control panel so visitors can adjust how many generations are displayed.

= Is it compatible with the Gutenberg block editor? =

Yes. The chart and profile page embeds are available as Gutenberg blocks as well as classic shortcodes.

= Does it work with my theme? =

AP Family Trees outputs standard WordPress HTML and loads its own styles only for the chart and profile components. It is designed to sit cleanly within any well-coded theme. If you encounter a conflict, please raise a support ticket.

= Can I export my data? =

Yes. GEDCOM export is a free feature, so you can take your complete data back to any genealogy application at any time - your data is never locked in.

== Screenshots ==

1. The Descendant Vertical chart with pan, zoom, and full screen controls (top right hamburger menu) - the default view available on all plans. All options and buttons enabled and multiple generations showing in this example.
2. The Ancestor Horizontal (pedigree) chart - the industry-standard left-to-right ancestor view, available on Pro and above. Minimal options enabled and showing only three generations in this example.
3. A full person profile page showing photo, vital dates, relationships, notes, and custom fields (Pro).
4. The GEDCOM import screen - upload and map your file from any genealogy application.
5. Chart box configuration - varies depending on licence. Control which fields, photos, and colours appear in the chart boxes.
6. The plugin lineages overview - multiple lineages available in the Pro version.
7. Manually add family members in the Add Member screen - additional field options appear on saving.

== External services ==

= 1. Freemius (licensing, checkout and optional diagnostics) =

AP Family Trees uses the Freemius SDK, from Freemius, Inc., for optional account connection, licence administration, checkout for the Pro and Pro Plus plans, and optional usage diagnostics.

When data may be transmitted: when you opt in to the activation flow, connect or manage an account or licence, use checkout, or consent to optional usage diagnostics.

What may be transmitted: broad account and installation information such as the site URL, the administrator email address you provide, plugin and WordPress version data, and licence identifiers. Opting in to the activation flow is optional - you can skip it and every free feature keeps working.

Your family history data is never sent to Freemius. No person, family, event, source or media record leaves your site, and neither does the name of any tree.

Terms of service: https://freemius.com/terms/
Privacy policy: https://freemius.com/privacy/

= 2. AncestorPress Support Service =

Purpose: the optional Help assistant, the AncestorPress Support Copilot, answers questions about using the plugin. Where an AI provider is connected in WordPress (Settings > Connectors), that provider answers first, at your own cost, and the [AncestorPress Support Service](https://bwtlsupport.com/), provided by Black and White Trading Ltd, supplies the matching documentation; if that provider cannot answer and the site is connected to the service, the assistant automatically falls back to the service. Where none is connected, the service answers a few questions a month itself, free. The assistant is read-only.

When: nothing is sent until an administrator opens the assistant and accepts its privacy notice. The acceptance is recorded with who gave it and when, and can be withdrawn on the Support screen.

Answered by your own AI provider: your question and chat history go only to that provider. The service is asked only for documentation, and receives the site address, the plugin and its version, the admin screen, and any Freemius installation ID or support token - never your question.

Answered by the service (no AI provider connected, or your AI provider's answer failed - in either case only when the site is connected through the Freemius opt-in or a support token on the Support screen): the question and up to 20 recent chat messages; the site address and any Freemius installation ID or support token, to authorise the request; this plugin's version, the versions of other active plugins whose folders begin "ap-" or "ancp-", the admin screen, and how many trees, people, families and charts exist, whether a profile page is set, and your thumbnail, privacy-default and living-person cutoff settings - never their contents. Your family history data is never sent: no person, family, event, source or media record leaves your site, and neither does the name of any tree. The free plan answers a limited number of questions a month.

Tickets: with a licence or support token, only when you open the ticket form and click "Create ticket" does the plugin also send the conversation, the details above, the question category, the contact email you enter (pre-filled with your WordPress account email) and the first and last name from your WordPress profile; these are kept as a support ticket. On the free plan no ticket form is offered, so none of this is sent, and help from a person is on the WordPress.org support forum.

Retention: questions are not stored, and the conversation stays in your browser until you leave the page. Authorisation checks are cached for up to 12 hours; rate-limit and free-plan counters are kept against a hash of your host name (monthly counts for about 40 days); daily usage counters with no site identifier are kept for up to 180 days. Please do not paste details of living people into a question.

Terms: https://ancestorpress.com/terms/
Privacy: https://ancestorpress.com/privacy-policy/

== Changelog ==

= 1.7.0 =
* Added (Pro): import photos with your tree. Upload a .zip or GEDCOM 7 .gdz archive containing your GEDCOM file and its media folder, and AP Family Trees imports each photo into your Media Library and attaches it to the right person automatically - no more linking images one by one. Plain .ged import is unchanged and still available on every plan.
* Improved: charts now open centred on the starting person instead of mid-chart, so wide ancestor and descendant charts are readable straight away. Reset view re-centres on that person too.
* Changed: the mouse wheel now pans the chart; hold Ctrl (or Cmd) and scroll to zoom, or use the on-chart zoom buttons. Shift + wheel pans sideways.
* Changed: the zoom buttons have moved to the top-right of the chart, clear of the chart controls.

= 1.6.11 =
* Added: on-chart zoom controls - every chart now has Zoom in, Zoom out and Reset view buttons in the corner, so you can navigate without relying on the mouse wheel, and Reset always returns the chart to how it first loaded if you zoom or pan too far.

= 1.6.10 =
* Fixed: chart zoom with the mouse wheel or trackpad was far too sensitive - a single scroll could jump the chart from unreadably small to overwhelmingly large with no controllable middle ground. Zoom now steps smoothly and is held within a sensible range, so you can settle on a readable size.

= 1.6.9 =
* Fixed: the chart "Show chart control panel" options (and the generations/export sub-options) did not save - the tick box came back unchecked after saving, and the panel showed or hid based on your plan rather than your choice. These toggles now save and apply correctly.

= 1.6.8 =
* Added: if a chart is set to show the per-person Profile link but no member profile page has been set up, AP Family Trees now shows a notice with a one-click button to create that page for you (previously the Profile link had nowhere to go and clicking a person did nothing).

= 1.6.7 =
* Fixed: pedigree charts did not show the per-box toolbar, gender colours or profile links, even when those options were switched on. Pedigree charts now render them the same as the other chart types, so the Profile button appears on each person's box and opens their profile page.

= 1.6.6 =
* Fixed: some Ancestry.com GEDCOM files still failed to import with "Could not parse the GEDCOM file" after 1.6.5 - an empty source citation (a SOUR entry with no linked source) aborted the whole import. These empty or malformed records are now skipped and the rest of the file imports normally.

= 1.6.5 =
* Fixed: some GEDCOM files — notably recent Ancestry.com exports — failed to import with "Could not parse the GEDCOM file" because the importer rejected the whole file as soon as it met a single tag it did not recognise. Unrecognised tags are now skipped and the rest of the file imports normally.
* Added: recognises the GensDataPro privacy tags on import. `_HID` marks a person as private/hidden, the same as a standard GEDCOM "confidential" restriction. (`_UNHID` is treated as "no restriction" and does not override your import-privacy or living-person settings.)

= 1.6.4 =
* Fixed: the plugin's Select2 library and other admin scripts/styles were loading on every wp-admin page instead of only AP Family Trees' own screens. This could conflict with other plugins that bundle their own Select2 (for example Advanced Custom Fields, whose field editor stopped responding). These assets now load only on AP Family Trees pages.

= 1.6.3 =
* Housekeeping: tidied the notes bundled with the Freemius SDK. No change to how the plugin works.

= 1.6.2 =
* Fixed: on some themes and block builders, charts on the public page could stay stuck on "Building chart..." and never render, even though they displayed correctly in the admin preview. The chart's data is now written directly into the page, so it can no longer be lost to script-loading order.
* Added: if a chart still cannot be displayed, it now shows a short explanation (and a caching/optimisation hint) after a few seconds instead of waiting indefinitely.

= 1.6.1 =
* Updated Freemius SDK to the latest version.
* Changed: the plugin menu now shows a Support link instead of the Contact Us form. Pro customers are taken to the AncestorPress support desk; free users are taken to the plugin's WordPress.org support forum.

= 1.6.0 =
* Fixed: importing a GEDCOM failed with "Sorry, you are not allowed to upload this file type" on servers running newer versions of PHP, whose file-type check labels GEDCOM files differently. GEDCOM files are now recognised by their contents.
* Fixed: names in a GEDCOM written as "Given /Surname/" with no separate given-name and surname lines - the way Family Tree Maker and several other programs export them - now import with the surname in the Surname field, instead of the whole name in First/given names and an empty surname index. Names recorded surname first, such as "/Kovacs/ Janos", keep their given names. To correct a tree imported before this release, delete it and import the file again.
* Fixed: GEDCOM export left out every person marked private - all of them on a site where new imports are set to private. Private people are now included, marked as private in the file.
* Fixed: people who share a surname now always list in the same order, so paged people lists no longer skip or repeat anyone.
* New: where an AI provider is connected in WordPress (Settings > Connectors), the Help assistant now answers on that provider, at your own cost, with the AncestorPress Support Service supplying the matching documentation. Previously every answer came from the service.
* Changed: the Help assistant's privacy notice now states that if your own AI provider cannot answer and the site is connected to the support service, the question and recent chat history go to the service. The readme's External services section describes what is sent in each case.
* Changed: the Freemius SDK is credited as GPLv3 in the readme (it was listed as MIT).

= 1.5.1 =
* Privacy: on a free site, the support assistant no longer offers to raise a support ticket. It previously did, and creating one sent the chat transcript, the diagnostic snapshot, the contact email address you entered and your WordPress first and last name - which the support service then declined, because free-plugin support is handled on the WordPress.org forum. Nothing ticket-only now leaves a free site.
* Privacy: a reply that carries no ticket number is no longer shown as a created ticket. The assistant shows the service's own message instead, and stops offering tickets on that page.
* Security: the chat history is now sent to the support service as separate form fields and sanitised as each one is read, rather than being decoded from a single combined value.
* Security: requests to the support service are now checked against private, loopback and link-local addresses and non-standard ports, with redirects checked the same way.
* Security: each support-assistant request now proves its security token and your permission as two separate checks, each reporting its own failure.
* Changed: the assistant's privacy notice and ticket form now state that the contact email address and your WordPress first and last name are sent with a ticket. Both were always sent; only the wording was incomplete. The readme already said so.
* Changed: the assistant can now answer from your own AI provider without any support service account or licence - answering locally and using the support service are independent.
* No change to family tree data, charts, GEDCOM import or export.

= 1.5.0 =
* Ancestor charts now stay compact at any depth. Previously the Ancestor Vertical, Ancestor Horizontal (pedigree) and Hourglass charts reserved space for every theoretical ancestor at each generation, so a deep tree with gaps (e.g. 10-12 generations) spread out into large empty areas with very long connecting lines. They now pack only the ancestors that actually exist, so deep trees stay readable. Complete trees are unchanged.
* New "Chart density" setting (per chart, Pro): Comfortable (default, unchanged), Compact, or Ultra compact - tightens the spacing on the ancestor charts so deep trees fit on screen. Does not affect the descendant charts.

= 1.4.3 =
* Privacy: living people are now shown as "Living" (instead of their name) to non-administrators on the interactive charts, in the relatives shown on a profile, and in the [apft-family-members] index - matching how private people are already handled. Administrators still see full names.
* Privacy: GEDCOM import now honours a record's "confidential" restriction, and the "Import people as private by default" setting now takes effect - both mark the imported person private. Previously neither was applied on import.
* Import: if a person record cannot be saved during a GEDCOM import, the import summary now reports how many were skipped instead of reporting a clean success.
* Fixed: saving a marriage date from the member edit screen now confirms the change was written, and reports an error if it was not, rather than always showing "saved".

= 1.4.2 =
* Fixed: the Custom Fields "Add Field" dialog would not open, so no custom fields could be added. This affected all sites and is now resolved.
* Fixed: the chart "Name format - first name only" option now takes effect on the interactive charts.
* Fixed: the built-in Help sidebars appear again on the plugin's admin screens.

= 1.4.1 =
* Fixed: burial, cremation, baptism and confirmation events are shown again on the public profile - they were stored and exported correctly but had stopped displaying.
* Fixed: a person's nickname is now shown in their name (e.g. John "Jack" Smith) on profiles and member lists.
* Fixed: marriage dates can now be entered and edited from the member edit screen, and the Add Family screen now saves the marriage date correctly.
* Fixed: the "Year only" date option now takes effect in chart tree boxes.
* Fixed: the [apft-family-members] list is now sorted by name even when everyone shares a surname.
* Fixed: custom fields could not be added on sites with only one family tree.

= 1.4.0 =
* Support assistant: on sites with a WordPress AI provider configured (WordPress 7.0+), the Help chat now answers locally with no account, token or service connection needed - the optional support service is only required for service-answered questions and reaching human support. Its network and request security were also hardened: outbound hub requests now reject private and non-standard destinations, every AJAX request verifies its nonce and capability independently, and all global identifiers carry the full vendor prefix.
* Security hardening: a citation or media link can now only be removed from the tree actually being edited - a manipulated row ID in an edit-screen request can no longer reach records in a different tree.
* Fixed: importing real-world GEDCOM files no longer floods the debug log with PHP 8 warnings on blank or malformed lines.
* The readme now introduces the other AncestorPress plugins.

= 1.3.2 =
* Housekeeping for WordPress.org compliance: five internal licence checks were written in forms that WordPress.org's plugin scanner flags. They have been rewritten to the standard form. No behaviour changes - free and Pro installations both work exactly as before.

= 1.3 =
* New: a Support Copilot. Every AP Family Trees admin screen now has a Help button that opens a chat answering usage and setup questions instantly, from documentation matched to your installed version. It is read-only and can never change anything on your site. It sends no family history data - no person, family, event, source or media record, and no tree name. Nothing is sent until you open it and accept its privacy notice, and there is a new AP Family Trees > Support screen where you can review the settings or withdraw consent.
* Fixed: PHP 8 fatal during Freemius opt-in on WordPress multisite - the bundled Freemius SDK now guards an unguarded count() when the plan list is not yet loaded. Network-admin activation could previously take down admin pages and, on some sites, the front end.
* Added an "== External services ==" section to this readme, documenting exactly what Freemius and the support assistant receive, and what they never receive.

= 1.2 =
* The shared AncestorPress data library moved to proper PHP namespaces with descriptive class names throughout, and its bundled GEDCOM parser is now vendor-scoped, preventing any clash with other plugins on the same site. Companion release for AP One-Name Studies, which requires AP Family Trees 1.2 or newer when both are installed.
* Database queries across the shared library now bind table names through WordPress identifier placeholders. Now requires WordPress 6.2 or newer.
* Admin screens no longer load fonts from an external CDN - typography now uses fonts available on your system, so admin pages make no third-party requests.
* Cleaner free/Pro separation: the member search feature, the premium chart styles with their floating chart controls, and the Pro+ appearance form now live entirely in files delivered only with the paid edition. The free plugin is unchanged in what it does - it simply no longer carries code it cannot use.

= 1.1 =
* GEDCOM export is now free for everyone.
* More complete GEDCOM import - notes and media are now imported.
* Rebuilt on a shared data engine for better reliability and performance on large trees.
* One-time database upgrade on update; your existing tree data is preserved automatically.

= 1.0.3 =
* GEDCOM export stays a free feature: export your complete lineage - people, families, events, relationships, notes and source citations - to any genealogy application at any time. The export engine now lives in the shared AncestorPress core.

= 1.0.2 =
* Licensing: Pro Plus detection now uses the immutable plan identifier, correcting an edge case where some paid customers could be treated as Pro Plus.

= 1.0.1 =
* Privacy: private people are no longer listed by the member-list shortcodes, and private relatives are shown as "Private" (unlinked) on profile pages, for non-administrators.
* Privacy: chart re-rooting now validates the requested person belongs to the chart's own tree.
* Security: hardened the admin "add child" dialog and import result messages against markup in imported names.
* Licensing: corrected Pro/Pro Plus gating for member search and chart types so premium features are enforced on the server, not only in the browser.
* Data integrity: deleting a person, family group or lineage now removes all related records (custom fields, images, links, events) instead of leaving orphaned rows.
* Import: uploaded GEDCOM files are stored in a protected directory, cleaned up after use, and a failed import no longer leaves a half-imported lineage behind.
* Options: fixed the Settings save button and the living-person year cutoff, which now drives import detection.
* Housekeeping: removed unused bundled libraries, corrected the Panzoom credit, fixed several display and database-compatibility issues.

= 1.0 =
* Initial public release.

== Upgrade Notice ==

= 1.7.0 =
Charts now open centred on the starting person, the mouse wheel pans (Ctrl/Cmd + wheel zooms), and the zoom buttons have moved to the top-right. Pro can also import photos with your tree from a .zip or .gdz archive, attaching each image to the right person automatically. Plain .ged import is unchanged on all plans.

= 1.6.11 =
Adds on-chart Zoom in / Zoom out / Reset view buttons so charts can be navigated without the mouse wheel. Recommended for everyone.

= 1.6.10 =
Fixes over-sensitive mouse-wheel/trackpad zoom on charts - zoom now steps smoothly and stays within a readable range. Recommended for anyone who found chart navigation hard to control.

= 1.6.9 =
Fixes the chart control-panel toggles, which did not save (the tick box reset after saving). Recommended for Pro users who use the on-chart control panel.

= 1.6.8 =
Adds a one-click prompt to create the member profile page when a chart uses the Profile link without one set up. Recommended for new Pro installs.

= 1.6.7 =
Fixes pedigree charts so the per-box toolbar, gender colours and profile links now appear when enabled, matching the other chart types. Recommended for anyone using pedigree charts.

= 1.6.6 =
Completes the 1.6.5 import fix: an empty source citation in some Ancestry.com GEDCOM files could still abort the import with Could not parse the GEDCOM file. Such records are now skipped. Recommended for all users.

= 1.6.5 =
Fixes GEDCOM imports that failed with Could not parse the GEDCOM file on some exports, including recent Ancestry.com files, and recognises GensDataPro privacy tags on import. Recommended for all users.

= 1.6.4 =
Fixes a conflict where the plugin loaded its Select2 library on all wp-admin pages, which could break other plugins that bundle their own Select2 (such as Advanced Custom Fields). Recommended for all users.

= 1.6.2 =
Fixes public charts that could stay stuck on Building chart on some themes and page builders, and adds a clear message if a chart still cannot be displayed. Recommended for all users.

= 1.6.1 =
Updates the bundled Freemius SDK and adds a Support link to the plugin menu. Recommended for all users.

= 1.6.0 =
GEDCOM import works again on newer PHP, Family Tree Maker surnames import correctly, and GEDCOM export no longer leaves out people marked private. Recommended for all users.

= 1.5.0 =
The ancestor charts (pedigree, ancestor vertical and horizontal, hourglass) now stay compact at any depth instead of spreading deep trees into large empty areas, and there is a new per-chart density setting. Descendant charts and complete trees are unchanged.

= 1.4.3 =
Privacy: living people now appear as Living, rather than their name, to non-administrators on charts, profiles and member lists; GEDCOM confidential records and the import-private-by-default setting are now honoured on import. Recommended for all users; no data changes.

= 1.4.2 =
Fixes the Custom Fields "Add Field" dialog (which would not open), the chart "first name only" option, and the admin help sidebars. Recommended for all users; no data changes.

= 1.4.1 =
Bug-fix release restoring burial/baptism/confirmation display, nicknames in names, marriage-date entry and editing, chart "year only" dates, member-list sorting, and custom fields on single-tree sites. Recommended for all users; no data changes.

= 1.3 =
Adds an optional support assistant and fixes a PHP 8 fatal that could occur when activating on WordPress multisite. Recommended for all users, and important if you run multisite.

= 1.2 =
Internal modernisation release; your data is untouched. Now requires WordPress 6.2 or newer. Required before installing AP One-Name Studies alongside this plugin.

= 1.1 =
This version upgrades to a new data engine. Your family tree data is migrated automatically and preserved. As with any major update, back up your site first.

= 1.0.3 =
Housekeeping release; no action needed.

= 1.0.2 =
Recommended for all users: privacy, security, licensing and data-integrity fixes.

= 1.0.1 =
Recommended for all users: privacy, security, licensing and data-integrity fixes.

= 1.0 =
Initial public release.
