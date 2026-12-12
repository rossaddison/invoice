<?php

declare(strict_types=1);

use App\Invoice\Setting\LocalePolicy;
use Yiisoft\Html\Html as H;
use Yiisoft\Html\Tag\Option;

/**
 * @var App\Invoice\Setting\SettingRepository $s
 * @var Yiisoft\Translator\TranslatorInterface $translator
 * @var Yiisoft\Router\UrlGeneratorInterface $urlGenerator
 * @var array $body
 * @var list<string> $locale_keys the languages the site can serve, as they appear in the URL
 * @var list<string> $enabled_locales the ones ticked
 */

$colMd8 = ['class' => 'col-12 col-md-8 offset-md-2'];
$formGroup = ['class' => 'mb-3'];

/** A yes/no switch that saves '1' or '0'. */
$switch = static function (string $key, string $labelKey) use ($s, $translator, $formGroup): void {
    $name = 'settings[' . $key . ']';
    echo H::openTag('div', $formGroup);
    echo H::openTag('label', ['for' => $name, 'class' => 'form-label']);
    echo $translator->translate($labelKey);
    echo $s->infoIcon($key);
    echo H::closeTag('label');
    echo H::openTag('select', ['name' => $name, 'id' => $name, 'class' => 'form-select']);
    echo new Option()->value('0')->content($translator->translate('no'));
    echo new Option()->value('1')->selected($s->getSetting($key) === '1')->content($translator->translate('yes'));
    echo H::closeTag('select');
    echo H::closeTag('div');
};

echo H::openTag('div', ['class' => 'row']); //1
 echo H::openTag('div', $colMd8); //2
  echo H::openTag('div', ['class' => 'card']); //3
   echo H::openTag('div', ['class' => 'card-header']); //4
    echo $translator->translate('security.locales.title');
   echo H::closeTag('div'); //4
   echo H::openTag('div', ['class' => 'card-body']); //4
    echo H::tag('p', $translator->translate('security.locales.description'), ['class' => 'text-muted']);
    $switch(LocalePolicy::NOFOLLOW_SETTING, 'security.locale.links.nofollow');
    $switch(LocalePolicy::RESTRICT_SETTING, 'security.restrict.locales');

    echo H::openTag('div', $formGroup); //5
     echo H::tag('label', $translator->translate('security.enabled.locales'), ['class' => 'form-label']);
     echo $s->infoIcon(LocalePolicy::ENABLED_SETTING);
     echo H::tag('p', $translator->translate('security.enabled.locales.description'), ['class' => 'text-muted']);
     // Fallback so unticking every box still submits the key: without it the saved list would stay as it was.
     echo H::openTag('input', ['type' => 'hidden', 'name' => 'settings[' . LocalePolicy::ENABLED_SETTING . '][]', 'value' => '']);
     echo H::openTag('div', ['class' => 'row']); //6
      foreach ($locale_keys as $localeKey) {
       $inputId = 'security-locale-' . $localeKey;
       $display = class_exists(\Locale::class) ? \Locale::getDisplayName($localeKey, 'en') : '';
       $name = is_string($display) ? $display : '';
       echo H::openTag('div', ['class' => 'col-6 col-md-4']); //7
        echo H::openTag('div', ['class' => 'form-check']); //8
         echo H::openTag('input', [
          'type' => 'checkbox',
          'class' => 'form-check-input',
          'id' => $inputId,
          'name' => 'settings[' . LocalePolicy::ENABLED_SETTING . '][]',
          'value' => $localeKey,
          'checked' => in_array($localeKey, $enabled_locales, true) ? 'checked' : null,
         ]);
         echo H::openTag('label', ['class' => 'form-check-label', 'for' => $inputId]);
          echo H::encode($name !== '' ? $name . ' (' . $localeKey . ')' : $localeKey);
         echo H::closeTag('label');
        echo H::closeTag('div'); //8
       echo H::closeTag('div'); //7
      }
     echo H::closeTag('div'); //6
    echo H::closeTag('div'); //5
   echo H::closeTag('div'); //4
  echo H::closeTag('div'); //3
 echo H::closeTag('div'); //2
echo H::closeTag('div'); //1
