<?php
defined('KOPII_APP') or exit('Direct access denied.');

/**
 * Organisations shown in the "Trusted By Leading Brands and Startups" bar under the home hero.
 *
 * The bar is hidden while this list is empty. Only add a client who has agreed to be named, with
 * their real logo file: a logo here tells visitors that organisation hired through Kopii.
 * (The sample logos that used to be listed are still in assets/images/clients/ and are not shown.)
 *
 *   'name'       Shown to screen readers and if the logo fails to load.
 *   'logo'       Path under the site root. SVG or PNG; a wide logo about 240x48 on a transparent
 *                background works best. The bar shows logos in grey so mixed colours look consistent.
 *   'width'      Intrinsic size of the logo file, so the bar does not jump while it loads.
 *   'height'
 *   'case_study' true to show a "Watch the Case Study" link under the logo.
 *   'query'      What that link searches the work gallery for (defaults to the name).
 *
 * Example:
 *   ['name' => 'Example Hotel', 'logo' => 'assets/images/clients/example-hotel.svg', 'width' => 240, 'height' => 64, 'case_study' => false],
 */
return [
];
