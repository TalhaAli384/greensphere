<?php
/** Pakistan provinces and cities, location form fields and area filters. */
declare(strict_types=1);

const PROVINCES = ['Punjab', 'Sindh', 'Khyber Pakhtunkhwa', 'Balochistan', 'Islamabad Capital Territory', 'Gilgit-Baltistan', 'Azad Jammu and Kashmir'];
const COUNTRIES = ['Pakistan', 'Afghanistan', 'Albania', 'Algeria', 'Argentina', 'Australia', 'Austria', 'Azerbaijan', 'Bahrain', 'Bangladesh', 'Belgium', 'Bolivia', 'Brazil', 'Bulgaria', 'Cambodia', 'Cameroon', 'Canada', 'Chile', 'China', 'Colombia', 'Croatia', 'Cyprus', 'Czechia', 'Denmark', 'Ecuador', 'Egypt', 'Ethiopia', 'Finland', 'France', 'Georgia', 'Germany', 'Ghana', 'Greece', 'Hungary', 'Iceland', 'India', 'Indonesia', 'Iran', 'Iraq', 'Ireland', 'Italy', 'Japan', 'Jordan', 'Kazakhstan', 'Kenya', 'Kuwait', 'Kyrgyzstan', 'Lebanon', 'Libya', 'Malaysia', 'Maldives', 'Mexico', 'Morocco', 'Myanmar', 'Nepal', 'Netherlands', 'New Zealand', 'Nigeria', 'Norway', 'Oman', 'Palestine', 'Peru', 'Philippines', 'Poland', 'Portugal', 'Qatar', 'Romania', 'Russia', 'Rwanda', 'Saudi Arabia', 'Senegal', 'Serbia', 'Singapore', 'Somalia', 'South Africa', 'South Korea', 'Spain', 'Sri Lanka', 'Sudan', 'Sweden', 'Switzerland', 'Syria', 'Tajikistan', 'Tanzania', 'Thailand', 'Tunisia', 'Türkiye', 'Turkmenistan', 'Uganda', 'Ukraine', 'United Arab Emirates', 'United Kingdom', 'United States', 'Uzbekistan', 'Venezuela', 'Vietnam', 'Yemen', 'Zambia', 'Zimbabwe'];

/** "Lahore, Punjab" in Pakistan, "Lisbon, Portugal" elsewhere. $full adds the country. */
function place(array $r, bool $full = false): string
{
    $parts = [$r['city'] ?? '', $r['province'] ?? ''];
    if ($full || !$parts[1]) {
        $parts[] = $r['country'] ?? '';
    }
    return implode(', ', array_unique(array_filter($parts)));
}
/** Country, province and city inputs. Smaller towns can be typed in. */
function place_fields(array $row = [], bool $required = true): string
{
    static $lists = false;
    $h = '<div class="row gx-3" data-place><div class="col-sm-6">' . field('country', 'Country', ['value' => ($row['country'] ?? '') ?: 'Pakistan', 'required' => $required, 'attrs' => 'list="countries" maxlength="80" autocomplete="off"']) . '</div>'
        . '<div class="col-sm-6 js-province">' . field('province', 'Province or region', ['type' => 'select', 'options' => opts(PROVINCES, 'Choose one'), 'value' => $row['province'] ?? '', 'required' => $required]) . '</div>'
        . '<div class="col-12">' . field('city', 'City or town', ['value' => $row['city'] ?? '', 'required' => $required, 'attrs' => 'list="cities" minlength="2" maxlength="80" autocomplete="off"', 'placeholder' => 'Start typing, for example Lahore']) . '</div></div>';
    if (!$lists) {
        $lists = true;
        $h .= '<datalist id="countries">';
        foreach (COUNTRIES as $c) {
            $h .= '<option value="' . e($c) . '">';
        }
        $h .= '</datalist><datalist id="cities">';
        foreach (all('SELECT * FROM locations ORDER BY city') as $l) {
            $h .= '<option value="' . e($l['city']) . '" data-province="' . e($l['province']) . '" data-at="' . (float) $l['latitude'] . ',' . (float) $l['longitude'] . '">' . e($l['province']) . '</option>';
        }
        $h .= '</datalist>';
    }
    return $h;
}
/** Area filter: everywhere, all of Pakistan, or one province. */
function area_select(string $label = 'Area', string $default = ''): string
{
    $now = array_key_exists('area', $_GET) ? get_str('area') : $default;
    $h = '<select class="form-select" name="area" aria-label="' . e($label) . '"><option value="">All countries</option><option value="Pakistan"' . ($now === 'Pakistan' ? ' selected' : '') . '>All Pakistan</option><optgroup label="Provinces and regions">';
    foreach (PROVINCES as $p) {
        $h .= '<option' . ($now === $p ? ' selected' : '') . '>' . e($p) . '</option>';
    }
    return $h . '</optgroup></select>';
}
/** @return array{0:string,1:array} SQL condition for the chosen area */
function area_where(string $alias): array
{
    $a = get_str('area');
    if ($a === 'Pakistan') {
        return ["$alias.country='Pakistan'", []];
    }
    return in_array($a, PROVINCES, true) ? ["$alias.country='Pakistan' AND $alias.province=?", [$a]] : ['1=1', []];
}
