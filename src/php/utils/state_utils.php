<?php
/**
 * Used to check if a state is one of the others. If only one comparison is needed just use == or ===.
 * @param int $state the current page state
 * @param int ...$match the allowed states
 * @return bool if the $state equals one of $match
 */
function isState(int $state, int... $match): bool
{
    if (in_array($state, $match, true)) {
        return true;
    }return false;
}