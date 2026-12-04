@extends('errors.layout', [
    'errorCode' => 403,
    'errorTitle' => __('Access denied'),
    'errorMessage' => __('You do not have permission to open this page.'),
])
