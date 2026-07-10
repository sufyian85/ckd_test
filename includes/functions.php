<?php
/** Small shared helpers. Kept framework-free and dependency-free. */

function h(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

/**
 * Base path the app is served under, auto-detected by comparing the project
 * root to the web server's document root. This lets every internal link
 * work whether the app is deployed at the domain root (e.g. a dedicated
 * vhost) or in a subfolder (e.g. http://localhost/ckd_test on WAMP/XAMPP).
 * Can be overridden with app.base_url in config.php if auto-detection ever
 * gets it wrong for an unusual server setup.
 */
function base_url(): string
{
    static $base = null;
    if ($base === null) {
        $configured = ckd_config()['app']['base_url'] ?? '';
        if ($configured !== '') {
            $base = rtrim($configured, '/');
        } else {
            $projectRoot = realpath(__DIR__ . '/..');
            $docRoot = $_SERVER['DOCUMENT_ROOT'] ?? '';
            $projectRoot = $projectRoot ? str_replace('\\', '/', $projectRoot) : '';
            $docRoot = $docRoot ? str_replace('\\', '/', realpath($docRoot) ?: $docRoot) : '';
            $base = '';
            if ($projectRoot && $docRoot && stripos($projectRoot, $docRoot) === 0) {
                $base = rtrim(substr($projectRoot, strlen($docRoot)), '/');
            }
        }
    }
    return $base;
}

/** Prefixes an app-relative path (starting with "/") with the detected base path. */
function u(string $path): string
{
    return base_url() . $path;
}

function flash_set(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function flash_all(): array
{
    $flashes = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $flashes;
}

function redirect(string $path): void
{
    header('Location: ' . $path);
    exit;
}

function post(string $key, $default = null)
{
    return isset($_POST[$key]) ? trim((string) $_POST[$key]) : $default;
}

function get(string $key, $default = null)
{
    return isset($_GET[$key]) ? trim((string) $_GET[$key]) : $default;
}

function verify_csrf(): void
{
    $token = $_POST['csrf_token'] ?? '';
    if (!hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
        http_response_code(400);
        exit('Invalid or expired form submission. Please go back and try again.');
    }
}

function csrf_field(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return '<input type="hidden" name="csrf_token" value="' . h($_SESSION['csrf_token']) . '">';
}

/** Human labels for symptom_type / lab_type enums, shared across pages. */
function symptom_labels(): array
{
    return [
        'swelling'               => 'Swelling (legs, ankles, feet, hands, face)',
        'fatigue'                => 'Fatigue / low energy',
        'nausea'                 => 'Nausea, vomiting, or loss of appetite',
        'itching'                => 'Persistent itching',
        'shortness_of_breath'    => 'Shortness of breath',
        'urination_changes'      => 'Changes in urination (foamy, dark, less often)',
        'muscle_cramps'          => 'Muscle cramps',
        'poor_appetite'          => 'Poor appetite',
        'trouble_concentrating'  => 'Trouble concentrating / "brain fog"',
        'sleep_problems'         => 'Sleep problems',
        'other'                  => 'Other',
    ];
}

function lab_labels(): array
{
    return [
        'egfr'       => ['label' => 'eGFR', 'unit' => 'mL/min/1.73m²', 'ref' => 'Your care team\'s target; lower values indicate reduced kidney function'],
        'creatinine' => ['label' => 'Creatinine', 'unit' => 'mg/dL', 'ref' => 'Typical adult range ~0.6–1.3 mg/dL (lab-dependent)'],
        'acr'        => ['label' => 'Urine ACR (albumin/creatinine)', 'unit' => 'mg/g', 'ref' => '<30 normal, 30–300 moderately increased, >300 severely increased'],
        'potassium'  => ['label' => 'Potassium', 'unit' => 'mmol/L', 'ref' => 'Typical range ~3.5–5.0 mmol/L'],
        'phosphorus' => ['label' => 'Phosphorus', 'unit' => 'mg/dL', 'ref' => 'Typical range ~2.5–4.5 mg/dL'],
        'hemoglobin' => ['label' => 'Hemoglobin', 'unit' => 'g/dL', 'ref' => 'Typical range varies by sex; low values suggest anemia'],
        'albumin'    => ['label' => 'Albumin', 'unit' => 'g/dL', 'ref' => 'Typical range ~3.5–5.0 g/dL'],
    ];
}

function ckd_stage_table(): array
{
    return [
        ['stage' => '1',  'desc' => 'Normal or high kidney function, with signs of kidney damage', 'egfr' => '≥ 90'],
        ['stage' => '2',  'desc' => 'Mildly decreased kidney function', 'egfr' => '60–89'],
        ['stage' => '3a', 'desc' => 'Mildly to moderately decreased', 'egfr' => '45–59'],
        ['stage' => '3b', 'desc' => 'Moderately to severely decreased', 'egfr' => '30–44'],
        ['stage' => '4',  'desc' => 'Severely decreased kidney function', 'egfr' => '15–29'],
        ['stage' => '5',  'desc' => 'Kidney failure', 'egfr' => '< 15 (or on dialysis)'],
    ];
}
