<?php

return [
    'access_user_ids' => array_values(array_filter(
        array_map(trim(...), explode(',', (string) env('MONITORING_ACCESS_USER_IDS', ''))),
        ctype_digit(...),
    )),
];
