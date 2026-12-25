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
    $element['#street'] = $this->capitalize($element['#address_line1']);
    $element['#city'] = $this->capitalize($element['#locality']);
    return $element;
  }

  /**
   * Raises the first letter of each word, and leaves other letters as they are.
   *
   * A letter after a number or an apostrophe does not start a word, as in "2nd"
   * and "McDonald's".
   */
  protected function capitalize(string $text): string {
    return preg_replace_callback(
      '/(?<![\p{L}\p{M}\p{N}\'’])\p{Ll}/u',
      fn (array $match) => mb_strtoupper($match[0]),
      $text,
    ) ?? $text;
  }

}
