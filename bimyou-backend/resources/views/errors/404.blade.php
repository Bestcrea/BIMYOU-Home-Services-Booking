@extends('errors.layout', [
    'errorCode' => 404,
    'errorTitle' => __('Page not found'),
    'errorMessage' => __('The page you are looking for does not exist or may have moved.'),
    'errorActionHref' => route('services.index'),
    'errorActionLabel' => __('Browse services'),
])
