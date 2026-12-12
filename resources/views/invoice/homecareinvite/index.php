<?php

declare(strict_types=1);

use Yiisoft\Html\Html as H;

/**
 * @var list<array{invitation: App\Infrastructure\Persistence\HomeCareInvitation\HomeCareInvitation, address: string, status: string}> $rows
 * @var string $title
 * @var Yiisoft\Router\UrlGeneratorInterface $urlGenerator
 * @var Yiisoft\Translator\TranslatorInterface $translator
 */

echo H::tag('h1', H::encode($title), ['class' => 'h3 my-3']);
echo H::a(
    H::encode($translator->translate('homecare.invite.new')),
    $urlGenerator->generate('homecareinvite/streets'),
    ['class' => 'btn btn-primary btn-lg mb-3'],
);
echo H::openTag('table', ['class' => 'table table-striped']);
foreach ($rows as $row) {
    $invitation = $row['invitation'];
    echo H::tag('tr', implode('', [
        H::tag('td', H::encode($row['address'])),
        H::tag('td', H::encode($invitation->getClientName() . ' ' . $invitation->getClientSurname())),
        H::tag('td', H::encode($translator->translate($row['status']))),
        H::tag('td', H::a(
            H::encode($translator->translate('homecare.invite.open')),
            $urlGenerator->generate('homecareinvite/view', ['id' => $invitation->reqId()]),
            ['class' => 'btn btn-outline-primary btn-sm'],
        )),
    ]));
}
echo H::closeTag('table');
