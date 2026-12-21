<?php

/* Pxxl API: registers seller domains on our Pxxl project (custom hostnames). */
return [
    'api_key'    => env('PXXL_API_KEY'),   // needs the "domains" scope
    'project_id' => env('PXXL_PROJECT_ID'),
];
