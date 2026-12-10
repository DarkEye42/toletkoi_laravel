<?php

$tier = $user->highestVerifiedTier();

if (is_null($tier)) {
    return '';
}

return '<span class="verified-badge" title="' . htmlspecialchars($tier) . '">' . ucfirst($tier) . '</span>';