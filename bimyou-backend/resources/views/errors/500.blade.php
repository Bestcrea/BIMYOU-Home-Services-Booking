{{-- Standalone: no session, database, auth or layout dependency. Resolve the language before the sections below are evaluated. --}}
@php(\App\Support\ErrorPageLocale::apply())
@extends('errors.minimal')

@section('code', '500')
@section('title', __('Something went wrong'))
@section('message', __('We hit an unexpected problem on our side. Please try again in a few minutes.'))
