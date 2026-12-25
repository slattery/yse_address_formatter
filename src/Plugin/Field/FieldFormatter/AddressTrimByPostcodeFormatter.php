<?php

declare(strict_types=1);

namespace Drupal\yse_address_formatter\Plugin\Field\FieldFormatter;

use Drupal\address\AddressInterface;
use Drupal\Core\Field\Attribute\FieldFormatter;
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
  protected function isTrimmed(AddressInterface $address): bool {
    return in_array($address->getPostalCode(), ['06510', '06511', '06515', '06519'], TRUE);
  }

}
