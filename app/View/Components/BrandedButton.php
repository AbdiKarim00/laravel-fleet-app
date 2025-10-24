<?php

namespace App\View\Components;

use Illuminate\View\Component;

class BrandedButton extends Component
{
    public string $variant;
    public string $size;
    public string $type;
    public bool $disabled;
    public ?string $href;
    public array $customAttributes;

    public function __construct(
        string $variant = 'primary',
        string $size = 'md',
        string $type = 'button',
        bool $disabled = false,
        ?string $href = null,
        array $attributes = []
    ) {
        $this->variant = $variant;
        $this->size = $size;
        $this->type = $type;
        $this->disabled = $disabled;
        $this->href = $href;
        $this->customAttributes = $attributes;
    }

    /**
     * Get the CSS classes for the button.
     */
    public function getClasses(): string
    {
        $classes = ['btn'];
        
        // Add variant class
        switch ($this->variant) {
            case 'primary':
                $classes[] = 'btn-brand-primary';
                break;
            case 'secondary':
                $classes[] = 'btn-brand-secondary';
                break;
            case 'success':
                $classes[] = 'btn-success';
                break;
            case 'warning':
                $classes[] = 'btn-warning';
                break;
            case 'danger':
                $classes[] = 'btn-danger';
                break;
            case 'outline-primary':
                $classes[] = 'btn-outline-primary';
                break;
            default:
                $classes[] = 'btn-' . $this->variant;
        }
        
        // Add size class
        switch ($this->size) {
            case 'sm':
                $classes[] = 'btn-sm';
                break;
            case 'lg':
                $classes[] = 'btn-lg';
                break;
            // 'md' is default, no additional class needed
        }
        
        return implode(' ', $classes);
    }

    /**
     * Get additional attributes for the button.
     */
    public function getCustomAttributes(): array
    {
        $attrs = $this->customAttributes;
        
        if ($this->disabled) {
            $attrs['disabled'] = 'disabled';
        }
        
        if (!$this->href) {
            $attrs['type'] = $this->type;
        }
        
        return $attrs;
    }

    /**
     * Get the view / contents that represent the component.
     */
    public function render()
    {
        return view('components.branded-button');
    }
    
    /**
     * Get the data that should be available to the view.
     */
    public function data()
    {
        return [
            'href' => $this->href,
            'classes' => $this->getClasses(),
            'customAttributes' => $this->getCustomAttributes(),
        ];
    }
}