<?php
declare(strict_types=1);

namespace CareFile;

/** Custom post fields (like ACF): definitions live in site['customFields'], values in each article's 'fields'. */
final class Fields
{
    public const TYPES = ['text','textarea','number','date','time','url','image','boolean','select'];
    public const MAX_FIELDS = 60;

    public static function all(array $site): array
    {
        return array_values(array_filter($site['customFields'] ?? [], static fn($f):bool=>is_array($f)&&(($f['plugin']??'')!=='events'||Plugins::enabled($site,'events'))));
    }

    public static function find(array $site, string $key): ?array
    {
        foreach (self::all($site) as $field) if ($field['key'] === $key) return $field;
        return null;
    }

    /** Fields that apply to a category: those with no category limit, or limited to it or one of its parents. */
    public static function applicable(array $site, string $category): array
    {
        $chain = [];
        $meta = $site['categoryMeta'] ?? [];
        for ($slug = $category, $i = 0; $slug !== '' && $i <= Categories::MAX_DEPTH; $i++, $slug = (string) ($meta[$slug]['parent'] ?? '')) $chain[] = $slug;
        return array_values(array_filter(self::all($site), static fn(array $f): bool => !$f['categories'] || array_intersect($f['categories'], $chain)));
    }

    /** Create or update a definition (the key of an existing field cannot change). */
    public static function save(array &$site, ?string $current, string $label, string $key, string $type, string $options, array $categories, bool $required, string $help): string
    {
        $fields = self::all($site);
        $label = trim($label);
        if ($label === '' || mb_strlen($label) > 80) throw new \InvalidArgumentException('Enter a field label of up to 80 characters.');
        $key = $current ?? ($key === '' ? self::slugify($label) : self::slugify($key));
        if (!preg_match('/^[a-z][a-z0-9_]{0,39}$/D', $key)) throw new \InvalidArgumentException('Use a key that starts with a letter, with lowercase letters, numbers and underscores.');
        if (!in_array($type, self::TYPES, true)) throw new \InvalidArgumentException('Choose a field type.');
        if ($current === null && self::find($site, $key)) throw new \InvalidArgumentException('This key is already used by another field.');
        if ($current === null && count($fields) >= self::MAX_FIELDS) throw new \InvalidArgumentException('You can have up to '.self::MAX_FIELDS.' custom fields.');
        $choices = [];
        if ($type === 'select') {
            foreach (preg_split('/\R/u', $options) ?: [] as $line) if (trim($line) !== '' && mb_strlen(trim($line)) <= 80) $choices[trim($line)] = true;
            $choices = array_keys($choices);
            if (!$choices || count($choices) > 100) throw new \InvalidArgumentException('Add between 1 and 100 choices, one per line.');
        }
        $known = SiteOptions::defaults($site)['categories'];
        $categories = array_values(array_unique(array_filter($categories, static fn($c): bool => is_string($c) && isset($known[$c]))));
        $definition = ['key'=>$key,'label'=>$label,'type'=>$type,'options'=>$choices,'categories'=>$categories,'required'=>$required,'help'=>mb_substr(trim($help), 0, 200)];
        if($current!==null&&($previous=self::find($site,$current))&&isset($previous['plugin']))$definition['plugin']=$previous['plugin'];
        $found = false;
        foreach ($fields as $i=>$field) if ($field['key'] === $key) { $fields[$i] = $definition; $found = true; }
        if ($current !== null && !$found) throw new \OutOfBoundsException('Field not found.');
        if (!$found) $fields[] = $definition;
        $site['customFields'] = $fields;
        return $key;
    }

    public static function remove(array &$site, array $keys): int
    {
        $before = self::all($site);
        $site['customFields'] = array_values(array_filter($before, static fn(array $f): bool => !in_array($f['key'], $keys, true)));
        return count($before) - count($site['customFields']);
    }

    /** When a category is renamed or deleted, keep field limits pointing at real categories. */
    public static function renameCategory(array &$site, string $from, ?string $to): void
    {
        foreach ($site['customFields'] ?? [] as $i=>$field) {
            $list = [];
            foreach ($field['categories'] ?? [] as $slug) if ($slug !== $from) $list[] = $slug; elseif ($to !== null) $list[] = $to;
            if ($field['categories'] && !$list) throw new \InvalidArgumentException('Reassign or remove the '.$field['label'].' field before deleting its last category.');
            $site['customFields'][$i]['categories'] = array_values(array_unique($list));
        }
    }

    /** Validate submitted values for an article. Values of fields outside the category's set are kept untouched. */
    public static function clean(array $site, string $category, mixed $input, array $existing, bool $require = true): array
    {
        if (!is_array($input)) throw new \InvalidArgumentException('Invalid custom fields.');
        $values = $existing;
        foreach (self::applicable($site, $category) as $field) {
            $key = $field['key'];
            if (!array_key_exists($key, $input) && !array_key_exists($key, $existing) && (!$require || !$field['required'])) continue;
            $raw = array_key_exists($key, $input) ? $input[$key] : ($existing[$key] ?? '');
            if (!is_string($raw) && !is_int($raw) && !is_float($raw) && !is_bool($raw)) throw new \InvalidArgumentException('Check the '.$field['label'].' field.');
            $value = is_bool($raw) ? ($raw ? '1' : '') : trim((string) $raw);
            if (!mb_check_encoding($value, 'UTF-8') || str_contains($value, "\0")) throw new \InvalidArgumentException('Check the '.$field['label'].' field.');
            $max = $field['type'] === 'textarea' ? 5000 : 500;
            if (mb_strlen($value) > $max) throw new \InvalidArgumentException($field['label'].' is too long.');
            $ok = match ($field['type']) {
                'number' => $value === '' || is_numeric($value),
                'date' => $value === '' || (preg_match('/^\d{4}-\d{2}-\d{2}$/D', $value) && checkdate((int) substr($value, 5, 2), (int) substr($value, 8, 2), (int) substr($value, 0, 4))),
                'time' => $value === '' || (bool)preg_match('/^(?:[01][0-9]|2[0-3]):[0-5][0-9]$/D',$value),
                'url' => $value === '' || (bool) preg_match('~^(https?://|/|mailto:|tel:)[^\s<>"]*$~iD', $value),
                'image' => $value === '' || (bool) preg_match('~^(/|https?://)[^\s<>"\']*$~D', $value),
                'boolean' => $value === '' || $value === '1',
                'select' => $value === '' || in_array($value, $field['options'], true),
                default => true,
            };
            if (!$ok) throw new \InvalidArgumentException('Check the '.$field['label'].' field.');
            if ($require && $field['required'] && $value === '') throw new \InvalidArgumentException($field['label'].' is required.');
            $values[$key] = $value;
        }
        return $values;
    }

    /** Template context entries (field:<key>) for an article's values. */
    public static function context(array $site, string $category, array $values): array
    {
        $context = ['__fieldTypes'=>[]];
        foreach (self::all($site) as $field) {
            $context['field:'.$field['key']] = (string) ($values[$field['key']] ?? '');
            $context['__fieldTypes'][$field['key']] = $field['type'];
        }
        return $context;
    }

    public static function bindings(array $site): array
    {
        return array_map(static fn(array $f): string => 'field:'.$f['key'], self::all($site));
    }

    /** HTML for one bound field value. */
    public static function html(string $type, string $value, string $label = ''): string
    {
        $e = static fn(string $v): string => Renderer::escape($v);
        if ($value === '') return '';
        return match ($type) {
            'image' => '<img src="'.$e($value).'" alt="">',
            'boolean' => $e($label !== '' ? $label : 'Yes'),
            'textarea' => nl2br($e($value), false),
            'url' => '<a href="'.$e($value).'">'.$e($value).'</a>',
            'date' => $e($value),
            default => $e($value),
        };
    }

    public static function slugify(string $text): string
    {
        $text = strtr(mb_strtolower($text), ['ä'=>'ae','ö'=>'oe','ü'=>'ue','ß'=>'ss']);
        $text = preg_replace('/[^a-z0-9]+/', '_', $text) ?? '';
        $text = trim($text, '_');
        return preg_match('/^[a-z]/', $text) ? mb_substr($text, 0, 40) : ($text === '' ? '' : mb_substr('f_'.$text, 0, 40));
    }

    /** Public shape of the definitions, for the API schema. */
    public static function schema(array $site): array
    {
        return array_map(static fn(array $f): array => ['key'=>$f['key'],'label'=>$f['label'],'type'=>$f['type'],'options'=>$f['options'],'categories'=>$f['categories'],'required'=>$f['required']], self::all($site));
    }
}
