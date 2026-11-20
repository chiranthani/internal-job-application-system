<?php

function apiResponse(bool $success,string $message,array $data = [],int $statusCode = 200) {

    http_response_code($statusCode);

    header("Content-Type: application/json; charset=UTF-8");

    echo json_encode([
        "success" => $success,
        "message" => $message,
        "data" => $data
    ]);

    exit;
}


function apiSuccess(string $message = "Request successful.",array $data = [],int $statusCode = 200) {
    apiResponse(true, $message, $data, $statusCode);
}


function apiError(string $message = "Something went wrong.",int $statusCode = 400,array $data = []){
    apiResponse(false, $message, $data, $statusCode);
}