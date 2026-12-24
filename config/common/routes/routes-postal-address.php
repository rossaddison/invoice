<?php

declare(strict_types=1);

use App\Auth\Permissions;
use App\Invoice\PostalAddress\PostalAddressController;
use App\Middleware\RoutePermission;
use Yiisoft\Http\Method;
use Yiisoft\Router\Route;
use Yiisoft\Router\Route\Get;

return [
    RoutePermission::invoiceGroup(

        // PostalAddress
        new Get('/postaladdress')
            ->middleware(RoutePermission::check(Permissions::EDIT_INV))
            ->name('postaladdress/index')
            ->action([PostalAddressController::class, 'index']),

        // Add
        new Route(
            '/postaladdress/add/{client_id}[/{origin}/{origin_id}/{action}]',
            [Method::GET, Method::POST],
        )
            ->middleware(RoutePermission::check(Permissions::EDIT_INV))
            ->action([PostalAddressController::class, 'add'])
            ->name('postaladdress/add'),

        // Edit
        new Route(
            '/postaladdress/edit/{id}[/{origin}/{origin_id}/{action}]',
            [Method::GET, Method::POST],
        )
            ->name('postaladdress/edit')
            ->middleware(RoutePermission::check(Permissions::EDIT_INV))
            ->action([PostalAddressController::class, 'edit']),
        new Route('/postaladdress/delete/{id}', [Method::GET, Method::POST])
                ->name('postaladdress/delete')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([PostalAddressController::class, 'delete']),
        new Route('/postaladdress/view/{id}', [Method::GET, Method::POST])
                ->name('postaladdress/view')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([PostalAddressController::class, 'view']),
    ), // invoice
];
