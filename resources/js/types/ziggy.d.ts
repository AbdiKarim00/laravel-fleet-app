declare module 'ziggy' {
  interface ZiggyRoute {
    uri: string;
    methods: string[];
    parameters?: string[];
    bindings?: Record<string, string>;
  }

  interface ZiggyConfig {
    url: string;
    port: number;
    defaults: Record<string, any>;
    routes: Record<string, ZiggyRoute>;
  }

  export const Ziggy: ZiggyConfig;
}

declare global {
  interface Window {
    Ziggy: import('ziggy').ZiggyConfig;
    route: (name: string, params?: any) => string;
  }
}