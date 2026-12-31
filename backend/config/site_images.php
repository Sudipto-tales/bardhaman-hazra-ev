<?php

/*
 * Site image slots (18h §4): the main design images on the public website that staff can swap from
 * Resources › Media › Site images. Key = the file under public/assets it replaces (used on every page that
 * shows that file). Empty slot → the design file. Blade: {{ site_image('dynamo-hero.webp') }}.
 * Product photos come from Products; logo/favicon and generic scooter renders stay design files.
 */
return [
    'groups' => ['Home', 'Brand', 'Showrooms', 'Contest'],

    'slots' => [
        'dynamo-hero.webp' => ['group' => 'Home', 'label' => 'Hero (day)', 'hint' => 'Homepage hero, also used across the site (dealer, warranty, showroom, scooter pages). Wide, 2400×1350 or larger.'],
        'dynamo-hero-night.webp' => ['group' => 'Home', 'label' => 'Hero (night / dark theme)', 'hint' => 'Same framing as the day hero.'],
        'dynamo-storm.webp' => ['group' => 'Home', 'label' => 'Feature tile · body & frame', 'hint' => 'Homepage "built for" gallery.'],
        'dynamo-lima-mint.webp' => ['group' => 'Home', 'label' => 'Feature tile · suspension', 'hint' => 'Homepage "built for" gallery.'],
        'batt-lead.webp' => ['group' => 'Home', 'label' => 'Battery · lead-graphene', 'hint' => 'Homepage battery picker.'],
        'batt-li.webp' => ['group' => 'Home', 'label' => 'Battery · lithium-ion', 'hint' => 'Homepage battery picker.'],
        'feature-scooters-rider.webp' => ['group' => 'Home', 'label' => 'Final call-to-action', 'hint' => 'Full-screen zoom at the bottom of the homepage.'],
        'about.png' => ['group' => 'Brand', 'label' => 'About / team photo', 'hint' => 'Homepage about, Our story video poster, Careers.'],
        'showroom/showroom-poster.webp' => ['group' => 'Showrooms', 'label' => 'Showroom poster', 'hint' => 'Showroom page + Become a dealer.'],
        'showroom/area-01.webp' => ['group' => 'Showrooms', 'label' => 'Showroom photo 1', 'hint' => 'Showroom gallery, Our story.'],
        'showroom/area-02.webp' => ['group' => 'Showrooms', 'label' => 'Showroom photo 2', 'hint' => 'Showroom gallery, scooter page.'],
        'showroom/area-03.webp' => ['group' => 'Showrooms', 'label' => 'Showroom photo 3', 'hint' => 'Showroom gallery, Service, scooter page.'],
        'showroom/area-04.webp' => ['group' => 'Showrooms', 'label' => 'Showroom photo 4', 'hint' => 'Showroom gallery, Our story.'],
        'showroom/area-05.webp' => ['group' => 'Showrooms', 'label' => 'Showroom photo 5', 'hint' => 'Showroom gallery, Careers, Our story.'],
        'showroom/area-06.webp' => ['group' => 'Showrooms', 'label' => 'Showroom photo 6', 'hint' => 'Showroom gallery, Our story.'],
        'showroom/area-07.webp' => ['group' => 'Showrooms', 'label' => 'Showroom photo 7', 'hint' => 'Showroom gallery, scooter page.'],
        'showroom/area-08.webp' => ['group' => 'Showrooms', 'label' => 'Showroom photo 8', 'hint' => 'Showroom gallery, Careers, Our story.'],
        'showroom/area-09.webp' => ['group' => 'Showrooms', 'label' => 'Showroom photo 9', 'hint' => 'Showroom gallery, Our story.'],
        'video-poster.png' => ['group' => 'Contest', 'label' => 'Contest video poster', 'hint' => 'Shown before the contest video plays.'],
    ],
];
