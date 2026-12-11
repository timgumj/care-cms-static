<?php
declare(strict_types=1);

namespace CareFile;

/**
 * Hierarchical blog categories kept in the site files.
 * `categories` stays a slug => name map (used by the renderer and editors);
 * `categoryMeta` adds the parent slug and description per category.
 */
final class Categories
{
    public const MAX_DEPTH = 3;
    public const MAX_CATEGORIES = 200;

    /** Ordered rows: parents first, children directly below them. */
    public static function tree(array $site): array
    {
        $names = SiteOptions::defaults($site)['categories'];
        if(!Plugins::enabled($site,'events'))$names=array_filter($names,static fn($key)=>!str_starts_with($key,'event-'),ARRAY_FILTER_USE_KEY);
        $meta = $site['categoryMeta'] ?? [];
        $children = [];
        foreach ($names as $slug=>$name) {
            $parent = (string) ($meta[$slug]['parent'] ?? '');
            $children[isset($names[$parent]) && $parent !== $slug ? $parent : ''][] = $slug;
        }
        $rows = [];
        $seen = [];
        $walk = static function (string $parent, int $depth) use (&$walk, &$rows, &$seen, $children, $names, $meta): void {
            $slugs = $children[$parent] ?? [];
            usort($slugs, static fn(string $a, string $b): int => strcasecmp($names[$a], $names[$b]));
            foreach ($slugs as $slug) {
                if (isset($seen[$slug])) continue;
                $seen[$slug] = true;
                $rows[] = ['slug'=>$slug,'name'=>$names[$slug],'parent'=>$parent,'description'=>(string) ($meta[$slug]['description'] ?? ''),'depth'=>min($depth, self::MAX_DEPTH - 1)];
                $walk($slug, $depth + 1);
            }
        };
        $walk('', 0);
        return $rows;
    }

    /** slug => name prefixed by dashes per level, for selects. */
    public static function options(array $site): array
    {
        $options = [];
        foreach (self::tree($site) as $row) $options[$row['slug']] = str_repeat('— ', $row['depth']).$row['name'];
        return $options;
    }

    /** Published, untrashed articles per category slug. */
    public static function counts(array $site): array
    {
        $counts = [];
        foreach ($site['pages'] as $page) {
            if ($page['kind'] === 'article' && !isset($page['trashedAt']) && isset($page['category'])) $counts[$page['category']] = ($counts[$page['category']] ?? 0) + 1;
        }
        return $counts;
    }

    public static function descendants(array $site, string $slug): array
    {
        $meta = $site['categoryMeta'] ?? [];
        $found = [];
        $queue = [$slug];
        while ($queue) {
            $current = array_shift($queue);
            foreach (array_keys(SiteOptions::defaults($site)['categories']) as $candidate) {
                if (($meta[$candidate]['parent'] ?? '') === $current && !in_array($candidate, $found, true) && $candidate !== $slug) { $found[] = $candidate; $queue[] = $candidate; }
            }
        }
        return $found;
    }

    public static function slugify(string $text): string
    {
        $text = strtr(mb_strtolower($text), ['ä'=>'ae','ö'=>'oe','ü'=>'ue','ß'=>'ss']);
        $text = preg_replace('/[^a-z0-9]+/', '-', (string) iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $text)) ?? '';
        return substr(trim($text, '-'), 0, 60);
    }

    private static function level(array $meta, string $slug): int
    {
        $level = 1;
        for ($guard = 0; $guard < 10 && ($parent = (string) ($meta[$slug]['parent'] ?? '')) !== ''; $guard++) { $level++; $slug = $parent; }
        return $level;
    }

    private static function height(array $site, string $slug): int
    {
        $height = 1;
        foreach (self::descendants($site, $slug) as $child) $height = max($height, self::level($site['categoryMeta'] ?? [], $child) - self::level($site['categoryMeta'] ?? [], $slug) + 1);
        return $height;
    }

    /** Options for a parent select: slug => ['label'=>..., 'disabled'=>bool]. */
    public static function parentChoices(array $site, ?string $current): array
    {
        $meta = $site['categoryMeta'] ?? [];
        $own = $current === null ? [] : array_merge([$current], self::descendants($site, $current));
        $below = $current === null ? 1 : self::height($site, $current);
        $choices = [];
        foreach (self::options($site) as $slug=>$label) {
            if (in_array($slug, $own, true)) continue;
            $choices[$slug] = ['label'=>$label,'disabled'=>self::level($meta, $slug) + $below > self::MAX_DEPTH];
        }
        return $choices;
    }

    /** Create ($current === null) or update a category; returns its slug. */
    public static function save(array &$site, ?string $current, string $name, string $slug, string $parent, string $description, string $template = ''): string
    {
        $names = SiteOptions::defaults($site)['categories'];
        $meta = $site['categoryMeta'] ?? [];
        $name = trim($name);
        $description = trim($description);
        if ($name === '' || mb_strlen($name) > 100) throw new \InvalidArgumentException('Enter a category name of up to 100 characters.');
        if (mb_strlen($description) > 1000) throw new \InvalidArgumentException('The description can have up to 1000 characters.');
        $slug = trim($slug) === '' ? self::slugify($name) : self::slugify($slug);
        if (!preg_match('/^[a-z0-9][a-z0-9-]{0,59}$/D', $slug)) throw new \InvalidArgumentException('Use letters, numbers and hyphens for the slug.');
        if ($current !== null && !isset($names[$current])) throw new \OutOfBoundsException('Category not found.');
        if (isset($names[$slug]) && $slug !== $current) throw new \InvalidArgumentException('This slug is already used by another category.');
        if ($current === null && count($names) >= self::MAX_CATEGORIES) throw new \InvalidArgumentException('You can have up to '.self::MAX_CATEGORIES.' categories.');
        if ($parent !== '') {
            if (!isset($names[$parent])) throw new \InvalidArgumentException('Choose an existing parent category.');
            if ($current !== null && ($parent === $current || in_array($parent, self::descendants($site, $current), true))) throw new \InvalidArgumentException('A category cannot be moved under itself.');
            $below = $current === null ? 1 : self::height($site, $current);
            if (self::level($meta, $parent) + $below > self::MAX_DEPTH) throw new \InvalidArgumentException('Categories can be nested up to '.self::MAX_DEPTH.' levels: parent, sub and sub of sub.');
        }
        if ($template !== '' && ($site['builderLibrary'][$template]['kind'] ?? '') !== 'template') throw new \InvalidArgumentException('Choose a blog design that is published.');
        if ($current !== null && $slug !== $current) {
            $renamed = [];
            foreach ($names as $key=>$label) $renamed[$key === $current ? $slug : $key] = $label;
            $names = $renamed;
            $newMeta = [];
            foreach ($meta as $key=>$entry) {
                if (($entry['parent'] ?? '') === $current) $entry['parent'] = $slug;
                $newMeta[$key === $current ? $slug : $key] = $entry;
            }
            $meta = $newMeta;
            foreach ($site['pages'] as $id=>$page) if (($page['category'] ?? null) === $current) $site['pages'][$id]['category'] = $slug;
            if (SiteOptions::defaults($site)['default_category'] === $current) $site['default_category'] = $slug;
            Fields::renameCategory($site, $current, $slug);
        }
        $names[$slug] = $name;
        $meta[$slug] = ['parent'=>$parent,'description'=>$description] + ($template !== '' ? ['template'=>$template] : []);
        $site['categories'] = $names;
        $site['categoryMeta'] = $meta;
        $site['default_category'] = SiteOptions::defaults($site)['default_category'];
        return $slug;
    }

    /** Blog design for a category: its own, else the nearest parent's, else the site default. */
    public static function template(array $site, string $slug): ?string
    {
        $meta = $site['categoryMeta'] ?? [];
        for ($i = 0; $i < self::MAX_DEPTH && $slug !== ''; $i++) {
            $id = $meta[$slug]['template'] ?? '';
            if ($id !== '' && ($site['builderLibrary'][$id]['kind'] ?? '') === 'template') return $id;
            $slug = (string) ($meta[$slug]['parent'] ?? '');
        }
        return $site['builderArticleTemplate'] ?? null;
    }

    /** Whether any category uses the given blog design. */
    public static function usesTemplate(array $site, string $id): bool
    {
        foreach ($site['categoryMeta'] ?? [] as $entry) if (($entry['template'] ?? '') === $id) return true;
        return false;
    }

    /** Delete categories; their articles move to the default category and children move up one level. */
    public static function remove(array &$site, array $slugs): int
    {
        $names = SiteOptions::defaults($site)['categories'];
        $meta = $site['categoryMeta'] ?? [];
        $default = SiteOptions::defaults($site)['default_category'];
        $slugs = array_values(array_filter(array_unique($slugs), static fn(string $slug): bool => isset($names[$slug])));
        if (in_array($default, $slugs, true)) throw new \InvalidArgumentException('The default category cannot be deleted.');
        // Check the whole selection before changing anything, including bulk deletion.
        foreach (Fields::all($site) as $field) {
            if ($field['categories'] && !array_diff($field['categories'], $slugs)) {
                throw new \InvalidArgumentException('Reassign or remove the '.$field['label'].' field before deleting its last category.');
            }
        }
        foreach ($slugs as $slug) {
            $parent = (string) ($meta[$slug]['parent'] ?? '');
            foreach ($meta as $key=>$entry) if (($entry['parent'] ?? '') === $slug) $meta[$key]['parent'] = $parent;
            unset($names[$slug], $meta[$slug]);
            foreach ($site['pages'] as $id=>$page) if (($page['category'] ?? null) === $slug) $site['pages'][$id]['category'] = $default;
            Fields::renameCategory($site, $slug, null);
        }
        $site['categories'] = $names;
        $site['categoryMeta'] = $meta;
        return count($slugs);
    }
}
