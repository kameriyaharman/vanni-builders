<?php
/** Reads calculator fields from a query or a form. Rates always come from the database. */
function calcParse(array $input, array $packages): array
{
    $clamp = fn (string $key, int $min, int $max, int $default) => is_string($input[$key] ?? null) && is_numeric(trim($input[$key]))
        ? (int) min($max, max($min, floor((float) $input[$key] + 0.5))) : $default;
    $chosen = null;
    foreach ($packages as $p) if ((string) $p['id'] === ($input['package'] ?? null)) $chosen = $p;
    if (!$chosen) foreach ($packages as $p) if ($p['popular']) { $chosen = $p; break; }
    return [
        'plot' => $clamp('plot', 100, 100000, 1800),
        'floors' => $clamp('floors', 1, 5, 2),
        'area' => $clamp('area', 100, 100000, 1500),
        'city' => isset($input['city']) && is_string($input['city']) ? text($input['city'], 60) : 'Hisar',
        'basement' => ($input['basement'] ?? '') === '1',
        'lift' => ($input['lift'] ?? '') === '1',
        'package' => $chosen ?: $packages[0],
    ];
}

function calcEstimate(array $calc, array $settings): array
{
    $builtUp = $calc['floors'] * $calc['area'];
    $total = $builtUp * $calc['package']['rate'];
    $unpriced = [];
    if ($calc['basement']) {
        if ($settings['basementRate'] > 0) $total += $calc['area'] * $settings['basementRate'];
        else $unpriced[] = 'Basement';
    }
    if ($calc['lift']) {
        if ($settings['liftCost'] > 0) $total += $settings['liftCost'];
        else $unpriced[] = 'Lift';
    }
    return ['builtUp' => $builtUp, 'total' => $total, 'low' => $total * 0.95, 'high' => $total * 1.05, 'unpriced' => $unpriced];
}

function calcSummary(array $calc, array $result): string
{
    $extras = implode(' + ', array_filter([$calc['basement'] ? 'Basement' : '', $calc['lift'] ? 'Lift' : '']));
    return implode(' · ', array_filter([
        floorsLabel($calc['floors']) . ', ' . num($result['builtUp']) . ' sq ft',
        $calc['package']['name'] . ' @ ' . inr($calc['package']['rate']) . '/sq ft',
        'Plot ' . num($calc['plot']) . ' sq ft',
        $calc['city'],
        $extras ? "Extras: $extras" . ($result['unpriced'] ? ' (' . implode(', ', $result['unpriced']) . ' estimate me shaamil nahi)' : '') : '',
    ], 'strlen'));
}

function calcQuery(array $calc): array
{
    return ['plot' => $calc['plot'], 'floors' => $calc['floors'], 'area' => $calc['area'], 'package' => $calc['package']['id'], 'city' => $calc['city'],
        'basement' => $calc['basement'] ? 1 : '', 'lift' => $calc['lift'] ? 1 : ''];
}
