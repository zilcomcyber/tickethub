<?php
class DarajaAPI {
    private $consumer_key;
    private $consumer_secret;
    private $environment; // 'sandbox' or 'production'
    private $shortcode;
    private $passkey;
    private $callback_url;
    
    public function __construct() {
        $this->consumer_key = defined('DARAJA_CONSUMER_KEY') ? DARAJA_CONSUMER_KEY : '';
        $this->consumer_secret = defined('DARAJA_CONSUMER_SECRET') ? DARAJA_CONSUMER_SECRET : '';
        $this->environment = defined('DARAJA_ENVIRONMENT') ? DARAJA_ENVIRONMENT : 'sandbox';
        $this->shortcode = defined('DARAJA_SHORTCODE') ? DARAJA_SHORTCODE : '';
        $this->passkey = defined('DARAJA_PASSKEY') ? DARAJA_PASSKEY : '';
        
        // Configure callback URL for Replit environment
        if (strpos(BASE_URL, 'localhost') !== false || strpos(BASE_URL, '127.0.0.1') !== false) {
            $this->callback_url = 'https://webhook.site/unique-id'; // Replace with actual webhook.site URL for testing
        } else {
            $this->callback_url = BASE_URL . 'actions/daraja_callback.php';
        }
    }
    
    private function getBaseUrl() {
        return $this->environment === 'production' 
            ? 'https://api.safaricom.co.ke' 
            : 'https://sandbox.safaricom.co.ke';
    }
    
    public function getAccessToken() {
        $url = $this->getBaseUrl() . '/oauth/v1/generate?grant_type=client_credentials';
        $credentials = base64_encode($this->consumer_key . ':' . $this->consumer_secret);
        
        // Debug logging
        error_log("Daraja API Debug - Environment: " . $this->environment);
        error_log("Daraja API Debug - URL: " . $url);
        error_log("Daraja API Debug - Consumer Key: " . $this->consumer_key);
        error_log("Daraja API Debug - Consumer Secret: " . substr($this->consumer_secret, 0, 4) . "...");
        
        $curl = curl_init();
        curl_setopt_array($curl, [
            CURLOPT_URL => $url,
            CURLOPT_HTTPHEADER => [
                'Authorization: Basic ' . $credentials,
                'Content-Type: application/json'
            ],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => false,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_USERAGENT => 'MinerHub/1.0'
        ]);
        
        $response = curl_exec($curl);
        $http_code = curl_getinfo($curl, CURLINFO_HTTP_CODE);
        $curl_error = curl_error($curl);
        curl_close($curl);
        
        // Enhanced error logging
        error_log("Daraja API Response - HTTP Code: " . $http_code);
        error_log("Daraja API Response - Body: " . $response);
        if ($curl_error) {
            error_log("Daraja API cURL Error: " . $curl_error);
        }
        
        // Check for network connectivity issues
        if ($http_code === 0 || $curl_error) {
            error_log("Daraja API - Network connectivity issue detected");
            return false; // Explicit false for network issues
        }
        
        if ($http_code === 200) {
            $result = json_decode($response, true);
            if (isset($result['access_token'])) {
                error_log("Daraja API - Access token obtained successfully");
                return $result['access_token'];
            } else {
                error_log("Daraja API - No access token in response: " . json_encode($result));
                return null;
            }
        }
        
        error_log("Daraja API Access Token Error - HTTP Code: $http_code, Response: $response");
        return null;
    }
    
    public function isNetworkAvailable() {
        $access_token = $this->getAccessToken();
        return $access_token !== false; // false means network issue, null means API issue
    }
    
    public function initiateSTKPush($phone_number, $amount, $account_reference, $transaction_desc) {
        $access_token = $this->getAccessToken();
        if (!$access_token) {
            return ['success' => false, 'message' => 'Failed to get access token'];
        }
        
        $timestamp = date('YmdHis');
        $password = base64_encode($this->shortcode . $this->passkey . $timestamp);
        
        // Format phone number (remove leading 0, add 254)
        $formatted_phone = $this->formatPhoneNumber($phone_number);
        if (!$formatted_phone) {
            return ['success' => false, 'message' => 'Invalid phone number format'];
        }
        
        $url = $this->getBaseUrl() . '/mpesa/stkpush/v1/processrequest';
        
        $curl_post_data = [
            'BusinessShortCode' => $this->shortcode,
            'Password' => $password,
            'Timestamp' => $timestamp,
            'TransactionType' => 'CustomerPayBillOnline',
            'Amount' => $amount,
            'PartyA' => $formatted_phone,
            'PartyB' => $this->shortcode,
            'PhoneNumber' => $formatted_phone,
            'CallBackURL' => $this->callback_url,
            'AccountReference' => $account_reference,
            'TransactionDesc' => $transaction_desc
        ];
        
        $curl = curl_init();
        curl_setopt_array($curl, [
            CURLOPT_URL => $url,
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                'Authorization: Bearer ' . $access_token
            ],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode($curl_post_data),
            CURLOPT_SSL_VERIFYPEER => false
        ]);
        
        $response = curl_exec($curl);
        $http_code = curl_getinfo($curl, CURLINFO_HTTP_CODE);
        curl_close($curl);
        
        $result = json_decode($response, true);
        
        if ($http_code === 200 && isset($result['ResponseCode']) && $result['ResponseCode'] === '0') {
            return [
                'success' => true,
                'checkout_request_id' => $result['CheckoutRequestID'],
                'merchant_request_id' => $result['MerchantRequestID'],
                'message' => 'STK push sent successfully'
            ];
        }
        
        error_log("Daraja STK Push Error: " . $response);
        return [
            'success' => false,
            'message' => $result['errorMessage'] ?? 'STK push failed',
            'error_code' => $result['errorCode'] ?? 'UNKNOWN'
        ];
    }
    
    private function formatPhoneNumber($phone_number) {
        // Remove any spaces or special characters
        $phone = preg_replace('/[^0-9]/', '', $phone_number);
        
        // Handle different formats
        if (preg_match('/^0([71]\d{8})$/', $phone, $matches)) {
            return '254' . $matches[1]; // Convert 07xxxxxxxx to 2547xxxxxxxx
        } elseif (preg_match('/^254([71]\d{8})$/', $phone)) {
            return $phone; // Already in correct format
        }
        
        return null; // Invalid format
    }
    
    public function querySTKStatus($checkout_request_id) {
        $access_token = $this->getAccessToken();
        if (!$access_token) {
            return ['success' => false, 'message' => 'Failed to get access token'];
        }
        
        $timestamp = date('YmdHis');
        $password = base64_encode($this->shortcode . $this->passkey . $timestamp);
        
        $url = $this->getBaseUrl() . '/mpesa/stkpushquery/v1/query';
        
        $curl_post_data = [
            'BusinessShortCode' => $this->shortcode,
            'Password' => $password,
            'Timestamp' => $timestamp,
            'CheckoutRequestID' => $checkout_request_id
        ];
        
        $curl = curl_init();
        curl_setopt_array($curl, [
            CURLOPT_URL => $url,
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                'Authorization: Bearer ' . $access_token
            ],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode($curl_post_data),
            CURLOPT_SSL_VERIFYPEER => false
        ]);
        
        $response = curl_exec($curl);
        curl_close($curl);
        
        return json_decode($response, true);
    }
}
?>
