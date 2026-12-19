<?php

// Leagues, ranks, levels and games (from the XLRstats config).
// League 'field': League.skill | Player.connections | Player.group_bits, players with min <= value <= max.

return array (
  'games' => 
  array (
    'bf3' => 'Battlefield 3',
    'bf4' => 'Battlefield 4',
    'bfbc2' => 'Battlefield Bad Company 2',
    'cod1' => 'Call of Duty',
    'cod2' => 'Call of Duty 2',
    'cod4' => 'Call of Duty 4: Modern Warfare',
    'cod5' => 'Call of Duty: World at War',
    'cod6' => 'Call of Duty: Modern Warfare 2',
    'cod7' => 'Call of Duty: Black Ops',
    'coduo' => 'Call of Duty: United Offensive',
    'iourt41' => 'Urban Terror',
    'iourt42' => 'Urban Terror 4.2',
    'moh' => 'Medal of Honor',
    'mohw' => 'Medal of Honor: Warfighter',
    'smg' => 'Smokin Guns',
    'sof2' => 'Soldier of Fortune',
    'wop' => 'World of Padman',
  ),
  'leagues' => 
  array (
    1 => 
    array (
      'field' => 'League.skill',
      'min' => 1400,
      'max' => 9999999,
      'name' => 'Expert League',
      'description' => 'Compete with the best of the best, these are the top players with skills over 1400 points! Fight your way up and beat the best!',
      'color' => '#b94a48',
    ),
    2 => 
    array (
      'field' => 'League.skill',
      'min' => 1250,
      'max' => 1400,
      'name' => 'Premier League',
      'description' => 'The League of well skilled players. Runners up and long time steady players is what this league is all about.',
      'color' => '#f89406',
    ),
    3 => 
    array (
      'field' => 'League.skill',
      'min' => 1100,
      'max' => 1250,
      'name' => 'Major League',
      'description' => 'Train your skills and move your way up along the ladder. This league is your ticket to the next league, keep it up soldier!',
      'color' => '#3a87ad',
    ),
    4 => 
    array (
      'field' => 'League.skill',
      'min' => 0,
      'max' => 1100,
      'name' => 'Bootcamp League',
      'description' => 'Just entering the arena, or having a far too good time with your friends? This is motivation league, get your act together and move up soldier!',
      'color' => '#468847',
    ),
    5 => 
    array (
      'field' => 'Player.connections',
      'min' => 0,
      'max' => 20,
      'name' => 'Newby Leaderboard',
      'description' => 'Fresh and green! This is a Leaderboard with all newcomers on our server. Bite through it buddy, you will be competing for the real thing soon!',
      'color' => NULL,
    ),
    6 => 
    array (
      'field' => 'Player.connections',
      'min' => 100,
      'max' => 99999999,
      'name' => 'Veteran Leaderboard',
      'description' => 'The old chaps and long time players Leaderboard. These are the real troopers, the ones that come back time after time, battle after battle...',
      'color' => NULL,
    ),
    7 => 
    array (
      'field' => 'Player.group_bits',
      'min' => 2,
      'max' => 128,
      'name' => 'Regulars Leaderboard',
      'description' => 'These are the ones that earned their stripes on our servers, know how to work as a team, assist their mates when in need. The respected ones!',
      'color' => NULL,
    ),
    8 => 
    array (
      'field' => 'Player.group_bits',
      'min' => 16,
      'max' => 128,
      'name' => 'Admins Leaderboard',
      'description' => 'Admins, those who watch over you, pay their dues and make this server the place to be. You gotta respect these soldiers, because they outrank you on B3.',
      'color' => NULL,
    ),
  ),
  'ranks' => 
  array (
    1 => 
    array (
      'name' => 'Private',
      'kills' => 0,
      'image' => 'pvt.png',
    ),
    2 => 
    array (
      'name' => 'Private First Class 1',
      'kills' => 10,
      'image' => '1_star/1-pvt.png',
    ),
    3 => 
    array (
      'name' => 'Private First Class 2',
      'kills' => 20,
      'image' => '2_stars/2-pvt.png',
    ),
    4 => 
    array (
      'name' => 'Lance Corporal',
      'kills' => 40,
      'image' => 'Lance-Corporal.png',
    ),
    5 => 
    array (
      'name' => 'Lance Corporal 1',
      'kills' => 80,
      'image' => '1_star/1-Lance-Corporal.png',
    ),
    6 => 
    array (
      'name' => 'Lance Corporal 2',
      'kills' => 160,
      'image' => '2_stars/2-Lance-Corporal.png',
    ),
    7 => 
    array (
      'name' => 'Corporal',
      'kills' => 300,
      'image' => 'copral.png',
    ),
    8 => 
    array (
      'name' => 'Corporal 1',
      'kills' => 400,
      'image' => '1_star/1-copral.png',
    ),
    9 => 
    array (
      'name' => 'Corporal 2',
      'kills' => 600,
      'image' => '2_stars/2-copral.png',
    ),
    10 => 
    array (
      'name' => 'Sergeant',
      'kills' => 900,
      'image' => 'Sergeant.png',
    ),
    11 => 
    array (
      'name' => 'Sergeant 1',
      'kills' => 1300,
      'image' => '1_star/1-Sergeant.png',
    ),
    12 => 
    array (
      'name' => 'Sergeant 2',
      'kills' => 1800,
      'image' => '2_stars/2-Sergeant.png',
    ),
    13 => 
    array (
      'name' => 'Staff Sergeant',
      'kills' => 2400,
      'image' => 'Staff-Sergeant.png',
    ),
    14 => 
    array (
      'name' => 'Staff Sergeant 1',
      'kills' => 3000,
      'image' => '1_star/1-Staff-Sergeant.png',
    ),
    15 => 
    array (
      'name' => 'Staff Sergeant2',
      'kills' => 4000,
      'image' => '2_stars/2-Staff-Sergeant.png',
    ),
    16 => 
    array (
      'name' => 'Gunnery Sergeant',
      'kills' => 5000,
      'image' => 'Gunnery-Sergeant.png',
    ),
    17 => 
    array (
      'name' => 'Gunnery Sergeant1',
      'kills' => 6000,
      'image' => '1_star/1-Gunnery-Sergeant.png',
    ),
    18 => 
    array (
      'name' => 'Gunnery Sergeant 2',
      'kills' => 7000,
      'image' => '2_stars/2-Gunnery-Sergeant.png',
    ),
    19 => 
    array (
      'name' => 'Master Sergeant',
      'kills' => 8000,
      'image' => 'Master-Sergeant.png',
    ),
    20 => 
    array (
      'name' => 'Master Sergeant 1',
      'kills' => 9000,
      'image' => '1_star/1-Master-Sergeant.png',
    ),
    21 => 
    array (
      'name' => 'Master Sergeant 2',
      'kills' => 10000,
      'image' => '2_stars/2-Master-Sergeant.png',
    ),
    22 => 
    array (
      'name' => 'Master Gunnery Sgt',
      'kills' => 11000,
      'image' => 'Master-Gunnery-Sergeant.png',
    ),
    23 => 
    array (
      'name' => 'Master Gunnery Sgt 1',
      'kills' => 12000,
      'image' => '1_star/1-Master-Gunnery-Sergeant.png',
    ),
    24 => 
    array (
      'name' => 'Master Gunnery Sgt 2',
      'kills' => 13000,
      'image' => '2_stars/2-Master-Gunnery-Sergeant.png',
    ),
    25 => 
    array (
      'name' => '2nd Lieutenant',
      'kills' => 14000,
      'image' => 'Second-Lieutenant.png',
    ),
    26 => 
    array (
      'name' => '2nd Lieutenant 2',
      'kills' => 15000,
      'image' => '1_star/1-Second-Lieutenant.png',
    ),
    27 => 
    array (
      'name' => '2nd Lieutenant 2',
      'kills' => 16000,
      'image' => '2_stars/2-Second-Lieutenant.png',
    ),
    28 => 
    array (
      'name' => '1st Lieutenant',
      'kills' => 17000,
      'image' => 'First-Lieutenant.png',
    ),
    29 => 
    array (
      'name' => '1st Lieutenant 1',
      'kills' => 18000,
      'image' => '1_star/1-First-Lieutenant.png',
    ),
    30 => 
    array (
      'name' => '1st Lieutenant 2',
      'kills' => 19000,
      'image' => '2_stars/2-First-Lieutenant.png',
    ),
    31 => 
    array (
      'name' => 'Captain',
      'kills' => 20000,
      'image' => 'Captain.png',
    ),
    32 => 
    array (
      'name' => 'Captain 1',
      'kills' => 21000,
      'image' => '1_star/1-Captain.png',
    ),
    33 => 
    array (
      'name' => 'Captain 2',
      'kills' => 22000,
      'image' => '2_stars/2-Captain.png',
    ),
    34 => 
    array (
      'name' => 'Major',
      'kills' => 23000,
      'image' => 'Major.png',
    ),
    35 => 
    array (
      'name' => 'Major 1',
      'kills' => 24000,
      'image' => '1_star/1-Major.png',
    ),
    36 => 
    array (
      'name' => 'Major 2',
      'kills' => 25000,
      'image' => '2_stars/2-Major.png',
    ),
    37 => 
    array (
      'name' => 'Lieutenant Colonel',
      'kills' => 26000,
      'image' => 'Lieutenant-Colonel.png',
    ),
    38 => 
    array (
      'name' => 'Lieutenant Colonel 1',
      'kills' => 27000,
      'image' => '1_star/1-Lieutenant-Colonel.png',
    ),
    39 => 
    array (
      'name' => 'Lieutenant Colonel 2',
      'kills' => 28000,
      'image' => '2_stars/2-Lieutenant-Colonel.png',
    ),
    40 => 
    array (
      'name' => 'Colonel',
      'kills' => 29000,
      'image' => 'Colonel.png',
    ),
    41 => 
    array (
      'name' => 'Colonel 1',
      'kills' => 30000,
      'image' => '1_star/1-Colonel.png',
    ),
    42 => 
    array (
      'name' => 'Colonel 2',
      'kills' => 31000,
      'image' => '2_stars/2-Colonel.png',
    ),
    43 => 
    array (
      'name' => 'Brigadier General',
      'kills' => 32000,
      'image' => 'Brigadier-General.png',
    ),
    44 => 
    array (
      'name' => 'Brigadier General 1',
      'kills' => 33000,
      'image' => '1_star/1-Brigadier-General.png',
    ),
    45 => 
    array (
      'name' => 'Brigadier General 2',
      'kills' => 34000,
      'image' => '2_stars/2-Brigadier-General.png',
    ),
    46 => 
    array (
      'name' => 'Major General',
      'kills' => 35000,
      'image' => 'Major-General.png',
    ),
    47 => 
    array (
      'name' => 'Major General 1',
      'kills' => 36000,
      'image' => '1_star/1-Major-General.png',
    ),
    48 => 
    array (
      'name' => 'Major General 2',
      'kills' => 38000,
      'image' => '2_stars/2-Major-General.png',
    ),
    49 => 
    array (
      'name' => 'Lieutenant General',
      'kills' => 40000,
      'image' => 'Lieutenant-General.png',
    ),
    50 => 
    array (
      'name' => 'Lieutenant General 1',
      'kills' => 43000,
      'image' => '1_star/1-Lieutenant-General.png',
    ),
    51 => 
    array (
      'name' => 'Lieutenant General 2',
      'kills' => 46000,
      'image' => '2_stars/2-Lieutenant-General.png',
    ),
    52 => 
    array (
      'name' => 'General',
      'kills' => 49000,
      'image' => 'General.png',
    ),
    53 => 
    array (
      'name' => 'General 1',
      'kills' => 52000,
      'image' => '1_star/1-General.png',
    ),
    54 => 
    array (
      'name' => 'General 2',
      'kills' => 54000,
      'image' => '2_stars/2-General.png',
    ),
    55 => 
    array (
      'name' => 'Commander',
      'kills' => 60000,
      'image' => 'Commander.png',
    ),
  ),
  'levels' => 
  array (
    100 => 
    array (
      'bits' => 128,
      'name' => 'Super Admin',
    ),
    80 => 
    array (
      'bits' => 64,
      'name' => 'Senior Admin',
    ),
    60 => 
    array (
      'bits' => 32,
      'name' => 'Full Admin',
    ),
    40 => 
    array (
      'bits' => 16,
      'name' => 'Admin',
    ),
    20 => 
    array (
      'bits' => 8,
      'name' => 'Moderator',
    ),
    2 => 
    array (
      'bits' => 2,
      'name' => 'Regular',
    ),
    1 => 
    array (
      'bits' => 1,
      'name' => 'User',
    ),
    0 => 
    array (
      'bits' => 0,
      'name' => 'Guest',
    ),
  ),
  // Medals: what counts, the levels (I..V) and the image in public/img/medals/{shinymedals,silhouettes}.
  // 'weapons' is a regular expression on the weapon key (works for all games), 'stat' a player value.
  'medals' =>
  array (
    'default' => array ('name' => 'Soldier', 'description' => 'Kills in total', 'stat' => 'kills', 'levels' => array (100, 500, 1000, 2500, 5000), 'image' => 'xlr_pro_default'),
    'headshots' => array ('name' => 'Headhunter', 'description' => 'Kills with a hit in the head', 'stat' => 'headshots', 'levels' => array (25, 100, 250, 500, 1000), 'image' => 'xlr_pro_headshots'),
    'killstreak' => array ('name' => 'Unstoppable', 'description' => 'Best kill streak', 'stat' => 'winstreak', 'levels' => array (5, 10, 15, 20, 30), 'image' => 'xlr_pro_killstreak'),
    'rounds' => array ('name' => 'Veteran', 'description' => 'Rounds played', 'stat' => 'rounds', 'levels' => array (10, 50, 100, 250, 500), 'image' => 'xlr_pro_rounds'),
    'knives' => array ('name' => 'Knife Fighter', 'description' => 'Knife and melee kills', 'weapons' => '/^(knife|mod_melee|melee|bayonet|ut_weapon_knife|ut_mod_knife)/i', 'levels' => array (10, 50, 100, 250, 500), 'image' => 'xlr_pro_knives'),
    'sniper' => array ('name' => 'Sharpshooter', 'description' => 'Sniper rifle kills', 'weapons' => '/(m40a3|remington700|dragunov|barrett|m21_|aw50|_scoped|springfield|sniper|ut_weapon_sr8|psg1|l96|wa2000|cheytac|intervention|ptrs41|svt40|type99_rifle_scoped)/i', 'levels' => array (25, 100, 250, 500, 1000), 'image' => 'xlr_pro_sniper'),
    'nade' => array ('name' => 'Grenadier', 'description' => 'Grenade kills', 'weapons' => '/(frag_grenade|fraggrenade|mk1britishfrag|stielhandgranate|rgd-33russianfrag|m2fraggrenade|ut_weapon_grenade_he|ut_mod_he|hegrenade|^grenade)/i', 'levels' => array (25, 100, 250, 500, 1000), 'image' => 'xlr_pro_nade'),
    'pistol' => array ('name' => 'Gunslinger', 'description' => 'Pistol kills', 'weapons' => '/(beretta|colt45|^usp|deserteagle|tt30|luger|webley|walther|nagant_revolver|ut_weapon_deagle|ut_weapon_beretta|ut_weapon_glock|ut_weapon_colt|ut_weapon_magnum|glock|^m9|magnum|tokarev|357)/i', 'levels' => array (25, 100, 250, 500, 1000), 'image' => 'xlr_pro_pistol'),
    'c4' => array ('name' => 'Demolition', 'description' => 'C4 kills', 'weapons' => '/^(c4|satchel)/i', 'levels' => array (5, 25, 50, 100, 250), 'image' => 'xlr_pro_c4'),
    'claymore' => array ('name' => 'Trapper', 'description' => 'Claymore kills', 'weapons' => '/claymore/i', 'levels' => array (5, 25, 50, 100, 250), 'image' => 'xlr_pro_claymore'),
    'bouncing_betty' => array ('name' => 'Minesweeper', 'description' => 'Mine kills', 'weapons' => '/(landmine|bouncingbetty|mine_bouncing|tabun|sticky)/i', 'levels' => array (5, 25, 50, 100, 250), 'image' => 'xlr_pro_bouncing_betty'),
    'firestarter' => array ('name' => 'Firestarter', 'description' => 'Flame and molotov kills', 'weapons' => '/(flame|molotov|napalm)/i', 'levels' => array (5, 25, 50, 100, 250), 'image' => 'xlr_pro_firestarter'),
  ),
  // Wall of shame: the worst in each category (hall of fame page).
  'shame' =>
  array (
    'deaths' => array ('name' => 'Cannon Fodder', 'description' => 'Most deaths', 'stat' => 'deaths', 'image' => 'xlr_shame_deaths'),
    'teamkills' => array ('name' => 'Traitor', 'description' => 'Most teamkills', 'stat' => 'teamkills', 'image' => 'xlr_shame_teamkills'),
    'teamdeaths' => array ('name' => 'Friendly Target', 'description' => 'Most killed by teammates', 'stat' => 'teamdeaths', 'image' => 'xlr_shame_teamdeaths'),
    'losestreak' => array ('name' => 'Bad Day', 'description' => 'Longest losing streak', 'stat' => 'losestreak', 'image' => 'xlr_shame_loosestreak'),
    'knives' => array ('name' => 'Sliced', 'description' => 'Most deaths by knife', 'weapons' => '/^(knife|mod_melee|melee|bayonet|ut_weapon_knife|ut_mod_knife)/i', 'image' => 'xlr_shame_knives'),
    'nade' => array ('name' => 'Shrapnel Magnet', 'description' => 'Most deaths by grenade', 'weapons' => '/(frag_grenade|fraggrenade|mk1britishfrag|stielhandgranate|ut_weapon_grenade_he|ut_mod_he|hegrenade|^grenade)/i', 'image' => 'xlr_shame_nade'),
    'sniper' => array ('name' => 'Sitting Duck', 'description' => 'Most deaths by sniper', 'weapons' => '/(m40a3|remington700|dragunov|barrett|m21_|aw50|_scoped|springfield|sniper|ut_weapon_sr8|psg1|l96)/i', 'image' => 'xlr_shame_sniper'),
  ),
);
