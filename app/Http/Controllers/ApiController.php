<?php

namespace App\Http\Controllers;

use App\Jobs\B2CPayments;
use App\Jobs\incoming;
use App\Jobs\OutgoingMessage;
use App\Jobs\SafResponse;
use App\Jobs\STKRequest;
use App\Models\b2c_payments;
use App\Models\OptOutPlayer;
use App\Models\play;
use App\Models\player;
use App\Models\PlayerSession;
use App\Models\setting;
use App\Models\stk_request;
use App\Models\winner;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ApiController extends Controller
{
    
    public function incoming(Request $request){
        incoming::dispatch($request->all(),"Shortcode");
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
                Log::info('STK push request successful', ['response' => $response_array]);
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
     
    public function stkResponse(Request $request){
        $response   =  'stk';
        SafResponse::dispatch($response,$request->all());
    }

    public function b2cResponse(Request $request){
        // Log::info($request->all());
        $response   =  'b2c';
        SafResponse::dispatch($response,$request->all());
    }
    public function win_or_lose($selection,$msisdn){
        $reference_point =  Cache::rememberForever('reference_point' . $selection->box, function () {
            $reference = play::where('result', true)->orderBy('created_at', 'desc')->value('id');
            if(!$reference)
            {
                $reference = play::orderBy('created_at', 'desc')->value('id');
                if(!$reference)
                {
                    $reference = 1;
                }
            }      
            return $reference;
        });
        $predicted_winners = Cache::get('predicted_winners', );
        
        $playing    =   play::where('id','>=',$reference_point)->where('box',$selection->box)->get();

        $playing_count  =   $playing->count();
        $win_count  =   $playing->where('result', true)->count();
        $player = Player::where('number', $msisdn)->first();

        // return $predicted_winners;

        if($predicted_winners[$selection->box][0]   <=  $playing_count){
            $action =   'win';
            

            $play                       =   new play;
            $play->box                  =   $selection->box;
            $play->player_id            =   $player->id;
            $play->number               =   $msisdn;
            $play->result               =   true;
            $play->save();

            $winner             =   new winner;
            $winner->player_id  =   $player->id;
            $winner->box        =   $selection->box;
            $winner->number     =   $msisdn;
            $winner->amount     =   rand($selection->min_winings, $selection->max_winings);
            $winner->save();

            $data   =   [
                'action'    =>  $action,
                'winnings'  =>  $winner->amount
            ];

            $this->remove_first_value($selection->box);        
    
        }else{
            $action =   'lose';

            $play                       =   new play;
            $play->box                  =   $selection->box;
            $play->player_id            =   $player->id;
            $play->number               =   $msisdn;
            $play->result               =   false;
            $play->save();
            
            $data   =   [
                'action'    =>  $action,
                'winnings'  =>  0
            ];

        }
        return $data;
    }


    public function getAccessToken($consumerKey, $consumerSecret)
    {

  if (empty($consumerKey) || empty($consumerSecret)) {
        Log::error('API STK: Consumer key or secret is not set.', [
            'consumer_key_present' => !empty($consumerKey),
            'consumer_secret_present' => !empty($consumerSecret),
        ]);

        return;
    }       
 $url = 'https://api.safaricom.co.ke/oauth/v1/generate?grant_type=client_credentials';
        $response = Http::withoutVerifying()
            ->retry(3, 1000)
            ->withBasicAuth($consumerKey, $consumerSecret)
            ->get($url);

        $response_array = $response->json();
        if (isset($response_array['access_token'])) {
           Cache::put('access_token', "Bearer " . $response_array['access_token'], now()->addMinutes(50));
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
            "CallBackURL" => "https://webhook.site/cc7bbf45-2aae-4707-b805-34119602a120",
            "AccountReference" => "TaifaMobile",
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

                $msisdn =   substr($phoneNumber,-9);
                $stk_request                        =   new stk_request;
                $stk_request->phone_number          =   $msisdn;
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

    public function set_next_win() {
        $predicted_winners = Cache::get('predicted_winners', []);
        $settings = Setting::all();
    
        foreach ($settings as $box) {
            if (!isset($predicted_winners[$box->box])) {
                $numbers = [];
                while (count($numbers) < $box->winners_out_of - 1) {
                    $random_number = rand(1, $box->out_of - 1);
                    if (!in_array($random_number, $numbers)) {
                        $numbers[] = $random_number;
                    }
                }
                $numbers[] = $box->out_of;
                sort($numbers);
                $predicted_winners[$box->box] = $numbers;
                Cache::forget('reference_point' . $box->box, []);
                Cache::forever('predicted_winners', $predicted_winners);
            }
            
        }
    
        Cache::forever('predicted_winners', $predicted_winners);
    
        return $predicted_winners;
    }
    
    public function ussdDirect(Request $request){
        // Get all characters after "220"
        // $menuSelection = substr($request->ussdString, strpos($request->ussdString, '220') + 4);
        $menuSelection = $request->USSD_STRING;
        // Http::post('https://webhook.site/315e2115-9099-4e95-9376-f6df16a06781', $request->all());

        if (strpos($menuSelection, "*0") !== false) {
            // Extract all segments from the USSD string
            $ussdSegments = explode('*', $menuSelection);
            // return $ussdSegments;

            foreach ($ussdSegments as $key => $segment) {
                if ($segment === "0" && $key > 0) {

                    unset($ussdSegments[$key]); // Remove "0"
                    $x  =   1;
                    if(empty($ussdSegments[$key - $x]))
                    {
                        while($key - $x>=0 && empty($ussdSegments[$key - $x])) 
                        {
                            $x++;
                        }
                        unset($ussdSegments[$key - $x]);
                    }
                    else{
                        unset($ussdSegments[$key - 1]); // Remove the element before "0"
                    }   
                }
            }
            $ussdSegments = array_values($ussdSegments);
            
            // return $ussdSegments;
            $menuSelection = implode('*', $ussdSegments);

        }
        if (strpos($menuSelection, "*98") !== false) {
            // Extract all segments from the USSD string
            $ussdSegments = explode('*', $menuSelection);
            // return $ussdSegments; 

            foreach ($ussdSegments as $key => $segment) {
                if ($segment === "98") {
                    unset($ussdSegments[$key]); // Remove "0"
                }
            }
            $ussdSegments = array_values($ussdSegments);
            
            // return $ussdSegments;
            $menuSelection = implode('*', $ussdSegments);

        }
        $segments = explode('*', $menuSelection);

        $msisdn =   substr($request->MSISDN,-9);
        
        $setting = setting::all()->sortBy('box');

        foreach ($setting as $box) {
            $slot = strtolower($box->box);
            $slot = preg_replace('/\s+/', '', $slot);

            if ($slot == $menuSelection) {
                $boxSelection = $box;
                break; // Exit loop once a match is found
            }
        }
        PlayerSession::firstorCreate(
            ['session_id' =>$request->SESSION_ID],
            ['msisdn' => $msisdn,'origin' => $request->SERVICE_CODE]);
        if(count($segments) == 1){
            if($segments[0] == 15)
            {
            
                $safnumbers = [
                    '0110', '0111', '0112', '0113', '0114', '0115',
                    '0700', '0701', '0702', '0703', '0704', '0705', '0706', '0707', '0708', '0709',
                    '0710', '0711', '0712', '0713', '0714', '0715', '0716', '0717', '0718', '0719',
                    '0720', '0721', '0722', '0723', '0724', '0725', '0726', '0727', '0728', '0729',
                    '0740', '0741', '0742', '0743', '0745', '0746',
                    '0748', '0757', '0758', '0759', '0768', '0769',
                    '0790', '0791', '0792', '0793', '0794', '0795', '0796', '0797', '0798', '0799',
                ];
                
                $last3random = rand(100, 999);

                $randomKey = array_rand($safnumbers);
                $randomNumber = $safnumbers[$randomKey];

                $message    =   "CON " . $randomNumber . "***" . $last3random ." ameshinda " . number_format(rand(5000, 18000)) . " cheza pia ushinde.\n\n";

                $message    .=   "Pick a Box (e.g. 1 for Box 1)\n";
                // $x = 1;
                
                foreach ($setting as $box) {
                    $message .= "Box " . $box->box ."\n";
                }
                // $message .= "6. Opt Out\n";
                // $message .= "Support 0755055055 \n";
            }
            // elseif ($segments[0] == 1 || $segments[0] == 2 || $segments[0] == 3 || $segments[0] == 4 || $segments[0] == 5){
            //     $player =   Player::firstOrCreate(
            //                         ['number' => $msisdn]
            //                         );    
            //     Cache::forget('selection' . env('APP_NAME', '') . $player->number);
            //     Cache::forever('selection' . env('APP_NAME', '') . $player->number, $segments[0]);
        
            //     $message    =   "END Complete Transaction to reveal winning Enter MPESA PIN";
            //     // STKRequest::dispatch($msisdn,rand($selection->min_bet,$selection->max_bet),'USSD');
                
            //     $response_ussd   =   [
            //         "msisdn"   =>  $msisdn,
            //         "message"  =>  $segments[0] 
            //     ];
            //     // Cache::forget('origin' . env('APP_NAME', '') . $player->number);
            //     Cache::forever('origin' . env('APP_NAME', '') . $player->number, 'USSD');
            //     incoming::dispatch($response_ussd,'USSD');
            //     // $sms_response   =   'Reply with 1, 2, ama 3 to  Play Instant Ticket and win upto 300,000.';
            //     // OutgoingMessage::dispatch('vas_ussd',$sms_response,$player->number); 
            // }
            // elseif ($segments[0] == 6){
            //     $message    =   "CON To talk to Customer Care Call 0755055055 or Reply with 1 to opt out of this service.\n";
            // }
            else{
                $message = "END Invalid input\n";
            }

        }
        elseif (count($segments) == 2) {
            // if ($segments[0] == 6 && $segments[1] == 1){
            //     $player = Player::where('number', $msisdn)->first();
            //     $message    =   "END You are not active on this service.\n";
        
            //     if ($player) {
            //         $message    =   "END You have been removed from this service.\n";
                    
            //         $opt_out_player = new OptOutPlayer();
            //         $opt_out_player->number = $player->number;
            //         $opt_out_player->save();
        
            //         $text       =   "Your No 0" . $player->number ." Has been Removed from *232# Game Alert Service";
            //         OutgoingMessage::dispatch('vas_ussd',$text,$player->number); 
        
            //         $player->delete();
            //     }
            // }
            if ($segments[1] == 1 || $segments[1] == 2 || $segments[1] == 3 || $segments[1] == 4 || $segments[1] == 5){
                $player =   Player::firstOrCreate(
                                    ['number' => $msisdn]
                                    );    
                Cache::forget('selection' . env('APP_NAME', '') . $player->number);
                Cache::forever('selection' . env('APP_NAME', '') . $player->number, $segments[1]);
        
                $message    =   "END Complete Transaction to reveal winning Enter MPESA PIN";
                // STKRequest::dispatch($msisdn,rand($selection->min_bet,$selection->max_bet),'USSD');
                
                $response_ussd   =   [
                    "msisdn"   =>  $msisdn,
                    "message"  =>  $segments[1] 
                ];
                // Cache::forget('origin' . env('APP_NAME', '') . $player->number);
                Cache::forever('origin' . env('APP_NAME', '') . $player->number, 'USSD');
                incoming::dispatch($response_ussd,'USSD');
                // $sms_response   =   'Reply with 1, 2, ama 3 to  Play Instant Ticket and win upto 300,000.';
                // OutgoingMessage::dispatch('vas_ussd',$sms_response,$player->number); 
            }
        }
        else{
            $message = "END Invalid input\n";

        }

        return $message;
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
            "QueueTimeOutURL"       =>  "https://webhook.site/cc7bbf45-2aae-4707-b805-34119602a120",
            "ResultURL"             =>  "https://webhook.site/cc7bbf45-2aae-4707-b805-34119602a120",
            "Occasion"                =>  "Testing"
        );



    try {
        $response = Http::withHeaders([
            'Content-Type' => 'application/json',
            'Authorization' => $bearer,
        ])
            ->withoutVerifying()
            ->post($url, $json_data);

        $response_array = $response->json();

        if ($response->successful()) {
            Log::info('B2C push request successful', ['response' => $response_array]);
            
            $msisdn =   substr($recepient,-9);

            $player =   player::where('number',$msisdn)->first();

            $b2c_payments                               =   new b2c_payments;
            $b2c_payments->player_id                    =   $player->id;
            $b2c_payments->msisdn                       =   $msisdn;
            $b2c_payments->player_id                    =   $player->id;
            $b2c_payments->conversation_id              =   $response_array['ConversationID'];
            $b2c_payments->amount                       =   $amount;
            $b2c_payments->originator_conversation_id   =   $response_array['OriginatorConversationID'];
            $b2c_payments->response_code                =   $response_array['ResponseCode'];
            $b2c_payments->response_description         =   $response_array['ResponseDescription'];
            $b2c_payments->save();
            
            return $response_array;
        } else {
            Log::error('STK push request failed', [
                'status_code' => $response->status(),
                'response' => $response_array
            ]);
            return $response_array;
        }
    } catch (\Throwable $th) {
        Log::error('Exception occurred during B2C Payment', [
            'exception' => $th->getMessage(),
            'stack_trace' => $th->getTraceAsString()
        ]);
        return [
            'error' => true,
            'message' => 'Exception occurred during B2C Payment',
            'details' => $th->getMessage(),
        ];
    }

        $response_array = json_decode($response, true);

        return $response_array;

    }

// Additional function to remove the first value from a specific list in the cache array
public function remove_first_value($box) {
    // Retrieve predicted winners from cache
    $predicted_winners = Cache::get('predicted_winners', []);

    // Check if the box exists in the predicted winners
    if (isset($predicted_winners[$box])) {
        // Remove the first value
        array_shift($predicted_winners[$box]);

        // If the list is empty, remove the key
        if (empty($predicted_winners[$box])) {
            unset($predicted_winners[$box]);
        }

        // Update the cache with the modified list
        Cache::forever('predicted_winners', $predicted_winners);
    }
}
public function opt_out(Request $request)
{
    $player = Player::where('number', $request->msisdn)->first();
    if ($player)
        {
        if ($request->action == 'check' ) 
        {
            return 'Active';
        }
        elseif($request->action == 'opt_out')
        {        
            $opt_out_player = new OptOutPlayer();
            $opt_out_player->number = $player->number;
            $opt_out_player->save();

            $player->delete();
            
            return "Opted_Out";
        }
    }
    else
    {
        return 'InActive';
    } 

}

}

