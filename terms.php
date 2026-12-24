<?php
require __DIR__ . '/includes/init.php';
$title = 'Terms and conditions';
$text = "By using GreenSphere you agree to these terms.

## Your account
Provide accurate details and keep your password private. One person should use one account. Accounts that misuse the service can be suspended.

## Reports
Describe what you observed, honestly and without accusing named people. Upload only photos you have the right to share. False reports may be rejected and can lead to suspension.

## Community information
Reports and recycling center details are submitted by the community. Unverified items are labelled, and even verified details can become out of date. Check before you rely on them.

## Safety
Never enter private land, touch unknown substances or put yourself at risk to make a report. GreenSphere is not an emergency service.

## Campaigns
Organizers are responsible for how their campaigns are run. Follow their safety instructions, and leave the campaign online if you can no longer attend.

## Green points
Points and badges recognize verified participation. They have no monetary value and are not a measurement of environmental impact. Points are removed if an activity is later found to be invalid.

## Changes
We may update these terms. The current version is always on this page.";
require __DIR__ . '/includes/header.php';
echo page_hero($title, 'The rules that keep this community useful and safe.', 'meadow.jpg') . '<section class="section"><div class="container"><div class="prose">' . rich_text($text) . '</div></div></section>';
require __DIR__ . '/includes/footer.php';
