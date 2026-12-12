<?php

/**
 * Pulls the issues Codacy has found in this repository into CSV and JSON files.
 *
 * The repository is public, so Codacy's v3 API answers without a token. If it is ever made private,
 * set CODACY_TOKEN in the environment and it is sent as the `api-token` header.
 *
 * Usage:
 *   php codacy-issues.php                         # everything except the line-length rule
 *   php codacy-issues.php --all                   # everything, line length included
 *   php codacy-issues.php --category=Security     # Security, ErrorProne, CodeStyle, BestPractice, ...
 *   php codacy-issues.php --level=Error           # Error, Warning, Info
 *   php codacy-issues.php --tool=Opengrep         # ESLint, Opengrep, PHP_CodeSniffer, Hadolint, ShellCheck, "PHP Mess Detector"
 *   php codacy-issues.php --pattern=PHPCS_Generic_Files_LineLength
 *   php codacy-issues.php --file=m.php            # one file path
 *   php codacy-issues.php --out=some/folder       # default: runtime/codacy (git-ignored)
 *
 * Writes <out>/codacy-issues.csv and <out>/codacy-issues.json and prints a count per pattern.
 * Keep the output out of the repository: it lists real file paths and messages.
 */

declare(strict_types=1);

const CODACY_API = 'https://app.codacy.com/api/v3/analysis/organizations/gh/rossaddison/repositories/invoice/issues/search';
const PAGE_SIZE = 1000;
const LINE_LENGTH_PATTERN = 'PHPCS_Generic_Files_LineLength';

$options = getopt('', ['all', 'category:', 'level:', 'tool:', 'pattern:', 'file:', 'out:']) ?: [];
$all = array_key_exists('all', $options) || isset($options['pattern']);
$out = is_string($options['out'] ?? null) ? $options['out'] : __DIR__ . '/runtime/codacy';

// Category, level and pattern are filtered by Codacy through the request body. The API cannot exclude a pattern and
// ignored a file filter when tried, so the line-length rule, the tool and the file are filtered here.
$body = [];
foreach (['category' => 'categories', 'level' => 'levels', 'pattern' => 'patternIds'] as $option => $field) {
    if (is_string($options[$option] ?? null)) {
        $body[$field] = [$options[$option]];
    }
}
$fileFilter = is_string($options['file'] ?? null) ? $options['file'] : null;
$toolFilter = is_string($options['tool'] ?? null) ? strtolower($options['tool']) : null;

$headers = "Content-Type: application/json\r\n";
$token = getenv('CODACY_TOKEN');
if (is_string($token) && $token !== '') {
    $headers .= 'api-token: ' . $token . "\r\n";
}

$issues = [];
$cursor = null;
do {
    $url = CODACY_API . '?limit=' . PAGE_SIZE . ($cursor !== null ? '&cursor=' . urlencode($cursor) : '');
    $context = stream_context_create(['http' => [
        'method' => 'POST',
        'header' => $headers,
        'content' => $body === [] ? '{}' : json_encode($body, JSON_THROW_ON_ERROR),
        'ignore_errors' => true,
    ]]);
    $json = file_get_contents($url, false, $context);
    if ($json === false) {
        fwrite(STDERR, "Could not reach Codacy.\n");
        exit(1);
    }
    /** @var array{data?: list<array<string, mixed>>, pagination?: array{cursor?: string}, message?: string} $page */
    $page = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
    if (!isset($page['data'])) {
        fwrite(STDERR, 'Codacy said: ' . ($page['message'] ?? $json) . "\n");
        exit(1);
    }
    foreach ($page['data'] as $issue) {
        $pattern = (string) ($issue['patternInfo']['id'] ?? '');
        $tool = strtolower((string) ($issue['toolInfo']['name'] ?? ''));
        if (!$all && $pattern === LINE_LENGTH_PATTERN) {
            continue;
        }
        if ($toolFilter !== null && $tool !== $toolFilter) {
            continue;
        }
        if ($fileFilter !== null && (string) ($issue['filePath'] ?? '') !== $fileFilter) {
            continue;
        }
        $issues[] = $issue;
    }
    $cursor = $page['pagination']['cursor'] ?? null;
} while ($cursor !== null);

if (!is_dir($out) && !mkdir($out, 0777, true) && !is_dir($out)) {
    fwrite(STDERR, "Cannot create $out\n");
    exit(1);
}
file_put_contents($out . '/codacy-issues.json', json_encode($issues, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
$csv = fopen($out . '/codacy-issues.csv', 'wb');
if ($csv === false) {
    fwrite(STDERR, "Cannot write to $out\n");
    exit(1);
}
fputcsv($csv, ['file', 'line', 'category', 'severity', 'tool', 'pattern', 'message'], ',', '"', '');
$perPattern = [];
foreach ($issues as $issue) {
    $info = $issue['patternInfo'] ?? [];
    fputcsv($csv, [
        $issue['filePath'] ?? '',
        $issue['lineNumber'] ?? '',
        $info['category'] ?? '',
        $info['severityLevel'] ?? '',
        $issue['toolInfo']['name'] ?? '',
        $info['id'] ?? '',
        $issue['message'] ?? '',
    ], ',', '"', '');
    $key = ($info['category'] ?? '') . ' / ' . ($info['id'] ?? '');
    $perPattern[$key] = ($perPattern[$key] ?? 0) + 1;
}
fclose($csv);

arsort($perPattern);
echo count($issues) . " issue(s)" . ($all ? '' : ' (line-length rule left out; use --all to include it)') . "\n";
foreach (array_slice($perPattern, 0, 25, true) as $key => $count) {
    echo str_pad((string) $count, 7, ' ', STR_PAD_LEFT) . '  ' . $key . "\n";
}
echo "\nWritten to:\n  " . $out . "/codacy-issues.csv\n  " . $out . "/codacy-issues.json\n";
