<?php
namespace App\Core;

/**
 * One definition drives both the admin form and the clean-up of submitted data.
 * Field: [name, label, type, options/sub-fields, help]
 * Types: text textarea lines html number check select image url datetime password repeater heading
 */
final class Fields
{
    public static function render(array $fields, array $values, string $prefix = ''): string
    {
        $out = '';
        foreach ($fields as $f) {
            [$name, $label, $type] = $f;
            $opt = $f[3] ?? null;
            $help = isset($f[4]) ? '<div class="form-text">' . e($f[4]) . '</div>' : '';
            $n = $prefix === '' ? $name : $prefix . '[' . $name . ']';
            $v = $values[$name] ?? '';
            $id = 'f_' . trim(preg_replace('/\W+/', '_', $n), '_');
            $lab = '<label class="form-label fw-semibold" for="' . $id . '">' . e($label) . '</label>';
            $attr = 'class="form-control" id="' . $id . '" name="' . e($n) . '"';
            $out .= match ($type) {
                'heading' => '<h5 class="mt-4 pt-3 border-top">' . e($label) . '</h5>',
                'code' => "<div class=\"mb-3\">$lab<textarea $attr rows=\"7\" spellcheck=\"false\" style=\"font-family:monospace;font-size:.85rem\">\n" . e($v) . "</textarea>$help</div>",
                'textarea', 'lines' => "<div class=\"mb-3\">$lab<textarea $attr rows=\"" . ($type === 'lines' ? 5 : 3) . "\">" . e($v) . "</textarea>" . ($type === 'lines' && !$help ? '<div class="form-text">One per line.</div>' : $help) . '</div>',
                'html' => "<div class=\"mb-3 html-field\">$lab<div class=\"btn-group btn-group-sm d-flex flex-wrap mb-1 toolbar\"></div><textarea $attr rows=\"14\">" . e($v) . "</textarea><div class=\"preview border rounded p-3 mt-2 d-none\"></div>$help</div>",
                'check' => '<div class="form-check form-switch mb-3"><input type="hidden" name="' . e($n) . '" value="0"><input class="form-check-input" type="checkbox" id="' . $id . '" name="' . e($n) . '" value="1"' . ($v ? ' checked' : '') . '><label class="form-check-label" for="' . $id . '">' . e($label) . '</label>' . $help . '</div>',
                'select' => "<div class=\"mb-3\">$lab<select class=\"form-select\" id=\"$id\" name=\"" . e($n) . '">' . implode('', array_map(fn($k, $t) => '<option value="' . e($k) . '"' . ((string)$k === (string)$v ? ' selected' : '') . '>' . e($t) . '</option>', array_keys($opt), $opt)) . "</select>$help</div>",
                'image' => "<div class=\"mb-3 image-field\">$lab<div class=\"input-group\"><input type=\"text\" $attr value=\"" . e($v) . '"><button type="button" class="btn btn-outline-secondary pick-media"><i class="bi bi-images"></i> Choose</button></div><img class="thumb mt-2" alt="" ' . ($v ? 'src="' . e(url($v)) . '"' : 'hidden') . ">$help</div>",
                'password' => "<div class=\"mb-3\">$lab<input type=\"password\" $attr autocomplete=\"new-password\">$help</div>",
                'repeater' => self::repeater($n, $label, $opt, is_array($v) ? $v : [], $help),
                default => "<div class=\"mb-3\">$lab<input type=\"" . ($type === 'number' ? 'number' : ($type === 'datetime' ? 'datetime-local' : ($type === 'color' ? 'color' : 'text'))) . "\" $attr value=\"" . e($type === 'datetime' && $v ? date('Y-m-d\TH:i', strtotime((string)$v)) : $v) . "\">$help</div>",
            };
        }
        return $out;
    }

    private static function repeater(string $name, string $label, array $sub, array $rows, string $help): string
    {
        $row = fn(string $i, array $vals) => '<div class="rep-row card mb-2"><div class="card-header d-flex align-items-center gap-1 py-1"><button type="button" class="btn btn-sm btn-link text-decoration-none me-auto rep-toggle">' . e((string)($vals['title'] ?? $vals['q'] ?? $vals['label'] ?? $vals['text'] ?? 'New item')) . '</button><button type="button" class="btn btn-sm btn-light rep-up" aria-label="Move up"><i class="bi bi-arrow-up"></i></button><button type="button" class="btn btn-sm btn-light rep-down" aria-label="Move down"><i class="bi bi-arrow-down"></i></button><button type="button" class="btn btn-sm btn-outline-danger rep-del" aria-label="Remove"><i class="bi bi-trash"></i></button></div><div class="card-body' . ($i === '__i__' ? '' : ' d-none') . '">' . self::render($sub, $vals, $name . '[' . $i . ']') . '</div></div>';
        $html = '';
        foreach (array_values($rows) as $i => $r) $html .= $row((string)$i, (array)$r);
        return '<div class="mb-4 repeater" data-next="' . count($rows) . '"><label class="form-label fw-semibold">' . e($label) . '</label>' . $help . '<input type="hidden" name="' . e($name) . '" value=""><div class="rep-rows">' . $html . '</div><template>' . $row('__i__', []) . '</template><button type="button" class="btn btn-sm btn-outline-primary rep-add"><i class="bi bi-plus-lg"></i> Add item</button></div>';
    }

    /** Keep only defined fields, typed and cleaned. */
    public static function clean(array $fields, array $input): array
    {
        $out = [];
        foreach ($fields as $f) {
            [$name, , $type] = $f;
            if ($type === 'heading') continue;
            $v = $input[$name] ?? '';
            if ($type === 'repeater') {
                $out[$name] = [];
                foreach (is_array($v) ? $v : [] as $row) if (is_array($row)) $out[$name][] = self::clean($f[3], $row);
                continue;
            }
            if ($type === 'code') { $out[$name] = is_string($v) ? str_replace("\r\n", "\n", $v) : ''; continue; }
            $v = is_scalar($v) ? trim((string)$v) : '';
            $out[$name] = match ($type) {
                'html' => Html::clean($v),
                'check' => $v === '1' ? 1 : 0,
                'number' => (int)$v,
                'select' => array_key_exists($v, $f[3]) ? $v : (string)array_key_first($f[3]),
                'image', 'url' => preg_match('#^\s*(javascript|data|vbscript):#i', $v) ? '' : $v,
                'color' => preg_match('/^#[0-9a-f]{6}$/i', $v) ? $v : '#f57c0f',
                'datetime' => $v === '' || !strtotime($v) ? null : date('Y-m-d H:i:s', strtotime($v)),
                default => $v,
            };
        }
        return $out;
    }

    public static function seo(): array
    {
        return [
            ['_seo', 'Search engine optimisation', 'heading'],
            ['meta_title', 'Meta title', 'text', null, 'Aim for up to 60 characters. Leave empty to use the title.'],
            ['meta_description', 'Meta description', 'textarea', null, 'Aim for 120–160 characters.'],
            ['meta_keywords', 'Keywords', 'text'],
            ['og_image', 'Social share image', 'image'],
            ['noindex', 'Hide from search engines', 'check'],
        ];
    }
}
