package com.khansmart.otpsender

object ApiConfig {
    // Replace with your HTTPS Hostinger API URL. Keep trailing slash off.
    const val BASE_URL = "https://otp.searchani.com/otp-api"
    // Must match ADMIN_API_TOKEN in backend/api/config.php.
    // For a real deployment, do not commit this token to a public repository.
    const val ADMIN_TOKEN = "REPLACE_WITH_THE_SAME_LONG_RANDOM_TOKEN"
}
