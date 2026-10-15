# BWD local patch to the vendored Freemius SDK

**Applied:** 2026-10-15 · **Base SDK:** the genuine Freemius WordPress SDK **2.13.5** security
release (password-protected zip from the Freemius Developer Dashboard; not on GitHub before the
22 Oct 2026 disclosure). **Marker: `2.13.5`, unchanged.**

## What is patched

Six unguarded `count( $this->_plans )` calls in `includes/class-freemius.php` get
`is_array()` guards. On PHP 8 multisite, network activation reaches them with `_plans === false`,
which is a fatal TypeError. Freemius still had not fixed them in 2.13.5 (verified by diff,
15 Oct 2026). Nothing else differs from the genuine release.

## History, and the trap it left

The previous copy (22 Jul 2026) was **2.13.4** with these same guards, but it was relabelled
**2.13.5**. Freemius later shipped a real 2.13.5 as a security release, so any version-string
check reported that copy as patched when it was not. Compare the SDK by CONTENT, never by version.
Keep the marker equal to the genuine base; never bump it for a local patch.
