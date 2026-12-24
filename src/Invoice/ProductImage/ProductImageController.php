<?php

declare(strict_types=1);

namespace App\Invoice\ProductImage;

use App\Invoice\BaseController;
use App\Infrastructure\Persistence\ProductImage\ProductImage;
use App\Invoice\Setting\SettingRepository as sR;
use App\Invoice\Product\ProductRepository;
use App\User\UserService;
use App\Service\WebControllerService;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Yiisoft\Data\Reader\Sort;
use Yiisoft\Data\Paginator\OffsetPaginator;
use Yiisoft\Input\Http\Attribute\Parameter\Query;
use Yiisoft\Http\Method;
use Yiisoft\Router\CurrentRoute;
use Yiisoft\Session\Flash\Flash;
use Yiisoft\Session\SessionInterface;
use Yiisoft\Translator\TranslatorInterface;
use Yiisoft\FormModel\FormHydrator;
use Yiisoft\Yii\View\Renderer\WebViewRenderer;
use Exception;

final class ProductImageController extends BaseController
{
    protected string $controllerName = 'invoice/productimage';

    private const string PRODUCTIMAGE_INDEX_ROUTE = 'productimage/index';

    public function __construct(
        private ProductImageService $productimageService,
        SessionInterface $session,
        sR $sR,
        TranslatorInterface $translator,
        UserService $userService,
        WebViewRenderer $webViewRenderer,
        WebControllerService $webService,
        Flash $flash,
    ) {
        parent::__construct($webService, $userService, $translator, $webViewRenderer, $session, $sR, $flash);
        $this->productimageService = $productimageService;
    }

    /** Note: A  productimage Upload can only be viewed with editInv permission
     *
     * Refer to: config/common/routes/routes.php ... specifically AccessChecker
     *
     * Route::methods([Method::GET, Method::POST], '/productimage/view/{id}')
      ->name('upload/view')
      ->middleware(fn(AccessChecker $checker) => $checker->withPermission(Permissions::EDIT_INV))
      ->action([UploadController::class, 'view']),
     */

    /**
     * @param Request $request
     * @param ProductImageRepository $productimageRepository
     * @return \Psr\Http\Message\ResponseInterface
     */
    public function index(
        Request $request,
        ProductImageRepository $productimageRepository,
        #[Query('page')]
        ?string $queryPage = null,
    ): \Psr\Http\Message\ResponseInterface {
        /** @var array{sort?: string} $query_params */
        $query_params = $request->getQueryParams();
        $sort = Sort::only(['id', 'product_id', 'file_name_original'])
                // (Related logic: see vendor\yiisoft\data\src\Reader\Sort
                // - => 'desc'  so -id => default descending on id
                // Show the latest uploads first => -id
                ->withOrderString($query_params['sort'] ?? '-id');
        $productimages = $this->productimagesWithSort($productimageRepository, $sort);
        $paginator = (new OffsetPaginator($productimages))
            ->withPageSize($this->sR->positiveListLimit())
            ->withCurrentPage(max(1, (int) $queryPage));

        $parameters = [
            'paginator' => $paginator,
            'productimages' => $this->productimages($productimageRepository),
            'alert' => $this->alert(),
        ];
        return $this->webViewRenderer->render('index', $parameters);
    }

    /**
     * Related logic: see Alternative currently used: ProductController function imageAttachmentMoveTo
     * Related logic: see This function is not currently used but can be adapted for use
     * @param Request $request
     * @param CurrentRoute $currentRoute
     * @param FormHydrator $formHydrator
     * @param ProductRepository $productRepository
     * @return Response
     */
    public function add(
        Request $request,
        CurrentRoute $currentRoute,
        FormHydrator $formHydrator,
        ProductRepository $productRepository,
    ): Response {
        $product_id = (int) $currentRoute->getArgument('product_id');
        $productImage = new ProductImage();
        $productImageForm = ProductImageForm::show($productImage, $product_id);
        $parameters = [
            'title' => $this->translator->translate('add'),
            'actionName' => 'productimage/add',
            'actionArguments' => [],
            'errors' => [],
            'form' => $productImageForm,
            'products' => $productRepository->findAllPreloaded(),
        ];

        if ($request->getMethod() === Method::POST) {
            if ($formHydrator->populateFromPostAndValidate($productImageForm, $request)) {
                $body = $request->getParsedBody();
                /**
                 * @psalm-suppress PossiblyInvalidArgument
                 */
                $this->productimageService->saveProductImage($productImage, $body);
                return $this->webService->getRedirectResponse(self::PRODUCTIMAGE_INDEX_ROUTE);
            }
            $parameters['errors'] = $productImageForm->getValidationResult()->getErrorMessagesIndexedByProperty();
            $parameters['form'] = $productImageForm;
        }
        return $this->webViewRenderer->render('_form', $parameters);
    }

    /**
     * @param CurrentRoute $currentRoute
     * @param ProductImageRepository $productimageRepository
     * @return Response
     */
    public function delete(
        CurrentRoute $currentRoute,
        ProductImageRepository $productimageRepository,
    ): Response {
        try {
            $productimage = $this->productimage($currentRoute, $productimageRepository);
            if ($productimage) {
                $this->productimageService->deleteProductImage($productimage, $this->sR);
                $product_id = (string) $productimage->getProduct()?->reqId();
                $this->flashMessage('info', $this->translator->translate('record.successfully.deleted'));
                // Was `$this->factory->createResponse($htmlString)` —
                // DataResponseFactoryInterface JSON-encodes whatever it's
                // given, HTML included, so this used to render as an
                // escaped JSON string instead of a page. See
                // App\Invoice\Product\ProductAttachmentController::
                // imageAttachment() for the same anti-pattern and this
                // app's own established fix: a real redirect, never
                // JSON-wrapped HTML. The hash sends the admin back to the
                // tab they were deleting from — see src/typescript/
                // tab-hash-restore.ts.
                return $this->webService->getRedirectResponse(
                    'product/view',
                    ['id' => $product_id],
                    [],
                    'product-images',
                );
            }
            return $this->webService->getRedirectResponse(self::PRODUCTIMAGE_INDEX_ROUTE);
        } catch (Exception $e) {
            $this->flashMessage('danger', $e->getMessage());
            return $this->webService->getRedirectResponse(self::PRODUCTIMAGE_INDEX_ROUTE);
        }
    }

    /**
     * @param Request $request
     * @param CurrentRoute $currentRoute
     * @param FormHydrator $formHydrator
     * @param ProductImageRepository $productimageRepository
     * @param ProductRepository $productRepository
     * @return Response
     */
    public function edit(
        Request $request,
        CurrentRoute $currentRoute,
        FormHydrator $formHydrator,
        ProductImageRepository $productimageRepository,
        ProductRepository $productRepository,
    ): Response {
        $productImage = $this->productimage($currentRoute, $productimageRepository);
        if ($productImage) {
            $product_id = $productImage->reqProductId();
            $form = ProductImageForm::show($productImage, $product_id);
            $parameters = [
                'title' => $this->translator->translate('edit'),
                'actionName' => 'productimage/edit',
                'actionArguments' => ['id' => $productImage->reqId()],
                'errors' => [],
                'form' => $form,
                'products' => $productRepository->findAllPreloaded(),
            ];
            if ($request->getMethod() === Method::POST) {
                if ($formHydrator->populateFromPostAndValidate($form, $request)) {
                    $body = $request->getParsedBody() ?? [];
                    if (is_array($body)) {
                        $this->productimageService->saveProductImage($productImage, $body);
                        return $this->webService->getRedirectResponse(self::PRODUCTIMAGE_INDEX_ROUTE);
                    }
                }
                $parameters['errors'] = $form->getValidationResult()->getErrorMessagesIndexedByProperty();
                $parameters['form'] = $form;
            }
            return $this->webViewRenderer->render('_form', $parameters);
        }
        return $this->webService->getRedirectResponse(self::PRODUCTIMAGE_INDEX_ROUTE);
    }

    /**
     * @param CurrentRoute $currentRoute
     * @param ProductImageRepository $productimageRepository
     * @return \Psr\Http\Message\ResponseInterface
     */
    public function view(CurrentRoute $currentRoute, ProductImageRepository $productimageRepository): \Psr\Http\Message\ResponseInterface
    {
        $productImage = $this->productimage($currentRoute, $productimageRepository);
        if ($productImage) {
            $parameters = [
                'title' => $this->translator->translate('view'),
                'actionName' => 'productimage/view',
                'actionArguments' => ['id' => $productImage->reqId()],
                'form' => ProductImageForm::show(
                    $productImage,
                    $productImage->reqProductId()
                ),
                'productimage' => $productimageRepository->repoProductImagequery($productImage->reqId()),
            ];
            return $this->webViewRenderer->render('_view', $parameters);
        }
        return $this->webService->getRedirectResponse(self::PRODUCTIMAGE_INDEX_ROUTE);
    }

    /**
     * @param CurrentRoute $currentRoute
     * @param ProductImageRepository $productimageRepository
     * @return ProductImage|null
     */
    public function productimage(
        CurrentRoute $currentRoute,
        ProductImageRepository $productimageRepository
    ): ?ProductImage {
        return $productimageRepository->repoProductImagequery(
            (int) $currentRoute->getArgument('id')
        );
    }

    /**
     * @param ProductImageRepository $productimageRepository
     *
     * @return \Yiisoft\Data\Cycle\Reader\EntityReader
     *
     * @psalm-return \Yiisoft\Data\Cycle\Reader\EntityReader<array-key, array|object>
     */
    private function productimages(ProductImageRepository $productimageRepository): \Yiisoft\Data\Cycle\Reader\EntityReader
    {
        return $productimageRepository->findAllPreloaded();
    }

    /**
     * @param ProductImageRepository $productimageRepository
     * @param Sort $sort
     *
     * @return \Yiisoft\Data\Reader\DataReaderInterface&\Yiisoft\Data\Reader\SortableDataInterface
     *
     * @psalm-return \Yiisoft\Data\Reader\SortableDataInterface&\Yiisoft\Data\Reader\DataReaderInterface<array-key, array<array-key, mixed>|object>
     */
    private function productimagesWithSort(ProductImageRepository $productimageRepository, Sort $sort): \Yiisoft\Data\Reader\SortableDataInterface
    {
        return $productimageRepository->findAllPreloaded()
                ->withSort($sort);
    }
}
