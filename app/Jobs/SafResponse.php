<?php

namespace App\Jobs;

use App\Jobs\OutgoingMessage;
use App\Models\b2c_payments;
use App\Models\play;
use App\Models\player;
use App\Models\setting;
use App\Models\stk_request;
use App\Models\winner;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class SafResponse implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $response;
    public $request;
    /**
     * Create a new job instance.
     */
    public function __construct($response, $request)
    {
        $this->response =   $response;
        $this->request  =   $request;

    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        if ($this->response ==  'b2c') {
            Log::info('B2C callback received', [
                'ResultCode' => $this->request['Result']['ResultCode'] ?? null,
                'ResultDesc' => $this->request['Result']['ResultDesc'] ?? null,
                'TransactionID' => $this->request['Result']['TransactionID'] ?? null,
                'ConversationID' => $this->request['Result']['ConversationID'] ?? null,
            ]);
            $b2c_payments   =   b2c_payments::where('conversation_id',$this->request['Result']['ConversationID'])
                                        ->where('originator_conversation_id',$this->request['Result']['OriginatorConversationID'])
                                        ->first();
        
        if($b2c_payments){
            if($this->request['Result']['ResultCode']   ==  0)
            {
                foreach($this->request['Result']['ResultParameters']['ResultParameter'] as $dc){
                    $x  =   $dc['Key'];
                    if (isset($dc['Value'])) {
                        $y = $dc['Value'];
                    }else{
                        $y = null;
                    }
                    $data[$x]   =   $y;
                }
                // return $data['ReceiverPartyPublicName'];
    
                $b2c_payments->receiver_party_public_name   =   $data['ReceiverPartyPublicName'];
                $b2c_payments->transaction_id               =   $this->request['Result']['TransactionID'];
                $b2c_payments->status                       =   1;
                $b2c_payments->save();

                $nameAndNumber = $data['ReceiverPartyPublicName'];
                $name = trim(strstr($nameAndNumber, ' - '));
                
                $updateWinners = winner::where('name', null)
                                        ->where('number', $b2c_payments->msisdn)
                                        ->update(['name' => $name]);
            }
            else{
                $b2c_payments->status   =   0;
                $b2c_payments->save();
            }
        }
            
        }elseif ($this->response ==  'stk') {
            $setting    =   setting::all();
            $stk_request    =   stk_request::where('merchant_request_id',$this->request['Body']['stkCallback']['MerchantRequestID'])
            ->where('checkout_request_id',$this->request['Body']['stkCallback']['CheckoutRequestID'])
            ->first();

            if($this->request['Body']['stkCallback']['ResultCode'] == 0)
            {
                $data   =   [];
                foreach($this->request['Body']['stkCallback']['CallbackMetadata']['Item'] as $dc){
                    $x  =   $dc['Name'];
                    if (isset($dc['Value'])) {
                        $y = $dc['Value'];
                    }else{
                        $y = null;
                    }
                    $data[$x]   =   $y;
                }
    
                if ($stk_request)
                {
                    $stk_request->result_code           =   0;
                    $stk_request->mpesa_receipt_number  =   $data['MpesaReceiptNumber'];
                    $stk_request->result_description    =   $this->request['Body']['stkCallback']['ResultDesc'];
                    $stk_request->paid                  =   true;
                    $stk_request->save();
                }

                $msisdn =   substr($data['PhoneNumber'],-9);
                $player =   player::where('number',$msisdn)->first();

                if($player){
                    $player->balance += $data['Amount'];
                    $player->save();
                }

                $message        =   Cache::get('selection' . env('APP_NAME', '') . $player->number);

                $response_stk   =   [
                    "msisdn"   =>  $msisdn,
                    "message"  =>  $message 
                ];
                
                $origin = Cache::get('origin' . env('APP_NAME', '') . $player->number);

                // try {
                //     $plays = Play::where('number', $player->number)->whereDate('created_at', today());
                
                //     if(!$plays->exists()){
                //         $sms = "Pata Skiza Pata Chapaa\n\nDownload Any of the Below Tunes to win Upto 150,000\n\n"
                //         . "*811*290# - Abroad\n"
                //         . "*811*293# - Anthem\n"
                //         . "*811*294# - Busy\n"
                //         . "*811*266# - Ringing\n"
                //         . "*811*267# - Silence\n"
                //         . "*811*268# - Not Reachable\n"
                //         . "*811*253# - Lords Prayer\n"
                //         . "*812*302# - Mteja\n\n"
                //         . "BCLB - 0000945";
                //         OutgoingMessage::dispatch('vas_skiza',$sms,$player->number);
                //         Log::info('Skiza SMS request sent successful'); 
                //     }
                //     else{
                //         Log::info('Skiza SMS request already sent'); 
                //     }
                // } catch (\Throwable $th) {
                //     Log::error('Failed to send Skiza SMS request: ' . $th->getMessage());
                // }

                incoming::dispatch($response_stk,$origin);
            }
            else{
                $stk_request->result_code           =   $this->request['Body']['stkCallback']['ResultCode'];
                $stk_request->result_description    =   $this->request['Body']['stkCallback']['ResultDesc'];
                $stk_request->paid                  =   false;
                $stk_request->save();
            }        
        } 
    }
}
