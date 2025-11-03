<?php

if( ! $_POST ) {
    
    // tests
    // = 120kg
    $project_length = 30;
    $project_width = 50;
    $project_depth = 61.5;
    $project_density = 1.3;

    // = 3500kg
    {{-- $project_length = 100;
    $project_width = 200;
    $project_depth = 134.6;
    $project_density = 1.3;

    // = 1200kg
    $project_length = 100;
    $project_width = 150;
    $project_depth = 61.5;
    $project_density = 1.3;

    // = 5kg
    $project_length = 10;
    $project_width = 10;
    $project_depth = 38.5;
    $project_density = 1.3; --}}

} else {
    
    $project_length = $_POST['length'];
    $project_width = $_POST['width'];
    $project_depth = $_POST['depth'];
    $project_density = $_POST['density'];

}

$calc = new App\Models\Calc($project_length, $project_width, $project_depth, $project_density);