<?php

declare(strict_types=1);

namespace Drupal\Tests\yse_address_formatter\Kernel;

use Drupal\KernelTests\KernelTestBase;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests installing and uninstalling the module.
 */
#[Group('yse_address_formatter')]
#[RunTestsInSeparateProcesses]
class InstallTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['system', 'user'];

  /**
   * Tests that the module installs with its dependencies and uninstalls.
   */
  public function testInstallUninstall(): void {
    $this->installEntitySchema('user');
    $this->installSchema('user', ['users_data']);

    $this->container->get('module_installer')->install(['yse_address_formatter']);
    $this->assertTrue(\Drupal::moduleHandler()->moduleExists('yse_address_formatter'));
    $this->assertTrue(\Drupal::moduleHandler()->moduleExists('address'));

    \Drupal::service('module_installer')->uninstall(['yse_address_formatter']);
    $this->assertFalse(\Drupal::moduleHandler()->moduleExists('yse_address_formatter'));
  }

}
