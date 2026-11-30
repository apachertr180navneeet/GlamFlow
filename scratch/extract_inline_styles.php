<?php

$viewsRoot = 'resources/views/admin';
$adminCss = 'public/assets/admin/css/admin-pages.css';

$skipFiles = [
    str_replace(['/', '\\'], DIRECTORY_SEPARATOR, "$viewsRoot/email/forgot-password.blade.php"),
    str_replace(['/', '\\'], DIRECTORY_SEPARATOR, "$viewsRoot/email/verify-user.blade.php"),
    str_replace(['/', '\\'], DIRECTORY_SEPARATOR, "$viewsRoot/payrolls/payslip.blade.php"),
    str_replace(['/', '\\'], DIRECTORY_SEPARATOR, "$viewsRoot/reports/exports/sales-pdf.blade.php"),
    str_replace(['/', '\\'], DIRECTORY_SEPARATOR, "$viewsRoot/reports/exports/store-ledger-pdf.blade.php"),
];

$cssMap = [];

function normalizeCss(string $s): string {
    $parts = array_filter(array_map('trim', explode(';', trim($s))), fn($p) => $p !== '');
    return $parts ? implode('; ', $parts) . ';' : '';
}

function getClassForCss(string $cssText, array &$cssMap): string {
    $norm = normalizeCss($cssText);
    if ($norm === '') return '';
    if ($norm === 'display: none;') {
        $cssMap[$norm] = 'gf-hidden';
        return 'gf-hidden';
    }
    if (!isset($cssMap[$norm])) {
        $cssMap[$norm] = 'gf-s-' . substr(sha1($norm), 0, 6);
    }
    return $cssMap[$norm];
}

function addClassToTag(string $tagText, string $extraClass): string {
    if ($extraClass === '') return $tagText;
    if (preg_match('/(\bclass\s*=\s*")([^"]*)(")/', $tagText, $m, PREG_OFFSET_CAPTURE)) {
        $existing = trim($m[2][0]);
        $newCls = $existing !== '' ? "$existing $extraClass" : $extraClass;
        return substr($tagText, 0, $m[2][1]) . $newCls . substr($tagText, $m[2][1] + strlen($m[2][0]));
    }
    if (preg_match('/^<\s*[a-zA-Z0-9:-]+/', $tagText, $mTag)) {
        $idx = strlen($mTag[0]);
        return substr($tagText, 0, $idx) . ' class="' . $extraClass . '"' . substr($tagText, $idx);
    }
    return $tagText;
}

function processTag(string $tagText, array &$cssMap): string {
    if (!preg_match('/\s*\bstyle\s*=\s*"([^"]*)"/', $tagText, $mStyle, PREG_OFFSET_CAPTURE)) {
        return $tagText;
    }

    $rawStyle = $mStyle[1][0];
    $start = $mStyle[0][1];
    $len = strlen($mStyle[0][0]);
    $cleaned = substr($tagText, 0, $start) . substr($tagText, $start + $len);

    if (str_contains($rawStyle, '{{')) {
        if (preg_match("/^\s*display:\s*\{\{\s*(.+?)\s*\?\s*'inline-block'\s*:\s*'none'\s*\}\}\s*;?\s*$/", $rawStyle, $mDisp)) {
            $cond = $mDisp[1];
            $cssMap['display: none;'] = 'gf-hidden';
            $extra = "{{ ($cond) ? '' : 'gf-hidden' }}";
            return addClassToTag($cleaned, $extra);
        }
        if (str_contains($rawStyle, 'pay laundry orders')) {
            $staticPart = trim(preg_replace('/\{\{[^}]+\}\}/', '', $rawStyle));
            $classes = [];
            if ($staticPart !== '') {
                $classes[] = getClassForCss($staticPart, $cssMap);
            }
            $classes[] = "{{ !auth()->user()->can('pay laundry orders') ? 'ps-4' : '' }}";
            return addClassToTag($cleaned, implode(' ', $classes));
        }
        if (str_contains($rawStyle, 'attendance_percentage')) {
            $extra = 'gf-w-{{ (int)(round(($staff->attendance_percentage ?? 0) / 5) * 5) }}';
            return addClassToTag($cleaned, $extra);
        }
        echo "UNHANDLED DYNAMIC STYLE: $rawStyle\n";
        return $tagText;
    }

    $cls = getClassForCss($rawStyle, $cssMap);
    return addClassToTag($cleaned, $cls);
}

$it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($viewsRoot));
$modifiedCount = 0;

foreach ($it as $file) {
    if (!$file->isFile() || !str_ends_with($file->getFilename(), '.blade.php')) continue;
    $path = str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $file->getPathname());
    if (in_array($path, $skipFiles, true)) continue;

    $content = file_get_contents($path);
    if (!str_contains($content, 'style="')) continue;

    $newContent = preg_replace_callback(
        '/<[a-zA-Z][a-zA-Z0-9:-]*(?:\s+(?:[^>"\']|"[^"]*"|\'[^\']*\')*)?>/s',
        function ($m) use (&$cssMap) {
            if (!str_contains($m[0], 'style="')) return $m[0];
            return processTag($m[0], $cssMap);
        },
        $content
    );

    if ($newContent !== null && $newContent !== $content) {
        file_put_contents($path, $newContent);
        $modifiedCount++;
    }
}

$out = "\n/* Extracted Utility Classes */\n";
$out .= ".gf-hidden { display: none; }\n";
for ($i = 0; $i <= 100; $i += 5) {
    $out .= ".gf-w-{$i} { width: {$i}%; }\n";
}
asort($cssMap);
foreach ($cssMap as $norm => $cls) {
    if ($cls === 'gf-hidden') continue;
    $out .= ".{$cls} { {$norm} }\n";
}

file_put_contents($adminCss, $out, FILE_APPEND);
echo "Modified $modifiedCount files, generated " . count($cssMap) . " CSS rules.\n";
