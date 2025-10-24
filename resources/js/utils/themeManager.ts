/**
 * Theme Manager Utility
 * Handles theme initialization, switching, and persistence
 */

export type ThemeMode = 'light' | 'dark' | 'system';

export class ThemeManager {
  private static instance: ThemeManager;
  private currentTheme: ThemeMode = 'system';
  private mediaQuery: MediaQueryList | null = null;
  private listeners: Set<(theme: ThemeMode) => void> = new Set();

  private constructor() {
    if (typeof window !== 'undefined') {
      this.mediaQuery = window.matchMedia('(prefers-color-scheme: dark)');
      this.initialize();
    }
  }

  public static getInstance(): ThemeManager {
    if (!ThemeManager.instance) {
      ThemeManager.instance = new ThemeManager();
    }
    return ThemeManager.instance;
  }

  /**
   * Initialize theme on application startup
   */
  private initialize(): void {
    // Get saved theme or default to system
    const savedTheme = this.getSavedTheme();
    this.currentTheme = savedTheme;

    // Apply theme immediately without transition
    this.disableTransitions();
    this.applyTheme(savedTheme);

    // Re-enable transitions after a brief delay
    setTimeout(() => {
      this.enableTransitions();
    }, 100);

    // Listen for system theme changes
    if (this.mediaQuery) {
      this.mediaQuery.addEventListener('change', this.handleSystemThemeChange.bind(this));
    }

    // Listen for storage changes (theme changed in another tab)
    window.addEventListener('storage', this.handleStorageChange.bind(this));
  }

  /**
   * Get the currently active theme
   */
  public getCurrentTheme(): ThemeMode {
    return this.currentTheme;
  }

  /**
   * Get the effective theme (resolves 'system' to actual theme)
   */
  public getEffectiveTheme(): 'light' | 'dark' {
    if (this.currentTheme === 'system') {
      return this.getSystemTheme();
    }
    return this.currentTheme;
  }

  /**
   * Set the theme
   */
  public setTheme(theme: ThemeMode): void {
    this.currentTheme = theme;
    this.applyTheme(theme);
    this.saveTheme(theme);
    this.notifyListeners(theme);
  }

  /**
   * Toggle between light and dark themes
   */
  public toggleTheme(): void {
    const currentEffective = this.getEffectiveTheme();
    const newTheme: ThemeMode = currentEffective === 'light' ? 'dark' : 'light';
    this.setTheme(newTheme);
  }

  /**
   * Add a listener for theme changes
   */
  public addListener(callback: (theme: ThemeMode) => void): () => void {
    this.listeners.add(callback);
    return () => this.listeners.delete(callback);
  }

  /**
   * Apply theme to the document
   */
  private applyTheme(theme: ThemeMode): void {
    if (typeof window === 'undefined') return;

    const root = document.documentElement;
    const body = document.body;

    // Remove existing theme classes and attributes
    root.classList.remove('light-theme', 'dark-theme');
    body.classList.remove('light-theme', 'dark-theme');
    root.removeAttribute('data-theme');

    if (theme === 'system') {
      // Apply system preference immediately for better UX
      const systemTheme = this.getSystemTheme();
      root.classList.add(`${systemTheme}-theme`);
      body.classList.add(`${systemTheme}-theme`);
      root.setAttribute('data-theme', systemTheme);
    } else {
      // Apply explicit theme
      root.classList.add(`${theme}-theme`);
      body.classList.add(`${theme}-theme`);
      root.setAttribute('data-theme', theme);
    }

    // Update meta theme-color for mobile browsers
    this.updateMetaThemeColor(this.getEffectiveTheme());
  }

  /**
   * Get the system's preferred color scheme
   */
  private getSystemTheme(): 'light' | 'dark' {
    if (typeof window === 'undefined') return 'light';

    if (this.mediaQuery) {
      return this.mediaQuery.matches ? 'dark' : 'light';
    }

    // Fallback for older browsers
    return window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
  }

  /**
   * Handle system theme changes
   */
  private handleSystemThemeChange(_event: MediaQueryListEvent): void {
    if (this.currentTheme === 'system') {
      this.applyTheme('system');
      this.notifyListeners('system');
    }
  }

  /**
   * Handle storage changes from other tabs
   */
  private handleStorageChange(event: StorageEvent): void {
    if (event.key === 'theme' && event.newValue) {
      const newTheme = event.newValue as ThemeMode;
      if (this.isValidTheme(newTheme) && newTheme !== this.currentTheme) {
        this.currentTheme = newTheme;
        this.applyTheme(newTheme);
        this.notifyListeners(newTheme);
      }
    }
  }

  /**
   * Save theme to localStorage
   */
  private saveTheme(theme: ThemeMode): void {
    if (typeof window !== 'undefined') {
      localStorage.setItem('theme', theme);
    }
  }

  /**
   * Get saved theme from localStorage
   */
  private getSavedTheme(): ThemeMode {
    if (typeof window === 'undefined') return 'system';

    const saved = localStorage.getItem('theme');
    return this.isValidTheme(saved) ? (saved as ThemeMode) : 'system';
  }

  /**
   * Validate theme value
   */
  private isValidTheme(theme: unknown): theme is ThemeMode {
    return typeof theme === 'string' && ['light', 'dark', 'system'].includes(theme);
  }

  /**
   * Notify all listeners of theme change
   */
  private notifyListeners(theme: ThemeMode): void {
    this.listeners.forEach(callback => {
      try {
        callback(theme);
      } catch (error) {
        console.error('Error in theme change listener:', error);
      }
    });
  }

  /**
   * Update meta theme-color for mobile browsers
   */
  private updateMetaThemeColor(theme: 'light' | 'dark'): void {
    const metaThemeColor = document.querySelector('meta[name="theme-color"]');
    if (metaThemeColor) {
      metaThemeColor.setAttribute('content', theme === 'dark' ? '#1e1e1e' : '#ffffff');
    }
  }

  /**
   * Disable transitions temporarily to prevent flash during theme initialization
   */
  private disableTransitions(): void {
    if (typeof window === 'undefined') return;

    const css = document.createElement('style');
    css.id = 'disable-transitions';
    css.textContent = `
      *, *::before, *::after {
        transition-duration: 0.01ms !important;
        transition-delay: 0.01ms !important;
        animation-duration: 0.01ms !important;
        animation-delay: -0.01ms !important;
      }
    `;
    document.head.appendChild(css);
  }

  /**
   * Re-enable transitions
   */
  private enableTransitions(): void {
    if (typeof window === 'undefined') return;

    const disableElement = document.getElementById('disable-transitions');
    if (disableElement) {
      disableElement.remove();
    }
  }

  /**
   * Get theme preference as CSS custom properties
   */
  public getThemeVariables(): Record<string, string> {
    const theme = this.getEffectiveTheme();

    const lightVariables = {
      '--theme-primary': '#0078d4',
      '--theme-bg-primary': '#ffffff',
      '--theme-text-primary': '#323130',
      '--profile-dropdown-bg': '#ffffff',
      '--profile-dropdown-border': '#e1e1e1',
    };

    const darkVariables = {
      '--theme-primary': '#4fc3f7',
      '--theme-bg-primary': '#1e1e1e',
      '--theme-text-primary': '#ffffff',
      '--profile-dropdown-bg': '#2d2d2d',
      '--profile-dropdown-border': '#484848',
    };

    return theme === 'dark' ? darkVariables : lightVariables;
  }

  /**
   * Initialize theme manager (call this once in your app)
   */
  public static initialize(): ThemeManager {
    return ThemeManager.getInstance();
  }

  /**
   * Cleanup event listeners (call this when app unmounts)
   */
  public destroy(): void {
    if (this.mediaQuery) {
      this.mediaQuery.removeEventListener('change', this.handleSystemThemeChange.bind(this));
    }

    if (typeof window !== 'undefined') {
      window.removeEventListener('storage', this.handleStorageChange.bind(this));
    }

    this.listeners.clear();
  }
}

// Export convenience functions
export const themeManager = ThemeManager.getInstance();

export function initializeTheme(): ThemeManager {
  return ThemeManager.initialize();
}

export function getCurrentTheme(): ThemeMode {
  return themeManager.getCurrentTheme();
}

export function getEffectiveTheme(): 'light' | 'dark' {
  return themeManager.getEffectiveTheme();
}

export function setTheme(theme: ThemeMode): void {
  themeManager.setTheme(theme);
}

export function toggleTheme(): void {
  themeManager.toggleTheme();
}

export function addThemeListener(callback: (theme: ThemeMode) => void): () => void {
  return themeManager.addListener(callback);
}
