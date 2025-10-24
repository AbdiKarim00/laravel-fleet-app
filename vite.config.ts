import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';
import react from '@vitejs/plugin-react';
import path from 'path';

export default defineConfig({
  plugins: [
    laravel({
      input: ['resources/css/app.css', 'resources/js/app.tsx'],
      refresh: true,
    }),
    react(),
    tailwindcss(),
  ],
  resolve: {
    alias: {
      '@': '/resources/js',
      ziggy: path.resolve('resources/js/ziggy.js'),
    },
  },
  build: {
    sourcemap: process.env.NODE_ENV === 'development',
    rollupOptions: {
      output: {
        manualChunks: {
          vendor: ['react', 'react-dom', '@inertiajs/react'],
          charts: ['recharts'],
          ui: ['@radix-ui/react-dialog', '@radix-ui/react-dropdown-menu', '@radix-ui/react-select'],
          forms: ['react-hook-form', '@hookform/resolvers', 'zod'],
          utils: ['clsx', 'class-variance-authority', 'tailwind-merge', 'date-fns'],
          // SAP Components - group larger components into separate chunks
          'sap-modals': [
            './resources/js/components/sap/WorkOrderCompletionModal.tsx',
            './resources/js/components/sap/SAPPartsModal.tsx',
            './resources/js/components/sap/ReportGenerationModal.tsx',
            './resources/js/components/sap/DriverQuickActionModal.tsx'
          ],
          'sap-forms': [
            './resources/js/components/sap/SAPDateRangePicker.tsx',
            './resources/js/components/sap/CompletionForm.tsx',
            './resources/js/components/sap/SAPResourceSearch.tsx',
            './resources/js/components/sap/SAPFileUpload.tsx'
          ],
          'sap-widgets': [
            './resources/js/components/sap/SAPQualityRating.tsx',
            './resources/js/components/sap/SAPWorkflowStatus.tsx',
            './resources/js/components/sap/SAPBulkActionToolbar.tsx',
            './resources/js/components/sap/DocumentSearchFilter.tsx'
          ]
        },
      },
      // Suppress source map warnings for external dependencies
      onwarn(warning, warn) {
        // Ignore source map warnings for React DevTools and external scripts
        if (warning.code === 'SOURCEMAP_ERROR' || 
            warning.message?.includes('installHook.js') ||
            warning.message?.includes('react_devtools_backend')) {
          return;
        }
        warn(warning);
      },
    },
    target: 'esnext',
    minify: 'esbuild',
  },
  optimizeDeps: {
    include: [
      'react',
      'react-dom',
      '@inertiajs/react',
      'recharts',
      '@radix-ui/react-dialog',
      '@radix-ui/react-dropdown-menu',
      '@radix-ui/react-select',
      'react-hook-form',
      'clsx',
      'tailwind-merge',
    ],
  },
  esbuild: {
    target: 'esnext',
    drop: process.env.NODE_ENV === 'production' ? ['console', 'debugger'] : [],
  },
  server: {
    host: 'localhost',
    cors: true,
    origin: 'http://localhost:5173',
    hmr: {
      overlay: false,
      // Reduce HMR sensitivity
      timeout: 5000,
      port: 5173,
    },
    // Add watch options to reduce file system polling
    watch: {
      usePolling: false,
      interval: 1000,
      ignored: [
        '**/node_modules/**',
        '**/vendor/**',
        '**/storage/**',
        '**/bootstrap/cache/**',
        '**/public/build/**',
        '**/.git/**',
        '**/tests/**',
        '**/database/**',
      ],
    },
  },
  // Suppress source map warnings and reduce CSS rebuild frequency
  css: {
    devSourcemap: process.env.NODE_ENV === 'development',
    preprocessorOptions: {
      scss: {
        quietDeps: true,
      },
    },
  },
  // Reduce rebuild triggers
  define: {
    __DEV__: process.env.NODE_ENV === 'development',
  },
});