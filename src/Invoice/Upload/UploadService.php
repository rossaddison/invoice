<?php

declare(strict_types=1);

namespace App\Invoice\Upload;

use App\Invoice\Client\ClientRepository as CR;
use App\Infrastructure\Persistence\Upload\Upload;
use App\Invoice\Setting\SettingRepository;
use Yiisoft\Files\FileHelper;

final readonly class UploadService
{
    public function __construct(
        private UploadRepository $repository,
        private CR $cR,
    ) {
    }

    private function persist(Upload $model, array $array): void
    {
        $client = $this->cR->repoClientquery((int) $array['client_id']);
        $model->setClient($client);
        $model->setClientId($client->reqId());
    }

    /**
     * @param Upload $model
     * @param array $array
     */
    public function saveUpload(Upload $model, array $array): void
    {
        $this->persist($model, $array);
        isset($array['url_key'])
            ? $model->setUrlKey((string) $array['url_key'])
            : '';
        isset($array['file_name_original'])
            ? $model->setFileNameOriginal(
                (string) $array['file_name_original']
            )
            : '';
        isset($array['file_name_new'])
            ? $model->setFileNameNew(
                (string) $array['file_name_new']
            )
            : '';
        $uploadedDate = (new \DateTimeImmutable())::createFromFormat(
            'Y-m-d',
            (string) $array['uploaded_date']
        );
        $uploadedDate ? $model->setUploadedDate($uploadedDate) : '';
        isset($array['description'])
            ? $model->setDescription((string) $array['description'])
            : '';
        $this->repository->save($model);
    }

    /**
     * @param Upload $model
     * @param SettingRepository $sR
     */
    public function deleteUpload(
        Upload $model,
        SettingRepository $sR
    ): void {
        $aliases = $sR->getCustomerFilesFolderAliases();
        $targetPath = $aliases->get('@customer_files');
        $file_path = $targetPath . '/' .
            $model->getFileNameNew();
        // see vendor/yiisoft/files/src/FileHelper::unlink will delete the file
        $realTargetPath = realpath($targetPath);
        $realFilePath = realpath($file_path);
        // LooseEqualityComparison
        if (($realTargetPath !== false) && ($realFilePath !== false)) {
            str_starts_with($realTargetPath, $realFilePath)
                ? FileHelper::unlink($file_path)
                : '';
            $this->repository->delete($model);
        }
    }
}
