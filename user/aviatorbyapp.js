function gameover(lastint) {
    $.ajax({
        url: 'http://localhost/aviator/demo/game/game_over',
        type: "POST",
        data: {
            _token: hash_id,
            "last_time": lastint
        },
        dataType: "text",
        success: function (result) {
            $("#wallet_balance").text(currency_symbol + result);
            $("#header_wallet_balance").text(currency_symbol + result); // Show Header Wallet Balance
            for(let i=0;i < bet_array.length; i++){
                if(bet_array[i] && bet_array[i].is_bet){
                    bet_array.splice(i, 1);
                }
            }
            // bet_array = [];
        }
    });
}
function currentid() {
    $.ajax({
        url: 'http://localhost/aviator/demo/game/currentid',
        type: "post",
        data: {
            _token: hash_id
        },
        dataType: "json",
        success: function (result) {
        }
    });
}


function gamegenerate() {
    setTimeout(() => {
        $("#auto_increment_number_div").hide();
        $('.loading-game').addClass('show');

        setTimeout(() => {
            hide_loading_game();

            $.ajax({
                url: 'http://localhost/aviator/demo/game/new_game_generated',
                type: "POST",
                data: { _token: hash_id },
                dataType: "json",
                success: function (result) {
                    stage_time_out = 1;

                    if (bet_array.length > 0) {
                        place_bet_now();
                    }

                    // Fetch current bets
                    $.ajax({
                        url: 'http://localhost/aviator/demo/game/currentlybet',
                        type: "POST",
                        data: { _token: hash_id },
                        dataType: "json",
                        success: function (intialData) {
                            info_data(intialData);
                        },
                        error: function () {
                            console.error("Error fetching current bets.");
                        }
                    });

                    current_game_data = result;
                    hide_loading_game();
                    new_game_generated();
                    lets_fly_one();
                    lets_fly();

                    let a = 1.00;
                    let currentbet = 0;
                    $.ajax({
                        url: 'http://localhost/aviator/demo/game/increamentor',
                        type: "POST",
                        data: { _token: hash_id },
                        dataType: "json",
                        success: function (data) {
                            currentbet = data.result;
                            let increamtsappgame = setInterval(() => {
                                if (a >= currentbet) {
                                    let result = parseFloat(a).toFixed(2);
                                    crash_plane(result);
                                    incrementor(result);
                                    gameover(result);
                                    $("#all_bets .mCSB_container").empty();

                                    // Load user bet history
                                    $.ajax({
                                        url: 'http://localhost/aviator/demo/game/my_bets_history',
                                        type: "POST",
                                        data: { _token: hash_id },
                                        dataType: "json",
                                        success: function (data) {
                                            $("#my_bet_list").empty();
                                            data.forEach(item => {
                                                let date = new Date(item.created_at);
                                                let hours = date.getHours().toString().padStart(2, '0');
                                                let minutes = date.getMinutes().toString().padStart(2, '0');
                                                let winAmount = Math.round(item.cashout_multiplier * item.amount);

                                                $("#my_bet_list").append(`
                                                    <div class="list-items">
                                                        <div class="column-1 users fw-normal">${hours}:${minutes}</div>
                                                        <div class="column-2">
                                                            <button class="btn btn-transparent previous-history d-flex align-items-center mx-auto fw-normal">${item.amount}₹</button>
                                                        </div>
                                                        <div class="column-3">
                                                            <div class="bg3 custom-badge mx-auto">${item.cashout_multiplier}x</div>
                                                        </div>
                                                        <div class="column-4 fw-normal">${winAmount}₹</div>
                                                    </div>
                                                `);
                                            });
                                        },
                                        error: function () {
                                            console.error("Error fetching bet history.");
                                        }
                                    });

                                    clearInterval(increamtsappgame);
                                    gamegenerate(); // restart next game
                                } else {
                                    a = (parseFloat(a) + 0.01).toFixed(2);
                                    incrementor(a);
                                }
                            }, 100); // interval speed
                        },
                        error: function () {
                            console.error("Error fetching crash point.");
                        }
                    });
                },
                error: function () {
                    console.error("Error starting new game.");
                }
            });
        }, 5000); // loading-game wait
    }, 1500); // initial delay
}


function check_game_running(event) {
    
}

$(document).ready(function () {
    check_game_running("check");
    // gamegenerate();
});