/**
 * Branding utility for accessing system branding configuration
 */

interface BrandingColors {
    primary: string;
    secondary: string;
    accent: string;
    success: string;
    warning: string;
    error: string;
    neutral: string;
    background: string;
    text: string;
    border?: string;
    header?: string;
    footer?: string;
}

interface BrandingFonts {
    primary_font: string;
    heading_font: string;
    monospace_font?: string;
    base_font_size: number;
    heading_font_size: number;
    small_font_size: number;
    line_height: number;
    font_scale: number;
}

interface BrandingConfig {
    colors: BrandingColors;
    fonts: BrandingFonts;
    hasCustomBranding: boolean;
}

class BrandingManager {
    private config: BrandingConfig | null = null;
    private fallbackColors: BrandingColors = {
        primary: '#0066cc',
        secondary: '#666666',
        accent: '#0099ff',
        success: '#28a745',
        warning: '#ffc107',
        error: '#dc3545',
        neutral: '#6c757d',
        background: '#ffffff',
        text: '#000000',
        border: '#cccccc',
        header: '#f8f9fa',
        footer: '#f8f9fa',
    };

    private fallbackFonts: BrandingFonts = {
        primary_font: 'Arial',
        heading_font: 'Arial Bold',
        monospace_font: 'Courier New',
        base_font_size: 12,
        heading_font_size: 16,
        small_font_size: 10,
        line_height: 1.4,
        font_scale: 1.0,
    };

    /**
     * Initialize branding configuration from DOM
     */
    public init(): void {
        try {
            const configElement = document.getElementById('branding-config');
            if (configElement && configElement.textContent) {
                this.config = JSON.parse(configElement.textContent);
            }
        } catch (error) {
            console.warn('Failed to load branding configuration:', error);
            this.config = {
                colors: this.fallbackColors,
                fonts: this.fallbackFonts,
                hasCustomBranding: false,
            };
        }
    }

    /**
     * Get branding configuration
     */
    public getConfig(): BrandingConfig {
        if (!this.config) {
            this.init();
        }
        
        return this.config || {
            colors: this.fallbackColors,
            fonts: this.fallbackFonts,
            hasCustomBranding: false,
        };
    }

    /**
     * Get a specific color value
     */
    public getColor(colorName: keyof BrandingColors): string {
        const config = this.getConfig();
        return config.colors[colorName] || this.fallbackColors[colorName] || '#000000';
    }

    /**
     * Get all colors
     */
    public getColors(): BrandingColors {
        return this.getConfig().colors;
    }

    /**
     * Get font configuration
     */
    public getFonts(): BrandingFonts {
        return this.getConfig().fonts;
    }

    /**
     * Get a specific font value
     */
    public getFont(fontName: keyof BrandingFonts): string | number {
        const config = this.getConfig();
        return config.fonts[fontName] || this.fallbackFonts[fontName];
    }

    /**
     * Check if custom branding is applied
     */
    public hasCustomBranding(): boolean {
        return this.getConfig().hasCustomBranding;
    }

    /**
     * Apply branding colors to an element
     */
    public applyColors(element: HTMLElement, colorMap: Record<string, keyof BrandingColors>): void {
        const colors = this.getColors();
        
        Object.entries(colorMap).forEach(([cssProperty, colorName]) => {
            const colorValue = colors[colorName];
            if (colorValue) {
                element.style.setProperty(cssProperty, colorValue);
            }
        });
    }

    /**
     * Apply branding fonts to an element
     */
    public applyFonts(element: HTMLElement, fontMap: Record<string, keyof BrandingFonts>): void {
        const fonts = this.getFonts();
        
        Object.entries(fontMap).forEach(([cssProperty, fontName]) => {
            const fontValue = fonts[fontName];
            if (fontValue) {
                if (typeof fontValue === 'string') {
                    element.style.setProperty(cssProperty, fontValue);
                } else {
                    element.style.setProperty(cssProperty, `${fontValue}px`);
                }
            }
        });
    }

    /**
     * Generate CSS custom properties string
     */
    public generateCSSProperties(): string {
        const config = this.getConfig();
        let css = '';
        
        // Add color properties
        Object.entries(config.colors).forEach(([name, value]) => {
            css += `--color-${name}: ${value}; `;
        });
        
        // Add font properties
        css += `--font-primary: '${config.fonts.primary_font}'; `;
        css += `--font-heading: '${config.fonts.heading_font}'; `;
        css += `--font-scale: ${config.fonts.font_scale}; `;
        css += `--font-size-base: ${config.fonts.base_font_size}px; `;
        css += `--font-size-heading: ${config.fonts.heading_font_size}px; `;
        css += `--line-height: ${config.fonts.line_height}; `;
        
        return css.trim();
    }

    /**
     * Update CSS custom properties on document root
     */
    public updateRootProperties(): void {
        const root = document.documentElement;
        const config = this.getConfig();
        
        // Update color properties
        Object.entries(config.colors).forEach(([name, value]) => {
            root.style.setProperty(`--color-${name}`, value);
        });
        
        // Update font properties
        root.style.setProperty('--font-primary', `'${config.fonts.primary_font}'`);
        root.style.setProperty('--font-heading', `'${config.fonts.heading_font}'`);
        root.style.setProperty('--font-scale', config.fonts.font_scale.toString());
        root.style.setProperty('--font-size-base', `${config.fonts.base_font_size}px`);
        root.style.setProperty('--font-size-heading', `${config.fonts.heading_font_size}px`);
        root.style.setProperty('--line-height', config.fonts.line_height.toString());
    }

    /**
     * Create a branded element with specific styling
     */
    public createBrandedElement(
        tagName: string,
        options: {
            colors?: Record<string, keyof BrandingColors>;
            fonts?: Record<string, keyof BrandingFonts>;
            classes?: string[];
            attributes?: Record<string, string>;
        } = {}
    ): HTMLElement {
        const element = document.createElement(tagName);
        
        // Apply classes
        if (options.classes) {
            element.classList.add(...options.classes);
        }
        
        // Apply attributes
        if (options.attributes) {
            Object.entries(options.attributes).forEach(([key, value]) => {
                element.setAttribute(key, value);
            });
        }
        
        // Apply branding colors
        if (options.colors) {
            this.applyColors(element, options.colors);
        }
        
        // Apply branding fonts
        if (options.fonts) {
            this.applyFonts(element, options.fonts);
        }
        
        return element;
    }
}

// Create and export singleton instance
export const branding = new BrandingManager();

// Auto-initialize when DOM is ready
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => branding.init());
} else {
    branding.init();
}

// Export types for TypeScript users
export type { BrandingColors, BrandingFonts, BrandingConfig };