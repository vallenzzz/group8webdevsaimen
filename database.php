<?php
    $db_server = "localhost";
    $db_user = "root";
    $db_pass = "";
    $db_name = "calmcampus";

    $conn = mysqli_connect($db_server, $db_user, $db_pass, $db_name);

    if (!$conn) {
        die("Tak connect: " . mysqli_connect_error());
    }

    $table_sql = "CREATE TABLE IF NOT EXISTS users (
      user_id INT AUTO_INCREMENT PRIMARY KEY,
      full_name VARCHAR(100) NOT NULL,
      matric_no VARCHAR(30) NOT NULL UNIQUE,
      email VARCHAR(150) NOT NULL UNIQUE,
      password_hash VARCHAR(255) NOT NULL,
      role ENUM('student','admin') NOT NULL DEFAULT 'student',
      created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB";
    mysqli_query($conn, $table_sql);

    // Create Forum Posts table (now includes view_count directly)
    $posts_sql = "CREATE TABLE IF NOT EXISTS forum_posts (
        post_id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        author_name VARCHAR(100) NOT NULL,
        category VARCHAR(50) NOT NULL,
        title VARCHAR(200) NOT NULL,
        content TEXT NOT NULL,
        support_count INT DEFAULT 0,
        view_count INT DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB";
    mysqli_query($conn, $posts_sql);

    // Safely add view_count only if missing (MariaDB/XAMPP safe syntax)
    mysqli_query($conn, "ALTER TABLE forum_posts ADD COLUMN IF NOT EXISTS view_count INT DEFAULT 0");

    // Create Forum Replies table
    $replies_sql = "CREATE TABLE IF NOT EXISTS forum_replies (
        reply_id INT AUTO_INCREMENT PRIMARY KEY,
        post_id INT NOT NULL,
        author_name VARCHAR(100) NOT NULL,
        reply_text TEXT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB";
    mysqli_query($conn, $replies_sql);

    // Create forum_hugs table to limit 1 hug per student per post
    $hugs_sql = "CREATE TABLE IF NOT EXISTS forum_hugs (
        hug_id INT AUTO_INCREMENT PRIMARY KEY,
        post_id INT NOT NULL,
        user_id INT NOT NULL,
        UNIQUE KEY unique_hug (post_id, user_id)
    ) ENGINE=InnoDB";
    mysqli_query($conn, $hugs_sql);
?>
