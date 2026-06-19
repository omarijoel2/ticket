<?php

namespace App\Jobs;

use App\Models\stk_request;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class STKRequest implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $phoneNumber;
    public $amount; 
    public $origin; 

    /**
     * Create a new job instance.
     */
    public function __construct($phoneNumber, $amount, $origin)
    {
        $this->phoneNumber  =   $phoneNumber;
        $this->amount       =   $amount;
        $this->origin       =   $origin;

    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        if ($this->origin == 'Shortcode') {
        $consumerKey    =   env('SAFARICOM_CONSUMER_KEY', '');
        $consumerSecret =   env('SAFARICOM_CONSUMER_SECRET', '');
        
        // $this->getAccessToken($consumerKey,$consumerSecret);

        $passKey        =   env('SAFARICOM_PASS_KEY', '');
        $bearer         =   Cache::get($this->origin . 'access_token');
        $amount         =   $this->amount ;
        $paybill        =   env('SAFARICOM_PAYBILL', '');
        $phoneNumber    =   '254' . $this->phoneNumber;
        }
        elseif($this->origin == 'USSD')
        {
        $consumerKey    =   env('USSD_SAFARICOM_CONSUMER_KEY', '');
        $consumerSecret =   env('USSD_SAFARICOM_CONSUMER_SECRET', '');
        
        // $this->getAccessToken($consumerKey,$consumerSecret);

        $passKey        =   env('USSD_SAFARICOM_PASS_KEY', '');
        $bearer         =   Cache::get($this->origin . 'access_token');
        $amount         =   $this->amount ;
        $paybill        =   env('USSD_SAFARICOM_PAYBILL', '');
        $phoneNumber    =   '254' . $this->phoneNumber;
        }

        if (empty($consumerKey) || empty($consumerSecret)) {
            Log::error('Consumer key or secret is not set.');
        }
        
        $response   =    $this->sendSTK($bearer,$amount,$paybill,$passKey,$phoneNumber);
        if (isset($response['errorCode']) && $response['errorCode'] == '404.001.03')
            {
                Log::error('Invalid Access Token.');
                $this->getAccessToken($consumerKey,$consumerSecret);
                $bearer         =   Cache::get($this->origin . 'access_token');
                $this->sendSTK($bearer,$amount,$paybill,$passKey,$phoneNumber);

            }

    }

    public function getAccessToken($consumerKey, $consumerSecret)
    {
        $url = 'https://api.safaricom.co.ke/oauth/v1/generate?grant_type=client_credentials';
        $response = Http::withoutVerifying()
            ->retry(3, 1000)
            ->withBasicAuth($consumerKey, $consumerSecret)
            ->get($url);

        $response_array = $response->json();
        if (isset($response_array['access_token'])) {
            Cache::forever($this->origin . 'access_token', "Bearer " . $response_array['access_token']);
        } else {
            Log::error('Failed to obtain access token', ['response' => $response_array]);
        }
    }

    public function sendSTK($bearer, $amount, $paybill, $passKey, $phoneNumber)
    {
        $url = 'https://api.safaricom.co.ke/mpesa/stkpush/v1/processrequest';
        $timestamp = date('YmdHis');
        $password = base64_encode($paybill . $passKey . $timestamp);

        $json_data = [
            "BusinessShortCode" => $paybill,
            "Password" => $password,
            "Timestamp" => $timestamp,
            "TransactionType" => "CustomerPayBillOnline",
            "Amount" => $amount,
            "PartyA" => $phoneNumber,
            "PartyB" => $paybill,
            "PhoneNumber" => $phoneNumber,
            "CallBackURL" => env('APP_URL', '') . "api/stkResponse",
            "AccountReference" => env('APP_NAME', ''),
            "TransactionDesc" => "Payment of X"
        ];

        try {
            $response = Http::withHeaders([
                'Content-Type' => 'application/json',
                'Authorization' => $bearer,
            ])
                ->withoutVerifying()
                ->post($url, $json_data);

            $response_array = $response->json();

            if ($response->successful()) {
                Log::info('STK push request successful', ['response' => $response_array]);

                $stk_request                        =   new stk_request;
                $stk_request->phone_number          =   $this->phoneNumber;
                $stk_request->amount                =   $amount;
                $stk_request->response_code         =   $response_array['ResponseCode'];
                $stk_request->merchant_request_id   =   $response_array['MerchantRequestID'];
                $stk_request->checkout_request_id   =   $response_array['CheckoutRequestID'];
                $stk_request->response_description  =   $response_array['ResponseDescription'];
                $stk_request->customer_message      =   $response_array['CustomerMessage'];
                $stk_request->save();
                
                return $response_array;
            } else {
                Log::error('STK push request failed', [
                    'status_code' => $response->status(),
                    'response' => $response_array
                ]);
                return $response_array;
            }
        } catch (\Throwable $th) {
            Log::error('Exception occurred during STK push', [
                'exception' => $th->getMessage(),
                'stack_trace' => $th->getTraceAsString()
            ]);
            return [
                'error' => true,
                'message' => 'Exception occurred during STK push',
                'details' => $th->getMessage(),
            ];
        }
    }

}
