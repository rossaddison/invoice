<?php

declare(strict_types=1);

namespace App\Widget;

use App\Infrastructure\Persistence\{Client\Client, Product\Product};
use App\Infrastructure\Persistence\Inv\Inv;
use Yiisoft\Data\Paginator\OffsetPaginator;
use Yiisoft\Html\Html;
use Yiisoft\Html\Tag\A;
use Yiisoft\Html\Tag\Div;
use Yiisoft\Html\Tag\H5;
use Yiisoft\Html\Tag\I;
use Yiisoft\Router\UrlGeneratorInterface as UrlGenerator;
use Yiisoft\Router\CurrentRoute;
use Yiisoft\Translator\TranslatorInterface as Translator;
use Yiisoft\Yii\DataView\Pagination\OffsetPagination;

final readonly class GridComponents
{
    /**
     * @psalm-suppress PossiblyUnusedMethod
     */
    public function __construct(
        private CurrentRoute $currentRoute,
        private Translator $translator
    ) {
    }

    /**
     * @param string $translatorString
     * @return string
     * @psalm-suppress PossiblyUnusedMethod
     */
    public function header(string $translatorString): string
    {
        return new Div()
                ->addClass('row')
                ->content(
                    new H5()
                        ->addClass('bg-primary text-white p-3 rounded-top')
                        ->content(
                            new I()
                            ->addClass('bi bi-receipt')
                            ->content(' ' . $this->translator->translate($translatorString)),
                        ),
                )
                ->render();
    }

    /**
     * @param OffsetPaginator<array-key, array|object> $sortedAndPagedPaginator
     * @return \Yiisoft\Yii\DataView\Pagination\PaginationWidgetInterface<*>
     */
    public function offsetPaginationWidget(OffsetPaginator $sortedAndPagedPaginator): \Yiisoft\Yii\DataView\Pagination\PaginationWidgetInterface
    {
        return OffsetPagination::widget()
        ->paginator($sortedAndPagedPaginator)
        ->listTag('ul')
        ->listAttributes(['class' => 'pagination'])
        ->itemTag('li')
        ->itemAttributes(['class' => 'page-item'])
        ->linkAttributes(['class' => 'page-link'])
        ->currentItemClass('active')
        ->disabledItemClass('disabled');
    }

    /**
     * The pager of one table among several on a page: a click asks for that
     * table alone and swaps it in place, so the other tables and the open tab
     * stay as they are.
     * @param OffsetPaginator<array-key, array|object> $paginator
     * @return \Yiisoft\Yii\DataView\Pagination\PaginationWidgetInterface<*>
     */
    public function tablePaginationWidget(
        OffsetPaginator $paginator,
        string $containerId,
    ): \Yiisoft\Yii\DataView\Pagination\PaginationWidgetInterface {
        return OffsetPagination::widget()
            ->paginator($paginator)
            ->listTag('ul')
            ->listAttributes(['class' => 'pagination'])
            ->itemTag('li')
            ->itemAttributes(['class' => 'page-item'])
            ->linkAttributes([
                'class' => 'page-link',
                'hx-boost' => 'true',
                'data-hx-target' => '#' . $containerId,
                'data-hx-swap' => 'outerHTML',
                // a newer click replaces one still waiting for its answer
                'data-hx-sync' => '#' . $containerId . ':replace',
            ])
            ->currentItemClass('active')
            ->disabledItemClass('disabled');
    }

    public function toolbarReset(UrlGenerator $generator): string
    {
        $route = $this->currentRoute->getName();
        return null !== $route ? new A()
                ->addAttributes(['type' => 'reset'])
                ->addClass('btn btn-danger me-1 ajax-loader')
                ->content(new I()->addClass('bi bi-bootstrap-reboot'))
                ->href($generator->generate($route))
                ->id('btn-reset')
                ->render() : '';
    }

    /**
     * @param Client $model
     * @param int $max_per_row
     * @param UrlGenerator $urlGenerator
     * @return string
     */
    public function gridMiniTableOfInvoicesForClient(Client $model, int $max_per_row, UrlGenerator $urlGenerator): string
    {
        $invoices = $model->getInvs()->toArray();
        if (empty($invoices)) {
            return '';
        }

        $itemCount = 0;

        // Table with black border, collapsed borders, and black text inside
        $html = Html::openTag('table', [
            'style' => 'border:1px solid #000; border-collapse:collapse; color:#000;',
            'class' => 'table table-sm mb-0',
        ]);
        $html .= Html::openTag('tr', ['class' => 'card-header bg-info text-black']);

        foreach ($invoices as $invoice) {
            if ($itemCount === $max_per_row) {
                $html .= Html::closeTag('tr');
                $html .= Html::openTag('tr', ['class' => 'card-header bg-info text-black']);
                $itemCount = 0;
            }

            $invId = $invoice->reqId();
            $invNumberRaw = $invoice->getNumber();
            if ($invNumberRaw !== null) {
                $invNumberLabel = $invNumberRaw;
            } else {
                $invNumberLabel =
                    $this->translator->translate('number.missing.therefore.use.invoice.id')
                    . ($invId ?: '');
            }

            // Format amount: round to 2 decimals then trim trailing zeros (at most 2 decimals)
            $invBalance = $invoice->getInvAmount()->getBalance();
            $balancePart = '';
            if ($invBalance !== null) {
                $formatted = number_format($invBalance, 2, '.', '');
                $formatted = rtrim(rtrim($formatted, '0'), '.'); // remove trailing zeros and possible trailing dot
                $balancePart = ' ' . Html::encode($formatted);
            }

            // Tooltip date (safe): guard against missing/invalid date
            $dateObj = $invoice->getDateCreated();

            try {
                $dateTitle = $dateObj->format('m-d');
            } catch (\Throwable) {
                $dateTitle = '';
            }


            $anchorHtml =  new A()
                ->addAttributes([
                    // ensure link text is black and no underline
                    'style' => 'color:#000; text-decoration:none;',
                    'data-bs-toggle' => 'tooltip',
                    'title' => Html::encode($dateTitle),
                ])
                ->href($urlGenerator->generate('inv/view', ['id' => $invId]))
                ->content(Html::encode($invNumberLabel) . $balancePart)
                ->render();

            // Each cell has a black border and black text
            $html .= Html::openTag('td', [
                'style' => 'border:1px solid #000; padding:0.25rem; color:#000;'])
                    . $anchorHtml
                    . Html::closeTag('td');

            $itemCount++;
        }

        $html .= Html::closeTag('tr');
        $html .= Html::closeTag('table');

        return $html;
    }

    /**
     * Purpose: List the clients that have ownership of this product?
     * @param Product $model
     * @param int $max_per_row
     * @param Translator $translator
     * @param UrlGenerator $urlGenerator
     * @return string
     */
    public function gridMiniTableOfClientsForProduct(
        Product $model,
        int $max_per_row,
        Translator $translator,
        UrlGenerator $urlGenerator
    ): string {
        $productClients = $model->getProductClients()->toArray();
        if (empty($productClients)) {
            return '';
        }

        $itemCount = 0;

        // Table with black border, collapsed borders, and black text inside
        $html = Html::openTag('table', [
            'style' => 'border:1px solid #000; border-collapse:collapse; color:#000;',
            'class' => 'table table-sm mb-0',
        ]);
        $html .= Html::openTag('tr', ['class' => 'card-header bg-info text-black']);

        foreach ($productClients as $productClient) {
            if ($itemCount === $max_per_row) {
                $html .= Html::closeTag('tr');
                $html .= Html::openTag('tr', ['class' => 'card-header bg-info text-black']);
                $itemCount = 0;
            }
            $clientFullName = $productClient->getClient()?->getClientFullName() ?? '⏳';
            $active = $productClient->getClient()?->getClientActive();
            $frequency = $productClient->getClient()?->getClientFrequency() ?? '⏳';
            $clientId = $productClient->getClientId();

            $anchorHtml =  new A()
                ->addAttributes([
                    // ensure link text is black and no underline
                    'style' => 'color:#000; text-decoration:none;',
                    'data-bs-toggle' => 'tooltip',
                    'title' => Html::encode($clientFullName
                            . ' '
                            . ($active ? $translator->translate('active') :
                              $translator->translate('active.not'))
                            . ' '
                            . $frequency)
                ])
                ->href($urlGenerator->generate('client/view', ['id' => $clientId]))
                ->content(Html::encode($clientFullName))
                ->render();

            // Each cell has a black border and black text
            $html .= Html::openTag('td', [
                'style' => 'border:1px solid #000; padding:0.25rem; color:#000;'])
                    . $anchorHtml
                    . Html::closeTag('td');

            $itemCount++;
        }

        $html .= Html::closeTag('tr');
        $html .= Html::closeTag('table');

        return $html;
    }

    /**
     * @param Inv $model
     * @param int $max_per_row
     * @param UrlGenerator $urlGenerator
     * @return string
     */
    public function gridMiniTableOfInvSentLogsForInv(
        Inv $model,
        int $max_per_row,
        UrlGenerator $urlGenerator
    ): string {
        $invSentLogs = $model->getInvSentLogs()->toArray();
        if (empty($invSentLogs)) {
            return '';
        }

        $itemCount = 0;

        // Table with black border, collapsed borders, and black text inside
        $html = Html::openTag('table', [
            'style' => 'border:1px solid #000; border-collapse:collapse; color:#000;',
            'class' => 'table table-sm mb-0',
        ]);
        $html .= Html::openTag('tr', ['class' => 'card-header bg-info text-black']);

        foreach ($invSentLogs as $invSentLog) {
            if ($itemCount === $max_per_row) {
                $html .= Html::closeTag('tr');
                $html .= Html::openTag('tr', ['class' => 'card-header bg-info text-black']);
                $itemCount = 0;
            }

            $invSentLogId = $invSentLog->reqId();

            // Tooltip date (safe)
            $dateObj = $invSentLog->getDateSent();
            try {
                $dateTitle = $dateObj->format('m-d');
            } catch (\Throwable) {
                $dateTitle = '';
            }

            $anchorHtml =  new A()
                ->addAttributes([
                    // ensure link text is black and no underline
                    'style' => 'color:#000; text-decoration:none;',
                    'data-bs-toggle' => 'tooltip',
                    'title' => Html::encode($dateTitle),
                ])
                ->href($urlGenerator->generate('invsentlog/view', ['id' => $invSentLogId]))
                ->content(Html::encode((string)$invSentLogId))
                ->render();

            // Each cell has a 1px black border and black text
            $html .= Html::openTag('td', ['style' => 'border:1px solid #000; padding:0.25rem; color:#000;']) . $anchorHtml . Html::closeTag('td');

            $itemCount++;
        }

        $html .= Html::closeTag('tr');
        $html .= Html::closeTag('table');

        return $html;
    }
}
