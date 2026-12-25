<?php

declare(strict_types=1);

namespace Drupal\yse_address_formatter\Plugin\Field\FieldFormatter;

use Drupal\address\AddressInterface;
use Drupal\Core\Field\Attribute\FieldFormatter;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;

/**
 * Shows an address, without the country if it is a home country.
 */
#[FieldFormatter(
  id: 'address_trim_by_homecountry',
  label: new TranslatableMarkup('Trim Homecountry off of Addresses'),
  field_types: ['address'],
)]
class AddressTrimByHomecountryFormatter extends AddressTrimFormatterBase {

  /**
   * {@inheritdoc}
   */
  public static function defaultSettings(): array {
    return ['countries' => ['US']] + parent::defaultSettings();
  }

  /**
   * {@inheritdoc}
   */
  public function settingsForm(array $form, FormStateInterface $form_state): array {
    $form = parent::settingsForm($form, $form_state);
    $form['countries'] = [
      '#type' => 'select',
      '#title' => $this->t('Home countries'),
      '#description' => $this->t('Addresses in these countries are shown without the country.'),
      '#options' => $this->countryRepository->getList(),
      '#default_value' => $this->getSetting('countries'),
      '#multiple' => TRUE,
      '#size' => 10,
      '#required' => TRUE,
      '#element_validate' => [[static::class, 'validateCountries']],
    ];
    return $form;
  }

  /**
   * Turns the selected countries into a plain list.
   */
  public static function validateCountries(array $element, FormStateInterface $form_state): void {
    $form_state->setValueForElement($element, array_values($element['#value']));
  }

  /**
   * {@inheritdoc}
   */
  public function settingsSummary(): array {
    $names = array_intersect_key($this->countryRepository->getList(), array_flip($this->getSetting('countries')));
    return [
      $this->t('Home countries: @countries', ['@countries' => implode(', ', $names)]),
    ];
  }

  /**
   * {@inheritdoc}
   */
  protected function isTrimmed(AddressInterface $address): bool {
    return in_array($address->getCountryCode(), $this->getSetting('countries'), TRUE);
  }

}
