<?php

declare(strict_types=1);

namespace WordPress\NanoGptAiProvider\WordPress {
    use WordPress\NanoGptAiProvider\Tests\WordPress\TestOptions;

    function update_option(string $name, string $value, ?bool $autoload = null): bool
    {
        ++TestOptions::$writes;
        TestOptions::$values[$name] = $value;
        return true;
    }

    function delete_option(string $name): bool
    {
        ++TestOptions::$writes;
        unset(TestOptions::$values[$name]);
        return true;
    }

    /**
     * @template T
     * @param T $value
     * @return T
     */
    function wp_unslash($value)
    {
        return $value;
    }

    function sanitize_text_field(string $value): string
    {
        return trim(strip_tags($value));
    }

    function esc_html__(string $message, string $domain): string
    {
        return $message;
    }

    /** @return never */
    function wp_die(string $message): void
    {
        throw new \DomainException($message);
    }
}

namespace WordPress\NanoGptAiProvider\Tests\WordPress {
    use PHPUnit\Framework\TestCase;
    use WordPress\NanoGptAiProvider\Metadata\NanoGptModelMetadata;
    use WordPress\NanoGptAiProvider\WordPress\DefaultModelPreferences;
    use WordPress\NanoGptAiProvider\WordPress\SettingsPage;

    class SavePreferencesTest extends TestCase
    {
        public function testInvalidFinalSelectionPreservesAllOptions(): void
        {
            $initial = [
                DefaultModelPreferences::TEXT_OPTION => 'old',
                DefaultModelPreferences::VISION_OPTION => 'vision',
                DefaultModelPreferences::IMAGE_OPTION => 'image',
            ];
            foreach (['gone', 'txt'] as $invalid) {
                TestOptions::$writes = 0;
                TestOptions::$values = $initial;
                try {
                    $this->submit(['nanogpt_text_model' => 'txt', 'nanogpt_vision_model' => '', 'nanogpt_image_model' => $invalid]);
                    self::fail('Invalid image preference accepted.');
                } catch (\DomainException $exception) {
                    self::assertSame(0, TestOptions::$writes);
                    self::assertSame($initial, TestOptions::$values);
                }
            }
        }

        public function testOmittedFieldsPreserveUnavailableImageAndVisionDefaults(): void
        {
            TestOptions::$values = [
                DefaultModelPreferences::IMAGE_OPTION => 'unavailable',
                DefaultModelPreferences::VISION_OPTION => 'txt',
            ];
            $this->submit(['nanogpt_text_model' => 'txt']);
            self::assertSame('unavailable', TestOptions::$values[DefaultModelPreferences::IMAGE_OPTION]);
            self::assertSame('txt', TestOptions::$values[DefaultModelPreferences::VISION_OPTION]);
            $this->submit(['nanogpt_image_model' => '']);
            self::assertArrayNotHasKey(DefaultModelPreferences::IMAGE_OPTION, TestOptions::$values);
            self::assertArrayHasKey(DefaultModelPreferences::TEXT_OPTION, TestOptions::$values);
        }

        public function testMalformedFieldCannotResetAnOption(): void
        {
            foreach ([['bad'], '<b></b>', null] as $malformed) {
                $initial = [DefaultModelPreferences::IMAGE_OPTION => 'old'];
                TestOptions::$writes = 0;
                TestOptions::$values = $initial;
                try {
                    $this->submit(['nanogpt_text_model' => 'txt', 'nanogpt_image_model' => $malformed]);
                    self::fail('Malformed selection accepted.');
                } catch (\DomainException $exception) {
                    self::assertSame(0, TestOptions::$writes);
                    self::assertSame($initial, TestOptions::$values);
                }
            }
        }

        public function testValidMixedSave(): void
        {
            TestOptions::$values = [DefaultModelPreferences::VISION_OPTION => 'vision'];
            $this->submit(['nanogpt_text_model' => 'txt', 'nanogpt_vision_model' => '', 'nanogpt_image_model' => 'img']);
            self::assertSame([
                DefaultModelPreferences::TEXT_OPTION => 'txt',
                DefaultModelPreferences::IMAGE_OPTION => 'img',
            ], TestOptions::$values);
        }

        /** @param array<string, mixed> $fields */
        private function submit(array $fields): void
        {
            $post = $_POST;
            $_POST = $fields;
            try {
                $method = new \ReflectionMethod(SettingsPage::class, 'applyModelSelections');
                if (PHP_VERSION_ID < 80100) {
                    $method->setAccessible(true);
                }
                $method->invoke(null, [
                    new NanoGptModelMetadata('txt', 'Text', [], [], false, 'Test', null, null, 'text'),
                    new NanoGptModelMetadata('img', 'Image', [], [], false, 'Test', null, null, 'image'),
                ]);
            } finally {
                $_POST = $post;
            }
        }
    }
}
