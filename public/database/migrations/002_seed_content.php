<?php
// Starting content: settings, leadership, affiliations, the 2023 summit and a launch post.
// Values come from includes/config.php and the previous ampon.org.
return function (mysqli $con): string {
    $settings = [
        'org_email'           => ORG['emails'][0],
        'org_email_2'         => ORG['emails'][1],
        'org_phone'           => ORG['phones'][0],
        'org_phone_2'         => ORG['phones'][1],
        'org_address'         => ORG['address']['street'] . ', ' . ORG['address']['locality'],
        'social_x'            => ORG['social']['x'],
        'social_facebook'     => ORG['social']['facebook'],
        'bank_name'           => ORG['bank']['bank'],
        'bank_account_name'   => ORG['bank']['name'],
        'bank_account_no'     => ORG['bank']['account'],
        'stat_members'        => (string)STATS['members'],
        'stat_organisations'  => (string)STATS['organisations'],
        'stat_professional'   => (string)STATS['professional'],
        'stat_associate'      => (string)STATS['associate'],
        'stat_corporate'      => (string)STATS['corporate'],
        'notify_email'        => MAIL_TO,
        'dues_professional'   => '0',
        'dues_associate'      => '0',
        'dues_student'        => '0',
        'dues_corporate'      => '0',
        'adsense_enabled'     => '1',
        'admin_2fa_required'  => '0',
        'analytics_ip_days'   => '90',
        'employers'           => implode("\n", [
            'Nigerian Meteorological Agency (NiMet)', 'Nigerian Air Force', 'Nigerian Navy', 'Nigerian Civil Aviation Authority',
            'Nigeria Hydrological Services Agency', 'National Space Research and Development Agency',
            'Lower Benue River Basin Development Authority', 'Trans-African Hydro-Meteorological Observatory (TAHMO)',
            'Meteorological Service of Canada',
        ]),
        'institutions'        => implode("\n", [
            'Bayero University Kano', 'Kano University of Science and Technology, Wudil', 'Nigeria Maritime University, Okerenkoko',
            'Umaru Musa Yar’adua University, Katsina', 'Federal University of Technology, Akure', 'University of Lagos',
        ]),
        'training_centres'    => implode("\n", ['MMIA, Ikeja', 'RMTC, Oshodi', 'MAKIA, Kano']),
    ];
    foreach ($settings as $k => $v) {
        dbRun("INSERT IGNORE INTO am_settings (setting_key, setting_value) VALUES (?, ?)", [$k, $v]);
    }

    if (!dbValue("SELECT COUNT(*) FROM am_leaders")) {
        foreach (LEADERSHIP as $i => $l) {
            dbRun("INSERT INTO am_leaders (name, role, sort_order) VALUES (?, ?, ?)", [$l['name'], $l['role'], ($i + 1) * 10]);
        }
    }
    if (!dbValue("SELECT COUNT(*) FROM am_affiliations")) {
        foreach (AFFILIATIONS as $i => $a) {
            dbRun("INSERT INTO am_affiliations (name, url, logo, description, sort_order) VALUES (?, ?, ?, ?, ?)",
                  [$a['name'], $a['url'], '/assets/img/partners/' . $a['logo'], $a['text'], ($i + 1) * 10]);
        }
    }
    if (!dbValue("SELECT COUNT(*) FROM am_events")) {
        dbRun("INSERT INTO am_events (title, slug, summary, body, image, venue, city, starts_at, registration_url, status) VALUES (?,?,?,?,?,?,?,?,?, 'published')", [
            'AMPON Mid-Year Meteorological Summit & Award',
            'mid-year-meteorological-summit-2023',
            'A day of presentations, syndicate discussions, workshops, exhibitions, networking and awards for members and partners.',
            '<p>The AMPON Mid-Year Meteorological Summit &amp; Award brought members and partners together in the Federal Capital Territory.</p><h3>Programme</h3><ul><li>Presentations by speakers</li><li>Syndicate sessions and discussion</li><li>Question &amp; answer</li><li>Workshop and exhibitions</li><li>Networking</li><li>Gifts and awards</li></ul>',
            '/assets/img/photos/river-sunset-1600.webp',
            'Banquet Hall, National Centre for Women Development, Central Business District',
            'Abuja',
            '2023-07-13 00:00:00', // date from the events.ampon.org countdown; time unknown
            EVENTS_URL,
        ]);
    }
    if (!dbValue("SELECT COUNT(*) FROM am_posts")) {
        dbRun("INSERT INTO am_posts (title, slug, excerpt, body, cover_image, category, status, featured, author_name, published_at) VALUES (?,?,?,?,?,?, 'published', 1, 'AMPON Secretariat', NOW())", [
            'Welcome to the new AMPON website',
            'welcome-to-the-new-ampon-website',
            'A new home for Nigeria’s meteorological professionals — with online membership, dues, certificates and a stronger voice on climate action.',
            '<p>We are pleased to welcome you to the new website of the Association of Meteorological Professionals of Nigeria (AMPON).</p><p>The new site brings together everything our members, partners and the public need:</p><ul><li><strong>Online membership</strong> — apply, track your application, pay your dues and download your membership certificate from the member portal.</li><li><strong>Certificate verification</strong> — employers and partners can confirm a member’s status online.</li><li><strong>Climate action</strong> — our agenda for early warnings, climate literacy and Green Earth restoration.</li><li><strong>Partnerships and donations</strong> — new ways for organisations and individuals to support our work.</li></ul><p>Registered members of the previous portal will receive instructions on activating their accounts. If you have any questions, please contact the secretariat.</p>',
            '/assets/img/photos/hero-obudu-1600.webp',
            'Announcements',
        ]);
    }
    return 'settings, leadership, affiliations, 1 event and 1 post seeded';
};
