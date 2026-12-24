<?php
require __DIR__ . '/includes/init.php';
$title = 'Privacy policy';
$text = "This page explains what GreenSphere stores and who can see it.

## What we store
- Your name, email address and a one-way hash of your password
- Optional profile details such as city, phone and photo
- Reports, campaign registrations, recycling contributions and comments you submit

## What the public can see
Reports show the title, description, city, first name of the reporter and an approximate position rounded to about one kilometre. Photos appear after review. Comments show your name.

## What stays private
Your email address, phone number, the exact address and exact coordinates of a report are visible only to you, our staff and the organization assigned to that report. Campaign organizers can see the name and email address of people who join their campaign.

## Photos
Location data embedded in photos is removed when you upload them. Please avoid including faces or number plates.

## Your location
The site asks your browser for a location only when you press a location button. It is used to move the map or fill in the form.

## Cookies and other services
One session cookie keeps you signed in. We use no advertising or tracking cookies. Maps load from OpenStreetMap, and article videos load from YouTube, so those services receive your IP address when you view them.

## Leaderboard
You can remove yourself from the public leaderboard in your account settings.

## Deleting your data
Use the contact page to ask for your account to be deleted. Your personal details, registrations and comments are removed. Reports remain without your name, because they describe a public environmental problem.";
require __DIR__ . '/includes/header.php';
echo page_hero($title, 'What we collect, why, and who can see it.', 'hills.jpg') . '<section class="section"><div class="container"><div class="prose">' . rich_text($text) . '</div></div></section>';
require __DIR__ . '/includes/footer.php';
