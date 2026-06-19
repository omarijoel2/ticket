<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class OutgoingMessage implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $platform;
    public $message;
    public $msisdn;
    /**
     * Create a new job instance.
     */
    public function __construct($platform,$message,$msisdn)
    {
        $this->platform =   $platform;
        $this->message  =   $message;
        $this->msisdn   =   $msisdn;

    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        if($this->platform  ==  'vas'){
            $this->message($this->message,$this->msisdn);
        }
        elseif($this->platform  ==  'vas_ussd'){
            $this->message_ussd($this->message,$this->msisdn);
        }
        elseif($this->platform  ==  'vas_skiza'){
            $this->message_skiza($this->message,$this->msisdn);
        }

        if($this->platform  ==  'vas_instanticket'){
            $this->messageInstanTicket($this->message,$this->msisdn);
        }
    }
    public function message($message,$msisdn){
        $url = 'https://api.taifamobile.co.ke/sms/sendsms';

        $json_data = [
            "mobile" => $msisdn,
            "response_type" => "json",
            "sender_name" => env('SMS_VAS_SENDER_NAME', ''),
            "service_id" => 0,
            "message" => $message
        ];
        try {
            $response = Http::withHeaders([
                'Content-Type'  =>  'application/json',
                'api-key'       =>  env('SMS_VAS_API_KEY', ''),
            ])
                ->withoutVerifying()
                ->post($url, $json_data);

            $response_array = $response->json();
            return  $response_array;

            if ($response->successful()) {
                Log::info('SMS request sent successful', ['response' => $response_array]);
            } else {
                Log::error('SMS request failed', [
                    'status_code' => $response->status(),
                    'response' => $response_array
                ]);
                return $response_array;
            }
        } catch (\Throwable $th) {
            Log::error('Exception occurred during SMS request', [
                'exception' => $th->getMessage(),
                'stack_trace' => $th->getTraceAsString()
            ]);
            return [
                'error' => true,
                'message' => 'Exception occurred during SMS request',
                'details' => $th->getMessage(),
            ];
        }
    }
    public function messageInstanTicket($message,$msisdn){
        $url = 'https://api.taifamobile.co.ke/sms/sendsms';

        $json_data = [
            "mobile" => $msisdn,
            "response_type" => "json",
            "sender_name" => env('INSTANT_TICKET_SMS_VAS_SENDER_NAME', ''),
            "service_id" => 0,
            "message" => $message
        ];
        try {
            $response = Http::withHeaders([
                'Content-Type'  =>  'application/json',
                'api-key'       =>  env('INSTANT_TICKET_VAS_API_KEY', ''),
            ])
                ->withoutVerifying()
                ->post($url, $json_data);

            $response_array = $response->json();
            return  $response_array;

            if ($response->successful()) {
                Log::info('SMS request sent successful', ['response' => $response_array]);
            } else {
                Log::error('SMS request failed', [
                    'status_code' => $response->status(),
                    'response' => $response_array
                ]);
                return $response_array;
            }
        } catch (\Throwable $th) {
            Log::error('Exception occurred during SMS request', [
                'exception' => $th->getMessage(),
                'stack_trace' => $th->getTraceAsString()
            ]);
            return [
                'error' => true,
                'message' => 'Exception occurred during SMS request',
                'details' => $th->getMessage(),
            ];
        }
    }

    public function message_ussd($message,$msisdn){
        $url = 'https://api.taifamobile.co.ke/sms/sendsms';

        $json_data = [
            "mobile" => $msisdn,
            "response_type" => "json",
            "sender_name" => env('SMS_VAS_USSD_SENDER_NAME', ''),
            "service_id" => 0,
            "message" => $message
        ];
        try {
            $response = Http::withHeaders([
                'Content-Type'  =>  'application/json',
                'api-key'       =>  env('SMS_VAS_API_KEY', ''),
            ])
                ->withoutVerifying()
                ->post($url, $json_data);

            $response_array = $response->json();
            return  $response_array;

            if ($response->successful()) {
                Log::info('SMS request sent successful', ['response' => $response_array]);
            } else {
                Log::error('SMS request failed', [
                    'status_code' => $response->status(),
                    'response' => $response_array
                ]);
                return $response_array;
            }
        } catch (\Throwable $th) {
            Log::error('Exception occurred during SMS request', [
                'exception' => $th->getMessage(),
                'stack_trace' => $th->getTraceAsString()
            ]);
            return [
                'error' => true,
                'message' => 'Exception occurred during SMS request',
                'details' => $th->getMessage(),
            ];
        }
    }

    public function message_skiza($message,$msisdn){
        $url = 'https://api.taifamobile.co.ke/sms/sendsms';

        $json_data = [
            "mobile" => $msisdn,
            "response_type" => "json",
            "sender_name" => env('SMS_VAS_SENDER_NAME_SKIZA', ''),
            "service_id" => 0,
            "message" => $message
        ];
        try {
            $response = Http::withHeaders([
                'Content-Type'  =>  'application/json',
                'api-key'       =>  env('SMS_VAS_API_KEY_SKIZA', ''),
            ])
                ->withoutVerifying()
                ->post($url, $json_data);

            $response_array = $response->json();
            return  $response_array;

            if ($response->successful()) {
                Log::info('SMS request sent successful', ['response' => $response_array]);
            } else {
                Log::error('SMS request failed', [
                    'status_code' => $response->status(),
                    'response' => $response_array
                ]);
                return $response_array;
            }
        } catch (\Throwable $th) {
            Log::error('Exception occurred during SMS request', [
                'exception' => $th->getMessage(),
                'stack_trace' => $th->getTraceAsString()
            ]);
            return [
                'error' => true,
                'message' => 'Exception occurred during SMS request',
                'details' => $th->getMessage(),
            ];
        }
    }
}
