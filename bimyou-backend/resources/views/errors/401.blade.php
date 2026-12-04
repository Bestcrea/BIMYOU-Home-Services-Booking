@extends('errors.layout', [
    'errorCode' => 401,
    'errorTitle' => __('Please sign in'),
    'errorMessage' => __('You need to sign in to see this page.'),
    'errorActionHref' => route('login'),
    'errorActionLabel' => __('Sign in'),
])
