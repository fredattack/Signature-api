<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Ads of the free version
    |--------------------------------------------------------------------------
    |
    | Each ad of the app has its own switch, so that one can be stopped without
    | the other and without a new version in the stores. Both start off.
    |
    */

    'wall' => (bool) env('ADS_WALL', false),

    'opening' => (bool) env('ADS_OPENING', false),

];
