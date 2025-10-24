<?php

namespace Tests\Unit\View\Components;

use App\View\Components\BrandedButton;
use Tests\TestCase;

class BrandedButtonTest extends TestCase
{
    public function test_constructor_sets_default_values()
    {
        $component = new BrandedButton();

        $this->assertEquals('primary', $component->variant);
        $this->assertEquals('md', $component->size);
        $this->assertEquals('button', $component->type);
        $this->assertFalse($component->disabled);
        $this->assertNull($component->href);
        $this->assertEquals([], $component->customAttributes);
    }

    public function test_constructor_accepts_custom_values()
    {
        $component = new BrandedButton(
            variant: 'secondary',
            size: 'lg',
            type: 'submit',
            disabled: true,
            href: '/test',
            attributes: ['data-test' => 'value']
        );

        $this->assertEquals('secondary', $component->variant);
        $this->assertEquals('lg', $component->size);
        $this->assertEquals('submit', $component->type);
        $this->assertTrue($component->disabled);
        $this->assertEquals('/test', $component->href);
        $this->assertEquals(['data-test' => 'value'], $component->customAttributes);
    }

    public function test_get_classes_returns_correct_primary_classes()
    {
        $component = new BrandedButton('primary', 'md');
        $classes = $component->getClasses();

        $this->assertEquals('btn btn-brand-primary', $classes);
    }

    public function test_get_classes_returns_correct_secondary_classes()
    {
        $component = new BrandedButton('secondary', 'sm');
        $classes = $component->getClasses();

        $this->assertEquals('btn btn-brand-secondary btn-sm', $classes);
    }

    public function test_get_classes_returns_correct_large_size_classes()
    {
        $component = new BrandedButton('primary', 'lg');
        $classes = $component->getClasses();

        $this->assertEquals('btn btn-brand-primary btn-lg', $classes);
    }

    public function test_get_classes_handles_standard_bootstrap_variants()
    {
        $variants = ['success', 'warning', 'danger'];
        
        foreach ($variants as $variant) {
            $component = new BrandedButton($variant);
            $classes = $component->getClasses();
            
            $this->assertStringContainsString("btn-{$variant}", $classes);
        }
    }

    public function test_get_classes_handles_outline_variants()
    {
        $component = new BrandedButton('outline-primary');
        $classes = $component->getClasses();

        $this->assertStringContainsString('btn-outline-primary', $classes);
    }

    public function test_get_classes_handles_custom_variants()
    {
        $component = new BrandedButton('custom-variant');
        $classes = $component->getClasses();

        $this->assertStringContainsString('btn-custom-variant', $classes);
    }

    public function test_get_custom_attributes_includes_disabled_when_disabled()
    {
        $component = new BrandedButton(disabled: true);
        $attributes = $component->getCustomAttributes();

        $this->assertArrayHasKey('disabled', $attributes);
        $this->assertEquals('disabled', $attributes['disabled']);
    }

    public function test_get_custom_attributes_includes_type_when_no_href()
    {
        $component = new BrandedButton(type: 'submit');
        $attributes = $component->getCustomAttributes();

        $this->assertArrayHasKey('type', $attributes);
        $this->assertEquals('submit', $attributes['type']);
    }

    public function test_get_custom_attributes_excludes_type_when_href_present()
    {
        $component = new BrandedButton(type: 'submit', href: '/test');
        $attributes = $component->getCustomAttributes();

        $this->assertArrayNotHasKey('type', $attributes);
    }

    public function test_get_custom_attributes_includes_custom_attributes()
    {
        $component = new BrandedButton(attributes: [
            'data-test' => 'value',
            'id' => 'test-button',
            'class' => 'extra-class'
        ]);
        $attributes = $component->getCustomAttributes();

        $this->assertEquals('value', $attributes['data-test']);
        $this->assertEquals('test-button', $attributes['id']);
        $this->assertEquals('extra-class', $attributes['class']);
    }

    public function test_get_custom_attributes_merges_disabled_with_custom_attributes()
    {
        $component = new BrandedButton(
            disabled: true,
            attributes: ['data-test' => 'value']
        );
        $attributes = $component->getCustomAttributes();

        $this->assertEquals('disabled', $attributes['disabled']);
        $this->assertEquals('value', $attributes['data-test']);
    }

    public function test_render_returns_correct_view()
    {
        $component = new BrandedButton();
        $view = $component->render();

        $this->assertInstanceOf(\Illuminate\View\View::class, $view);
        $this->assertEquals('components.branded-button', $view->getName());
    }
}