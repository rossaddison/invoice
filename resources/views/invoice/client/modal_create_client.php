<?php

declare(strict_types=1);

use Yiisoft\Html\Html;

/**
 * Related logic: see id="create-client" triggered by <a href="#create-client" class="btn btn-success" data-bs-toggle="modal" > on
 * Related logic: see views/client/index.php
 * @var Yiisoft\Translator\TranslatorInterface $translator
 */

?>
<div id="create-client" class="modal modal-lg" role="dialog" aria-labelledby="modal_create_client" aria-hidden="true">
    <form class="modal-content">
      <div class="modal-body">
        <div class="modal-header">
            <button type="button" class="close" data-bs-dismiss"modal"><i class="bi bi-x-circle"></i></button>
        </div>
        <div class="modal-header">
            <h5 class="col-12 modal-title text-center"><?php echo $translator->translate('add.client'); ?></h5>
            <br>
        </div>
        <div class="mb-3">
            <label for="client_name" class="form-label"><?= $translator->translate('client.name'); ?><span class="text-danger">*</span></label>
            <input type="text" class="form-control form-control-lg" name="client_name" id="client_name" placeholder="<?= $translator->translate('client.name'); ?>" value="<?= Html::encode($body['client_name'] ?? '') ?>" required>
        </div>
        <div class="mb-3">
            <label for="client_surname" class="form-label"><?= $translator->translate('client.surname'); ?></label>
            <input type="text" class="form-control form-control-lg" name="client_surname" id="client_surname" placeholder="<?= $translator->translate('client.surname'); ?>" value="<?= Html::encode($body['client_surname'] ?? '') ?>">
        </div>
        <div class="mb-3">
            <label for="client_email" class="form-label">
                <?= $translator->translate('email'); ?>
            </label>
            <input type="text"
                   class="form-control form-control-lg"
                   name="client_email"
                   id="client_email"
                   placeholder="<?= $translator->translate('email'); ?>"
                   value="<?= Html::encode($body['client_email'] ?? '') ?>">
        </div>
        <div class="modal-header">
            <div class="btn-group">
                <button class="client_create_confirm btn btn-success" id="client_create_confirm" type="button">
                    <i class="bi bi-check-lg"></i>
                    <?= $translator->translate('submit'); ?>
                </button>
            </div>
        </div>
      </div>
    </form>
</div>
