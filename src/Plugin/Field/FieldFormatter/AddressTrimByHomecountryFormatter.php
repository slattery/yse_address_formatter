<?php

declare(strict_types=1);

namespace Drupal\yse_address_formatter\Plugin\Field\FieldFormatter;

use Drupal\address\AddressInterface;
use Drupal\Core\Field\Attribute\FieldFormatter;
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
  protected function isTrimmed(AddressInterface $address): bool {
    return $address->getCountryCode() === 'US';
  }

}
