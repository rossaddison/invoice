<?php

declare(strict_types=1);

use App\Invoice\Asset\YiiDataViewNoInlineJsAsset;
use App\Invoice\Family\Widget\FamilyListWidget;
use App\Invoice\CategoryPrimary\CategoryPrimaryRepository;
use App\Invoice\CategorySecondary\CategorySecondaryRepository;
use App\Invoice\Setting\SettingRepository;
use Yiisoft\Data\Paginator\OffsetPaginator;

/**
 * @var SettingRepository $s
 * @var CategoryPrimaryRepository $cpR
 * @var CategorySecondaryRepository $csR
 * @var OffsetPaginator $paginator
 * @var string $alert
 * @var string $csrf
 * @var string $gridSummary
 * @var string $sortString
 * @var bool $homeCareEnabled
 * @var string $modal_generate_products
 * @psalm-var array<array-key, string> $categories
 * @psalm-var array<array-key, string> $secondaries
 * @var int $categoryId
 * @var int $secondaryId
 * @psalm-var array<array-key, string> $streets
 * @var int $familyId
 * @var Yiisoft\Assets\AssetManager $assetManager
 */

// the header drop-down filters submit on change without inline script
// (see YiiDataViewNoInlineJsAsset)
$assetManager->register(YiiDataViewNoInlineJsAsset::class);

// LooseEqualityComparison
echo $s->getSetting('disable_flash_messages') === '0' ? $alert : '';

echo FamilyListWidget::widget()
    ->withPaginator($paginator)
    ->withCpR($cpR)
    ->withCsR($csR)
    ->withCsrf($csrf)
    ->withGridSummary($gridSummary)
    ->withHomeCareEnabled($homeCareEnabled)
    ->withSortString($sortString)
    ->withFilters($categories, $secondaries, $categoryId, $secondaryId)
    ->withStreetFilter($streets, $familyId)
    ->render();

echo $modal_generate_products;
