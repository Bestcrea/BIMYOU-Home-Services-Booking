@extends('errors.layout', [
    'errorCode' => 419,
    'errorTitle' => __('Page expired'),
    'errorMessage' => __('Your session has expired. Please go back, refresh the page and try again.'),
    'errorActionHref' => route('login'),
    'errorActionLabel' => __('Sign in'),
])
