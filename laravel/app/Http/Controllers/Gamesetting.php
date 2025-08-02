<?php
                    
//         define('DB_SERVER', 'localhost');
// define('DB_USERNAME', 'seekosoft_adbanaouser');
// define('DB_PASSWORD', 'seekosoft_adbanaouser@11');
// define('DB_NAME', 'seekosoft_adbanao');
// // Try connecting to the Database
// $conn = mysqli_connect(DB_SERVER, DB_USERNAME, DB_PASSWORD, DB_NAME);

// //Check the connection
// if($conn == false){
//     dir('Error: Cannot connect');
// }
// $sql3 = "SELECT value FROM emredperiod WHERE category=game_between_time_end and id='14'";
// $result3 =$conn->query($sql3);
// $row3 = mysqli_fetch_assoc($result3);
// @$period=$row3['value'];


namespace App\Http\Controllers;

use App\Models\Gameresult;
use App\Models\Setting;
use App\Models\Userbit;
use App\Models\WinnerLog;
use Illuminate\Http\Request;
use Carbon\Carbon;

class Gamesetting extends Controller
{
    
    public function crash_plane()
    {
        return 1;
    }
    public function game_existence(Request $r)
    {
        $event = $r->event;
        if ($event == "check") {
            $new = Setting::where('category', 'game_status')->where('value', '0')->first();
            
            if ($new || (session()->has('gamegenerate') && session()->get('gamegenerate') == 1)) {
                return array('data'=>true);
            }else{
                return array('data'=>false);
            }
            return array('data'=>false);
        }
    }
    public function new_game_generated(Request $r)
    {
        $new = Setting::where('category', 'game_status')->update(['value' => '0']);
        $r->session()->put('gamegenerate','1');
        return response()->json(array("id" => currentid()));
    }
    
    // public function increamentor(Request $r)
    // {
    //     $gamestatusdata = Setting::where('category', 'game_status')->first();
    //     $res = 0;
    //     if($gamestatusdata){
    //     $totalbet = Userbit::where('gameid',currentid())->count();
    //     $totalamount = Userbit::where('gameid',currentid())->sum('amount');
    //     if ($totalbet == 0) {
    //         $res = rand(8,11);
    //     }else{            
    //     $emailvalue = Setting::where('id', '14')->sum('value');
    //     $res =$emailvalue;
    //     }
    //     $status = true;
    //     $result = $res;
    //     $response = array('status'=>$status,'result'=>$result);
    //     return response()->json($response);
    //     }
    // }

    // public function increamentor(Request $r)
    // {
    //     $gamestatusdata = Setting::where('category', 'game_status')->first();
    //     if (!$gamestatusdata) {
    //         return response()->json(['status' => false, 'message' => 'Game not active']);
    //     }

    //     $gameId = currentid();

    //     // Ignore system bets
    //     $totalBet = Userbit::where('gameid', $gameId)->where('is_system', '!=', 1)->count();
    //     $totalAmount = Userbit::where('gameid', $gameId)->where('is_system', '!=', 1)->sum('amount');

    //     $res = 0;
    //     $status = true;
    //     $reason = '';
    //     $winOrLoss = '';

    //     if ($totalBet == 0) {
    //         $res = rand(2, 500); // Random start
    //         $winOrLoss = 'win';
    //         $reason = 'No previous bets, random win generated.';
    //     } else {
    //         $userId = auth()->id();

    //         // Today's win count
    //         $todayWins = WinnerLog::where('user_id', $userId)
    //             ->whereDate('created_at', now()->toDateString())
    //             ->count();

    //         if ($totalAmount >= 100) {
    //             $res = rand(0, 2.5);
    //             $winOrLoss = 'loss';
    //             $reason = 'Total bet amount for this game is high (>= 100), loss enforced.';
    //         } elseif ($todayWins >= 2) {
    //             $res = rand(0, 2.5);
    //             $winOrLoss = 'loss';
    //             $reason = 'You have already won 2 times today. To balance the game, loss applied.';
    //         } else {
    //             $res = Setting::where('id', 14)->value('value') ?? 0;
    //             $winOrLoss = 'win';
    //             $reason = 'Normal game condition applied based on configured value.';
    //         }
    //     }

    //     return response()->json([
    //         'status' => $status,
    //         'result' => $res,
    //         'outcome' => $winOrLoss,
    //         'reason' => $reason,
    //         'your_today_wins' => isset($todayWins) ? $todayWins : 0,
    //     ]);
    // }

    
 public function increamentor(Request $r)
{
    // Check if the game is active
    $gamestatusdata = Setting::where('category', 'game_status')->first();
    if (!$gamestatusdata) {
        return response()->json([
            'status' => false,
            'message' => 'Game not active'
        ]);
    }

    $gameId = currentid();
    $userId = user('id');
    $userBetAmount = $r->bet_amount;

    // Total rounds by user today
    $totalRoundsToday = Userbit::where('userid', $userId)
        ->whereDate('created_at', now()->toDateString())
        ->count();

    // Get top 3 highest bets today
    $topBets = Userbit::whereDate('created_at', now()->toDateString())
        ->orderByDesc('amount')
        ->limit(3)
        ->pluck('amount')
        ->toArray();

    $res = 0.0;
    $winOrLoss = '';
    $reason = '';

    // First 5 rounds
    if ($totalRoundsToday < 5) {
        $randomChance = rand(1, 100);

        if ($randomChance <= 50) {
            // Win
            $res = mt_rand(1.5, 90) / 10.0;
            $winOrLoss = 'win';
            $reason = 'First 5 rounds: 50% chance win';

            WinnerLog::create([
                'user_id' => $userId,
                'game_id' => $gameId,
                'amount' => $res,
            ]);
        } else {
            // Loss
            $res = mt_rand(1.5, 30) / 10.0;
            $winOrLoss = 'loss';
            $reason = 'First 5 rounds: 50% chance loss';
        }
    } else {
        // After 5 rounds

        if (in_array($userBetAmount, $topBets)) {
            // Force loss for top 3 highest bets
            $res = mt_rand(8, 30) / 10.0;
            $winOrLoss = 'loss';
            $reason = 'Top 3 highest bet today - Forced loss';
        } else {
            $cycleRound = ($totalRoundsToday - 5) % 5;

            if ($cycleRound == 0) {
                // Big win
                $res = mt_rand(50, 299) / 10.0;
                $winOrLoss = 'win';
                $reason = 'Cycle: Big win round';

                WinnerLog::create([
                    'user_id' => $userId,
                    'game_id' => $gameId,
                    'amount' => $res,
                ]);
            } elseif (in_array($cycleRound, [1, 2, 3])) {
                // Loss round
                $res = mt_rand(8, 30) / 10.0;
                $winOrLoss = 'loss';
                $reason = 'Cycle: Loss round';
            } else {
                // Regular win round
                $res = mt_rand(50, 900) / 10.0;
                $winOrLoss = 'win';
                $reason = 'Cycle: Regular win round';

                WinnerLog::create([
                    'user_id' => $userId,
                    'game_id' => $gameId,
                    'amount' => $res,
                ]);
            }
        }
    }

    return response()->json([
        'status' => true,
        'result' => $res,
        'winOrLoss' => $winOrLoss,
        'reason' => $reason,
        'totalRoundsPlayedToday' => $totalRoundsToday,
        'userId' => $userId,
    ]);
}



    



    
    // public function increamentor(Request $r)
    // {
    //     // return 1.7;
    //     $totalbet = Userbit::where('gameid',currentid())->count();
    //     $totalamount = Userbit::where('gameid',currentid())->sum('amount');
    //     if ($totalbet == 0) {
    //         return rand(8,11);
    //     }else{
    //         $randomresult = array(1.1,1.1,1.2,1.3,1.4,1.5,1.6,1.7,1.8,1.9);
    //         $res = $randomresult[rand(0,8)];
    //         if (session()->has('result')) {
    //             return session()->get('result');
    //         }
    //         $r->session()->put('result',$res);
    //         return $res;
    //     }
    //     return rand(setting('start_range_game_timer')*10, setting('end_range_game_timer')*10) / 10;
    // }
    
    public function game_over(Request $r)
    {
        $r->session()->forget('result');
        $result = Gameresult::where('id', currentid())->update([
            "result" => number_format($r->last_time, 2),
        ]);
        $alluserbit = Userbit::where('gameid', currentid())->where('status', 0)->get();
        foreach ($alluserbit as $key) {
			if(floatval($r->last_time) <= 1.20){
			$result = 0;
		    }else{
			$result = $r->last_time;
			}
            $finalamount = floatval($key->amount) * floatval($result);
            Userbit::where('id', $key->id)->update(["status"=> 1]);
            // addwallet($key->userid,$finalamount);
        }
        $new = Setting::where('category', 'game_status')->update(['value' => '0']);
        $r->session()->put('gamegenerate','0');
        $result = new Gameresult;
        $result->result = "pending";
        $result->save();
        return wallet(user('id'));
    }

    public function betNow(Request $r)
    {
        $status = false;
        $message = "Something went wrong!";
        $returnbets = array();
        for($i=0; $i < count($r->all_bets); $i++){
		$result = new Userbit;
        $result->userid = user('id');
        $result->amount = $r->all_bets[$i]['bet_amount'];
        $result->type = $r->all_bets[$i]['bet_type'];
        $result->gameid = currentid();
        $result->section_no = $r->all_bets[$i]['section_no'];
        if ($r->all_bets[$i]['bet_amount'] < wallet(user('id'), 'num')) {
            if ($result->save()) {
                $status = true;
                array_push($returnbets, [
                    "bet_id" => $result->id,
                ]);
				/*array_push($returnbets, [
                    "bet_id" => currentid(),
                ]);*/
                $exact_wallet_balance = addwallet(user('id'), floatval($r->all_bets[$i]['bet_amount']), "-");
                $data = array(
                    "wallet_balance" => wallet(user('id')),
                    "return_bets" => $returnbets
                );
                $message = "";
            }
        } else {
            $status = false;
            $data = array();
            $message = "Insufficient fund!!";
        }
		}
        $response = array("isSuccess" => $status, "data" => $data, "message" => $message);
        return response()->json($response);
    }
    public function currentlybet()
    {
        $allbets = Userbit::where("gameid", currentid())->join('users','users.id','=','userbits.userid')->get();
        $currentGameBet = $allbets;
        for ($i=0; $i < rand(400,900); $i++) { 
            $currentGameBet[]=array(
                "userid" => rand(10000,50000),
                "amount" => rand(999,9999),
				"image"  => "/images/avtar/av-".rand(1,72).".png"
            );
        }
        $currentGame = array("id"=>currentid());
        $currentGameBetCount = count($currentGameBet);
        $response = array("currentGame" => $currentGame, "currentGameBet" => $currentGameBet, "currentGameBetCount" => $currentGameBetCount);
        return response()->json($response);
    }
    public function my_bets_history(){
        $userid = user('id');
        $userbets = Userbit::where("userid", $userid)->where('status',1)->where('created_at', '>=', Carbon::today()->toDateString())->orderBy('id','desc')->get();
        return response()->json($userbets);
    }
	public function cashout(Request $r){
		$game_id = $r->game_id;
		$bet_id = $r->bet_id;
		$win_multiplier = $r->win_multiplier;
		$cash_out_amount = 0;
		$status = false;
        $message = "";
        $data = array();
		$result = resultbyid($game_id) == 0 ? $win_multiplier : resultbyid($game_id);
		if(floatval($result) <= 1.20){
			$result = 0;
		}
		$cash_out_amount = floatval(userbetdetail($bet_id,'amount'))*floatval($result);
		addwallet(user('id'),$cash_out_amount); 
		$data = array(
                    "wallet_balance" => wallet(user('id'),"num"),
                    "cash_out_amount" => $cash_out_amount
                );
        Userbit::where('id', $bet_id)->update(["status"=> 1,"cashout_multiplier"=>$win_multiplier]);
        $status = true;
		$response = array("isSuccess" => $status, "data" => $data, "message" => $message);
        return response()->json($response);
	}
	
	public function cronjob(){
	    //0 = Game end & statrting soon
	    //1 = Game start & and is in proccess
	    $gamestatusdata = Setting::where('category', 'game_status')->first();
	    $game_status = 0;
	    if($gamestatusdata){
	        $game_status = $gamestatusdata->value;
	    }
	    if($game_status == 1){
	    $last_start_time = Setting::where('category', 'game_start_time')->first()->value;
	    $last_till_time = Setting::where('category', 'game_between_time')->first()->value;
	    $bothdifference = datealgebra($last_start_time, '+', ($last_till_time/1000).' seconds', $format = "Y-m-d h:i:s");
	    if(strtotime(date('Y-m-d h:i:s')) >= strtotime($bothdifference)){
	        $gamestatusdata = Setting::where('category', 'game_status')->update([
	             "value"  => 0
	             ]);
	    }
	    }elseif($game_status == 0){
	         $gamestatusdata = Setting::where('category', 'game_status')->update(["value"  => 1]);
	         $gamestatusdata = Setting::where('category', 'game_start_time')->update(["value"  => date('Y-m-d h:i:s')]);
	         $gamestatusdata = Setting::where('category', 'game_between_time')->update(["value"  => 5000]);
	    }else{}
	}
}























