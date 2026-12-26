<?php
function createEnquiry(array $data): array
{
    $row = ['name' => '', 'mobile' => '', 'service' => '', 'location' => '', 'size' => '', 'start_time' => '', 'message' => '', 'source' => '', 'estimate' => null, 'calc' => ''];
    $row = [...$row, ...array_intersect_key($data, $row), 'created_at' => now()];
    return [...$row, 'id' => insert('enquiries', $row)];
}

function alertsEnabled(): bool
{
    $w = cfg('whatsapp');
    return $w['token'] && $w['phoneId'] && $w['template'] && $w['version'];
}

/** Sends the WhatsApp alert after the visitor has the page, so a slow alert does not hold them up. */
function alertLater(array $enquiry, string $to): void
{
    if (!alertsEnabled()) return;
    register_shutdown_function(function () use ($enquiry, $to) {
        if (function_exists('fastcgi_finish_request')) fastcgi_finish_request();
        elseif (function_exists('litespeed_finish_request')) litespeed_finish_request();
        $w = cfg('whatsapp');
        // Short, single-line summary. WhatsApp templates reject line breaks in variables.
        $text = implode(' | ', array_filter([
            "EQ-{$enquiry['id']}", $enquiry['name'], "+91 {$enquiry['mobile']}", $enquiry['service'], $enquiry['location'], $enquiry['size'],
            $enquiry['estimate'] ? 'Estimate ' . inr($enquiry['estimate']) : '', $enquiry['start_time'], $enquiry['message'], '(' . SOURCES[$enquiry['source']] . ')',
        ], 'strlen'));
        $curl = curl_init("{$w['baseUrl']}/{$w['version']}/{$w['phoneId']}/messages");
        curl_setopt_array($curl, [
            CURLOPT_POST => true, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 10,
            CURLOPT_HTTPHEADER => ["Authorization: Bearer {$w['token']}", 'Content-Type: application/json'],
            CURLOPT_POSTFIELDS => json_encode([
                'messaging_product' => 'whatsapp', 'to' => $to, 'type' => 'template',
                'template' => ['name' => $w['template'], 'language' => ['code' => $w['lang']],
                    'components' => [['type' => 'body', 'parameters' => [['type' => 'text', 'text' => mb_substr(preg_replace('/\s+/u', ' ', $text), 0, 900)]]]]],
            ], JSON_OPTS),
        ]);
        $body = curl_exec($curl);
        $status = curl_getinfo($curl, CURLINFO_HTTP_CODE);
        // The enquiry is already saved, so a failed alert must not fail the visitor's request.
        if ($status < 200 || $status > 299) error_log("WhatsApp alert for EQ-{$enquiry['id']} failed: HTTP $status " . curl_error($curl) . substr((string) $body, 0, 300));
    });
}
