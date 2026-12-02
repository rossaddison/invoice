<?php

declare(strict_types=1);

namespace App\Invoice\Inv\Widget;

use Yiisoft\Translator\TranslatorInterface;

/**
 * The translated words one HomeCare card uses, gathered once per page so each card does not translate them again.
 */
final readonly class HomeCareCardLabels
{
    public function __construct(
        public string $postcode,
        public string $street,
        public string $houseNumber,
        public string $pullPoint,
        public string $noDwelling,
        public string $map,
        public string $setGps,
        public string $refreshGps,
        public string $confirmReplaceGps,
        public string $viewInvoice,
        public string $gpsReading,
        public string $gpsDenied,
        public string $gpsUnavailable,
        public string $gpsUnsupported,
        public string $gpsNetwork,
        public string $notSet,
    ) {
    }

    public static function fromTranslator(TranslatorInterface $translator): self
    {
        return new self(
            postcode: $translator->translate('dwelling.postcode'),
            street: $translator->translate('dwelling.family'),
            houseNumber: $translator->translate('dwelling.house.number'),
            pullPoint: $translator->translate('dwelling.pull.point'),
            noDwelling: $translator->translate('homecare.card.no.dwelling'),
            map: $translator->translate('homecare.card.map'),
            setGps: $translator->translate('dwelling.gps.set'),
            refreshGps: $translator->translate('dwelling.gps.refresh'),
            confirmReplaceGps: $translator->translate('dwelling.gps.confirm.replace'),
            viewInvoice: $translator->translate('view'),
            gpsReading: $translator->translate('dwelling.gps.reading'),
            gpsDenied: $translator->translate('dwelling.gps.denied'),
            gpsUnavailable: $translator->translate('dwelling.gps.unavailable'),
            gpsUnsupported: $translator->translate('dwelling.gps.unsupported'),
            gpsNetwork: $translator->translate('dwelling.gps.network'),
            notSet: $translator->translate('not.set'),
        );
    }
}
