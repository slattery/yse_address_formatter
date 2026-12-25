<?php

declare(strict_types=1);

namespace Drupal\yse_address_formatter\Plugin\Field\FieldFormatter;

use Drupal\address\AddressInterface;
use Drupal\address\Plugin\Field\FieldFormatter\AddressPlainFormatter;

/**
 * Base class for formatters that leave out parts of an address.
 *
 * The formatter's ID is also the name of its theme hook.
 */
abstract class AddressTrimFormatterBase extends AddressPlainFormatter {

  /**
   * Decides whether to leave out parts of an address.
   */
  abstract protected function isTrimmed(AddressInterface $address): bool;

  /**
   * {@inheritdoc}
   */
  protected function viewElement(AddressInterface $address, $langcode): array {
    $element = parent::viewElement($address, $langcode);
    $element['#theme'] = $this->getPluginId();
    $element['#trim'] = $this->isTrimmed($address);
    // The templates print the city as text, but in some countries it is an
    // array with a code and a name.
    if (is_array($element['#locality'])) {
      $element['#locality'] = $element['#locality']['code'];
    }
    return $element;
  }

}
