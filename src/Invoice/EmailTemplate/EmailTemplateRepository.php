<?php

declare(strict_types=1);

namespace App\Invoice\EmailTemplate;

use App\Invoice\Setting\SettingRepository;
use App\Infrastructure\Persistence\EmailTemplate\EmailTemplate;
use Cycle\ORM\Select;
use Throwable;
use Yiisoft\Data\Reader\Sort;
use Yiisoft\Data\Cycle\Reader\EntityReader;
use Yiisoft\Data\Cycle\Writer\EntityWriter;
use Yiisoft\Files\FileHelper;
use Yiisoft\Files\PathMatcher\PathMatcher;

/**
 * @extends Select\Repository<EmailTemplate>
 */
final class EmailTemplateRepository extends Select\Repository
{
    /**
     * @param Select<EmailTemplate> $select
     * @param EntityWriter $entityWriter
     */
    public function __construct(Select $select, private readonly EntityWriter $entityWriter)
    {
        parent::__construct($select);
    }

    /**
     * @psalm-return EntityReader<array-key, array|object>
     */
    public function findAllPreloaded(): EntityReader
    {
        $query = $this->select();
        return $this->prepareDataReader($query);
    }

    /**
     * Related logic: see Reader/ReadableDataInterface|InvalidArgumentException
     * @param array|EmailTemplate $emailtemplate
     * @throws Throwable
     */
    public function save(array|EmailTemplate $emailtemplate): void
    {
        $this->entityWriter->write([$emailtemplate]);
    }

    /**
     * Related logic: see Reader/ReadableDataInterface|InvalidArgumentException
     * @param array|EmailTemplate $emailtemplate
     * @throws Throwable
     */
    public function delete(array|EmailTemplate $emailtemplate): void
    {
        $this->entityWriter->delete([$emailtemplate]);
    }

    /**
     * @param Select<object> $query
     * @return EntityReader<array-key, array|object>
     */
    private function prepareDataReader(Select $query): EntityReader
    {
        return (new EntityReader($query))->withSort(
            Sort::only(['id', 'email_template_title', 'email_template_from_name', 'email_template_from_email'])
                ->withOrder(['id' => 'asc']),
        );
    }

    /**
     * @param int $email_template_id
     * @return int
     */
    public function repoEmailTemplateCount(int $email_template_id): int
    {
        return $this
            ->select()
            ->where(['id' => $email_template_id])
            ->count();
    }

    /**
     * @return EmailTemplate|null
     *
     * @psalm-return EmailTemplate|null
     */
    public function repoEmailTemplatequery(int $email_template_id): ?EmailTemplate
    {
        $query = $this
            ->select()
            ->where(['id' => $email_template_id]);
        return  $query->fetchOne() ?: null;
    }

    /**
     * The template with exactly this title, whatever its type. Null when no
     * template has the title or more than one does, so an ambiguous title
     * never selects an arbitrary template.
     */
    public function repoTitlequery(string $title): ?EmailTemplate
    {
        /** @var list<EmailTemplate> $matches */
        $matches = $this
            ->select()
            ->where(['email_template_title' => $title])
            ->limit(2)
            ->fetchAll();
        return count($matches) === 1 ? $matches[0] : null;
    }
    /**
    * @psalm-return EntityReader<array-key, array|object>
    */
    public function repoEmailTemplateType(string $email_template_type): EntityReader
    {
        $query = $this
            ->select()
            ->where(['email_template_type' => $email_template_type]);
        return $this->prepareDataReader($query);
    }

    /**
     * @param SettingRepository $setting
     * @return SettingRepository
     */
    public static function getSettings(SettingRepository $setting): SettingRepository
    {
        $setting->loadSettings();
        return $setting;
    }

    // resources/views/invoice/template/public||pdf
    /**
     * @param string $pdf_or_public
     * @return array
     */
    public function getInvoiceTemplates(string $pdf_or_public): array
    {
        $pdf_template_directory = dirname(__DIR__, 3) . '/resources/views/invoice/template/invoice/pdf';
        $public_template_directory = dirname(__DIR__, 3) . '/resources/views/invoice/template/invoice/public';
        $templates = [];
        $php_only =  new PathMatcher()
        ->doNotCheckFilesystem()
        ->only('*.php');
        if ($pdf_or_public === 'pdf') {
            $templates = FileHelper::findFiles($pdf_template_directory, [
                'filter' => $php_only,
                'recursive' => false,
            ]);
        } elseif ($pdf_or_public === 'public') {
            $templates = FileHelper::findFiles($public_template_directory, [
                'filter' => $php_only,
                'recursive' => false,
            ]);
        }
        if (!empty($templates)) {
            $extension_remove = $this->removeExtension($templates);
            return $this->removePath($extension_remove);
        }
        return $templates;
    }

    /**
     *
     * @param string $pdf_or_public
     * @return array
     */
    public function getQuoteTemplates(string $pdf_or_public): array
    {
        $pdf_template_directory = dirname(__DIR__, 3) . '/resources/views/invoice/template/quote/pdf';
        $public_template_directory = dirname(__DIR__, 3) . '/resources/views/invoice/template/quote/public';
        $templates = [];
        $pdf_only =  new PathMatcher()
        ->doNotCheckFilesystem()
        ->only('*.pdf');
        if ($pdf_or_public === 'pdf') {
            $templates = FileHelper::findFiles($pdf_template_directory, [
                'filter' => $pdf_only,
                'recursive' => false,
            ]);
        } elseif ($pdf_or_public === 'public') {
            $templates = FileHelper::findFiles($public_template_directory, [
                'filter' => $pdf_only,
                'recursive' => false,
            ]);
        }
        if (!empty($templates)) {
            $extension_remove = $this->removeExtension($templates);
            return $this->removePath($extension_remove);
        }
        return $templates;
    }

    /**
     * @param array $files
     * @return array
     */
    private function removeExtension(array $files): array
    {
        /**
         * @var string $key
         * @var string $file
         */
        foreach ($files as $key => $file) {
            $files[$key] = str_replace('.php', '', $file);
        }
        return $files;
    }

    /**
     * @param array $files
     * @return array
     */
    private function removePath(array $files): array
    {
        //https://stackoverflow.com/questions/1418193/how-do-i-get-a-file-name-from-a-full-path-with-php
        /**
         * @var string $key
         * @var string $file
         */
        foreach ($files as $key => $file) {
            $files[$key] = basename($file);
        }
        return $files;
    }
}
