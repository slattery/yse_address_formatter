<?php

declare(strict_types=1);

namespace Drupal\Tests\yse_address_formatter\Kernel;

use Drupal\KernelTests\KernelTestBase;
use Drupal\Tests\user\Traits\UserCreationTrait;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Symfony\Component\HttpFoundation\Request;

/**
 * Tests the module's help page and help topic.
 */
#[Group('yse_address_formatter')]
#[RunTestsInSeparateProcesses]
class HelpTest extends KernelTestBase {

  use UserCreationTrait;

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'system',
    'user',
    'help',
    'field',
    'address',
    'field_ui',
    'yse_address_formatter',
  ];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installEntitySchema('user');
    $this->installConfig(['system', 'user']);
    $this->setUpCurrentUser([], ['access help pages']);
  }

  /**
   * Requests a page and returns its HTML.
   */
  protected function getPage(string $path): string {
    $response = $this->container->get('http_kernel')->handle(Request::create($path));
    $this->assertSame(200, $response->getStatusCode());
    return (string) $response->getContent();
  }

  /**
   * Tests that the help page links to the help topic.
   */
  public function testHelpPage(): void {
    $this->assertStringContainsString(
      'href="/admin/help/topic/yse_address_formatter.trim"',
      $this->getPage('/admin/help/yse_address_formatter'),
    );
  }

  /**
   * Tests that the help topic names the formatters as the site does.
   */
  public function testHelpTopic(): void {
    $html = $this->getPage('/admin/help/topic/yse_address_formatter.trim');
    $this->assertStringContainsString('Showing shorter addresses', $html);
    $this->assertStringContainsString('href="/admin/help/topic/field_ui.manage_display"', $html);
    foreach (['address_trim_by_postcode', 'address_trim_by_homecountry'] as $id) {
      $formatter = $this->container->get('plugin.manager.field.formatter')->getDefinition($id);
      $this->assertStringContainsString('<em>' . $formatter['label'] . '</em>', $html);
    }
  }

}
