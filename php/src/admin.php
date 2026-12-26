<?php
// Admin panel. $method and $route come from app.php.
header('Cache-Control: no-store');
header('X-Robots-Tag: noindex');
$at = trim(substr($route, 6), '/');
$post = $method === 'POST';

// ---------- First admin and login ----------
if ($at === 'setup') {
    $code = is_string($_REQUEST['code'] ?? null) ? $_REQUEST['code'] : '';
    if (tooMany('setup') || !setupCodeOk($code)) { countHit('setup'); plain(404, 'Ye link kaam nahi karta. Naya setup link banayein.'); }
    $username = text($_POST['username'] ?? 'admin', 60);
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    $error = !$post ? '' : (!$username ? 'Username likhein.' : (strlen($password) < 8 || strlen($password) > 72 ? 'Password 8 se 72 akshar ka rakhein.'
        : ($password !== ($_POST['confirm'] ?? '') ? 'Dono password same nahi hain.' : '')));
    if ($post && !$error) {
        $id = insert('users', ['username' => $username, 'password' => password_hash($password, PASSWORD_DEFAULT)]);
        @unlink(cfg('dataDir') . '/setup-code');
        startSession($id);
        redirect('/admin', 303);
    }
    render('admin/setup', ['error' => $error, 'username' => $username, 'code' => $code], $error ? 422 : 200);
}
if ($at === 'login') {
    if (!$post) currentSession() ? redirect('/admin') : render('admin/login', ['error' => '', 'username' => '']);
    if (tooMany('login')) render('admin/login', ['error' => 'Bahut baar galat login hua. 15 minute baad try karein.', 'username' => ''], 429);
    $username = text($_POST['username'] ?? '', 60);
    if (login($username, is_string($_POST['password'] ?? null) ? substr($_POST['password'], 0, 200) : '')) redirect('/admin', 303);
    countHit('login');
    render('admin/login', ['error' => 'Username ya password galat hai.', 'username' => $username], 401);
}

$session = currentSession();
if (!$session) isset($_SERVER['HTTP_X_CSRF_TOKEN']) ? json(401, ['error' => 'Login khatam ho gaya. Page refresh karke dobara login karein.']) : redirect('/admin/login');
if ($post) requireCsrf($session);

const MESSAGES = ['saved' => 'Save ho gaya.', 'added' => 'Jud gaya.', 'deleted' => 'Hata diya.', 'password' => 'Password badal gaya. Doosre devices se logout ho gaya.'];
$shared = [
    'csrf' => $session['csrf'], 'username' => $session['username'], 'company' => getSetting('company'),
    'newCount' => one("SELECT COUNT(*) n FROM enquiries WHERE status = 'new'")['n'],
    'flash' => is_string($_GET['ok'] ?? null) ? MESSAGES[$_GET['ok']] ?? '' : '', 'error' => '',
];

// ---------- Input helpers ----------
function oneOf(mixed $value, array $allowed, string $fallback): string { return is_string($value) && isset($allowed[$value]) ? $value : $fallback; }
function day(mixed $value): string
{
    return is_string($value) && preg_match('/^(\d{4})-(\d\d)-(\d\d)$/D', $value, $m) && checkdate((int) $m[2], (int) $m[3], (int) $m[1]) ? $value : '';
}
function amount(mixed $value): int
{
    $n = is_string($value) ? preg_replace('/[,₹\s]/u', '', $value) : '';
    return is_numeric($n) && $n > 0 && $n < 1e12 ? (int) floor($n + 0.5) : 0;
}
function sortValue(mixed $value): int { return is_string($value) && is_numeric($value) ? (int) max(0, min(9999, floor($value + 0.5))) : 0; }
function toList(mixed $value): array { return is_array($value) ? array_values($value) : ($value ? [$value] : []); }
function isPhoto(mixed $url): bool { return is_string($url) && one('SELECT 1 FROM media WHERE url = ?', $url); }
function photoList(mixed $value, int $max = 24): array { return array_slice(array_values(array_unique(array_filter(toList($value), 'isPhoto'))), 0, $max); }
function photo(mixed $value): string { $first = toList($value)[0] ?? ''; return isPhoto($first) ? $first : ''; }
function uniqueSlug(string $table, string $name, int $id = 0): string
{
    $base = slugify($name) ?: 'item';
    for ($slug = $base, $n = 2; one("SELECT 1 FROM $table WHERE slug = ? AND id <> ?", $slug, $id); $n++) $slug = "$base-$n";
    return $slug;
}
function found(string $table, string $id): array
{
    $row = one("SELECT * FROM $table WHERE id = ?", (int) $id);
    if (!$row) plain(404, 'Page nahi mila.');
    return isset($row['photos']) ? withPhotos($row) : $row;
}
function dbRow(array $row): array { return [...$row, 'photos' => json_encode($row['photos'], JSON_OPTS)]; }

// ---------- Dashboard ----------
function dashboard(): never
{
    $month = istStart(substr(today(), 0, 7) . '-01');
    $counts = array_column(all('SELECT status, COUNT(*) n FROM enquiries WHERE created_at >= ? GROUP BY status', $month), 'n', 'status');
    render('admin/dashboard', [
        'title' => 'Dashboard', 'nav' => 'dashboard', 'today' => today(), 'month' => MONTHS[(int) ist()->format('n')], 'counts' => $counts, 'total' => array_sum($counts),
        'week' => one('SELECT COUNT(*) n FROM enquiries WHERE created_at >= ?', now('-7 days'))['n'],
        'wonValue' => one("SELECT COALESCE(SUM(value), 0) n FROM enquiries WHERE status = 'won' AND created_at >= ?", $month)['n'],
        'recent' => all('SELECT * FROM enquiries ORDER BY id DESC LIMIT 8'),
        'due' => all("SELECT * FROM enquiries WHERE follow_up <> '' AND follow_up <= ? AND status NOT IN ('won','lost') ORDER BY follow_up LIMIT 8", today()),
        'packages' => all('SELECT * FROM packages ORDER BY sort, id'),
        'projects' => all('SELECT id, name, status FROM projects ORDER BY id DESC LIMIT 4'),
    ]);
}

// ---------- Enquiries ----------
function enquiryFilter(): array
{
    $status = oneOf($_GET['status'] ?? '', ENQUIRY_STATUS, '');
    $q = text($_GET['q'] ?? '', 60);
    $where = $args = [];
    if ($status) { $where[] = 'status = ?'; $args[] = $status; }
    if ($q !== '') {
        $where[] = "(name LIKE ? ESCAPE '\\' OR mobile LIKE ? ESCAPE '\\' OR location LIKE ? ESCAPE '\\' OR 'EQ-' || id LIKE ? ESCAPE '\\')";
        array_push($args, ...array_fill(0, 4, '%' . addcslashes($q, '\\%_') . '%'));
    }
    return [$status, $q, $where ? 'WHERE ' . implode(' AND ', $where) : '', $args];
}
function enquiryList(): never
{
    [$status, $q, $sql, $args] = enquiryFilter();
    $size = 40;
    $total = one("SELECT COUNT(*) n FROM enquiries $sql", ...$args)['n'];
    $pages = max(1, (int) ceil($total / $size));
    $page = min($pages, max(1, is_string($_GET['page'] ?? null) ? (int) $_GET['page'] : 1));
    render('admin/enquiries', ['title' => 'Enquiries', 'nav' => 'enquiries', 'status' => $status, 'q' => $q, 'total' => $total, 'page' => $page, 'pages' => $pages,
        'rows' => all("SELECT * FROM enquiries $sql ORDER BY id DESC LIMIT ? OFFSET ?", ...[...$args, $size, ($page - 1) * $size])]);
}
function enquiryCsv(): never
{
    [, , $sql, $args] = enquiryFilter();
    // A leading quote stops Excel from running text such as "=cmd" as a formula.
    $cell = fn ($value) => '"' . str_replace('"', '""', (preg_match('/^[=+\-@\t\r]/', (string) $value) ? "'" : '') . $value) . '"';
    $rows = [['ID', 'Date', 'Name', 'Mobile', 'Service', 'Location', 'Size', 'Start time', 'Message', 'Source', 'Calculator', 'Estimate', 'Status', 'Visit date', 'Follow-up', 'Value']];
    foreach (all("SELECT * FROM enquiries $sql ORDER BY id DESC", ...$args) as $e) {
        $rows[] = ["EQ-{$e['id']}", fdate($e['created_at']), $e['name'], $e['mobile'], $e['service'], $e['location'], $e['size'], $e['start_time'], $e['message'], SOURCES[$e['source']],
            $e['calc'], $e['estimate'], ENQUIRY_STATUS[$e['status']], $e['visit_date'], $e['follow_up'], $e['value']];
    }
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="vaani-enquiries-' . today() . '.csv"');
    exit("\u{feff}" . implode("\r\n", array_map(fn ($r) => implode(',', array_map($cell, $r)), $rows)));
}
function enquiryNew(bool $post): never
{
    $vars = ['title' => 'Nayi enquiry', 'nav' => 'enquiries', 'services' => array_column(all('SELECT title FROM services ORDER BY sort, id'), 'title')];
    $form = ['source' => oneOf($_POST['source'] ?? '', SOURCES, 'call')];
    foreach (['name' => 80, 'mobile' => 20, 'service' => 80, 'location' => 120, 'size' => 60, 'message' => 1500] as $key => $max) $form[$key] = text($_POST[$key] ?? '', $max);
    if (!$post) render('admin/enquiry-new', [...$vars, 'form' => $form]);
    if ($form['name'] === '' || !mobile($form['mobile'])) render('admin/enquiry-new', [...$vars, 'form' => $form, 'error' => 'Naam aur 10 digit ka mobile number zaroori hai.'], 422);
    redirect('/admin/enquiries/' . createEnquiry([...$form, 'mobile' => mobile($form['mobile'])])['id'] . '?ok=added', 303);
}
function enquiry(array $e, bool $post): never
{
    if (!$post) render('admin/enquiry', ['title' => "EQ-{$e['id']}", 'nav' => 'enquiries', 'e' => $e, 'notes' => all('SELECT * FROM enquiry_notes WHERE enquiry_id = ? ORDER BY id DESC', $e['id'])]);
    transaction(function () use ($e) {
        update('enquiries', $e['id'], ['status' => oneOf($_POST['status'] ?? '', ENQUIRY_STATUS, $e['status']), 'visit_date' => day($_POST['visit_date'] ?? ''),
            'follow_up' => day($_POST['follow_up'] ?? ''), 'value' => amount($_POST['value'] ?? '') ?: null]);
        $note = text($_POST['note'] ?? '', 1000);
        if ($note !== '') insert('enquiry_notes', ['enquiry_id' => $e['id'], 'body' => $note, 'created_at' => now()]);
    });
    redirect("/admin/enquiries/{$e['id']}?ok=saved", 303);
}

// ---------- Projects ----------
function project(?array $project, bool $post): never
{
    $blank = ['name' => '', 'type' => 'residential', 'location' => '', 'floors' => '', 'built_up' => '', 'package' => '', 'duration' => '', 'status' => 'ongoing', 'completed_on' => '',
        'description' => '', 'timeline' => '', 'photos' => [], 'show_home' => 0, 'sort' => 0];
    $form = fn (array $p, string $error = '') => render('admin/project', ['title' => isset($p['id']) ? $p['name'] : 'Naya project', 'nav' => 'projects', 'p' => $p, 'error' => $error,
        'packages' => array_column(all('SELECT name FROM packages ORDER BY sort, id'), 'name')], $error ? 422 : 200);
    if (!$post) $form($project ?? $blank);
    $p = ['type' => oneOf($_POST['type'] ?? '', TYPES, 'residential'), 'status' => oneOf($_POST['status'] ?? '', PROJECT_STATUS, 'ongoing'),
        'photos' => photoList($_POST['photos'] ?? []), 'show_home' => ($_POST['show_home'] ?? '') === '1' ? 1 : 0, 'sort' => sortValue($_POST['sort'] ?? '')];
    foreach (['name' => 100, 'location' => 120, 'floors' => 30, 'built_up' => 60, 'package' => 60, 'duration' => 60, 'completed_on' => 40, 'description' => 3000, 'timeline' => 2000] as $key => $max) {
        $p[$key] = text($_POST[$key] ?? '', $max);
    }
    if ($p['name'] === '') $form($project ? [...$p, 'id' => $project['id'], 'slug' => $project['slug']] : $p, 'Project ka naam likhein.');
    if (!$project) redirect('/admin/projects/' . insert('projects', [...dbRow($p), 'slug' => uniqueSlug('projects', $p['name'])]) . '?ok=added', 303);
    update('projects', $project['id'], [...dbRow($p), 'slug' => $p['name'] === $project['name'] ? $project['slug'] : uniqueSlug('projects', $p['name'], $project['id'])]);
    redirect("/admin/projects/{$project['id']}?ok=saved", 303);
}

// ---------- Services ----------
function service(?array $service, bool $post): never
{
    $blank = ['title' => '', 'short' => '', 'description' => '', 'includes' => '', 'icon' => 'house', 'image' => '', 'banner' => '', 'photos' => [], 'show_packages' => 0, 'active' => 1, 'sort' => 0];
    $form = fn (array $s, string $error = '') => render('admin/service', ['title' => isset($s['id']) ? $s['title'] : 'Nayi service', 'nav' => 'services', 's' => $s, 'error' => $error], $error ? 422 : 200);
    if (!$post) $form($service ?? $blank);
    $s = [
        'title' => text($_POST['title'] ?? '', 80), 'short' => text($_POST['short'] ?? '', 200), 'description' => text($_POST['description'] ?? '', 3000), 'includes' => text($_POST['includes'] ?? '', 2000),
        'icon' => in_array($_POST['icon'] ?? '', SERVICE_ICONS, true) ? $_POST['icon'] : 'house', 'image' => photo($_POST['image'] ?? ''), 'banner' => photo($_POST['banner'] ?? ''),
        'photos' => photoList($_POST['photos'] ?? [], 8), 'show_packages' => ($_POST['show_packages'] ?? '') === '1' ? 1 : 0, 'active' => ($_POST['active'] ?? '') === '1' ? 1 : 0, 'sort' => sortValue($_POST['sort'] ?? ''),
    ];
    $error = $s['title'] === '' ? 'Service ka naam likhein.' : ($s['image'] === '' ? 'Ek card photo chunein.' : '');
    if ($error) $form($service ? [...$s, 'id' => $service['id'], 'slug' => $service['slug']] : $s, $error);
    if (!$service) redirect('/admin/services/' . insert('services', [...dbRow($s), 'slug' => uniqueSlug('services', $s['title'])]) . '?ok=added', 303);
    // The address of an existing service page never changes, so shared links keep working.
    update('services', $service['id'], dbRow($s));
    redirect("/admin/services/{$service['id']}?ok=saved", 303);
}

// ---------- Rates ----------
function rates(bool $post): never
{
    $page = fn (string $error = '') => render('admin/rates', ['title' => 'Cost rates', 'nav' => 'rates', 'packages' => all('SELECT * FROM packages ORDER BY sort, id'), 'calc' => getSetting('calculator'), 'error' => $error], $error ? 422 : 200);
    if (!$post) $page();
    $rows = array_map(fn ($p) => ['id' => (int) text($p['id'] ?? ''), 'name' => text($p['name'] ?? '', 40), 'rate' => amount($p['rate'] ?? ''), 'features' => text($p['features'] ?? '', 1500)],
        array_values(array_filter(toList($_POST['packages'] ?? []), 'is_array')));
    foreach ($rows as $p) if (($p['name'] !== '' && !$p['rate']) || ($p['id'] && $p['name'] === '')) $page('Har package ka naam aur rate zaroori hai. Kuch save nahi hua.');
    $fromDashboard = ($_POST['from'] ?? '') === 'dashboard';
    transaction(function () use ($rows, $fromDashboard) {
        foreach ($rows as $i => ['id' => $id, 'name' => $name, 'rate' => $rate, 'features' => $features]) {
            if ($fromDashboard) { update('packages', $id, ['rate' => $rate]); continue; }
            $row = ['name' => $name, 'rate' => $rate, 'features' => $features, 'popular' => ($_POST['popular'] ?? '') === (string) $i ? 1 : 0, 'sort' => $i];
            if ($id) update('packages', $id, $row);
            elseif ($name !== '') insert('packages', $row);
        }
        if (!$fromDashboard) setSetting('calculator', ['basementRate' => amount($_POST['basementRate'] ?? ''), 'liftCost' => amount($_POST['liftCost'] ?? ''), 'rateNote' => text($_POST['rateNote'] ?? '', 300)]);
    });
    redirect(($fromDashboard ? '/admin' : '/admin/rates') . '?ok=saved', 303);
}

// ---------- Pages & banners ----------
/** Copies text from the form into the stored structure, so unknown keys can never be saved. */
function mergeContent(mixed $current, mixed $input, string|int $key = ''): mixed
{
    if (is_array($current)) {
        $next = [];
        foreach ($current as $k => $item) $next[$k] = mergeContent($item, is_array($input) ? $input[$k] ?? null : null, is_int($k) ? $key : $k);
        return $next;
    }
    if ($key === 'image' || $key === 'photo') return photo($input);
    if ($key === 'icon') return in_array($input, SERVICE_ICONS, true) ? $input : '';
    return is_string($input) ? text($input, 1500) : $current;
}
function pagesForm(bool $post): never
{
    $current = getSetting('content');
    if (!$post) render('admin/pages', ['title' => 'Pages & banners', 'nav' => 'pages', 'c' => $current]);
    $input = $_POST['c'] ?? null;
    if (!is_array($input)) redirect('/admin/pages', 303);
    $next = mergeContent([...$current, 'team' => [], 'why' => [...$current['why'], 'photos' => []]], $input);
    $next['why']['photos'] = photoList($input['why']['photos'] ?? [], 4);
    foreach (array_slice(array_filter(toList($input['team'] ?? []), fn ($t) => is_array($t) && text($t['name'] ?? '') !== ''), 0, 12) as $t) {
        $next['team'][] = ['name' => text($t['name'], 60), 'role' => text($t['role'] ?? '', 100), 'icon' => in_array($t['icon'] ?? '', SERVICE_ICONS, true) ? $t['icon'] : '', 'photo' => photo($t['photo'] ?? '')];
    }
    if (!$next['hero']['image']) $next['hero']['image'] = $current['hero']['image'];
    if (!$next['about']['image']) $next['about']['image'] = $current['about']['image'];
    setSetting('content', $next);
    redirect('/admin/pages?ok=saved', 303);
}

// ---------- Settings ----------
function settingsPage(array $extra = []): never
{
    render('admin/settings', ['title' => 'Settings', 'nav' => 'settings', 'site' => getSetting('site'), 'alerts' => alertsEnabled(), ...$extra], isset($extra['error']) ? 422 : 200);
}
function saveSettings(): never
{
    $next = getSetting('company');
    foreach ($next as $key => $_) $next[$key] = text($_POST[$key] ?? '', 300);
    $phone = mobile($next['phone']);
    $whatsapp = mobile($next['whatsapp']);
    if ($next['name'] === '' || !$phone || !$whatsapp || !preg_match('/^\S+@\S+\.\S+$/', $next['email'])) {
        settingsPage(['company' => $next, 'error' => 'Company naam, sahi phone, WhatsApp number aur email zaroori hai. Kuch save nahi hua.']);
    }
    setSetting('company', [...$next, 'phone' => substr($phone, 0, 5) . '-' . substr($phone, 5), 'whatsapp' => "91$whatsapp"]);
    setSetting('site', ['indexable' => ($_POST['indexable'] ?? '') === '1']);
    redirect('/admin/settings?ok=saved', 303);
}
function changePassword(array $session): never
{
    $user = one('SELECT * FROM users WHERE id = ?', $session['userId']);
    $next = (string) ($_POST['password'] ?? '');
    if (!password_verify((string) ($_POST['current'] ?? ''), $user['password'])) settingsPage(['error' => 'Purana password galat hai.']);
    if (strlen($next) < 8 || strlen($next) > 72) settingsPage(['error' => 'Naya password 8 se 72 akshar ka rakhein.']);
    if ($next !== ($_POST['confirm'] ?? '')) settingsPage(['error' => 'Dono naye password same nahi hain.']);
    update('users', $user['id'], ['password' => password_hash($next, PASSWORD_DEFAULT)]);
    run('DELETE FROM sessions WHERE user_id = ? AND token <> ?', $user['id'], $session['token']);
    redirect('/admin/settings?ok=password', 303);
}

// ---------- Routes ----------
[$section, $id, $action] = array_pad(explode('/', $at), 3, '');
if ($post && $action === 'delete' && ctype_digit($id)) {
    switch ($section) {
        case 'enquiries': case 'projects': case 'services':
            run("DELETE FROM $section WHERE id = ?", (int) $id);
            redirect("/admin/$section?ok=deleted", 303);
        case 'packages':
            // The calculator needs at least one package.
            if (one('SELECT COUNT(*) n FROM packages')['n'] > 1) run('DELETE FROM packages WHERE id = ?', (int) $id);
            redirect('/admin/rates?ok=deleted', 303);
        case 'media':
            $item = one('SELECT * FROM media WHERE id = ?', (int) $id);
            // A photo that is in use stays, otherwise the public page would show a broken image.
            if ($item && !imageUsedIn($item['url'])) removeImage($item);
            redirect('/admin/gallery?ok=deleted', 303);
    }
}
if ($action === '' && ctype_digit($id)) {
    if ($section === 'enquiries') enquiry(found('enquiries', $id), $post);
    if ($section === 'projects') project(found('projects', $id), $post);
    if ($section === 'services') service(found('services', $id), $post);
}
switch ($at) {
    case 'enquiries/new': enquiryNew($post);
    case 'projects/new': project(null, $post);
    case 'services/new': service(null, $post);
    case 'rates': rates($post);
    case 'pages': pagesForm($post);
}
if ($post) {
    switch ($at) {
        case 'logout': logout(); redirect('/admin/login', 303);
        case 'settings': saveSettings();
        case 'password': changePassword($session);
        case 'media':
            $file = $_FILES['photo'] ?? null;
            if (!$file || is_array($file['error'])) json(400, ['error' => 'Photo nahi mili.']);
            if (in_array($file['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true) || $file['size'] > 15 * 1024 * 1024) json(400, ['error' => 'Photo 15 MB se chhoti honi chahiye.']);
            if ($file['error'] !== UPLOAD_ERR_OK) json(400, ['error' => 'Upload nahi hua.']);
            json(200, storeImage($file['tmp_name']));
    }
} else {
    switch ($at) {
        case '': dashboard();
        case 'enquiries': enquiryList();
        case 'enquiries.csv': enquiryCsv();
        case 'projects': render('admin/projects', ['title' => 'Projects', 'nav' => 'projects', 'projects' => array_map('withPhotos', all('SELECT * FROM projects ORDER BY sort, id DESC'))]);
        case 'services': render('admin/services', ['title' => 'Services', 'nav' => 'services', 'services' => all('SELECT * FROM services ORDER BY sort, id')]);
        case 'media.json': json(200, all('SELECT * FROM media ORDER BY id DESC'));
        case 'gallery': render('admin/gallery', ['title' => 'Gallery', 'nav' => 'gallery', 'media' => array_map(fn ($m) => [...$m, 'used' => imageUsedIn($m['url'])], all('SELECT * FROM media ORDER BY id DESC'))]);
        case 'settings': settingsPage();
    }
}
redirect('/admin');
