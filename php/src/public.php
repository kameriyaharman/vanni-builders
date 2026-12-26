<?php
// Website pages. $method and $route come from app.php.
if ($method === 'GET' && str_starts_with($_SERVER['HTTP_HOST'] ?? '', 'admin.')) redirect('/admin');

$company = getSetting('company');
$base = cfg('siteUrl') ?: (isHttps() ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost');
$shared = [
    'base' => $base, 'path' => $path, 'canonical' => $base . $route, 'company' => $company, 'content' => getSetting('content'), 'calcSettings' => getSetting('calculator'),
    'services' => array_map('withPhotos', all('SELECT * FROM services WHERE active = 1 ORDER BY sort, id')),
    'indexable' => getSetting('site')['indexable'],
    'waHello' => wa($company['whatsapp'], "Namaste {$company['name']}, mujhe construction ke baare me baat karni hai."),
    'description' => $company['metaDescription'], 'bar' => null,
];

function allPackages(): array { return all('SELECT * FROM packages ORDER BY sort, id'); }
function calcVars(array $input): array
{
    $packages = allPackages();
    $calc = $packages ? calcParse($input, $packages) : null;
    return ['packages' => $packages, 'calc' => $calc, 'result' => $calc ? calcEstimate($calc, getSetting('calculator')) : null];
}
const CONTACT = ['title' => 'Contact — Free site visit', 'bar' => 'Contact', 'nav' => 'contact'];

function submitContact(array $shared): never
{
    if (tooMany('contact')) {
        render('public/message', ['title' => 'Thodi der baad try karein', 'nav' => 'contact', 'heading' => 'Bahut saari requests aa gayi hain',
            'message' => 'Kripya 15 minute baad dobara try karein, ya seedha call / WhatsApp karein.'], 429);
    }
    countHit('contact');
    // Hidden field that only bots fill in.
    if (!empty($_POST['website'])) redirect('/contact/thanks', 303);

    $form = [];
    foreach (['name' => 80, 'mobile' => 20, 'service' => 80, 'location' => 120, 'size' => 40, 'start_time' => 40, 'message' => 1500] as $key => $max) $form[$key] = text($_POST[$key] ?? '', $max);
    $errors = [];
    if (mb_strlen($form['name']) < 2) $errors['name'] = 'Apna naam likhein.';
    if (!mobile($form['mobile'])) $errors['mobile'] = '10 digit ka sahi mobile number likhein.';

    $calcVars = calcVars($_POST);
    $fromCalc = ($_POST['from_calc'] ?? '') === '1' && $calcVars['calc'];
    if ($errors) render('public/contact', [...CONTACT, ...$calcVars, 'fromCalc' => $fromCalc, 'errors' => $errors, 'form' => $form], 422);

    if (!in_array($form['service'], array_column($shared['services'], 'title'), true)) $form['service'] = '';
    if (!in_array($form['start_time'], START_TIMES, true)) $form['start_time'] = '';
    $data = [...$form, 'mobile' => mobile($form['mobile']), 'source' => 'form'];
    if ($fromCalc) $data = [...$data, 'source' => 'calculator', 'estimate' => (int) $calcVars['result']['total'], 'calc' => calcSummary($calcVars['calc'], $calcVars['result'])];
    $enquiry = createEnquiry($data);
    alertLater($enquiry, $shared['company']['whatsapp']);

    $lines = array_filter([
        "Namaste, maine website par site visit book ki hai (EQ-{$enquiry['id']}).", "Naam: {$enquiry['name']}", "Mobile: {$enquiry['mobile']}",
        $enquiry['service'] ? "Service: {$enquiry['service']}" : '', $enquiry['location'] ? "Location: {$enquiry['location']}" : '', $enquiry['size'] ? "Plot: {$enquiry['size']}" : '',
        $enquiry['calc'] ? "Calculator: {$enquiry['calc']} = " . inr($enquiry['estimate']) : '', $enquiry['start_time'] ? "Start: {$enquiry['start_time']}" : '',
        $enquiry['message'] ? "Message: {$enquiry['message']}" : '',
    ]);
    render('public/thanks', ['title' => 'Dhanyavaad', 'bar' => 'Contact', 'nav' => 'contact', 'enquiry' => $enquiry, 'waLink' => wa($shared['company']['whatsapp'], implode("\n", $lines))]);
}

if ($method === 'POST' && $route === '/contact') submitContact($shared);
if ($method === 'GET') {
    switch ($route) {
        case '/':
            render('public/home', ['title' => "{$company['name']} | Construction company, Hisar", 'nav' => 'home',
                'projects' => array_map('withPhotos', all('SELECT * FROM projects WHERE show_home = 1 ORDER BY sort, id DESC LIMIT 6'))]);
        case '/about': render('public/about', ['title' => 'About us', 'nav' => 'about']);
        case '/services': render('public/services', ['title' => 'Services', 'nav' => 'services']);
        case '/projects':
            $all = array_map('withPhotos', all('SELECT * FROM projects ORDER BY sort, id DESC'));
            $filters = ['all' => 'All', ...TYPES, 'ongoing' => 'Ongoing', 'completed' => 'Completed'];
            $filter = is_string($_GET['filter'] ?? null) && isset($filters[$_GET['filter']]) ? $_GET['filter'] : 'all';
            // Architectural is offered only once such a project exists.
            if (!in_array('architectural', array_column($all, 'type'), true)) unset($filters['architectural']);
            render('public/projects', ['title' => 'Our Projects', 'bar' => 'Projects', 'nav' => 'projects', 'filter' => $filter, 'filters' => $filters,
                'projects' => array_filter($all, fn ($p) => $filter === 'all' || $p['type'] === $filter || $p['status'] === $filter)]);
        case '/cost-calculator': render('public/calculator', ['title' => 'Construction cost calculator', 'bar' => 'Cost calculator', 'nav' => 'calculator', ...calcVars($_GET)]);
        case '/contact':
            $calcVars = calcVars($_GET);
            $fromCalc = $calcVars['calc'] && !empty($_GET['package']) && !empty($_GET['area']);
            $form = ['service' => '', 'size' => $fromCalc ? "{$calcVars['calc']['plot']} sq ft" : ''];
            foreach ($shared['services'] as $s) if ($s['slug'] === ($_GET['service'] ?? null)) $form['service'] = $s['title'];
            render('public/contact', [...CONTACT, ...$calcVars, 'fromCalc' => $fromCalc, 'errors' => [], 'form' => $form]);
        case '/contact/thanks': redirect('/contact');
        case '/robots.txt':
            plain(200, $shared['indexable'] ? "User-agent: *\nDisallow: /admin\n\nSitemap: $base/sitemap.xml\n" : "User-agent: *\nDisallow: /\n");
        case '/sitemap.xml':
            $paths = ['/', '/about', '/services', ...array_map(fn ($s) => "/services/{$s['slug']}", $shared['services']), '/projects',
                ...array_map(fn ($p) => "/projects/{$p['slug']}", all('SELECT slug FROM projects ORDER BY sort, id DESC')), '/cost-calculator', '/contact'];
            header('Content-Type: application/xml; charset=utf-8');
            exit('<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'
                . implode('', array_map(fn ($p) => '<url><loc>' . e($base . $p) . '</loc></url>', $paths)) . '</urlset>');
    }
    if (preg_match('#^/services/([^/]+)$#', $route, $m)) {
        foreach ($shared['services'] as $service) if ($service['slug'] === $m[1]) {
            render('public/service', ['title' => "{$service['title']} in Hisar", 'bar' => $service['title'], 'nav' => 'services', 'description' => $service['short'],
                'service' => $service, 'packages' => $service['show_packages'] ? allPackages() : []]);
        }
    }
    if (preg_match('#^/projects/([^/]+)$#', $route, $m) && $project = withPhotos(one('SELECT * FROM projects WHERE slug = ?', $m[1]))) {
        render('public/project', ['title' => $project['name'], 'nav' => 'projects', 'description' => "{$project['name']} — " . projectMeta($project), 'project' => $project,
            'others' => array_map('withPhotos', all('SELECT * FROM projects WHERE id <> ? ORDER BY type = ? DESC, sort, id DESC LIMIT 3', $project['id'], $project['type']))]);
    }
}
render('public/message', ['title' => 'Page nahi mila', 'nav' => '', 'heading' => 'Ye page nahi mila',
    'message' => 'Link purana ho sakta hai. Home page par jaayein ya humse seedha baat karein.'], 404);
