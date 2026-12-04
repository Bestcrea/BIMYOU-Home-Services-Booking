@extends('errors.layout', [
    'errorCode' => 429,
    'errorTitle' => __('Too many requests'),
    'errorMessage' => __('You have made too many attempts in a short time. Please wait a moment and try again.'),
])
