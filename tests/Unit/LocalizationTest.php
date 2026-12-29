<?php

namespace Tests\Unit;

use Illuminate\Filesystem\Filesystem;
use Illuminate\Translation\FileLoader;
use Illuminate\Translation\Translator;
use PHPUnit\Framework\TestCase;

class LocalizationTest extends TestCase
{
    private function translator(string $locale): Translator
    {
        $loader = new FileLoader(new Filesystem(), dirname(__DIR__, 2).'/lang');
        $translator = new Translator($loader, $locale);
        $translator->setFallback('en');
        return $translator;
    }

    public function test_chinese_interface_and_parameterized_messages(): void
    {
        $lang = $this->translator('zh_CN');
        $this->assertSame('工作台', $lang->get('Dashboard'));
        $this->assertSame('商品', $lang->get('Product'));
        $this->assertSame('会计', $lang->get('Accounting'));
        $this->assertSame('网页', $lang->get('Pages'));
        $this->assertSame('待办任务', $lang->get('Tasks'));
        $this->assertSame('显示 2 项，共 5 项任务。', $lang->get(
            'Showing :shown out of :total tasks.', ['shown' => 2, 'total' => 5]
        ));
        $this->assertSame('请填写名称。', $lang->get('validation.required', ['attribute' => '名称']));
        $this->assertSame('账号或密码不正确。', $lang->get('auth.failed'));
    }

    public function test_english_fallback_preserves_original_text(): void
    {
        $lang = $this->translator('en');
        $this->assertSame('Dashboard', $lang->get('Dashboard'));
        $this->assertSame('Product', $lang->get('Product'));
        $this->assertSame('Showing 2 out of 5 tasks.', $lang->get(
            'Showing :shown out of :total tasks.', ['shown' => 2, 'total' => 5]
        ));
        $this->assertSame('These credentials do not match our records.', $lang->get('auth.failed'));
    }

    public function test_catalog_keeps_english_placeholders(): void
    {
        $catalog = json_decode(file_get_contents(dirname(__DIR__, 2).'/lang/zh_CN.json'), true, 512, JSON_THROW_ON_ERROR);
        foreach ($catalog as $source => $translated) {
            preg_match_all('/(?<![A-Za-z0-9]):[A-Za-z_][A-Za-z0-9_]*/', $source, $sourceMatches);
            preg_match_all('/(?<![A-Za-z0-9]):[A-Za-z_][A-Za-z0-9_]*/', $translated, $translatedMatches);
            sort($sourceMatches[0]);
            sort($translatedMatches[0]);
            $this->assertSame($sourceMatches[0], $translatedMatches[0], $source);
        }
    }
}
