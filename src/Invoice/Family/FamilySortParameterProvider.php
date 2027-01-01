<?php

declare(strict_types=1);

namespace App\Invoice\Family;

use Yiisoft\Yii\DataView\Url\UrlParameterProviderInterface;
use Yiisoft\Yii\DataView\Url\UrlParameterType;

/**
 * Hands the grid the sort the controller settled on instead of the raw
 * `sort` query value, so the grid does not undo FamilySortRequest.
 */
final readonly class FamilySortParameterProvider implements
    UrlParameterProviderInterface
{
    private const SORT_PARAMETER = 'sort';

    public function __construct(
        private UrlParameterProviderInterface $inner,
        private string $sortString,
    ) {}

    #[\Override]
    public function get(string $name, UrlParameterType $type): ?string
    {
        if (self::SORT_PARAMETER === $name && UrlParameterType::Query === $type) {
            return $this->sortString;
        }
        return $this->inner->get($name, $type);
    }
}
