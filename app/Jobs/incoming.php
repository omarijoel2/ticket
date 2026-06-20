<?php

namespace App\Jobs;

use App\Models\play;
use App\Models\player;
use App\Models\setting;
use App\Models\winner;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;

class incoming implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $request;
    public $origin;
    /**
     * Create a new job instance.
     */
    public function __construct($request,$origin)
    {
        $this->request  =   $request;
        $this->origin   =   $origin;
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        $setting = setting::all()->sortBy('box');
        preg_match_all('/\d+/',$this->request['message'],$matches); 
        $response   =   implode('', $matches[0]); 
        
        // Check if player exists; if not, create a new player
        $player =   Player::firstOrCreate(
                        ['number' => $this->request['msisdn']]
                    );

        // Initialize selection as 'Invalid'
        $selection = null;

        // Iterate over settings to find a matching slot or bet amount
        foreach ($setting as $box) {
            $slot = strtolower($box->box);
            $slot = preg_replace('/\s+/', '', $slot);

            if ($slot == $response) {
                $selection = $box;
                break; // Exit loop once a match is found
            }
        }
        Cache::forget('selection' . env('APP_NAME', '') . $player->number);
        Cache::forever('selection' . env('APP_NAME', '') . $player->number, $response);
        
        if ($selection !== null) {
            if  ($player->balance >= $selection->min_bet){
                $player->balance   =   0;
                if (is_null($player->first_played_at)) {
                    $player->first_played_at = now();
                }
                $player->save();

                $this->set_next_win();
                $data   =   $this->win_or_lose($selection,$this->request['msisdn']);
                $action =   $data['action'];
                // $origin = 'Shortcode';

                if ($action == 'lose') {
                    $message = "Your Box " . $response . " has lost\n";
                    $predicted_win    =   4000;
                    foreach ($setting as $box) { 
                        if($box->box == $response){
                            $message .= $response . "-0\n";
                        } else {
                            if ($predicted_win  ==  4000){
                                $random_win = number_format(rand(1000, $predicted_win));
                            }
                            else{
                                $random_win = number_format(rand(($predicted_win - 4000), $predicted_win));
                            }

                            if (rand(0, 5) == 0) {
                                $message .= $box->box . " - 0\n";
                            } else {
                                $message .= $box->box . " - " . $random_win . "\n";
                            }
                        }
                        $predicted_win  +=  4000;
                    }
                    $message .= "Dial *232*15# to win up to 20,000 \n";
                    // $message .= "Chagua Winners Ticket tena to win up to 300,000 \n";
                    // $message .= "Support 0755055055 \n";

                    if ($this->origin == 'Shortcode') {
                        OutgoingMessage::dispatch('vas',$message,$player->number);
                    }elseif($this->origin == 'USSD'){
                        OutgoingMessage::dispatch('vas_ussd',$message,$player->number);
                    }
                    

                }
                elseif($action ==   'win'){
                    $winning    =   $data['winnings'];
                    $message    =   "Congratulations umeshinda Ksh. " . $winning . "! \n";
                    $predicted_win    =   4000;
                    foreach ($setting as $box) { 
                        if($box->box == $response){
                            $message .= $response . " - " . number_format($winning) . "\n";
                        }else{
                            if ($predicted_win    ==   4000){
                                $random_win = number_format(rand(1000, $predicted_win));
                            }
                            else{
                                $random_win = number_format(rand(($predicted_win - 4000), $predicted_win));
                            }
                            if (rand(0, 1) == 0) {
                                $message .= $box->box . " - 0\n";
                            } else {
                                $message .= $box->box . " - " . $random_win . "\n";
                            }
                        }
                        $predicted_win  +=  4000;
                    }
                    $message .= "Dial *232*15# to win up to 20000 \n";
                    // $message .= "Chagua Winners Ticket tena to win up to 300,000 \n";
                    // $message .= "Support 0755055055 \n";
                    if ($this->origin == 'Shortcode') {
                        OutgoingMessage::dispatch('vas',$message,$player->number);
                    }elseif($this->origin == 'USSD'){
                        OutgoingMessage::dispatch('vas_ussd',$message,$player->number);
                    }
                    B2CPayments::dispatch('254' . $player->number, $winning);
                }else{
                    $message    =   "Karibu Ticket!  \n";
                    $message    .=  "Pick your  Winners Ticket to win up to 300,000 \n";
                    foreach ($setting as $box) {
                        $message .= $box->box ."\n";
                    }
                    $message .= " Support 0714399099 \n";
                    if ($this->origin == 'Shortcode') {
                        OutgoingMessage::dispatch('vas',$message,$player->number);
                    }elseif($this->origin == 'USSD'){
                        OutgoingMessage::dispatch('vas_ussd',$message,$player->number);
                    }
                }
            }
            else{
                    STKRequest::dispatch($player->number,rand($selection->min_bet,$selection->max_bet),$this->origin);
                }
        }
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
}
