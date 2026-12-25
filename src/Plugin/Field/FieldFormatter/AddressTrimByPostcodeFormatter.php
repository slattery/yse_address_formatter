<?php

declare(strict_types=1);

namespace Drupal\yse_address_formatter\Plugin\Field\FieldFormatter;

use Drupal\address\AddressInterface;
use Drupal\Core\Field\Attribute\FieldFormatter;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;

/**
 * Shows only the street of addresses with a campus postcode.
 */
#[FieldFormatter(
  id: 'address_trim_by_postcode',
  label: new TranslatableMarkup('Trim by Postcode'),
  field_types: ['address'],
)]
class AddressTrimByPostcodeFormatter extends AddressTrimFormatterBase {

  /**
   * {@inheritdoc}
   */
  public static function defaultSettings(): array {
    return [
      'country' => 'US',
      'postcodes' => ['06510', '06511', '06515', '06519'],
    ] + parent::defaultSettings();
  }

  /**
   * {@inheritdoc}
   */
  public function settingsForm(array $form, FormStateInterface $form_state): array {
    $form = parent::settingsForm($form, $form_state);
    $form['country'] = [
      '#type' => 'select',
      '#title' => $this->t('Home country'),
      '#description' => $this->t('The country of the postcodes below. It is left out of all addresses.'),
      '#options' => $this->countryRepository->getList(),
      '#default_value' => $this->getSetting('country'),
      '#required' => TRUE,
    ];
    $form['postcodes'] = [
      '#type' => 'textarea',
      '#title' => $this->t('Postcodes'),
      '#description' => $this->t('Addresses with these postcodes show only the first address line. Enter one postcode per line. A five-digit ZIP code also matches its longer forms, such as 06511-1234.'),
      '#default_value' => implode("\n", $this->getSetting('postcodes')),
      '#required' => TRUE,
      '#element_validate' => [[static::class, 'validatePostcodes']],
    ];
    return $form;
  }

  /**
   * Turns the text into a list of postcodes.
   */
  public static function validatePostcodes(array $element, FormStateInterface $form_state): void {
    $postcodes = array_map('trim', preg_split('/[\r\n,]+/', $element['#value']));
    $postcodes = array_filter($postcodes, fn (string $postcode) => $postcode !== '');
    $form_state->setValueForElement($element, array_values(array_unique($postcodes)));
  }

  /**
   * {@inheritdoc}
   */
  public function settingsSummary(): array {
    $country = $this->getSetting('country');
    return [
      $this->t('Home country: @country', ['@country' => $this->countryRepository->getList()[$country] ?? $country]),
      $this->t('Postcodes: @postcodes', ['@postcodes' => implode(', ', $this->getSetting('postcodes'))]),
    ];
  }

  /**
   * {@inheritdoc}
   */
  protected function viewElement(AddressInterface $address, $langcode): array {
    $element = parent::viewElement($address, $langcode);
    $element['#show_country'] = !$this->isHomeCountry($address);
    return $element;
  }

  /**
   * {@inheritdoc}
   */
  protected function isTrimmed(AddressInterface $address): bool {
    if (!$this->isHomeCountry($address)) {
      return FALSE;
    }
    $postcode = trim($address->getPostalCode(), ' ');
    foreach ($this->getSetting('postcodes') as $match) {
      // The longer form of a ZIP code has a dash and four more digits.
      if ($postcode === $match || str_starts_with($postcode, "$match-")) {
        return TRUE;
      }
    }
    return FALSE;
  }

  /**
   * Checks whether an address is in the home country.
   */
  protected function isHomeCountry(AddressInterface $address): bool {
    return $address->getCountryCode() === $this->getSetting('country');
  }

}
