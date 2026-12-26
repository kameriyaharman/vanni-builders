<?php
const TYPES = ['residential' => 'Residential', 'commercial' => 'Commercial', 'renovation' => 'Renovation', 'architectural' => 'Architectural'];
const PROJECT_STATUS = ['ongoing' => 'Ongoing', 'completed' => 'Completed'];
const ENQUIRY_STATUS = ['new' => 'New', 'visit' => 'Site visit', 'quote' => 'Quote sent', 'won' => 'Won', 'lost' => 'Lost'];
const SOURCES = ['form' => 'Form', 'calculator' => 'Calculator', 'whatsapp' => 'WhatsApp', 'call' => 'Call'];
const START_TIMES = ['Turant', 'Next 3 months', '3–6 months', '6 months ke baad', 'Abhi sirf jaankari chahiye'];
const SERVICE_ICONS = ['house', 'building-2', 'hammer', 'drafting-compass', 'paint-roller', 'wrench', 'ruler', 'brick-wall', 'construction', 'hard-hat',
    'clipboard-list', 'camera', 'timer', 'shield-check', 'star', 'key-round', 'users'];
const MONTHS = [1 => 'Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sept', 'Oct', 'Nov', 'Dec'];

function e(mixed $value): string
{
    return strtr((string) $value, ['&' => '&amp;', '<' => '&lt;', '>' => '&gt;', '"' => '&#34;', "'" => '&#39;']);
}
function icon(?string $name): string
{
    static $icons;
    $icons ??= json_decode(file_get_contents(dirname(__DIR__, 2) . '/src/icons.json'), true);
    return isset($icons[$name]) ? '<svg class="ic " viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $icons[$name] . '</svg>' : '';
}
/** Whole number with Indian digit grouping: 58,50,000. */
function num(int|float $n): string
{
    $s = sprintf('%.0f', floor($n + 0.5));
    if (strlen($s) <= 3) return $s;
    return preg_replace('/\B(?=(\d{2})+$)/', ',', substr($s, 0, -3)) . ',' . substr($s, -3);
}
function inr(int|float $n): string { return '₹' . num($n); }
function inrShort(int|float $n): string
{
    if ($n >= 1e7) return '₹' . round($n / 1e7, 2) . ' Cr';
    if ($n >= 1e5) return '₹' . round($n / 1e5, 1) . ' L';
    return inr($n);
}
function lines(?string $text): array
{
    return array_values(array_filter(array_map('trim', explode("\n", (string) $text)), fn ($l) => $l !== ''));
}
function floorsLabel(int $n): string { return $n === 1 ? 'G (1 floor)' : 'G+' . ($n - 1) . " ($n floors)"; }
function slugify(string $text): string
{
    $text = mb_strtolower($text);
    if (class_exists('Normalizer')) $text = Normalizer::normalize($text, Normalizer::FORM_KD) ?: $text;
    return substr(trim(preg_replace('/[^a-z0-9]+/', '-', $text), '-'), 0, 60);
}
/** Cleans one text field from a request. Anything that is not valid text becomes ''. */
function text(mixed $value, int $max = 200): string
{
    if (!is_string($value) || !mb_check_encoding($value, 'UTF-8')) return '';
    return mb_substr(trim(str_replace("\r\n", "\n", $value)), 0, $max);
}
function digits(?string $value): string { return preg_replace('/\D/', '', (string) $value); }
/** Ten-digit Indian mobile number, or '' when the input is not one. */
function mobile(?string $value): string
{
    $d = preg_replace('/^(?:0091|91|0)(?=\d{10}$)/', '', digits($value));
    return preg_match('/^[6-9]\d{9}$/', $d) ? $d : '';
}
function wa(string $number, string $message = ''): string
{
    return 'https://wa.me/' . digits($number) . ($message !== '' ? '?text=' . rawurlencode($message) : '');
}
function tel(string $phone): string { return 'tel:+91' . substr(digits($phone), -10); }

function ist(string $when = 'now'): DateTimeImmutable
{
    $zone = new DateTimeZone('Asia/Kolkata');
    return (new DateTimeImmutable($when, $zone))->setTimezone($zone);
}
/** Current UTC time in the format the database stores. */
function now(string $when = 'now'): string { return (new DateTimeImmutable($when, new DateTimeZone('UTC')))->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d\TH:i:s.v\Z'); }
function fdate(?string $iso, bool $year = true): string
{
    if (!$iso) return '';
    $d = ist($iso);
    return $d->format('j') . ' ' . MONTHS[(int) $d->format('n')] . ($year ? $d->format(' Y') : '');
}
function fdatetime(string $iso): string { return fdate($iso, false) . ist($iso)->format(', g:i a'); }
function today(): string { return ist()->format('Y-m-d'); }
/** The UTC instant at which an Indian calendar day starts. */
function istStart(string $day): string { return now("{$day}T00:00:00+05:30"); }

function projectMeta(array $p): string
{
    return implode(' · ', array_filter([$p['location'], TYPES[$p['type']] ?? $p['type'], $p['floors'], $p['built_up']], 'strlen'));
}
