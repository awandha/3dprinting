<?php

use CodeIgniter\Router\RouteCollection;

/**
 * @var RouteCollection $routes
 */
$routes->get('/', 'Home::index');

$routes->get('/upload', 'Upload::index');
$routes->post('/upload', 'Upload::uploadFile');
$routes->get('/upload/preview/(:any)', 'Upload::preview/$1');
$routes->get('preview-file/stl/(:any)', 'Upload::serveFile/$1');


