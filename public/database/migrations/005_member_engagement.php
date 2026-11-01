<?php
// Features carried over from the old portal: elections and voting, messages to members (portal inbox),
// comments and star ratings on news posts, and articles written by members.
return function (mysqli $con): string {
    $T = 'ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';
    $tables = [
        "CREATE TABLE IF NOT EXISTS am_elections (
            id INT AUTO_INCREMENT PRIMARY KEY,
            title VARCHAR(160) NOT NULL,
            type VARCHAR(12) NOT NULL DEFAULT 'National',
            zone VARCHAR(80) NULL,
            year SMALLINT NOT NULL,
            description TEXT NULL,
            application_start DATETIME NOT NULL,
            application_end DATETIME NOT NULL,
            voting_start DATETIME NOT NULL,
            voting_end DATETIME NOT NULL,
            results_published TINYINT(1) NOT NULL DEFAULT 0,
            created_by INT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) $T",
        "CREATE TABLE IF NOT EXISTS am_election_positions (
            id INT AUTO_INCREMENT PRIMARY KEY,
            election_id INT NOT NULL,
            title VARCHAR(120) NOT NULL,
            sort_order INT NOT NULL DEFAULT 0,
            INDEX (election_id)
        ) $T",
        "CREATE TABLE IF NOT EXISTS am_election_candidates (
            id INT AUTO_INCREMENT PRIMARY KEY,
            election_id INT NOT NULL,
            position_id INT NOT NULL,
            member_id INT NOT NULL,
            manifesto TEXT NULL,
            status VARCHAR(10) NOT NULL DEFAULT 'pending',
            review_note VARCHAR(500) NULL,
            reviewed_by INT NULL,
            reviewed_at DATETIME NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY one_position_per_election (election_id, member_id),
            INDEX (position_id, status)
        ) $T",
        // Who has voted for which position (one vote each) is kept apart from the ballots, so votes stay secret.
        "CREATE TABLE IF NOT EXISTS am_election_voters (
            election_id INT NOT NULL,
            position_id INT NOT NULL,
            member_id INT NOT NULL,
            voted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (position_id, member_id),
            INDEX (election_id)
        ) $T",
        "CREATE TABLE IF NOT EXISTS am_election_ballots (
            id INT AUTO_INCREMENT PRIMARY KEY,
            election_id INT NOT NULL,
            position_id INT NOT NULL,
            candidate_id INT NOT NULL,
            INDEX (position_id, candidate_id)
        ) $T",
        "CREATE TABLE IF NOT EXISTS am_member_messages (
            id INT AUTO_INCREMENT PRIMARY KEY,
            subject VARCHAR(200) NOT NULL,
            body MEDIUMTEXT NOT NULL,
            audience VARCHAR(40) NOT NULL,
            email_copy TINYINT(1) NOT NULL DEFAULT 0,
            recipients INT NOT NULL DEFAULT 0,
            sent_by INT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) $T",
        "CREATE TABLE IF NOT EXISTS am_member_message_recipients (
            message_id INT NOT NULL,
            member_id INT NOT NULL,
            read_at DATETIME NULL,
            emailed_at DATETIME NULL,
            PRIMARY KEY (message_id, member_id),
            INDEX (member_id, read_at)
        ) $T",
        "CREATE TABLE IF NOT EXISTS am_member_message_replies (
            id INT AUTO_INCREMENT PRIMARY KEY,
            message_id INT NOT NULL,
            member_id INT NULL,
            admin_id INT NULL,
            body TEXT NOT NULL,
            read_at DATETIME NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX (message_id), INDEX (member_id)
        ) $T",
        "CREATE TABLE IF NOT EXISTS am_post_comments (
            id INT AUTO_INCREMENT PRIMARY KEY,
            post_id INT NOT NULL,
            parent_id INT NULL,
            member_id INT NULL,
            admin_id INT NULL,
            name VARCHAR(120) NOT NULL,
            email VARCHAR(190) NULL,
            body TEXT NOT NULL,
            status VARCHAR(10) NOT NULL DEFAULT 'pending',
            ip_address VARCHAR(45) NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX (post_id, status), INDEX (status)
        ) $T",
        "CREATE TABLE IF NOT EXISTS am_post_ratings (
            post_id INT NOT NULL,
            voter CHAR(64) NOT NULL,
            rating TINYINT NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (post_id, voter)
        ) $T",
    ];
    foreach ($tables as $sql) mysqli_query($con, $sql);

    // Member-written articles live in am_posts (status 'review' until an editor publishes them).
    $cols = [
        'author_member_id' => "ALTER TABLE am_posts ADD COLUMN author_member_id INT NULL AFTER author_name",
        'document'         => "ALTER TABLE am_posts ADD COLUMN document VARCHAR(255) NULL AFTER cover_image",
        'review_note'      => "ALTER TABLE am_posts ADD COLUMN review_note VARCHAR(500) NULL AFTER status",
    ];
    foreach ($cols as $col => $sql) {
        $exists = mysqli_query($con, "SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'am_posts' AND COLUMN_NAME = '$col'");
        if (!mysqli_fetch_row($exists)) mysqli_query($con, $sql);
    }

    $defaults = [
        'election_contest_professional_only' => '1', 'election_contest_requires_dues' => '1',
        'election_vote_requires_certificate' => '1', 'election_vote_requires_dues' => '1',
        'comments_enabled' => '1', 'ratings_enabled' => '1', 'member_articles_enabled' => '1',
    ];
    foreach ($defaults as $k => $v) mysqli_query($con, "INSERT IGNORE INTO am_settings (setting_key, setting_value) VALUES ('$k', '$v')");
    return 'elections, member messages, post comments and ratings, member articles';
};
