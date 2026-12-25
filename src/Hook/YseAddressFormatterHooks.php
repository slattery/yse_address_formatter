<?php

declare(strict_types=1);

namespace Drupal\yse_address_formatter\Hook;

use Drupal\Core\Hook\Attribute\Hook;
use Drupal\Core\Routing\RouteMatchInterface;
use Drupal\Core\StringTranslation\StringTranslationTrait;
use Drupal\Core\Url;

/**
 * Hook implementations for yse_address_formatter.
 */
class YseAddressFormatterHooks {

  use StringTranslationTrait;

  /**
   * Implements hook_help().
   */
  #[Hook('help')]
  public function help(string $route_name, RouteMatchInterface $route_match): ?string {
    if ($route_name !== 'help.page.yse_address_formatter') {
      return NULL;
    }
    $topic = Url::fromRoute('help.help_topic', ['id' => 'yse_address_formatter.trim']);
    return '<h2>' . $this->t('About') . '</h2>'
      . '<p>' . $this->t('The YSE Trim Address Formatters module provides address formatters that leave out the parts local readers do not need. See <a href=":topic">Showing shorter addresses</a> for details.', [':topic' => $topic->toString()]) . '</p>';
  }

}
