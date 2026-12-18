<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\Web\Frontoffice\IncludesController;
use App\Http\Controllers\Api\Web\Security\FormSecurityController;

Route::prefix('frontoffice')->group(function () {
    Route::prefix('header')->controller(IncludesController::class)->group(function () {
        Route::get('/togoactualite', 'togoactualiteRequestData');
        Route::get('/rubriques', 'rubriquesRequestData');
        Route::get('/diplomatie', 'diplomatieRequestData');
        Route::get('/chroniques', 'chroniquesRequestData');
        Route::get('/economie', 'economieRequestData');
        Route::get('/diaspora', 'diasporaRequestData');
        Route::get('/fenetreSurLAfrique', 'fenetreSurLAfriqueRequestData');
        Route::get('/international', 'internationalRequestData');
        Route::get('/monde', 'mondeRequestData');
        Route::get('/afrique', 'afriqueRequestData');
        Route::get('/sports', 'sportsRequestData');
        Route::get('/can', 'canRequestData');
        Route::get('/togo', 'togoRequestData');
    });

    Route::prefix('footer')->controller(IncludesController::class)->group(function () {
        Route::post('/newsletter', 'newsletterStoreRequest');
        Route::get('/tags_populars', 'tagsRequestData');
        Route::get('/category_populars', 'categoryRequestData');
        Route::get('/articles_populars', 'publicationsRequestData');
    });
});

Route::prefix('security')->controller(FormSecurityController::class)->group(function () {
    Route::post('/forms/initialize', 'initialize');
    Route::post('/captcha/puzzle', 'generatePuzzle');
    Route::post('/captcha/puzzle/verify', 'verifyPuzzle');
});
