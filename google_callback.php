<?php
// Section: Start the shared project session
require_once 'includes/session.php';

// Section: Include database connection and Google OAuth credentials
require_once 'config/db.php';
require_once 'config/google_oauth.php';

// Section: Verify the state value to protect against CSRF
$expectedState = $_SESSION['google_oauth_state'] ?? null;
unset($_SESSION['google_oauth_state']);

if (!$expectedState || !isset($_GET['state']) || !hash_equals($expectedState, $_GET['state'])) {
    header('Location: login.php?google_error=state');
    exit;
}

// Section: Handle Google returning an error (e.g. access_denied) or missing authorization code
if (isset($_GET['error']) || !isset($_GET['code'])) {
    header('Location: login.php?google_error=cancelled');
    exit;
}

// Section: Exchange the authorization code for an access token
$tokenPayload = [
    'code' => $_GET['code'],
    'client_id' => $googleClientId,
    'client_secret' => $googleClientSecret,
    'redirect_uri' => $googleRedirectUri,
    'grant_type' => 'authorization_code'
];

$tokenCurl = curl_init('https://oauth2.googleapis.com/token');
curl_setopt_array($tokenCurl, [
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => http_build_query($tokenPayload),
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT => 20,
    CURLOPT_HTTPHEADER => ['Content-Type: application/x-www-form-urlencoded']
]);
$tokenResponse = curl_exec($tokenCurl);
$tokenCurlError = curl_error($tokenCurl);
$tokenCurlErrno = curl_errno($tokenCurl);
curl_close($tokenCurl);

$tokenData = json_decode((string) $tokenResponse, true);

if ($tokenCurlError || empty($tokenData['access_token'])) {
    error_log('Google token exchange failed: (errno: ' . $tokenCurlErrno . ') ' . $tokenCurlError . ' Response: ' . $tokenResponse);
    header('Location: login.php?google_error=token');
    exit;
}

// Section: Fetch the signed-in user's Google profile
$profileCurl = curl_init('https://www.googleapis.com/oauth2/v3/userinfo');
curl_setopt_array($profileCurl, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT => 20,
    CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . $tokenData['access_token']]
]);
$profileResponse = curl_exec($profileCurl);
$profileCurlError = curl_error($profileCurl);
curl_close($profileCurl);

$profile = json_decode((string) $profileResponse, true);

if (empty($profile['email']) || empty($profile['sub']) || empty($profile['email_verified'])) {
    header('Location: login.php?google_error=profile');
    exit;
}

$googleId = $profile['sub'];
$email = strtolower(trim($profile['email']));
$fullName = trim($profile['name'] ?? '') ?: $email;

// Section: Look up an existing account by Google ID first, then by email
$lookupQuery = $pdo->prepare(
    'SELECT id, full_name, email, role, status, google_id
     FROM users
     WHERE google_id = :google_id OR email = :email
     ORDER BY (google_id <=> :google_id_first) DESC
     LIMIT 1'
);
$lookupQuery->execute(['google_id' => $googleId, 'email' => $email, 'google_id_first' => $googleId]);
$user = $lookupQuery->fetch();

if ($user) {
    // Section: Google Sign-In is only available to customer accounts
    if ($user['role'] !== 'customer') {
        header('Location: login.php?google_error=role');
        exit;
    }

    // Section: Block inactive accounts
    if ($user['status'] !== 'active') {
        header('Location: login.php?google_error=inactive');
        exit;
    }

    // Section: Never auto-link to a password account, because its email was never verified
    if ($user['google_id'] !== $googleId) {
        header('Location: login.php?google_error=link');
        exit;
    }

    $userId = (int) $user['id'];
    $sessionFullName = $user['full_name'];
    $sessionEmail = $user['email'];
} else {
    // Section: Create a brand-new customer account (no password required for Google accounts)
    $insertQuery = $pdo->prepare(
        'INSERT INTO users (full_name, email, password, google_id, role, status)
         VALUES (:full_name, :email, NULL, :google_id, :role, :status)'
    );
    $insertQuery->execute([
        'full_name' => $fullName,
        'email' => $email,
        'google_id' => $googleId,
        'role' => 'customer',
        'status' => 'active'
    ]);

    $userId = (int) $pdo->lastInsertId();
    $sessionFullName = $fullName;
    $sessionEmail = $email;
}
// Section: Prevent session fixation and log the customer in
session_regenerate_id(true);
$_SESSION['user_id'] = $userId;
$_SESSION['full_name'] = $sessionFullName;
$_SESSION['email'] = $sessionEmail;
$_SESSION['role'] = 'customer';

header('Location: customer/dashboard.php');
exit;
