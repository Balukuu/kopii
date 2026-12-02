<?php
defined('KOPII_APP') or exit('Direct access denied.');

/**
 * English: the complete set every other language falls back to.
 *
 * To translate Kopii, copy this file to app/lang/xx.php (lg = Luganda, sw = Swahili, ...), change
 * 'language.name' to the language's own name, and translate the texts on the right. Keep the keys on
 * the left and any :placeholder words exactly as they are. A text you have not translated yet can be
 * deleted or left empty: English is shown in its place.
 */
return [
    'language.name' => 'English',

    // Main menu
    'nav.menu'           => 'Menu',
    'nav.main'           => 'Main',
    'nav.explore'        => 'Explore',
    'nav.categories'     => 'Categories',
    'nav.shop'           => 'Shop',
    'nav.post_request'   => 'Post a request',
    'nav.free'           => 'Free',
    'nav.help'           => 'Help',
    'nav.more'           => 'More',
    'nav.work_photos'    => 'Work photos',
    'nav.customer_needs' => 'What customers need',
    'nav.get_matched'    => 'Get matched',
    'nav.saved'          => 'Saved',
    'nav.safety'         => 'Safety tips',
    'nav.about'          => 'About Kopii',
    'nav.chat_wa'        => 'Chat with Kopii on WhatsApp',
    'nav.admin'          => 'Admin',
    'nav.dashboard'      => 'Dashboard',
    'nav.my_requests'    => 'My requests',
    'nav.account'        => 'Account',
    'nav.notifications'  => 'Notifications',
    'nav.logout'         => 'Log out',
    'nav.login'          => 'Log in',
    'nav.list_business'  => 'List your business',
    'nav.skip'           => 'Skip to main content',

    // Bottom bar on phones
    'bottom.label'     => 'Quick links',
    'bottom.home'      => 'Home',
    'bottom.search'    => 'Search',
    'bottom.saved'     => 'Saved',
    'bottom.account'   => 'Account',
    'bottom.dashboard' => 'Dashboard',
    'bottom.new'       => ':n new requests',

    // Footer
    'footer.popular_categories' => 'Popular categories',
    'footer.all_categories'     => 'All categories',
    'footer.popular_searches'   => 'Popular searches',
    'footer.in'                 => ':what in :town',
    'footer.customers'          => 'For customers',
    'footer.find_business'      => 'Find a business',
    'footer.businesses'         => 'For businesses',
    'footer.list_business'      => 'List your business',
    'footer.listing_rules'      => 'Listing rules',
    'footer.about_verified'     => 'About Kopii and the Verified badge',
    'footer.help'               => 'Help',
    'footer.help_faq'           => 'Help and questions',
    'footer.contact'            => 'Contact us',
    'footer.report'             => 'Report a problem',
    'footer.data_saver'         => 'Data saver',
    'footer.on'                 => 'on',
    'footer.off'                => 'off',
    'footer.data_saver_hint'    => 'Smaller photos, no animation',
    'footer.language'           => 'Language',
    'footer.language_apply'     => 'Change',
    'footer.tagline'            => 'Where Customers Meet Businesses',
    'footer.copyright'          => '© :year Kopii Online Uganda',
    'footer.terms'              => 'Terms',
    'footer.privacy'            => 'Privacy',
    'footer.developed_by'       => 'Developed by',

    // Help button
    'help.button' => 'Help',
    'help.title'  => 'How can we help?',
    'help.faq'    => 'Questions and answers',
    'help.report' => 'Report a problem',
    'help.wa_greeting' => 'Hi Kopii, I need help with ',

    // Saved-businesses tray
    'tray.label'   => 'Compare saved businesses',
    'tray.count'   => ':n saved businesses',
    'tray.hint'    => 'Compare their work and prices side by side',
    'tray.compare' => 'Compare them',
    'tray.clear'   => 'Clear',

    // Actions used across the site
    'action.call'           => 'Call',
    'action.whatsapp'       => 'WhatsApp',
    'action.get_quote'      => 'Get a quote',
    'action.message_seller' => 'Message seller',
    'action.save'           => 'Save',
    'action.saved'          => 'Saved',
    'action.share'          => 'Share',
    'action.send_request'   => 'Send request',
    'action.see_all'        => 'See all',
    'action.close'          => 'Close',

    // Money and trust
    'safety.line'   => "Kopii doesn't take payments yet. Agree the price in writing and don't pay everything upfront.",
    'safety.link'   => 'Safety tips',
    'verified.tip'  => "Kopii checked this business's phone, photos and prices.",
    'verified.how'  => 'How we check',
];
