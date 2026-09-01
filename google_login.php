<?php
// Section: Start the shared project session
require_once 'includes/session.php';

// Section: Load Google OAuth credentials
require_once 'config/google_oauth.php';

// Section: Check if Google OAuth credentials have been configured
if (empty($googleClientId) || empty($googleClientSecret) || strpos($googleClientId, 'YOUR_GOOGLE_CLIENT_ID') !== false) {
    header('Location: login.php?google_error=not_configured');
    exit;
}

// Section: Generate a random state value to protect against CSRF
$state = bin2hex(random_bytes(16));
$_SESSION['google_oauth_state'] = $state;

// Section: Build the Google authorization URL
$params = [
    'client_id' => $googleClientId,
    'redirect_uri' => $googleRedirectUri,
    'response_type' => 'code',
    'scope' => 'openid email profile',
    'state' => $state,
    'access_type' => 'online',
    'prompt' => 'select_account'
];

header('Location: https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query($params));
exit;