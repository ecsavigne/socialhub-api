<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| is assigned the "api" middleware group. Enjoy building your API!
|
*/

Route::group(['middleware' => 'client'], function ($router) {
    // login routes
    Route::get('userAccessToken/{id}', 'Auth\LoginController@userAccessToken');
    Route::resource('temporaryTokens', 'TemporaryTokensController');
    Route::post('checkToken', 'TemporaryTokensController@checkToken');

    //company routes
    Route::resource('companiesApi', 'CompanyApiController');
    Route::resource('companies', 'CompanyController');
    Route::get('deleteFullCompany', 'CompanyController@deleteFullCompany');
    


    //company products

    Route::resource('CompanyProducts', 'CompanyProductsController');
    Route::post('createCompanyProducts', 'CompanyProductsController@createCompanyProducts');
    Route::post('deleteCompanyProducts', 'CompanyProductsController@deleteCompanyProducts');
    Route::get('getProductStatistics/{id}', 'CompanyProductsController@getProductStatistics');


    // contact routes

    // contact routes
    Route::resource('status', 'StatusController');
    
    // apis routes
    Route::get('apis', 'ApiController@index');
    Route::put('apis/{id}', 'ApiController@update');
    Route::delete('apis', 'ApiController@destroy');
    
    // user routes
    Route::resource('users', 'UserController');
    Route::post('createUserFromManager', 'UserController@createUserFromManager');    
    
    // statistics routes
    Route::get('getStatistics', 'ApiController@getStatistics');
    
    // Route::post('send-text-message/{contact}','WhatsappServiceController@sendTextMessage');
    // Route::post('send-file-message/{contact}','WhatsappServiceController@sendFileMessage');
    
    //statistics routes
    Route::get('statistics', 'Statistics@index');
    
    //watchdog routes
    Route::get('watchdog', 'WatchdogController@index');

    // AdminStatistics
    Route::get('companiesApisIntegrationsStatistics', 'AdminStatisticsController@companiesApisIntegrationsStatistics');
    Route::get('companiesApisMessagesStatistics', 'AdminStatisticsController@companiesApisMessagesStatistics');
});

Route::group(['middleware' => 'verify.auth'], function($router) {
    Route::post('sendMessage', 'ApiController@store');
    Route::post('sendGroupMessage', 'ApiController@storeGroupMessage');
    Route::get('getTemplates', 'ApiController@getTemplates');
    Route::post('sendTemplate', 'ApiController@sendTemplate');
    Route::get('getMessages', 'ApiController@getMessages');
    Route::post('contacts/{id}', 'ContactController@update');
    Route::resource('contacts', 'ContactController');
    });
Route::get('getJoinedGroups', 'ApiController@getJoinedGroups');

Route::get('test', 'TestController@index');

Route::post('postUsers', 'UserController@store');
Route::post('postCompanies', 'CompanyController@store');
Route::post('updateIntegrationWhtasapp', 'CompanyApiController@updateIntegrationWhtasapp');
Route::post('updateCompanyWhtasapp', 'CompanyController@updateCompanyWhtasapp');
Route::post('archiveFullCompany', 'CompanyController@archiveFullCompany');

Route::get('createCompanyProductsInModule', 'TestController@createCompanyProductsInModule');
Route::get('createCompanyInModule', 'TestController@createCompanyInModule');
Route::get('firstOrCreateUser', 'TestController@firstOrCreateUser');
Route::get('updateTunnels', 'TestController@updateTunnels');

Route::get('availableStorage', 'SystemController@availableStorage');
Route::get('freeHdSpace', 'SystemController@freeHdSpace');