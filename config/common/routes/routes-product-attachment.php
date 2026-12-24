<?php

declare(strict_types=1);

use App\Auth\Permissions;
use App\Invoice\Product\ProductAttachmentController;
use App\Middleware\RoutePermission;
use Yiisoft\Http\Method;
use Yiisoft\Router\Route;

return [
    RoutePermission::invoiceGroup(
        new Route(
            pattern: '/image/{product_image_id}',
            methods: [Method::GET, Method::POST],
        )
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([ProductAttachmentController::class, 'downloadImageFile'])
                ->name('product/downloadImageFile'),
        new Route(
            pattern: '/image_attachment/{id}',
            methods: [Method::GET, Method::POST],
        )
                ->middleware(RoutePermission::check(Permissions::EDIT_INV))
                ->action([ProductAttachmentController::class, 'imageAttachment'])
                ->name('product/imageAttachment'),
    ), // invoice
];
