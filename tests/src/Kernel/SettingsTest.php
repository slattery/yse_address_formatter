<?php

declare(strict_types=1);

namespace Drupal\Tests\yse_address_formatter\Kernel;

use Drupal\Core\Entity\Entity\EntityViewDisplay;
use Drupal\Core\Field\FormatterInterface;
use Drupal\Core\Form\FormInterface;
use Drupal\Core\Form\FormState;
use Drupal\Core\Form\FormStateInterface;
use Drupal\field\Entity\FieldConfig;
use Drupal\field\Entity\FieldStorageConfig;
use Drupal\KernelTests\KernelTestBase;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests the settings of the two address formatters.
 */
#[Group('yse_address_formatter')]
#[RunTestsInSeparateProcesses]
class SettingsTest extends KernelTestBase implements FormInterface {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'system',
    'user',
    'field',
    'address',
    'entity_test',
    'yse_address_formatter',
  ];

  /**
   * The formatter whose settings form is tested.
   */
  protected FormatterInterface $formatter;

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installEntitySchema('user');
    $this->installEntitySchema('entity_test');
    $this->installConfig(['system', 'address']);
    FieldStorageConfig::create([
      'field_name' => 'field_address',
      'entity_type' => 'entity_test',
      'type' => 'address',
    ])->save();
    FieldConfig::create([
      'field_name' => 'field_address',
      'entity_type' => 'entity_test',
      'bundle' => 'entity_test',
    ])->save();
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId(): string {
    return 'yse_address_formatter_test';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state): array {
    return $this->formatter->settingsForm($form, $form_state);
  }

  /**
   * {@inheritdoc}
   */
  public function validateForm(array &$form, FormStateInterface $form_state): void {}

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state): void {}

  /**
   * Saves a display, which also checks the settings against the schema.
   */
  protected function saveDisplay(string $id, array $settings = []): void {
    $display = EntityViewDisplay::load('entity_test.entity_test.default') ?? EntityViewDisplay::create([
      'targetEntityType' => 'entity_test',
      'bundle' => 'entity_test',
      'mode' => 'default',
      'status' => TRUE,
    ]);
    $display->setComponent('field_address', ['type' => $id, 'settings' => $settings])->save();
    $this->formatter = $display->getRenderer('field_address');
  }

  /**
   * Submits the settings form and returns the values.
   */
  protected function submitSettings(array $values): array {
    $form_state = (new FormState())->setValues($values);
    $this->container->get('form_builder')->submitForm($this, $form_state);
    $this->assertSame([], $form_state->getErrors());
    return array_intersect_key($form_state->getValues(), $this->formatter->defaultSettings());
  }

  /**
   * Tests the settings of "Trim by Postcode".
   */
  public function testPostcode(): void {
    $this->saveDisplay('address_trim_by_postcode');
    $this->assertSame([
      'Home country: United States',
      'Postcodes: 06510, 06511, 06515, 06519',
    ], array_map('strval', $this->formatter->settingsSummary()));

    $settings = $this->submitSettings(['country' => 'GB', 'postcodes' => " SW1A 1AA\r\n\r\nN1, N2\nN1"]);
    $this->assertSame(['country' => 'GB', 'postcodes' => ['SW1A 1AA', 'N1', 'N2']], $settings);
    $this->saveDisplay('address_trim_by_postcode', $settings);
    $this->assertSame('Postcodes: SW1A 1AA, N1, N2', (string) $this->formatter->settingsSummary()[1]);
  }

  /**
   * Tests the settings of "Trim Homecountry off of Addresses".
   */
  public function testHomeCountry(): void {
    $this->saveDisplay('address_trim_by_homecountry');
    $this->assertSame(['Home countries: United States'], array_map('strval', $this->formatter->settingsSummary()));

    $settings = $this->submitSettings(['countries' => ['CA', 'US']]);
    $this->assertSame(['countries' => ['CA', 'US']], $settings);
    $this->saveDisplay('address_trim_by_homecountry', $settings);
    $this->assertSame('Home countries: Canada, United States', (string) $this->formatter->settingsSummary()[0]);
  }

}
