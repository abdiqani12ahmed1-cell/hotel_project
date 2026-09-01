<?php
// Section: Load .env file first so getenv() below can see it
require_once __DIR__ . '/../includes/env_loader.php';

// Section: Google OAuth 2.0 credentials
// Get these from Google Cloud Console -> APIs & Services -> Credentials
$googleClientId = trim((string) (getenv('GOOGLE_CLIENT_ID') ?: ''));
$googleClientSecret = trim((string) (getenv('GOOGLE_CLIENT_SECRET') ?: ''));

// Section: Must exactly match an "Authorized redirect URI" configured in Google Cloud Console
$detectedScheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$detectedHost = $_SERVER['HTTP_HOST'] ?? 'localhost';
$scriptDir = dirname($_SERVER['SCRIPT_NAME'] ?? '');
$scriptDir = ($scriptDir === '/' || $scriptDir === '\\' || $scriptDir === '.') ? '' : '/' . trim($scriptDir, '/\\');

// Section: Build default callback URL based on current host and path
$defaultRedirectUri = "{$detectedScheme}://{$detectedHost}/hms/google_callback.php";
$googleRedirectUri = getenv('GOOGLE_REDIRECT_URI') ?: $defaultRedirectUri;
