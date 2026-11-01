<?php
declare(strict_types=1);

/**
 * Мини-шаблонизатор для таблицы templates:
 *   {{var}}                      — значение (экранируется)
 *   {{#items}} ... {{/items}}    — цикл по массиву строк; внутри доступны поля строки и переменные верхнего уровня
 */
final class Template
{
    public static function render(string $tpl, array $vars): string
    {
        $tpl = preg_replace_callback(
            '/\{\{#(\w+)\}\}(.*?)\{\{\/\1\}\}/s',
            static function (array $m) use ($vars): string {
                $items = $vars[$m[1]] ?? [];
                if (!is_array($items)) {
                    return '';
                }
                $scalars = array_filter($vars, static fn($v) => !is_array($v));
                $out = '';
                foreach ($items as $item) {
                    $scope = is_array($item) ? array_merge($scalars, $item) : $scalars;
                    $out .= self::render($m[2], $scope);
                }
                return $out;
            },
            $tpl
        ) ?? '';

        return preg_replace_callback(
            '/\{\{(\w+)\}\}/',
            static function (array $m) use ($vars): string {
                $v = $vars[$m[1]] ?? '';
                return is_array($v) ? '' : htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
            },
            $tpl
        ) ?? '';
    }

    /** Список переменных шаблона из JSON-столбца variables. */
    public static function variables(?string $json): array
    {
        $list = $json !== null ? json_decode($json, true) : null;
        return is_array($list) ? array_values(array_filter($list, 'is_string')) : [];
    }
}
