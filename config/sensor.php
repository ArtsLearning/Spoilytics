<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Threshold Kadar Gas MQ-135 (ppm)
    |--------------------------------------------------------------------------
    |
    | Ambang batas resmi estimasi kadar gas untuk menentukan status makanan:
    | - Aman (normal)     : <= threshold_waspada
    | - Waspada (warning) : > threshold_waspada dan < threshold_bahaya
    | - Berbahaya (danger): >= threshold_bahaya
    |
    */
    'threshold_waspada' => (int) env('SENSOR_THRESHOLD_WASPADA', 210),
    'threshold_bahaya' => (int) env('SENSOR_THRESHOLD_BAHAYA', 300),
];
