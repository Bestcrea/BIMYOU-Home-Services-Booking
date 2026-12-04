{{-- Standalone: shown during maintenance, when the database may be unavailable. --}}
@php(\App\Support\ErrorPageLocale::apply())
@extends('errors.minimal')

@section('code', '503')
@section('title', __('We will be right back'))
@section('message', __('BIMYON is being updated. Please check back in a few minutes.'))
