@extends('layouts.base')

@section('title', 'Accueil')

@section('meta_description', 'Togoactu, votre nouvelle source d’information moderne pour tout savoir sur le Togo et l’actualité mondiale.')

@section('meta_keywords', 'Togo, actualité Togo, actualités, politique Togo, économie Togo, société Togo, international, Togoactu')

@section('og_title', 'Togoactu - Actualité du Togo et du monde')

@section('og_description', 'Découvrez les dernières actualités du Togo et du monde sur Togoactu.')

@section('og_image', asset('assets/images/logo-togoactu.png'))

@section('og_image_alt', 'Togoactu - Actualité du Togo et du monde')

@section('twitter_title', 'Togoactu - Actualité du Togo et du monde')

@section('twitter_description', 'Découvrez les dernières actualités du Togo et du monde sur Togoactu.')

@section('twitter_image', asset('assets/images/logo-togoactu.png'))

@section('twitter_image_alt', 'Togoactu - Actualité du Togo et du monde')
    
@section('content')

    @include('includes.header')
    <main> 
       
    </main>
    <br>
    @include('includes.footer')

@endsection