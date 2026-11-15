<?php
function normalize(string $str): string
{
    $str = strtolower(trim($str));

    if (class_exists('Normalizer')) {
        $str = Normalizer::normalize($str, Normalizer::FORM_D);
        $str = preg_replace('/\p{Mn}/u', '', $str);
    }
    return $str;
}

function splitWords(string $search): array
{
    return preg_split('/\s+/', $search, -1, PREG_SPLIT_NO_EMPTY);
}

function containsAllWords(string $str, array $words):bool
{
    foreach ($words as $w) {
        if (!str_contains($str, $w)) {
            return false;
        }
    }
    return true;
}

/**
 * Sort an array of string or an array of arrays containing the string at a given key by pertinence.
 * @param array $values the values to sort
 * @param string $search the word to search for
 * @param callable|null $getText a function that returns the string to compare, null if no conversion needed
 * @param bool $keepAll whether it should keep or cut the unmatching values
 * @return array the sorted array
 */
function search(array $values, string $search, ?callable $getText = null, bool $keepAll = false): array
{
    $search = normalize($search);
    if ($search === '') {
        return array_values($values);
    }

    $getText ??= fn($v)=>$v;

    $words = splitWords($search);
    $starts = [];
    $contains = [];
    $others = [];

    foreach ($values as $v) {
        $text = $getText($v);

        if (!is_string($text)) {
            $others[] = $v;
            continue;
        }

        $vNorm = normalize($text);

        if (!containsAllWords($vNorm, $words)) {$others[] = $v;}
        else if (str_starts_with($vNorm, $search)) {$starts[] = $v;}
        else {$contains[] = $v;}
    }

    return $keepAll ? array_merge($starts, $contains, $others) : array_merge($starts, $contains);
}