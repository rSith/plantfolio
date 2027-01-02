<?php
// Who took the photos of the demo members and their plants (database/demo-members.sql, demo-community.sql): title on Wikimedia Commons, author, licence (CORE-02).
// The Creative Commons licences ask for this; about.php shows the list. Each photo was cropped and made smaller.
// The key is the file's name in public/assets/img/mock/, unless a comment says otherwise.
const PHOTO_CREDITS = [
    'monstera-leaf'=> ['HK_SW_Leaves_with_holes.JPG', 'Princesleaf', 'CC BY-SA 3.0'],
    'pothos-pot'   => ['Epipremnum_aureum_(Golden_Pothos).jpg', 'Slyronit', 'CC BY-SA 4.0'],
    'monstera-1'   => ['Monstera_deliciosa_(23516285899).jpg', 'Jungle Rebel', 'CC BY 2.0'],
    'monstera-2'   => ['Monstera_deliciosa_-_Laeken_Royal_Greenhouses_-_Royal_Castle_of_Laeken_-_Brussels,_Belgium_-_DSC07546.jpg', 'Daderot', 'CC0'],
    'monstera-3'   => ['Monstera_deliciosa_(23516285899).jpg', 'Jungle Rebel', 'CC BY 2.0'],
    'thai'         => ["201016_117_San_Diego_Botanic_Garden_-_Dickinson_Family_Conseratory,_Monstera_deliciosa_'Thai_Constellation'_Variegated_Mexican_Breadfruit,_Aglaomorpha_coronans_Santa_Rosa_Fern.jpg", 'cultivar413', 'CC BY 2.0'],
    'adansonii-1'  => ['Monstera_adansonii_202003.jpg', 'Waithamai', 'CC BY 4.0'],
    'adansonii-2'  => ['Monstera_adansonii_in_Hyogo_Prefectural_Flower_Center.jpg', 'M108t', 'CC BY 4.0'],
    'pothos'       => ['Epipremnum_aureum_-_Kolkata_2011-09-24_5720.JPG', 'Biswarup Ganguly', 'CC BY 3.0'],
    'marble-queen' => ['Epipremnum_aureum_(Marble_Queen)_houseplant_(2).png', 'Spnq', 'CC BY-SA 4.0'],
    'philodendron' => ['Philodendron_hederaceum_(Jacq.)_Schott_(8386618046).jpg', 'Alex Popovkin', 'CC BY 2.0'],
    'snake-1'      => ['Sansevieria_trifasciata_Laurentii_pm_4.jpg', 'Peter A. Mansfeld', 'CC BY 3.0'],
    'snake-2'      => ["Dracaena_trifasciata_'Laurentii'_-_Begonia_House_-_Wellington_Botanic_Garden_-_Wellington,_NZ_-_DSC09390.jpg", 'Daderot', 'CC0'],
    'snake-3'      => ['Starr_070906-9017_Sansevieria_trifasciata.jpg', 'Forest & Kim Starr', 'CC BY 3.0'],
    'snake-4'      => ['Starr_071024-8807_Sansevieria_trifasciata.jpg', 'Forest & Kim Starr', 'CC BY 3.0'],
    'fiddle-leaf'  => ['Ficus_lyrata_440618779.jpg', 'Eric Knight', 'CC BY 4.0'],
    'aloe-1'       => ['Potted_Aloe_vera_plant.jpg', 'Arjun01', 'Public domain'],
    'aloe-2'       => ['Fresh_Aloe_Vera.jpg', 'Iwai-Dialax', 'CC BY 4.0'],
    'tomato'       => ["Cherry_tomatoes_ripening_on_the_vine_on_the_Île_d'Orléans.jpg", 'Wilfredo Rodríguez', 'CC0'],
    'peace-lily'   => ['Starr_070906-9080_Spathiphyllum_wallisii.jpg', 'Forest & Kim Starr', 'CC BY 3.0'],
    'echeveria-1'  => ['EcheveriaElegans.jpg', 'Chhe', 'Public domain'],
    'echeveria-2'  => ['Echeveria_Elegans_(4688260414).jpg', 'stephen boisvert', 'CC BY 2.0'],
    'pilea-1'      => ['Pilea_peperomioides.jpg', 'Quackor', 'CC BY 3.0'],
    'pilea-2'      => ['Pilea_peperomioides_Chinese_money_plant.jpg', 'Husky', 'CC0'],
    'anthurium'    => ['Anthurium_andraeanum_Flamingo_flower_Barbados_0987.jpg', 'ImagePerson', 'CC BY 4.0'],
    'aglaonema'    => ["Aglaonema_commutatum_'Silver_Queen',_Kew_Gardens_2026_01.jpg", 'Shuvaev', 'CC BY 4.0'],
    'spider-plant' => ['Chlorophytum_comosum_in_Palm_House_Schoenbrunn_(1).jpg', 'Tournasol7', 'CC BY 4.0'],
    // Landing page, the Health Check example: public/assets/img/landing/tool-health-*.webp
    'tool-health'  => ['Late_blight_on_tomato_leaf_(7871756748).jpg', 'Dwight Sipler', 'CC BY 2.0'],
    // Profile pictures: hands at work in a garden. No face is visible, because these accounts belong to nobody real.
    'member-sanduni'  => ["Gardener's_hands_planting_closeup.jpg", 'Shixart1985', 'CC BY 2.0'],
    'member-tharindu' => ['Hands_shaping_a_potted_plant_against_a_dark_background_during_indoor_gardening_session.jpg', 'Shixart1985', 'CC BY 2.0'],
    'member-ishara'   => ['Person_waters_succulents_on_a_table_in_an_outdoor_setting.jpg', 'Shixart1985', 'CC BY 2.0'],
    'member-farah'    => ['Hands_wearing_colorful_gloves_hold_a_potted_plant_above_a_blue_container_while_preparing_for_repotting.jpg', 'Shixart1985', 'CC BY 2.0'],
    'member-arjun'    => ['Watering_small_tomato_plants_in_a_greenhouse.jpg', 'Shixart1985', 'CC BY 2.0'],
    'member-chathuri' => ['Gardener_hands_planting_a_flower_in_the_ground.jpg', 'Shixart1985', 'CC BY 2.0'],
    'member-lahiru'   => ['Hand_touching_water_spray_in_a_garden.jpg', 'Shixart1985', 'CC BY 2.0'],
    'member-dilini'   => ['Plant_a_Sapling_for_Better_Future.jpg', 'Robbieross123', 'CC BY-SA 4.0'],
];

/** Where each licence can be read; public domain photos have no licence text. */
const LICENCE_PAGES = [
    'CC0'          => 'https://creativecommons.org/publicdomain/zero/1.0/',
    'CC BY 2.0'    => 'https://creativecommons.org/licenses/by/2.0/',
    'CC BY 3.0'    => 'https://creativecommons.org/licenses/by/3.0/',
    'CC BY 4.0'    => 'https://creativecommons.org/licenses/by/4.0/',
    'CC BY-SA 3.0' => 'https://creativecommons.org/licenses/by-sa/3.0/',
    'CC BY-SA 4.0' => 'https://creativecommons.org/licenses/by-sa/4.0/',
];
