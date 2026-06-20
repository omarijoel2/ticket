<?php

namespace App\Jobs;

use App\Models\b2c_payments;
use App\Models\player;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class B2CPayments implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $phoneNumber;
    public $amount; 

    /**
     * Create a new job instance.
     */
    public function __construct($phoneNumber, $amount)
    {
        $this->phoneNumber  =   $phoneNumber;
        $this->amount       =   $amount;

    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        $b2c_consumerKey    = env('SAFARICOM_B2C_CONSUMER_KEY', '');
        $b2c_consumerSecret = env('SAFARICOM_B2C_CONSUMER_SECRET', '');
        $b2c_username       = env('SAFARICOM_B2C_USERNAME', '');
        $b2c_paybill        = env('SAFARICOM_B2C_PAYBILL', '');

        // Use the pre-encrypted security credential directly (encrypted with Safaricom production cert)
        $securityCredential = env('SAFARICOM_B2C_SECURITY_CREDENTIAL', '');

        // Ensure we have a valid access token
        $b2c_bearer = Cache::get('b2c_access_token');
        if (empty($b2c_bearer)) {
            Log::info('B2C: No cached token, fetching new one.');
            try {
                $this->getAccessToken($b2c_consumerKey, $b2c_consumerSecret);
            } catch (\Throwable $th) {
                Log::error('B2C: Failed to fetch access token', ['error' => $th->getMessage()]);
                return;
            }
            $b2c_bearer = Cache::get('b2c_access_token');
        }

        if (empty($b2c_bearer)) {
            Log::error('B2C: No access token available, aborting payment request.');
            return;
        }

        $amount   = $this->amount;
        $response = $this->b2cPayment($b2c_bearer, $securityCredential, $amount, $b2c_paybill, $this->phoneNumber, $b2c_username);

        // Token expired — refresh and retry once
        $errorCode = $response['errorCode'] ?? $response['ResultCode'] ?? null;
        if ($errorCode == '401.002.01' || $errorCode == '401.002.02') {
            Log::warning('B2C: Access token expired, refreshing.');
            try {
                $this->getAccessToken($b2c_consumerKey, $b2c_consumerSecret);
            } catch (\Throwable $th) {
                Log::error('B2C: Failed to refresh access token', ['error' => $th->getMessage()]);
                return;
            }
            $b2c_bearer = Cache::get('b2c_access_token');
            $response   = $this->b2cPayment($b2c_bearer, $securityCredential, $amount, $b2c_paybill, $this->phoneNumber, $b2c_username);
        }

        Log::info('B2C: Final response', ['response' => $response]);
    }

    public function b2cPayment($bearer,$securityCredential,$amount,$paybill, $recepient,$initiator)
    {
        $url            =   'https://api.safaricom.co.ke/mpesa/b2c/v1/paymentrequest';
        $json_data = array(
            "InitiatorName"         =>  $initiator,
            "SecurityCredential"    =>  $securityCredential,
            "CommandID"             =>  "PromotionPayment",
            "Amount"                =>  $amount,
            "PartyA"                =>  $paybill,
            "PartyB"                =>  $recepient,
            "Remarks"               =>  "Testing",
            "QueueTimeOutURL"       =>  env('APP_URL', '') . "/api/b2cResponse",
            "ResultURL"             =>  env('APP_URL', '') . "/api/b2cResponse",
            "Occasion"              =>  "Testing"
        );



    try {
        $response = Http::withHeaders([
            'Content-Type' => 'application/json',
            'Authorization' => $bearer,
        ])
            ->post($url, $json_data);

        $response_array = $response->json();

        if ($response->successful()) {
            Log::info('B2C push request successful', ['response' => $response_array]);
            
            $msisdn =   substr($recepient,-9);

            $player =   player::where('number',$msisdn)->first();

            if (!$player) {
                Log::warning('B2C: No matching player found for payout; persisting payout without player_id.', ['msisdn' => $msisdn]);
            }

            $b2c_payments                               =   new b2c_payments;
            $b2c_payments->player_id                    =   $player->id ?? null;
            $b2c_payments->msisdn                       =   $msisdn;
            $b2c_payments->conversation_id              =   $response_array['ConversationID'];
            $b2c_payments->amount                       =   $amount;
            $b2c_payments->originator_conversation_id   =   $response_array['OriginatorConversationID'];
            $b2c_payments->response_code                =   $response_array['ResponseCode'];
            $b2c_payments->response_description         =   $response_array['ResponseDescription'];
            $b2c_payments->save();
            
            return $response_array;
        } else {
            Log::error('B2C payment request failed', [
                'status_code' => $response->status(),
                'response' => $response_array
            ]);
            return $response_array;
        }
    } catch (\Throwable $th) {
        Log::error('Exception occurred during B2C payment', [
            'exception' => $th->getMessage(),
            'stack_trace' => $th->getTraceAsString()
        ]);
        return [
            'error' => true,
            'message' => 'Exception occurred during B2C payment',
            'details' => $th->getMessage(),
        ];
    }

        $response_array = json_decode($response, true);

        return $response_array;

    }

    public function getAccessToken($consumerKey, $consumerSecret)
    {
        $url = 'https://api.safaricom.co.ke/oauth/v1/generate?grant_type=client_credentials';
        $response = Http::retry(3, 1000)
            ->withBasicAuth($consumerKey, $consumerSecret)
            ->get($url);

        $response_array = $response->json();
        if (isset($response_array['access_token'])) {
             Cache::put('b2c_access_token', "Bearer " . $response_array['access_token'], now()->addMinutes(50)); 

        } else {
            Log::error('Failed to obtain b2c access token', ['response' => $response_array]);
        }
    }

    public function securityCredential($password)
    {
        $publicKey      =   "-----BEGIN CERTIFICATE-----
MIIGkzCCBXugAwIBAgIKXfBp5gAAAD+hNjANBgkqhkiG9w0BAQsFADBbMRMwEQYK
CZImiZPyLGQBGRYDbmV0MRkwFwYKCZImiZPyLGQBGRYJc2FmYXJpY29tMSkwJwYD
VQQDEyBTYWZhcmljb20gSW50ZXJuYWwgSXNzdWluZyBDQSAwMjAeFw0xNzA0MjUx
NjA3MjRaFw0xODAzMjExMzIwMTNaMIGNMQswCQYDVQQGEwJLRTEQMA4GA1UECBMH
TmFpcm9iaTEQMA4GA1UEBxMHTmFpcm9iaTEaMBgGA1UEChMRU2FmYXJpY29tIExp
bWl0ZWQxEzARBgNVBAsTClRlY2hub2xvZ3kxKTAnBgNVBAMTIGFwaWdlZS5hcGlj
YWxsZXIuc2FmYXJpY29tLmNvLmtlMIIBIjANBgkqhkiG9w0BAQEFAAOCAQ8AMIIB
CgKCAQEAoknIb5Tm1hxOVdFsOejAs6veAai32Zv442BLuOGkFKUeCUM2s0K8XEsU
t6BP25rQGNlTCTEqfdtRrym6bt5k0fTDscf0yMCoYzaxTh1mejg8rPO6bD8MJB0c
FWRUeLEyWjMeEPsYVSJFv7T58IdAn7/RhkrpBl1dT7SmIZfNVkIlD35+Cxgab+u7
+c7dHh6mWguEEoE3NbV7Xjl60zbD/Buvmu6i9EYz+27jNVPI6pRXHvp+ajIzTSsi
eD8Ztz1eoC9mphErasAGpMbR1sba9bM6hjw4tyTWnJDz7RdQQmnsW1NfFdYdK0qD
RKUX7SG6rQkBqVhndFve4SDFRq6wvQIDAQABo4IDJDCCAyAwHQYDVR0OBBYEFG2w
ycrgEBPFzPUZVjh8KoJ3EpuyMB8GA1UdIwQYMBaAFOsy1E9+YJo6mCBjug1evuh5
TtUkMIIBOwYDVR0fBIIBMjCCAS4wggEqoIIBJqCCASKGgdZsZGFwOi8vL0NOPVNh
ZmFyaWNvbSUyMEludGVybmFsJTIwSXNzdWluZyUyMENBJTIwMDIsQ049U1ZEVDNJ
U1NDQTAxLENOPUNEUCxDTj1QdWJsaWMlMjBLZXklMjBTZXJ2aWNlcyxDTj1TZXJ2
aWNlcyxDTj1Db25maWd1cmF0aW9uLERDPXNhZmFyaWNvbSxEQz1uZXQ/Y2VydGlm
aWNhdGVSZXZvY2F0aW9uTGlzdD9iYXNlP29iamVjdENsYXNzPWNSTERpc3RyaWJ1
dGlvblBvaW50hkdodHRwOi8vY3JsLnNhZmFyaWNvbS5jby5rZS9TYWZhcmljb20l
MjBJbnRlcm5hbCUyMElzc3VpbmclMjBDQSUyMDAyLmNybDCCAQkGCCsGAQUFBwEB
BIH8MIH5MIHJBggrBgEFBQcwAoaBvGxkYXA6Ly8vQ049U2FmYXJpY29tJTIwSW50
ZXJuYWwlMjBJc3N1aW5nJTIwQ0ElMjAwMixDTj1BSUEsQ049UHVibGljJTIwS2V5
JTIwU2VydmljZXMsQ049U2VydmljZXMsQ049Q29uZmlndXJhdGlvbixEQz1zYWZh
cmljb20sREM9bmV0P2NBQ2VydGlmaWNhdGU/YmFzZT9vYmplY3RDbGFzcz1jZXJ0
aWZpY2F0aW9uQXV0aG9yaXR5MCsGCCsGAQUFBzABhh9odHRwOi8vY3JsLnNhZmFy
aWNvbS5jby5rZS9vY3NwMAsGA1UdDwQEAwIFoDA9BgkrBgEEAYI3FQcEMDAuBiYr
BgEEAYI3FQiHz4xWhMLEA4XphTaE3tENhqCICGeGwcdsg7m5awIBZAIBDDAdBgNV
HSUEFjAUBggrBgEFBQcDAgYIKwYBBQUHAwEwJwYJKwYBBAGCNxUKBBowGDAKBggr
BgEFBQcDAjAKBggrBgEFBQcDATANBgkqhkiG9w0BAQsFAAOCAQEAC/hWx7KTwSYr
x2SOyyHNLTRmCnCJmqxA/Q+IzpW1mGtw4Sb/8jdsoWrDiYLxoKGkgkvmQmB2J3zU
ngzJIM2EeU921vbjLqX9sLWStZbNC2Udk5HEecdpe1AN/ltIoE09ntglUNINyCmf
zChs2maF0Rd/y5hGnMM9bX9ub0sqrkzL3ihfmv4vkXNxYR8k246ZZ8tjQEVsKehE
dqAmj8WYkYdWIHQlkKFP9ba0RJv7aBKb8/KP+qZ5hJip0I5Ey6JJ3wlEWRWUYUKh
gYoPHrJ92ToadnFCCpOlLKWc0xVxANofy6fqreOVboPO0qTAYpoXakmgeRNLUiar
0ah6M/q/KA==
-----END CERTIFICATE-----";
        openssl_public_encrypt($password, $encrypted, $publicKey, OPENSSL_PKCS1_PADDING);
        return base64_encode($encrypted);

    }
}
