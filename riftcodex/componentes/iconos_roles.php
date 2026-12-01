<?php

function build_role_icon_keys($rawRole) {
    $role = strtolower(trim((string) $rawRole));
    $role = strtr($role, [
        'á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ü' => 'u'
    ]);
    $tokens = preg_split('/[^a-z0-9]+/', $role, -1, PREG_SPLIT_NO_EMPTY) ?: [];
    $aliases = [
        'top' => ['top', 'baron'],
        'jungla' => ['jungla', 'jungle', 'jg'],
        'mid' => ['mid', 'medio'],
        'adc' => ['adc', 'tirador'],
        'support' => ['support', 'soporte', 'supp', 'sup']
    ];
    $keys = [];
    foreach ($aliases as $key => $accepted) {
        if (array_intersect($tokens, $accepted)) {
            $keys[] = $key;
        }
    }
    return $keys;
}

function build_role_icon_label($key) {
    $labels = [
        'top' => 'Top',
        'jungla' => 'Jungla',
        'mid' => 'Mid',
        'adc' => 'ADC',
        'support' => 'Support'
    ];
    return $labels[$key] ?? ucfirst((string) $key);
}
