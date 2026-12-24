<?php

declare(strict_types=1);

use App\Auth\Permissions;
use App\Invoice\Family\FamilyController;
use App\Invoice\Family\FamilyStreetOrderController;
use App\Invoice\Family\GenerateDwellingsAction;
use App\Middleware\RoutePermission;
use Yiisoft\DataResponse\Middleware\JsonDataResponseMiddleware;
use Yiisoft\Http\Method;
use Yiisoft\Router\Route;
use Yiisoft\Router\Route\Post;
use Yiisoft\Router\Route\Get;

return [
    RoutePermission::invoiceGroup(
        new Get('/family[/page/{page:\d+}]')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([FamilyController::class, 'index'])
                ->name('family/index'),
        new Route('/family/test', [Method::GET, Method::POST])
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->middleware(JsonDataResponseMiddleware::class)
                ->action([FamilyController::class])
                ->name('family/test'),
        new Route('/family/add', [Method::GET, Method::POST])
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([FamilyController::class, 'add'])
                ->name('family/add'),
        new Route('/family/edit/{id}', [Method::GET, Method::POST])
                ->name('family/edit')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([FamilyController::class, 'edit']),
        new Route('/family/delete/{id}', [Method::GET, Method::POST])
                ->name('family/delete')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([FamilyController::class, 'delete']),

        // Dependency Dropdown form Load _search form
        new Route('/family/search', [Method::GET, Method::POST])
            ->name('family/search')
            ->middleware(RoutePermission::check(Permissions::EDIT_INV))
            ->action([FamilyController::class, 'search']),

        // Dependency Dropdown form Load CategorySecondary items after
        // category_primary_id selection
        new Route(
            '/family/secondaries/{category_primary_id}',
            [Method::GET, Method::POST],
        )
            ->name('family/secondaries')
            ->middleware(RoutePermission::check(Permissions::EDIT_INV))
            ->action([FamilyController::class, 'secondaries']),

        // Dependency Dropdown form Load Family Names
        new Route(
            '/family/names/{category_secondary_id}',
            [Method::GET, Method::POST],
        )
            ->name('family/names')
            ->middleware(RoutePermission::check(Permissions::EDIT_INV))
            ->action([FamilyController::class, 'names']),

        // Dependency Dropdown form Load Products associated with family id
        new Route('/family/products/{id}', [Method::GET, Method::POST])
            ->name('family/products')
            ->middleware(RoutePermission::check(Permissions::EDIT_INV))
            ->action([FamilyController::class, 'products']),
        new Route('/family/view/{id}', [Method::GET, Method::POST])
                ->name('family/view')
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([FamilyController::class, 'view']),

        // Generate products from selected families
        new Route('/family/generateProducts', [Method::GET, Method::POST])
            ->name('family/generateProducts')
            ->middleware(RoutePermission::check(Permissions::EDIT_INV))
            ->action([FamilyController::class, 'generateProducts']),

        // Generate dwellings (one per house number of the comma list) from the ticked families; only while Home Care
        // is switched on. A plain form post, so it needs no JavaScript.
        new Post('/family/generateDwellings')
            ->name('family/generateDwellings')
            ->middleware(RoutePermission::check(Permissions::EDIT_INV))
            ->action([GenerateDwellingsAction::class, 'generate']),

        // Cleaning run: display drag-and-drop street order page
        new Get('/family/street-order')
            ->name('family/streetOrder')
            ->middleware(RoutePermission::check(Permissions::EDIT_INV))
            ->action([FamilyStreetOrderController::class, 'streetOrder']),

        // Cleaning run: the street order as a run sheet PDF, with the same category filters as the page
        new Get('/family/street-order/pdf')
            ->name('family/streetOrderPdf')
            ->middleware(RoutePermission::check(Permissions::EDIT_INV))
            ->action([FamilyStreetOrderController::class, 'streetOrderPdf']),

        // Cleaning run: persist new street order (called by TypeScript drag-and-drop)
        new Post('/family/reorder')
            ->name('family/reorder')
            ->middleware(RoutePermission::check(Permissions::EDIT_INV))
            ->middleware(JsonDataResponseMiddleware::class)
            ->action([FamilyStreetOrderController::class, 'reorder']),
    ), // invoice
];
