<?php

declare(strict_types=1);

namespace Drupal\Tests\yse_address_formatter\Kernel;

use Drupal\entity_test\Entity\EntityTest;
use Drupal\field\Entity\FieldConfig;
use Drupal\field\Entity\FieldStorageConfig;
use Drupal\KernelTests\KernelTestBase;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests the output of the two address formatters.
 */
#[Group('yse_address_formatter')]
#[RunTestsInSeparateProcesses]
class FormatterTest extends KernelTestBase {

  /**
   * An address on campus.
   */
  protected const CAMPUS = [
    'country_code' => 'US',
    'administrative_area' => 'CT',
    'locality' => 'New Haven',
    'postal_code' => '06511',
    'address_line1' => '100 main st',
    'address_line2' => 'Room 2',
    'given_name' => 'Ann',
    'organization' => 'Yale',
  ];

  /**
   * An address outside the US.
   */
  protected const LONDON = [
    'country_code' => 'GB',
    'locality' => 'London',
    'postal_code' => 'SW1A 1AA',
    'address_line1' => '10 downing street',
  ];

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
      'cardinality' => -1,
    ])->save();
    FieldConfig::create([
      'field_name' => 'field_address',
      'entity_type' => 'entity_test',
      'bundle' => 'entity_test',
    ])->save();
  }

  /**
   * Renders one address.
   *
   * @param string $formatter
   *   The formatter's ID, without "address_trim_by_".
   * @param array $address
   *   The address.
   * @param array $settings
   *   The formatter's settings.
   *
   * @return string
   *   The HTML inside the wrapper, without extra white space.
   */
  protected function renderAddress(string $formatter, array $address, array $settings = []): string {
    $build = EntityTest::create(['field_address' => [$address]])
      ->get('field_address')
      ->view(['type' => "address_trim_by_$formatter", 'settings' => $settings]);
    $this->assertSame("address_trim_by_$formatter", $build['#formatter']);
    $html = (string) $this->container->get('renderer')->renderInIsolation($build[0]);
    $html = trim(preg_replace(['/\s+/', '/ ?<br> ?/'], [' ', '<br>'], $html));
    $this->assertMatchesRegularExpression('@^<span class="address" translate="no">.*</span>$@', $html);
    return trim(substr($html, strlen('<span class="address" translate="no">'), -strlen('</span>')));
  }

  /**
   * Tests that campus addresses are trimmed to the street.
   */
  public function testPostcode(): void {
    foreach (['06510', '06511', '06515', '06519'] as $postcode) {
      $this->assertSame('100 Main St', $this->renderAddress('postcode', ['postal_code' => $postcode] + self::CAMPUS));
    }
    $this->assertSame('100 Main St<br>Room 2<br>New Haven, CT, 06520<br>', $this->renderAddress('postcode', ['postal_code' => '06520'] + self::CAMPUS));
    $this->assertStringEndsWith('<br>United Kingdom', $this->renderAddress('postcode', self::LONDON));
  }

  /**
   * Tests that a campus address without a first line shows nothing.
   */
  public function testPostcodeWithoutStreet(): void {
    $this->assertSame('', $this->renderAddress('postcode', ['address_line1' => ''] + self::CAMPUS));
  }

  /**
   * Tests that the country is left out for US addresses only.
   */
  public function testHomeCountry(): void {
    $this->assertSame('100 Main St<br>Room 2<br>New Haven, CT, 06511<br>', $this->renderAddress('homecountry', self::CAMPUS));
    $this->assertStringEndsWith('<br>United Kingdom', $this->renderAddress('homecountry', self::LONDON));
  }

  /**
   * Tests countries where Address handles the city as a subdivision.
   */
  public function testCityAsSubdivision(): void {
    $addresses = [
      'Grasse' => ['country_code' => 'FR', 'postal_code' => '06130'],
      'Campinas' => ['country_code' => 'BR', 'administrative_area' => 'SP'],
      'Xicheng Qu' => ['country_code' => 'CN', 'administrative_area' => 'BJ'],
    ];
    foreach (['postcode', 'homecountry'] as $formatter) {
      foreach ($addresses as $city => $address) {
        $this->assertStringContainsString("<br>$city, ", $this->renderAddress($formatter, [
          'locality' => $city,
          'address_line1' => '1 A',
        ] + $address));
      }
    }
  }

  /**
   * Tests that markup in an address is shown as text.
   */
  public function testUnsafeMarkup(): void {
    foreach (['postcode', 'homecountry'] as $formatter) {
      $html = $this->renderAddress($formatter, [
        'address_line1' => '<script>1</script> & a',
        'locality' => '<img src=x>',
        'postal_code' => '<i>1',
      ] + self::CAMPUS);
      $this->assertStringContainsStringIgnoringCase('&lt;script&gt;1&lt;/script&gt; &amp; A', $html);
      $this->assertStringContainsStringIgnoringCase('&lt;img src=x&gt;, CT, &lt;i&gt;1', $html);
      $this->assertStringNotContainsStringIgnoringCase('<script', $html);
      $this->assertStringNotContainsStringIgnoringCase('<i', $html);
    }
  }

  /**
   * Tests that theme suggestions name the entity type, bundle and field.
   */
  public function testThemeSuggestions(): void {
    $item = EntityTest::create(['field_address' => [self::CAMPUS]])->get('field_address')->first();
    foreach (['address_trim_by_postcode', 'address_trim_by_homecountry'] as $hook) {
      $suggestions = $this->container->get('module_handler')->invoke('yse_address_formatter', "theme_suggestions_$hook", [
        [
          'theme_hook_original' => $hook,
          'address' => $item,
          'view_mode' => 'a.b',
        ],
      ]);
      $this->assertSame([
        "{$hook}__entity_test__a_b",
        "{$hook}__entity_test__entity_test",
        "{$hook}__entity_test__entity_test__a_b",
        "{$hook}__field_address",
        "{$hook}__entity_test__field_address",
        "{$hook}__entity_test__field_address__entity_test",
      ], $suggestions);
    }
  }

}
