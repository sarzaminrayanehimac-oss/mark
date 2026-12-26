<?php
/* settings of the coin shop - edit this file on your hosting */
return array(
  'card'        => '5859831118349694',   /* card number shown to buyers */
  'phone'       => '09163476180',         /* phone number shown to buyers (receipt by Telegram/WhatsApp/SMS) */
  'owner'       => '',                    /* card owner name (optional, shown under the card number) */
  'price1000'   => 20000,                 /* toman for every 1000 coins */
  'admin_pass'  => 'CHANGE_ME_NOW',       /* !!! change this password, admin.php refuses to open until you do */
  'start_coins' => 500,                   /* coins of a new player */
  'fee'         => 100,                   /* entry fee of every game */
  'win'         => 250,                   /* prize of every win */
  'daily'       => 50,                    /* daily bonus (every 24 hours) */
  'min_match_sec' => 120                  /* a game shorter than this can not pay a prize (cheating guard) */
);
