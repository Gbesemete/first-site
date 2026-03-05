<?php
session_start();

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function isEmployer() {
    return isset($_SESSION['user_type']) && $_SESSION['user_type'] == 'employer';
}

function isJobSeeker() {
    return isset($_SESSION['user_type']) && $_SESSION['user_type'] == 'job_seeker';
}

function redirect($url) {
    header("Location: $url");
    exit();
}
?>